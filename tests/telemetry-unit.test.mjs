import test from 'node:test';
import assert from 'node:assert/strict';
import { loadState, cleanCrumb, safeFrames, safeFile, endpointLabel, endpointId, redactEvent, STORAGE_KEY } from '../src/telemetry/policy.mjs';

const now = 1800000000000;
test('corrupt, oversized and malicious storage is rebuilt from a tiny allowlist', () => {
  for (const raw of ['bad', 'null', '[]', '"CANARY"', 'x'.repeat(9000)]) assert.deepEqual(loadState(raw, now), { start: now, count: 0, crumbs: [] });
  const state = loadState(JSON.stringify({ start: now, count: 900, token: 'CANARY', crumbs: [{ kind: 'action', screen: 'products', at: now, action: 'save', text: 'CANARY', value: 'CANARY' }, { kind: 'action', screen: 'CANARY_EMAIL', at: now, action: 'CANARY_PASSWORD' }] }), now);
  assert.equal(state.count, 5);
  assert.equal(state.crumbs.length, 1);
  assert(!JSON.stringify(state).includes('CANARY'));
});
test('crumb ring retains at most20 recent events, no future or stale timestamps', () => {
  const state = loadState(JSON.stringify({ crumbs: Array.from({ length: 100 }, (_, n) => ({ kind: 'navigation', screen: 'reports', at: now - n })) }), now);
  assert.equal(state.crumbs.length, 20);
  assert.equal(cleanCrumb({ kind: 'navigation', at: now + 2000 }, now), null);
  assert.equal(cleanCrumb({ kind: 'navigation', at: now - 700000 }, now), null);
});
test('only same-origin static JavaScript filenames remain; query/hash are removed', () => {
  assert.equal(safeFile('https://panel.test/panel/assets/js/app.js?token=CANARY#CANARY', 'https://panel.test'), 'https://panel.test/panel/assets/js/app.js');
  for (const name of ['https://evil.test/assets/js/a.js', 'https://panel.test/panel/users/CANARY', 'javascript:CANARY', 'data:CANARY']) assert.equal(safeFile(name, 'https://panel.test'), undefined);
  assert.deepEqual(safeFrames([{ filename: 'https://panel.test/assets/js/a.js', lineno: 12, colno: 2, function: 'CANARY', vars: { password: 'CANARY' } }], 'https://panel.test'), [{ filename: 'https://panel.test/assets/js/a.js', in_app: true, lineno: 12, colno: 2 }]);
});
test('redactor drops all user/request/console/message containers and keeps safe journey', () => {
  const event = { event_id: 'a'.repeat(32), timestamp: now / 1000, request: { url: 'CANARY', cookies: 'CANARY', headers: { authorization: 'CANARY' } }, user: { email: 'CANARY' }, extra: { password: 'CANARY' }, message: 'CANARY', contexts: { token: 'CANARY' }, tags: { token: 'CANARY' }, exception: { values: [{ type: 'TypeError', value: 'CANARY', stacktrace: { frames: [{ filename: 'https://panel.test/assets/js/a.js?token=CANARY', lineno: 1, function: 'CANARY', context_line: 'CANARY' }] } }] } };
  const state = loadState(JSON.stringify({ start: now, count: 1, crumbs: [{ kind: 'action', action: 'save', screen: 'products', at: now }] }), now);
  const out = redactEvent(event, state, { kind: 'javascript', screen: 'products', origin: 'https://panel.test', release: 'tfb-panel@1', environment: 'test' });
  assert(!JSON.stringify(out).includes('CANARY'));
  assert.equal(out.tags.screen, 'products');
  assert.equal(out.breadcrumbs[0].message, 'save');
  assert.equal(out.exception.values[0].stacktrace.frames[0].lineno, 1);
  assert.equal(out.exception.values[0].type, 'TypeError');
});
test('HTTP breadcrumbs carry only method/status and preserve no endpoint body', () => {
  const value = cleanCrumb({ kind: 'http', at: now, screen: 'orders', status: 500, method: 'POST', url: '/CANARY', body: 'CANARY' }, now);
  assert.deepEqual(value, { kind: 'http', at: now, screen: 'orders', status: 500, method: 'POST', endpoint: 'api.request' });
  assert.equal(cleanCrumb({ kind: 'http', at: now, status: 10000 }, now), null);
});
test('old event budgets expire without keeping arbitrary storage data', () => {
  assert.deepEqual(loadState(JSON.stringify({ start: now - 700000, count: 5, crumbs: [] }), now), { start: now, count: 0, crumbs: [] });
  assert.equal(STORAGE_KEY, 'tfb.panel.telemetry.v1');
});

test('known endpoint labels retain static templates while dropping IDs, query and unknown URLs', () => {
  assert.equal(endpointLabel('https://panel.test/panel/ajax/products/123/document?token=CANARY#CANARY', 'https://panel.test'), '/ajax/products/:id/document');
  assert.equal(endpointLabel('https://panel.test/ajax/products/allergens/document?token=CANARY', 'https://panel.test'), '/ajax/products/allergens/document');
  assert.equal(endpointLabel('https://evil.test/ajax/products/123/document', 'https://panel.test'), 'api.request');
  assert.equal(endpointLabel('/CANARY/email@example.invalid', 'https://panel.test'), 'api.request');
  assert.equal(endpointId('/CANARY'), 'api.request');
  assert.equal(endpointLabel({ toString() { throw new Error('must not coerce'); } }, 'https://panel.test'), 'api.request');
});
test('different HTTP endpoint/status combinations get distinct safe fingerprints', () => {
  const event = { event_id: 'a'.repeat(32), exception: { values: [{ type: 'Error', value: 'CANARY' }] } };
  const context = { kind: 'http', screen: 'products', origin: 'https://panel.test', release: 'tfb-panel@test', environment: 'test', endpoint: '/ajax/products/:id/document', status: 503, method: 'GET' };
  const a = redactEvent(event, { crumbs: [] }, context);
  const b = redactEvent(event, { crumbs: [] }, { ...context, endpoint: '/ajax/shops/task-reminders', status: 500 });
  assert.notDeepEqual(a.fingerprint, b.fingerprint);
  assert(!JSON.stringify([a, b]).includes('CANARY'));
});

test('inline document positions use static template IDs, never current document URL', () => {
  const frames = safeFrames([{ filename:'https://panel.test/clients/CANARY_ID?token=CANARY',lineno:8,colno:12 }], 'https://panel.test', { currentPath:'/clients/CANARY_ID',view:'product/manage',screen:'products' });
  assert.deepEqual(frames, [{filename:'panel-inline:///product/manage',in_app:true,lineno:8,colno:12}]);
  assert(!JSON.stringify(frames).includes('CANARY'));
  assert.deepEqual(safeFrames([{filename:'https://evil.test/clients/CANARY_ID',lineno:1}], 'https://panel.test', {currentPath:'/clients/CANARY_ID',screen:'products'}), []);
});
