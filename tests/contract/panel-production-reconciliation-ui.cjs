const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const app = process.argv[2] || 'panel';
const repo = path.resolve(process.argv[3] || path.join(__dirname, '../..'));
const fixture = fs.readFileSync(process.argv[4], 'utf8');
const assetRoot = path.join(repo, 'public');
const date = '2026-11-30';
const url = 'https://pilot.test/' + app + (app === 'admin' ? '/shops/41/production-reconciliation' : '/production/reconciliation');
const product = (id, name, quantities = {}, warnings = []) => ({
    product_id: id, name, unit: 'piece', opening_quantity: '5.0000', production_quantity: '6.0000',
    other_quantity: '0.0000', subsequent_quantity: '0.0000', sold_quantity: '2.0000', expected_quantity: '9.0000',
    counted_quantity: '9.0000', current_quantity: '9.0000', adjustment_quantity: '0.0000', warnings, ...quantities,
});

async function assertSticky(table, horizontal = false) {
    const metrics = await table.evaluate((scroller, scrollSideways) => {
        scroller.scrollTop = 600;
        if (scrollSideways) scroller.scrollLeft = 120;
        const header = scroller.querySelector('thead th').getBoundingClientRect();
        const productCell = scroller.querySelector('tbody tr[data-product-row]:not([hidden]) td').getBoundingClientRect();
        const scrollBox = scroller.getBoundingClientRect();
        return {top: header.top - scrollBox.top, left: header.left - productCell.left, y: scroller.scrollTop, x: scroller.scrollLeft};
    }, horizontal);
    assert.ok(metrics.y > 500, JSON.stringify(metrics));
    assert.ok(Math.abs(metrics.top - 1) <= 1, JSON.stringify(metrics));
    assert.ok(Math.abs(metrics.left) < 1, JSON.stringify(metrics));
    if (horizontal) assert.ok(metrics.x > 0, JSON.stringify(metrics));
}

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || '/usr/bin/chromium',
        args: ['--no-sandbox'],
    });
    try {
        const context = await browser.newContext({viewport: {width: 1920, height: 1080}});
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const requests = [];
        const settings = [];
        let sellBeforeApproval = true;
        let responseLost = true;
        let approvable = false;
        const lines = [
            product(101, 'Pilot Bread', {sku: 'BAK-ABC', current_quantity: '8.5000', subsequent_quantity: '0.2500'}),
            product(102, 'Sale only <img src=x>', {opening_quantity: null, counted_quantity: null, current_quantity: '0.0000', expected_quantity: null}, ['missing_opening', 'missing_count']),
            product(103, 'Stock movement', {production_quantity: '0.0000', sold_quantity: '0.0000', other_quantity: '4.0000'}),
            product(104, 'Fully refunded', {production_quantity: '0.0000', sold_quantity: '0.0000', gross_sold_quantity: '2.0000', refunded_quantity: '2.0000'}, ['refund_distinct_from_return']),
            ...Array.from({length: 316}, (_, i) => product(200 + i, 'Test Product ' + i)),
        ];
        let snapshot = {
            shop_id: 41, shop_name: 'Pilot Test Store', date, today: date,
            pilot_enabled: app !== 'admin', can_configure: app === 'admin',
            status: 'open', version: 'old', warnings: ['open_kitchen_day'], approval: null, lines,
        };
        await page.route('https://pilot.test/**', async route => {
            const request = route.request();
            const target = new URL(request.url());
            if (target.pathname.includes('/assets/')) {
                const file = path.join(assetRoot, target.pathname.slice(target.pathname.indexOf('/assets/') + 1));
                const contentType = {'.js': 'application/javascript', '.css': 'text/css'}[path.extname(file)];
                return contentType && fs.existsSync(file) ? route.fulfill({path: file, contentType}) : route.abort();
            }
            if (!target.pathname.includes('/ajax/')) return route.fulfill({body: fixture, contentType: 'text/html'});
            if (target.pathname.endsWith('/settings')) {
                settings.push(request.postDataJSON());
                assert.equal(request.method(), 'PATCH');
                assert.equal(request.headers()['x-csrf-token'], 'test-proof');
                snapshot.pilot_enabled = settings.at(-1).enabled;
                return route.fulfill({json: {success: true, data: {pilot_enabled: snapshot.pilot_enabled}}});
            }
            if (request.method() === 'GET') {
                assert.ok(!target.searchParams.has('shop_id'));
                if (target.searchParams.has('date')) assert.equal(target.searchParams.get('date'), date);
                return route.fulfill({json: {success: true, data: {...snapshot, can_approve: approvable}}});
            }
            assert.equal(request.headers()['x-csrf-token'], 'test-proof');
            const command = request.postDataJSON();
            requests.push(command);
            assert.equal(command.lines.length, lines.length, 'All lines must be submitted regardless of filters');
            if (sellBeforeApproval) {
                sellBeforeApproval = false;
                snapshot.version = 'new';
                snapshot.lines[0] = {...snapshot.lines[0], sold_quantity: '2.5000', expected_quantity: '8.5000',
                    current_quantity: '8.7500', can_recount_now: true,
                    counted_at_utc: '2026-11-30T19:37:00Z', kitchen_counted_at_utc: '2026-11-30T19:37:00Z'};
                return route.fulfill({status: 409, json: {success: false}});
            }
            if (responseLost) {
                responseLost = false;
                return route.abort();
            }
            snapshot = {...snapshot, version: 'approved', status: 'approved', can_approve: false, approval: {
                approved_at: '2026-11-30T19:40:00Z', approved_by: {id: 1, name: 'Pilot Employee'},
                lines: command.lines.map(line => ({...line, adjustment_quantity: line.product_id === 101 ? '-0.5000' : '0.0000'})),
            }};
            approvable = false;
            snapshot.lines[0].current_quantity = '8.2500';
            return route.fulfill({json: {success: true, data: snapshot}});
        });
        await page.goto(url + '?shop_id=99');
        await page.getByText('Pilot Test Store', {exact: true}).waitFor();
        const review = page.locator('[data-review]');
        const approve = page.locator('[data-approve]');
        const dialog = page.locator('[data-review-dialog]');
        const table = page.locator('[data-table]');
        const rows = table.locator('[data-product-row]');
        const shown = table.locator('[data-product-row]:visible');
        const bread = rows.nth(0);
        const breadDetails = table.locator('[data-detail-row]').nth(0);
        const sale = rows.nth(1);
        const stock = rows.nth(2);
        const refund = rows.nth(3);
        const search = page.locator('[data-search]');
        const range = page.locator('[data-range]');
        const status = page.locator('[data-status-filter]');
        const summary = page.locator('[data-summary]');
        const reset = page.locator('[data-reset-filters]');
        const actual = bread.getByRole('textbox');
        const reason = breadDetails.getByRole('textbox');
        assert.equal(await page.locator('[data-reconciliation]').getAttribute('lang'), 'pl');

        if (app === 'admin') {
            await page.locator('[data-pilot-toggle]').click();
            await page.getByText('Do rozliczenia', {exact: true}).waitFor();
            assert.deepEqual(settings, [{enabled: true}]);
        } else {
            assert.equal(await page.locator('[data-pilot-toggle]').count(), 0);
        }
        assert.equal(await review.isVisible(), false);
        assert.equal(await actual.count(), 0);
        assert.match(await bread.innerText(), /Spis Kitchen 9 · do zatwierdzenia/);
        await page.getByText('Zamknij bieżący dzień w Kitchen przed zatwierdzeniem.').waitFor();

        approvable = true;
        snapshot.warnings = [];
        await page.reload();
        await review.waitFor();
        assert.deepEqual(await table.locator('th').allTextContents(), ['Produkt', 'Produkcja', 'Sprzedaż netto', 'Stan oczekiwany', 'Stan potwierdzony', 'Różnica', 'Stan w magazynie']);
        assert.equal(await shown.count(), 319);
        assert.equal(await stock.isVisible(), false);
        assert.equal(await refund.isVisible(), true);
        assert.equal(await sale.locator('img').count(), 0);
        assert.match(await sale.innerText(), /Brak danych/);
        assert.equal(await sale.locator('td').last().innerText(), '0');
        assert.equal(await summary.innerText(), 'Widoczne 319 z 320 · Rozbieżności 0 · Braki danych 1');
        await range.selectOption('all');
        assert.equal(await shown.count(), 320);
        await search.fill('#103');
        assert.equal(await shown.count(), 1);
        assert.equal(await stock.isVisible(), true);
        await range.selectOption('activity');
        await page.getByText('Brak produktów pasujących do filtrów.').waitFor();
        await reset.click();
        await status.selectOption('missing');
        assert.equal(await shown.count(), 1);
        assert.equal(await sale.isVisible(), true);
        await search.fill('bak-abc');
        await page.getByText('Brak produktów pasujących do filtrów.').waitFor();
        await reset.click();
        await status.selectOption('other');
        assert.equal(await refund.isVisible(), true);
        assert.equal(await bread.isVisible(), true);
        await reset.click();
        await assertSticky(table);
        await table.evaluate(el => { el.scrollTop = 0; });

        await actual.fill('8');
        await bread.getByRole('button').click();
        assert.equal(await bread.locator('td').nth(5).innerText(), '-1');
        assert.match(await breadDetails.innerText(), /Korekta magazynu\s+-0,25/);
        await reason.fill('spis');
        await status.selectOption('mismatch');
        assert.equal(await shown.count(), 1);
        await search.fill('other');
        await reset.click();
        assert.equal(await actual.inputValue(), '8');
        assert.equal(await reason.inputValue(), 'spis');
        assert.equal(await breadDetails.isVisible(), true);

        await status.selectOption('mismatch');
        await review.click();
        await page.getByText('Wpisz nieujemną ilość', {exact: false}).waitFor();
        assert.equal(await range.inputValue(), 'all');
        await sale.getByRole('textbox').fill('0');
        await search.fill('bak-abc');
        await review.click();
        assert.equal(await dialog.locator('[data-preview] tr').count(), 320);
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8,25\s+-0,25/);
        await approve.click();
        await page.getByText('Dane zmieniły się od otwarcia.', {exact: false}).waitFor();
        assert.equal(await actual.inputValue(), '8');
        assert.equal(await reason.inputValue(), 'spis');
        assert.equal(requests.length, 1);

        await page.setViewportSize({width: 720, height: 950});
        await reset.click();
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        await assertSticky(table, true);
        await search.fill('bak-abc');
        await review.click();
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8,25\s+-0,5/);
        await approve.click();
        await page.getByText('Wynik zapisu jest nieznany.', {exact: false}).waitFor();
        await approve.click();
        await page.getByText('Rozliczenie zostało zatwierdzone.', {exact: true}).waitFor();
        assert.deepEqual(requests[1], requests[2]);
        assert.equal(requests[1].version, 'new');
        assert.deepEqual(requests[1].lines[0], {product_id: 101, confirmed_quantity: '8', reason: 'spis'});
        assert.equal(await review.isVisible(), false);
        assert.match(await page.locator('[data-approval]').innerText(), /Pilot Employee/);
        assert.match(await breadDetails.innerText(), /Zapisana korekta magazynu\s+-0,5/);

        snapshot.status = 'review_required';
        approvable = true;
        snapshot.lines[0] = {...snapshot.lines[0], requires_recount: true, warnings: ['unposted_sale_after_count']};
        await page.reload();
        await page.getByText('Wymaga ponownej weryfikacji', {exact: true}).waitFor();
        await review.click();
        await page.getByText('Przelicz ten produkt i wpisz nową ilość przed zatwierdzeniem.', {exact: true}).waitFor();
        await breadDetails.getByRole('checkbox').check();
        await reason.fill('');
        await review.click();
        await page.getByText('Podaj powód ponownego spisu.', {exact: true}).waitFor();
        await reason.fill('Ponowny spis');
        await review.click();
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8\s+-0,25/);
        await approve.click();
        await page.getByText('Rozliczenie zostało zatwierdzone.', {exact: true}).waitFor();
        assert.equal(requests.at(-1).lines[0].recounted_now, true);
        assert.deepEqual(errors, []);
        console.log(app + ': 320 products, filters, sticky headers, divergent quantities, full approval, stale data, retries and recount passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
