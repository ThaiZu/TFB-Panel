/* Office setup uses the existing customer/company records; no account is created here. */
window.OfficeOnboarding = function (config) {
    'use strict';
    const {t, esc, field, options, request, fields, dialog, openModal, setCurrent, values, initChoices} = config;
    const q = (selector, scope = fields) => scope.querySelector(selector);
    const qa = (selector, scope = fields) => [...scope.querySelectorAll(selector)];
    const normalize = value => String(value || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase();
    const departments = [], staff = [], vouchers = [];
    const geo = new WeakMap();
    const requestKey = crypto.randomUUID();
    let logo = '', viesSequence = 0, lookupSequence = 0;
    let webshopUrl = ''; const urlStorageKey = 'office-document-shop-url-' + config.shopId;
    try { webshopUrl = localStorage.getItem(urlStorageKey) || ''; } catch (error) {}
    const button = (action, text, extra = '') => `<button type="button" class="btn btn-outline-primary" data-onboard-action="${action}" ${extra}>${esc(text)}</button>`;
    const hint = text => `<p class="office-hint">${esc(text)}</p>`;
    const choice = (value, label) => ({value, label});
    const section = (title, content) => `<section class="office-onboard-card"><h3>${esc(title)}</h3>${content}</section>`;
    const notice = message => { const target = dialog.querySelector('[data-modal-feedback]'); target.textContent = message; target.dataset.error = 'true'; };
    const companyChoices = (options.companies || []).map(c => choice(c.id, [c.name || c.company_name, c.tax_number].filter(Boolean).join(' · ')));
        const segmentChoices = ['horeca', 'retail', 'corporate', 'event'].map(value => choice(value, t['segment_' + value]));
    const paymentTermChoices = [choice('Comptant', t.payment_immediate), choice('Différé', t.payment_deferred)];
    const countryChoices = [choice('', t.choose), choice('BE', t.country_be), choice('PL', t.country_pl)];
    const companyHtml = section(t.company_lookup, `<div class="office-company-choice">${field('id_company_client', 'select', '', true, companyChoices)}</div>` + hint(t.company_prefill)) +
        `<div class="office-grid">${field('company_name', 'text', '', false).replace('<input ', '<input readonly ')}${field('name', 'text', '', true)}${field('tax_number', 'text', '', true)}<div class="office-wide office-inline">${button('vies', t.vies_check)}<span data-vies-result role="status"></span></div>${field('segment', 'select', '', false, [choice('', t.choose), ...segmentChoices])}${field('payment_terms', 'select', '', true, paymentTermChoices)}${field('credit_limit', 'number', '')}</div>` +
        section(t.company_logo, `<input type="file" accept="image/png,image/jpeg,image/webp" data-logo-file aria-label="${esc(t.company_logo)}"><div class="office-inline"><img data-logo-preview hidden alt="${esc(t.company_logo)}">${button('logo-clear', t.remove, 'data-logo-remove hidden')}</div>${hint(t.logo_hint)}`);
    const contactHtml = hint(t.contact_hint) + `<div class="office-grid">${field('contact_name','text','',true)}${field('contact_function')}${field('contact_email', 'email', '', true)}${field('contact_phone', 'tel')}</div>`;
    const existingSiteChoices = [choice('', t.choose), ...(options.delivery_sites || []).map(site => {
        const route = (options.routes || []).find(item => Number(item.id) === Number(site.route_id));
        return choice(site.id, [site.name, site.address, route?.name].filter(Boolean).join(' · '));
    })];
    const siteHtml = hint(t.sites_hint) + `<section class="office-site-source office-site-source-existing"><div class="office-site-source-heading"><strong>${esc(t.existing_site_title)}</strong><span>${esc(t.existing_site_hint)}</span></div><div class="office-inline office-existing-site">${field('existing_delivery_site_id', 'select', '', false, existingSiteChoices)}${button('site-existing-add', t.add_existing_site)}</div></section><section class="office-site-source office-site-source-new"><div class="office-site-source-heading"><strong>${esc(t.new_site_title)}</strong><span>${esc(t.new_site_hint)}</span></div>${button('site-add', t.add_new_site)}</section><div data-sites></div>` +
        section(t.delivery_commitment, `<div class="office-grid">${field('delivery_window_start', 'time')}${field('delivery_window_end', 'time')}${field('delivery_validation', 'select', '', false, [choice('', t.choose), choice('qr', t.validation_qr), choice('signature', t.validation_signature), choice('dropoff', t.validation_dropoff)])}</div><p class="mt-3">${esc(t.delivery_days)}</p><div class="office-chips">${[1,2,3,4,5,6,7].map(day => `<label><input type="checkbox" data-delivery-day value="${day}"><span>${esc(t['day_' + day])}</span></label>`).join('')}</div>${hint(t.delivery_commitment_hint)}`) + section(t.delivery_chain, '<div data-delivery-chain class="office-chips"></div>');
    const departmentHtml = hint(t.department_select_hint) + '<div data-department-presets class="office-chips"></div>' +
        `<div class="office-grid mt-3">${field('department_name')}${field('department_headcount', 'number')}</div><p>${button('department-add', t.add_department)}</p><div data-departments></div>`;
    const webshopHtml = `<div class="office-grid">${field('webshop_discount_percent', 'number')}${field('free_shipping_terms', 'text')}${field('show_prices', 'checkbox', true)}</div>${hint(t.commercial_profile_hint)}` +
        section(t.vouchers, hint(t.vouchers_setup_hint) + `<div class="office-inline">${field('voucher_choice', 'select', '', false, [choice('', t.choose), ...(options.vouchers || []).map(v => choice(v.id, [v.code, v.name].filter(Boolean).join(' · ')))])}${button('voucher-add', t.assign_voucher)}</div><div data-vouchers></div>`);
    const staffHtml = hint(t.staff_setup_hint) + `<div class="office-grid">${field('staff_name')}${field('staff_email', 'email')}</div><p>${button('staff-add', t.add_person)}</p>` +
        section(t.existing_people, `<input type="search" data-staff-search placeholder="${esc(t.staff_search)}" aria-label="${esc(t.staff_search)}"><div data-staff-hits></div>`) +
        section(t.csv_title, `<textarea rows="4" data-staff-csv aria-label="${esc(t.csv_title)}" placeholder="${esc(t.csv_placeholder)}"></textarea><p>${button('staff-csv', t.csv_load)}</p>${hint(t.csv_hint)}`) + '<div data-staff></div>';
    const summaryHtml = '<div data-summary class="office-grid"></div>' +
        section(t.notification_preferences, `<label class="office-fixed-switch"><input name="send_summary" type="checkbox"><span>${esc(t.send_summary)}</span></label><label class="office-fixed-switch"><input name="send_membership" type="checkbox"><span>${esc(t.send_membership)}</span></label>${hint(t.notification_hint)}`) +
        `<div class="office-grid">${field('billing_mode', 'select', 'person', true, [choice('person', t.person), choice('company', t.company_pays)])}</div>${hint(t.membership_immediate)}${field('webshop_url', 'url', webshopUrl)}${hint(t.webshop_url_hint)}`;
    const steps = [
        {title: t.company, html: companyHtml}, {title: t.contacts, html: contactHtml}, {title: t.sites, html: siteHtml},
        {title: t.departments, html: departmentHtml}, {title: t.webshop_setup, html: webshopHtml}, {title: t.members, html: staffHtml}, {title: t.summary, html: summaryHtml},
    ];

    const getSites = () => qa('[data-site-row]').map((row, index) => {
        const site = {is_default: index === 0, active: true};
        qa('[data-site-field]', row).forEach(input => { site[input.dataset.siteField] = input.value.trim(); });
        site.delivery_site_id = row.dataset.deliverySiteId ? Number(row.dataset.deliverySiteId) : null;
        site.route_id = site.route_id ? Number(site.route_id) : null;
        site.access_minutes = site.access_minutes === '' ? null : Number(site.access_minutes);
        const place = geo.get(row)?.place;
        if (place) Object.assign(site, {place_id: place.place_id, street: place.street, street_number: place.street_number, latitude: place.lat, longitude: place.lng});
        return site;
    });
    function refreshSiteRows() {
        qa('[data-site-row]').forEach((site, index) => { q('[data-site-title]', site).textContent = `${t.site} ${index + 1}`; q('[data-onboard-action="site-remove"]', site).hidden = index === 0; });
    }
    function addSite(data = {}, atTop = false) {
        const row = document.createElement('section');
        row.className = 'office-onboard-card'; row.dataset.siteRow = '';
        const sf = (name, type = 'text', choices = null) => field(name, type, data[name] ?? '', false, choices).replace(`name="${name}"`, `data-site-field="${name}"`);
        row.dataset.deliverySiteId = data.delivery_site_id || '';
        const shared = !!data.delivery_site_id;
        row.innerHTML = `<div class="office-heading"><h3 data-site-title></h3>${button('site-remove', t.remove)}</div>${shared ? hint(t.existing_site_linked) : ''}<div class="office-grid office-site-basic">${sf('site_name').replace('data-site-field="site_name"', 'data-site-field="name"')}${sf('address')}${sf('postal_code')}${sf('city')}${sf('country', 'select', countryChoices).replace('data-site-field="country"', 'data-site-field="country" required')}</div><details class="office-site-advanced"><summary>${esc(t.site_advanced)}</summary><div class="office-grid">${sf('building')}${sf('floor')}${sf('access_minutes', 'number')}${sf('route_id', 'select', [choice('', t.choose), ...(options.routes || []).map(route => choice(route.id, route.name))])}${sf('notes', 'textarea')}</div></details>`;
        q('[data-sites]')[atTop ? 'prepend' : 'append'](row);
        geo.set(row, {sequence: 0, timer: null, place: null});
        q('[data-site-field=country]', row).value = data.country || '';
        if (shared) {
            ['name', 'address', 'postal_code', 'city', 'country', 'access_minutes', 'route_id'].forEach(key => {
                const input = q('[data-site-field=' + key + ']', row);
                if (input) input.readOnly = true;
                if (input?.tagName === 'SELECT') input.disabled = true;
            });
        }
        q('[data-site-field=address]', row).closest('label').insertAdjacentHTML('beforeend', '<div data-geo-suggestions class="office-geo-suggestions"></div><small data-geo-status class="office-hint"></small>');
        const listId = 'office-city-' + crypto.randomUUID();
        q('[data-site-field=city]', row).setAttribute('list', listId);
        row.insertAdjacentHTML('beforeend', `<datalist id="${listId}" data-localities></datalist>`);
        refreshSiteRows();
        updateChain();
    }
    function clearGeo(row) {
        const state = geo.get(row); state.sequence++; clearTimeout(state.timer); state.place = null;
        q('[data-geo-status]', row).textContent = ''; q('[data-geo-suggestions]', row).innerHTML = '';
    }
    async function queryGeo(row, kind) {
        const state = geo.get(row), sequence = ++state.sequence;
        const country = q('[data-site-field=country]', row).value.toUpperCase() || 'BE';
        const value = q('[data-site-field=' + (kind === 'autocomplete' ? 'address' : 'postal_code') + ']', row).value.trim();
        if (value.length < (kind === 'autocomplete' ? 3 : 2)) return;
        const params = new URLSearchParams(kind === 'autocomplete' ? {query: value, country, lang: document.documentElement.lang || 'en'} : {postal_code: value, country});
        q('[data-geo-status]', row).textContent = t.geo_loading;
        try {
            const result = await request('/geo/' + kind + '?' + params);
            if (sequence !== state.sequence || !row.isConnected) return;
            q('[data-geo-status]', row).textContent = result.available === false ? t.geo_manual : t.geo_choose;
            if (kind === 'autocomplete') q('[data-geo-suggestions]', row).innerHTML = (result.suggestions || []).map(item => button('geo-place', item.label, `data-place-id="${esc(item.id)}"`)).join('');
            else {
                q('[data-localities]', row).innerHTML = (result.localities || []).map(item => `<option value="${esc(item.city)}"></option>`).join('');
                const city = q('[data-site-field=city]', row); if (!city.value && result.localities?.length === 1) city.value = result.localities[0].city;
            }
        } catch (error) { if (sequence === state.sequence) q('[data-geo-status]', row).textContent = t.geo_manual; }
    }
    function updateChain() {
        const first = getSites()[0] || {};
        const route = (options.routes || []).find(item => Number(item.id) === first.route_id);
        q('[data-delivery-chain]').innerHTML = [route?.name, first.postal_code, first.address, values().name].filter(Boolean).map(value => `<span class="office-tag">${esc(value)}</span>`).join('<span aria-hidden="true"> → </span>') || esc(t.not_set);
    }
    const presets = [...new Set([t.department_marketing, t.department_office, t.department_production, t.department_management, t.department_reception, t.department_logistics, t.department_kitchen, ...(options.department_presets || []).map(item => typeof item === 'string' ? item : item.name).filter(name => !['Marketing','Bureau','Production','Direction','Accueil','Logistique','Cuisine'].includes(name))])];
    function renderDepartments() {
        q('[data-department-presets]').innerHTML = presets.map(name => `<button type="button" class="office-chip" data-onboard-action="department-toggle" data-name="${esc(name)}" aria-pressed="${departments.some(d => normalize(d.name) === normalize(name))}">${esc(name)}</button>`).join('');
        q('[data-departments]').innerHTML = departments.map((department, index) => `<div class="office-resource-row"><div><strong>${esc(department.name)}</strong><small>${department.headcount === null ? esc(t.headcount_unknown) : esc(department.headcount + ' ' + t.people_count)}</small></div>${button('department-remove', t.remove, `data-index="${index}"`)}</div>`).join('') || hint(t.no_departments);
    }
    function addDepartment(name, headcount = null) {
        name = name.trim().replace(/\s+/g, ' ');
        if (!name || (headcount !== null && (!Number.isInteger(headcount) || headcount < 0))) { notice(t.invalid); return; }
        if (!departments.some(d => normalize(d.name) === normalize(name))) departments.push({name, headcount});
        renderDepartments();
    }
    function renderVouchers() {
        q('[data-vouchers]').innerHTML = vouchers.map((id, index) => {
            const voucher = (options.vouchers || []).find(v => Number(v.id) === id);
            let value = voucher.promotion_description || '';
            if (voucher.discount_value !== null && voucher.discount_value !== undefined) {
                if (voucher.discount_type === 'PERCENTAGE_DISCOUNT') value = t.percentage_discount + ': ' + voucher.discount_value + '%';
                if (voucher.discount_type === 'FIXED_AMOUNT_DISCOUNT') value = t.discount + ': ' + voucher.discount_value + ' €';
                if (voucher.discount_type === 'FIXED_PRICE') value = t.fixed_price + ': ' + voucher.discount_value + ' €';
            }
            return `<div class="office-resource-row"><div><strong>${esc(voucher.code)}</strong> ${esc(voucher.name || '')}<small>${esc(value)}</small><small>${esc(t.voucher_validity)}: ${esc([voucher.valid_from, voucher.valid_to].filter(Boolean).join(' – ') || t.not_set)}</small>${voucher.promotion_valid_from || voucher.promotion_valid_to ? `<small>${esc(t.promotion_validity)}: ${esc([voucher.promotion_valid_from, voucher.promotion_valid_to].filter(Boolean).join(' – '))}</small>` : ''}</div>${button('voucher-remove', t.remove, `data-index="${index}"`)}</div>`;
        }).join('') || hint(t.no_selected_vouchers);
    }
    function addPeople(people) {
        const emailInput = document.createElement('input'); emailInput.type = 'email'; emailInput.required = true;
        for (const person of people) {
            emailInput.value = person.email;
            if (!person.name.trim() || !emailInput.checkValidity()) { notice(t.staff_invalid); return false; }
        }
        for (const person of people) if (!staff.some(existing => normalize(existing.email) === normalize(person.email))) staff.push({...person, name: person.name.trim(), email: person.email.trim()});
        renderStaff(); return true;
    }
    function renderStaff() {
        q('[data-staff]').innerHTML = `<h3>${esc(t.added_people)} (${staff.length})</h3>` + (staff.map((person, index) => `<div class="office-resource-row"><div><strong>${esc(person.name)}</strong><small>${esc(person.email)}</small></div>${button('staff-remove', t.remove, `data-index="${index}"`)}</div>`).join('') || hint(t.no_people));
        renderStaffHits();
    }
    function renderStaffHits() {
        const term = normalize(q('[data-staff-search]').value);
        if (term.length < 2) { q('[data-staff-hits]').innerHTML = hint(t.staff_search_hint); return; }
        const matches = (options.clients || []).filter(client => normalize([client.name, client.surname, client.company_name, client.email].filter(Boolean).join(' ')).includes(term));
        q('[data-staff-hits]').innerHTML = matches.slice(0, 40).map(client => {
            const added = staff.some(person => normalize(person.email) === normalize(client.email));
            return `<div class="office-resource-row"><div><strong>${esc([client.name, client.surname].filter(Boolean).join(' '))}</strong><small>${esc(client.email || t.no_email)}</small></div>${button('staff-existing', added ? t.already_added : t.add, `data-id="${Number(client.id)}" ${!client.email || added ? 'disabled' : ''}`)}</div>`;
        }).join('') || hint(t.no_matching_people);
        if (matches.length > 40) q('[data-staff-hits]').insertAdjacentHTML('beforeend', hint(t.search_more));
    }
    function readCsv(text) {
        const rows = []; let row = [], cell = '', quoted = false;
        for (let i = 0; i < text.length; i++) {
            const char = text[i];
            if (char === '"') { if (quoted && text[i + 1] === '"') { cell += '"'; i++; } else quoted = !quoted; }
            else if ((char === ',' || char === ';') && !quoted) { row.push(cell.trim()); cell = ''; }
            else if ((char === '\n' || char === '\r') && !quoted) { if (char === '\r' && text[i + 1] === '\n') i++; row.push(cell.trim()); if (row.some(Boolean)) rows.push(row); row = []; cell = ''; }
            else cell += char;
        }
        if (quoted) throw Error(t.staff_invalid);
        row.push(cell.trim()); if (row.some(Boolean)) rows.push(row);
        if (rows.some(item => item.length !== 2)) throw Error(t.staff_invalid);
        return rows.map(([name, email]) => ({name, email, client_id: null}));
    }
    function summary() {
        const d = values(); const company = (options.companies || []).find(c => Number(c.id) === Number(d.id_company_client));
        const cards = [
            [t.company, [company?.name || company?.company_name, d.tax_number, t['segment_' + d.segment] || '', d.payment_terms, d.credit_limit].filter(Boolean)],
            [t.contacts, [d.contact_name, d.contact_function, d.contact_email, d.contact_phone].filter(Boolean)],
            [t.sites, [...getSites().map(site => [site.name, site.address, site.postal_code, site.city, site.building, site.floor, site.access_minutes === null ? '' : t.access_minutes + ': ' + site.access_minutes, (options.routes || []).find(route => Number(route.id) === site.route_id)?.name].filter(Boolean).join(' · ')), [d.delivery_window_start,d.delivery_window_end].filter(Boolean).join(' – '), qa('[data-delivery-day]:checked').map(input=>t['day_'+input.value]).join(', '), t['validation_'+d.delivery_validation] || ''].filter(Boolean)],
            [t.departments, [d.name, ...departments.map(item => item.name + (item.headcount === null ? '' : ' · ' + item.headcount))]],
            [t.webshop_setup, [d.webshop_discount_percent ? d.webshop_discount_percent + '%' : '', d.free_shipping_terms, ...vouchers.map(id => (options.vouchers || []).find(v => Number(v.id) === id)?.code)].filter(Boolean)],
            [t.members, staff.map(person => person.name + ' · ' + person.email)],
        ];
        q('[data-summary]').innerHTML = cards.map(([title, rows]) => section(title, rows.length ? rows.map(row => `<p>${esc(row)}</p>`).join('') : hint(t.not_set))).join('');
    }
    function validate(index) {
        const stepMessage = [t.validation_company, t.validation_contact, t.validation_site][index] || t.invalid;
        if (index === 2) qa('[data-site-field=country]').forEach(input => input.setCustomValidity(''));
        for (const input of qa('input,select,textarea', q(`[data-step="${index}"]`))) {
            if (!input.checkValidity()) { if (input.offsetParent) input.reportValidity(); notice(stepMessage); return false; }
        }
        if (index === 2) {
            const d = values();
            const invalidCountry = qa('[data-site-field=country]').find(input => {
                const value = input.value.trim();
                return value !== '' && !/^[A-Za-z]{2,3}$/.test(value);
            });
            if (invalidCountry) { invalidCountry.setCustomValidity(t.country_code_invalid); invalidCountry.reportValidity(); notice(t.country_code_invalid); return false; }
            qa('[data-site-field=country]').forEach(input => input.setCustomValidity(''));
            if (!getSites().some(site => site.address)) { notice(t.validation_site); return false; }
            if (getSites().some(site => !site.address && [site.name,site.postal_code,site.city,site.building,site.floor,site.route_id,site.access_minutes,site.notes].some(value=>value!==null&&value!==''&&value!==undefined))) { notice(t.site_address_required); return false; }
            if ((d.delivery_window_start || d.delivery_window_end) && (!d.delivery_window_start || !d.delivery_window_end || d.delivery_window_start >= d.delivery_window_end)) { notice(t.invalid_delivery_window); return false; }
            if (getSites().some(site => site.access_minutes !== null && (!Number.isInteger(site.access_minutes) || site.access_minutes < 0))) { notice(t.invalid); return false; }
        }
        return true;
    }
    async function save() {
        const d = values();
        const office = {id_company_client: Number(d.id_company_client), name: d.name, tax_number: d.tax_number, status: 'active', segment: d.segment || null, payment_terms: d.payment_terms || null, credit_limit: d.credit_limit === '' ? null : d.credit_limit,
            logo_data_url: logo || null, billing_mode: d.billing_mode, show_prices: d.show_prices, webshop_discount_percent: d.webshop_discount_percent === '' ? null : d.webshop_discount_percent, free_shipping_terms: d.free_shipping_terms || null,
            delivery_window_start: d.delivery_window_start || null, delivery_window_end: d.delivery_window_end || null, delivery_validation: d.delivery_validation || null, delivery_days: qa('[data-delivery-day]:checked').map(input => Number(input.value))};
        const result = await request('/onboard', 'POST', {office, contact: {name: d.contact_name, email: d.contact_email, phone: d.contact_phone, function: d.contact_function, role: 'contact'}, sites: getSites().filter(site => site.address).map(site => ({...site, name: site.name || d.name})), departments, staff, voucher_ids: vouchers, request_key: requestKey, send_summary: d.send_summary === true, send_membership: d.send_membership === true, locale: document.documentElement.lang || 'en', webshop_url: d.webshop_url || null});
        const id = Number(result.office?.id || result.id); if (!id) throw Error(t.failed);
        try { if (d.webshop_url) localStorage.setItem(urlStorageKey, d.webshop_url); } catch (error) {}
        setCurrent(id);
        if (result.onboarding?.idempotent) return t.onboard_replayed;
        if (result.onboarding?.notifications?.status === 'queued') return t.onboard_queued.replace('{count}', String(result.onboarding.notifications.membership ?? 0));
        return t.onboard_created;
    }
    openModal(t.onboard, steps.map((step, index) => `<div data-step="${index}" ${index ? 'hidden' : ''}>${step.html}</div>`).join(''), save);
    dialog.classList.add('office-onboarding');
    q('[name=id_company_client]').classList.add('office-choices');
    initChoices(); renderDepartments(); renderVouchers(); renderStaff();
    const controller = {steps, step: 0, beforeNext: validate, afterShow: index => { updateChain(); if (index === 6) summary(); }, beforeSubmit: () => { for (let index = 0; index < steps.length; index++) if (!validate(index)) return index; return null; }};
    controller.click = async event => {
        const target = event.target.closest('[data-onboard-action]'); if (!target) return;
        const action = target.dataset.onboardAction; const d = values();
        if (action === 'site-add') addSite({}, true);
        if (action === 'site-existing-add') {
            const selected = (options.delivery_sites || []).find(site => Number(site.id) === Number(d.existing_delivery_site_id));
            if (!selected) { notice(t.existing_site_choose); return; }
            if (getSites().some(site => Number(site.delivery_site_id) === Number(selected.id))) { notice(t.existing_site_already_added); return; }
            addSite({...selected, delivery_site_id: selected.id, route_id: selected.route_id || null});
            q('[name=existing_delivery_site_id]').value = '';
        }
        if (action === 'site-remove') { target.closest('[data-site-row]').remove(); refreshSiteRows(); updateChain(); }
        if (action === 'geo-place') {
            const row = target.closest('[data-site-row]'), state = geo.get(row), sequence = ++state.sequence;
            q('[data-geo-status]', row).textContent = t.geo_loading;
            try {
                const result = await request('/geo/place?' + new URLSearchParams({id: target.dataset.placeId, lang: document.documentElement.lang || 'en'}));
                if (sequence !== state.sequence || !row.isConnected) return;
                const place = result.place;
                if (!place?.verified) { q('[data-geo-status]', row).textContent = t.geo_manual; return; }
                state.place = place;
                for (const [key, value] of Object.entries({address: [place.street, place.street_number].filter(Boolean).join(' ') || place.formatted_address, postal_code: place.postal_code, city: place.city, country: place.country})) q('[data-site-field=' + key + ']', row).value = value || '';
                q('[data-geo-status]', row).textContent = t.geo_verified; q('[data-geo-suggestions]', row).innerHTML = ''; updateChain();
            } catch (error) { if (sequence === state.sequence) q('[data-geo-status]', row).textContent = t.geo_manual; }
        }
        if (action === 'department-add') { addDepartment(d.department_name, d.department_headcount === '' ? null : Number(d.department_headcount)); q('[name=department_name]').value = ''; q('[name=department_headcount]').value = ''; }
        if (action === 'department-toggle') { const index = departments.findIndex(item => normalize(item.name) === normalize(target.dataset.name)); if (index >= 0) departments.splice(index, 1); else departments.push({name: target.dataset.name, headcount: null}); renderDepartments(); }
        if (action === 'department-remove') { departments.splice(Number(target.dataset.index), 1); renderDepartments(); }
        if (action === 'voucher-add') { const id = Number(d.voucher_choice); if ((options.vouchers || []).some(item => Number(item.id) === id) && !vouchers.includes(id)) vouchers.push(id); renderVouchers(); }
        if (action === 'voucher-remove') { vouchers.splice(Number(target.dataset.index), 1); renderVouchers(); }
        if (action === 'staff-add') { if (addPeople([{name: d.staff_name, email: d.staff_email, client_id: null}])) { q('[name=staff_name]').value = ''; q('[name=staff_email]').value = ''; } }
        if (action === 'staff-existing') { const client = (options.clients || []).find(item => Number(item.id) === Number(target.dataset.id)); if (client) addPeople([{client_id: Number(client.id), name: [client.name, client.surname].filter(Boolean).join(' '), email: client.email || ''}]); }
        if (action === 'staff-remove') { staff.splice(Number(target.dataset.index), 1); renderStaff(); }
        if (action === 'staff-csv') { try { if (addPeople(readCsv(q('[data-staff-csv]').value))) q('[data-staff-csv]').value = ''; } catch (error) { notice(error.message); } }
        if (action === 'logo-clear') { logo = ''; q('[data-logo-file]').value = ''; q('[data-logo-preview]').hidden = true; q('[data-logo-remove]').hidden = true; }
        if (action === 'vies') {
            const sequence = ++viesSequence, vat = d.tax_number; target.disabled = true; q('[data-vies-result]').textContent = t.vies_loading;
            try { const record = await request('/vies', 'POST', {vat_number: vat}); if (sequence !== viesSequence) return;
                q('[data-vies-result]').textContent = t.vies_valid + (record.company_name ? ' · ' + record.company_name : '');
                const row = q('[data-site-row]');
                if (row && !q('[data-site-field=address]', row).value) { q('[data-site-field=address]', row).value = [record.street, record.street_number].filter(Boolean).join(' '); q('[data-site-field=postal_code]', row).value = record.zip || ''; q('[data-site-field=city]', row).value = record.city || ''; }
            } catch (error) { if (sequence === viesSequence) q('[data-vies-result]').textContent = t.vies_failed; } finally { target.disabled = false; }
        }
    };
    controller.input = event => {
        if (event.target.matches('[data-staff-search]')) renderStaffHits();
        if (event.target.name === 'tax_number') { viesSequence++; q('[data-vies-result]').textContent = ''; }
        if (event.target.matches('[data-site-field]')) {
            const row = event.target.closest('[data-site-row]');
            if (event.target.dataset.siteField === 'country') event.target.setCustomValidity('');
            if (['address','postal_code','city','country'].includes(event.target.dataset.siteField)) clearGeo(row);
            if (event.target.dataset.siteField === 'address' || event.target.dataset.siteField === 'postal_code') geo.get(row).timer = setTimeout(() => queryGeo(row, event.target.dataset.siteField === 'address' ? 'autocomplete' : 'postcodes'), 350);
            updateChain();
        }
        if (event.target.name === 'name') updateChain();
    };
    controller.change = async event => {
        if (event.target.name === 'id_company_client') {
            viesSequence++; lookupSequence++; q('[data-vies-result]').textContent = '';
            const company = (options.companies || []).find(item => Number(item.id) === Number(event.target.value)); if (!company) return;
            q('[name=company_name]').value = company.name || company.company_name || ''; q('[name=tax_number]').value = company.tax_number || '';
            q('[name=name]').value = company.name || company.company_name || ''; q('[name=contact_name]').value = company.contact_person || ''; q('[name=contact_email]').value = company.email || ''; q('[name=contact_phone]').value = company.phone || '';
            const row = q('[data-site-row]');
            if (row) { clearGeo(row); q('[data-site-field=address]', row).value = [company.street, company.street_number].filter(Boolean).join(' '); q('[data-site-field=postal_code]', row).value = company.zip || ''; q('[data-site-field=city]', row).value = company.city || ''; q('[data-site-field=country]', row).value = company.country || 'BE'; }
            updateChain();
        }
        if (event.target.matches('[data-logo-file]')) {
            const file = event.target.files[0]; if (!file) return;
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024) { notice(t.invalid_logo); return; }
            const sequence = ++lookupSequence;
            try { const bitmap = await createImageBitmap(file); const scale = Math.min(1, 600 / Math.max(bitmap.width, bitmap.height)); const canvas = document.createElement('canvas'); canvas.width = Math.max(1, Math.round(bitmap.width * scale)); canvas.height = Math.max(1, Math.round(bitmap.height * scale)); canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height); bitmap.close(); if (sequence !== lookupSequence) return; logo = canvas.toDataURL('image/png'); if (logo.length > 800000) logo = canvas.toDataURL('image/webp', 0.85); if (logo.length > 800000) throw Error(t.invalid_logo); q('[data-logo-preview]').src = logo; q('[data-logo-preview]').hidden = false; q('[data-logo-remove]').hidden = false; } catch (error) { notice(t.invalid_logo); }
        }
    };
    return controller;
};
