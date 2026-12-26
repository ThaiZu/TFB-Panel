// Transactions screen: search bar, together with the client type boxes. API answers are simulated.
// php tests/Sale/receipt-client-vat.php fr > /tmp/receipt.html && RECEIPT_PANEL_HTML=/tmp/receipt.html node tests/Sale/transactions-search-ui.cjs
const {chromium} = require('playwright');
const fs = require('node:fs'), path = require('node:path'), assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const types = {'.js': 'text/javascript', '.css': 'text/css', '.woff2': 'font/woff2', '.woff': 'font/woff', '.svg': 'image/svg+xml', '.png': 'image/png'};
const row = (id, total, time, client = null, b2b = 0) => ({id, ticket_key: '10301326122400' + id, total_gross_amount_after_discount: total, insert_time: time,
    id_client: client ? id : null, client_name: client, is_client_b2b: b2b, id_payment_type: 1, id_invoice: null, deferral_payment: 0, will_be_invoiced: 0});
const days = {
    '2026-12-24': [row(10, '51.00', '05:58:00'), row(11, '35.80', '06:28:51', 'HÉLÈNE EXEMPLE'), row(12, '14.70', '06:29:17', 'Exemple Un SRL', 1), row(13, '1.90', '06:36:01')],
    '2026-12-23': [row(20, '9.00', '07:00:00', 'Exemple Un SRL', 1), row(21, '35.80', '07:10:00')],
};

(async () => {
    const browser = await chromium.launch(process.env.CHROMIUM_PATH ? {executablePath: process.env.CHROMIUM_PATH} : {});
    try {
        const page = await browser.newPage({viewport: {width: 1920, height: 1080}}); page.setDefaultTimeout(5000);
        const errors = []; page.on('pageerror', e => errors.push(e.message));
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.hostname !== 'panel.test') return route.abort();
            const file = path.join(root, 'public', url.pathname.replace(/^\/panel/, ''));
            if (url.pathname.includes('/assets/') && fs.existsSync(file)) return route.fulfill({contentType: types[path.extname(file)] || 'application/octet-stream', body: fs.readFileSync(file)});
            if (url.pathname === '/panel/transactions') return route.fulfill({contentType: 'text/html', body: fs.readFileSync(process.env.RECEIPT_PANEL_HTML, 'utf8')});
            return route.fulfill({contentType: 'application/json', body: JSON.stringify(url.pathname.endsWith('/ajax/transactions') ? days[url.searchParams.get('date')] : [])});
        });
        const shot = async name => process.env.SHOTS && page.screenshot({path: path.join(process.env.SHOTS, name + '.png')});
        const shown = () => page.locator('#tickets_by_day tr:visible').evaluateAll(rows => rows.map(r => Number(r.id.replace('transaction_', ''))));
        const search = async (text, expected) => { await page.fill('#transactions_search', text); assert.deepEqual(await shown(), expected, `search "${text}"`); };
        const empty = () => page.locator('#transactions_search_empty').isVisible();

        await page.goto('http://panel.test/panel/transactions'); await page.waitForFunction(() => typeof window.api === 'function');
        await search('exemple', []); assert.equal(await empty(), false, 'no message before a day is loaded'); await page.fill('#transactions_search', '');
        await page.fill('input[type=date]', '2026-12-24'); await page.waitForSelector('#transaction_13'); await shot('search-all');

        await search('helene', [11]); await shot('search-found');
        await search('EXEMPLE', [11, 12]);
        await search('2400' + 13, [13]);
        await search('35,80', [11]); await search('35.8', [11]);
        await search('06:29', [12]);
        await search('exemple srl', [12]);
        await search('attribuer', []); assert.ok(await empty(), 'the button text is not searched');
        await search('', [10, 11, 12, 13]); assert.equal(await empty(), false);

        // With a client type box ticked, both conditions apply.
        await search('exemple', [11, 12]); await page.check('.filter-chck[value=b2b]'); assert.deepEqual(await shown(), [12]);
        // Another day keeps the search and the box.
        await page.fill('input[type=date]', '2026-12-23'); await page.waitForSelector('#transaction_20'); assert.deepEqual(await shown(), [20]);
        await page.uncheck('.filter-chck[value=b2b]'); await search('35.80', [21]);

        await page.setViewportSize({width: 390, height: 844}); await shot('search-phone');
        const box = await page.locator('#transactions_search').boundingBox(); assert.ok(box.x >= 0 && box.x + box.width <= 390, 'the field fits a phone');
        assert.deepEqual(errors, []);
        console.log('PASS transactions search: client, receipt, amount, time, accents, client type, other day and phone width');
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
