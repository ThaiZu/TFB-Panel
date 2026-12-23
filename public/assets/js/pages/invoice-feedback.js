(() => {
    const labels = document.currentScript.dataset;
    const dg = JSON.parse(labels.digiteal || '{}');
    const pending = new Map();
    const completed = new Map();
    let revision = 0;
    window.peppolReadVersion = () => revision;
    // A GET may have started before the corresponding POST finished.
    window.mergePeppolRow = (doc, readVersion) => {
        const id = Number(doc.id);
        const previous = completed.get(id);
        const active = pending.get(id);
        const phase = window.peppolState(doc).phase;
        const final = ['DELIVERED', 'FAILED', 'CONFLICT', 'ACCEPTED'].includes(phase);
        if (active && ['QUEUED','VERIFY'].includes(phase)) active.blockRetry = phase;
        if (active && phase === 'SENDING') active.sending = true;
        if (phase === 'VALIDATION_REJECTED' && previous?.changes.peppol_phase === phase && !doc.peppol_validation_code) {
            doc.peppol_validation_code = previous.changes.peppol_validation_code;
        }
        if (active && final) active.final = true;
        if (!final && previous) {
            const saved = previous.changes.peppol_phase;
            const protectedRead = phase === 'QUEUED' || (phase === 'VERIFY' && window.peppolState(previous.changes).retry)
                || (phase === 'SENDING' && saved?.startsWith('VALIDATION_'));
            const staleReady = phase === 'READY' && ['QUEUED','ACCEPTED','DELIVERED','CONFLICT','FAILED'].includes(saved);
            if (staleReady || (previous.revision > readVersion && (!protectedRead || ['ACCEPTED','DELIVERED','CONFLICT','FAILED'].includes(saved)))) {
                Object.assign(doc, previous.changes);
            }
        }
        if (active && !final && window.peppolState(doc).retry) doc.peppol_phase = 'SENDING';
        return doc;
    };
    const phases = {
        READY: ['ready', '', true],
        VALIDATING: ['validating'],
        SENDING: ['sending'],
        QUEUED: ['queued', dg.wait],
        ACCEPTED: ['accepted'],
        DELIVERED: ['delivered'],
        REJECTED: ['refused', labels.rejected, true],
        VALIDATION_REJECTED: ['invalidXml', dg.invalidHelp, true],
        VALIDATION_UNAVAILABLE: ['unavailable', dg.retryHelp, true],
        FAILED: ['failed', dg.failedHelp],
        CONFLICT: ['check', dg.failedHelp],
        VERIFY: ['check', labels.pending]
    };
    const guidance = {
        RECIPIENT_NOT_IN_PEPPOL: 'recipient',
        PARTICIPANT_NOT_REGISTERED_TO_CALLER: 'permission',
        FILE_TOO_LARGE: 'size',
        INVALID_DOCUMENT: 'invalidHelp',
        VALIDATION_TYPE_MISMATCH: 'wrongDocument',
        FAILED_TO_PRODUCE_SBDH: 'envelope',
        DUPLICATED_DOCUMENT: 'duplicateDocument',
        CONFIGURATION_INVALID: 'configuration',
        NOT_AVAILABLE_IN_PROD: 'configuration',
        PARTICIPANT_HTTP_401: 'configuration',
        PARTICIPANT_HTTP_403: 'permission',
        REFERENCE_CONFLICT: 'references',
        MLR_REJECTED: 'technicalRejection',
        REMOTE_AP_UNAVAILABLE: 'remote',
        RECIPIENT_AP_UNAVAILABLE: 'remote',
        RECIPIENT_SMP_UNAVAILABLE: 'registry',
        DIGITEAL_AP_500_ERROR: 'operator',
        DIGITEAL_AP_ERROR: 'operator',
        RATE_LIMITED: 'rate',
        TECHNICAL_ERROR: 'technical'
    };
    const rule = value => typeof value === 'string' && /^[a-z0-9._-]{1,96}$/i.test(value);
    window.peppolState = doc => {
        const status = doc.peppol_status;
        const legacy = status === 'DELIVERED' ? 'DELIVERED'
            : status === 'SENT' || Number(doc.was_sent_peppol) === 1 ? 'ACCEPTED'
            : status === 'ERROR' && String(doc.peppol_error || '').startsWith('HTTP_REJECTED ') ? 'REJECTED'
            : status ? 'VERIFY' : 'READY';
        const reported = doc.peppol_phase || legacy;
        const phase = doc.peppol_response && phases[reported]?.[2] ? 'VERIFY' : reported;
        const [key, help, retry] = Object.hasOwn(phases, phase) ? phases[phase] : phases.VERIFY;
        const code = doc.peppol_provider_code || doc.peppol_validation_code;
        const reason = Object.hasOwn(guidance, code) ? dg[guidance[code]] : '';
        const info = [];
        if (reason) info.push(reason);
        if (!reason || !retry) info.push(help);
        else if (['remote','registry','operator','rate'].includes(guidance[code])) info.push(dg.retryHelp);
        if (rule(doc.peppol_validation_code) && !Object.hasOwn(guidance, doc.peppol_validation_code)) {
            info.push((phase.startsWith('VALIDATION_') ? '' : dg.warning + ' · ') + doc.peppol_validation_code);
        }
        if (rule(doc.peppol_future_code)) {
            info.push(dg.future + (doc.peppol_future_code === 'FUTURE_VALIDATION_FAILED' ? '' : ' (' + doc.peppol_future_code + ')'));
        }
        const reply = doc.peppol_response;
        const sent = phase === 'ACCEPTED' || phase === 'DELIVERED';
        let title = key === 'check' ? labels.check : dg[key];
        if (phase === 'DELIVERED' && ['AP','RE'].includes(reply)) {
            title = reply === 'AP' ? dg.buyerAccepted : dg.buyerRejected;
            info.push(dg.delivered + '.');
        } else if (['AB','IP','UQ','CA','AP','RE','PD','CONFLICT'].includes(reply)) {
            info.push(dg.buyer + ' · ' + dg[reply] + '.');
        }
        if (['RE','UQ','CONFLICT'].includes(reply)) info.push(dg.buyerAction);
        return {
            title, help: info.filter(Boolean).join(' '),
            retry: Boolean(retry), sent, phase,
            attention: !sent && !['READY','QUEUED','SENDING','VALIDATING'].includes(phase) ||
                code === 'MLR_REJECTED' || ['RE','UQ','CONFLICT'].includes(reply)
        };
    };
    window.invoiceNeedsReview = doc => {
        const state = window.peppolState(doc);
        return !state.retry && !state.sent;
    };
    const archiveDownload = (base, id, attempt) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-outline-secondary';
        button.textContent = dg.downloadXml;
        button.setAttribute('aria-label', dg.downloadXml + ' · ' + dg.attempt + ' #' + attempt);
        button.onclick = async () => {
            button.disabled = true;
            try {
                const response = await fetch('/panel' + base + '/' + attempt + '/xml', {cache:'no-store'});
                if (!response.ok || response.headers.get('Content-Type')?.split(';')[0] !== 'application/xml') {
                    throw new Error('archive');
                }
                const link = document.createElement('a');
                link.href = URL.createObjectURL(await response.blob());
                link.download = 'peppol-' + id + '-' + attempt + '.xml';
                link.click();
                setTimeout(() => URL.revokeObjectURL(link.href), 30000);
            } catch {
                window.alert(dg.archiveError);
            } finally {
                button.disabled = false;
            }
        };
        return button;
    };
    const archiveHistory = id => {
        const base = '/ajax/invoices/' + id + '/peppol-history';
        const details = document.createElement('details');
        details.className = 'mt-2 text-break small';
        const summary = document.createElement('summary');
        summary.textContent = dg.history;
        const body = document.createElement('div');
        body.setAttribute('aria-live','polite');
        details.append(summary,body);
        let loading = false;
        details.ontoggle = async () => {
            if (!details.open || loading) return;
            loading = true;
            body.textContent = dg.archiveLoading;
            try {
                const result = await api(base);
                if (!result.success || !Array.isArray(result.data)) throw new Error('history');
                body.textContent = result.data.length ? '' : dg.emptyHistory;
                for (const attempt of result.data) {
                    const state = window.peppolState(attempt);
                    const block = document.createElement('div');
                    block.className = 'border-top py-2';
                    const title = document.createElement('strong');
                    title.className = 'd-block';
                    title.textContent = [dg.attempt + ' #' + attempt.id,attempt.created_at,state.title].filter(Boolean).join(' · ');
                    block.appendChild(title);
                    if (state.help) {
                        const help = document.createElement('div');
                        help.textContent = state.help;
                        block.appendChild(help);
                    }
                    for (const event of attempt.events) {
                        const line = document.createElement('div');
                        line.className = 'mb-1';
                        line.textContent = [event.executed_at || event.received_at,event.event_type,event.outcome,event.event_code]
                            .filter(Boolean).join(' · ');
                        block.appendChild(line);
                    }
                    block.appendChild(archiveDownload(base,id,Number(attempt.id)));
                    body.appendChild(block);
                }
            } catch {
                body.textContent = dg.archiveError;
            } finally {
                loading = false;
            }
        };
        return details;
    };
    // Use text nodes for all labels and rule codes. The same renderer serves invoices and credit notes.
    window.renderPeppol = (doc, cell, actionCell = cell, correction = false) => {
        const state = window.peppolState(doc);
        cell.setAttribute('aria-live', 'polite');
        cell.dataset.peppolRow = String(Number(doc.id));
        cell.replaceChildren();
        if (actionCell !== cell) actionCell.replaceChildren();
        const label = document.createElement('span');
        label.className = 'd-block fw-semibold text-break' + (state.attention ? ' text-danger' : state.sent ? ' text-success' : '');
        label.textContent = state.title;
        cell.appendChild(label);
        if (state.help) {
            const detail = document.createElement('small');
            detail.className = 'd-block text-break mb-1';
            detail.textContent = state.help;
            actionCell.appendChild(detail);
        }
        if (state.phase !== 'READY' && dg.history) cell.appendChild(archiveHistory(Number(doc.id)));
        if (!state.retry) return;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-dark btn-sm';
        button.textContent = labels.send;
        button.onclick = () => window.submitPeppol(doc,button,cell,actionCell,correction);
        actionCell.appendChild(button);
        if (correction || doc.invoice_type === 'CORRECTION' || doc.date_last_emailed || state.phase !== 'READY' || !dg.channelCheck) return;

        const check = document.createElement('button');
        check.type = 'button';
        check.dataset.deliveryChannel = String(Number(doc.id));
        check.className = 'btn btn-sm btn-outline-secondary';
        check.textContent = dg.channelCheck;
        check.setAttribute('aria-label', dg.channelCheck + ' · ' + (doc.invoice_number || '#' + doc.id));
        const result = document.createElement('small');
        result.className = 'd-block text-break';
        result.setAttribute('role','status');
        actionCell.append(check, result);
    };
    window.submitPeppol = async (doc, button, cell, actionCell, correction) => {
        const id = Number(doc.id);
        if (button.disabled || pending.has(id) || !window.peppolState(doc).retry) return;
        const task = {final:false};
        pending.set(id,task);
        const reference = (correction ? dg.credit : dg.invoice) + ' ' +
            ((correction ? doc.correction_number : doc.invoice_number) || ('#' + id));
        if (document.activeElement === button) {
            cell.tabIndex = -1;
            cell.focus({preventScroll:true});
        }
        button.disabled = true;
        button.textContent = dg.validating;
        const collection = correction ? 'corrections' : 'invoices';
        let res;
        try {
            res = await api('/ajax/' + collection + '/' + id + '/send-by-peppol', {
                method: 'POST', data: {id_invoice: id}
            });
        } catch (error) {
            res = null;
        }
        pending.delete(id);
        if (task.final) return;
        const data = res?.data;
        const confirmed = res?.success === true && data?.success === true &&
            ['QUEUED','ACCEPTED','DELIVERED'].includes(data.phase);
        const errorPhase = {
            PEPPOL_VALIDATION_REJECTED: 'VALIDATION_REJECTED',
            PEPPOL_VALIDATION_UNAVAILABLE: 'VALIDATION_UNAVAILABLE',
            PEPPOL_SENDING_ERROR: 'REJECTED',
            PEPPOL_DELIVERY_FAILED: 'FAILED'
        };
        const details = confirmed ? data : res?.errors;
        const phase = confirmed ? data.phase : ['FAILED','REJECTED','VERIFY','CONFLICT'].includes(details?.phase)
            ? details.phase : errorPhase[res?.description] || 'VERIFY';
        if (task.sending && phase.startsWith('VALIDATION_')) return;
        if (task.blockRetry && (phases[phase]?.[2] || (task.blockRetry === 'QUEUED' && phase === 'VERIFY' && !details?.phase))) return;
        const changes = {
            peppol_phase: phase, was_sent_peppol: confirmed && phase !== 'QUEUED' ? 1 : 0,
            peppol_validation_code: details?.validation_code ?? details?.rule ?? null,
            peppol_future_code: details?.future_validation_code ?? null,
            peppol_provider_code: details?.provider_code ?? null,
            peppol_response: details?.buyer_response ?? doc.peppol_response
        };
        completed.set(id, {revision:++revision,changes});
        Object.assign(doc, changes);
        window.renderPeppol(doc, cell, actionCell, correction);
        document.querySelectorAll('#invoices_tbody [data-peppol-row="' + id + '"]').forEach(current => {
            if (current !== cell) window.renderPeppol(doc, current, current.nextElementSibling || current, correction);
        });
        if (!correction && Array.isArray(window._allInvoices)) {
            const cached = window._allInvoices.find(item => Number(item.id) === id);
            if (cached) {
                Object.assign(cached, changes);
                updateStats(window._allInvoices);
                renderTable(window._allInvoices);
            }
        }
        if (!confirmed && (details?.provider_code || details?.rule)) {
            const text = reference + ' — ' + window.peppolState(doc).help;
            if (window.Swal?.fire) window.Swal.fire({icon: 'warning', text});
            else window.alert(text);
        } else if (!confirmed) window.invoiceFailure(res,button,reference);
        else if (typeof showSnack === 'function') showSnack(true);
    };
    window.peppolLabel = doc => {
        const label = document.createElement('span');
        label.textContent = window.peppolState(doc).title;
        return label.innerHTML;
    };
    // DataTables serializes cells to markup, so use a delegated handler there.
    window.peppolTableCell = doc => {
        const cell = document.createElement('div');
        window.renderPeppol(doc,cell);
        const button = cell.querySelector('button');
        if (button) {
            button.dataset.peppolInvoice = String(Number(doc.id));
            button.dataset.peppolNumber = doc.invoice_number || '';
        }
        return cell.innerHTML;
    };
    // Delegation also covers DataTables cells recreated from serialized HTML.
    document.addEventListener?.('click', async event => {
        const button = event.target.closest?.('button[data-delivery-channel]');
        if (!button || button.disabled) return;
        const id = Number(button.dataset.deliveryChannel);
        if (!Number.isSafeInteger(id) || id < 1 || pending.has(id)) return;
        const result = button.nextElementSibling;
        result.textContent = dg.archiveLoading;
        button.disabled = true;
        let message = dg.channelReview;
        try {
            const response = await api('/ajax/invoices/' + id + '/delivery-channel');
            if (response?.success === true) {
                if (response.data?.channel === 'PEPPOL') message = dg.channelPeppol;
                if (response.data?.channel === 'PDF') message = dg.channelPdf;
            }
        } catch {
            // An unavailable directory never implies PDF delivery.
        } finally {
            result.textContent = pending.has(id) ? '' : message;
            button.disabled = false;
        }
    });
    document.addEventListener?.('click', event => {
        const button = event.target.closest?.('button[data-peppol-invoice]');
        if (button) window.submitPeppol({id:button.dataset.peppolInvoice,invoice_number:button.dataset.peppolNumber},button,button.parentNode,button.parentNode,false);
    });
    const reasons = [
        [/^INVOICE_ARCHIVE_INCOMPLETE$/, 'archiveIncomplete'],
        [/^INVOICE_CREDIT_DIRECTION_INVALID$/, 'increase'],
        [/^INVOICE_CORRECTION_STALE$/, 'stale'],
        [/^INVOICE_CORRECTION_INVALID$/, 'invalid'],
        [/^INVOICE_ISSUED_IMMUTABLE$/, 'frozen'],
        [/^(TRANSACTION_ALREADY_INVOICED|INVOICE_DUPLICATE_TRANSACTION)$/, 'duplicate'],
        [/^(INVOICE_(BUYER|DEFERRAL|PARTY|ORIGINAL_RECEIVER|ENDPOINT|INVALID_BELGIAN)|TRANSACTION_SHOP|.*HAS_NO_PEPPOL_ID)/, 'party'],
        [/^INVOICE_CORRECTION_NO_CHANGE$/, 'unchanged'],
        [/^INVOICE_(UBL|VAT|LINE|TRANSACTION_TOTAL|MONTHLY|CREDIT_DIRECTION)/, 'mismatch'],
        [/^PEPPOL_VALIDATION_REJECTED$/, 'invalidHelp'],
        [/^PEPPOL_VALIDATION_UNAVAILABLE$/, 'retryHelp'],
        [/^PEPPOL_DELIVERY_FAILED$/, 'failedHelp'],
        [/^PEPPOL_SENDING_ERROR$/, 'rejected'],
        [/^PEPPOL_(DELIVERY|ARCHIVE|CONNECTION)/, 'pending']
    ];
    // Do not display upstream response bodies, stack traces or XML to an operator.
    window.invoiceFailure = (response, sender = null, reference = '') => {
        const code = [response?.description, response?.message, response?.data?.description, response?.error]
            .find(value => typeof value === 'string' && /^[A-Z_]{4,80}$/.test(value));
        const key = reasons.find(([pattern]) => pattern.test(code))?.[1] || (sender ? 'pending' : 'unknown');
        if (sender) {
            sender.disabled = ['pending','failedHelp','archiveIncomplete'].includes(key);
            sender.textContent = sender.disabled ? labels.check : labels.send;
        }
        const text = (reference ? reference + ' — ' : '') + (labels[key] || dg[key]) + (code ? ' (' + code + ')' : '');
        if (window.Swal?.fire) window.Swal.fire({icon: 'warning', text});
        else window.alert(text);
    };
})();
