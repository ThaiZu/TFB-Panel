/** Real local HTTP + Chromium assertions for telemetry safety and bounded load.
 * No production service or account is used. Full GlitchTip delivery is a separate
 * acceptance test, because this suite inspects the exact outgoing envelope.
 */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const { chromium } = require('@playwright/test');
const bundle = fs.readFileSync('public/assets/js/panel-telemetry.js');
const envelopes = [];
let ingestStatus = 200;
const server = http.createServer((request, response) => {
  const path = new URL(request.url, 'http://localhost').pathname;
  if (path === '/assets/js/panel-telemetry.js') { response.setHeader('Content-Type', 'text/javascript'); return response.end(bundle); }
  if (path === '/assets/js/actions.js') {
    response.setHeader('Content-Type', 'text/javascript');
    return response.end(`window.fixture = {
throwError() { throw new TypeError('CANARY_PASSWORD CANARY_TOKEN'); },
consoleError() { console.error('CANARY_CONSOLE', {password:'CANARY_PASSWORD'}); },
rejection() { Promise.reject(new RangeError('CANARY_PROMISE')); }
};`);
  }
  if (path === '/api/1/envelope/') {
    const chunks = [];
    request.on('data', data => chunks.push(data));
    request.on('end', () => { envelopes.push(Buffer.concat(chunks).toString()); response.statusCode = ingestStatus; response.end('ok'); });
    return;
  }
  if (path === '/ajax/products/123/document') { response.statusCode = 503; return response.end('CANARY_RESPONSE'); }
  if (path === '/ajax/shops/task-reminders') { response.statusCode = 500; return response.end('CANARY_RESPONSE'); }
  if (path === '/slow') return setTimeout(() => response.end('slow'), 500);
  if (path === '/fail') { response.statusCode = 503; return response.end('CANARY_RESPONSE'); }
  if (path === '/ok') return response.end('business-response');
  const origin = `http://127.0.0.1:${server.address().port}`;
  const enabled = path !== '/disabled';
  response.setHeader('Content-Type', 'text/html');
  response.end(`<!doctype html><html><head><script>window.inlineFixture=function(){throw new TypeError('CANARY_INLINE')}; window.originalCalls=0; console.error=function(){window.originalCalls++}; window.originalFetch=window.fetch; window.preFetchCalls=0; window.fetch=function(...args){window.preFetchCalls++;return window.originalFetch.apply(this,args)};</script><script id="panel-telemetry-config" type="application/json">${JSON.stringify({ enabled, dsn: origin.replace('://', '://' + 'a'.repeat(32) + '@') + '/1', release: 'tfb-panel@test', environment: 'test', screen: path === '/orders' ? 'orders' : 'products', view: 'product/manage' })}</script><script defer src="/assets/js/panel-telemetry.js"></script><script defer src="/assets/js/actions.js"></script></head><body><input value="CANARY_INPUT"><button data-ops-action="save">CANARY_DOM_TEXT</button><a href="/orders?token=CANARY_QUERY">CANARY_LINK_TEXT</a></body></html>`);
});
(async () => {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const base = `http://127.0.0.1:${server.address().port}`;
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox'] });
  const results = {};
  try {
    let context = await browser.newContext();
    let page = await context.newPage();
    await page.goto(base + '/disabled');
    await page.waitForTimeout(100);
    assert.equal(await page.evaluate(() => window.PanelTelemetry), undefined);
    assert.equal(envelopes.length, 0);
    results.disabled = 'PASS';
    await context.close();

    context = await browser.newContext(); page = await context.newPage();
    await page.goto(base + '/');
    await page.waitForFunction(() => window.PanelTelemetry && window.fixture);
    await page.getByRole('button').click();
    await page.getByRole('link').click();
    await page.waitForFunction(() => window.PanelTelemetry && window.fixture);
    await page.evaluate(() => { setTimeout(() => fixture.throwError(), 0); });
    await page.waitForTimeout(300);
    assert.equal(envelopes.length, 1);
    const raw = envelopes[0];
    assert(!raw.includes('CANARY'), 'Private inputs/messages/query or console data leaked');
    assert(raw.includes('TypeError'));
    assert(raw.includes('products') && raw.includes('orders'));
    assert(raw.includes('save'));
    assert(raw.includes('/assets/js/actions.js'));
    assert(Buffer.byteLength(raw) <= 24576);
    results.privacyAndFullNavigation = 'PASS';
    const stored = await page.evaluate(() => sessionStorage.getItem('tfb.panel.telemetry.v1'));
    assert(!stored.includes('CANARY'));
    assert(!/user|session_id|password|token/.test(stored));

    const before = envelopes.length;
    const perf = await page.evaluate(() => {
      const t = performance.now();
      for (let n = 0; n < 5000; n++) console.error('CANARY_CONSOLE', { password: 'CANARY_PASSWORD' });
      return { ms: performance.now() - t, count: window.originalCalls };
    });
    await page.waitForTimeout(250);
    assert.equal(perf.count, 5000, 'console.error original invocation contract changed');
    assert(envelopes.length - before <= 1, 'Console storm escaped burst/dedup limit');
    assert(perf.ms < 1000, `Console storm too slow: ${perf.ms}ms`);
    results.consoleStorm = { pass: true, calls: 5000, ms: perf.ms, networkReports: envelopes.length - before };

    const business = await page.evaluate(async () => {
      const response = await fetch('/ok', { method: 'GET' });
      const good = await response.text();
      const failed = await fetch('/fail?token=CANARY_NETWORK', { method: 'POST', body: 'CANARY_BODY', headers: { Authorization: 'CANARY_AUTH' } });
      const failedBody = await failed.text();
      const xhr = new XMLHttpRequest();
      let loads = 0;
      for (let n = 0; n < 2; n++) await new Promise((resolve, reject) => { xhr.onload = () => { loads++; resolve(); }; xhr.onerror = reject; xhr.open('GET', '/ok'); xhr.send(); });
      return { good, code: failed.status, failedBody, loads, preFetchCalls };
    });
    assert.equal(business.good, 'business-response');
    assert.equal(business.code, 503); assert.equal(business.failedBody, 'CANARY_RESPONSE');
    assert.equal(business.loads, 2); assert(business.preFetchCalls >= 2);
    await page.waitForTimeout(200);
    assert(envelopes.every(value => !value.includes('CANARY')));
    results.fetchXhrContract = 'PASS';
    await context.close();

    // Collector failure opens a ten-minute circuit; no retry loop on page traffic.
    context = await browser.newContext(); page = await context.newPage();
    ingestStatus = 429;
    await page.goto(base + '/'); await page.waitForFunction(() => window.fixture && window.PanelTelemetry);
    const failBefore = envelopes.length;
    await page.evaluate(() => { fixture.consoleError(); }); await page.waitForTimeout(200);
    await page.evaluate(() => { setTimeout(() => fixture.throwError(), 0); fixture.rejection(); });
    await page.waitForTimeout(300);
    assert.equal(envelopes.length - failBefore, 1);
    assert.equal(await page.evaluate(async () => (await fetch('/ok')).status), 200);
    results.collector429Circuit = 'PASS';
    await context.close();

    context = await browser.newContext(); page = await context.newPage();
    ingestStatus = 200;
    await page.goto(base + '/'); await page.waitForFunction(() => window.fixture && window.PanelTelemetry);
    const offlineBefore = envelopes.length;
    await context.setOffline(true);
    await page.evaluate(() => fixture.consoleError()); await page.waitForTimeout(100);
    assert.equal(envelopes.length, offlineBefore);
    results.offline = 'PASS';
    await context.close();

    context = await browser.newContext(); page = await context.newPage();
    await page.goto(base + '/?token=CANARY_PAGE'); await page.waitForFunction(() => window.PanelTelemetry);
    const inlineBefore = envelopes.length;
    await page.evaluate(() => { setTimeout(() => window.inlineFixture(), 0); });
    await page.waitForTimeout(150);
    assert.equal(envelopes.length - inlineBefore, 1);
    assert(envelopes.at(-1).includes('panel-inline:///product/manage'));
    assert(!envelopes.at(-1).includes('CANARY'));
    results.inlinePositions = 'PASS';
    const abortBefore = envelopes.length;
    await page.evaluate(async () => {
      await new Promise(resolve => { const xhr = new XMLHttpRequest(); xhr.onloadend = resolve; xhr.open('GET','/slow'); xhr.send(); xhr.abort(); });
      const controller = new AbortController();
      const promise = fetch('/slow', {signal:controller.signal}).catch(() => {});
      controller.abort(); await promise;
    });
    await page.waitForTimeout(150);
    assert.equal(envelopes.length, abortBefore, 'Intentional cancellation must not be reported');
    results.intentionalAbort = 'PASS';
    await page.evaluate(async () => { await fetch('/ajax/products/123/document?token=CANARY',{method:'POST',body:'CANARY'}); await fetch('/ajax/shops/task-reminders'); });
    await page.waitForTimeout(150);
    const first = envelopes.at(-2).split('\n').map(line => {try{return JSON.parse(line)}catch{return null}}).find(item => item?.fingerprint);
    const second = envelopes.at(-1).split('\n').map(line => {try{return JSON.parse(line)}catch{return null}}).find(item => item?.fingerprint);
    assert.notDeepEqual(first.fingerprint, second.fingerprint);
    assert.equal(first.tags.endpoint, '/ajax/products/:id/document');
    assert.equal(second.tags.endpoint, '/ajax/shops/task-reminders');
    assert(envelopes.every(value => !value.includes('CANARY')));
    results.endpointGrouping = 'PASS';
    await context.close();

    context = await browser.newContext(); page = await context.newPage();
    const budgetBefore = envelopes.length;
    for (let index = 0; index < 7; index++) {
      await page.goto(base + '/'); await page.waitForFunction(() => window.fixture && window.PanelTelemetry);
      await page.evaluate(() => fixture.consoleError());
      await page.waitForTimeout(100);
    }
    assert.equal(envelopes.length - budgetBefore, 5, 'Reload must not reset per-tab ten-minute quota');
    results.reloadBudget = 'PASS';
    await context.close();
    console.log(JSON.stringify(results, null, 2));
  } finally { await browser.close(); await new Promise(resolve => server.close(resolve)); }
})().catch(error => { console.error(error); process.exitCode = 1; });
