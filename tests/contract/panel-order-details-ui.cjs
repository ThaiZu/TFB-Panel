// Run PanelOrderDetailsRenderTest.php first. Business fixtures here are synthetic;
// optional PANEL_ORDER_REAL_HTML supplies a separate render from a read-only DB audit.
const {chromium} = require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs = require('fs'), path = require('path');
const base = path.resolve(__dirname, '../..');
(async () => {
    const browser = await chromium.launch({headless: true, args: ['--no-sandbox']});
    let checks = 0;
    const check = (condition, message) => { if (!condition) throw Error(message); checks++; };
    for (const width of [1440, 390]) {
        const page = await browser.newPage({viewport: {width, height: 1100}});
        const errors = [], writes = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('https://panel.test/**', route => {
            const pathname = new URL(route.request().url()).pathname;
            if (route.request().method() !== 'GET') writes.push(pathname);
            if (pathname === '/panel/client-orders') return route.fulfill({contentType: 'text/html', body: fs.readFileSync('/tmp/panel-order-details-fixture.html')});
            if (pathname === '/panel/client-orders-sources') return route.fulfill({contentType: 'text/html', body: fs.readFileSync('/tmp/panel-order-sources-fixture.html')});
            if (pathname === '/panel/client-orders-real') return route.fulfill({contentType: 'text/html', body: fs.readFileSync(process.env.PANEL_ORDER_REAL_HTML)});
            if (pathname.startsWith('/panel/assets/')) {
                const file = base + '/public/' + pathname.slice('/panel/'.length);
                if (fs.existsSync(file)) return route.fulfill({contentType: file.endsWith('.css') ? 'text/css' : file.endsWith('.js') ? 'application/javascript' : 'application/octet-stream', body: fs.readFileSync(file)});
            }
            return route.fulfill({status: 404, body: 'not found'});
        });
        await page.goto('https://panel.test/panel/client-orders');
        await page.locator('[data-order-toggle="order-details-11392"]').click();
        check(await page.locator('#order-details-11392').isVisible(), 'Details expand');
        check((await page.locator('#order-details-11392').textContent()).includes('billing@example.test'), 'Billing contact visible');
        await page.locator('#order-search').fill('partnerzy');
        check(await page.locator('[data-order-row="11392"]').isVisible() && !await page.locator('[data-order-row="10"]').isVisible(), 'Company search');
        await page.locator('#order-search').fill('spotkanie zespolu');
        check(await page.locator('[data-order-row="11392"]').isVisible(), 'Offer search ignores Polish diacritics');
        await page.locator('#order-search').fill('PL1234567890');
        check(await page.locator('[data-order-row="11392"]').isVisible(), 'Tax number search');
        await page.locator('#order-search').fill('nothing-matches');
        check(!await page.locator('#order-details-11392').isVisible() && await page.locator('#order-filter-empty').isVisible(), 'Filtering hides expanded details');
        await page.locator('#order-search').fill('');
        await page.locator('[data-order-source][value="internal"]').click();
        check(await page.locator('[data-order-row="11392"]').isVisible() && !await page.locator('[data-order-row="10"]').isVisible(), 'Source filter shows webshop only');
        check(new URL(page.url()).searchParams.get('sources') === 'webshop', 'Source filter stored in URL');
        await page.locator('[data-order-filter="new"]').click();
        check(new URL(page.url()).searchParams.get('sources') === 'webshop', 'Source filter persists across status switch');
        await page.screenshot({path: '/tmp/panel-order-details-' + width + '.png', fullPage: true});
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2), 'No page overflow ' + width);
        await page.goto('https://panel.test/panel/client-orders-sources');
        const tiles = () => page.locator('[data-order-filter]').evaluateAll(cards => Object.fromEntries(cards.map(card => [card.dataset.orderFilter, card.querySelector('strong').textContent])));
        const sameTiles = async (expected, message) => { const actual = await tiles(); check(Object.entries(expected).every(([key, count]) => actual[key] === String(count)), message + ' ' + JSON.stringify(actual)); };
        const notice = page.locator('[data-unpaid-notice]');
        await sameTiles({orders: 3, new: 2, picked_up: 1, unpaid: 1}, 'Tiles count both sources');
        await page.locator('[data-order-source][value="internal"]').click();
        await sameTiles({orders: 1, new: 1, picked_up: 0, unpaid: 1}, 'Tiles count webshop only');
        check(await page.locator('[data-order-row]:visible').count() === 1, 'List matches the webshop tile');
        await page.locator('#order-search').fill('nothing-matches');
        await sameTiles({orders: 1}, 'Search does not change the tiles');
        await page.locator('#order-search').fill('');
        await page.locator('[data-order-source][value="internal"]').click();
        await page.locator('[data-order-source][value="webshop"]').click();
        await sameTiles({orders: 2, new: 1, picked_up: 1, unpaid: 0}, 'Tiles count store only');
        check(!await notice.isVisible(), 'No unpaid notice without unpaid orders');
        await page.goBack();
        await sameTiles({orders: 3, new: 2, picked_up: 1, unpaid: 1}, 'Back restores the tiles');
        check(await notice.isVisible(), 'Back restores the unpaid notice');
        check(errors.length === 0, 'No JS errors: ' + errors.join(','));
        check(writes.length === 0, 'Reading/filtering performs no writes');
        if (process.env.PANEL_ORDER_REAL_HTML) {
            await page.goto('https://panel.test/panel/client-orders-real');
            await page.locator('[data-order-toggle="order-details-11392"]').click();
            const content = await page.locator('#order-details-11392').textContent();
            check(content.includes('Firma pokazowa') && content.includes('Centrala'), 'Real office/company visible');
            check(content.includes('2,00') && content.includes('0,50'), 'Real offer prices visible');
            check((await page.locator('[data-order-row="11390"] [data-payment-kind]').textContent()).includes('Płatność przy odbiorze'), 'Real shop method label');
            await page.screenshot({path: '/tmp/panel-order-details-real-' + width + '.png', fullPage: true});
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2), 'Real view no page overflow');
        }
        await page.close();
    }
    await browser.close();
    console.log('PASS: ' + checks + ' order details browser checks');
})().catch(error => {console.error(error); process.exit(1);});
