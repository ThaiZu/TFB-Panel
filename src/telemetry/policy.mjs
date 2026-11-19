import { ROUTE_LABELS } from './routes.generated.mjs';
import { VIEW_IDS } from './views.generated.mjs';
const VIEWS = new Set(VIEW_IDS);
export const viewId = (value, screen) => VIEWS.has(value) ? value : 'screen/' + screenId(screen);
/** Privacy and volume policy shared by browser implementation and unit tests. */
export const SCREENS = Object.freeze(['dashboard', 'products', 'orders', 'clients', 'reports', 'production', 'shop', 'settings', 'auth', 'other']);
export const ACTIONS = Object.freeze(['submit', 'save', 'delete', 'open', 'close', 'navigate', 'filter', 'search', 'print', 'download', 'button', 'link']);
export const KINDS = Object.freeze(['navigation', 'action', 'http']);
export const WINDOW_MS = 600000;
export const DEDUP_MS = 60000;
export const MAX_PAYLOAD_BYTES = 24576;
const LABELS = new Set(ROUTE_LABELS);
const ROUTES = ROUTE_LABELS.map(label => ({ label, pattern: new RegExp('^' + label.split('/').map(part => part.startsWith(':') ? '[^/]+' : part.replace(/\./g, '\\.')).join('/') + '/?$') }));
export function endpointLabel(input, origin, base) {
  try {
    const raw = typeof input === 'string' ? input : typeof Request !== 'undefined' && input instanceof Request ? input.url : null;
    if (raw === null) return 'api.request';
    const url = new URL(raw, base || origin);
    if (url.origin !== origin) return 'api.request';
    const paths = [url.pathname];
    if (url.pathname.startsWith('/panel/')) paths.push(url.pathname.slice(6));
    for (const path of paths) {
      const found = ROUTES.find(route => route.pattern.test(path));
      if (found) return found.label;
    }
  } catch {}
  return 'api.request';
}
export const endpointId = label => LABELS.has(label) ? label : 'api.request';
export const STORAGE_KEY = 'tfb.panel.telemetry.v1';
export const screenId = value => SCREENS.includes(value) ? value : 'other';
export const actionId = value => ACTIONS.includes(value) ? value : null;
export function cleanCrumb(item, now = Date.now()) {
  if (!item || !KINDS.includes(item.kind) || !Number.isFinite(item.at) || item.at > now + 1000 || item.at < now - WINDOW_MS) return null;
  const out = { kind: item.kind, at: Math.floor(item.at), screen: screenId(item.screen) };
  if (item.kind === 'action') {
    if (!actionId(item.action)) return null;
    out.action = item.action;
  }
  if (item.kind === 'http') {
    if (!Number.isInteger(item.status) || item.status < 0 || item.status > 599) return null;
    out.status = item.status;
    out.endpoint = endpointId(item.endpoint);
    out.method = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'].includes(item.method) ? item.method : 'OTHER';
  }
  return out;
}
export function loadState(raw, now = Date.now()) {
  let source;
  try { source = typeof raw === 'string' && raw.length <= 8192 ? JSON.parse(raw) : {}; } catch { source = {}; }
  if (!source || typeof source !== 'object' || Array.isArray(source)) source = {};
  const start = Number.isFinite(source.start) && source.start <= now && source.start > now - WINDOW_MS ? source.start : now;
  const count = start === source.start && Number.isInteger(source.count) ? Math.min(5, Math.max(0, source.count)) : 0;
  return { start, count, crumbs: Array.isArray(source.crumbs) ? source.crumbs.slice(-20).map(item => cleanCrumb(item, now)).filter(Boolean) : [] };
}
export function safeFile(filename, origin) {
  if (typeof filename !== 'string' || filename.length > 1000) return undefined;
  try {
    const url = new URL(filename, origin);
    if (url.origin !== origin || !/^\/(?:[a-zA-Z0-9_-]+\/)?assets\/[a-zA-Z0-9_./-]+\.m?js$/.test(url.pathname) || url.pathname.includes('..')) return undefined;
    // The path is a static asset, never a page route, user identifier or query.
    return origin + url.pathname;
  } catch { return undefined; }
}
export function safeFrames(frames, origin, context = {}) {
  return (Array.isArray(frames) ? frames : []).slice(-15).map(frame => {
    let filename = safeFile(frame.filename, origin);
    if (!filename && typeof frame.filename === 'string' && context.currentPath) {
      try {
        const url = new URL(frame.filename, origin);
        if (url.origin === origin && url.pathname === context.currentPath) filename = 'panel-inline:///' + viewId(context.view, context.screen);
      } catch {}
    }
    if (!filename) return null;
    const out = { filename, in_app: true };
    if (Number.isInteger(frame.lineno) && frame.lineno > 0) out.lineno = frame.lineno;
    if (Number.isInteger(frame.colno) && frame.colno > 0) out.colno = frame.colno;
    // Function names may contain dynamic data: retain file and position only.
    return out;
  }).filter(Boolean);
}
export function safeType(value) {
  return ['TypeError', 'RangeError', 'ReferenceError', 'SyntaxError', 'URIError', 'EvalError', 'Error'].includes(value) ? value : 'Error';
}
export function redactEvent(event, state, context) {
  const exceptions = (event.exception?.values || []).slice(0, 1).map(value => ({
    type: safeType(value.type), value: context.kind === 'console' ? 'console.error (arguments omitted)' : context.kind === 'http' ? 'HTTP request failed (details omitted)' : 'JavaScript error (message omitted)',
    stacktrace: { frames: safeFrames(value.stacktrace?.frames, context.origin, context) }
  }));
  const out = {
    event_id: event.event_id, timestamp: event.timestamp, platform: 'javascript', level: 'error',
    release: context.release, environment: context.environment,
    tags: { application: 'tfb-panel', screen: context.screen, view: viewId(context.view, context.screen), error_kind: context.kind, ...(context.kind === 'http' ? { endpoint: endpointId(context.endpoint), status: String(context.status), method: context.method } : {}) },
    ...(context.kind === 'http' ? { fingerprint: ['panel.http', endpointId(context.endpoint), String(context.status), context.method] } : {}),
    exception: { values: exceptions },
    breadcrumbs: state.crumbs.slice(-20).map(item => ({
      timestamp: item.at / 1000, category: `panel.${item.kind}`, level: 'info',
      message: item.kind === 'action' ? item.action : item.kind === 'navigation' ? item.screen : endpointId(item.endpoint),
      data: item.kind === 'http' ? { screen: item.screen, method: item.method, status_code: item.status, endpoint: endpointId(item.endpoint) } : { screen: item.screen }
    })),
    contexts: { app: { app_name: 'TFB Panel' } }
  };
  if (!exceptions.length) return null;
  return out;
}
