(() => {
    'use strict';

    const root = document.querySelector('[data-price-diagnostics]');
    const dictionary = document.getElementById('price-diagnostic-labels');
    if (!root || !dictionary) return;

    const labels = JSON.parse(dictionary.textContent);
    const statusFilter = root.querySelector('#price-pos-status');
    const table = root.querySelector('[data-pricing-table]');
    const rows = [...table.querySelectorAll('[data-price-row]')];
    const empty = root.querySelector('[data-price-no-matches]');
    let open;
    let request;

    function element(tag, text, className = '') {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text ?? '';
        return node;
    }

    function statusLabel(status) {
        return status === 'unknown' ? labels.catalog_unknown : labels['sd_' + status];
    }

    function close(restoreFocus = false) {
        if (!open) return;
        request?.abort();
        const { trigger, detail } = open;
        open = null;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-controls');
        detail.remove();
        if (restoreFocus) trigger.focus();
    }

    function syncVisibility() {
        if (open && open.row.matches('.hideRow, .search-hidden, .price-pos-hidden')) close();
        empty.hidden = rows.length === 0 || rows.some(row => !row.matches('.hideRow, .search-hidden, .price-pos-hidden'));
    }

    function applyStatusFilter() {
        for (const row of rows) {
            row.classList.toggle('price-pos-hidden', Boolean(statusFilter.value && statusFilter.value !== row.dataset.posStatus));
        }
        refreshVisibleCategoryHeaders();
    }

    function updateStatus(productId, status) {
        for (const row of rows) {
            if (row.dataset.productId !== productId) continue;
            row.dataset.posStatus = status;
            const badge = row.querySelector('[data-price-pos-badge]');
            if (badge) badge.textContent = statusLabel(status);
        }
        applyStatusFilter();
    }

    function renderDetail(cell, data, product, row) {
        const status = product.available ? 'available' : 'unavailable';
        const heading = element('h4', labels.sd_title + ' · ' + product.name, 'h6 mb-2 price-pos-heading');
        const availability = element('span', statusLabel(status), 'fb-badge price-pos-status');
        const timestamp = [data.shop?.name, data.date, data.timezone, data.generated_at].filter(Boolean).join(' · ');
        cell.replaceChildren(heading, availability, element('p', timestamp, 'small text-muted mt-2 mb-2'));
        cell.append(element('p', labels.sd_limitations, 'small text-muted mb-2'));

        const failedChecks = product.checks.filter(check => !check.passed);
        if (failedChecks.length) {
            const list = element('ul', '', 'mb-2');
            for (const check of failedChecks) {
                const reason = element('li', labels['sd_check_' + check.code] ?? check.code);
                const owner = labels[check.owner === 'shop' ? 'sd_owner_shop' : 'sd_owner_central'];
                reason.append(element('small', [owner, labels['sd_action_' + check.code]].filter(Boolean).join(' · '), 'd-block text-muted'));
                list.append(reason);
            }
            cell.append(list);
        } else {
            cell.append(element('p', labels.sd_blockers + ' · 0', 'mb-2'));
        }
        const stock = product.inventory?.initialized ? product.inventory.in_stock ?? '—' : '—';
        cell.append(element('p', labels.sd_stock + ' · ' + stock, 'mb-2'));

        const actions = element('div', '', 'd-flex flex-wrap gap-2');
        const diagnostics = element('a', labels.sd_title, 'btn btn-outline-secondary btn-sm');
        diagnostics.href = root.dataset.root + '/products/sale-diagnostics?product=' + encodeURIComponent(row.dataset.productId);
        const editor = row.querySelector('.input-group-price .btn-outline-secondary');
        if (editor) {
            const edit = element('button', labels.edit, 'btn btn-outline-secondary btn-sm');
            edit.type = 'button';
            edit.addEventListener('click', () => {
                const field = row.querySelector('input[name="portion_price"]');
                if (field.disabled) editor.click();
                field.focus();
            });
            actions.append(edit);
        }
        actions.append(diagnostics);
        cell.append(actions);
    }

    async function load() {
        if (!open) return;
        request?.abort();
        const currentRequest = new AbortController();
        request = currentRequest;
        const { row, cell } = open;
        const id = row.dataset.productId;
        cell.replaceChildren(element('p', labels.sd_loading, 'text-muted mb-0'));
        cell.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(root.dataset.root + '/ajax/products/' + encodeURIComponent(id) + '/sale-diagnostics', {
                credentials: 'same-origin',
                signal: currentRequest.signal,
            });
            if (!response.ok) throw new Error(response.status === 401 || response.status === 403 ? 'denied' : 'detail_error');
            const result = await response.json();
            const product = result.data?.products?.[0];
            if (!result.success || String(product?.id) !== id || !Array.isArray(product.checks) || typeof product.available !== 'boolean') {
                throw new Error('detail_error');
            }
            if (currentRequest.signal.aborted) return;
            updateStatus(id, product.available ? 'available' : 'unavailable');
            if (open?.cell === cell) renderDetail(cell, result.data, product, row);
        } catch (error) {
            if (currentRequest.signal.aborted) return;
            const message = element('p', labels[error.message === 'denied' ? 'sd_denied' : 'sd_detail_error'], 'alert alert-danger');
            message.setAttribute('role', 'alert');
            const retry = element('button', labels.sd_refresh, 'btn btn-outline-secondary btn-sm');
            retry.type = 'button';
            retry.addEventListener('click', load);
            cell.replaceChildren(message, retry);
        } finally {
            if (!currentRequest.signal.aborted) cell.removeAttribute('aria-busy');
        }
    }

    table.addEventListener('click', event => {
        const trigger = event.target.closest('[data-price-inspect]');
        if (!trigger) return;
        if (open?.trigger === trigger) {
            close(true);
            return;
        }
        close();
        const row = trigger.closest('[data-price-row]');
        const detail = element('tr', '', 'price-pos-detail');
        const cell = detail.insertCell();
        cell.id = 'price-diagnostic-' + row.dataset.productId;
        cell.colSpan = table.tHead.rows[0].cells.length;
        cell.className = 'p-3';
        cell.setAttribute('aria-live', 'polite');
        open = { row, trigger, detail, cell };
        row.after(detail);
        trigger.setAttribute('aria-controls', cell.id);
        trigger.setAttribute('aria-expanded', 'true');
        load();
    });

    table.addEventListener('keydown', event => {
        if (event.key === 'Escape' && (open?.detail.contains(event.target) || open?.trigger === event.target)) {
            event.preventDefault();
            close(true);
        }
    });

    root.addEventListener('price:list-visibility', syncVisibility);
    root.addEventListener('price:saved', event => {
        if (event.detail === open?.row.dataset.productId) {
            load();
        } else if (event.detail) {
            updateStatus(event.detail, 'unknown');
        }
    });
    statusFilter.addEventListener('change', applyStatusFilter);
    applyStatusFilter();
})();
