import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const twig = readFileSync(new URL('../views/document/invoice/credit_note_creator.twig', import.meta.url), 'utf8');
const helpers = twig.slice(twig.indexOf('function num('), twig.indexOf('// ========== RECALC'));
const { computeGross, normalizeLineFromApi } = runInNewContext(helpers + '\n({ computeGross, normalizeLineFromApi })');

test('Weighted credits round to cents once before applying the discount', () => {
    assert.equal(computeGross('2,01', '0,500', 0), 1.01);
    assert.equal(computeGross(2.01, .499, 0), 1);
    assert.equal(computeGross(2.01, .500, .50), .51);
    assert.equal(computeGross(2.01, .500, 1.01), 0);
    for (const gross of [1.01, 1, .51, 0]) {
        const line = normalizeLineFromApi({ unit_gross_price: 2.01, quantity: .5, gross });
        assert.equal(computeGross(line.unit_gross_price, line.quantity, line.item_discount_value), gross);
    }
});
