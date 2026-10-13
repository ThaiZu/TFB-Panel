// Regression without an external UI framework: execute the wizard script against a small DOM fixture.
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const view = fs.readFileSync(path.resolve(__dirname, '../../views/order/new_by_supplier.twig'), 'utf8');
const css = fs.readFileSync(path.resolve(__dirname, '../../public/assets/css/franchise-ui/material-orders.css'), 'utf8');
for (const token of ['id="step1TableWrap"', 'id="step1CardsWrap"', 'function setProductPresentation', 'function adjustValidated', 'function syncStep1Item', 'mo-product-card__details', 'mo-product-card__order']) {
    assert.ok(view.includes(token), `missing product-presentation implementation: ${token}`);
}
assert.match(css, /grid-template-columns:\s*repeat\(2, minmax\(0, 1fr\)\)/, 'wide card layout has two columns');
assert.match(css, /grid-template-columns:\s*170px minmax\(0, 1fr\)/, 'card has a left image column');
assert.match(css, /object-fit:\s*cover/, 'image fills its square area');
assert.match(css, /@media \(max-width: 1199px\).*grid-template-columns:\s*minmax\(0, 1fr\)/s, 'medium layout has one card per row');

let script = view.match(/\{% block scripts %\}[\s\S]*?<script>[\s\S]*?\n([\s\S]*?)<\/script>/)?.[1];
assert.ok(script, 'wizard JavaScript missing');
script = script
    .replace(/var SUPPLIER_ID = \{\{ supplier\.getId\(\) \}\};/, 'var SUPPLIER_ID = 1;')
    .replace(/var ORDER_CONFIG = \{\{[\s\S]*?\}\};/, 'var ORDER_CONFIG = null;')
    .replace(/\{\{ supplier\.getName\(\) \}\}/g, 'Supplier')
    .replace(/\{\{ root \}\}/g, '/panel')
    .replace(/\{\{ CURRENCY_SYMBOL \}\}/g, 'EUR')
    .replace(/\{\{ translations\.[^}]+\}\}/g, 'test');
assert.ok(!script.includes('{{'), 'unrendered Twig expression in test script');

function element(value = '') {
    return {
        value, checked: false, hidden: false, innerHTML: '', style: {},
        classList: { toggle() {}, add() {}, remove() {} },
        setAttribute() {}, addEventListener() {}, closest() { return null; },
    };
}
const elements = Object.fromEntries([
    'paramDate', 'paramDays', 'paramForecast', 'step1Loading', 'step1Body', 'periodBarStep1Wrap', 'periodBarStep3Wrap',
    'periodBarStep1', 'periodBarStep3', 'step1Cards', 'step1TableWrap', 'step1CardsWrap', 'productViewTable', 'productViewCards',
    'toggleZeroOrder', 'step1Foot', 'step1SumCards', 'step1Err', 'step1ErrMsg'
].map(id => [id, element()]));
elements.paramDate.value = '2026-09-22'; elements.paramDays.value = '7'; elements.paramForecast.value = '100';
let fetchCount = 0;
const storage = new Map();
const window = {
    localStorage: { getItem: key => storage.get(key) || null, setItem: (key, value) => storage.set(key, value) },
    scrollTo() {}, showSnack() {}, flatpickr() { return { set() {}, clear() {} }; },
};
const context = vm.createContext({
    window, localStorage: window.localStorage, console: { log() {}, error: console.error }, Promise, setTimeout, clearTimeout,
    document: {
        activeElement: null,
        getElementById: id => elements[id] || null,
        querySelectorAll: () => [],
        querySelector: () => null,
        addEventListener() {},
    },
    fetch: async () => {
        fetchCount++;
        return { json: async () => ({ ok: true, data: [
            { id_material: 1, material_name: 'Farine', category_name: 'Boulangerie', supplier_sku: 'F-01', unit_name: 'pcs', in_stock_quantity: 2, forecasted_usage: 8, minimum_quantity: 4, qty_to_order: 6, stock_minimum_packs: 2, pack: { pack_size: 6, price_net: 9.5 }, availability_periods: [], availability_period_ids: [], photo_url: 'https://cdn.example.test/farine.webp' },
            { id_material: 2, material_name: 'Levure', category_name: 'Boulangerie', supplier_sku: 'L-02', unit_name: 'pcs', in_stock_quantity: 0, forecasted_usage: 3, minimum_quantity: 2, qty_to_order: 2, stock_minimum_packs: 1, pack: { pack_size: 4, price_net: 4 }, availability_periods: [], availability_period_ids: [], photo_url: null },
        ] }) };
    },
});
vm.runInContext(script, context);

(async () => {
    window.loadStockItems();
    await new Promise(resolve => setTimeout(resolve, 0));
    assert.equal(fetchCount, 1, 'items must be loaded once');
    assert.match(elements.step1Cards.innerHTML, /cdn\.example\.test\/farine\.webp/, 'available product photo is rendered');
    assert.match(elements.step1Cards.innerHTML, /mo-product-card__placeholder/, 'missing photo renders a placeholder');
    assert.match(elements.step1Cards.innerHTML, /value="2"/, 'cards start from the same suggested pack count as the table');

    window.setProductPresentation('cards');
    assert.equal(elements.step1TableWrap.hidden, true, 'table hidden in card mode');
    assert.equal(elements.step1CardsWrap.hidden, false, 'cards visible in card mode');
    assert.equal(fetchCount, 1, 'switch does not reload items');
    assert.equal(storage.get('tfbuddy.material-order.product-presentation'), 'cards', 'selected presentation is persisted');

    window.adjustValidated(1, 2);
    assert.match(elements.step1SumCards.innerHTML, />5 test</, 'shared totals use the card-edited pack quantity');
    assert.match(elements.step1SumCards.innerHTML, />28</, 'shared totals recalculate product pieces');
    assert.match(elements.step1SumCards.innerHTML, /42\.00/, 'shared totals recalculate product value');
    window.setProductPresentation('table');
    window.setProductPresentation('cards');
    assert.equal(fetchCount, 1, 'switching back preserves state without refetch');
    console.log('PASS: material order table/cards share state and totals, preserve presentation, and avoid refetching.');
})().catch(error => { console.error(error); process.exit(1); });
