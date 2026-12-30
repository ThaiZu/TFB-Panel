(() => {
    'use strict';
    const panel = document.getElementById('product-composition');
    if (!panel) return;
    const find = selector => panel.querySelector(selector);
    const messages = JSON.parse(panel.dataset.messages);
    const form = find('form');
    const fields = form.elements;
    const list = find('[data-items]');
    const search = find('#comp-search');
    const choices = find('#comp-choice');
    const reload = find('[data-reload]');
    const submit = find('[type=submit]');
    let saved = null;
    let busy = false;

    function notice(message = '', kind = 'danger') {
        const node = find('[data-notice]');
        node.className = 'alert mt-2 mb-0 alert-' + kind;
        node.textContent = message;
        node.hidden = !message;
        if (message && kind !== 'info' && panel.open) {
            node.scrollIntoView({ block: 'nearest' });
        }
    }

    function filterChoices() {
        const term = search.value.trim().toLocaleLowerCase();
        const used = new Set(Array.from(list.children, row => Number(row.dataset.item)));
        const options = saved.candidates.filter(item => !used.has(Number(item.id_product)))
            .map(item => new Option(item.name + ' · #' + item.id_product, item.id_product))
            .filter(option => option.text.toLocaleLowerCase().includes(term));
        choices.replaceChildren(...(options.length ? options : [new Option(messages.noMatch, '')]));
        choices.disabled = find('[data-add]').disabled = !options.length;
    }

    function updateLimits() {
        const min = fields.min_pieces.valueAsNumber;
        const max = fields.max_pieces.valueAsNumber;
        fields.max_pieces.setCustomValidity(max < min ? messages.invalidRange : '');
        let capacity = 0;
        for (const row of list.children) {
            const limit = row.querySelector('[data-limit]');
            limit.max = String(max || 1000);
            if (row.querySelector('[data-unavailable]').hidden) {
                capacity += limit.value ? limit.valueAsNumber : max;
            }
        }
        const total = Math.min(capacity, max);
        find('[data-capacity]').textContent = Number.isFinite(total)
            ? messages.capacity.replace('{count}', String(total))
            : '';
        return total;
    }

    function refreshRows() {
        for (const row of list.children) {
            row.querySelector('[data-up]').disabled = !row.previousElementSibling;
            row.querySelector('[data-down]').disabled = !row.nextElementSibling;
        }
        filterChoices();
        updateLimits();
        notice();
    }

    function appendItem(item) {
        const row = find('template').content.firstElementChild.cloneNode(true);
        const id = item.id_product;
        row.dataset.item = id;
        row.querySelector('[data-name]').textContent = item.name + ' · #' + id;
        row.querySelector('[data-unavailable]').hidden = saved.candidates.some(it => Number(it.id_product) === Number(id));
        for (const action of ['up', 'down', 'remove']) {
            row.querySelector('[data-' + action + ']').setAttribute('aria-label', messages[action] + ' · ' + item.name);
        }
        for (const key of ['delta', 'limit']) {
            const input = row.querySelector('[data-' + key + ']');
            input.id = 'comp-' + key + '-' + id;
            input.previousElementSibling.htmlFor = input.id;
            input.setAttribute('aria-describedby', 'comp-name-' + id);
        }
        row.querySelector('[data-name]').id = 'comp-name-' + id;
        row.querySelector('[data-delta]').value = item.price_delta ?? '0.00';
        row.querySelector('[data-limit]').value = item.max_quantity ?? '';
        list.append(row);
    }

    function restore() {
        fields.enabled.checked = saved.enabled;
        for (const code of ['fr', 'nl', 'pl']) fields[code].value = saved.names[code] || '';
        fields.min_pieces.value = saved.min_pieces;
        fields.max_pieces.value = saved.max_pieces;
        list.replaceChildren();
        saved.items.forEach(appendItem);
        search.value = '';
        refreshRows();
        form.hidden = false;
    }

    async function request(payload = null) {
        if (busy) return;
        busy = true;
        find('fieldset').disabled = true;
        reload.hidden = true;
        notice(payload ? messages.saving : messages.loading, 'info');
        try {
            const response = await fetch(panel.dataset.url, {
                method: payload ? 'PUT' : 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'X-Composition-Shop': panel.dataset.shop,
                    'X-CSRF-Token': panel.dataset.csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: payload ? JSON.stringify(payload) : undefined
            });
            if (!response.ok) {
                const key = {401: 'denied', 403: 'denied', 404: 'unavailable', 409: 'conflict', 422: 'invalid'}[response.status];
                if (key === 'conflict' || key === 'denied') submit.disabled = true;
                notice(messages[key] || messages.failed);
                reload.hidden = !!saved && !submit.disabled;
                return;
            }
            const result = await response.json();
            if (!result.success || !result.data?.names || !Array.isArray(result.data.items) || !Array.isArray(result.data.candidates)) {
                throw new Error('Invalid composition response');
            }
            saved = result.data;
            submit.disabled = false;
            restore();
            if (payload) notice(messages.saved, 'success');
            else notice();
        } catch {
            notice(messages.failed);
            reload.hidden = !!saved && !submit.disabled;
        } finally {
            busy = false;
            find('fieldset').disabled = false;
        }
    }

    panel.addEventListener('toggle', () => {
        if (panel.open && !saved) request();
    });
    if (panel.open) request();
    reload.addEventListener('click', () => request());
    find('[data-cancel]').addEventListener('click', () => {
        if (submit.disabled) request();
        else restore();
    });
    form.addEventListener('input', () => {
        if (!submit.disabled) notice();
        updateLimits();
    });
    search.addEventListener('input', filterChoices);
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            find('[data-add]').click();
        }
    });
    find('[data-add]').addEventListener('click', () => {
        const item = saved.candidates.find(it => String(it.id_product) === choices.value);
        if (!item) return;
        appendItem(item);
        search.value = '';
        refreshRows();
        list.lastElementChild.querySelector('[data-delta]').focus();
    });
    list.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = button.closest('[data-item]');
        const next = row.nextElementSibling;
        const previous = row.previousElementSibling;
        if (button.hasAttribute('data-up')) list.insertBefore(row, previous);
        if (button.hasAttribute('data-down')) list.insertBefore(next, row);
        if (button.hasAttribute('data-remove')) row.remove();
        refreshRows();
        if (row.isConnected) {
            (button.disabled ? row.querySelector('button:not(:disabled)') : button).focus();
        } else {
            ((next || previous)?.querySelector('[data-remove]') || search).focus();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (busy || !saved || submit.disabled) return;
        const enabled = fields.enabled.checked;
        const capacity = updateLimits();
        if (!form.reportValidity()) return;
        if (enabled && list.querySelector('[data-unavailable]:not([hidden])')) return notice(messages.invalid);
        if (enabled && capacity < fields.min_pieces.valueAsNumber) {
            notice(messages.insufficient);
            search.focus({ preventScroll: true });
            return;
        }
        request({
            version: saved.version,
            enabled,
            names: Object.fromEntries(['fr', 'nl', 'pl'].map(code => [code, fields[code].value.trim()])),
            min_pieces: fields.min_pieces.valueAsNumber,
            max_pieces: fields.max_pieces.valueAsNumber,
            items: Array.from(list.children, row => {
                const limit = row.querySelector('[data-limit]');
                return {
                    id_product: Number(row.dataset.item),
                    price_delta: Number(row.querySelector('[data-delta]').value.replace(',', '.')).toFixed(2),
                    max_quantity: limit.value ? limit.valueAsNumber : null
                };
            })
        });
    });
})();
