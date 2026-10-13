// Mocked transport; verifies the real wizard, Choices and payload, never real mail/DB.
const {chromium} = require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs = require('fs'), path = require('path');
const base = path.resolve(__dirname, '../..');
(async () => {
    const browser = await chromium.launch({headless: true, args: ['--no-sandbox']});
    let checks = 0;
    const check = (condition, message) => { if (!condition) throw Error(message); checks++; };
    for (const width of [1440, 390]) {
        const page = await browser.newPage({viewport: {width, height: 1000}});
        const errors = [], writes = [];
        page.on('pageerror', error => errors.push(error.message));
        const options = {companies: [{id: 9, name: 'Firma testowa', tax_number: 'BE0123456789', email: 'contact@example.test', phone: '+3212345678', street: 'Rue Test', street_number: '1', zip: '1000', city: 'Bruxelles', country: 'BE'}], clients: [{id: 3, name: 'Jan', surname: 'Test', email: 'jan@example.test'}, {id: 4, name: 'Jan', surname: 'Bez adresu', email: ''}], products: [], routes: [{id: 8, name: 'Poranna'}], vouchers: [{id: 5, code: 'WELCOME', name: 'Welcome voucher', valid_from: '2026-09-11', valid_to: '2026-10-11'}, {id: 6, code: 'SECOND', name: 'Second voucher'}], department_presets: ['Marketing', 'Bureau', 'Production', 'Direction', 'Accueil', 'Logistique', 'Cuisine']};
        await page.route('https://panel.test/**', async route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/panel/offices') return route.fulfill({contentType: 'text/html', body: fs.readFileSync('/tmp/panel-offices-fixture.html')});
            if (url.pathname.startsWith('/panel/assets/')) {
                const file = base + '/public/' + url.pathname.slice('/panel/'.length);
                return route.fulfill({contentType: file.endsWith('.css') ? 'text/css' : file.endsWith('.js') ? 'application/javascript' : 'application/octet-stream', body: fs.readFileSync(file)});
            }
            let data = {offices: []};
            if (url.pathname.endsWith('/options')) data = options;
            if (url.pathname.endsWith('/vies')) data = {company_name: 'Official company name', tax_number: 'BE0123456789'};
            if (url.pathname.endsWith('/geo/autocomplete')) data = {available: true, suggestions: [{id: 'place1', label: 'Google street 1, Warszawa'}]};
            if (url.pathname.endsWith('/geo/place')) data = {available: true, place: {verified: true, place_id: 'place1', street: 'Google street', street_number: '1', postal_code: '01-234', city: 'Warszawa', country: 'PL', lat: 52.2, lng: 21.0}};
            if (url.pathname.endsWith('/geo/postcodes')) data = {available: true, localities: [{city: 'Warszawa', postal_code: '01-234', country: 'PL'}]};
            if (route.request().method() !== 'GET') {
                writes.push({path: url.pathname, data: route.request().postDataJSON()});
                if (url.pathname.endsWith('/onboard')) {
                    const payload = route.request().postDataJSON();
                    data = {office: {id: 10}, onboarding: {notifications: payload.send_summary || payload.send_membership ? {status:'queued',summary:payload.send_summary ? 1 : 0,membership:payload.send_membership ? 2 : 0} : {status:'skipped',summary:0,membership:0}}};
                }
            }
            return route.fulfill({contentType: 'application/json', body: JSON.stringify({success: true, data})});
        });
        await page.goto('https://panel.test/panel/offices');
        await page.locator('[data-new-office]').click();
        check(await page.locator('#office-editor .choices').count() === 1, 'Company uses actual Choices');
        await page.locator('#office-editor .choices__inner').click();await page.locator('#office-editor .choices__list--dropdown [data-value="9"]').click();
        check(await page.locator('[name=tax_number]').inputValue() === 'BE0123456789', 'Company tax number copied');
        check(await page.locator('[data-step="0"] [name=status]').count() === 0 && await page.locator('[data-step="0"] [name=contact_email]').count() === 0, 'Step one excludes status and contact fields');
        check(await page.locator('[data-step="0"] a[href*="b2b"]').count() === 0, 'No B2B navigation diversion');
        await page.locator('[name=segment]').selectOption('corporate');
        await page.locator('[name=payment_terms]').selectOption('Différé');
        check(await page.locator('[name=payment_terms] option').count() === 3, 'Payment terms use the two default choices and a placeholder');
        await page.locator('[name=credit_limit]').fill('1000');
        await page.screenshot({path:'/tmp/panel-office-wizard-step1-'+width+'.png'});
        await page.locator('[data-onboard-action=vies]').click();
        await page.waitForFunction(() => document.querySelector('[data-vies-result]').textContent.includes('Official company name'));
        await page.locator('[name=tax_number]').fill('BE0123456788');
        check(await page.locator('[data-vies-result]').textContent() === '', 'Editing VAT clears old verification');
        await page.locator('[name=tax_number]').fill('BE0123456789');
        await page.locator('[data-next]').click();
        await page.locator('[name=contact_name]').fill('Osoba Kontaktowa');
        await page.locator('[name=contact_function]').fill('Purchasing specialist');
        check(await page.locator('[name=contact_function]').getAttribute('type') === 'text', 'Contact position is free text');
        await page.locator('[data-next]').click();
        await page.locator('[name=name]').fill('Biuro testowe');
        await page.locator('[data-site-field=address]').fill('Google street');
        await page.locator('[data-onboard-action=geo-place]').click();
        await page.waitForFunction(() => document.querySelector('[data-site-field=postal_code]').value === '01-234');
        check(await page.locator('[data-site-field=city]').inputValue() === 'Warszawa', 'Google selection fills full postal code and locality');
        await page.locator('[data-site-field=building]').fill('Building A');
        await page.locator('[data-site-field=floor]').fill('2');
        await page.locator('[data-site-field=route_id]').selectOption('8');
        await page.locator('[data-site-field=access_minutes]').fill('5');
        await page.locator('[data-site-field=address]').fill('Manual street 2');
        await page.locator('[name=delivery_window_start]').fill('09:00');
        await page.locator('[name=delivery_window_end]').fill('10:00');
        await page.locator('[name=delivery_validation]').selectOption('qr');
        await page.locator('[data-delivery-day][value="1"]').check();
        await page.screenshot({path:'/tmp/panel-office-wizard-step3-'+width+'.png'});
        await page.locator('[data-onboard-action=site-add]').click();
        await page.locator('[data-site-field=address]').nth(1).fill('Second street 3');
        await page.locator('[data-next]').click();
        check(await page.locator('[data-department-presets] button').count() === 7, 'No duplicate untranslated department presets');
        await page.locator('[data-department-presets] button').first().click();
        await page.locator('[name=department_name]').fill('Support');
        await page.locator('[name=department_headcount]').fill('12');
        await page.locator('[data-onboard-action=department-add]').click();
        await page.locator('[name=department_name]').fill(' support ');
        await page.locator('[data-onboard-action=department-add]').click();
        check(await page.locator('[data-departments] .office-resource-row').count() === 2, 'Departments deduplicated');
        await page.locator('[data-next]').click();
        await page.locator('[name=webshop_discount_percent]').fill('10');
        await page.locator('[name=free_shipping_terms]').fill('250');
        for (const id of ['5', '6']) { await page.locator('[name=voucher_choice]').selectOption(id); await page.locator('[data-onboard-action=voucher-add]').click(); }
        check(await page.locator('[data-vouchers] .office-resource-row').count() === 2, 'Multiple existing vouchers');
        check(await page.locator('[data-step="4"] [name=conditions]').count() === 0 && await page.locator('[data-step="4"] [name=billing_mode]').count() === 0, 'No old conditions/payer on step five');
        await page.locator('[data-next]').click();
        check(await page.locator('[data-staff-hits] button').count() === 0, 'Empty staff search does not dump all clients');
        await page.locator('[data-staff-search]').fill('Jan');
        check(await page.locator('[data-staff-hits] button:disabled').count() === 1, 'Staff without email cannot be invited');
        await page.locator('[data-onboard-action=staff-existing][data-id="3"]').click();
        await page.locator('[data-staff-csv]').fill('Jan Test, JAN@example.test\nAnna Example, anna@example.test');
        await page.locator('[data-onboard-action=staff-csv]').click();
        check(await page.locator('[data-staff] .office-resource-row').count() === 2, 'CSV and existing staff deduplicate email');
        await page.locator('[data-next]').click();
        check(await page.locator('[data-summary] .office-onboard-card').count() === 6, 'All summary cards');
        check(await page.locator('.office-fixed-switch input:not(:checked):not(:disabled)').count() === 2, 'Notification preferences are unchecked and optional by default');
        await page.locator('[name=billing_mode]').selectOption('company');
        await page.screenshot({path: '/tmp/panel-office-wizard-step7-' + width + '.png'});
        check(await page.evaluate(() => document.querySelector('#office-editor').scrollWidth <= document.querySelector('#office-editor').clientWidth + 2), 'Modal no horizontal overflow');
        await page.locator('[data-submit]').click();
        await page.waitForFunction(() => !document.querySelector('#office-editor').open);
        check((await page.locator('[data-feedback]').textContent()).includes('Biuro zostało utworzone'), 'Success does not claim email delivery when notifications are disabled');
        const create = writes.find(write => write.path.endsWith('/onboard'))?.data;
        check(create?.office.status === 'active' && create.office.billing_mode === 'company', 'Forced active and selected payer');
        check(create.contact.function === 'Purchasing specialist' && create.office.webshop_discount_percent === '10', 'Contact position and commercial profile persisted');
        check(create.sites.length === 2 && create.sites[0].route_id === 8 && create.sites[0].access_minutes === 5, 'All sites and route/access persisted');
        check(!create.sites[0].place_id && create.sites[0].postal_code === '01-234', 'Manual edits clear Google proof without shortening postal code');
        check(create.staff.length === 2 && create.departments.length === 2 && create.voucher_ids.length === 2, 'All structured resources in atomic request');
        check(create.send_summary === false && create.send_membership === false && create.locale === 'pl', 'Notification intent is disabled by default and language is preserved');
        check(writes.filter(write => !write.path.endsWith('/vies')).length === 1, 'Single atomic write');
        check(errors.length === 0, 'No browser errors: ' + errors.join(','));
        await page.close();
    }
    await browser.close(); console.log('Office wizard: ' + checks + ' checks PASS');
})().catch(error => {console.error(error); process.exit(1);});
