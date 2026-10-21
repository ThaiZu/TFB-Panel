(() => {
    'use strict';
    const node = document.getElementById('sp-workspace-bootstrap');
    if (!node) return;
    const seed = JSON.parse(node.textContent), t = seed.translations, states = [];
    function expandTrackingHours(view) {
        const tracking=view.tracking;
        if (!tracking?.hourly_format) return view;
        if (tracking.hourly_format!=='grid-v1' || !Array.isArray(tracking.hourly_grid)) throw new Error('invalid tracking hours');
        for (const line of tracking.lines) line.hourly=line.hourly.map(row=>{
            const [start_at,end_at,kind]=tracking.hourly_grid[row[0]];
            return {start_at,end_at,kind,stock_quantity:row[1],average_spontaneous_quantity:row[2],spontaneous_quantity:row[3],ordered_quantity:row[4],waste_quantity:row[5],received_quantity:row[6]};
        });
        delete tracking.hourly_grid;delete tracking.hourly_format;
        return view;
    }
    let data = expandTrackingHours(seed.workspace), recoveryBlocked=false, saleRetryCompleted=false;
    const copy = value => JSON.parse(JSON.stringify(value));
    const element = (tag, text) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; return n; };
    const label = key => t[key] || key;
    const value = v => v === null || v === undefined ? t.unknown_value : String(v);
    const notice = (text, error = false) => { const n = document.querySelector('[data-workspace-notice]'); n.textContent = text; n.classList.toggle('sp-error',error); };
    const stockLine = (view, id) => (view.tracking?.lines || view.closing?.lines || []).find(row => row.id_product === id);
    const plan = () => data.plans;
    const readOnly = (view = data) => view.readiness.state !== 'ACTIVE';
    const today = () => data.plans?.today || data.tracking?.today || data.closing?.today || data.forecast?.today;
    const dayStatus = () => data.plans?.day_status || data.tracking?.day_status || data.closing?.day_status;
    // The first plan is the MVP activation command: it atomically creates the opening
    // baseline and changes NEVER_ACTIVE to ACTIVE on the server.
    const canPlan = () => ['ACTIVE','NEVER_ACTIVE'].includes(data.readiness.state) && data.date >= today() && dayStatus() === 'open';
    const canExecute = () => !readOnly() && data.date === today() && dayStatus() === 'open';
    const path = suffix => `${seed.root}/production/${suffix}`;
    const draftPrefix = `shop-production:v2:${seed.draftScope}:${data.settings.shop_id}:${data.date}:`;
    const canonicalPage = page => ({suivi:'tracking',cloture:'closing',fours:'ovens'}[page] || page);
    const legacyPage = ({tracking:'suivi',closing:'cloture',ovens:'fours'}[seed.page] || null);
    const bigId = id => typeof id==='string' && /^[1-9][0-9]{0,19}$/.test(id) && (id.length<20 || id<='18446744073709551615');
    const decimal = v => {if (typeof v!=='string' || !/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/.test(v)) return null;const [whole,fraction='']=v.split('.');return whole+'.'+fraction.padEnd(4,'0');};
    const controlDecimal = value => typeof value==='string' && /^-?\d+\.\d+$/.test(value) ? value.replace(/(\.\d*?[1-9])0+$/,'$1').replace(/\.0+$/,'') : value;
    const displayQuantity = value => typeof value==='string' ? controlDecimal(value) : value;
    const operationResult = (result, operation) => JSON.stringify(result, operation==='recalculate' ? (_key, item) => controlDecimal(item) : null, 2);
    const visibleWarning = warning => !['FUTURE_STOCK_UNCONFIRMED','STOCK_UNINITIALIZED','RECOOK_UNKNOWN','J7_CLOSING_TIME_UNVERIFIED'].includes(warning?.code)
        && !(seed.page==='closing' && warning?.code==='TRACKING_PRODUCT_EXCLUDED')
        && !(seed.page==='tracking' && warning?.code==='UNRECEIVED_CYCLE');
    const dirty = () => recoveryBlocked || states.some(s => s.dirty || s.pending);
    const warning = w => {
        if (w.code==='PRODUCTION_SETTINGS_REQUIRED' && w.details?.missing?.includes('saved_settings')) return t.settings_not_saved;
        if (w.code==='HISTORY_DAY_UNKNOWN' && /^\d{4}-\d{2}-\d{2}$/.test(w.details?.date || '')) return t.history_day_unknown.replace('{date}',w.details.date);
        if (w.code==='PRODUCTION_UNITS_UNSUPPORTED') return t.weighted_products_excluded;
        if (w.code==='PRODUCTION_CHANNEL_CONTRACT_UNVERIFIED') return t.pos_integration_required;
        if (w.code==='SOURCE_COMPLETENESS_UNVERIFIED') return t.source_completeness_unverified;
        if (w.code==='LEGACY_WASTE_TIMESTAMP' && Number.isInteger(w.id_product) && /^\d{4}-\d{2}-\d{2}$/.test(w.details?.date || '')) return t.legacy_waste_timestamp.replace('{product}',productName(w.id_product)).replace('{date}',w.details.date);
        if (w.code==='TRACKING_PRODUCT_EXCLUDED' && Number.isInteger(w.id_product)) return t.tracking_product_excluded.replace('{product}',productName(w.id_product));
        if (w.code==='J7_CLOSING_TIME_UNVERIFIED' && Number.isInteger(w.id_product)) return t.j7_closing_time_unverified.replace('{product}',productName(w.id_product));
        return [w.code, w.id_product ? `#${w.id_product}` : '', w.details ? JSON.stringify(w.details) : ''].filter(Boolean).join(' — ');
    };
    function table(parent, headings, rows) {
        const wrap = element('div'); wrap.className = 'sp-table-scroll'; wrap.tabIndex = 0;
        const grid = element('table'), head = element('thead'), header = element('tr');
        headings.forEach(h => { const th=element('th',label(h)); th.scope='col'; header.append(th); }); head.append(header); grid.append(head);
        const body=element('tbody');
        rows.forEach(row => { const tr=element('tr'); row.forEach(cell => { const td=element('td'); cell instanceof Node ? td.append(cell) : td.textContent=value(cell); tr.append(td); }); body.append(tr); });
        if (!rows.length) { const tr=element('tr'), td=element('td',t.empty_day); td.colSpan=headings.length; tr.append(td); body.append(tr); }
        grid.append(body); wrap.append(grid); parent.append(wrap); return grid;
    }
    function textInput(parent, name, object, key, state, options = {}) {
        const wrap=element('label'), input=element(options.options ? 'select' : 'input'); wrap.append(element('span',label(name)));
        input.name=key; input.dataset.input=name;
        if (options.options) {
            input.append(new Option(t.choose,''));
            options.options.forEach(([id, title]) => input.append(new Option(title,String(id)))); input.value=object[key] ?? '';
        } else { input.type=options.type || 'text'; input.value=options.decimal ? controlDecimal(object[key] ?? '') : (object[key] ?? ''); if (options.decimal) input.inputMode='decimal'; }
        if (options.required !== false) input.required=true;
        input.addEventListener(options.options ? 'change' : 'input',() => {
            object[key]=options.integer && /^\d+$/.test(input.value) ? Number(input.value) : options.nullable && input.value === '' ? null : input.value;
            state.dirty=true; persist(state); state.message.textContent=t.unsaved;
        }); wrap.append(input); parent.append(wrap); return input;
    }
    function persist(state) {
        // A pending immutable request is also its draft. Avoid storing its large
        // body twice; old v2 body+pending records still restore below.
        try { sessionStorage.setItem(state.key,JSON.stringify({body:state.pending ? null : state.body,raw:state.pending ? {} : state.raw,pending:state.pending,dirty:state.dirty,conflict:state.conflict,completed:state.completed,endpoint:state.endpoint,operation:state.operation,uncertain:state.uncertain}));return true; }
        catch (_) { document.querySelector('[data-storage-warning]').hidden=false;return false; }
    }
    function storedBinding(page,key,old) {
        // Never follow an arbitrary stored URL. Reconstruct a same-origin suffix
        // from the authenticated scope, whitelisted operation and exact target.
        page=canonicalPage(page);
        let operation,endpoint;
        if (['tracking','closing'].includes(page) && key==='sale-retry') { operation='sale-retry';endpoint='sales/retry'; }
        else if (page==='plan' && key==='plan') { operation='plan';endpoint='plans?date='+encodeURIComponent(data.date); }
        else if (page==='plan' && ['recalculate','regenerate'].includes(key)) { operation=key;endpoint=new RegExp(`^plans\\/[1-9][0-9]{0,19}\\/${key}$`).test(old.endpoint || '') ? old.endpoint : null; }
        else if (page==='tracking' && /^receipt-[1-9][0-9]{0,19}$/.test(key)) { operation='receipt';endpoint='receipts'; }
        else if (page==='tracking' && /^cycle-receipt-[1-9][0-9]{0,19}$/.test(key)) { operation='cycle-receipt';endpoint='receipts/cycle'; }
        else if (page==='tracking' && /^(assignment|correction)-[1-9][0-9]{0,19}$/.test(key)) {
            const id=key.slice(key.indexOf('-')+1); if (!bigId(id)) return null;
            operation=key.startsWith('assignment-') ? 'assignment' : 'receipt-correction';endpoint=`receipts/${id}/${operation==='assignment' ? 'assignment' : 'corrections'}`;
        } else if (page==='tracking' && /^physical-return-[1-9][0-9]{0,19}$/.test(key)) { operation='physical-return';endpoint='physical-returns'; }
        else if (page==='tracking' && key==='waste') { operation='waste';endpoint='waste'; }
        else if (page==='closing' && key==='closing') { operation='closing';endpoint='closing'; }
        else if (page==='closing' && key==='closing-correction') { operation='closing-correction';endpoint=/^closing\/[1-9][0-9]{0,19}\/corrections$/.test(old.endpoint || '') ? old.endpoint : null; }
        else if (page==='ovens' && key==='schedule') { operation='schedule';endpoint='schedule?date='+encodeURIComponent(data.date); }
        else return null;
        if (!endpoint || (old.operation!==undefined && old.operation!==operation) || (old.endpoint!==undefined && old.endpoint!==endpoint)) return null;
        if (['recalculate','regenerate','closing-correction'].includes(operation) && !bigId(endpoint.split('/')[1])) return null;
        if (typeof old.pending!=='string' || new TextEncoder().encode(old.pending).length>(['closing','closing-correction'].includes(operation) ? 8388608 : 2097152)) return null;
        let sent;try {sent=JSON.parse(old.pending);}catch (_) {return null;}
        if (!sent || typeof sent!=='object' || Array.isArray(sent) || typeof sent.request_id!=='string' || !/^[A-Za-z0-9._:-]{1,80}$/.test(sent.request_id)
            || ('date' in sent && sent.date!==data.date) || ['shop_id','actor','id_device','id_employee','id_user'].some(field => field in sent)) return null;
        if (operation==='physical-return' && sent.sale_movement_id!==key.slice('physical-return-'.length)) return null;
        if (operation==='receipt' && sent.id_cycle_line!==key.slice('receipt-'.length)) return null;
        if (operation==='cycle-receipt' && sent.id_cycle!==key.slice('cycle-receipt-'.length)) return null;
        return {operation,endpoint};
    }
    function locks(state) {
        state.editor.disabled=state.busy || !!state.pending || state.completed || saleRetryCompleted || !state.allowed();
        state.save.disabled=state.editor.disabled || state.conflict;
        state.retry.hidden=!state.pending; state.retry.disabled=state.busy || state.blockedRecovery;
        state.review.hidden=!state.conflict || state.recovery; state.review.disabled=state.busy || !!state.pending;
        state.discard.disabled=state.busy || !!state.pending || state.completed;
    }
    const planMutation = state => ['plan','recalculate','regenerate'].includes(state.operation);
    const planMessage = (key,fallback) => typeof t[key]==='string' ? t[key] : fallback;
    function validationSummary(validation) {
        if (!validation || typeof validation!=='object' || Array.isArray(validation)) return '';
        const names={
            request_id:planMessage('validation_request_id','operation identifier'),
            expected_revision:planMessage('validation_expected_revision','saved plan version'),
            expected_settings_revision:planMessage('validation_expected_settings_revision','production settings version'),
            expected_resources_revision:planMessage('validation_expected_resources_revision','production resources version'),
        };
        const fields=[...new Set(Object.keys(validation).map(field=>names[field] || planMessage('validation_unknown_field','operation data')))];
        if (!fields.length) return '';
        return planMessage('validation_fields_prefix','Check: {fields}.').replace('{fields}',fields.join(', '));
    }
    function planMutationSpinner(state) {
        if (!planMutation(state) || !window.Swal) return;
        const recalculation=state.operation==='recalculate';
        const regeneration=state.operation==='regenerate';
        state.modalOpen=true;
        window.Swal.fire({title:recalculation ? planMessage('recalculate_loading','Recalculating production plan') : regeneration ? planMessage('regenerate_loading','Generating a new plan') : t.plan_save_loading,
            text:recalculation ? planMessage('recalculate_loading_help','The plan is being adjusted to the current cycles. Do not close this window.') : regeneration ? planMessage('regenerate_loading_help','A new proposal is being created from the forecast. Do not close this window.') : t.plan_save_loading_help,
            allowEscapeKey:false,allowOutsideClick:false,didOpen:()=>window.Swal.showLoading()});
    }
    async function planMutationResult(state, success) {
        if (!planMutation(state)) return false;
        const recalculation=state.operation==='recalculate';
        const regeneration=state.operation==='regenerate';
        const title=success ? (recalculation ? planMessage('recalculate_success','Plan recalculated') : regeneration ? planMessage('regenerate_success','New plan generated') : t.plan_save_success)
            : (recalculation ? planMessage('recalculate_error','The plan recalculation could not be confirmed') : regeneration ? planMessage('regenerate_error','The new plan generation could not be confirmed') : t.plan_save_error);
        const text=success ? (recalculation ? planMessage('recalculate_success_help','The page will refresh to show the current cycle allocation.') : regeneration ? planMessage('regenerate_success_help','The page will refresh to show the current plan.') : t.plan_save_success_help)
            : (state.message.textContent || title);
        if (window.Swal) {
            if (state.modalOpen) window.Swal.close();
            state.modalOpen=false;
            await window.Swal.fire({icon:success ? 'success' : 'error',title,text,confirmButtonText:t.plan_save_close});
            return true;
        }
        notice(`${title}. ${text}`,!success);
        return false;
    }
    function command(parent, key, title, endpoint, body, allowed, draw, operation, storageKey=null, recovery=false, afterSuccess=null, confirmBeforeSubmit=null) {
        const form=element('form'); form.dataset.command=key; form.method='post'; form.action=path(endpoint);
        if (recovery) form.dataset.recoveryCommand=key;
        form.append(element('h2',label(title)));
        const message=element('p'); message.setAttribute('role','status'); message.setAttribute('aria-live','polite'); form.append(message);
        const editor=element('fieldset'), legend=element('legend',label(title)); legend.className='visually-hidden'; editor.append(legend); form.append(editor);
        const actions=element('div'); actions.className='sp-actions';
        const save=element('button',label(title)); save.type='submit'; save.dataset.submit='';
        const retry=element('button',t.retry); retry.type='button'; retry.dataset.retry='';
        const review=element('button',t.review_conflict); review.type='button'; review.dataset.review='';
        const discard=element('button',t.discard_draft); discard.type='button'; discard.dataset.discard='';
        actions.append(save,retry,review,discard); form.append(actions); parent.append(form);
        const state={form,editor,message,save,retry,review,discard,draw,legend,body:copy(body),initialBody:copy(body),raw:{},pending:null,busy:false,dirty:false,conflict:false,completed:false,allowed,operation,endpoint,recovery,blockedRecovery:false,uncertain:false,
            key:storageKey || `${draftPrefix}${seed.page}:${key}`,afterSuccess,modalOpen:false,recoveryPresentation:false};
        try {
            const legacyKey=legacyPage ? state.key.replace(`${draftPrefix}${seed.page}:`,`${draftPrefix}${legacyPage}:`) : null;
            const storedKey=sessionStorage.getItem(state.key)!==null ? state.key : legacyKey;
            const old=JSON.parse(storedKey ? sessionStorage.getItem(storedKey) : null);
            // Recalculation has no editable fields. A non-pending draft can
            // only be an already rejected/stale command, so never let it keep
            // overriding this page's current revisions after a reload.
            if (old && operation==='recalculate' && typeof old.pending!=='string') {
                sessionStorage.removeItem(storedKey);
            } else if (old && (old.dirty || old.pending) && ((old.body && typeof old.body==='object') || typeof old.pending==='string')) {
            state.body=old.body && typeof old.body==='object' ? old.body : state.body; state.raw=old.raw && typeof old.raw==='object' ? old.raw : {}; state.pending=typeof old.pending==='string' ? old.pending : null; state.dirty=true; state.conflict=old.conflict===true;
            if (state.pending && !old.body) state.body=JSON.parse(state.pending);
            state.uncertain=!!state.pending;
            message.textContent=state.pending ? t.uncertain : t.restored;
            if (state.pending && operation!=='simulate') {
                const source=storedKey.slice(draftPrefix.length),index=source.indexOf(':'),binding=storedBinding(source.slice(0,index),source.slice(index+1),old);
                if (binding && binding.operation===operation) {state.endpoint=binding.endpoint;form.action=path(binding.endpoint);state.body=JSON.parse(state.pending);}
                else {state.blockedRecovery=true;message.textContent=t.recovery_unverified;}
            }
        } } catch (_) { document.querySelector('[data-storage-warning]').hidden=false; }
        states.push(state);
        if (state.blockedRecovery) {const proof=element('pre',state.pending);proof.className='sp-operation-result';editor.append(proof);}
        else draw(editor,state.body,state);
        locks(state);
        if (!allowed() && !state.pending) message.textContent=t.operational_locked;
        if (recovery) {save.hidden=true;discard.hidden=true;}
        form.addEventListener('submit',event => {
            event.preventDefault(); if (state.busy || state.pending || state.conflict || state.completed || !allowed() || !form.reportValidity()) return;
            if (confirmBeforeSubmit && !confirmBeforeSubmit()) return;
            if (!window.crypto?.randomUUID) { message.textContent=t.unavailable; return; }
            const payload=copy(state.body); if (operation !== 'simulate') payload.request_id=crypto.randomUUID();
            state.pending=JSON.stringify(payload); state.dirty=true; state.uncertain=false; transmit(state);
        });
        retry.addEventListener('click',() => transmit(state));
        review.addEventListener('click',() => reviewConflict(state));
        discard.addEventListener('click',() => {
            if (state.busy || state.pending || state.completed || !window.confirm(t.discard_confirm)) return;
            state.body=copy(body); state.raw={}; state.dirty=false; state.conflict=false;
            editor.replaceChildren(legend); draw(editor,state.body,state); state.message.textContent=''; persist(state); locks(state);
        });
        return state;
    }
    function validResult(result, state) {
        if (!result || typeof result!=='object' || Array.isArray(result)) return false;
        if (result.shop_id !== undefined && result.shop_id !== data.settings.shop_id) return false;
        if (result.date !== undefined && result.date!==data.date) return false;
        if (state.operation==='sale-retry') return typeof result.replayed==='boolean' && result.shop_id===data.settings.shop_id && result.date===data.date
            && ['applied','new_movements','shared_movements','excluded','remaining','day_revision'].every(key => Number.isInteger(result[key]) && result[key]>=0)
            && result.applied===result.new_movements+result.shared_movements+result.excluded
            && ['open','reconciliation_required'].includes(result.day_status) && Array.isArray(result.skipped)
            && result.skipped.every(event => bigId(event?.id_event) && Number.isInteger(event.id_product) && event.id_product>0 && /^[A-Z][A-Z0-9_]{0,95}$/.test(event.code));
        if (state.operation === 'simulate') return result.persisted === false && Array.isArray(result.tasks) && Array.isArray(result.loads) && typeof result.feasible==='boolean';
        if (typeof result.replayed!=='boolean') return false;
        if (['plan','recalculate','regenerate'].includes(state.operation)) return Array.isArray(result.cycles) && Number.isInteger(result.revision);
        if (['receipt','receipt-correction','assignment'].includes(state.operation)) {
            if (!bigId(result.id_receipt) || !bigId(result.id_plan) || !Number.isInteger(result.plan_revision) || !Number.isInteger(result.day_revision) || result.receipt?.id!==result.id_receipt || !Array.isArray(result.warnings)) return false;
            if (state.operation!=='receipt' && !state.form.action.includes('/receipts/'+result.id_receipt+'/')) return false;
            const sent=JSON.parse(state.pending);
            if (state.operation==='assignment' && result.receipt.id_cycle_line!==sent.id_cycle_line) return false;
            return state.operation==='assignment' ? result.inventory===null : typeof result.inventory==='object' && result.inventory!==null && typeof result.stock_after==='string';
        }
        if (state.operation==='cycle-receipt') {
            const sent=JSON.parse(state.pending);
            if (!bigId(result.id_plan) || !bigId(result.id_cycle) || result.id_cycle!==sent.id_cycle || !Number.isInteger(result.plan_revision)
                || !Number.isInteger(result.day_revision) || !Array.isArray(result.receipts) || !Array.isArray(result.warnings)) return false;
            const expected=[...sent.lines.map(line => line.id_cycle_line)].sort(), actual=[...result.receipts.map(receipt => receipt?.id_cycle_line)].sort();
            return expected.length>0 && expected.every((id,index) => id===actual[index]);
        }
        if (state.operation === 'schedule') return Array.isArray(result.tasks) && result.persisted === true;
        if (['closing','closing-correction'].includes(state.operation)) return bigId(result.id_closing) && Array.isArray(result.lines) && Number.isInteger(result.closing_revision) && result.closing_revision>0 && Number.isInteger(result.day_revision);
        if (state.operation==='waste') return typeof result.id_document==='string' && Number.isInteger(result.day_revision) && Array.isArray(result.lines);
        if (state.operation==='physical-return') {
            const sent=JSON.parse(state.pending);
            return result.date===data.date && result.sale_movement_id===sent.sale_movement_id && Number.isInteger(result.day_revision)
                && decimal(result.quantity)!==null && decimal(result.quantity)===decimal(sent.quantity) && result.disposition===sent.disposition && result.reason===sent.reason
                && typeof result.actor==='object' && result.actor!==null && typeof result.inventory==='object' && result.inventory!==null
                && Number.isInteger(result.inventory.id_product) && result.inventory.id_product>0 && bigId(result.inventory.id_product_movement)
                && bigId(result.inventory.last_movement_id) && decimal(result.inventory.stock_before)!==null && decimal(result.inventory.stock_after)!==null;
        }
        return false;
    }
    async function transmit(state) {
        if (state.busy || !state.pending || state.blockedRecovery) return;
        if (!persist(state)) {state.message.textContent=t.storage_unavailable;locks(state);return;}
        state.busy=true; locks(state); state.message.textContent=t.saving; planMutationSpinner(state);
        let planMutationSucceeded=false;
        // Recalculation re-reads the forecast basis. Allow it more time than a
        // short inventory mutation, while retaining an explicit finite bound.
        const timeout=['recalculate','sale-retry'].includes(state.operation) ? 90000 : 20000;
        const abort=new AbortController(), timer=setTimeout(() => abort.abort(),timeout);
        try {
            const response=await fetch(state.form.action,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':seed.csrf},body:state.pending,signal:abort.signal});
            const raw=await response.text(); let result=null;
            try { result=JSON.parse(raw); } catch (_) {
                state.uncertain=true;
                state.message.textContent=response.ok ? planMessage('operation_response_invalid','The server returned an invalid response. Retry the original request to check the outcome.') : planMessage('operation_server_unavailable','The server did not confirm the operation result. Retry the original request to check the outcome.');
            }
            if (response.ok && result?.success===true && validResult(result.data,state)) {
                state.pending=null; state.dirty=false; state.conflict=false; state.completed=state.operation!=='simulate';state.uncertain=false;
                planMutationSucceeded=planMutation(state);
                state.message.textContent=(result.data.replayed ? t.replayed : t.operation_saved)+' '+t.refresh_after_save;
                // A successful callback may redraw its form. Persist the cleared command
                // first so that the newly created form cannot restore an obsolete,
                // uncertain retry from session storage.
                persist(state);
                if (state.operation==='simulate') renderSchedule(result.data);
                // A saved plan is immediately represented by the editable table above.
                // Its raw API response is operational evidence, not user-facing content.
                else if (!['sale-retry','cycle-receipt','plan','recalculate','regenerate'].includes(state.operation)) { const proof=element('pre',operationResult(result.data,state.operation)); proof.className='sp-operation-result'; state.form.append(proof); }
                if (state.operation==='sale-retry') saleRetryResult(result.data,state);
                state.afterSuccess?.(result.data,state);
            } else if ([401,403].includes(response.status) && result?.success===false && state.uncertain) {
                // This rejected retry cannot prove whether an earlier request
                // committed. Keep its exact body/UUID until a semantic result.
                state.message.textContent=label(response.status===401 ? 'session' : 'access')+' '+t.uncertain;
            } else if ([401,403,404,409,413,422].includes(response.status) && result?.success===false) {
                const recoveredRecalculation=response.status===422 && state.operation==='recalculate' && state.recoveryPresentation;
                state.pending=null; state.conflict=response.status===409;
                state.uncertain=false;
                // A rejected recovery proves that the original command did not
                // commit. It may have been created by an old cached page and no
                // longer be syntactically valid. Restore this page's fresh basis
                // rather than leaving the operator trapped in that old request.
                if (recoveredRecalculation) {
                    state.body=copy(state.initialBody); state.raw={}; state.dirty=false; state.recoveryPresentation=false;
                    state.save.hidden=false; state.retry.hidden=true;
                    state.message.classList.remove('sp-plan-recalculate-pending');
                }
                const detail=response.status===422 ? validationSummary(result.validation) : '';
                state.message.textContent=label(response.status===401 ? 'session' : response.status===403 ? 'access' : response.status===409 ? 'operation_conflict' : 'invalid')+(detail ? ` ${detail}` : result.code ? ` (${result.code})` : '');
            } else if (response.ok && result?.success===true) {
                state.uncertain=true;
                state.message.textContent=planMessage('operation_response_invalid','The server returned an invalid response. Retry the original request to check the outcome.');
            } else if (result!==null) {state.uncertain=true;state.message.textContent=planMessage('operation_server_unavailable','The server did not confirm the operation result. Retry the original request to check the outcome.');}
        } catch (error) {
            state.uncertain=true;
            state.message.textContent=error?.name==='AbortError'
                ? planMessage('operation_timeout','The response timed out. The operation may still have been saved. Retry the original request to check the outcome.')
                : planMessage('operation_connection_error','The server could not be reached. The operation may still have been saved. Retry the original request to check the outcome.');
        }
        finally { clearTimeout(timer); state.busy=false; persist(state); locks(state); }
        if (planMutation(state)) {
            const displayedInModal=await planMutationResult(state,planMutationSucceeded);
            // The response proves the write, but the current page holds the old
            // revision and source snapshot. Reload instead of unlocking stale data.
            if (planMutationSucceeded && displayedInModal) window.location.reload();
        }
    }
    function recoverCommands() {
        const target=document.querySelector('[data-command-recovery]');
        if (!target) return;
        try {
            for (const key of Object.keys(sessionStorage)) {
                if (!key.startsWith(draftPrefix) || states.some(state => state.key===key)) continue;
                let old;try {old=JSON.parse(sessionStorage.getItem(key));}catch (_) {continue;}
                if (!old || typeof old.pending!=='string') continue;
                target.hidden=false;
                if (!target.children.length) {heading(target,'recovery_title');target.append(element('p',t.recovery_help));}
                const source=key.slice(draftPrefix.length),index=source.indexOf(':'),binding=storedBinding(source.slice(0,index),source.slice(index+1),old);
                if (!binding) {
                    // Preserve unverifiable legacy/tampered requests verbatim;
                    // never guess a changed closing target or permit a new write.
                    recoveryBlocked=true;
                    const box=element('div');box.dataset.recoveryBlocked='';box.append(element('p',t.recovery_unverified),element('p',source));target.append(box);continue;
                }
                const body=JSON.parse(old.pending);
                command(target,source.slice(index+1),'recovery_title',binding.endpoint,body,()=>false,
                    editor=>{const proof=element('pre',old.pending);proof.className='sp-operation-result';editor.append(proof);},binding.operation,key,true);
            }
        } catch (_) {document.querySelector('[data-storage-warning]').hidden=false;}
    }
    async function fresh() {
        const response=await fetch(`${seed.root}/production?page=${seed.page}&date=${encodeURIComponent(data.date)}&format=json`,{credentials:'same-origin',cache:'no-store'});
        const result=await response.json(); if (!response.ok || result.success!==true || result.data?.settings?.shop_id!==data.settings.shop_id || result.data.date!==data.date) throw new Error('unavailable'); return expandTrackingHours(result.data);
    }
    async function reviewConflict(state) {
        if (state.busy || state.pending) return; state.busy=true; locks(state);
        try {
            const current=await fresh(), p=current.plans, captured=!!p?.snapshot && p.cycles.length>0,
                day=['closing','closing-correction'].includes(state.operation) ? current.closing : current.tracking || current.closing || p;
            if (state.operation==='physical-return' && state.sourceCursor!==null) {
                const page=await returnSourcePage(state.sourceCursor);
                current.physical_return_sales.sales.push(...page.sales);
            }
            const summary=(day?.lines || []).map(row => ({id_product:row.id_product,current_stock:row.current_stock ?? null,last_movement_id:row.last_movement_id ?? row.expected_last_movement_id ?? null,later_count_boundary:row.later_count_boundary ?? null}));
            if (!window.confirm(t.review_confirm+'\n'+JSON.stringify(summary))) return;
            const b=state.body;
            if ('expected_revision' in b) b.expected_revision=state.operation==='schedule' ? current.schedule.revision : p.revision;
            if ('expected_day_revision' in b) b.expected_day_revision=day.day_revision;
            if ('expected_closing_revision' in b) b.expected_closing_revision=current.closing.closing_revision;
            if ('expected_plan_revision' in b) b.expected_plan_revision=p.revision;
            if ('expected_settings_revision' in b) b.expected_settings_revision=state.operation==='recalculate' || !captured ? current.settings.revision : p.settings_revision;
            if ('expected_resources_revision' in b) b.expected_resources_revision=state.operation==='plan' && captured ? p.resources_revision : current.resources.revision;
            if ('source_digest' in b) b.source_digest=captured ? p.snapshot.forecast.basis.source_digest : current.forecast.basis.source_digest;
            const refreshStock=row => { const live=stockLine(current,row.id_product); if (!live || live.initialized!==true || typeof live.current_stock!=='string') throw new Error('unknown'); row.expected_stock=live.current_stock; row.expected_last_movement_id=live.last_movement_id ?? live.expected_last_movement_id ?? null; };
            if ('expected_stock' in b) {
                const id=state.operation==='physical-return' ? current.physical_return_sales.sales.find(sale => sale.sale_movement_id===b.sale_movement_id)?.id_product
                    : b.id_product ?? p.receipts.find(r => state.form.action.includes('/receipts/'+r.id+'/'))?.id_product;
                const stock={id_product:id}; refreshStock(stock); b.expected_stock=stock.expected_stock; b.expected_last_movement_id=stock.expected_last_movement_id;
            }
            if (Array.isArray(b.lines)) b.lines.forEach(row => { if ('expected_stock' in row) refreshStock(row); });
            data=current;
            if (['closing','closing-correction'].includes(state.operation)) {
                if (Array.isArray(b.execution_exceptions)) b.execution_exceptions=b.execution_exceptions.filter(exception => (current.closing.execution_gaps || []).some(gap => gap.id_cycle_line===exception.id_cycle_line && gap.id_product===exception.id_product));
                b.event_resolutions=b.event_resolutions.filter(resolution => current.events.events.some(event => event.id===resolution.id_event && event.state==='RECONCILIATION_REQUIRED'));
                state.editor.replaceChildren(state.legend);state.draw(state.editor,b,state);
            }
            if (state.operation==='physical-return') { state.editor.replaceChildren(state.legend);state.draw(state.editor,b,state); }
            if (state.operation==='receipt-correction') { state.editor.replaceChildren(state.legend);state.draw(state.editor,b,state); }
            state.conflict=false; state.message.textContent=t.reviewed; persist(state);
        } catch (_) { state.message.textContent=t.unavailable; }
        finally { state.busy=false; locks(state); }
    }
    function heading(parent,key) { parent.append(element('h2',label(key))); }
    async function weeklyPlanPdf() {
        const button=document.querySelector('[data-weekly-plan-pdf]');if (!button) return;
        const date=document.querySelector('[data-date-form] input[name="date"]')?.value || '';
        if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) { notice(t.weekly_plan_error,true);return; }
        const swal=window.Swal;
        button.disabled=true;
        if (swal) swal.fire({title:t.weekly_plan_loading,text:t.weekly_plan_loading_help,allowEscapeKey:false,allowOutsideClick:false,didOpen:()=>swal.showLoading()});
        try {
            const response=await fetch(`${path('weekly-plan.pdf')}?date=${encodeURIComponent(date)}`,{credentials:'same-origin',headers:{Accept:'application/pdf'},cache:'no-store'});
            if (!response.ok || !(response.headers.get('Content-Type') || '').includes('application/pdf')) throw new Error(t.weekly_plan_error);
            const blob=await response.blob(),disposition=response.headers.get('Content-Disposition') || '';
            const match=/filename="?(.+?)"?(;|$)/.exec(disposition),url=URL.createObjectURL(blob),link=document.createElement('a');
            link.href=url;link.download=match ? match[1] : `weekly-production-plan-${date}.pdf`;document.body.append(link);link.click();link.remove();URL.revokeObjectURL(url);
        } catch (error) {
            if (swal) await swal.fire({icon:'error',title:t.weekly_plan_error,text:error.message || t.weekly_plan_error});
            else notice(t.weekly_plan_error,true);
        } finally { if (swal) swal.close();button.disabled=false; }
    }
    function warnings(parent, items) { const visible=(items || []).filter(visibleWarning); if (!visible.length) return; const ul=element('ul'); visible.forEach(w => ul.append(element('li',warning(w)))); parent.append(ul); }
    function planProducts() { return data.forecast?.plan_products || data.settings.catalog.products; }
    function planProduct(id) { return planProducts().find(row => row.id_product===id); }
    function productName(id) { return data.plans?.lines.find(row => row.id_product===id)?.name || planProduct(id)?.name || data.settings.catalog.products.find(row => row.id_product===id)?.name || '#'+id; }
    function forecastStatus(status) { return label('history_status_'+status); }
    function forecastStockBasis(kind) { return label('stock_basis_'+kind); }
    function forecastCompleteness(status) { return label('forecast_completeness_'+status); }
    function exclusionReason(reason) { return t['exclusion_reason_'+reason] || t.exclusion_reason_unknown; }
    // A saved plan must be explained by the immutable forecast that created it.
    // Before the first save, the current forecast is the proposal's source.
    function forecastForPlan() { return data.plans?.snapshot?.forecast || data.forecast; }
    function safetyPercentage() { return data.plans?.snapshot?.settings?.config?.rules?.safety_pct ?? data.settings.config.rules.safety_pct ?? '0.0000'; }
    function percent(value) { return `${controlDecimal(value)}%`; }
    function explanation(parent, title, text) {
        const item=element('div'); item.className='sp-plan-explanation-item';
        item.append(element('strong',title),element('span',text)); parent.append(item);
    }
    function planExplanationView() {
        const target=document.querySelector('[data-plan-explanation]'); if (!target) return;
        const f=forecastForPlan(), source=element('p');
        heading(target,'plan_calculation_title');
        source.className='sp-plan-source';
        source.textContent=`${t.stock_basis}: ${forecastStockBasis(f.opening_stock.kind)} · ${t.as_of}: ${f.as_of} · ${t.completeness}: ${forecastCompleteness(f.basis.completeness)}`;
        target.append(source);
        const items=element('div'); items.className='sp-plan-explanations';
        explanation(items,label('average_spontaneous_demand'),t.plan_spontaneous_explanation);
        explanation(items,label('ordered_quantity'),t.plan_ordered_explanation);
        const safetyPct=percent(safetyPercentage());
        explanation(items,`${label('safety_quantity')} (${safetyPct})`,t.plan_safety_explanation.replace('{pct}',safetyPct));
        target.append(element('p',t.plan_safety_source.replace('{pct}',safetyPct)));
        explanation(items,label('stock_credit'),t.plan_stock_credit_explanation);
        explanation(items,label('j7_adjustment'),t.plan_j7_explanation);
        explanation(items,label('planned_quantity'),t.plan_quantity_explanation);
        target.append(items);
    }
    function forecastView() {
        const target=document.querySelector('[data-forecast]'); if (!target) return;
        const f=data.forecast; planExplanationView();
        const excluded=element('details'); excluded.className='sp-plan-excluded-products';
        excluded.append(element('summary',label('excluded_products')));
        table(excluded,['name','quantity','reason'],f.excluded_products.map(l => [l.name,displayQuantity(l.quantity),exclusionReason(l.reason)]));
        target.append(excluded);
        const orders=document.querySelector('[data-orders]'); heading(orders,'orders');
        table(orders,['order_reference','pickup_at','status','order_products'],f.orders.map(o => [o.id_order,orderPickupAt(o.pickup_at),orderStatus(o.preparation_status),orderProducts(o.lines)]));
    }
    function orderPickupAt(pickupAt) {
        // The API has already interpreted client_order.pick_up_datetime as the
        // shop's wall time. Display those components directly: a browser in a
        // different timezone must not shift a customer-selected pickup slot.
        const match=/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::\d{2})?(?:Z|[+-]\d{2}:\d{2})?$/.exec(String(pickupAt ?? ''));
        return match ? `${match[3]}-${match[2]}-${match[1]} ${match[4]}:${match[5]}` : value(pickupAt);
    }
    function orderStatus(status) {
        const known=['new','completed','picked_up','unpicked','in_production'];
        return label('order_status_'+(known.includes(status) ? status : 'unknown'));
    }
    function orderProducts(lines) {
        const details=element('details'); details.className='sp-plan-order-products';
        details.append(element('summary',label('order_products')));
        table(details,['name','quantity'],(lines || []).map(line => [productName(line.id_product),displayQuantity(line.quantity)]));
        return details;
    }
    function planQuantityInput(line, cycleName, state, compact=false, changed=null) {
        const wrap=element('label'); wrap.className='sp-plan-quantity-input';
        const caption=element('span',cycleName); if (compact) caption.className='sp-visually-hidden'; wrap.append(caption);
        const input=element('input'); input.type='number'; input.min='0'; input.step='1'; input.inputMode='numeric';
        input.name='planned_quantity'; input.dataset.input='planned_quantity'; input.setAttribute('aria-label',cycleName); input.value=controlDecimal(line.planned_quantity ?? '0.0000');
        input.addEventListener('input',() => { line.planned_quantity=input.value; state.dirty=true; persist(state); state.message.textContent=t.unsaved; changed?.(); });
        wrap.append(input); return wrap;
    }
    function safetyCell(forecast, safetyPct) {
        const cell=element('div'); cell.className='sp-plan-safety';
        const amount=forecast?.safety_quantity ?? '0.0000', demand=forecast?.spontaneous_quantity ?? '0.0000';
        cell.append(element('strong',displayQuantity(amount)),element('small',t.plan_safety_formula.replace('{pct}',percent(safetyPct)).replace('{demand}',displayQuantity(demand))));
        return cell;
    }
    function categoryName(id) { return data.settings.catalog.categories.find(row => row.id_category===id)?.name || t.unknown_value; }
    function planDateTomorrow(date) { const next=new Date(date+'T12:00:00Z'); next.setUTCDate(next.getUTCDate()+1); return next.toISOString().slice(0,10); }
    function planPeriodContains(period,date) {
        if (period?.is_active!==true || !/^\d{4}-\d{2}-\d{2}$/.test(period.start_date || '') || !/^\d{4}-\d{2}-\d{2}$/.test(period.end_date || '')) return false;
        if (period.is_recurring) { const day=date.slice(5), start=period.start_date.slice(5), end=period.end_date.slice(5); return start<=end ? day>=start && day<=end : day>=start || day<=end; }
        return date>=period.start_date && date<=period.end_date;
    }
    function planAvailability(product) {
        const periods=product?.availability_periods || [];
        if (!periods.length) return [{periods:[],today:true}];
        const tomorrow=planDateTomorrow(data.date), groups=new Map();
        for (const period of periods) {
            const today=planPeriodContains(period,data.date), next=planPeriodContains(period,tomorrow);
            if (!today && !next) continue;
            // Multiple connections with the same complete date range are one sales
            // availability window. Keep all names, but never duplicate a product row.
            const key=[period.is_recurring ? 'recurring' : 'dated',period.start_date,period.end_date].join(':');
            if (!groups.has(key)) groups.set(key,{periods:[],today});
            const group=groups.get(key); group.periods.push(period); group.today=group.today || today;
        }
        return [...groups.values()].sort((left,right) => `${left.periods[0].start_date}\u0000${left.periods[0].end_date}`.localeCompare(`${right.periods[0].start_date}\u0000${right.periods[0].end_date}`));
    }
    function planProductAvailable(product) { return planAvailability(product).length>0; }
    function planPeriodDate(value,recurring) { return recurring ? value.slice(5).split('-').reverse().join('.') : value.split('-').reverse().join('.'); }
    function planAvailabilityBadge(group) {
        const badge=element('span'); badge.className='sp-plan-availability-badge'; badge.classList.toggle('is-tomorrow',!group.today);
        if (!group.periods.length) { badge.textContent=t.plan_availability_unrestricted; return badge; }
        const first=group.periods[0], names=[...new Set(group.periods.map(period => period.name || t.availability_period))];
        const range=`${planPeriodDate(first.start_date,first.is_recurring)} – ${planPeriodDate(first.end_date,first.is_recurring)}${first.is_recurring ? ' ↻' : ''}`;
        badge.textContent=`${names.join(' / ')} · ${range}${group.today ? '' : ` · ${t.plan_availability_tomorrow}`}`;
        badge.title=[...new Set(group.periods.map(period => period.description).filter(Boolean))].join(' · ');
        return badge;
    }
    function planProductLabel(id) {
        const wrap=element('div'); wrap.className='sp-plan-product-label'; wrap.append(element('strong',productName(id)));
        const product=planProduct(id);
        const badges=element('span'); badges.className='sp-plan-availability-badges'; planAvailability(product).forEach(group => badges.append(planAvailabilityBadge(group))); wrap.append(badges); return wrap;
    }
    function signedDecimal(quantity) {
        const negative=typeof quantity==='string' && quantity.startsWith('-'), normalized=decimal(negative ? quantity.slice(1) : quantity);
        return normalized===null ? null : (negative ? '-'+normalized : normalized);
    }
    function decimalUnits(quantity) { const normalized=signedDecimal(quantity); return normalized===null ? 0 : Number(normalized.replace('.','')); }
    function summedQuantity(rows, accessor) { return displayQuantity((rows.reduce((sum,row) => sum+decimalUnits(accessor(row)),0)/10000).toFixed(4)); }
    function quantityCell(quantity, className='') {
        const cell=element('span',quantity===null || quantity===undefined ? '—' : displayQuantity(quantity));
        if (quantity===null || quantity===undefined) cell.classList.add('sp-plan-muted');
        if (className) cell.classList.add(className);
        return cell;
    }
    function signedQuantityCell(quantity) {
        const normalized=signedDecimal(quantity);
        if (normalized===null) return quantityCell(null);
        const units=decimalUnits(normalized), text=displayQuantity(normalized);
        return quantityCell(units>0 ? '+'+text : text,units===0 ? 'sp-plan-muted' : (units>0 ? 'sp-plan-positive' : 'sp-plan-negative'));
    }
    function resolvedPlanCycles(cycles) {
        return cycles.map(cycle => {
            const configured=data.settings.config.cycles.find(row => row.key===cycle.key);
            return {key:cycle.key,name:cycle.name || configured?.name || cycle.key,start:(cycle.start_at || configured?.start || '').slice(0,5)};
        });
    }
    function appendPlanHeader(tableNode, cycles, title) {
        const head=element('thead'), top=element('tr'), bottom=element('tr');
        const header=(row,text,options={}) => { const th=element('th',text); th.scope=options.scope || 'col'; if (options.rowSpan) th.rowSpan=options.rowSpan; if (options.colSpan) th.colSpan=options.colSpan; if (options.className) th.className=options.className; row.append(th); return th; };
        header(top,t.plan_product_category,{rowSpan:2,className:'sp-plan-name-heading'});
        header(top,`${t.plan_j7_reference} · ${previousWeekDate(data.date)}`,{colSpan:6,className:'sp-plan-group-heading'});
        header(top,t.plan_today_forecast,{colSpan:4,className:'sp-plan-group-heading'});
        header(top,t.plan_produce_today,{colSpan:cycles.length,className:'sp-plan-group-heading'});
        header(top,t.plan_total,{rowSpan:2,className:'sp-plan-total-heading'});
        for (const key of ['plan_j7_counter_sales','plan_j7_webshop_orders','plan_j7_pos_orders','plan_j7_last_sale','plan_j7_waste','plan_j7_adjustment','average_spontaneous_demand','ordered_quantity','safety_quantity','stock_credit']) header(bottom,t[key] || label(key));
        cycles.forEach(cycle => {
            const th=header(bottom,cycle.name);
            if (cycle.start) th.append(element('small',cycle.start));
        });
        const titleRow=element('tr'); titleRow.className='sp-plan-date-row';
        const titleCell=element('th',title); titleCell.className='sp-plan-date-heading'; titleCell.colSpan=bottom.children.length; titleRow.append(titleCell);
        head.append(titleRow,top,bottom); tableNode.append(head);
    }
    function previousWeekDate(date) {
        const value=new Date(date+'T12:00:00Z'); value.setUTCDate(value.getUTCDate()-7); return value.toISOString().slice(0,10);
    }
    function planDateLabel(date) {
        const parts=date.split('-'); return parts.length===3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : date;
    }
    function planTable(parent, rows, cycles, state, safetyPct, title) {
        const wrap=element('div'); wrap.className='sp-table-scroll'; wrap.tabIndex=0;
        const grid=element('table'); grid.className='sp-plan-table sp-plan-reference-table'; appendPlanHeader(grid,cycles,title);
        const body=element('tbody'), forecastByProduct=new Map(forecastForPlan().lines.map(line => [line.id_product,line]));
        const byCategory=new Map();
        rows.forEach(row => { const category=row.categoryId ?? 0; if (!byCategory.has(category)) byCategory.set(category,[]); byCategory.get(category).push(row); });
        const totalCell=(tr, rowsForTotal, scope) => {
            const total=element('td',summedQuantity(rowsForTotal,row => sumPlanned(row)));
            total.className='sp-plan-number sp-plan-total'; total.dataset.planTotal=scope; tr.append(total); return total;
        };
        const sumPlanned=(row, key=null) => key===null
            ? summedQuantity(row.lines,entry => entry.line.planned_quantity)
            : summedQuantity(row.lines.filter(entry => entry.cycle.key===key),entry => entry.line.planned_quantity);
        const productRow=(row) => {
            const tr=element('tr'); tr.className='sp-plan-product-row';
            const name=element('td'); name.className='sp-plan-product-name'; name.append(planProductLabel(row.id)); tr.append(name);
            const forecast=forecastByProduct.get(row.id), j7=forecast?.j7;
            const j7Counter=j7?.available ? j7.counter_sold_quantity ?? j7.sold_quantity : null, j7Webshop=j7?.available ? j7.webshop_order_quantity ?? '0.0000' : null, j7Pos=j7?.available ? j7.pos_order_quantity ?? '0.0000' : null, j7Waste=j7?.available ? j7.waste_quantity : null;
            [quantityCell(j7Counter),quantityCell(j7Webshop),quantityCell(j7Pos),quantityCell(j7?.available ? (Number.isInteger(j7.last_sale_hour) ? String(j7.last_sale_hour).padStart(2,'0')+':00' : null) : null),quantityCell(j7Waste),signedQuantityCell(forecast?.j7_adjustment),quantityCell(forecast?.sales_avg_4_weeks ?? '0.0000'),quantityCell(forecast?.ordered_quantity ?? '0.0000'),safetyCell(forecast,safetyPct),quantityCell(forecast?.cycles?.[0]?.stock_credit ?? '0.0000')].forEach(content => { const cell=element('td'); cell.className='sp-plan-number'; cell.append(content); tr.append(cell); });
            cycles.forEach(cycle => {
                const cell=element('td'); cell.className='sp-plan-cycle-cell';
                const line=row.byCycle.get(cycle.key);
                if (line) cell.append(planQuantityInput(line,cycle.name,state,true,refresh)); else cell.append(quantityCell(null));
                tr.append(cell);
            });
            totalCell(tr,[row],'product-'+row.id); return tr;
        };
        const categoryTotal=(category, categoryRows) => {
            const tr=element('tr'); tr.className='sp-plan-category-total';
            const name=element('td',t.plan_category_total.replace('{category}',categoryName(category))); tr.append(name);
            const forecastValue=key => summedQuantity(categoryRows,row => forecastByProduct.get(row.id)?.[key] ?? '0.0000');
            const j7Value=key => summedQuantity(categoryRows,row => forecastByProduct.get(row.id)?.j7?.available ? forecastByProduct.get(row.id).j7[key] ?? '0.0000' : '0.0000');
            [j7Value('counter_sold_quantity'),j7Value('webshop_order_quantity'),j7Value('pos_order_quantity'),'—',j7Value('waste_quantity'),forecastValue('j7_adjustment'),forecastValue('sales_avg_4_weeks'),forecastValue('ordered_quantity'),forecastValue('safety_quantity'),summedQuantity(categoryRows,row => forecastByProduct.get(row.id)?.cycles?.[0]?.stock_credit ?? '0.0000')].forEach(value => { const cell=element('td',value); cell.className='sp-plan-number'; tr.append(cell); });
            cycles.forEach(cycle => { const cell=element('td',summedQuantity(categoryRows,row => sumPlanned(row,cycle.key))); cell.className='sp-plan-number'; cell.dataset.planCategoryTotal=String(category); cell.dataset.planCycle=cycle.key; tr.append(cell); });
            totalCell(tr,categoryRows,'category-'+category); return tr;
        };
        [...byCategory.entries()].sort((left,right) => categoryName(left[0]).localeCompare(categoryName(right[0]))).forEach(([category,categoryRows]) => {
            categoryRows.sort((left,right) => productName(left.id).localeCompare(productName(right.id)));
            const title=element('tr'); title.className='sp-plan-category-heading'; const cell=element('td',categoryName(category)); cell.colSpan=12+cycles.length; title.append(cell); body.append(title);
            categoryRows.forEach(row => body.append(productRow(row))); body.append(categoryTotal(category,categoryRows));
        });
        grid.append(body);
        const foot=element('tfoot'), grand=element('tr'); grand.className='sp-plan-grand-total'; grand.append(element('td',t.plan_day_total));
        const forecastValue=key => summedQuantity(rows,row => forecastByProduct.get(row.id)?.[key] ?? '0.0000');
        const j7Value=key => summedQuantity(rows,row => forecastByProduct.get(row.id)?.j7?.available ? forecastByProduct.get(row.id).j7[key] ?? '0.0000' : '0.0000');
        [j7Value('counter_sold_quantity'),j7Value('webshop_order_quantity'),j7Value('pos_order_quantity'),'—',j7Value('waste_quantity'),forecastValue('j7_adjustment'),forecastValue('sales_avg_4_weeks'),forecastValue('ordered_quantity'),forecastValue('safety_quantity'),summedQuantity(rows,row => forecastByProduct.get(row.id)?.cycles?.[0]?.stock_credit ?? '0.0000')].forEach(value => { const cell=element('td',value); cell.className='sp-plan-number'; grand.append(cell); });
        cycles.forEach(cycle => { const cell=element('td',summedQuantity(rows,row => sumPlanned(row,cycle.key))); cell.className='sp-plan-number'; cell.dataset.planGrandTotal=''; cell.dataset.planCycle=cycle.key; grand.append(cell); });
        totalCell(grand,rows,'grand'); foot.append(grand); grid.append(foot); wrap.append(grid); parent.append(wrap);
        function refresh() {
            rows.forEach(row => {
                const total=sumPlanned(row); grid.querySelectorAll(`[data-plan-total="product-${row.id}"]`).forEach(cell => {cell.textContent=total;});
            });
            [...byCategory.entries()].forEach(([category,categoryRows]) => {
                cycles.forEach(cycle => { const total=summedQuantity(categoryRows,row => sumPlanned(row,cycle.key)); grid.querySelectorAll(`[data-plan-category-total="${category}"][data-plan-cycle="${cycle.key}"]`).forEach(cell => {cell.textContent=total;}); });
                const total=summedQuantity(categoryRows,row => sumPlanned(row)); grid.querySelectorAll(`[data-plan-total="category-${category}"]`).forEach(cell => {cell.textContent=total;});
            });
            cycles.forEach(cycle => { const total=summedQuantity(rows,row => sumPlanned(row,cycle.key)); grid.querySelectorAll(`[data-plan-grand-total][data-plan-cycle="${cycle.key}"]`).forEach(cell => {cell.textContent=total;}); });
            const total=summedQuantity(rows,row => sumPlanned(row)); grid.querySelectorAll('[data-plan-total="grand"]').forEach(cell => {cell.textContent=total;});
        }
        return grid;
    }
    function planView() {
        const target=document.querySelector('[data-plan]'); if (!target) return;
        const p=plan(), captured=!!p.snapshot && p.cycles.length>0; target.append(element('p',`${t.revision}: ${p.revision} · ${t.day_revision}: ${p.day_revision} · ${t.status}: ${p.day_status}`));
        const weekday=new Date(data.date+'T12:00:00Z').getUTCDay() || 7;
        const configuredCount=data.settings.config.weekdays.find(day => day.weekday===weekday)?.cycle_count ?? 0;
        const configuredKeys=data.settings.config.cycles.slice(0,configuredCount).map(cycle => cycle.key);
        const savedKeys=p.cycles.map(cycle => cycle.key);
        const cycleTopologyChanged=captured && (configuredKeys.length!==savedKeys.length || configuredKeys.some((key,index) => key!==savedKeys[index]));
        if (cycleTopologyChanged) {
            const template=typeof t.plan_cycles_changed==='string' ? t.plan_cycles_changed : 'The number of production cycles has changed. Recalculate the plan to refresh its allocation.';
            const notice=element('p',template.replace('{saved}',String(savedKeys.length)).replace('{current}',String(configuredKeys.length)));
            notice.className='sp-plan-cycle-change-notice';
            target.append(notice);
        } else if (p.basis_changed) {
            target.append(element('p',t.basis_changed));
        }
        if (!captured) target.append(element('p',t.manual_zero_help));
        const proposal=new Map();
        if (!captured) {
            // Present configured day/canonical eligibility, not an invented demand
            // calculation. Missing forecast rows start at explicit manual zero.
            const configured=data.settings.config.cycles.slice(0,configuredCount);
            configured.forEach(c => proposal.set(c.key,{key:c.key,lines:[]}));
            for (const row of data.forecast.lines) for (const cycle of row.cycles) {
                const targetCycle=proposal.get(cycle.cycle_key);
                if (targetCycle) targetCycle.lines.push({id_product:row.id_product,planned_quantity:cycle.suggested_quantity});
            }
            const forecastProducts=new Set(data.forecast.lines.map(row => row.id_product));
            const excluded=new Set(data.forecast.excluded_products.map(row => row.id_product));
            for (const product of planProducts()) {
                if (forecastProducts.has(product.id_product) || excluded.has(product.id_product) || product.is_active!==true || product.supported!==true) continue;
                const category=data.settings.config.categories.find(row => row.id_category===product.id_category);
                if (!category) continue;
                let keys=configured.filter(c => category.cycle_keys.includes(c.key)).map(c => c.key);
                if (!keys.length && category.cycle_keys.length && configured.length) keys=[configured.at(-1).key];
                const sellUntil=data.settings.config.products.find(row => row.id_product===product.id_product)?.sell_until;
                for (const cycle of configured) if (keys.includes(cycle.key) && (!sellUntil || cycle.start<sellUntil)) {
                    proposal.get(cycle.key).lines.push({id_product:product.id_product,planned_quantity:'0.0000'});
                }
            }
        }
        // Only transpose API output. No allocation, stock arithmetic or tray rounding in the browser.
        const cycles=captured ? p.cycles.map(c => ({key:c.key,lines:c.lines.map(l => ({id_product:l.id_product,planned_quantity:l.planned_quantity}))})) : [...proposal.values()];
        const body={expected_revision:p.revision,expected_settings_revision:captured ? p.settings_revision : data.settings.revision,expected_resources_revision:captured ? p.resources_revision : data.resources.revision,
            source_digest:captured ? p.snapshot.forecast.basis.source_digest : data.forecast.basis.source_digest,cycles};
        let hideZeroPlanned=true;
        let productFilter='';
        const planCommand=command(target,'plan','save_plan','plans?date='+encodeURIComponent(data.date),body,canPlan,(editor,b,s) => {
            const redraw=(focusedInput=null) => {
                // The plan table is regenerated so category and day totals always
                // reflect the visible rows. Keep the search usable while doing so.
                const position={left:window.scrollX,top:window.scrollY}, start=focusedInput?.selectionStart, end=focusedInput?.selectionEnd;
                editor.replaceChildren(s.legend); s.draw(editor,s.body,s);
                const restored=focusedInput ? editor.querySelector('[data-plan-product-search]') : null;
                if (restored) {
                    restored.focus({preventScroll:true});
                    if (start!==null && end!==null) restored.setSelectionRange(start,end);
                }
                const restore=()=>window.scrollTo(position.left,position.top);
                restore(); requestAnimationFrame(restore);
            };
            // A service-worker-cached page can temporarily carry an older
            // translation bootstrap than this versioned script. Never let a
            // presentation-only label block the complete plan editor.
            const planDayTemplate=typeof t.plan_creating_for_day==='string' ? t.plan_creating_for_day : 'Plan for: {date}';
            const planDay=planDayTemplate.replace('{date}',planDateLabel(data.date));
            const controls=element('div'); controls.className='sp-plan-table-controls';
            const searchLabel=element('label'); searchLabel.className='sp-plan-product-search'; searchLabel.append(element('span',t.product_search));
            const search=element('input'); search.type='search'; search.autocomplete='off'; search.dataset.planProductSearch=''; search.value=productFilter;
            search.addEventListener('input',()=>{ productFilter=search.value; redraw(search); }); searchLabel.append(search); controls.append(searchLabel);
            const filter=element('label'); filter.className='sp-plan-filter';
            const checkbox=element('input'); checkbox.type='checkbox'; checkbox.checked=hideZeroPlanned; checkbox.dataset.planHideZero='';
            filter.append(checkbox,element('span',t.hide_zero_planned)); controls.append(filter); editor.append(controls);
            checkbox.addEventListener('change',() => { hideZeroPlanned=checkbox.checked; redraw(); });
            const safetyPct=safetyPercentage();
            const products=new Map();
            for (const cycle of b.cycles) for (const line of cycle.lines) {
                if (!products.has(line.id_product)) products.set(line.id_product,[]);
                products.get(line.id_product).push({cycle,line});
            }
            const normalizedFilter=productFilter.trim().toLocaleLowerCase();
            const productRows=[...products.entries()]
                .filter(([, lines]) => !hideZeroPlanned || lines.some(({line}) => decimal(line.planned_quantity)!=='0.0000'))
                .filter(([id]) => planProductAvailable(planProduct(id)))
                .map(([id, lines]) => {
                    const product=planProduct(id);
                    return {id,categoryId:product?.id_category ?? forecastForPlan().lines.find(row => row.id_product===id)?.id_category ?? null,lines,byCycle:new Map(lines.map(({cycle,line}) => [cycle.key,line]))};
                })
                .filter(row => !normalizedFilter || `${productName(row.id)} ${categoryName(row.categoryId)}`.toLocaleLowerCase().includes(normalizedFilter));
            if (!productRows.length) { editor.append(element('p',t.no_planned_products)); return; }
            planTable(editor,productRows,resolvedPlanCycles(b.cycles),s,safetyPct,planDay);
        },'plan');
        if (captured) {
            const recalculateCommand=command(target,'recalculate','recalculate',`plans/${p.id}/recalculate`,{expected_revision:p.revision,expected_settings_revision:data.settings.revision,expected_resources_revision:data.resources.revision},
                () => canPlan() && p.unallocated_receipts.length===0,(e) => e.append(element('p',p.unallocated_receipts.length ? t.unallocated_block : t.recalculate_help)),'recalculate');
            // Keep the independent request/retry state, but expose its action where
            // operators expect it: beside the main plan save action.
            recalculateCommand.form.id='sp-recalculate-plan-command';
            recalculateCommand.form.classList.add('sp-plan-recalculate-command');
            // It remains a submit control for its own form, but is not the main
            // plan's [data-submit] action after being moved beside that action.
            delete recalculateCommand.save.dataset.submit;
            recalculateCommand.save.dataset.recalculatePlanAction='';
            recalculateCommand.save.setAttribute('form',recalculateCommand.form.id);
            recalculateCommand.discard.remove();
            const actions=planCommand.form.querySelector('.sp-actions');
            actions.insertBefore(recalculateCommand.save,planCommand.retry);
            // A previous recalculation whose result was not confirmed must not
            // look like a permanently loading, unavailable action. Repeating
            // the exact stored request is safe: it retains the original ID.
            if (recalculateCommand.pending) {
                recalculateCommand.recoveryPresentation=true;
                recalculateCommand.save.hidden=true;
                recalculateCommand.retry.dataset.recalculateRecoveryAction='';
                recalculateCommand.retry.textContent=planMessage('recalculate_retry','Check recalculation result');
                actions.insertBefore(recalculateCommand.retry,planCommand.retry);
                const pending=element('p',planMessage('recalculate_pending','The result of the previous recalculation needs to be checked. Do not start a new recalculation; use the button below.'));
                pending.className='sp-plan-recalculate-pending'; pending.setAttribute('role','status'); pending.setAttribute('aria-live','polite');
                recalculateCommand.message.replaceWith(pending);
                recalculateCommand.message=pending;
            }
            const regenerateCommand=command(target,'regenerate','regenerate_plan',`plans/${p.id}/regenerate`,{expected_revision:p.revision,expected_settings_revision:data.settings.revision,expected_resources_revision:data.resources.revision,confirm_replace:true},
                () => canPlan() && p.unallocated_receipts.length===0,(e) => e.append(element('p',p.unallocated_receipts.length ? t.unallocated_block : (t.regenerate_help || 'Replace manual quantities with a fresh forecast proposal.'))),'regenerate',null,false,null,
                () => window.confirm(t.regenerate_confirm || 'Replace manually entered quantities with a fresh forecast proposal?'));
            regenerateCommand.form.id='sp-regenerate-plan-command';
            regenerateCommand.form.classList.add('sp-plan-regenerate-command');
            delete regenerateCommand.save.dataset.submit;
            regenerateCommand.save.dataset.regeneratePlanAction='';
            regenerateCommand.save.setAttribute('form',regenerateCommand.form.id);
            regenerateCommand.discard.remove();
            actions.insertBefore(regenerateCommand.save,planCommand.retry);
        }
    }
    function unallocated() {
        const target=document.querySelector('[data-unallocated]'); if (!target || !plan()) return;
        heading(target,'unallocated'); if (!plan().unallocated_receipts.length) { target.append(element('p',t.empty_day)); return; }
        target.append(element('p',t.unallocated_block));
        for (const r of plan().unallocated_receipts) {
            const choices=plan().cycles.flatMap(c => c.lines.filter(l => l.id_product===r.id_product).map(l => [l.id_cycle_line,`${c.name}: ${r.corrected_quantity}`]));
            command(target,'assignment-'+r.id,'assign_receipt',`receipts/${r.id}/assignment`,{expected_revision:plan().revision,expected_day_revision:plan().day_revision,id_cycle_line:null},canExecute,(e,b,s) => {
                e.append(element('p',`${productName(r.id_product)} · #${r.id} · ${r.corrected_quantity} · ${value(r.received_at)}`)); textInput(e,'cycle_key',b,'id_cycle_line',s,{options:choices});
            },'assignment');
        }
    }
    const trackingNumber = value => typeof value==='string' && decimal(value)!==null ? Number(value) : 0;
    const trackingTime = instant => {
        const date=new Date(instant); return Number.isNaN(date.getTime()) ? value(instant) : new Intl.DateTimeFormat(undefined,{hour:'2-digit',minute:'2-digit',hourCycle:'h23',timeZone:data.settings.timezone}).format(date);
    };
    function receiptLocalParts(instant) {
        const date=new Date(instant);
        if (Number.isNaN(date.getTime())) return {date:data.date,time:'00:00'};
        const parts=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23',timeZone:data.settings.timezone})
            .formatToParts(date).filter(part => part.type!=='literal').map(part => [part.type,part.value]));
        return {date:`${parts.year}-${parts.month}-${parts.day}`,time:`${parts.hour}:${parts.minute}`};
    }
    function receiptLocalTimeInputs(parent, body, state) {
        const defaults=receiptLocalParts(data.tracking.as_of);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(body.received_local_date || '')) body.received_local_date=defaults.date;
        if (!/^\d{2}:\d{2}$/.test(body.received_local_time || '')) body.received_local_time=defaults.time;
        const dateLabel=element('label'); dateLabel.append(element('span',label('receipt_date')));
        const date=element('input'); date.type='date'; date.required=true; date.dataset.input='received_local_date'; date.value=body.received_local_date; dateLabel.append(date); parent.append(dateLabel);
        const timeLabel=element('label'); timeLabel.append(element('span',label('receipt_time')));
        const controls=element('span'); controls.className='sp-receipt-time-control';
        const [initialHour,initialMinute]=body.received_local_time.split(':');
        const hour=element('select'); hour.required=true; hour.dataset.input='received_local_hour'; hour.setAttribute('aria-label',label('receipt_hour'));
        const minute=element('select'); minute.required=true; minute.dataset.input='received_local_minute'; minute.setAttribute('aria-label',label('receipt_minute'));
        for (let value=0;value<24;value++) { const text=String(value).padStart(2,'0'); hour.append(new Option(text,text)); }
        for (let value=0;value<60;value++) { const text=String(value).padStart(2,'0'); minute.append(new Option(text,text)); }
        hour.value=initialHour; minute.value=initialMinute;
        const update=() => { body.received_local_date=date.value; body.received_local_time=`${hour.value}:${minute.value}`; state.dirty=true; persist(state); state.message.textContent=t.unsaved; };
        date.addEventListener('input',update); hour.addEventListener('change',update); minute.addEventListener('change',update);
        controls.append(hour,element('span',':'),minute); timeLabel.append(controls); parent.append(timeLabel);
    }
    const trackingHour = instant => {
        const date=new Date(instant); if (Number.isNaN(date.getTime())) return null;
        const hour=new Intl.DateTimeFormat('en-GB',{hour:'2-digit',hourCycle:'h23',timeZone:data.settings.timezone}).format(date);
        return /^\d{2}$/.test(hour) ? Number(hour) : null;
    };
    function saleRetryResult(result,state) {
        const summary=t.sale_retry_result.replace('{applied}',result.applied).replace('{movements}',result.new_movements)
            .replace('{shared}',result.shared_movements).replace('{excluded}',result.excluded).replace('{remaining}',result.remaining);
        state.form.append(element('p',summary));
        if(result.skipped.length) {
            const list=element('ul');
            result.skipped.forEach(event => {
                const reason=event.code==='INSUFFICIENT_STOCK' ? t.sale_retry_insufficient
                    : event.code==='PRODUCTION_SALE_RETRY_LATER_MOVEMENTS' ? t.sale_retry_later : t.sale_retry_unverified;
                list.append(element('li',`#${event.id_event} · ${productName(event.id_product)} (#${event.id_product}): ${reason}`));
            });
            state.form.append(list);
        }
        saleRetryCompleted=true;states.forEach(locks);
        notice(t.sale_retry_refresh);
    }
    function saleRetryView() {
        const target=document.querySelector('[data-sale-retry]');if(!target)return;
        const day=data.tracking || data.closing;
        command(target,'sale-retry','sale_retry_title','sales/retry',{date:data.date,expected_day_revision:day.day_revision},
            ()=>!saleRetryCompleted && !readOnly() && data.date<=today() && !data.closing?.id_closing && ['open','reconciliation_required'].includes(dayStatus()),
            editor=>editor.append(element('p',t.sale_retry_help)),'sale-retry',null,false,null,()=>{
                if(states.some(state=>state.operation!=='sale-retry' && (state.dirty || state.pending))) {notice(t.sale_retry_dirty,true);return false;}
                return true;
            });
    }
    function trackingProduct(id) { return data.settings.catalog.products.find(product => product.id_product===id) || null; }
    function trackingStatus(line) {
        const status=line.recook?.status || 'unknown';
        return {status,label:label('tracking_status_'+status),attention:['recook','overproduction','too_late'].includes(status)};
    }
    function trackingShelf(product) {
        const key={SSL:'tracking_shelf_short',MSL:'tracking_shelf_medium',LSL:'tracking_shelf_long'}[product?.shelf_life_category] || 'tracking_shelf_unknown';
        return {key,label:label(key),code:product?.shelf_life_category || '?'};
    }
    function trackingSummaryText(tracking) {
        const total=field => tracking.lines.reduce((sum,line) => sum+trackingNumber(line[field]),0);
        return t.tracking_summary.replace('{received}',displayQuantity(total('received_quantity').toFixed(4))).replace('{sold}',displayQuantity((total('sold_quantity')+total('ordered_issued_quantity')).toFixed(4))).replace('{stock}',displayQuantity(total('current_stock').toFixed(4)));
    }
    function applyCycleReceipt(result) {
        if (!Array.isArray(result.receipts) || !plan()) return;
        data.plans.revision=result.plan_revision; data.plans.day_revision=result.day_revision;
        data.tracking.plan_revision=result.plan_revision; data.tracking.day_revision=result.day_revision;
        for (const receipt of result.receipts) {
            const quantity=trackingNumber(receipt.quantity), inventory=receipt.inventory;
            for (const cycle of data.plans.cycles || []) for (const line of cycle.lines || []) if (line.id_cycle_line===receipt.id_cycle_line) {
                line.produced_quantity=(trackingNumber(line.produced_quantity)+quantity).toFixed(4);
                line.remaining_quantity=Math.max(0,trackingNumber(line.remaining_quantity)-quantity).toFixed(4);
            }
            const tracked=(data.tracking.lines || []).find(line => line.id_product===receipt.id_product);
            if (tracked && inventory && typeof inventory.stock_after==='string') {
                tracked.current_stock=inventory.stock_after;
                tracked.received_quantity=(trackingNumber(tracked.received_quantity)+quantity).toFixed(4);
                tracked.last_movement_id=inventory.last_movement_id;
            }
        }
        trackingView();
        notice(t.operation_saved);
    }
    function trackingCycleCard(parent, cycle, tracking) {
        const card=element('article'); card.className='sp-tracking-cycle-card';card.dataset.trackingCycle=cycle.key;
        parent.append(card);
        const planned=cycle.lines.reduce((sum,line) => sum+trackingNumber(line.planned_quantity),0);
        const produced=cycle.lines.reduce((sum,line) => sum+trackingNumber(line.produced_quantity),0);
        const remaining=cycle.lines.reduce((sum,line) => sum+Math.max(0,trackingNumber(line.remaining_quantity)),0), complete=cycle.lines.every(line => trackingNumber(line.remaining_quantity)<=0);
        const top=element('div'); top.className='sp-tracking-cycle-heading';
        const title=element('strong',cycle.name); const window=element('small',`${trackingTime(cycle.start_at)}–${trackingTime(cycle.end_at)}`); top.append(title,window); card.append(top);
        const quantity=element('p'); quantity.className='sp-tracking-cycle-quantity'; quantity.append(element('strong',displayQuantity(remaining.toFixed(4))),element('span',complete ? t.cycle_confirmed : t.cycle_remaining)); card.append(quantity);
        const summary=element('p'); summary.className='sp-tracking-cycle-summary'; summary.textContent=`${t.cycle_planned}: ${displayQuantity(planned.toFixed(4))} · ${t.cycle_produced}: ${displayQuantity(produced.toFixed(4))}`; card.append(summary);
        const state=element('span',complete ? t.cycle_confirmed : t.cycle_pending); state.className=`sp-tracking-cycle-status ${complete ? 'is-confirmed' : 'is-pending'}`;card.append(state);
        // The batch receipt contract accepts only output still to be confirmed.
        // Already confirmed lines remain in the card totals but must never be resent.
        const liveLines=cycle.lines.filter(line => trackingNumber(line.remaining_quantity)>0).map(line => ({line,live:stockLine(data,line.id_product)}));
        if (!liveLines.length) return;
        const receiptAt=receiptLocalParts(tracking.as_of);
        const body={date:data.date,id_plan:plan().id,id_cycle:cycle.id_cycle,expected_revision:plan().revision,expected_day_revision:tracking.day_revision,received_local_date:receiptAt.date,received_local_time:receiptAt.time,
            lines:liveLines.map(({line,live}) => ({id_cycle_line:line.id_cycle_line,id_product:line.id_product,quantity:line.remaining_quantity,expected_stock:live?.current_stock ?? '',expected_last_movement_id:live?.last_movement_id ?? null}))};
        const receiptCommand=command(card,'cycle-receipt-'+cycle.id_cycle,'cycle_receipt','receipts/cycle',body,
            () => canExecute() && !complete && liveLines.every(({live}) => live?.initialized===true && typeof live.current_stock==='string'),(editor,commandBody,state) => {
                editor.append(element('p',t.cycle_receipt_help));
                for (const receiptLine of commandBody.lines) {
                    const source=cycle.lines.find(line => line.id_cycle_line===receiptLine.id_cycle_line), row=element('label'); row.className='sp-tracking-cycle-line';
                    row.append(element('span',`${productName(receiptLine.id_product)} · ${t.cycle_planned}: ${displayQuantity(source?.planned_quantity ?? '0.0000')}`));
                    const input=element('input'); input.type='number';input.min='0';input.step='1';input.inputMode='numeric';input.required=true;input.dataset.input='cycle_quantity';input.value=controlDecimal(receiptLine.quantity);
                    input.addEventListener('input',() => { receiptLine.quantity=input.value;state.dirty=true;persist(state);state.message.textContent=t.unsaved; });row.append(input);editor.append(row);
                }
                receiptLocalTimeInputs(editor,commandBody,state);
            },'cycle-receipt',null,false,result => { applyCycleReceipt(result); });
        receiptCommand.form.dataset.cycleReceipt='';
    }
    function trackingMonitoring(parent, tracking) {
        const card=element('section');card.className='sp-tracking-monitor'; parent.append(card);heading(card,'tracking_monitoring');
        const summary=element('p');summary.className='sp-tracking-monitor-summary';summary.textContent=trackingSummaryText(tracking);card.append(summary);
        const controls=element('div');controls.className='sp-tracking-controls';card.append(controls);
        const shelfSummary=element('div');shelfSummary.className='sp-tracking-shelf-summary';card.append(shelfSummary);
        let alertsOnly=false, showAverage=true, showSales=false;
        const redraw=() => { const old=card.querySelector('[data-tracking-table]');if(old) old.remove(); const oldLegend=card.querySelector('.sp-tracking-legend');if(oldLegend) oldLegend.remove(); renderTable(); };
        for (const [key,checked,change] of [['tracking_only_alerts',alertsOnly,value => {alertsOnly=value;}],['tracking_show_average',showAverage,value => {showAverage=value;}],['tracking_show_sales',showSales,value => {showSales=value;}]]) {
            const control=element('label');const input=element('input');input.type='checkbox';input.checked=checked;if(key==='tracking_only_alerts') input.dataset.trackingAlertsOnly='';if(key==='tracking_show_average') input.dataset.trackingHistoricalAverage='';if(key==='tracking_show_sales') input.dataset.trackingHourlySales='';input.addEventListener('change',() => {
                change(input.checked);
                // Showing supporting rows is a purely local presentation change.
                // Do not recreate a large table (and lose scroll/focus) for it.
                if (key==='tracking_show_average') card.classList.toggle('sp-tracking-monitor--show-average',showAverage);
                else if (key==='tracking_show_sales') card.classList.toggle('sp-tracking-monitor--show-sales',showSales);
                else redraw();
            });control.append(input,element('span',label(key)));controls.append(control);
        }
        card.classList.toggle('sp-tracking-monitor--show-average',showAverage);
        card.classList.toggle('sp-tracking-monitor--show-sales',showSales);
        // The source can contain the same local hour with different UTC offsets
        // (for example an actual bucket and a projected bucket). The table is a
        // shop-floor view, therefore it has exactly one column per local hour.
        const currentHour=hour => trackingHour(hour?.start_at)===trackingHour(tracking.as_of);
        const hourlyByLocalHour=hourly => {
            const result=new Map();
            for (const hour of hourly || []) {
                const localHour=trackingHour(hour?.start_at);
                if (localHour===null || localHour<5 || localHour>20) continue;
                const previous=result.get(localHour);
                // A measured value is more useful than a projection in the same
                // local-hour column. Keep the first value for ties.
                if (!previous || (previous.kind!=='actual' && hour.kind==='actual')) result.set(localHour,hour);
            }
            return result;
        };
        const shelfCode=line => trackingProduct(line.id_product)?.shelf_life_category || 'unknown';
        const renderShelfSummary=lines => {
            shelfSummary.replaceChildren();
            for (const code of ['SSL','MSL','LSL','unknown']) {
                const members=lines.filter(line => shelfCode(line)===code); if (!members.length) continue;
                const shelf=trackingShelf(trackingProduct(members[0].id_product));
                const item=element('div');item.className='sp-tracking-shelf-card';item.dataset.trackingShelfSummary=code;
                const badge=element('span',shelf.code);badge.className=`sp-tracking-life-badge is-${code.toLowerCase()}`;
                const title=element('strong',shelf.label),note=element('small',`${members.length} · ${t.tracking_products_count}`);
                const sold=members.reduce((total,line) => total+trackingNumber(line.sold_quantity)+trackingNumber(line.ordered_issued_quantity),0);
                const amount=element('b',displayQuantity(sold.toFixed(4)));amount.className='sp-tracking-shelf-total';
                const caption=element('small',t.sold_quantity);item.append(badge,title,amount,caption,note);shelfSummary.append(item);
            }
        };
        const renderTable=() => {
            const lines=tracking.lines.filter(line => !alertsOnly || trackingStatus(line).attention);
            const hours=[...new Set(lines.flatMap(line => [...hourlyByLocalHour(line.hourly).keys()]))].sort((left,right)=>left-right);
            const byCategory=new Map();
            for (const line of lines) {
                const category=trackingProduct(line.id_product)?.id_category ?? 0;
                if (!byCategory.has(category)) byCategory.set(category,[]);
                byCategory.get(category).push(line);
            }
            for (const categoryLines of byCategory.values()) categoryLines.sort((left,right) => left.name.localeCompare(right.name));
            const orderedCategories=[...byCategory.entries()].sort((left,right) => categoryName(left[0]).localeCompare(categoryName(right[0])));
            renderShelfSummary(lines);
            const wrap=element('div');wrap.className='sp-table-scroll sp-tracking-table-scroll';wrap.tabIndex=0;wrap.dataset.trackingTable='';
            const grid=element('table');grid.className='sp-tracking-table';grid.dataset.trackingHourly='';const head=element('thead');const row=element('tr');
            for (const key of ['tracking_product','tracking_carryover','received_quantity','sold_quantity','current_stock']) { const cell=element('th',label(key));cell.scope='col';row.append(cell); }
            for (const hour of hours) { const cell=element('th',`${hour} h`);cell.scope='col';cell.title=`${String(hour).padStart(2,'0')}:00–${String(hour+1).padStart(2,'0')}:00`;cell.className=`sp-tracking-hour-heading${hour===trackingHour(tracking.as_of) ? ' is-current' : ''}`;row.append(cell); }
            for (const key of ['status','tracking_advice']) { const cell=element('th',label(key));cell.scope='col';row.append(cell); }head.append(row);grid.append(head);const body=element('tbody');
            const productRow=(line) => {
                const status=trackingStatus(line), product=trackingProduct(line.id_product), shelf=trackingShelf(product), productCell=element('td');productCell.className='sp-tracking-product';
                const productName=element('strong',line.name),badge=element('span',shelf.code);badge.className=`sp-tracking-life-badge is-${shelfCode(line).toLowerCase()}`;badge.title=shelf.label;productCell.append(productName,badge);
                const productRow=element('tr');productRow.className=`sp-tracking-product-row is-${status.status}`;productRow.dataset.trackingShelfLife=shelfCode(line);productRow.append(productCell);
                for (const field of ['opening_quantity','received_quantity','sold_quantity','current_stock']) { const cell=element('td',displayQuantity(line[field]));cell.className='sp-tracking-amount';productRow.append(cell); }
                const byHour=hourlyByLocalHour(line.hourly);
                for (const hourKey of hours) { const hour=byHour.get(hourKey), cell=element('td',hour ? displayQuantity(hour.stock_quantity) : '—');cell.className=`sp-tracking-hour ${hour?.kind==='actual' ? 'is-actual' : 'is-projected'}${trackingNumber(hour?.stock_quantity)<0 ? ' is-negative' : ''}${currentHour(hour) ? ' is-current' : ''}`;if(hour) cell.title=hour.kind==='actual' ? t.tracking_actual : t.tracking_projected;productRow.append(cell); }
                const verdict=element('td',status.label);verdict.className=`sp-tracking-verdict is-${status.status}`;productRow.append(verdict);
                const advice=element('td');advice.className='sp-tracking-advice';if(line.recook?.suggested_quantity!==null && trackingNumber(line.recook.suggested_quantity)>0) advice.textContent=`${t.recook}: ${displayQuantity(line.recook.suggested_quantity)}`;productRow.append(advice);body.append(productRow);
                const rows=[productRow];
                const historicalAverage=value => { const amount=decimal(value);return amount===null ? '—' : Number(amount).toFixed(1); };
                const hasHistoricalAverage=[...byHour.values()].some(hour => decimal(hour.average_spontaneous_quantity) !== null);
                if (hasHistoricalAverage) { const averageRow=element('tr');averageRow.className='sp-tracking-average-row';const caption=element('td',t.tracking_historical_average);caption.className='sp-tracking-sub-label';const total=[...byHour.values()].reduce((sum,hour) => sum+trackingNumber(hour.average_spontaneous_quantity),0);const totalCell=element('td',historicalAverage(total));totalCell.className='sp-tracking-sub-total';averageRow.append(caption,element('td'),element('td'),totalCell,element('td'));for (const hourKey of hours) { const hour=byHour.get(hourKey),cell=element('td',historicalAverage(hour?.average_spontaneous_quantity));cell.className='sp-tracking-hour';averageRow.append(cell); }averageRow.append(element('td'),element('td'));rows.push(averageRow); }
                const salesRow=element('tr');salesRow.className='sp-tracking-sales-row';const caption=element('td',t.tracking_sales_hourly);caption.className='sp-tracking-sub-label';const total=[...byHour.values()].reduce((sum,hour) => sum+trackingNumber(hour.spontaneous_quantity)+trackingNumber(hour.ordered_quantity),0);const totalCell=element('td',displayQuantity(total.toFixed(4)));totalCell.className='sp-tracking-sub-total';salesRow.append(caption,element('td'),element('td'),totalCell,element('td'));for (const hourKey of hours) { const hour=byHour.get(hourKey), amount=trackingNumber(hour?.spontaneous_quantity)+trackingNumber(hour?.ordered_quantity),cell=element('td',hour ? displayQuantity(amount.toFixed(4)) : '—');cell.className='sp-tracking-hour';salesRow.append(cell); }salesRow.append(element('td'),element('td'));rows.push(salesRow);
                return rows;
            };
            for (const [category,categoryLines] of orderedCategories) {
                const categoryRow=element('tr');categoryRow.className='sp-tracking-category-row';const categoryCell=element('td',categoryName(category));categoryCell.colSpan=7+hours.length;categoryRow.append(categoryCell);body.append(categoryRow);
                for (const line of categoryLines) body.append(...productRow(line));
            }
            if (!lines.length) {const empty=element('tr'),cell=element('td',t.empty_day);cell.colSpan=7+hours.length;empty.append(cell);body.append(empty);}
            grid.append(body);wrap.append(grid);card.append(wrap);
            const legend=element('div');legend.className='sp-tracking-legend';legend.append(element('span',t.tracking_actual),element('span',t.tracking_projected),element('span',t.tracking_status_too_late),element('span',t.tracking_status_recook),element('span',t.tracking_status_overproduction));card.append(legend);
        };
        renderTable();
    }
    function trackingView() {
        const target=document.querySelector('[data-tracking]'); if (!target) return;
        const tracking=data.tracking;target.replaceChildren();
        const primaryActions=element('div');primaryActions.className='sp-primary-actions sp-tracking-actionbar';target.append(primaryActions);
        warnings(target,tracking.alerts);
        const eligible=tracking.lines.filter(line => line.initialized===true);
        const wasteDialog=element('dialog'); wasteDialog.className='sp-waste-modal'; wasteDialog.dataset.wasteModal='';
        const wasteState=command(wasteDialog,'waste','record_waste','waste',{date:data.date,expected_day_revision:tracking.day_revision,comment:null,lines:[]},canExecute,(e,b,s) => {
            const existing=b.lines.length===1 ? b.lines[0] : null;
            const picker=element('label'); picker.append(element('span',t.waste_product));
            const select=element('select'); select.required=true; select.dataset.wasteProduct=''; select.append(new Option(t.choose,''));
            eligible.forEach(product => select.append(new Option(`${product.name} · ${t.current_stock}: ${displayQuantity(product.current_stock)}`,String(product.id_product))));
            select.value=existing ? String(existing.id_product) : ''; picker.append(select); e.append(picker);
            select.addEventListener('change',() => {
                const product=eligible.find(line => line.id_product===Number(select.value));
                b.lines=product ? [{id_product:product.id_product,quantity:'',reason:'damage',expected_stock:product.current_stock,expected_last_movement_id:product.last_movement_id}] : [];
                s.dirty=true; persist(s); e.replaceChildren(s.legend); s.draw(e,b,s);
            });
            if (!existing) return;
            const product=eligible.find(line => line.id_product===existing.id_product);
            if (!product) { b.lines=[]; e.replaceChildren(s.legend); s.draw(e,b,s); return; }
            e.append(element('p',`${t.current_stock}: ${displayQuantity(product.current_stock)}`));
            textInput(e,'quantity',existing,'quantity',s,{decimal:true});
            const reason=textInput(e,'reason',existing,'reason',s,{options:reasons()});
            const comment=textInput(e,'comment',b,'comment',s,{nullable:true,required:false});
            const commentRequired=() => { comment.required=existing.reason==='other_waste'; };
            commentRequired(); reason.addEventListener('change',commentRequired);
        },'waste',null,false,() => { if (wasteDialog.open) wasteDialog.close(); window.setTimeout(() => window.location.reload(),0); });
        const cancel=element('button',t.close); cancel.type='button'; cancel.dataset.wasteModalClose=''; cancel.addEventListener('click',() => { if (!wasteState.busy && !wasteState.pending) wasteDialog.close(); });
        wasteState.form.querySelector('.sp-actions').prepend(cancel);
        wasteDialog.addEventListener('cancel',event => { if (wasteState.busy || wasteState.pending) event.preventDefault(); });
        const openWaste=element('button',t.record_waste); openWaste.type='button'; openWaste.className='sp-primary-action'; openWaste.dataset.openWasteModal=''; openWaste.disabled=!canExecute() || eligible.length===0;
        openWaste.addEventListener('click',() => { if (wasteDialog.open || openWaste.disabled) return; wasteDialog.showModal(); wasteDialog.querySelector('[data-waste-product]').focus(); });
        primaryActions.append(openWaste); target.append(wasteDialog);
        const cycles=element('section');cycles.className='sp-tracking-cycles';heading(cycles,'tracking_cycles');cycles.append(element('p',t.tracking_cycle_help));const cards=element('div');cards.className='sp-tracking-cycle-grid';cycles.append(cards);target.append(cycles);
        for (const cycle of plan()?.cycles || []) trackingCycleCard(cards,cycle,tracking);
        trackingMonitoring(target,tracking);
        const receipts=document.querySelector('[data-receipts]');receipts.replaceChildren();const receiptDetails=element('details');receiptDetails.className='sp-tracking-receipt-corrections';receiptDetails.append(element('summary',t.receipts));receipts.append(receiptDetails);
        for (const r of plan().receipts) {
            const live=stockLine(data,r.id_product); if (!live) continue;
            command(receiptDetails,'correction-'+r.id,'correct_receipt',`receipts/${r.id}/corrections`,{reason:'',expected_revision:plan().revision,expected_day_revision:tracking.day_revision,expected_stock:live.current_stock,expected_last_movement_id:live.last_movement_id,corrected_quantity:r.corrected_quantity,later_count_resolution:null},
                () => canExecute() && live.initialized===true,(e,b,s) => {const current=data.plans.receipts.find(row=>row.id===r.id)||r;e.append(element('p',`${productName(r.id_product)} · #${r.id} · ${t.received_at}: ${value(current.received_at)} · ${t.original_quantity}: ${current.quantity}`));textInput(e,'corrected_quantity',b,'corrected_quantity',s,{decimal:true});textInput(e,'reason',b,'reason',s);laterCountInputs(e,b,current.later_count_boundary??null,s);},'receipt-correction');
        }
    }
    const reasons = () => ['expiration','damage','quality','tasting','other_waste'].map(k => [k,label(k)]);
    async function returnSourcePage(cursor) {
        const response=await fetch(path('physical-returns/sales?date='+encodeURIComponent(data.date)+'&cursor='+encodeURIComponent(cursor)),{credentials:'same-origin',cache:'no-store'});
        const body=await response.json(),page=body.data;
        if (!response.ok || body.success!==true || page?.shop_id!==data.settings.shop_id || page.date!==data.date
            || !Array.isArray(page.sales) || page.sales.length>100 || !(page.next_cursor===null || typeof page.next_cursor==='string')) throw new Error('unavailable');
        return page;
    }
    function physicalReturnsView() {
        const target=document.querySelector('[data-physical-returns]');if (!target) return;
        heading(target,'physical_returns');target.append(element('p',t.physical_return_help));
        const source=data.physical_return_sales,known=new Set();let cursor=source.next_cursor;
        const append=(sales,pageCursor) => {
            for (const sale of sales) {
                if (known.has(sale.sale_movement_id)) continue;known.add(sale.sale_movement_id);
                const live=stockLine(data,sale.id_product);if (!live) continue;
                const state=command(target,'physical-return-'+sale.sale_movement_id,'confirm_physical_return','physical-returns',
                    {date:data.date,expected_day_revision:data.tracking.day_revision,sale_movement_id:sale.sale_movement_id,quantity:'',disposition:null,reason:'',expected_stock:live.current_stock,expected_last_movement_id:live.last_movement_id},
                    () => canExecute() && stockLine(data,sale.id_product)?.initialized===true,(editor,body,state) => {
                        const current=data.physical_return_sales.sales.find(row => row.sale_movement_id===body.sale_movement_id) || sale;
                        editor.append(element('p',`${productName(current.id_product)} · ${t.sale_movement}: #${current.sale_movement_id} · ${current.occurred_at}`));
                        table(editor,['issued_quantity','returned_quantity','remaining_return_quantity'],[[current.issued_quantity,current.returned_quantity,current.remaining_quantity]]);
                        textInput(editor,'quantity',body,'quantity',state,{decimal:true});
                        textInput(editor,'disposition',body,'disposition',state,{options:[['resalable',t.resalable],['discarded',t.discarded]]});
                        textInput(editor,'reason',body,'reason',state);
                    },'physical-return');
                state.sourceCursor=pageCursor;
            }
        };
        append(source.sales,null);
        if (!source.sales.length) target.append(element('p',t.no_returnable_sales));
        const more=element('button',t.more_events);more.type='button';more.hidden=cursor===null;target.append(more);
        more.addEventListener('click',async()=>{
            if (more.disabled || cursor===null) return;more.disabled=true;
            try { const pageCursor=cursor,page=await returnSourcePage(cursor);data.physical_return_sales.sales.push(...page.sales);append(page.sales,pageCursor);cursor=page.next_cursor;more.hidden=cursor===null; }
            catch (_) { notice(t.unavailable,true); }finally { more.disabled=false; }
        });
    }
    const closingKeys = closed => closed ? {count:'corrected_counted_quantity',keep:'corrected_keep_quantity',waste:'corrected_new_waste_quantity',reason:'waste_reason'} : {count:'counted_quantity',keep:'keep_quantity',waste:'new_waste_quantity',reason:'reason'};
    const closingNumber = value => { const normalized=decimal(String(value ?? '')); return normalized===null ? 0 : Number(normalized); };
    // Keep the command's exact fixed-scale decimal strings. Only the input
    // control trims display zeroes; the API/audit payload remains canonical.
    const closingQuantity = value => closingNumber(value).toFixed(4);
    const closingDisplay = value => displayQuantity(closingQuantity(value));
    const closingTime = (value, zone) => {
        if (!value) return '—';
        const instant=new Date(value); if (!Number.isFinite(instant.getTime())) return value;
        return new Intl.DateTimeFormat(undefined,{timeZone:zone,hour:'2-digit',minute:'2-digit'}).format(instant);
    };
    function closingInfo(id) { return data.closing.lines.find(line => line.id_product===id) || null; }
    function closingNormalize(row, info, closed) {
        const keys=closingKeys(closed), stock=info?.calculated_remaining ?? info?.current_stock ?? '0.0000';
        if (decimal(String(row[keys.count] ?? ''))===null) row[keys.count]=stock;
        if (decimal(String(row[keys.keep] ?? ''))===null) row[keys.keep]=info?.allow_carryover ? row[keys.count] : '0.0000';
        if (decimal(String(row[keys.waste] ?? ''))===null) row[keys.waste]=info?.allow_carryover ? '0.0000' : row[keys.count];
        closingBalance(row,info,closed,'proposal');
    }
    function closingBalance(row, info, closed, changed) {
        const keys=closingKeys(closed), count=Math.max(0,closingNumber(row[keys.count]));
        let keep=Math.max(0,closingNumber(row[keys.keep])), waste=Math.max(0,closingNumber(row[keys.waste]));
        // Counting the display normally means that all counted items are kept.
        // Waste is an explicit operator decision in its own column, never an
        // implicit by-product of correcting the count.
        if (changed==='count') { if (!info?.allow_carryover) { keep=0; waste=count; } else { keep=count; waste=0; } }
        if (changed==='keep') { keep=info?.allow_carryover ? Math.min(keep,count) : 0; waste=count-keep; }
        if (changed==='waste') { waste=Math.min(waste,count); keep=info?.allow_carryover ? count-waste : 0; }
        if (changed==='proposal') { if (!info?.allow_carryover) { keep=0; waste=count; } else if (Math.abs(keep+waste-count)>0.00005) { keep=count; waste=0; } }
        row[keys.count]=closingQuantity(count);row[keys.keep]=closingQuantity(keep);row[keys.waste]=closingQuantity(waste);
    }
    function closingStats(body, closed) {
        const keys=closingKeys(closed), result={stock:0,shortages:0,lost:0,keep:0,waste:0,products:0};
        for (const row of body.lines) { const info=closingInfo(row.id_product); if (!info) continue;
            result.products++;result.stock+=closingNumber(row[keys.count]);result.keep+=closingNumber(row[keys.keep]);result.waste+=closingNumber(row[keys.waste]);
            const lost=closingNumber(info.lost_demand_estimate);if (lost>0) {result.shortages++;result.lost+=lost;}
        }
        return result;
    }
    function closingHero(summary, body, closed) {
        const stats=closingStats(body,closed), cards=[
            ['closing_remaining',closingDisplay(stats.stock),t.closing_remaining_note.replace('{count}',String(stats.products))],
            ['closing_early_empty',String(stats.shortages),t.closing_early_empty_note.replace('{quantity}',closingDisplay(stats.lost))],
            ['closing_keep_tomorrow',closingDisplay(stats.keep),t.closing_keep_tomorrow_note],
            ['closing_new_waste',closingDisplay(stats.waste),t.closing_new_waste_note],
        ];
        summary.replaceChildren(...cards.map(([title,amount,note]) => { const card=element('div');card.className='sp-closing-hero-card';card.append(element('span',title),element('strong',amount),element('small',note));return card; }));
    }
    function closingInput(row, info, key, title, state, closed, editor) {
        const input=element('input');input.type='number';input.min='0';input.step='0.0001';input.inputMode='decimal';input.dataset.input=key;input.dataset.closingInput=key;input.value=controlDecimal(row[key] ?? '0.0000');input.setAttribute('aria-label',label(title));
        if (key===closingKeys(closed).keep && !info?.allow_carryover) {
            input.disabled=true;
            input.title=t.closing_carryover_not_allowed;
            input.setAttribute('aria-description',t.closing_carryover_not_allowed);
        }
        input.addEventListener('input',() => { row[key]=input.value; const keys=closingKeys(closed); closingBalance(row,info,closed,key===keys.count?'count':key===keys.keep?'keep':'waste');state.dirty=true;persist(state);state.message.textContent=t.unsaved;closingRefresh(editor,state.body,closed); });
        return input;
    }
    function closingReason(row, closed, state) {
        const keys=closingKeys(closed), select=element('select');select.dataset.input=keys.reason;select.dataset.closingInput=keys.reason;select.setAttribute('aria-label',label(keys.reason));select.append(new Option(t.choose,''));
        reasons().forEach(([id,title]) => select.append(new Option(title,String(id))));select.value=row[keys.reason] ?? '';
        select.addEventListener('change',() => {row[keys.reason]=select.value===''?null:select.value;state.dirty=true;persist(state);state.message.textContent=t.unsaved;});return select;
    }
    function closingRefresh(editor, body, closed) {
        const summary=editor.querySelector('[data-closing-hero]');if (summary) closingHero(summary,body,closed);
        const keys=closingKeys(closed);
        for (const row of body.lines) { const info=closingInfo(row.id_product), tr=editor.querySelector(`[data-closing-line="${row.id_product}"]`);if (!tr || !info) continue;
            for (const input of tr.querySelectorAll('[data-closing-input]')) if (input.dataset.closingInput!==keys.reason && document.activeElement!==input) input.value=controlDecimal(row[input.dataset.closingInput] ?? '0.0000');
            const delta=closingNumber(row[keys.count])-closingNumber(info.calculated_remaining ?? info.current_stock), cell=tr.querySelector('[data-closing-delta]');
            if (cell) {cell.textContent=(delta===0?'=':(delta>0?'+':'−')+closingDisplay(Math.abs(delta)));cell.classList.toggle('is-different',Math.abs(delta)>=0.00005);}
            const reason=tr.querySelector('[data-closing-reason]');if (reason) { const hasWaste=closingNumber(row[keys.waste])>0;reason.hidden=!hasWaste;const select=reason.querySelector('select');if (select) select.required=!closed && hasWaste; }
        }
    }
    function closingShelfCode(row) {
        const code=trackingProduct(row.id_product)?.shelf_life_category;
        return ['SSL','MSL','LSL'].includes(code) ? code : 'unknown';
    }
    function applyClosingShelfFilter(table, selected) {
        for (const row of table.querySelectorAll('[data-closing-line]')) {
            const code=row.dataset.closingShelfLife || 'unknown';
            row.hidden=selected.size>0 && !selected.has(code);
        }
        for (const group of table.querySelectorAll('.sp-closing-category[data-closing-category]')) {
            const category=group.dataset.closingCategory;
            group.hidden=!Array.from(table.querySelectorAll(`[data-closing-line][data-closing-category="${category}"]`)).some(row => !row.hidden);
        }
    }
    function closingTable(editor, body, state, closed) {
        const keys=closingKeys(closed), wrapper=element('div');wrapper.className='sp-closing-sheet';
        const toolbar=element('div');toolbar.className='sp-closing-toolbar';toolbar.append(element('p',t.closing_table_help));
        const proposal=mode => { for (const row of body.lines) {const info=closingInfo(row.id_product);if (!info) continue;if (mode==='discard') {row[keys.keep]='0.0000';row[keys.waste]=row[keys.count];} else if (mode==='keep') {row[keys.keep]=info.allow_carryover?row[keys.count]:'0.0000';row[keys.waste]=info.allow_carryover?'0.0000':row[keys.count];} closingBalance(row,info,closed,'proposal');}state.dirty=true;persist(state);state.message.textContent=t.unsaved;closingRefresh(editor,body,closed);};
        for (const [mode,key] of [['keep','closing_all_keep'],['discard','closing_all_discard'],['proposal','closing_proposal']]) {const button=element('button',label(key));button.type='button';button.addEventListener('click',()=>proposal(mode));toolbar.append(button);}wrapper.append(toolbar);
        const scroll=element('div');scroll.className='sp-table-scroll';const grid=element('table');grid.className='sp-closing-table';
        const head=element('thead'),hr=element('tr');for (const key of ['name','closing_opening','closing_produced','closing_sold','last_sale_at','waste_already_recorded','closing_calculated_remaining','counted_quantity','closing_keep_tomorrow','closing_new_waste','closing_difference']) {const th=element('th',label(key));th.scope='col';hr.append(th);}head.append(hr);grid.append(head);
        const tbody=element('tbody'), rows=[...body.lines].filter(row => {const info=closingInfo(row.id_product);return info && closingNumber(info.calculated_remaining ?? info.current_stock)!==0;}).sort((left,right) => {const a=closingInfo(left.id_product),b=closingInfo(right.id_product);return categoryName(a?.id_category).localeCompare(categoryName(b?.id_category)) || (a?.name || '').localeCompare(b?.name || '');});let category=null;
        for (const row of rows) {const info=closingInfo(row.id_product);const categoryId=String(info.id_category ?? 'unknown'),next=categoryName(info.id_category);if (next!==category) {category=next;const group=element('tr');group.className='sp-closing-category';group.dataset.closingCategory=categoryId;const cell=element('td',category);cell.colSpan=11;group.append(cell);tbody.append(group);}const tr=element('tr');tr.dataset.closingLine=String(row.id_product);tr.dataset.closingCategory=categoryId;tr.dataset.closingShelfLife=closingShelfCode(row);
            const shelf=trackingShelf(trackingProduct(row.id_product)), badge=element('span',shelf.code);badge.className=`sp-tracking-life-badge is-${closingShelfCode(row).toLowerCase()}`;badge.title=shelf.label;
            const product=element('td');product.className='sp-closing-product';product.append(element('strong',info.name),element('small',info.allow_carryover?t.closing_carryover_allowed:t.closing_carryover_not_allowed),badge);tr.append(product);
            const sold=closingQuantity(closingNumber(info.sold_quantity)+closingNumber(info.ordered_issued_quantity));
            for (const amount of [info.opening_quantity,info.received_quantity,sold]) tr.append(element('td',displayQuantity(amount ?? '—')));
            tr.append(element('td',closingTime(info.last_sale_at,data.closing.timezone)));
            tr.append(element('td',displayQuantity(info.waste_already_recorded ?? '—')));
            const remaining=element('td',displayQuantity(info.calculated_remaining ?? info.current_stock));remaining.className='sp-closing-calculated';tr.append(remaining);
            for (const [key,title] of [[keys.count,'counted_quantity'],[keys.keep,'closing_keep_tomorrow'],[keys.waste,'closing_new_waste']]) {const cell=element('td');cell.append(closingInput(row,info,key,title,state,closed,editor));if (key===keys.waste) {const reason=element('span');reason.dataset.closingReason='';reason.className='sp-closing-waste-reason';reason.hidden=closingNumber(row[key])===0;reason.append(closingReason(row,closed,state));cell.append(reason);}tr.append(cell);}
            const delta=closingNumber(row[keys.count])-closingNumber(info.calculated_remaining ?? info.current_stock), difference=element('td',(delta===0?'=':(delta>0?'+':'−')+closingDisplay(Math.abs(delta))));difference.dataset.closingDelta='';difference.className=Math.abs(delta)>=0.00005?'is-different':'';tr.append(difference);tbody.append(tr);
        }
        grid.append(tbody);scroll.append(grid);wrapper.append(scroll);
        const filters=element('div');filters.className='sp-closing-shelf-filters';filters.append(element('span',label('shelf_life_category')));const selected=new Set();
        for (const code of ['SSL','MSL','LSL']) {const choice=element('label'),input=element('input'),badge=element('span',code),update=()=>{input.checked?selected.add(code):selected.delete(code);applyClosingShelfFilter(grid,selected);};input.type='checkbox';input.dataset.closingShelfFilter=code;badge.className=`sp-tracking-life-badge is-${code.toLowerCase()}`;choice.append(input,badge);input.onchange=update;choice.addEventListener('click',event=>{if(event.target===input)return;event.preventDefault();input.checked=!input.checked;update();});filters.append(choice);}
        wrapper.append(filters,scroll);editor.append(wrapper);
    }
    function closingView() {
        const target=document.querySelector('[data-closing]'); if (!target) return;
        const c=data.closing, closed=c.id_closing!==null;
        target.append(element('p',`${t.status}: ${c.day_status} · ${t.revision}: ${c.closing_revision} · ${t.closed_at}: ${value(c.closed_at)}`));
        const keys=closingKeys(closed), lines=c.lines.map(line => {const row={id_product:line.id_product,expected_stock:line.current_stock,expected_last_movement_id:line.expected_last_movement_id,
            ...(closed ? {corrected_counted_quantity:line.counted_quantity,corrected_keep_quantity:line.keep_quantity,corrected_new_waste_quantity:line.new_waste_quantity,waste_reason:null,later_count_resolution:null}
                : {counted_quantity:line.counted_quantity,keep_quantity:line.keep_quantity,new_waste_quantity:'0.0000',reason:null})};closingNormalize(row,line,closed);return row;});
        const body=closed ? {reason:'',expected_day_revision:c.day_revision,expected_closing_revision:c.closing_revision,lines,event_resolutions:[]} : {date:data.date,expected_day_revision:c.day_revision,lines,comment:null,execution_exceptions:[],event_resolutions:[]};
        command(target,closed ? 'closing-correction' : 'closing',closed ? 'correct_closing' : 'close_day',closed ? `closing/${c.id_closing}/corrections` : 'closing',body,
            () => (closed ? !readOnly() && data.date<=today() : !readOnly() && data.date===today() && ['open','reconciliation_required'].includes(data.closing.day_status) && (data.closing.unallocated_receipts || []).length===0) && data.closing.lines.every(line => line.initialized===true),(editor,draft,state) => {
                for (const row of draft.lines) closingNormalize(row,closingInfo(row.id_product),closed);
                if (!closed && (data.closing.unallocated_receipts || []).length) editor.append(element('p',t.unallocated_block));
                const hero=element('div');hero.className='sp-closing-hero';hero.dataset.closingHero='';editor.append(hero);closingHero(hero,draft,closed);
                closingTable(editor,draft,state,closed);
                if (closed) { const reason=element('div');reason.className='sp-closing-correction-reason';textInput(reason,'reason',draft,'reason',state,{required:true});editor.append(reason); }
                const notes=element('details');notes.className='sp-closing-notes';notes.open=closed && data.events.events.some(event => event.state==='RECONCILIATION_REQUIRED');notes.append(element('summary',t.closing_details));const noteBody=element('div');if (!closed) textInput(noteBody,'comment',draft,'comment',state,{nullable:true,required:false});
                if (!closed) {draft.execution_exceptions ??=[];for (const gap of data.closing.execution_gaps || []) {let exception=draft.execution_exceptions.find(row => row.id_cycle_line===gap.id_cycle_line && row.id_product===gap.id_product);if (!exception) {exception={id_cycle_line:gap.id_cycle_line,id_product:gap.id_product,reason:''};draft.execution_exceptions.push(exception);}const box=element('div');box.className='sp-row';box.append(element('p',`${productName(gap.id_product)} · #${gap.id_cycle_line} · ${t.remaining_quantity}: ${displayQuantity(gap.remaining_quantity)}`));textInput(box,'execution_exception_reason',exception,'reason',state);noteBody.append(box);}}
                if (closed) for (const row of draft.lines) laterCountInputs(noteBody,row,closingInfo(row.id_product)?.later_count_boundary ?? null,state);
                draft.event_resolutions ??=[];noteBody.append(element('p',t.reconciliation_help));reconciliationInputs(noteBody,draft,state,data.events.events);notes.append(noteBody);editor.append(notes);closingRefresh(editor,draft,closed);
            },closed ? 'closing-correction' : 'closing');
    }
    function laterCountInputs(editor,row,boundary,state) {
        // The API supplies the same latest owned product-covering count as write
        // validation. Never accept a free-text ID or infer count inclusion.
        const legacy=boundary?.id_count===null,field=legacy ? 'count_movement_id' : 'id_count',id=boundary?.[field];
        if (row.later_count_resolution && (row.later_count_resolution[field]!==id || Object.keys(row.later_count_resolution).some(key => ![field,'count_included_change'].includes(key)))) row.later_count_resolution=null;
        if (boundary===null) return;
        editor.append(element('p',`${t.later_count_boundary}: #${id} · ${value(boundary.counted_at)} · ${value(boundary.confirmed_at)}`));
        if (legacy) editor.append(element('p',`${t.legacy_count_audit}: ${boundary.provenance} · ${boundary.time_confidence}`));
        const choice={decision:row.later_count_resolution ? String(row.later_count_resolution.count_included_change) : ''};
        const input=textInput(editor,'count_included_change',choice,'decision',state,{required:false,options:[['true',t.count_included],['false',t.count_not_included]]});
        input.addEventListener('change',()=>{
            row.later_count_resolution=input.value==='' ? null : {[field]:id,count_included_change:input.value==='true'};
            persist(state);
        });
    }
    function reconciliationInputs(editor,body,state,events) {
        for (const event of events.filter(row => row.state==='RECONCILIATION_REQUIRED')) {
            if (Array.from(editor.querySelectorAll('[data-event-id]')).some(node => node.dataset.eventId===event.id)) continue;
            const existing=body.event_resolutions.find(r => r.id_event===event.id), row=existing || {id_event:event.id,count_included_event:false};
            const box=element('div'); box.className='sp-row'; box.dataset.eventId=event.id; box.append(element('p',`#${event.id} · ${productName(event.id_product)} · ${displayQuantity(event.quantity)} · ${value(event.occurred_at)}`));
            const decision={decision:existing ? String(existing.count_included_event) : ''}, input=textInput(box,'count_included_event',decision,'decision',state,{required:false,options:[['true',t.count_included],['false',t.count_not_included]]});
            input.addEventListener('change',() => { body.event_resolutions=body.event_resolutions.filter(r => r.id_event!==event.id); if (input.value!=='') { row.count_included_event=input.value==='true'; body.event_resolutions.push(row); } persist(state); }); editor.append(box);
        }
    }
    function eventsView() {
        const target=document.querySelector('[data-events]'); if (!target) return;
        heading(target,'events'); let cursor=data.events.next_cursor;
        const list=element('div'); target.append(list);
        const append = events => table(list,['event_reference','id_product','source','received_at','status','quantity'],events.map(e => [e.id,e.id_product,e.source_type,e.occurred_at,e.state,e.quantity]));
        append(data.events.events);
        const more=element('button',t.more_events); more.type='button'; more.hidden=cursor===null; target.append(more);
        more.addEventListener('click',async () => { if (more.disabled || cursor===null) return; more.disabled=true;
            try { const response=await fetch(path('events?date='+encodeURIComponent(data.date)+'&cursor='+encodeURIComponent(cursor)),{credentials:'same-origin',cache:'no-store'}), body=await response.json();
                if (!response.ok || body.success!==true || !Array.isArray(body.data?.events) || body.data.shop_id!==data.settings.shop_id || body.data.date!==data.date || !(body.data.next_cursor===null || typeof body.data.next_cursor==='string')) throw new Error('unavailable');
                append(body.data.events); data.events.events.push(...body.data.events);
                const closing=states.find(s => ['closing','closing-correction'].includes(s.operation));
                if (closing) reconciliationInputs(closing.editor,closing.body,closing,body.data.events);
                cursor=body.data.next_cursor; more.hidden=cursor===null;
            } catch (_) { notice(t.unavailable,true); } finally { more.disabled=false; }
        });
    }
    function renderSchedule(view) {
        const target=document.querySelector('[data-schedule]'); target.replaceChildren(); heading(target,'schedule_result');
        target.append(element('p',`${view.persisted ? t.saved_schedule : t.simulation_only} · ${t.revision}: ${view.revision} · ${view.feasible ? t.schedule_feasible : t.schedule_conflict}`));
        if (view.basis_changed) target.append(element('p',t.basis_changed)); warnings(target,view.warnings);
        const times=view.tasks.filter(task => task.start_at!==null).flatMap(task => [Date.parse(task.start_at),Date.parse(task.end_at)]).filter(Number.isFinite);
        const min=times.length ? times.reduce((a,b) => Math.min(a,b)) : 0, max=times.length ? times.reduce((a,b) => Math.max(a,b)) : 0;
        // Geometry only: the API already assigned every resource, interval and quantity.
        const rows=view.tasks.map(task => {
            const bar=element('div'); bar.className='sp-gantt-track'; const text=`${value(task.start_at)} → ${value(task.end_at)}`; bar.setAttribute('aria-label',text);
            if (task.start_at!==null && max>min) { const mark=element('span'); mark.className='sp-gantt-bar'; mark.style.marginLeft=(100*(Date.parse(task.start_at)-min)/(max-min))+'%'; mark.style.width=Math.max(.3,100*(Date.parse(task.end_at)-Date.parse(task.start_at))/(max-min))+'%'; bar.append(mark); }
            else bar.append(element('span',t.unscheduled));
            return [task.resource_key || t.passive,label(task.phase),(task.members || []).map(m => `${productName(m.id_product)} #${value(m.id_cycle_line)}: ${m.quantity}`).join('; '),task.quantity,task.start_at,task.end_at,task.ready_by,task.delay_seconds,bar];
        });
        table(target,['resource','phase','members','quantity','start','end','ready_by','delay_seconds','timeline'],rows);
        table(target,['resource','occupied_seconds','utilization_pct'],view.loads.map(l => [l.resource_key,l.occupied_seconds,l.utilization_pct]));
    }
    function scheduleView() {
        const target=document.querySelector('[data-schedule-controls]'); if (!target) return;
        const p=plan();
        command(target,'simulate','simulate','simulate',{date:data.date,id_plan:p.id,expected_plan_revision:p.exists ? p.revision : null,plan:null,resources:null},() => true,(e,b,s) => {
            e.append(element('p',t.simulation_help));
            for (const key of ['plan','resources']) {
                const labelNode=element('label',t['simulation_'+key]), area=element('textarea'); area.rows=5; area.dataset.json=key;
                area.placeholder=key==='resources' ? t.simulation_resources_help : '{"cycles":[{"key":"…","start_at":"…+02:00","end_at":"…+02:00","lines":[]}]}';
                area.value=s.raw[key] ?? (b[key]===null ? '' : JSON.stringify(b[key],null,2));
                const parse=() => { try { const parsed=area.value.trim()==='' ? null : JSON.parse(area.value); if (parsed!==null && (typeof parsed!=='object' || Array.isArray(parsed))) throw new Error('object'); b[key]=parsed;
                    if (key==='plan') { b.id_plan=parsed===null ? p.id : null; b.expected_plan_revision=parsed===null && p.exists ? p.revision : null; }
                    area.setCustomValidity(''); } catch (_) { area.setCustomValidity(t.invalid); } };
                parse(); area.addEventListener('input',() => { s.raw[key]=area.value; parse(); s.dirty=true; persist(s); }); labelNode.append(area); e.append(labelNode);
            }
        },'simulate');
        command(target,'schedule','save_schedule','schedule?date='+encodeURIComponent(data.date),{expected_revision:data.schedule.revision,expected_plan_revision:p.revision,expected_resources_revision:data.resources.revision},() => p.exists && canPlan(),e => e.append(element('p',t.schedule_save_help)),'schedule');
        renderSchedule(data.schedule);
    }
    const readiness=document.querySelector('[data-readiness]');
    if (['plan','tracking','closing'].includes(seed.page)) readiness.hidden=true;
    else readiness.textContent=`${t.activation_state}: ${data.readiness.state} · ${t.day_status}: ${dayStatus() || t.unknown_value}`;
    const global=document.querySelector('[data-global-warnings]');
    for (const w of [...data.readiness.blockers,...data.readiness.warnings,...Object.values(data).flatMap(v => v && Array.isArray(v.warnings) ? v.warnings : [])].filter(visibleWarning)) global.append(element('li',warning(w)));
    planView(); forecastView(); unallocated(); trackingView(); physicalReturnsView(); closingView(); eventsView(); scheduleView(); saleRetryView(); recoverCommands();
    document.querySelector('[data-refresh]').addEventListener('click',() => { if (dirty()) { notice(t.refresh_blocked,true); return; } window.location.reload(); });
    document.querySelector('[data-weekly-plan-pdf]')?.addEventListener('click',weeklyPlanPdf);
    document.querySelector('[data-print]')?.addEventListener('click',() => { if (dirty()) notice(t.print_unsaved,true); window.print(); });
    document.querySelector('[data-date-form]').addEventListener('submit',event => { if (dirty() && !window.confirm(t.leave_confirm)) event.preventDefault(); });
    document.querySelectorAll('.sp-tabs a').forEach(link => link.addEventListener('click',event => { if (dirty() && !window.confirm(t.leave_confirm)) event.preventDefault(); }));
    window.addEventListener('beforeunload',event => { if (dirty()) { event.preventDefault(); event.returnValue=''; } });
})();
