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
        const heading = element('h4', labels.price_diagnosis, 'h6 mb-2 price-pos-heading');
        const availability = element('span', statusLabel(status), 'fb-badge price-pos-status');
        cell.dataset.posStatus = status;
        const timestamp = [data.shop?.name, data.date, data.timezone, data.generated_at].filter(Boolean).join(' · ');
        cell.replaceChildren(heading, availability, element('p', timestamp, 'small text-muted mt-2 mb-2'));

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
            cell.append(element('p', labels.price_no_blockers, 'mb-2'));
        }
        const qty = product.inventory?.in_stock;
        const stock = product.inventory?.initialized && qty != null && qty !== '' && Number.isFinite(Number(qty))
            ? new Intl.NumberFormat(document.documentElement.lang || 'pl', {maximumFractionDigits:4}).format(Number(qty)) : '—';
        cell.append(element('p', labels.sd_stock + ' · ' + stock, 'mb-2'));

        const actions = element('div', '', 'd-flex flex-wrap gap-2');
        const diagnostics = element('a', labels.sd_title, 'btn btn-outline-secondary btn-sm');
        diagnostics.href = root.dataset.root + '/products/sale-diagnostics?product=' + encodeURIComponent(row.dataset.productId);
        actions.append(diagnostics);
        cell.append(actions);
    }

    function pricingPanel(row, panel) {
        const source = row.querySelector('[data-price-editor]');
        const editor = source.cloneNode(true);
        editor.hidden = false;
        editor.classList.remove('mx-auto');
        editor.classList.add('price-pos-editor');
        const edit = editor.querySelector('.btn-outline-secondary');
        const save = editor.querySelector('.btn-success');
        edit.textContent = labels.price_edit_value;
        edit.setAttribute('aria-label', labels.price_edit_value);
        save.textContent = labels.save;

        const heading = element('h4', labels.price_conditions, 'h6 mb-2');
        const facts = element('dl', '', 'price-pos-facts mb-0');
        const value = cell => cell?.textContent.trim().replace(/\s+/g, ' ') || '—';
        function renderFacts() {
            const costStatus = value(row.querySelector('[data-price-cost-status]')?.content);
            facts.replaceChildren();
            for (const [label, amount] of [
                [labels.current_sale_price_gross, value(row.querySelector('[data-price-display]'))],
                [labels.mc_manufacturing_gross, value(row.querySelector('[data-price-cost]'))],
                [labels.tax_value_perc_short || 'VAT', value(row.cells[2])],
                [labels.max_sale_price_gross, value(row.cells[5])],
                [labels.mc_margin_net, value(row.cells[6].querySelector('.marge-real') ?? row.cells[6])],
                [labels.current_price_coefficient, value(row.querySelector('[data-current-price-coefficient]'))],
                [labels.cost_breakdown, costStatus],
            ]) {
                facts.append(element('dt', label, 'text-muted fw-normal'), element('dd', amount));
            }
        }
        renderFacts();
        save.removeAttribute('onclick');
        save.addEventListener('click', async () => {
            const field = editor.querySelector('input');
            if (!field.reportValidity()) return;
            if (await saveEdit(save, row)) renderFacts();
        });
        panel.append(heading, facts);
        const hint = row.querySelector('.portion-price-hint');
        if (hint) panel.append(element('p', hint.textContent.trim(), 'small text-muted mt-2 mb-0'));
        panel.append(editor);
    }

    async function load() {
        if (!open) return;
        request?.abort();
        const currentRequest = new AbortController();
        request = currentRequest;
        const { row, diagnostics: cell } = open;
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
            if (open?.diagnostics === cell) renderDetail(cell, result.data, product, row);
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
        cell.id = 'price-diagnostic-' + row.dataset.productId + (row.classList.contains('portion-row') ? '-portion-' + row.dataset.portionId : '');
        cell.colSpan = table.tHead.rows[0].cells.length;
        cell.className = 'p-3';
        const grid = element('div', '', 'price-pos-grid');
        const diagnostics = element('section', '', 'price-pos-panel');
        diagnostics.setAttribute('aria-live', 'polite');
        const pricing = element('section', '', 'price-pos-panel');
        pricingPanel(row, pricing);
        grid.append(diagnostics, pricing);
        cell.append(grid);
        open = { row, trigger, detail, diagnostics };
        row.after(detail);
        trigger.setAttribute('aria-controls', cell.id);
        trigger.setAttribute('aria-expanded', 'true');
        if (window.matchMedia('(max-width:767px)').matches) {
            table.closest('.table-responsive-sticky').scrollLeft = 0;
            cell.scrollIntoView({block:'nearest', inline:'nearest'});
        }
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
