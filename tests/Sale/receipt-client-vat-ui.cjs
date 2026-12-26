// « Attribuer le reçu »: add a B2B client from a VAT number. API answers are simulated.
// php tests/Sale/receipt-client-vat.php fr > /tmp/receipt.html && RECEIPT_PANEL_HTML=/tmp/receipt.html node tests/Sale/receipt-client-vat-ui.cjs
const {chromium} = require('playwright');
const fs = require('node:fs'), path = require('node:path'), assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const types = {'.js': 'text/javascript', '.css': 'text/css', '.woff2': 'font/woff2', '.woff': 'font/woff', '.svg': 'image/svg+xml', '.png': 'image/png'};
const company = {company_name: 'Boulangerie Modèle SRL', street: 'Rue Exemple', street_number: '1', zip: '1000', city: 'Bruxelles', tax_number: 'BE0123456749'};

(async () => {
    const browser = await chromium.launch(process.env.CHROMIUM_PATH ? {executablePath: process.env.CHROMIUM_PATH} : {});
    try {
        const page = await browser.newPage({viewport: {width: 1920, height: 1080}});
        page.setDefaultTimeout(5000);
        const errors = []; page.on('pageerror', e => errors.push(e.message));
        const calls = []; let lookup, create, list, hold = null;
        await page.route('**/*', async route => {
            const url = new URL(route.request().url()), method = route.request().method();
            const json = (body, status = 200) => route.fulfill({status, contentType: 'application/json', body: JSON.stringify(body)});
            if (url.hostname !== 'panel.test') return route.abort();
            if (url.pathname.startsWith('/panel/ajax/b2b/clients') || (method === 'PATCH' && url.pathname.includes('/ajax/transactions/'))) {
                calls.push([method, url.pathname.replace('/panel/ajax', ''), route.request().postDataJSON()]);
            }
            if (url.pathname.endsWith('/vat-lookup')) { if (hold) await hold; return json(...lookup); }
            if (url.pathname.endsWith('/ajax/b2b/clients')) return method === 'POST' ? json(...create) : json({success: true, data: list});
            if (method === 'PATCH') return json({success: true, code: 200});
            if (url.pathname.endsWith('/ajax/transactions')) return json([501, 502].map(id => ({id, id_client: null, receipt_number: 'T' + id, amount: 12.5, value: 12.5, products: []})));
            const file = path.join(root, 'public', url.pathname.replace(/^\/panel/, ''));
            if (url.pathname.includes('/assets/') && fs.existsSync(file)) return route.fulfill({contentType: types[path.extname(file)] || 'application/octet-stream', body: fs.readFileSync(file)});
            if (url.pathname === '/panel/transactions') return route.fulfill({contentType: 'text/html', body: fs.readFileSync(process.env.RECEIPT_PANEL_HTML, 'utf8')});
            return json([]);
        });
        const shot = async name => process.env.SHOTS && page.screenshot({path: path.join(process.env.SHOTS, name + '.png')});
        const selected = () => page.locator('#select_b2b_client').inputValue();
        const error = () => page.locator('#b2b_vat_error').innerText();
        const open = async () => { await page.evaluate(() => runAssignTicket(501)); await page.waitForSelector('#assign_client_modal.show'); };
        const check = async vat => { await page.fill('#b2b_vat_input', vat); await page.click('#b2b_vat_check'); };

        await page.goto('http://panel.test/panel/transactions');
        await page.waitForFunction(() => typeof window.api === 'function');
        await page.fill('input[type=date]', '2026-12-24'); await page.waitForSelector('#transaction_501');
        await open(); await page.waitForTimeout(400);
        await shot('1-closed');

        // The panel opens on the field, and the receipt cannot go to the client still shown in the list.
        await page.click('#b2b_vat_toggle');
        assert.equal(await page.evaluate(() => document.activeElement.id), 'b2b_vat_input');
        assert.ok(await page.locator('#assign_ticket_button').isDisabled());

        // Mistakes are explained without calling the server.
        await page.click('#b2b_vat_check'); assert.notEqual(await error(), '');
        await check('12'); assert.match(await error(), /BE0123456789/);
        assert.equal(calls.length, 0);

        // Unknown number: the API client puts the reason in `description` and leaves `message` empty.
        lookup = [{success: false, code: 404, message: '', description: 'VAT_NOT_FOUND'}, 404];
        await check('BE0999999999'); await page.waitForFunction(() => document.getElementById('b2b_vat_error').textContent.includes('VIES'));

        // New company: check with Enter, read the name, add it. It is then selected.
        lookup = [{success: true, data: company}]; create = [{success: true, inserted_id: null, data: {id: 77, ...company}}, 201];
        await page.fill('#b2b_vat_input', '0123.456.749'); await page.press('#b2b_vat_input', 'Enter');
        await page.waitForSelector('#b2b_vat_result:not(.d-none)');
        assert.deepEqual(calls.at(-1), ['POST', '/b2b/clients/vat-lookup', {vat_number: 'BE0123456749'}]);
        assert.equal(await page.locator('#b2b_vat_company').innerText(), company.company_name);
        assert.equal(await page.locator('#b2b_vat_address').innerText(), 'Rue Exemple 1, 1000 Bruxelles');
        assert.ok(await page.locator('#assign_ticket_button').isDisabled());
        await shot('2-found');
        await page.click('#b2b_vat_add'); await page.waitForSelector('#b2b_vat_panel', {state: 'hidden'});
        assert.deepEqual(calls.at(-1), ['POST', '/b2b/clients', {vat_number: 'BE0123456749'}]);
        assert.equal(await selected(), '77');
        await page.waitForTimeout(3500); await shot('3-added');
        await page.click('#assign_ticket_button'); await page.waitForSelector('#assign_client_modal', {state: 'hidden'});
        assert.deepEqual(calls.at(-1), ['PATCH', '/transactions/501', {id_client: '77'}]);
        assert.equal(await page.locator('#transaction_501').locator('td').nth(6).innerText(), company.company_name);

        // Company that is already a client: selected directly, nothing is created.
        await open(); await page.click('#b2b_vat_toggle'); calls.length = 0;
        lookup = [{success: true, data: {...company, already_added: 1}}]; list = [{id: 12, company_name: 'Exemple Deux SA', tax_number: 'BE 0123.456.749'}];
        await check('BE0123456749'); await page.waitForSelector('#b2b_vat_panel', {state: 'hidden'});
        assert.equal(await selected(), '12');
        assert.ok(!calls.some(([method, url]) => method === 'POST' && url === '/b2b/clients'));

        // Refused creation: the reason stays visible and the list is unchanged.
        await page.click('#b2b_vat_toggle'); lookup = [{success: true, data: company}]; create = [{success: false, message: '', description: 'CLIENT_ALREADY_EXISTS'}, 409];
        await check('BE0123456749'); await page.waitForSelector('#b2b_vat_result:not(.d-none)'); await page.click('#b2b_vat_add');
        await page.waitForFunction(() => document.getElementById('b2b_vat_error').textContent !== '');
        assert.equal(await page.locator('#select_b2b_client option').count(), 3);

        // Created without an id in the answer: found again through the shop's list.
        create = [{success: true, data: {}}, 201]; list = [{id: 78, company_name: company.company_name, tax_number: '0123456749'}];
        await page.click('#b2b_vat_add'); await page.waitForSelector('#b2b_vat_panel', {state: 'hidden'}); assert.equal(await selected(), '78');

        // Closing the panel gives the list back, and a late answer changes nothing.
        let release; hold = new Promise(done => { release = done; });
        await page.click('#b2b_vat_toggle'); await check('BE0123456749'); await page.click('#b2b_vat_toggle'); release(); hold = null; await page.waitForTimeout(200);
        assert.ok(await page.locator('#b2b_vat_panel').isHidden()); assert.ok(await page.locator('#assign_ticket_button').isEnabled()); assert.ok(await page.locator('#select_b2b_client').isEnabled());

        // B2C chosen: the button is off, the B2B list too, and the receipt can be assigned.
        await page.click('#b2b_vat_toggle'); await page.check('#b2c_client');
        assert.ok(await page.locator('#b2b_vat_toggle').isDisabled()); assert.ok(await page.locator('#select_b2b_client').isDisabled());
        assert.ok(await page.locator('#b2b_vat_panel').isHidden()); assert.ok(await page.locator('#assign_ticket_button').isEnabled());

        // Phone width: nothing sticks out of the window.
        await page.check('#b2b_client'); await page.setViewportSize({width: 390, height: 844}); lookup = [{success: true, data: company}];
        await page.click('#b2b_vat_toggle'); await check('BE0123456749'); await page.waitForSelector('#b2b_vat_result:not(.d-none)'); await page.waitForTimeout(300); await shot('4-phone');
        const frame = await page.locator('#assign_client_modal .table-responsive').evaluate(el => ({inner: el.scrollWidth, outer: el.clientWidth}));
        assert.ok(frame.inner <= frame.outer, `the window does not scroll sideways (${frame.inner} > ${frame.outer})`);

        assert.deepEqual(errors, []);
        console.log('PASS receipt client: VAT check, creation, existing client, refusals, late answer, B2C and phone width');
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
