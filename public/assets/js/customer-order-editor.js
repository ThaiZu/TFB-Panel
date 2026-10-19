(() => {
    const form = document.querySelector('[data-order-editor]');
    if (!form) return;
    const labels = JSON.parse(document.getElementById('order-editor-labels').textContent);
    const q = selector => form.querySelector(selector);
    const t = key => labels['oe_' + key] || key;
    const modal = document.getElementById('order-editor-modal');
    const client = q('[data-client]'), pickup = q('[data-pickup]'), body = q('[data-editor-lines]');
    let mode = form.dataset.mode, order = null, lines = [], options = null, variants = [], busy = false, saving = false, version = 0, optionsDate = null, catalogLoading = false, catalogReady = true, catalogVersion = 0;
    const error = message => { q('[data-editor-alert]').textContent = message; q('[data-editor-alert]').hidden = !message; };
    const localNow = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}T${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`; };
    const request = async (path, method = 'GET', data = null) => {
        const response = await fetch(form.dataset.root + path, {method, credentials:'same-origin', cache:'no-store', headers:{'Accept':'application/json', 'Content-Type':'application/json', 'X-CSRF-Token':form.dataset.csrf}, ...(data !== null ? {body:JSON.stringify(data)} : {})});
        if (response.status === 401 || (response.redirected && /\/(?:auth|pwa\/login)(?:[/?#]|$)/i.test(new URL(response.url).pathname))) throw new Error(t('session_expired'));
        if (!(response.headers.get('content-type') || '').includes('application/json')) throw new Error(t('response_error'));
        let result;
        try { result = await response.json(); } catch (_) { throw new Error(t('response_error')); }
        if (!result || typeof result !== 'object') throw new Error(t('response_error'));
        if (!response.ok || result.ok === false || result.success === false) {
            if (result.description === 'PRODUCT_NOT_FOUND') throw new Error(t('product_missing'));
            throw new Error([403,409].includes(response.status) ? t('conflict') : t('error'));
        }
        return result;
    };
    const productSelect = q('[data-product]');
    // Choices 9 is already bundled with panel; its HTML labels must be escaped.
    const escapeLabel = value => { const span=document.createElement('span');span.textContent=value;return span.innerHTML; };
    const productChoices = typeof Choices === 'function' ? new Choices(productSelect, {
        searchEnabled:true, searchChoices:true, searchResultLimit:50, shouldSort:false,
        itemSelectText:'', searchPlaceholderValue:t('find_product'),
        noResultsText:t('no_results'), noChoicesText:t('no_choices'), position:'auto'
    }) : null;
    const clientChoices = typeof Choices === 'function' ? new Choices(client, {
        searchEnabled:true, searchChoices:true, searchResultLimit:50, shouldSort:false,
        itemSelectText:'', searchPlaceholderValue:t('find_client'),
        noResultsText:t('no_client_results'), noChoicesText:t('no_clients'), position:'auto'
    }) : null;
    const paid = () => order && order.id_transaction != null;
    const total = line => Math.max(0, Math.round((Number(line.quantity) * Number(line.unit_gross_price) - Number(line.item_discount_value || 0)) * 100) / 100);
    // Compare editable values, ignoring formatting differences from API decimal strings.
    const lineValues = items => JSON.stringify(items.map(line => [
        line.id == null ? null : Number(line.id), Number(line.id_product),
        line.id_product_portion == null ? null : Number(line.id_product_portion),
        Number(line.quantity), Number(line.unit_gross_price), Number(line.item_discount_value || 0)
    ]));
    function valid() {
        if (busy || catalogLoading || !catalogReady) return false;
        if (mode === 'delete') return order && !paid();
        if (mode === 'po') return !!order;
        if (mode === 'client') return !!client.value;
        return (mode !== 'create' || !!client.value) && !!pickup.value && Number.isFinite(Date.parse(pickup.value))
            && (mode !== 'create' || pickup.value >= localNow()) && lines.length > 0
            && lines.every(l => (l.id || variants.some(v => Number(l.id_product) === v.id_product && (l.id_product_portion ?? null) === (v.id_product_portion ?? null))) && Number.isFinite(Number(l.quantity)) && Number(l.quantity) > 0 && Number.isFinite(Number(l.unit_gross_price)) && Number(l.unit_gross_price) >= 0);
    }
    function refresh() {
        q('[data-editor-save]').disabled = !valid();
        if (productChoices) { if (busy || saving || catalogLoading || paid()) productChoices.disable(); else productChoices.enable(); }
        if (clientChoices) { if (busy || saving) clientChoices.disable(); else clientChoices.enable(); }
        q('[data-editor-save]').textContent = busy ? t('saving') : mode === 'delete' ? t('delete') : t('save');
        q('[data-editor-total]').textContent = lines.reduce((sum,line) => sum + total(line), 0).toFixed(2);
        q('[data-lines-empty]').hidden = lines.length > 0;
        if (catalogLoading) q('[data-editor-progress]').textContent = t('catalog_loading');
        else if (!busy) q('[data-editor-progress]').textContent = mode === 'create' ? t(valid() ? 'ready' : 'incomplete') : paid() && mode === 'edit' ? t('paid') : '';
    }
    function renderLines() {
        body.replaceChildren();
        lines.forEach((line,index) => {
            const row = document.createElement('tr');
            const name = document.createElement('td'); name.textContent = (line.name || line.product_name || '') + (line.product_portion_type ? ' · ' + line.product_portion_type : ''); row.append(name);
            ['quantity','unit_gross_price'].forEach(key => {
                const cell = document.createElement('td'), input = document.createElement('input');
                input.type='number'; input.className='form-control'; input.min=key==='quantity'?'0.001':'0'; input.step=key==='quantity'?'0.001':'0.01'; input.value=line[key]; input.disabled=!!paid(); input.setAttribute('aria-label', t(key==='quantity'?'quantity':'price')+' '+name.textContent);
                input.addEventListener('input', () => {line[key]=input.value; row.querySelector('[data-line-total]').textContent=total(line).toFixed(2); refresh();}); cell.append(input); row.append(cell);
            });
            const value=document.createElement('td');value.dataset.lineTotal='';value.textContent=total(line).toFixed(2);row.append(value);
            const action=document.createElement('td'), remove=document.createElement('button');remove.type='button';remove.className='btn btn-outline-danger btn-sm';remove.textContent='×';remove.setAttribute('aria-label',t('remove')+' '+name.textContent);remove.disabled=!!paid();remove.addEventListener('click',()=>{lines.splice(index,1);renderLines();});action.append(remove);row.append(action);body.append(row);
        });
        refresh();
    }
    function fillClients(selected = client.value) {
        const clients=options?.clients || [];
        const selectedId=clients.some(c=>String(c.id)===String(selected)) ? String(selected) : '';
        const choices=[{value:'',label:t('choose_client'),placeholder:true,selected:selectedId===''}];
        clients.forEach(c=>choices.push({value:String(c.id),
            label:(c.absolute_name || c.company_name || [c.name,c.surname].filter(Boolean).join(' '))+(c.phone?' · '+c.phone:''),
            selected:String(c.id)===selectedId}));
        if(clientChoices) {
            clientChoices.removeActiveItems();
            clientChoices.setChoices(choices.map(choice=>({...choice,label:escapeLabel(choice.label)})), 'value','label',true);
        } else {
            client.replaceChildren(...choices.map(choice=>new Option(choice.label,choice.value,false,choice.selected)));
        }
        refresh();
    }
    function fillProducts() {
        const selected=productSelect.value;
        const choices=[{value:'',label:t('choose_product'),placeholder:true,selected:!variants[Number(selected)]||selected===''}];
        variants.forEach((v,index)=>{choices.push({value:String(index),label:v.label+' · '+Number(v.unit_gross_price).toFixed(2),selected:String(index)===selected});});
        if(productChoices) {
            productChoices.removeActiveItems();
            productChoices.setChoices(choices.map(choice=>({...choice,label:escapeLabel(choice.label)})), 'value','label',true);
        } else {
            productSelect.replaceChildren(...choices.map(choice=>new Option(choice.label,choice.value,false,choice.selected)));
        }
    }
    function prepareOptions(data) {
        options=data;variants=[];
        (data.products || []).forEach(p=>{
            const portions=(p.portions || []).filter(v=>v.is_ready_for_sale && v.shop_price !== null);
            if (portions.length) portions.forEach(v=>variants.push({id_product:Number(p.id),id_product_portion:Number(v.id),product_portion_type:v.portion_type,name:p.name,label:p.name+' · '+(v.label||v.portion_type),unit_gross_price:Number(v.shop_price),item_tax_perc:p.tax_val_perc,quantity:1,item_discount_value:0}));
            else if (!(p.portions || []).length && p.portion_price !== null && Number.isFinite(Number(p.portion_price))) variants.push({id_product:Number(p.id),id_product_portion:null,product_portion_type:null,name:p.name,label:p.name,unit_gross_price:Number(p.portion_price),item_tax_perc:p.tax_val_perc,quantity:1,item_discount_value:0});
        });fillClients();fillProducts();
    }
    function sections() {
        const visible={create:['client','schedule','products','po'],edit:['schedule','products'],client:['client'],po:['po'],delete:['delete']}[mode];
        form.querySelectorAll('[data-editor-section]').forEach(el=>{el.hidden=!visible.includes(el.dataset.editorSection);});
        q('[data-line-add]').hidden=!!paid();
        pickup.min=mode==='create'?localNow():'';
        q('[data-editor-save]').classList.toggle('btn-danger', mode==='delete');
    }
    async function openEditor(button) {
        if (button.disabled || saving) return;
        const current=++version;catalogVersion++;catalogLoading=false;catalogReady=true;mode=button.dataset.orderOperation;order=null;lines=[];busy=true;error('');form.reset();body.replaceChildren();sections();q('[data-editor-fields]').hidden=true;q('[data-editor-progress]').textContent=t('loading');refresh();
        (bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal)).show();
        try {
            if(mode==='create') {
                const date=form.dataset.initialDate || localNow().slice(0,10);
                const choices=await request('/ajax/client-orders/editor-options?date='+encodeURIComponent(date));
                if(current!==version)return;
                prepareOptions(choices.data);optionsDate=date;
                fillClients('');pickup.value='';q('[data-comment]').value='';q('[data-po]').value='';
                document.getElementById('order-editor-title').textContent=t('new');
            } else {
                if (!/^[1-9]\d*$/.test(button.dataset.orderId || '')) throw new Error(t('error'));
                const result = await request('/ajax/client-orders/'+button.dataset.orderId+'/editor');
                if(current!==version)return;
                order=result.data;
                if (mode === 'edit' || mode === 'client') {
                    const date=order.pick_up_datetime.slice(0,10);
                    const choices=await request('/ajax/client-orders/editor-options?date='+encodeURIComponent(date)+'&include='+(mode==='client'?'clients':'all'));
                    if(current!==version)return;
                    prepareOptions(choices.data);optionsDate=mode==='edit'?date:null;
                }
                lines=(order.products || []).map(line=>({...line}));
                document.getElementById('order-editor-title').textContent=t({edit:'edit',client:'change_client',po:'po',delete:'delete'}[mode])+' #'+order.id;
                fillClients(order.client?.id || order.id_client);pickup.value=(order.pick_up_datetime || '').replace(' ','T').slice(0,16);q('[data-comment]').value=order.comment || '';q('[data-po]').value=order.po_hash || '';
            }
            sections();q('[data-editor-fields]').hidden=false;busy=false;renderLines();
            if(mode==='delete'&&paid())error(t('paid'));
        } catch(e) {if(current===version){busy=false;q('[data-editor-progress]').textContent='';error(e.message || t('error'));refresh();}}
    }
    document.querySelectorAll('[data-order-operation]').forEach(button=>button.addEventListener('click',()=>openEditor(button)));
    modal?.addEventListener('hide.bs.modal', event => { if (saving) event.preventDefault(); });
    modal?.addEventListener('hidden.bs.modal',()=>{version++;});
    pickup.addEventListener('change', async () => {
        const date=pickup.value.slice(0,10);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || date===optionsDate || !['create','edit'].includes(mode)) return;
        const current=++catalogVersion, editorVersion=version;
        catalogLoading=true;catalogReady=false;error('');refresh();
        try {
            const result=await request('/ajax/client-orders/editor-options?date='+encodeURIComponent(date)+'&include=products');
            if(current!==catalogVersion||editorVersion!==version)return;
            prepareOptions({clients:options?.clients || [], products:result.data.products});optionsDate=date;catalogReady=true;
            if(lines.some(l=>!l.id&&!variants.some(v=>v.id_product===Number(l.id_product)&&(v.id_product_portion??null)===(l.id_product_portion??null)))) error(t('unavailable'));
        } catch(e) {if(current===catalogVersion&&editorVersion===version)error(e.message || t('error'));}
        finally {if(current===catalogVersion&&editorVersion===version){catalogLoading=false;refresh();}}
    });
    client.addEventListener('change',refresh);
    q('[data-add-product]').addEventListener('click',()=>{
        const value=q('[data-product]').value, quantity=Number(q('[data-add-quantity]').value);
        if(value===''||!variants[Number(value)]||!Number.isFinite(quantity)||quantity<=0){error(t('invalid'));return;}
        const item=variants[Number(value)], existing=lines.find(l=>Number(l.id_product)===item.id_product&&(l.id_product_portion??null)===(item.id_product_portion??null)&&Number(l.unit_gross_price)===item.unit_gross_price);
        if(existing)existing.quantity=Number(existing.quantity)+quantity;else lines.push({...item,quantity});
        error('');renderLines();q('[data-editor-progress]').textContent=t('added');q('[data-product]').value='';if(productChoices){productChoices.removeActiveItems();productChoices.setChoiceByValue('');}
        q('[data-add-quantity]').value='1';
        if(productChoices) form.querySelector('[data-line-add] .choices__input--cloned')?.focus(); else productSelect.focus();
    });
    form.addEventListener('input',refresh);
    form.addEventListener('submit',async event=>{
        event.preventDefault();if(!valid()){error(t('invalid'));return;}
        const mutableLines=lines.map(l=>({...(l.id?{id:l.id}:{}),id_product:Number(l.id_product),name:l.name||l.product_name,quantity:Number(l.quantity),unit_gross_price:Number(l.unit_gross_price),item_tax_perc:l.item_tax_perc,item_discount_value:Number(l.item_discount_value||0),total_gross_value_after_discount:total(l),id_product_portion:l.id_product_portion??null,product_portion_type:l.product_portion_type??null,weight:l.weight??null,weight_grams:l.weight_grams??null}));
        let data=null,method='PATCH',path='/ajax/client-orders/'+order?.id;
        if(mode==='create'){method='POST';path='/ajax/client-orders';data={id_client:Number(client.value),pick_up_datetime:pickup.value.replace('T',' ')+':00',comment:q('[data-comment]').value,po_hash:q('[data-po]').value,products:mutableLines};}
        else if(mode==='edit'){data={pick_up_datetime:pickup.value.replace('T',' ')+':00',comment:q('[data-comment]').value};if(!paid()&&lineValues(lines)!==lineValues(order.products || []))data.products=mutableLines;}
        else if(mode==='client')data={id_client:Number(client.value)};
        else if(mode==='po')data={po_hash:q('[data-po]').value};
        else method='DELETE';
        busy=true;saving=true;error('');refresh();
        // Prevent edits while a request is in flight. The payload stays unchanged on retry.
        const controls=[...form.querySelectorAll('input,select,textarea,button')].filter(el=>!el.disabled);controls.forEach(el=>el.disabled=true);
        try {
            await request(path,method,data);
            const date=(mode==='create'||mode==='edit'?pickup.value:order.pick_up_datetime).slice(0,10);
            location.assign(form.dataset.root+'/client-orders?date='+encodeURIComponent(date)+'&saved=1');
        } catch(e) {controls.forEach(el=>el.disabled=false);busy=false;saving=false;error(e.message||t('error'));refresh();}
    });
    const query=new URL(location.href).searchParams;
    if(query.get('new')==='1') {
        const trigger=document.querySelector('[data-order-operation="create"]');
        if(trigger) openEditor(trigger);
        query.delete('new');
        history.replaceState(null,'',location.pathname+(query.toString()?'?'+query.toString():'')+location.hash);
    }
})();
