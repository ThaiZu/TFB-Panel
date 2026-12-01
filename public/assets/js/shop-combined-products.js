(() => {
    'use strict';

    const card = document.querySelector('#shop-combined-products');
    if (!card) return;

    const form = card.querySelector('form');
    const fieldset = form.querySelector('fieldset');
    const prices = [...fieldset.querySelectorAll('[data-size]')];
    const save = form.querySelector('button[type=submit]');
    const retry = form.querySelector('[data-reload]');
    const notice = card.querySelector('[data-notice]');
    const decimalSeparator = new Intl.NumberFormat(document.documentElement.lang || 'en')
        .formatToParts(1.5).find(part => part.type === 'decimal').value;
    let canManage = false;
    let loaded = false;

    function showNotice(message, failed = false) {
        notice.classList.toggle('text-danger', failed);
        notice.textContent = message;
    }

    async function update(settings = null) {
        const options = { cache: 'no-store', headers: { Accept: 'application/json' } };
        if (settings) {
            options.method = 'PUT';
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify({ ...settings, _csrf: card.dataset.csrf });
        }

        fieldset.disabled = save.disabled = retry.disabled = true;
        showNotice(card.dataset.loading);
        try {
            const response = await fetch(card.dataset.endpoint, options);
            const result = await response.json();
            if (!response.ok || !result.success || !result.data) {
                const message = result.error === 'COMBINED_PRODUCT_PRICE_INVALID' ? card.dataset.priceInvalid : card.dataset.error;
                showNotice(response.status === 403 ? card.dataset.forbidden : message, true);
                return;
            }

            const data = result.data;
            canManage = data.can_manage;
            for (const price of prices) {
                price.value = (data.prices[price.dataset.size] ?? '').replace('.', decimalSeparator);
            }
            card.querySelector('[data-inventory-notice]').hidden = data.inventory_ready;
            card.querySelector('[data-read-only-notice]').hidden = canManage;
            loaded = true;
            showNotice(settings ? card.dataset.saved : '');
        } catch {
            showNotice(card.dataset.error, true);
        } finally {
            fieldset.disabled = save.disabled = !canManage;
            save.hidden = !canManage;
            retry.hidden = loaded;
            retry.disabled = false;
        }
    }

    for (const price of prices) {
        price.addEventListener('input', () => price.setCustomValidity(''));
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (save.disabled) return;
        const values = {};
        for (const price of prices) {
            const value = price.value.trim().replace(',', '.');
            if (!/[1-9]/.test(value)) {
                price.setCustomValidity(card.dataset.priceInvalid);
                price.reportValidity();
                return;
            }
            values[price.dataset.size] = value;
        }
        update({ prices: values });
    });
    retry.addEventListener('click', () => update());
    update();
})();
