import { init, captureException, createTransport } from '@sentry/browser';
import { WINDOW_MS, DEDUP_MS, MAX_PAYLOAD_BYTES, STORAGE_KEY, screenId, viewId, safeFrames, actionId, endpointLabel, endpointId, loadState, safeType, safeFile, redactEvent } from './policy.mjs';

function start() {
  const element = document.getElementById('panel-telemetry-config');
  if (!element || window.PanelTelemetry) return;
  let config;
  try { if (element.textContent.length > 4096) return; config = JSON.parse(element.textContent); } catch { return; }
  if (!config || config.enabled !== true || typeof config.dsn !== 'string' || typeof window.fetch !== 'function') return;
  try {
    const dsn = new URL(config.dsn);
    if (!['https:', 'http:'].includes(dsn.protocol) || !/^[a-f0-9]{32}$/.test(dsn.username) || dsn.password || dsn.search || dsn.hash) return;
    if (dsn.protocol !== 'https:' && !['localhost', '127.0.0.1', '[::1]'].includes(dsn.hostname)) return;
  } catch { return; }
  const screen = screenId(config.screen);
  const view = viewId(config.view, screen);
  const release = typeof config.release === 'string' && /^[a-zA-Z0-9@._+-]{1,100}$/.test(config.release) ? config.release : 'tfb-panel@unknown';
  const environment = ['local', 'test', 'staging', 'production'].includes(config.environment) ? config.environment : 'production';
  const maximum = Number.isInteger(config.maxEvents) ? Math.min(5, Math.max(1, config.maxEvents)) : 5;
  const sampleRate = typeof config.sampleRate === 'number' ? Math.min(1, Math.max(0, config.sampleRate)) : 1;
  const originalFetch = window.fetch;
  let state;
  try { state = loadState(sessionStorage.getItem(STORAGE_KEY)); } catch { state = loadState(null); }
  const seen = new Map();
  let stoppedUntil = 0;
  let inFlight = 0;
  let lastConsoleAttempt = 0;
  function persist() {
    try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch { /* Storage disabled: keep bounded in-memory state. */ }
  }
  function crumb(item) {
    state.crumbs.push({ ...item, screen, at: Date.now() });
    state.crumbs = state.crumbs.filter(x => x.at >= Date.now() - WINDOW_MS).slice(-20);
    persist();
  }
  function clear() {
    // Discard journey context at an auth boundary, but retain the anonymous
    // volume quota so repeated logout/reload cannot defeat the load limit.
    state.crumbs = [];
    persist();
  }
  function readStack(error) {
    // V8 exposes its native Error.stack as an accessor. Read once inside the
    // caller's try/catch, and bound its string before any splitting/parsing.
    const stack = error?.stack;
    return typeof stack === 'string' ? stack.slice(0, 8192) : '';
  }
  function signature(error, kind, stack) {
    const frames = stack ? stack.split('\n').slice(1, 15) : [];
    const safe = frames.map(line => {
      const match = line.match(/(https?:\/\/[^\s)]+?):(\d+):(\d+)/);
      const file = match && safeFrames([{ filename: match[1], lineno: Number(match[2]), colno: Number(match[3]) }], location.origin, { currentPath: location.pathname, view, screen })[0]?.filename;
      return file && !file.includes('/panel-telemetry.js') ? file + ':' + match[2] + ':' + match[3] : '';
    }).filter(Boolean).slice(0, 3);
    return `${kind}:${safeType(error?.name)}:${safe.join('|') || screen}`;
  }
  function eligible() {
    const now = Date.now();
    if (navigator.onLine === false || now < stoppedUntil) return false;
    if (now - state.start >= WINDOW_MS) { state.start = now; state.count = 0; }
    return state.count < maximum;
  }
  function report(error, kind, detail = {}) {
    try {
      const now = Date.now();
      if (!eligible()) return;
      const stack = readStack(error);
      const key = kind === 'http' ? `http:${detail.endpoint}:${detail.status}:${detail.method}` : signature(error, kind, stack);
      if (seen.has(key) && now - seen.get(key) < DEDUP_MS) return;
      if (Math.random() >= sampleRate) return;
      seen.set(key, now);
      if (seen.size > 50) seen.delete(seen.keys().next().value);
      state.count++;
      persist();
      // The SDK receives no original Error/message/console arguments. A safe Error
      // carries only its class and stack; beforeSend independently allowlists fields.
      const safeError = new Error('Panel browser error (details omitted)');
      safeError.name = safeType(error?.name);
      if (stack) safeError.stack = 'Error: Panel browser error (details omitted)\n' + stack.split('\n').slice(1, 16).join('\n');
      captureException(safeError, { captureContext: { tags: { panel_error_kind: kind, ...(kind === 'http' ? { panel_endpoint: endpointId(detail.endpoint), panel_status: String(detail.status), panel_method: detail.method } : {}) } } });
    } catch { /* Diagnostics must never break a business action. */ }
  }
  init({
    dsn: config.dsn, environment, release, defaultIntegrations: false, integrations: [],
    sendDefaultPii: false, sendClientReports: false, autoSessionTracking: false,
    tracesSampleRate: 0, sampleRate: 1, maxBreadcrumbs: 0, normalizeDepth: 2,
    beforeSend(event) {
      const kind = ['javascript', 'console', 'http', 'promise'].includes(event.tags?.panel_error_kind) ? event.tags.panel_error_kind : 'javascript';
      return redactEvent(event, state, { kind, screen, view, currentPath: location.pathname, origin: location.origin, release, environment, endpoint: endpointId(event.tags?.panel_endpoint), status: /^\d{1,3}$/.test(event.tags?.panel_status) ? Number(event.tags.panel_status) : 0, method: ['GET','POST','PUT','PATCH','DELETE','HEAD','OPTIONS'].includes(event.tags?.panel_method) ? event.tags.panel_method : 'OTHER' });
    },
    transport(options) {
      return createTransport({ ...options, bufferSize: 2 }, async request => {
        const size = typeof request.body === 'string' ? new TextEncoder().encode(request.body).byteLength : request.body.byteLength;
        if (size > MAX_PAYLOAD_BYTES || inFlight >= 2 || navigator.onLine === false || Date.now() < stoppedUntil) return { statusCode: 204 };
        inFlight++;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 2500);
        try {
          const response = await originalFetch.call(window, options.url, { method: 'POST', body: request.body, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store', mode: 'cors', signal: controller.signal, headers: { 'Content-Type': 'text/plain' } });
          if (!response.ok) stoppedUntil = Date.now() + WINDOW_MS;
          return { statusCode: response.status, headers: { 'x-sentry-rate-limits': response.headers.get('X-Sentry-Rate-Limits'), 'retry-after': response.headers.get('Retry-After') } };
        } catch {
          stoppedUntil = Date.now() + WINDOW_MS;
          return { statusCode: 503 };
        } finally { clearTimeout(timer); inFlight--; }
      });
    }
  });

  if (screen === 'auth') clear();
  crumb({ kind: 'navigation' });
  window.addEventListener('error', event => {
    if (event.error instanceof Error) report(event.error, 'javascript');
    // Resource failures and cross-origin opaque Script error carry no useful safe stack.
  });
  window.addEventListener('unhandledrejection', event => {
    report(event.reason instanceof Error ? event.reason : new Error('Unhandled promise rejection'), 'promise');
  });
  const originalConsoleError = console.error;
  console.error = function (...args) {
    try {
      // A noisy console loop must not allocate thousands of stacks.
      const now = Date.now();
      if (eligible() && now - lastConsoleAttempt >= 250) {
        lastConsoleAttempt = now;
        report(args[0] instanceof Error ? args[0] : new Error('console.error'), 'console');
      }
    } catch { /* preserve console */ }
    return Reflect.apply(originalConsoleError, this, args);
  };
  document.addEventListener('click', event => {
    const target = event.target instanceof Element ? event.target.closest('button,a,[data-ops-action]') : null;
    if (!target) return;
    if (target.matches('a[href*="logout"],button[data-ops-action="logout"]')) { clear(); return; }
    const action = actionId(target.getAttribute('data-ops-action')) || (target.tagName === 'A' ? 'link' : target.type === 'submit' ? 'submit' : 'button');
    crumb({ kind: 'action', action });
  }, { passive: true });
  document.addEventListener('submit', event => {
    if (event.target instanceof HTMLFormElement && /(?:logout|signout)(?:\/|$)/i.test(event.target.action)) clear();
    else crumb({ kind: 'action', action: 'submit' });
  }, { passive: true });
  window.addEventListener('popstate', () => crumb({ kind: 'navigation' }));
  const originalPush = history.pushState;
  history.pushState = function (...args) {
    const result = Reflect.apply(originalPush, this, args);
    crumb({ kind: 'navigation' });
    return result;
  };
  function requestMethod(input, options) {
    // Inspect only a data property; do not invoke an application's getter twice.
    const descriptor = options && typeof options === 'object' ? Object.getOwnPropertyDescriptor(options, 'method') : null;
    const value = descriptor && 'value' in descriptor ? descriptor.value : (input instanceof Request ? input.method : 'GET');
    const method = typeof value === 'string' ? value.toUpperCase() : 'OTHER';
    return ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'].includes(method) ? method : 'OTHER';
  }
  function failedRequest(status, method, endpoint = 'api.request') {
    if (status === 401) clear();
    crumb({ kind: 'http', method, status, endpoint });
    if (eligible()) report(new Error('HTTP request failed'), 'http', { method, status, endpoint });
  }
  window.fetch = function (...args) {
    // Return the original Response; do not clone/read bodies, mutate headers or await telemetry.
    const result = Reflect.apply(originalFetch, this, args);
    return result.then(response => {
      if (response.status >= 400) { try { failedRequest(response.status, requestMethod(args[0], args[1]), endpointLabel(args[0], location.origin, location.href)); } catch {} }
      return response;
    }, error => {
      try { if (error?.name !== 'AbortError') failedRequest(0, requestMethod(args[0], args[1]), endpointLabel(args[0], location.origin, location.href)); } catch {}
      throw error;
    });
  };
  if (window.XMLHttpRequest) {
    const proto = XMLHttpRequest.prototype;
    const originalOpen = proto.open;
    const originalSend = proto.send;
    const methods = new WeakMap();
    proto.open = function (...args) {
      const result = Reflect.apply(originalOpen, this, args);
      methods.set(this, { method: typeof args[0] === 'string' ? args[0].toUpperCase() : 'OTHER', endpoint: endpointLabel(args[1], location.origin, location.href) });
      return result;
    };
    proto.send = function (...args) {
      const xhr = this;
      let aborted = false;
      const onAbort = () => { aborted = true; };
      const finished = () => {
        xhr.removeEventListener('abort', onAbort);
        try { if (!aborted && (xhr.status === 0 || xhr.status >= 400)) { const details = methods.get(xhr) || {}; failedRequest(xhr.status, details.method || 'OTHER', details.endpoint); } } catch {}
      };
      xhr.addEventListener('abort', onAbort, { once: true });
      xhr.addEventListener('loadend', finished, { once: true });
      try { return Reflect.apply(originalSend, this, args); }
      catch (error) { xhr.removeEventListener('loadend', finished); xhr.removeEventListener('abort', onAbort); throw error; }
    };
  }
  window.PanelTelemetry = Object.freeze({ addAction(name) { if (actionId(name)) crumb({ kind: 'action', action: name }); }, clear });
  window.addEventListener('pagehide', persist);
}
try { start(); } catch { /* Disabled/unavailable diagnostics never prevent Panel startup. */ }
