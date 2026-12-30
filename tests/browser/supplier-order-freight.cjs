// Supplier order wizard: the freight tiers and the supplier minimum. The code under test lives inside the Twig view,
// so nothing else in the suite covers it: freight once read a field the API does not send, every tier showed as free
// and no one saw it. This test reads the functions out of the view and runs them, so that cannot come back quietly.
// Run: node tests/browser/supplier-order-freight.cjs
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const vm = require('node:vm');

const view = path.resolve(__dirname, '../../views/order/new_by_supplier.twig');
const source = fs.readFileSync(view, 'utf8');

// The two functions are taken whole, from the first to the end of the second.
const start = source.indexOf('function tierFee(');
const after = source.indexOf('function renderTotals(');
assert.ok(start > 0, 'tierFee is no longer in the view: the test has to be pointed at its new home.');
assert.ok(after > start, 'renderTotals no longer follows getFreight: the slice taken below is wrong.');
const code = source.slice(start, after);
assert.ok(code.includes('function getFreight('), 'getFreight is not between tierFee and renderTotals any more.');
// Twig would not run here, and a tag inside these functions would mean the slice can no longer be read on its own.
assert.ok(!/\{\{|\{%/.test(code), 'A Twig tag has entered these functions: the test can no longer run them alone.');

const run = (tiers, sub) => {
    const sandbox = { ORDER_CONFIG: tiers === null ? null : { tiers } };
    vm.createContext(sandbox);
    vm.runInContext(code + '\n__r = getFreight(' + JSON.stringify(sub) + ');', sandbox);
    return sandbox.__r;
};

let count = 0;
const check = (got, want, what) => { count++; assert.deepEqual(got, want, what + ' — got ' + JSON.stringify(got) + ', wanted ' + JSON.stringify(want)); };

// The tiers as TF Buddy sends them, deliberately out of order to prove they are sorted.
const TIERS = [
    { tier_order: 3, min_order_value: 500, max_order_value: null, fee_amount: 0 },
    { tier_order: 1, min_order_value: 0, max_order_value: 200, fee_amount: 12.5 },
    { tier_order: 2, min_order_value: 200, max_order_value: 500, fee_amount: 6 },
];

check(run(TIERS, 0), 12.5, 'Nothing ordered falls in the first tier');
check(run(TIERS, 199.99), 12.5, 'Just under the bound stays in the first tier');
check(run(TIERS, 200), 6, 'The lower bound is included: 200 is the second tier, not the first');
check(run(TIERS, 499.99), 6, 'Just under the second bound stays in the second tier');
check(run(TIERS, 500), 0, 'At 500 the carriage is free');
check(run(TIERS, 5000), 0, 'An open last tier holds everything above it');
// The field the API really sends is fee_amount. freight_cost alone used to put every tier at zero.
check(run([{ tier_order: 1, min_order_value: 0, max_order_value: null, freight_cost: 10 }], 50), 10, 'An older answer with freight_cost is still read');
check(run([{ tier_order: 1, min_order_value: 0, max_order_value: null, fee_amount: 0, freight_cost: 10 }], 50), 0, 'fee_amount wins over freight_cost, free stays free');
check(run([{ tier_order: '1', min_order_value: '0', max_order_value: '300', fee_amount: '12.50' }], 50), 12.5, 'Numbers written as text are read');
check(run([{ tier_order: 1, min_order_value: 100, max_order_value: 200, fee_amount: 9 }], 50), 0, 'Below every tier there is nothing to charge');
check(run([], 100), 0, 'No tier, no carriage');
check(run(null, 100), 0, 'No configuration at all, no carriage');
check(run([{ tier_order: 1, min_order_value: 0, max_order_value: null, fee_amount: 'abc' }], 50), 0, 'An unreadable amount counts as nothing, never as NaN');

// The supplier minimum is checked before the order leaves, and on the net of the packages, before carriage.
const submit = source.slice(source.indexOf('function submitOrder('));
const guard = submit.slice(0, submit.indexOf('var payload={'));
assert.ok(guard.includes('order_minimum_not_met'), 'The supplier minimum is no longer checked before the order is sent.');
assert.ok(/min_order_value/.test(guard) && /minimum_order_value/.test(guard), 'The minimum is read under only one of its two names.');
assert.ok(guard.includes('tt.st1') && guard.includes('tt.st2'), 'A split order no longer checks each of its two deliveries.');
count += 3;

// The message the shop reads must exist in every language the page is served in.
for (const lang of ['fr', 'en', 'pl', 'nl', 'it']) {
    const file = path.resolve(__dirname, '../../public/resources/lang/page', lang, 'order.json');
    const text = JSON.parse(fs.readFileSync(file, 'utf8'));
    assert.ok(typeof text.order_minimum_not_met === 'string' && text.order_minimum_not_met.trim() !== '',
        'order_minimum_not_met is missing or empty in ' + lang + ': the shop would read a blank refusal.');
    count++;
}

// The two-delivery choice stays closed on both screens until the shared TEST says the field is served. The wizard
// closed it; the conversion screen had left it open, so the same order could be split from one screen and not the
// other. Both are held here, because the day it opens it must open on purpose.
const closed = [
    ['views/order/new_by_supplier.twig', 'modeBtn2'],
    ['views/material/requisiton/convert_by_supplier.view.php', 'split-btn-two'],
];
for (const [file, id] of closed) {
    const text = fs.readFileSync(path.resolve(__dirname, '../..', file), 'utf8');
    const at = text.indexOf('id="' + id + '"');
    assert.ok(at > 0, id + ' is no longer in ' + file + ': the guard has to be pointed at its new home.');
    const tag = text.slice(text.lastIndexOf('<button', at), text.indexOf('>', at) + 1);
    assert.ok(/style\s*=\s*"[^"]*display:\s*none/.test(tag),
        'The two-delivery choice is open again in ' + file + '. It stays closed until the shared TEST confirms '
        + 'max_deliveries_per_order; open it on purpose, on both screens at once.');
    count++;
}

console.log('PASS: supplier order freight and minimum, ' + count + ' checks.');
