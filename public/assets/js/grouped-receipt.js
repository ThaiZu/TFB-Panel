(function bind(form, notes = new Map()) {
    const t = JSON.parse(form.dataset.messages);
    const scope = form.querySelector('#receipt-scope');
    const note = form.querySelector('#receipt-note');
    const pallets = [...form.querySelectorAll('[data-pallet]')];
    const review = form.querySelector('[data-review]');
    const missing = form.querySelector('[data-missing]');
    const dialog = form.querySelector('dialog');
    const summary = dialog.querySelector('[data-summary]');
    const confirmButton = dialog.querySelector('[data-confirm]');

    let selected, action, draft, busy = false;

    function selectScope() {
        const all = scope.value === 'all';
        selected = pallets.filter(p => all ? p.dataset.action === 'receive' : p.dataset.pallet === scope.value);
        for (const pallet of pallets) {
            pallet.hidden = !selected.includes(pallet);
            pallet.querySelectorAll('input').forEach(input => input.disabled = pallet.hidden);
        }
        note.value = notes.get(scope.value) || '';
        action = selected[0]?.dataset.action;
        form.querySelector('#receipt-actions').hidden = !action;
        missing.hidden = action !== 'receive' || all || scope.value === 'loose';
        review.textContent = action === 'found' ? t.receipt_found : all ? t.receipt_receive : t.receipt_receive_one;
    }

    function updateRow(row) {
        const actual = row.querySelector('[data-qty]').valueAsNumber;
        const damage = row.querySelector('[data-damage]');
        damage.max = Number.isFinite(actual) ? actual : 0;
        const diff = actual - Number(row.dataset.declared);
        const output = row.querySelector('[data-diff]');
        output.value = Number.isFinite(diff) ? (diff > 0 ? '+' : '') + diff : '—';
        output.classList.toggle('text-warning', !!diff || damage.valueAsNumber > 0);
    }

    for (const table of form.querySelectorAll('table')) {
        const labels = [...table.tHead.rows[0].cells].map(cell => cell.textContent);
        table.querySelectorAll('td').forEach(cell => cell.dataset.label = labels[cell.cellIndex]);
    }
    note.addEventListener('input', () => notes.set(scope.value, note.value));
    scope.addEventListener('change', selectScope);
    form.querySelectorAll('[data-damage]').forEach(input => updateRow(input.closest('tr')));
    form.addEventListener('input', event => {
        const row = event.target.closest('tr');
        if (row) updateRow(row);
    });
    form.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.hasAttribute('data-step')) {
            const row = button.closest('tr');
            row.querySelector('[data-qty]').stepUp(Number(button.dataset.step));
            updateRow(row);
        } else if (button.hasAttribute('data-add')) {
            const extras = button.closest('[data-pallet]').querySelector('[data-extras]');
            extras.append(form.querySelector('#receipt-extra').content.cloneNode(true));
            extras.lastElementChild.querySelector('input').focus();
        } else if (button.hasAttribute('data-remove')) {
            const add = button.closest('[data-pallet]').querySelector('[data-add]');
            button.closest('[data-extra]').remove();
            add.focus();
        }
    });

    function reviewReceipt(mode) {
        if (busy) return;
        const title = mode === 'missing' ? t.receipt_missing : review.textContent;
        dialog.querySelector('h2').textContent = title;
        summary.replaceChildren();
        const text = value => {
            const paragraph = document.createElement('p');
            paragraph.textContent = value;
            summary.append(paragraph);
        };
        text(selected.map(p => p.dataset.label).join(', '));
        draft = {action: mode, shipment_revision: Number(form.dataset.revision), pallet_id: scope.value,
            note: note.value.trim(), claims: []};
        if (draft.note) text(draft.note);
        if (mode === 'missing') {
            draft.confirm_missing = true;
            text(t.receipt_missing_confirm);
        } else {
            if (mode === 'found') text(t.receipt_found_confirm);
            draft.quantities = Object.create(null);
            draft.damaged = Object.create(null);
            draft.extras = [];
            if (scope.value === 'all') {
                draft.pallet_notes = Object.create(null);
                for (const {dataset} of selected) {
                    const local = notes.get(dataset.pallet)?.trim();
                    if (!local) continue;
                    text(dataset.label + ' · ' + local);
                    draft.pallet_notes[dataset.pallet] = [draft.note, local].filter(Boolean).join(' · ');
                }
            }
            const issues = [];
            for (const pallet of selected) {
                for (const row of pallet.querySelectorAll('tr[data-key]')) {
                    const {key, declared, name} = row.dataset;
                    const count = row.querySelector('[data-qty]').valueAsNumber;
                    const damage = row.querySelector('[data-damage]').valueAsNumber;
                    draft.quantities[key] = count;
                    draft.damaged[key] = damage;
                    if (count !== Number(declared) || damage) {
                        issues.push({key, text: [pallet.dataset.label, name, t.receipt_declared + ' ' + declared,
                            t.receipt_actual + ' ' + count, t.receipt_damaged + ' ' + damage].join(' · ')});
                    }
                }
                for (const row of pallet.querySelectorAll('[data-extra]')) {
                    const name = row.querySelector('[data-name]').value.trim();
                    const quantity = row.querySelector('[data-qty]').valueAsNumber;
                    issues.push({index: draft.extras.length, text: [pallet.dataset.label, t.receipt_unlisted,
                        name + ' × ' + quantity].join(' · ')});
                    draft.extras.push({name, quantity, pallet_id: pallet.dataset.pallet, claim: false});
                }
            }
            if (issues.length) text(t.receipt_claims);
            for (const issue of issues) {
                const label = document.createElement('label');
                label.className = 'd-flex align-items-center gap-2 mb-3';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'form-check-input flex-shrink-0';
                if (issue.key !== undefined) checkbox.dataset.key = issue.key;
                else checkbox.dataset.index = issue.index;
                label.append(checkbox, issue.text);
                summary.append(label);
            }
        }
        dialog.showModal();
    }

    // Keep unsent counts, extra items and notes in this tab only. The server
    // owns current access, status and revision, even for the other pallets.
    async function refreshRemaining() {
        const remaining = pallets.filter(p => p.dataset.action && !selected.includes(p));
        if (!remaining.length) return window.location.reload();
        const response = await fetch(window.location.href, {cache:'no-store'});
        if (!response.ok) return window.location.reload();
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = doc.getElementById('grouped-receipt');
        if (!next || next.dataset.order !== form.dataset.order || next.dataset.revision !== form.dataset.revision) {
            return window.location.reload();
        }
        const drafts = new Map();
        for (const current of remaining) {
            const id = current.dataset.pallet;
            const updated = [...next.querySelectorAll('[data-pallet]')].find(p => p.dataset.pallet === id);
            if (!updated || updated.dataset.action !== current.dataset.action) continue;
            updated.replaceWith(current);
            if (notes.has(id)) drafts.set(id, notes.get(id));
        }
        if (scope.value !== 'all' && notes.has('all')) drafts.set('all', notes.get('all'));
        form.replaceWith(next);
        bind(next, drafts);
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (action) reviewReceipt(action);
    });
    missing.addEventListener('click', () => reviewReceipt('missing'));
    dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
    confirmButton.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        for (const {dataset} of summary.querySelectorAll('input:checked')) {
            if (dataset.key !== undefined) draft.claims.push(dataset.key);
            else draft.extras[dataset.index].claim = true;
        }
        dialog.close();
        form.inert = true;
        try {
            const send = () => api('/ajax/material-orders/' + form.dataset.order + '/delivery', {method:'POST', data:draft});
            let result = await send();
            const unmapped = result.errors?.unmapped_products;
            if (!result.success && Array.isArray(unmapped) && unmapped.length) {
                const confirm = await Swal.fire({icon:'warning', title:t.receipt_unmapped,
                    text:unmapped.map(item => item.material_name || item.supplier_sku).join(', '),
                    showCancelButton:true, cancelButtonText:t.cancel, confirmButtonText:t.manual_open_delivery_confirm_save});
                if (!confirm.isConfirmed) return;
                draft.confirm_exclude_unmapped_products = true;
                result = await send();
            }
            if (result.success && result.data?.success_insert_delivery === true) {
                const costs = result.data.success_recalculate_costs;
                await Swal.fire({icon:costs ? 'success' : 'warning', title:t.delivery_saved,
                    text:costs ? '' : t.costs_recalculated_error});
                await refreshRemaining().catch(() => window.location.reload());
                return;
            }
            await Swal.fire({icon:'error', text:result.status === 409 || result.code === 409
                ? t.receipt_updated : result.description || t.something_went_wrong});
        } catch {
            await Swal.fire({icon:'error', text:t.something_went_wrong});
        } finally {
            busy = false;
            form.inert = false;
        }
    });
    selectScope();
})(document.getElementById('grouped-receipt'));
