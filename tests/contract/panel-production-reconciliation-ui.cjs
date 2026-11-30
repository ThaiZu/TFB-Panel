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
const product = (id, name, quantities, warnings = []) => ({
    product_id: id, name, unit: 'piece', opening_quantity: '5.0000', production_quantity: '6.0000',
    other_quantity: '0.0000', subsequent_quantity: '0.0000', sold_quantity: '2.0000', expected_quantity: '9.0000', warnings, ...quantities,
});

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
        let approvable = true;
        let snapshot = {
            shop_id: 41, shop_name: 'Pilot Test Store', date, today: date,
            pilot_enabled: app !== 'admin', can_configure: app === 'admin', can_approve: true,
            status: 'open', version: 'old', warnings: [], approval: null,
            lines: [
                product(101, 'Pilot Bread', {counted_quantity: '9.0000', difference: '0.0000', current_quantity: '9.0000', adjustment_quantity: '0.0000'}),
                product(102, 'Sale only <img src=x>', {counted_quantity: null, current_quantity: '0.0000'}, ['missing_opening','missing_count']),
            ],
        };

        await page.route('https://pilot.test/**', async route => {
            const request = route.request();
            const target = new URL(request.url());
            if (target.pathname.includes('/assets/')) {
                const file = path.join(assetRoot, target.pathname.slice(target.pathname.indexOf('/assets/') + 1));
                const supported = {'.js':'application/javascript','.css':'text/css'};
                const contentType = supported[path.extname(file)];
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
                const day = target.searchParams.get('date');
                if (day) assert.equal(day, date);
                return route.fulfill({json: {success: true, data: {...snapshot, can_approve: approvable}}});
            }
            assert.equal(request.headers()['x-csrf-token'], 'test-proof');
            const command = request.postDataJSON();
            requests.push(command);
            if (sellBeforeApproval) {
                sellBeforeApproval = false;
                snapshot = {...snapshot, version: 'new'};
                snapshot.lines[0] = {...snapshot.lines[0], sold_quantity: '2.5000', expected_quantity: '8.5000',
                    current_quantity: '8.7500', subsequent_quantity: '0.2500', can_recount_now: true,
                    counted_at_utc: '2026-11-30T19:37:00Z'};
                return route.fulfill({status: 409, json: {success:false}});
            }
            if (responseLost) {
                responseLost = false;
                return route.abort();
            }
            snapshot = {...snapshot, version: 'approved', status: 'approved', can_approve: false, approval: {
                approved_at: '2026-11-30T19:40:00Z', approved_by: {id: 1, name:'Pilot Employee'},
                lines: [{product_id: 101, confirmed_quantity: '8.0000', reason:'spis', adjustment_quantity:'-0.5000'}],
            }};
            approvable = false;
            snapshot.lines[0].current_quantity = '8.2500';
            return route.fulfill({json: {success:true, data:snapshot}});
        });
        await page.goto(url + "?shop_id=99");
        await page.getByText('Pilot Test Store',{exact: true}).waitFor();

        if (app === 'admin') {
            assert.equal(await page.locator('[data-review]').isVisible(), false);
            await page.locator('[data-pilot-toggle]').click();
            await page.locator('[data-review]').waitFor();
            assert.deepEqual(settings, [{enabled:true}]);
        } else {
            assert.equal(await page.locator('[data-pilot-toggle]').count(), 0);
        }

        approvable = false;
        const configurable = snapshot.can_configure;
        snapshot.can_configure = false;
        await page.reload();
        await page.getByText('Pilot Test Store',{exact:true}).waitFor();
        assert.equal(await page.locator('[data-review]').isVisible(),false);
        assert.equal(await page.locator('[data-pilot-toggle]').isVisible(),false);

        approvable = true;
        snapshot.can_configure = configurable;
        await page.reload();
        await page.locator('[data-review]').waitFor();
        const rows = page.locator('[data-lines] tr');
        const bread = rows.first();
        assert.equal(await rows.count(), 2);
        assert.equal(await page.locator('[data-reconciliation]').getAttribute('lang'), 'pl');
        await page.locator('[data-filter]').check();
        assert.equal(await bread.isVisible(), false);
        assert.equal(await rows.last().isVisible(), true);
        assert.equal(await rows.last().locator('img').count(), 0);

        await page.getByRole('button',{name:'Sprawdź korektę',exact:true}).click();
        await page.getByText('Wpisz nieujemną ilość',{exact:false}).waitFor();
        const actual = bread.locator('input').first();
        await rows.last().locator('input').first().fill('0');
        await actual.fill('8');
        await bread.locator('input[type=text]').last().fill('spis');

        await page.locator('[data-review]').click();
        const dialog = page.locator('[data-review-dialog]');
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8\s+-1/);
        assert.equal(requests.length, 0);
        await page.locator('[data-approve]').click();
        await page.getByText('Dane zmieniły się od otwarcia.',{exact:false}).waitFor();
        assert.equal(await bread.locator('input').first().inputValue(),'8');
        assert.equal(await bread.locator('input[type=text]').last().inputValue(),'spis');
        assert.equal(requests.length, 1);

        await page.setViewportSize({width: 780, height: 950});
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        await page.locator('[data-review]').click();
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8,25\s+-0,5/);
        await page.locator('[data-approve]').click();
        await page.getByText('Wynik zapisu jest nieznany.',{exact:false}).waitFor();
        await page.locator('[data-approve]').click();
        await page.getByText('Rozliczenie zostało zatwierdzone.',{exact:true}).waitFor();
        assert.deepEqual(requests[1], requests[2]);
        assert.equal(requests[1].version, 'new');
        assert.deepEqual(requests[1].lines[0], {product_id:101, confirmed_quantity:'8', reason:'spis'});
        assert.equal(await page.locator('[data-review]').isVisible(), false);
        assert.match(await page.locator('[data-approval]').innerText(), /Pilot Employee/);
        assert.match(await bread.innerText(), /-0,5/);

        snapshot.status = 'review_required';
        await page.reload();
        await page.getByText('Wymaga ponownej weryfikacji',{exact:true}).waitFor();
        assert.match(await page.locator('[data-approval]').innerText(), /Pilot Employee/);
        approvable = true;
        snapshot.lines[0] = {...snapshot.lines[0], requires_recount: true, warnings: ['unposted_sale_after_count']};
        await page.reload();
        await page.locator('[data-review]').waitFor();
        await page.locator('[data-review]').click();
        await page.getByText('Przelicz ten produkt i wpisz nową ilość przed zatwierdzeniem.', {exact:true}).waitFor();
        await bread.getByRole('checkbox', {name:'Przeliczono ponownie teraz · Pilot Bread'}).check();
        await rows.last().locator('input').first().fill('0');
        await bread.locator('input[type=text]').last().fill('');
        await page.locator('[data-review]').click();
        await page.getByText('Podaj powód ponownego spisu.', {exact:true}).waitFor();
        await bread.locator('input[type=text]').last().fill('Ponowny spis');
        await page.locator('[data-review]').click();
        assert.match(await dialog.innerText(), /Pilot Bread\s+8\s+8\s+-0,25/);
        await page.locator('[data-approve]').click();
        await page.getByText('Rozliczenie zostało zatwierdzone.', {exact:true}).waitFor();
        assert.equal(requests.at(-1).lines[0].recounted_now, true);
        assert.deepEqual(errors, []);
        console.log(app + ' reconciliation UI: validated CSRF, roles, filter, editable quantities, reason, stale data, retry ID, approval audit and narrow layout.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
