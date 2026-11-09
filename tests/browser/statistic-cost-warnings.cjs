// Render fixture first: php tests/contract/PartialSalesCostTest.php /tmp/sales-cost.html
// Run: node tests/browser/statistic-cost-warnings.cjs /tmp/sales-cost.html
const {chromium} = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
(async () => {
    const root = path.resolve(__dirname, '../..');
    const html = fs.readFileSync(process.argv[2], 'utf8');
    const browser = await chromium.launch({headless: true, executablePath:process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.addInitScript(() => {
            window.loadInternalData = async () => { window.internal_data = {currency_symbol:'zł'}; };
            const issue = {product_id:7, product_name:'<img src=x onerror=alert(1)>', portion_type:'ONE_HALF',
                line_count:1, quantity:2, reason:'INCOMPLETE_SNAPSHOT', configuration_errors:['RECIPE_NOT_CONFIGURED'],
                missing_materials:[{name:'Box', material_id:592}]};
            window.fixture = [
                {date:'2026-09-02', income:121, material_cost:null, profit:null, cost_complete:false,
                 partial_economics:{material_cost:30, material_cost_share:30, profit:50, profit_margin:50},
                 cost_details:{known_line_count:2, line_count:3, unknown_line_count:1, issues:[issue]}},
                {date:'2026-09-09', income:121, material_cost:40, material_cost_share:40, profit:40, profit_margin:40, cost_complete:true}
            ];
            window.fetch = async url => ({ok:true,status:200,json:async()=>String(url).includes('/summary')?window.fixture:[]});
        });
        await page.route('**/*', async route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/statistics/sales') return route.fulfill({contentType:'text/html', body:html});
            if (['/assets/js/statistic/cost-warnings.js', '/assets/js/statistic/sales-dashboard.js', '/assets/js/bootstrap.bundle.min.js'].includes(url.pathname)) {
                return route.fulfill({contentType:'text/javascript', body:fs.readFileSync(root + '/public' + url.pathname, 'utf8')});
            }
            return route.fulfill({contentType:'text/javascript', body:''});
        });
        // The minimal layout used by the contract test omits the shared Bootstrap script.
        await page.goto('http://fixture.test/statistics/sales?date=2026-09-09');
        await page.addScriptTag({path:root + '/public/assets/js/bootstrap.bundle.min.js'});
        await page.locator('[data-comparison-details] summary').click();
        const cell = (row, column) => page.locator(`#sales_statistics_daily_summary_tbody tr:nth-child(${row}) td:nth-child(${column})`);
        await cell(2,2).getByRole('button').waitFor();
        assert.match(await cell(2,2).innerText(), /30\.00zł.*⚠[\s\S]*Koszt częściowy/);
        assert.match(await cell(5,2).innerText(), /50\.00zł[\s\S]*Wynik częściowy/);
        assert.equal(await cell(2,4).innerText(), '40.00zł');
        assert.equal(await cell(2,4).getByRole('button').count(), 0);
        await cell(2,2).getByRole('button').click();
        const modal = page.locator('#sales-cost-warning-modal');
        await page.waitForFunction(() => document.getElementById('sales-cost-warning-modal').classList.contains('show'));
        assert.match(await modal.innerText(), /Nie skonfigurowano receptury/);
        assert.match(await modal.innerText(), /Box \(#592\)/);
        assert.match(await modal.innerText(), /<img src=x onerror=alert\(1\)>/);
        assert.equal(await modal.locator('img').count(), 0, 'Product names must be rendered as text');
        await modal.locator('.modal-footer button').click();
        await page.waitForFunction(() => document.getElementById('sales-cost-warning-modal').style.display === 'none');
        // No reliable cost remains unavailable, with accessible diagnostics.
        await page.evaluate(() => {
            fixture[0].partial_economics = {material_cost:null, material_cost_share:null, profit:null, profit_margin:null};
            fixture[0].cost_details.known_line_count = 0;
            document.querySelector('[data-refresh]').click();
        });
        await page.waitForFunction(() => document.querySelector('#sales_statistics_daily_summary_tbody').rows[1].cells[1].textContent.includes('Brak wiarygodnego kosztu'));
        assert.match(await cell(2,2).innerText(), /^—/);
        assert.equal(await cell(2,2).getByRole('button').count(), 1);
        await cell(5,2).getByRole('button').click();
        await page.waitForFunction(() => document.getElementById('sales-cost-warning-modal').classList.contains('show'));
        assert.match(await modal.innerText(), /zysk i marża zawyżone/);
        // A legitimate zero cost must remain a number.
        await page.evaluate(() => {
            fixture[0].partial_economics.material_cost = 0;
            document.querySelector('[data-refresh]').click();
        });
        await page.waitForFunction(() => document.querySelector('#sales_statistics_daily_summary_tbody').rows[1].cells[1].textContent.startsWith('0.00zł'));
        await page.evaluate(() => {
            fixture[0].partial_economics.material_cost_share = null;
            fixture[0].partial_economics.profit_margin = null;
            document.querySelector('[data-refresh]').click();
        });
        await page.waitForFunction(() => document.querySelector('#sales_statistics_daily_summary_tbody').rows[1].cells[2].textContent.includes('Brak podstawy do obliczenia procentu'));
        assert.match(await cell(5,3).innerText(), /Brak podstawy do obliczenia procentu/);
        await page.evaluate(() => {
            fixture[0] = {...fixture[1], date:fixture[0].date};
            document.querySelector('[data-refresh]').click();
        });
        await page.waitForFunction(() => !document.querySelector('#sales_statistics_daily_summary_tbody').rows[1].cells[1].querySelector('button'));
        assert.equal(await cell(2,2).innerText(), '40.00zł');
        assert.deepEqual(errors, []);
        console.log('PASS: partial/full/unavailable/zero costs, dependent profits, dialog, escaping and close button');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
