(() => {
    const root = document.querySelector('[data-reconciliation]');
    if (!root) return;

    const find = selector => root.querySelector(selector);
    const copy = JSON.parse(find('[data-pr-translations]').textContent);
    const locale = root.lang || document.documentElement.lang || undefined;
    const quantityFormat = new Intl.NumberFormat(locale, {maximumFractionDigits: 4});
    const inputFormat = new Intl.NumberFormat(locale, {maximumFractionDigits: 4, useGrouping: false});
    const scale = 10000;
    const maxQuantity = 999999999999;
    const feedback = find('[data-feedback]');
    const form = find('[data-date-form]');
    const date = form.elements.date;
    const search = find('[data-search]');
    const range = find('[data-range]');
    const statusFilter = find('[data-status-filter]');
    const body = find('[data-lines]');
    const dialog = find('[data-review-dialog]');
    const toggle = find('[data-pilot-toggle]');
    const review = find('[data-review]');
    const approve = find('[data-approve]');
    const cancel = find('[data-cancel]');
    const reviewFeedback = find('[data-review-feedback]');
    const rows = new Map();
    const drafts = new Map();
    const expanded = new Set();
    const saleWarnings = new Set(['unmapped_sale', 'unmapped_portion']);
    const missingWarnings = new Set(['missing_opening', 'missing_shop_product', ...saleWarnings]);
    let snapshot = null;
    let pending = null;
    let busy = false;
    let stale = false;

    function asUnits(value) {
        if (value === null || value === undefined || value === '') return null;
        const match = String(value).trim().match(/^(-?)(\d{1,10})(?:[.,](\d{1,4}))?$/);
        if (!match) return null;
        const quantity = Number(match[2]) * scale + Number((match[3] || '').padEnd(4, '0'));
        return match[1] === '-' ? -quantity : quantity;
    }

    function format(amount) {
        return amount === null ? '—' : quantityFormat.format(amount / scale);
    }

    function difference(left, right) {
        return left === null || right === null ? null : left - right;
    }

    function targetStock(line, actual, recounted = false) {
        if (recounted) return actual;
        const later = asUnits(line.subsequent_quantity);
        return actual === null || later === null ? null : actual + later;
    }

    function commandQuantity(amount) {
        const decimals = String(amount % scale).padStart(4, '0').replace(/0+$/, '');
        return String(Math.trunc(amount / scale)) + (decimals ? '.' + decimals : '');
    }

    function setFeedback(element, text, level = 'info') {
        element.hidden = !text;
        element.textContent = text;
        element.className = 'alert alert-' + level;
    }

    function warningText(warning) {
        return copy['pr_warning_' + warning] || copy.pr_warning_unknown;
    }

    function shopTime(value) {
        const timestamp = new Date(value);
        return new Intl.DateTimeFormat(locale,
            {dateStyle: 'short', timeStyle: 'medium', timeZone: snapshot.timezone || 'UTC'}).format(timestamp);
    }

    function canEdit() {
        return Boolean(snapshot?.pilot_enabled && snapshot.can_approve && !stale);
    }

    function setBusy(value) {
        busy = value;
        root.setAttribute('aria-busy', String(value));
        for (const control of form.elements) control.disabled = value;
        review.disabled = value || !canEdit();
        approve.disabled = value || !pending;
        cancel.disabled = value;
        if (toggle) toggle.disabled = value;
        for (const row of rows.values()) {
            if (!row.quantity) continue;
            row.quantity.disabled = value || !canEdit();
            row.reason.disabled = value || !canEdit();
            if (row.recount) row.recount.disabled = value || !canEdit();
        }
    }

    async function request(path, method = 'GET', payload = null) {
        const options = {method, cache: 'no-store', credentials: 'same-origin', headers: {Accept: 'application/json'}};
        if (payload) {
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-Token'] = root.dataset.csrf;
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(root.dataset.endpoint + path, options);
        const data = await response.json().catch(() => null);
        if (!response.ok || data?.success !== true || !data.data) {
            throw Object.assign(new Error('request'), {status: response.ok ? 502 : response.status});
        }
        return data.data;
    }

    function cell(row, text, align = '') {
        const td = row.insertCell();
        td.textContent = text;
        td.className = align;
        return td;
    }

    function quantityCell(row, amount) {
        return cell(row, format(amount), 'pr-qty text-end');
    }

    function onChange(row) {
        drafts.set(row.line.product_id, {quantity: row.quantity.value, reason: row.reason.value});
        pending = null;
        for (const control of [row.quantity, row.reason, row.recount]) {
            control?.removeAttribute('aria-invalid');
            control?.removeAttribute('aria-describedby');
        }
        updateRow(row);
        applyFilter(true);
    }

    function formatSigned(amount) {
        return amount > 0 ? '+' + format(amount) : format(amount);
    }

    function updateRow(row) {
        const actual = row.quantity ? asUnits(row.quantity.value) : row.saved ?? row.counted;
        const variance = difference(actual, asUnits(row.line.expected_quantity));
        const recounted = row.recount?.checked === true;
        const needsRecount = row.line.requires_recount && !recounted;
        let adjustment = asUnits(row.line.adjustment_quantity);
        if (snapshot.status === 'approved' && row.previous) {
            adjustment = asUnits(row.previous.adjustment_quantity);
        } else if (row.quantity) {
            adjustment = needsRecount ? null : difference(targetStock(row.line, actual, recounted), asUnits(row.line.current_quantity));
        }
        row.difference.textContent = formatSigned(variance);
        row.difference.classList.toggle('pr-alert-value', variance !== null && variance !== 0);
        row.adjustment.textContent = formatSigned(adjustment);
        row.subsequent.textContent = formatSigned(recounted ? 0 : asUnits(row.line.subsequent_quantity));

        row.mismatch = variance !== null && variance !== 0;
        row.missing = actual === null || asUnits(row.line.current_quantity) === null
            || asUnits(row.line.expected_quantity) === null || row.warnings.some(code => missingWarnings.has(code));
        row.other = row.warnings.some(code => !missingWarnings.has(code) && code !== 'missing_count')
            || (!row.mismatch && adjustment !== null && adjustment !== 0);

        const status = needsRecount ? copy.pr_row_recount : row.missing ? copy.pr_row_missing
            : row.other ? copy.pr_row_attention : '';
        row.status.textContent = status;
        row.status.hidden = !status;
        if (row.reason) {
            row.reason.required = recounted;
            row.reason.placeholder = recounted ? copy.pr_reason_required : copy.pr_reason_optional;
        }
        if (row.quantity) {
            row.confirmation.textContent = actual === null ? '' : !recounted && actual === row.saved ? copy.pr_previous_value
                : !recounted && actual === row.counted ? copy.pr_from_kitchen : copy.pr_to_confirm;
            row.confirmation.hidden = actual === null;
        }
    }

    function normalizeSearch(text) {
        return String(text ?? '').toLocaleLowerCase(locale).normalize('NFD').replace(/\p{Diacritic}/gu, '').replaceAll('ł', 'l');
    }

    function applyFilter(keepFocus = false) {
        const terms = normalizeSearch(search.value).trim().split(/\s+/).filter(Boolean);
        let visible = 0;
        let mismatches = 0;
        let missing = 0;
        for (const row of rows.values()) {
            if (row.mismatch) mismatches++;
            if (row.missing) missing++;
            const focused = keepFocus && (row.element.contains(document.activeElement) || row.detail.contains(document.activeElement));
            const matches = (range.value === 'all' || row.activity) && (statusFilter.value === 'all' || row[statusFilter.value])
                && terms.every(term => term.startsWith('#') ? String(row.line.product_id) === term.slice(1) : row.searchText.includes(term));
            row.element.hidden = !matches && !focused;
            row.detail.hidden = row.element.hidden || !expanded.has(row.line.product_id);
            if (!row.element.hidden) visible++;
        }
        find('[data-table]').hidden = visible === 0;
        const summary = find('[data-summary]');
        summary.hidden = !snapshot;
        const counts = copy.pr_rows.replace('{visible}', visible).replace('{total}', rows.size)
            .replace('{mismatched}', mismatches).replace('{missing}', missing);
        if (summary.textContent !== counts) summary.textContent = counts;
        const empty = find('[data-empty]');
        empty.hidden = visible > 0;
        empty.textContent = rows.size === 0 ? copy.pr_empty : copy.pr_no_results;
    }

    function resetFilters(scope = 'activity') {
        search.value = '';
        range.value = scope;
        statusFilter.value = 'all';
        applyFilter();
    }

    function setExpanded(row, open) {
        if (open) expanded.add(row.line.product_id);
        else expanded.delete(row.line.product_id);
        row.button.setAttribute('aria-expanded', String(open));
        row.detail.hidden = row.element.hidden || !open;
    }

    function note(text, className = 'd-block text-muted') {
        const small = document.createElement('small');
        small.className = className;
        small.textContent = text;
        return small;
    }

    function timestamp(value) {
        const time = document.createElement('time');
        time.dateTime = value;
        time.className = 'd-block text-muted';
        time.textContent = shopTime(value);
        return time;
    }

    function detailQuantity(grid, label, value) {
        const group = document.createElement('div');
        const term = document.createElement('dt');
        const quantity = document.createElement('dd');
        term.textContent = label;
        quantity.textContent = value;
        group.append(term, quantity);
        grid.append(group);
        return quantity;
    }

    function renderDetails(row) {
        const {line, previous, counted, name, detail, warnings} = row;
        const container = detail.insertCell();
        container.colSpan = 7;
        const details = document.createElement('div');
        details.className = 'pr-details';
        details.id = 'pr-details-' + line.product_id;
        container.append(details);
        const grid = document.createElement('dl');
        grid.className = 'pr-details-grid';
        const opening = detailQuantity(grid, copy.pr_opening, format(asUnits(line.opening_quantity)));
        const beforeOpening = asUnits(line.before_opening_quantity);
        if (beforeOpening) opening.append(note(copy.pr_before_opening.replace('{quantity}', formatSigned(beforeOpening))));
        detailQuantity(grid, copy.pr_other, formatSigned(asUnits(line.other_quantity)));
        const count = detailQuantity(grid, copy.pr_counted, format(counted));
        if (line.kitchen_counted_at_utc) count.append(timestamp(line.kitchen_counted_at_utc));
        row.subsequent = detailQuantity(grid, copy.pr_subsequent, '');
        row.adjustment = detailQuantity(grid, snapshot.status === 'approved' && previous ? copy.pr_saved_adjustment : copy.pr_adjustment, '');
        details.append(grid);
        details.append(note(copy.pr_formula, 'd-block text-muted pr-detail-note'));
        const refunded = asUnits(line.refunded_quantity);
        const returned = asUnits(line.returned_quantity);
        if (refunded || returned) {
            details.append(note(copy.pr_refund_return.replace('{refunds}', format(refunded)).replace('{returns}', format(returned)), 'd-block text-muted pr-detail-note'));
        }
        if (previous?.counted_at_utc && line.counted_at_utc && line.counted_at_utc !== line.kitchen_counted_at_utc) {
            details.append(note(copy.pr_confirmation_time.replace('{time}', shopTime(line.counted_at_utc)), 'd-block text-muted pr-detail-note'));
        }
        if (warnings.length) {
            const list = document.createElement('ul');
            list.className = 'pr-line-warnings';
            for (const code of warnings) {
                const item = document.createElement('li');
                item.textContent = warningText(code);
                list.append(item);
            }
            details.append(list);
        }
        if (!row.quantity) {
            if (previous?.reason) details.append(note(copy.pr_reason + ' · ' + previous.reason, 'd-block pr-detail-note'));
            return;
        }
        const controls = document.createElement('div');
        controls.className = 'pr-detail-controls';
        const label = document.createElement('label');
        label.className = 'pr-reason';
        const reason = document.createElement('input');
        reason.type = 'text';
        reason.className = 'form-control';
        reason.maxLength = 500;
        reason.value = drafts.get(line.product_id)?.reason ?? previous?.reason ?? '';
        reason.setAttribute('aria-label', copy.pr_reason + ' · ' + name);
        label.append(note(copy.pr_reason), reason);
        controls.append(label);
        row.reason = reason;
        if (line.can_recount_now) {
            const recountLabel = document.createElement('label');
            recountLabel.className = 'pr-recount';
            const recount = document.createElement('input');
            recount.type = 'checkbox';
            recount.className = 'form-check-input';
            recount.setAttribute('aria-label', copy.pr_recount_now + ' · ' + name);
            recountLabel.append(recount, copy.pr_recount_now);
            controls.append(recountLabel);
            row.recount = recount;
        }
        details.append(controls);
    }

    function renderLine(line, previous, fragment) {
        const element = document.createElement('tr');
        const detail = document.createElement('tr');
        element.dataset.productRow = '';
        detail.className = 'pr-detail-row';
        detail.dataset.detailRow = '';
        detail.hidden = true;
        const name = line.name || '#' + line.product_id;
        const product = cell(element, '', 'pr-product');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'pr-product-name';
        button.setAttribute('aria-label', copy.pr_product_details.replace('{name}', name));
        button.setAttribute('aria-controls', 'pr-details-' + line.product_id);
        const title = document.createElement('span');
        title.textContent = name;
        button.append(title);
        const unit = line.unit === 'piece' ? copy.pr_piece : line.unit;
        const status = note('', 'd-block pr-product-status text-muted');
        product.append(button, note([line.sku || '#' + line.product_id, unit].filter(Boolean).join(' · ')), status);
        quantityCell(element, asUnits(line.production_quantity));
        quantityCell(element, asUnits(line.sold_quantity));
        const expected = asUnits(line.expected_quantity);
        if (expected < 0) quantityCell(element, expected).classList.add('pr-alert-value');
        else quantityCell(element, expected);

        const inputCell = cell(element, '', 'pr-confirm');
        const counted = asUnits(line.counted_quantity);
        const saved = asUnits(previous?.confirmed_quantity);
        const confirmation = note('');
        let quantity = null;
        if (canEdit()) {
            quantity = document.createElement('input');
            quantity.type = 'text';
            quantity.className = 'form-control';
            quantity.inputMode = 'decimal';
            quantity.maxLength = 15;
            quantity.required = true;
            const proposed = saved ?? counted;
            quantity.value = drafts.get(line.product_id)?.quantity ?? (proposed === null ? '' : inputFormat.format(proposed / scale));
            quantity.setAttribute('aria-label', copy.pr_to_confirm + ' · ' + name);
            inputCell.append(quantity, confirmation);
        } else {
            inputCell.textContent = format(saved);
            if (saved === null && counted !== null) {
                confirmation.textContent = copy.pr_kitchen_pending.replace('{quantity}', format(counted));
                inputCell.append(confirmation);
            }
        }

        const diffCell = quantityCell(element, null);
        const variance = document.createElement('span');
        diffCell.replaceChildren(variance);
        if (!quantity && saved === null && counted !== null && expected !== null) diffCell.append(note(copy.pr_from_kitchen));
        quantityCell(element, asUnits(line.current_quantity));
        const warnings = line.warnings ?? [];
        const activity = ['production_quantity', 'sold_quantity', 'gross_sold_quantity', 'refunded_quantity'].some(key => {
            const value = asUnits(line[key]);
            return value !== null && value !== 0;
        }) || warnings.some(code => saleWarnings.has(code));
        const row = {
            line, previous, name, element, detail, button, quantity, counted, saved, confirmation, warnings, status, activity,
            difference: variance, searchText: normalizeSearch([name, line.sku, line.product_id].join(' ')),
        };
        renderDetails(row);
        setExpanded(row, expanded.has(line.product_id));
        button.addEventListener('click', () => setExpanded(row, !expanded.has(line.product_id)));
        quantity?.addEventListener('input', () => onChange(row));
        row.reason?.addEventListener('input', () => onChange(row));
        row.recount?.addEventListener('change', () => onChange(row));
        rows.set(line.product_id, row);
        updateRow(row);
        fragment.append(element, detail);
    }

    function render(data) {
        if (!data || Number(data.shop_id) !== Number(root.dataset.shopId) || !Array.isArray(data.lines)) {
            throw new Error('Invalid shop reconciliation');
        }
        snapshot = data;
        rows.clear();

        date.value = data.date;
        if (data.today) date.max = data.today;
        const url = new URL(location.href);
        url.searchParams.set('date', data.date);
        history.replaceState(null, '', url);

        const shop = find('[data-shop-name]');
        shop.hidden = false;
        shop.textContent = data.shop_name || copy.pr_shop + ' #' + data.shop_id;
        const dayStatus = find('[data-day-status]');
        dayStatus.hidden = false;
        dayStatus.textContent = data.pilot_enabled ? (copy['pr_status_' + data.status] || copy.pr_status_open) : copy.pr_status_disabled;
        dayStatus.dataset.state = data.status === 'approved' ? 'live' : 'open';

        const warnings = find('[data-global-warnings]');
        const list = [];
        if (!data.pilot_enabled) list.push(copy.pr_disabled);
        for (const warning of data.warnings ?? []) {
            if (warning !== 'empty_day') list.push(warningText(warning));
        }
        warnings.replaceChildren(...list.map(text => {
            const item = document.createElement('li');
            item.textContent = text;
            return item;
        }));
        warnings.hidden = list.length === 0;

        const prior = data.approval;
        const approval = find('[data-approval]');
        approval.hidden = !prior;
        if (prior) {
            const actor = prior.approved_by;
            const author = actor?.name || (actor?.id ? '#' + actor.id : '—');
            const time = prior.approved_at ? shopTime(prior.approved_at) : '—';
            approval.textContent = copy.pr_last_approval.replace('{actor}', author).replace('{time}', time);
        }
        if (toggle) {
            toggle.hidden = !data.can_configure;
            toggle.textContent = data.pilot_enabled ? copy.pr_disable : copy.pr_enable;
        }

        const previousLines = new Map((prior?.lines ?? []).map(line => [line.product_id, line]));
        const fragment = document.createDocumentFragment();
        for (const line of data.lines) renderLine(line, previousLines.get(line.product_id), fragment);
        body.replaceChildren(fragment);
        find('[data-actions]').hidden = !canEdit() || data.lines.length === 0;
        applyFilter();
        setBusy(busy);
    }

    function reportError(error, element = feedback) {
        const message = [401, 403].includes(error.status) ? copy.pr_forbidden
            : error.status === 422 ? copy.pr_invalid : copy.pr_unavailable;
        setFeedback(element, message, 'danger');
    }

    async function load(day, keepDraft = false) {
        setBusy(true);
        setFeedback(feedback, copy.pr_loading);
        try {
            const data = await request(day ? '?date=' + encodeURIComponent(day) : '');
            if (!keepDraft) {
                drafts.clear();
                expanded.clear();
            }
            pending = null;
            stale = false;
            render(data);
            setFeedback(feedback, null);
            return true;
        } catch (error) {
            stale = true;
            reportError(error);
            return false;
        } finally {
            setBusy(false);
        }
    }

    function prepare() {
        const lines = [];
        for (const row of rows.values()) {
            const amount = asUnits(row.quantity.value);
            const reason = row.reason.value.trim();
            const badQuantity = amount === null || amount < 0 || amount > maxQuantity;
            const recounted = row.recount?.checked === true;
            const needsRecount = row.line.requires_recount === true && !recounted;
            const target = targetStock(row.line, amount, recounted);
            const badTarget = target === null || target < 0 || target > maxQuantity;
            const badReason = row.reason.required && reason === '';
            if (needsRecount || badQuantity || badTarget || badReason) {
                const field = needsRecount && row.recount ? row.recount : badReason && !badQuantity && !badTarget ? row.reason : row.quantity;
                if (row.element.hidden) resetFilters('all');
                if (row.detail.contains(field)) setExpanded(row, true);
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', feedback.id);
                field.focus();
                const error = needsRecount ? copy.pr_recount_required : badQuantity ? copy.pr_invalid_quantity
                    : badTarget ? copy.pr_invalid_target : copy.pr_enter_reason;
                setFeedback(feedback, error, 'danger');
                return null;
            }
            lines.push({product_id: row.line.product_id, confirmed_quantity: commandQuantity(amount), ...(reason ? {reason} : {}),
                ...(recounted ? {recounted_now: true} : {})});
        }
        return {date: snapshot.date, version: snapshot.version, lines};
    }

    function preview(payload) {
        const tbody = find('[data-preview]');
        tbody.replaceChildren();
        for (const line of payload.lines) {
            const row = rows.get(line.product_id);
            const value = asUnits(line.confirmed_quantity);
            const tr = tbody.insertRow();
            cell(tr, row.line.name || '#' + line.product_id);
            quantityCell(tr, value);
            const target = targetStock(row.line, value, line.recounted_now === true);
            quantityCell(tr, target);
            quantityCell(tr, difference(target, asUnits(row.line.current_quantity)));
        }
    }

    function requestId() {
        return crypto.randomUUID?.() ?? Array.from(crypto.getRandomValues(new Uint8Array(16)), value => value.toString(16).padStart(2, '0')).join('');
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!busy) load(date.value, stale && snapshot?.date === date.value);
    });
    search.addEventListener('input', () => applyFilter());
    range.addEventListener('change', () => applyFilter());
    statusFilter.addEventListener('change', () => applyFilter());
    find('[data-reset-filters]').addEventListener('click', () => resetFilters());
    body.addEventListener('focusout', () => requestAnimationFrame(() => applyFilter(true)));

    review.addEventListener('click', () => {
        if (busy || !canEdit()) return;
        const payload = prepare();
        if (!payload) return;
        const key = JSON.stringify(payload);
        if (!pending || pending.key !== key) pending = {key, payload: {...payload, request_id: requestId()}};
        preview(payload);
        setFeedback(feedback, null);
        setFeedback(reviewFeedback, null);
        approve.disabled = false;
        dialog.showModal();
    });

    dialog.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });
    approve.addEventListener('click', async () => {
        if (busy || !pending || !canEdit()) return;
        setBusy(true);
        try {
            const data = await request('/approve', 'POST', pending.payload);
            pending = null;
            drafts.clear();
            render(data);
            dialog.close();
            setFeedback(feedback, copy.pr_saved, 'success');
        } catch (error) {
            if (error.status === 409) {
                const day = snapshot.date;
                pending = null;
                stale = true;
                dialog.close();
                if (await load(day, true)) setFeedback(feedback, copy.pr_stale, 'warning');
            } else if ([400, 401, 403, 404, 413, 422].includes(error.status)) {
                pending = null;
                reportError(error, reviewFeedback);
            } else {
                setFeedback(reviewFeedback, copy.pr_retry, 'warning');
            }
        } finally {
            setBusy(false);
        }
    });

    toggle?.addEventListener('click', async () => {
        if (busy || !snapshot?.can_configure) return;
        setBusy(true);
        try {
            await request('/settings', 'PATCH', {enabled: !snapshot.pilot_enabled});
            await load(snapshot.date, true);
        } catch (error) {
            reportError(error);
        } finally {
            setBusy(false);
        }
    });

    load(new URLSearchParams(location.search).get('date') || '');
})();
