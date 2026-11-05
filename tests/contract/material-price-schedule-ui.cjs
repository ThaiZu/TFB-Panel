const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');

(async () => {
    const root = path.resolve(__dirname, '../..');
    execFileSync('php', [path.join(__dirname, 'MaterialPriceScheduleTest.php')]);
    const html = fs.readFileSync('/tmp/panel-material-price-schedule-test.html', 'utf8');
    const browser = await chromium.launch({headless: true, args: ['--no-sandbox']});
    try {
        const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('http://material-price.test/**', route => {
            const url = new URL(route.request().url());
            if (url.pathname.startsWith('/assets/')) {
                const file = path.join(root, 'public', url.pathname);
                return route.fulfill({path: file});
            }
            return route.fulfill({contentType: 'text/html', body: html});
        });
        await page.goto('http://material-price.test/materials/price-list');
        const rows = page.locator('#materialPriceTable tbody tr[data-row]');
        assert.equal(await rows.count(), 4);
        const product = page.locator('tr[data-product-id="11"][data-supplier-id="1"]');
        assert.equal(await product.count(), 1);
        assert.match(await product.locator('td').nth(3).textContent(), /30,00/);
        assert.match(await product.locator('td').nth(5).textContent(), /40,00/);
        assert.match(await product.locator('[data-price-schedule]').textContent(), /\(\+1\)/);
        await product.locator('[data-price-schedule]').click();
        const modal = page.locator('#materialPriceTrendModal');
        await modal.waitFor({state: 'visible'});
        assert.equal(await page.locator('#materialPriceTrendRows tr').count(), 2);
        assert.match(await page.locator('#materialPriceTrendRows').textContent(), /40.00/);
        assert.doesNotMatch(await page.locator('#materialPriceTrendRows').textContent(), /10.00|30.00|60.00/);
        assert.match(await page.locator('#materialPriceTrendTitle').textContent(), /Produkt <test>/);
        await modal.locator('.btn-close').click();
        await modal.waitFor({state: 'hidden'});
        await product.locator('[data-price-trend]').click();
        await modal.waitFor({state: 'visible'});
        assert.equal(await page.locator('#materialPriceTrendRows tr').count(), 4);
        assert.doesNotMatch(await page.locator('#materialPriceTrendRows').textContent(), /60.00/);
        await modal.locator('.btn-close').click();
        await modal.waitFor({state: 'hidden'});
        const futureOnly = page.locator('tr[data-product-id="22"]');
        assert.match(await futureOnly.locator('td').nth(3).textContent(), /Brak bieżącej ceny/);
        assert.match(await futureOnly.locator('td').nth(5).textContent(), /50,00/);
        assert.match(await page.locator('tr[data-product-id="33"] td').nth(4).textContent(), /0,0000/);
        await page.locator('#materialPriceSearch').fill('tylko');
        assert.equal(await rows.filter({visible: true}).count(), 1);
        assert.equal(await page.locator('#materialPriceMeta').textContent(), '1 / 4');
        await page.locator('#materialPriceSearch').fill('no matching product');
        assert.equal(await rows.filter({visible: true}).count(), 0);
        await page.locator('#materialPriceSearch').fill('');
        assert.equal(await rows.filter({visible: true}).count(), 4);
        await page.waitForSelector('.modal-backdrop', {state: 'detached'});
        await page.screenshot({path: '/tmp/panel-material-price-schedule.png', fullPage: true});
        assert.deepEqual(errors, []);
        console.log('PASS: material price list, grouped rows, schedule/trend modals, supplier isolation, future-only/zero prices and filters');
    } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exit(1);});
