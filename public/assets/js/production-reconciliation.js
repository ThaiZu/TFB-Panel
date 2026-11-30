(() => {
    const root = document.querySelector('[data-reconciliation]');
    if (!root) return;

    const find = selector => root.querySelector(selector);
    const copy = JSON.parse(find('[data-pr-translations]').textContent);
    const locale = root.lang || document.documentElement.lang || undefined;
    const quantityFormat = new Intl.NumberFormat(locale, {maximumFractionDigits: 4});
    const scale = 10000;
    const maxQuantity = 999999999999;
    const feedback = find('[data-feedback]');
    const form = find('[data-date-form]');
    const date = form.elements.date;
    const filter = find('[data-filter]');
    const body = find('[data-lines]');
    const dialog = find('[data-review-dialog]');
    const toggle = find('[data-pilot-toggle]');
    const review = find('[data-review]');
    const approve = find('[data-approve]');
    const cancel = find('[data-cancel]');
    const reviewFeedback = find('[data-review-feedback]');
    const rows = new Map();
    const drafts = new Map();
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
        const id = row.line.product_id;
        drafts.set(id, {quantity: row.quantity.value, reason: row.reason.value});
        pending = null;
        row.quantity.removeAttribute('aria-invalid');
        row.quantity.removeAttribute('aria-describedby');
        row.reason.removeAttribute('aria-invalid');
        row.reason.removeAttribute('aria-describedby');
        row.recount?.removeAttribute('aria-invalid');
        row.recount?.removeAttribute('aria-describedby');
        updateRow(row);
        applyFilter();
    }

    function updateRow(row) {
        const actual = row.quantity ? asUnits(row.quantity.value) : row.confirmed;
        const expected = asUnits(row.line.expected_quantity);
        const current = asUnits(row.line.current_quantity);
        const variance = difference(actual, expected);
        const correction = snapshot.status === 'approved' && row.previous
            ? asUnits(row.previous.adjustment_quantity)
            : row.quantity ? difference(targetStock(row.line, actual, row.recount?.checked), current) : asUnits(row.line.adjustment_quantity);
        row.difference.textContent = format(variance);
        row.difference.classList.toggle('pr-alert-value', variance !== null && variance !== 0);
        row.adjustment.textContent = format(correction);
        row.subsequent.textContent = format(row.recount?.checked ? 0 : asUnits(row.line.subsequent_quantity));
        row.discrepancy = variance === null || variance !== 0 || (correction !== null && correction !== 0)
            || (row.line.warnings?.length ?? 0) > 0;

        if (row.reason) {
            row.reason.required = row.recount?.checked === true;
            row.reason.placeholder = row.reason.required ? copy.pr_reason_required : copy.pr_reason_optional;
        }
    }

    function applyFilter() {
        let visible = 0;
        let discrepancies = 0;
        for (const row of rows.values()) {
            if (row.discrepancy) discrepancies++;
            row.element.hidden = filter.checked && !row.discrepancy;
            if (!row.element.hidden) visible++;
        }
        find('[data-table]').hidden = visible === 0;
        const summary = find('[data-summary]');
        summary.hidden = rows.size === 0;
        summary.textContent = copy.pr_rows.replace('{total}', rows.size).replace('{mismatched}', discrepancies);
        const empty = find('[data-empty]');
        empty.hidden = visible > 0;
        empty.textContent = rows.size === 0 ? copy.pr_empty : copy.pr_no_discrepancies;
    }

    function renderLine(line, previous) {
        const element = body.insertRow();
        const product = cell(element, '', 'pr-product');
        const name = document.createElement('strong');
        name.textContent = line.name || '#' + line.product_id;
        product.append(name);
        const unit = document.createElement('small');
        unit.className = 'd-block text-muted';
        unit.textContent = [line.unit === 'piece' ? copy.pr_piece : line.unit, '#' + line.product_id].filter(Boolean).join(' · ');
        product.append(unit);
        if (line.warnings?.length) {
            const warning = document.createElement('div');
            warning.className = 'pr-line-warnings';
            warning.textContent = line.warnings.map(warningText).join(' · ');
            product.append(warning);
        }

        const beforeOpening = asUnits(line.before_opening_quantity);
        for (const key of ['opening_quantity', 'production_quantity', 'other_quantity', 'sold_quantity', 'expected_quantity', 'counted_quantity']) {
            const value = asUnits(line[key]);
            const td = quantityCell(element, value);
            if (key === 'opening_quantity' && beforeOpening) {
                const note = document.createElement('small');
                note.className = 'd-block text-muted';
                note.textContent = copy.pr_before_opening.replace('{quantity}', format(beforeOpening));
                td.append(note);
            }
            if (key === 'counted_quantity' && line.kitchen_counted_at_utc) {
                const time = document.createElement('time');
                time.className = 'd-block text-muted';
                time.dateTime = line.kitchen_counted_at_utc;
                time.textContent = shopTime(line.kitchen_counted_at_utc);
                td.append(time);
            }
            if (key === 'expected_quantity' && value !== null && value < 0) td.classList.add('pr-alert-value');
            if (key === 'sold_quantity') {
                const refunded = asUnits(line.refunded_quantity);
                const returned = asUnits(line.returned_quantity);
                if (refunded || returned) {
                    const details = document.createElement('small');
                    details.className = 'd-block text-muted';
                    details.textContent = copy.pr_refund_return.replace('{refunds}', format(refunded)).replace('{returns}', format(returned));
                    td.append(details);
                }
            }
        }

        const confirmed = previous?.confirmed_quantity ?? line.counted_quantity;
        const inputCell = cell(element, '', 'pr-confirm');
        let quantity = null;
        let reason = null;
        let recount = null;
        if (canEdit()) {
            const draft = drafts.get(line.product_id);
            quantity = document.createElement('input');
            quantity.type = 'text';
            quantity.className = 'form-control';
            quantity.inputMode = 'decimal';
            quantity.maxLength = 15;
            quantity.required = true;
            quantity.value = draft?.quantity ?? confirmed ?? '';
            quantity.setAttribute('aria-label', copy.pr_confirmed + ' · ' + name.textContent);
            reason = document.createElement('input');
            reason.type = 'text';
            reason.className = 'form-control';
            reason.maxLength = 500;
            reason.value = draft?.reason ?? previous?.reason ?? '';
            reason.setAttribute('aria-label', copy.pr_reason + ' · ' + name.textContent);
            inputCell.append(quantity, reason);
            if (line.can_recount_now) {
                const label = document.createElement('label');
                label.className = 'pr-recount';
                recount = document.createElement('input');
                recount.type = 'checkbox';
                recount.className = 'form-check-input';
                recount.setAttribute('aria-label', copy.pr_recount_now + ' · ' + name.textContent);
                label.append(recount, copy.pr_recount_now);
                inputCell.append(label);
            }
        } else {
            inputCell.textContent = format(asUnits(confirmed));
            if (previous?.reason) {
                const note = document.createElement('small');
                note.className = 'd-block text-muted';
                note.textContent = previous.reason;
                inputCell.append(note);
            }
        }

        if (line.counted_at_utc && line.counted_at_utc !== line.kitchen_counted_at_utc && previous?.counted_at_utc) {
            const time = document.createElement('time');
            time.className = 'd-block text-muted';
            time.dateTime = line.counted_at_utc;
            time.textContent = shopTime(line.counted_at_utc);
            inputCell.append(time);
        }

        const row = {
            line, previous, element, quantity, reason, recount, confirmed: asUnits(confirmed),
            difference: quantityCell(element, null),
            current: quantityCell(element, asUnits(line.current_quantity)),
            subsequent: quantityCell(element, asUnits(line.subsequent_quantity)),
            adjustment: quantityCell(element, null),
        };
        quantity?.addEventListener('input', () => onChange(row));
        reason?.addEventListener('input', () => onChange(row));
        recount?.addEventListener('change', () => onChange(row));
        rows.set(line.product_id, row);
        updateRow(row);
    }

    function render(data) {
        if (!data || Number(data.shop_id) !== Number(root.dataset.shopId) || !Array.isArray(data.lines)) {
            throw new Error('Invalid shop reconciliation');
        }
        snapshot = data;
        body.replaceChildren();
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
        for (const line of data.lines) renderLine(line, previousLines.get(line.product_id));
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
            if (!keepDraft) drafts.clear();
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
                filter.checked = false;
                applyFilter();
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
    filter.addEventListener('input', applyFilter);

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
