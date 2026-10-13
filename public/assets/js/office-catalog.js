(() => {
    'use strict';
    const app = document.querySelector('[data-office-catalog]');
    if (!app) return;
    const t = JSON.parse(document.getElementById('office-catalog-translations').textContent);
    const q = selector => app.querySelector(selector), qa = selector => [...app.querySelectorAll(selector)];
    const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
    const normalize = value => String(value || '').toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ł/g, 'l');
    const endpoint = `${app.dataset.root}/ajax/offices/${Number(app.dataset.office)}/assortment`;
    let data = null, chosen = new Set(), mode = 'custom', showPrices = true, baseline = '', busy = false, previewOpen = false;
    const products = () => (data?.categories || []).flatMap(category => category.products || []);
    const selected = id => mode === 'full' || chosen.has(Number(id));
    const signature = () => JSON.stringify([mode, showPrices, [...chosen].sort((a, b) => a - b)]);
    const dirty = () => data !== null && signature() !== baseline;
    const price = value => value === null || value === undefined || value === '' || !Number.isFinite(Number(value)) ? t.unknown_price : new Intl.NumberFormat(document.documentElement.lang || 'en', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(Number(value)) + ' ' + (app.dataset.currency || '€');
    const safeImage = value => typeof value === 'string' && (/^https?:\/\//i.test(value) || /^\/(?!\/)/.test(value)) ? value : '';
    const brochureFilename = name => {
        const safe = String(name ?? '').trim().replace(/[\\/:*?"<>|\u0000-\u001F]+/g, '-').replace(/\s+/g, ' ').replace(/^\.+|\.+$/g, '').slice(0, 120);
        return `brochure-${safe || 'office'}.pdf`;
    };
    const image = product => `<span class="oc-image">${safeImage(product.img) ? `<img src="${esc(product.img)}" alt="" loading="lazy">` : ''}</span>`;
    const channels = product => (product.channels || []).map(channel => ({office_delivery: t.catalog_channel_delivery, delivery: t.catalog_channel_delivery, click_and_collect: t.catalog_channel_pickup, click_collect: t.catalog_channel_pickup, pickup: t.catalog_channel_pickup}[channel])).filter(Boolean);

    function feedback(message, error = false) {
        q('[data-catalog-feedback]').textContent = message;
        q('[data-catalog-feedback]').dataset.error = String(error);
    }
    function controls() {
        qa('button,input').forEach(input => { input.disabled = busy || !data; });
        // Hidden amounts would be misleading when an individual customer must pay.
        q('[data-show-prices]').disabled = busy || !data || (data.office.billing_mode !== 'company' && showPrices);
        q('[data-show-prices]').title = data?.office.billing_mode === 'company' ? '' : t.catalog_company_only;
        q('[data-catalog-reload]').disabled = busy;
        q('[data-catalog-brochure]').disabled = busy || !data || dirty();
        q('[data-catalog-brochure]').title = dirty() ? t.catalog_unsaved : '';
    }
    async function request(method = 'GET', body = null) {
        const response = await fetch(endpoint, {method, credentials: 'same-origin', headers: {'Accept':'application/json', ...(body ? {'Content-Type':'application/json'} : {})}, ...(body ? {body: JSON.stringify({...body, _csrf: app.dataset.csrf})} : {})});
        let json;
        try { json = await response.json(); } catch (error) { throw Error(t.catalog_failed); }
        if (!response.ok || json.success !== true || !json.data?.office || !Array.isArray(json.data.categories)) throw Error(response.status === 403 || response.status === 404 ? t.catalog_denied : t.catalog_failed);
        return json.data;
    }
    function accept(result) {
        data = result;
        mode = result.office.assortment_mode === 'full' ? 'full' : 'custom';
        showPrices = result.office.show_prices === true || Number(result.office.show_prices) === 1;
        chosen = new Set(products().filter(product => product.selected).map(product => Number(product.id)));
        baseline = signature();
        q('[data-office-name]').textContent = result.office.name;
        q('[data-billing-badge]').textContent = result.office.billing_mode === 'company' ? t.company_pays : t.person;
        q('[data-billing-badge]').dataset.company = String(result.office.billing_mode === 'company');
        q('[data-catalog-settings]').hidden = false;
        q('[data-catalog-totals]').hidden = false;
        q('[data-catalog-groups]').setAttribute('aria-busy', 'false');
        render();
    }
    function render() {
        if (!data) return;
        qa('[data-catalog-mode]').forEach(input => { input.checked = input.value === mode; });
        q('[data-show-prices]').checked = showPrices;
        q('[data-price-help]').textContent = data.office.billing_mode !== 'company' ? t.catalog_company_only : (showPrices ? t.catalog_prices_shown : t.catalog_prices_hidden);
        q('[data-visibility-pending]').hidden = data.capabilities?.webshop_price_visibility !== false;
        const all = products(), count = all.filter(product => selected(product.id)).length;
        qa('[data-selected-count]').forEach(node => { node.textContent = count; });
        qa('[data-total-count]').forEach(node => { node.textContent = all.length; });
        q('[data-catalog-dirty]').hidden = !dirty();
        const search = normalize(q('[data-catalog-search]').value.trim());
        let matches = 0;
        q('[data-catalog-groups]').innerHTML = data.categories.map((category, index) => {
            const rows = (category.products || []).filter(product => !search || normalize(product.name).includes(search) || normalize(category.name).includes(search));
            if (!rows.length) return '';
            matches += rows.length;
            const categorySelected = category.products.filter(product => selected(product.id)).length;
            return `<section class="oc-category"><header class="oc-category-header"><div><h4>${esc(category.name)}</h4><small>${categorySelected} / ${category.products.length}</small></div><div class="oc-group-actions"><button type="button" data-group-all="${index}">${esc(t.catalog_all)}</button><button type="button" data-group-none="${index}">${esc(t.catalog_none)}</button></div></header>${rows.map(product => {
                const portionText = (product.portions || []).map(portion => `${portion.label || portion.name || ''}: ${price(portion.price ?? portion.shop_price)}`).join(' · ');
                return `<label class="oc-product" data-selected="${selected(product.id)}"><input type="checkbox" data-product-id="${Number(product.id)}" ${selected(product.id) ? 'checked' : ''} aria-label="${esc(product.name)}">${image(product)}<span class="oc-product-name">${esc(product.name)}${portionText ? `<small class="oc-portions">${esc(portionText)}</small>` : ''}</span>${[...new Set(channels(product))].map(channel => `<span class="oc-channel">${esc(channel)}</span>`).join('')}<span class="oc-product-price">${esc(price(product.price))}</span></label>`;
            }).join('')}</section>`;
        }).join('');
        if (!matches) q('[data-catalog-groups]').innerHTML = `<p class="oc-empty">${esc(search ? t.catalog_no_matches : t.catalog_empty)}</p>`;
        if (previewOpen) renderPreview();
        controls();
    }
    function renderPreview() {
        q('[data-preview-groups]').innerHTML = data.categories.map(category => {
            const visible = category.products.filter(product => selected(product.id));
            if (!visible.length) return '';
            return `<h4 class="oc-preview-category">${esc(category.name)} · ${visible.length}</h4><div class="oc-preview-grid">${visible.map(product => `<article class="oc-preview-product">${image(product)}<div><h5>${esc(product.name)}</h5>${showPrices ? `<p>${esc(price(product.price))}</p>` : ''}</div></article>`).join('')}</div>`;
        }).join('') || `<p class="oc-empty">${esc(t.catalog_empty)}</p>`;
    }
    function makeCustom() {
        if (mode === 'full') chosen = new Set(products().map(product => Number(product.id)));
        mode = 'custom';
    }
    async function load() {
        if (busy || (dirty() && !window.confirm(t.catalog_discard))) return;
        busy = true; controls(); feedback(t.catalog_loading);
        try { accept(await request()); feedback(''); }
        catch (error) { feedback(error.message, true); if (!data) { q('[data-catalog-groups]').setAttribute('aria-busy', 'false'); q('[data-catalog-groups]').innerHTML = `<p class="oc-empty">${esc(error.message)}</p>`; } }
        finally { busy = false; controls(); }
    }
    app.addEventListener('change', event => {
        if (!data || busy) return;
        if (event.target.matches('[data-catalog-mode]')) mode = event.target.value;
        else if (event.target.matches('[data-show-prices]')) {
            if (data.office.billing_mode !== 'company' && !event.target.checked) { render(); return; }
            showPrices = event.target.checked;
        } else if (event.target.matches('[data-product-id]')) {
            const id = Number(event.target.dataset.productId), checked = event.target.checked;
            makeCustom(); if (checked) chosen.add(id); else chosen.delete(id);
        } else return;
        const productId = event.target.dataset.productId;
        feedback(''); render();
        if (productId) q(`[data-product-id="${Number(productId)}"]`)?.focus();
    });
    q('[data-catalog-search]').addEventListener('input', render);
    app.addEventListener('click', async event => {
        const group = event.target.closest('[data-group-all],[data-group-none]');
        if (group && !busy && data) {
            const selectAll = group.hasAttribute('data-group-all'), index = Number(selectAll ? group.dataset.groupAll : group.dataset.groupNone);
            const category = data.categories[index]; if (!category) return;
            makeCustom(); category.products.forEach(product => { if (selectAll) chosen.add(Number(product.id)); else chosen.delete(Number(product.id)); });
            feedback(''); render(); return;
        }
        if (event.target.closest('[data-catalog-brochure]') && data && !busy && !dirty()) {
            busy = true; controls(); feedback(t.catalog_brochure_generating);
            try {
                const response = await fetch(`${app.dataset.root}/ajax/offices/${Number(app.dataset.office)}/brochure`, {
                    method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({catalog: true, offer_ids: [], _csrf: app.dataset.csrf})
                });
                if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) throw Error(t.brochure_error);
                const blob = await response.blob(), url = URL.createObjectURL(blob), link = document.createElement('a');
                link.href = url; link.download = brochureFilename(data.office.name);
                document.body.appendChild(link); link.click(); link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 60000);
                feedback(t.brochure_ready); if (typeof window.showSnack === 'function') window.showSnack(true, t.brochure_ready);
            } catch (error) { feedback(error.message || t.brochure_error, true); }
            finally { busy = false; controls(); }
            return;
        }
        if (event.target.closest('[data-catalog-reload]')) { await load(); return; }
        if (event.target.closest('[data-catalog-preview]') && data) {
            previewOpen = true; renderPreview(); q('[data-catalog-preview-panel]').hidden = false;
            q('[data-catalog-preview-panel]').focus(); q('[data-catalog-preview-panel]').scrollIntoView({behavior:'smooth', block:'start'}); return;
        }
        if (event.target.closest('[data-preview-close]')) { previewOpen = false; q('[data-catalog-preview-panel]').hidden = true; q('[data-catalog-preview]').focus(); return; }
        if (event.target.closest('[data-catalog-save]') && data && !busy) {
            busy = true; controls(); feedback(t.catalog_saving);
            try {
                const body = {assortment_mode:mode, show_prices:showPrices, product_ids:products().filter(product => selected(product.id)).map(product => Number(product.id))};
                accept(await request('PUT', body)); feedback(t.catalog_saved); if (typeof window.showSnack === 'function') window.showSnack(true, t.catalog_saved);
            } catch (error) { feedback(error.message, true); }
            finally { busy = false; controls(); }
        }
    });
    q('[data-catalog-back]').addEventListener('click', event => {
        if (busy || (dirty() && !window.confirm(t.catalog_discard))) event.preventDefault();
        else baseline = signature();
    });
    window.addEventListener('beforeunload', event => { if (dirty() || busy) { event.preventDefault(); event.returnValue = ''; } });
    load();
})();
