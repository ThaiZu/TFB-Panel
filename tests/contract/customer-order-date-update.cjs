// Run the production editor with a minimal DOM and inspect its actual requests.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const source = fs.readFileSync(path.resolve(__dirname, '../../public/assets/js/customer-order-editor.js'), 'utf8');
class Element {
    constructor() { this.value = ''; this.dataset = {}; this.listeners = {}; this.classList = {toggle() {}}; }
    addEventListener(name, fn) { this.listeners[name] = fn; }
    append() {}
    replaceChildren(...items) { if (items.length) this.value = items.find(i => i.selected)?.value || ''; }
    setAttribute() {}
    querySelector() { return new Element(); }
}
async function scenario({change, paid = false, missing = false}) {
    const elements = new Map();
    const element = name => { if (!elements.has(name)) elements.set(name, new Element()); return elements.get(name); };
    const form = element('form');
    form.dataset = {root: '/panel', csrf: 'test', mode: 'edit'};
    form.querySelector = element;
    form.querySelectorAll = () => [];
    form.reset = () => {};
    const trigger = element('trigger');
    trigger.dataset = {orderOperation: 'edit', orderId: '9'};
    const line = {id: 18, id_product: 7, quantity: '1.500', unit_gross_price: '2.50', item_discount_value: '0.00', total_gross_value_after_discount: '3.75'};
    const order = {id: 9, id_client: 3, id_transaction: paid ? 33 : null, pick_up_datetime: '2026-10-20 12:00:00', products: [line], comment: ''};
    const writes = [], redirects = [];
    // Keep rendered inputs accessible to exercise the real quantity/price handlers.
    const inputs = [];
    const context = {
        document: {
            querySelector: () => form, querySelectorAll: () => [trigger],
            getElementById: id => id === 'order-editor-labels' ? {textContent: JSON.stringify({oe_product_missing: 'Product missing'})} : element(id),
            createElement: tag => { const e = new Element(); if (tag === 'input') inputs.push(e); return e; }
        },
        bootstrap: {Modal: class {static getInstance() {return {show() {}};}}},
        Option: function(label, value, unused, selected) { return {value, selected}; },
        location: {href: 'https://panel.test/panel/client-orders', assign: url => redirects.push(url)},
        URL, history: {replaceState() {}},
        fetch: async (url, opts) => {
            let result, status = 200;
            if (opts.method === 'PATCH') {
                const payload = JSON.parse(opts.body); writes.push(payload);
                if (missing) { status = 404; result = {success: false, description: 'PRODUCT_NOT_FOUND'}; }
                else result = {success: true};
            } else result = url.includes('editor-options') ? {data: {clients: [{id: 3, name: 'Test'}], products: []}} : {data: order};
            return {status, ok: status < 400, headers: {get: () => 'application/json'}, json: async () => result};
        }
    };
    vm.runInNewContext(source, context);
    await trigger.listeners.click();
    element('[data-pickup]').value = '2026-10-21T12:30';
    if (change === 'quantity') {inputs[0].value = '2'; inputs[0].listeners.input();}
    if (change === 'price') {inputs[1].value = '3'; inputs[1].listeners.input();}
    if (change === 'reverted') {inputs[0].value = '2'; inputs[0].listeners.input(); inputs[0].value = '1.5'; inputs[0].listeners.input();}
    await form.listeners.submit({preventDefault() {}});
    assert.equal(writes.length, 1);
    assert.equal(writes[0].pick_up_datetime, '2026-10-21 12:30:00');
    assert.equal('products' in writes[0], ['quantity', 'price'].includes(change) && !paid);
    if (missing) {assert.equal(element('[data-editor-alert]').textContent, 'Product missing'); assert.equal(redirects.length, 0);}
    else assert.equal(redirects.length, 1);
}
(async () => {
    for (const test of [{}, {paid: true}, {change: 'reverted'}, {change: 'quantity'}, {change: 'price'}, {change: 'quantity', missing: true}]) await scenario(test);
    console.log('PASS: 6 editor save scenarios (date only, paid, reverted, quantity, price, missing product)');
})().catch(error => {console.error(error); process.exitCode = 1;});
