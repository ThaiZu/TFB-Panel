(() => {
    'use strict';
    const configNode = document.querySelector('[data-campaign-config]');
    if (!configNode) return;
    const config = JSON.parse(configNode.textContent);
    const {definition, references, translations: tr} = config;
    const fields = definition.fields;
    const label = key => tr['builder_' + key] || tr[key] || key.replaceAll('_', ' ');
    const el = (tag, text, cls) => { const node = document.createElement(tag); if (text !== undefined) node.textContent = text; if (cls) node.className = cls; return node; };
    const empty = field => field.default ?? (['rows','multi'].includes(field.type) ? [] : field.type === 'boolean' ? false : '');
    const brief = Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, config.brief?.[key] ?? empty(field)]));
    if (!config.isAdmin && config.shop) brief.shop_ids = [Number(config.shop)];
    let dirty = false;
    let analysisResult = null;
    const choices = field => field.reference ? (references[field.reference] || []).map(row => ({...row, id: String(row.id)})) : Object.entries(field.options || {}).map(([id, text]) => ({id, label: tr['builder_option_' + id] || text}));
    const choiceLabel = (field, value) => choices(field).find(row => row.id === String(value))?.label || String(value ?? '—');
    const formatted = (field, value) => {
        if (field.type === 'boolean') return value ? label('yes') : label('no');
        if (field.type === 'multi') return (value || []).map(v => choiceLabel(field, v)).join(', ') || '—';
        if (['select','reference'].includes(field.type)) return value === '' || value === null ? '—' : choiceLabel(field, value);
        return value === '' || value === null || value === undefined ? '—' : String(value);
    };
    function renderBrief(container) {
        container.replaceChildren();
        for (const step of definition.steps.filter(step => step!=='review')) {
            const group = el('section', undefined, 'fb-brief-section');
            group.append(el('h3', tr['step_' + step]));
            for (const [key, field] of Object.entries(fields)) {
                if (field.hidden || field.step !== step) continue;
                const value = brief[key];
                if (field.type === 'rows') {
                    if (!value.length) continue;
                    group.append(el('h4', label(key)));
                    value.forEach(row => {
                        const card = el('dl', undefined, 'fb-campaign-facts fb-brief-row');
                        field.fields.forEach(child => { card.append(el('dt',label(child.key)),el('dd',formatted(child,row[child.key]))); });
                        const start=document.querySelector('[name=starts_on]')?.value || config.startsOn;
                        if(key==='retroplanning' && start && row.days_before_launch!==null) {
                            const date=new Date(start+'T12:00:00Z');date.setUTCDate(date.getUTCDate()-Number(row.days_before_launch));
                            if(!Number.isNaN(date.getTime()))card.append(el('dt',label('due_date')),el('dd',date.toISOString().slice(0,10)));
                        }
                        if(row.image_url?.startsWith('https://') && row.show_photo) {const photo=el('img',undefined,'fb-campaign-image-preview');photo.src=row.image_url;photo.alt=row.label || '';photo.referrerPolicy='no-referrer';card.append(photo);}
                        group.append(card);
                    });
                } else if (value !== '' && value !== null && value !== false && (!Array.isArray(value) || value.length)) {
                    const facts = el('dl', undefined, 'fb-campaign-facts');
                    facts.append(el('dt',label(key)),el('dd',formatted(field,value)));group.append(facts);
                }
            }
            if (group.children.length > 1) container.append(group);
        }
    }
    const readonly = document.querySelector('[data-campaign-brief]');
    if (readonly) { renderBrief(readonly); return; }
    const form = document.querySelector('[data-campaign-wizard]');
    if (!form) return;
    const steps = [...form.querySelectorAll('[data-wizard-step]')];
    const navigation = [...form.querySelectorAll('[data-wizard-goto]')];
    const previous = form.querySelector('[data-wizard-previous]');
    const next = form.querySelector('[data-wizard-next]');
    const save = form.querySelector('[data-wizard-save]');
    const leave = form.querySelector('[data-wizard-leave]');
    const errorNode = form.querySelector('[data-wizard-error]');
    const statusNode = form.querySelector('[data-wizard-status]');
    let current = Math.max(0, definition.steps.indexOf(brief.draft_step));
    let busy = false;
    let serial = 0;
    const initialStatus = config.initialStatus;
    const referenceValue = (field, value) => field.reference && field.reference !== 'clients' ? Number(value) : value;
    function changed() { dirty = true; statusNode.textContent = ''; }
    function input(field, value, update) {
        const wrap = el('div', undefined, ['rows','multi','textarea'].includes(field.type) ? 'fb-span-full' : '');
        const title = el('label', label(field.key), 'form-label');
        const id = 'campaign-field-' + (++serial);title.htmlFor = id;
        wrap.append(title);
        if (field.type === 'multi') {
            const search = el('input', undefined, 'form-control mb-2');search.type='search';search.placeholder=tr.search;search.id=id;
            const box = el('div', undefined, 'fb-campaign-checklist');
            const options = choices(field).filter(row => field.reference !== 'clients' || ((!brief.shop_ids.length || brief.shop_ids.map(Number).includes(Number(row.shop_id))) && (!brief.sector_ids.length || brief.sector_ids.map(Number).includes(Number(row.sector_id)))));
            for(const selected of value || []) {
                if(!options.some(row=>row.id===String(selected))) options.push({id:String(selected),label:label('unavailable')+' · '+choiceLabel(field,selected),missing:true});
            }
            wrap.append(search,box);
            const draw = () => {
                box.replaceChildren();
                options.filter(row => (!row.missing || (value || []).map(String).includes(row.id)) && row.label.toLocaleLowerCase().includes(search.value.toLocaleLowerCase())).forEach(row => {
                    const checkLabel = el('label', undefined, 'fb-campaign-choice');
                    const checkbox = el('input');checkbox.type='checkbox';checkbox.value=row.id;
                    checkbox.checked=(value || []).map(String).includes(row.id);
                    checkbox.addEventListener('change', () => {
                        const selected = new Set((value || []).map(String));
                        checkbox.checked ? selected.add(row.id) : selected.delete(row.id);
                        value=[...selected].map(v=>referenceValue(field,v));update(value);changed();if(row.missing && !checkbox.checked){checkLabel.remove();search.focus();}
                    });
                    checkLabel.append(checkbox,document.createTextNode(row.label));box.append(checkLabel);
                });
                if (!box.children.length) box.append(el('p',tr.no_matches,'text-muted'));
            };
            search.addEventListener('input', draw);draw();
        } else {
            let control;
            if (['select','reference'].includes(field.type)) {
                control=el('select',undefined,'form-select');control.append(new Option('—',''));
                choices(field).forEach(row=>control.append(new Option(row.label,row.id)));
                control.value=value ?? '';
                // Keep a saved reference visible even if the catalog was removed; validation prevents silently replacing it.
                if (value && control.value==='') { control.append(new Option(String(value),String(value)));control.value=String(value); }
            } else if (field.type==='textarea') {
                control=el('textarea',undefined,'form-control');control.rows=3;control.value=value ?? '';
            } else {
                control=el('input',undefined,field.type==='boolean'?'form-check-input':'form-control');
                control.type=({integer:'number',number:'number',date:'date',boolean:'checkbox',url:'url'})[field.type] || 'text';
                if (field.type==='boolean') control.checked=!!value; else control.value=value ?? '';
                if (field.type==='number') control.step='any';
                if (field.type==='integer') control.step='1';
                if (field.type==='url') { control.placeholder='https://…';control.pattern='https://.+'; }
                if (field.type==='color') { control.placeholder=definition.colors?.[field.key] || '#8D1D2C';control.pattern='#[a-fA-F0-9]{6}'; }
                if (['number','integer'].includes(field.type)) { control.min=field.min;control.max=field.max; }
            }
            if (field.max && !['number','integer'].includes(field.type)) control.maxLength=field.max;
            control.id=id;control.dataset.briefField=field.key;control.dataset.required=field.required?'1':'0';
            control.addEventListener('input', () => { update(field.type==='boolean'?control.checked:field.type==='reference'?(control.value?Number(control.value):null):control.value);changed(); });
            wrap.append(control);
            if (field.type==='url') {
                const preview=el('img');preview.className='fb-campaign-image-preview';preview.alt=label('image_url');preview.referrerPolicy='no-referrer';preview.loading='lazy';
                const updateImage=()=>{ const valid=/^https:\/\//.test(control.value);preview.hidden=!valid;if(valid)preview.src=control.value;else preview.removeAttribute('src'); };
                control.addEventListener('change',updateImage);updateImage();wrap.append(preview);
                const uploadLabel=el('label',label('upload_image'),'form-label mt-3');
                const upload=el('input',undefined,'form-control');upload.type='file';upload.accept='image/jpeg,image/png,image/webp';upload.id=id+'-file';uploadLabel.htmlFor=upload.id;upload.dataset.campaignImage='';
                upload.addEventListener('change',async()=>{
                    const file=upload.files[0];if(!file || busy)return;
                    if(file.size>5242880 || !['image/jpeg','image/png','image/webp'].includes(file.type)){fail(label('image_error'));return;}
                    if(Number(form.elements.id.value)<=0){fail(label('save_first'));return;}
                    busy=true;errorNode.hidden=true;
                    const controls=[...form.querySelectorAll('input,select,textarea,button')];const disabled=controls.map(control=>control.disabled);controls.forEach(control=>control.disabled=true);
                    try {
                        const image=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=reject;reader.readAsDataURL(file);});
                        const payload=new FormData();payload.set('_csrf',form.elements._csrf.value);payload.set('image',image);
                        const response=await fetch(config.base+'/'+form.elements.id.value+'/images',{method:'POST',body:payload,headers:{Accept:'application/json'},credentials:'same-origin',redirect:'error'});
                        const result=await response.json();
                        if(!response.ok || !result.success || !result.data?.url?.startsWith('https://'))throw new Error();
                        control.value=result.data.url;update(result.data.url);updateImage();changed();
                    }catch(error){fail(label('image_error'));}
                    finally{controls.forEach((control,i)=>control.disabled=disabled[i]);busy=false;upload.value='';}
                });
                wrap.append(uploadLabel,upload,el('p',label('upload_help'),'text-muted'));

            }
        }
        if (field.hint) wrap.append(el('p',label(field.hint),'text-muted mt-2'));
        return wrap;
    }
    function renderCreative() {
        const container=form.querySelector('[data-campaign-creative]');if(!container)return;
        container.replaceChildren();if(!brief.image_url?.startsWith('https://'))return;
        container.append(el('h3',label('creative_preview')));
        const grid=el('div',undefined,'fb-campaign-creative-grid');container.append(grid);
        for(const format of brief.formats.length?brief.formats:['landing']) {
            const size=definition.formats?.[format];if(!size)continue;
            const figure=el('figure');const photo=el('img');photo.src=brief.image_url;photo.alt=brief.offer_title || form.elements.name.value;photo.referrerPolicy='no-referrer';
            photo.style.aspectRatio=size[0]+'/'+size[1];photo.style.width='100%';photo.style.objectFit=brief.image_fit==='contain'?'contain':'cover';
            photo.style.objectPosition='50% '+Math.max(0,Math.min(100,Number(brief.focal_point_y)))+'%';
            const color=key=>/^#[0-9a-f]{6}$/i.test(brief[key])?brief[key]:definition.colors?.[key];
            photo.style.backgroundColor=color('color_secondary_hex');figure.style.border='1px solid '+color('color_primary_hex');
            const caption=el('figcaption',choiceLabel(fields.formats,format)+' · '+size.join(' × '));
            caption.style.color=color('color_ink_hex');caption.style.borderTop='2px solid '+color('color_accent_hex');
            figure.append(photo,caption);grid.append(figure);
        }
    }
    function deriveTargets() {
        const shops={},products={};
        for(const row of brief.shop_item_targets) {
            if(!row.shop_id || !row.product_id || row.target_pieces==='' || row.target_pieces===null)continue;
            shops[row.shop_id]=(shops[row.shop_id]??0)+Number(row.target_pieces);
            products[row.product_id]=(products[row.product_id]??0)+Number(row.target_pieces);
        }
        for(const [shop,target] of Object.entries(shops)) {
            let row=brief.shop_targets.find(row=>Number(row.shop_id)===Number(shop));
            if(!row){row={shop_id:Number(shop),challenge_trigger_pct:''};brief.shop_targets.push(row);}row.target_pieces=target;
        }
        brief.offer_items.forEach(row=>{if(Object.hasOwn(products,row.product_id))row.target_pieces=products[row.product_id];});
    }
    function renderStep(index) {
        deriveTargets();
        const key = definition.steps[index];
        const container = steps[index].querySelector('[data-step-fields]');container.replaceChildren();
        if(key==='leads' && form.elements.client_target.value==='b2c') {container.append(el('p',label('b2c_leads'),'text-muted'));return;}
        for (const [name, field] of Object.entries(fields)) {
            if (field.hidden || (field.step!==key && !(name==='offer_items' && ['objectives','pricing','photos'].includes(key)))) continue;
            if (!config.isAdmin && name==='shop_ids') continue;
            if (field.type==='rows') {
                const group=el('div',undefined,'fb-span-full fb-campaign-collection');group.dataset.collection=name;
                group.append(el('h3',label(name)));
                brief[name].forEach((row,index) => {
                    const children=field.fields.filter(child=>!child.step || child.step===key);
                    const card=el('div',undefined,'fb-brief-row');card.append(el('h4',row.label || `${label(name)} ${index+1}`));
                    const grid=el('div',undefined,'fb-form-grid');card.append(grid);
                    children.forEach(child => grid.append(input(child,row[child.key] ?? empty(child), value=>{
                        row[child.key]=value;
                        if(child.key==='image_url' && value)row.show_photo=true;
                        if (name==='offer_items' && child.key==='product_id' && value) {
                            const product=references.products.find(p=>Number(p.id)===Number(value));
                            if (product) {
                                row.label=product.label;row.baseline_price=product.baseline_price;row.margin_pct=product.margin_pct;
                                row.category=references.categories.find(c=>Number(c.id)===Number(product.category_id))?.label || '';
                                renderStep(current);
                            }
                        }
                    })));
                    if (key===field.step) {
                        const remove=el('button',label('remove'),'btn btn-outline-danger mt-2');remove.type='button';
                        remove.addEventListener('click',()=>{
                            if(name==='offer_items' && row.product_id) brief.shop_item_targets=brief.shop_item_targets.filter(target=>Number(target.product_id)!==Number(row.product_id));
                            brief[name].splice(index,1);changed();renderStep(current);container.querySelector('button')?.focus();
                        });card.append(remove);
                    }
                    group.append(card);
                });
                if (!brief[name].length) group.append(el('p',label(name==='offer_items'?'offer_empty':'optional'),'text-muted'));
                if (key===field.step) {
                    const add=el('button','+ '+label('add'),'btn btn-outline-primary');add.type='button';add.disabled=brief[name].length >= (field.max || 200);
                    add.addEventListener('click',()=>{ brief[name].push(Object.fromEntries(field.fields.map(child=>[child.key,empty(child)])));changed();renderStep(current);container.querySelector('.fb-campaign-collection:last-child input')?.focus(); });group.append(add);
                }
                container.append(group);
            } else {
                container.append(input({...field,key:name},brief[name],value=>{brief[name]=value;}));
            }
        }
        if(key==='communication') {const creative=el('div',undefined,'fb-span-full');creative.dataset.campaignCreative='';container.append(creative);renderCreative();}
        if (key==='objectives') {
            const group=el('div',undefined,'fb-span-full');
            group.append(el('p',label('analysis_help'),'text-muted'));
            const analyze=el('button',label('analyze'),'btn btn-outline-primary');analyze.type='button';
            analyze.addEventListener('click',async()=>{
                if(busy)return;
                busy=true;errorNode.hidden=true;
                const frozen=[...form.querySelectorAll('input,select,textarea,button')];const disabled=frozen.map(node=>node.disabled);frozen.forEach(node=>node.disabled=true);
                const payload=new FormData();payload.set('_csrf',form.elements._csrf.value);payload.set('brief_json',JSON.stringify(brief));
                try {
                    const response=await fetch(config.base+'/analysis',{method:'POST',body:payload,headers:{Accept:'application/json'},credentials:'same-origin',redirect:'error'});
                    const result=await response.json();
                    if(!response.ok || !result.success)throw new Error(tr[result.error] || tr.error);
                    analysisResult=result.data;renderStep(current);
                }catch(error){fail(Object.values(tr).includes(error.message)?error.message:tr.error);}
                finally{frozen.forEach((node,i)=>node.disabled=disabled[i]);busy=false;}
            });group.append(analyze);
            if(analysisResult) {
                const responsive=el('div',undefined,'table-responsive mt-3');const table=el('table',undefined,'table');responsive.append(table);
                const head=el('tr');['shop_id','product_id','pieces','previous','suggested_target'].forEach(k=>head.append(el('th',label(k))));table.append(head);
                analysisResult.rows.forEach(row=>{
                    const previous=analysisResult.previous.find(p=>String(p.shop_id)===String(row.shop_id)&&String(p.product_id)===String(row.product_id));
                    const line=el('tr');[choiceLabel({reference:'shops'},row.shop_id),choiceLabel({reference:'products'},row.product_id),row.pieces,previous?.pieces ?? '—',row.suggested_target].forEach(value=>line.append(el('td',String(value))));table.append(line);
                });group.append(responsive);
                const apply=el('button',label('apply_targets'),'btn btn-outline-primary');apply.type='button';apply.disabled=!analysisResult.suggestions.length;
                apply.addEventListener('click',()=>{brief.shop_item_targets=structuredClone(analysisResult.suggestions);deriveTargets();changed();renderStep(current);});group.append(apply);
            }
            container.prepend(group);
        }
        if (key==='review') {
            const review=steps[index].querySelector('[data-wizard-review]');
            renderBrief(review);
            const header=el('dl',undefined,'fb-campaign-facts');
            for (const name of ['name','description','client_target','starts_on','ends_on']) {
                const control=form.elements.namedItem(name);const text=control instanceof HTMLSelectElement?control.selectedOptions[0].textContent:control.value;
                const dd=el('dd',text || '—');dd.dataset.reviewField=name;header.append(el('dt',tr[name==='client_target'?'target':name]),dd);
            }
            review.prepend(header);
        }
    }
    function show(index,focus=false) {
        renderStep(index);activate(index,focus);
    }
    function activate(index,focus=false) {
        current=index;
        steps.forEach((step,i)=>{step.hidden=i!==index;});
        navigation.forEach((button,i)=>{button.setAttribute('aria-current',i===index?'step':'false');button.closest('li').classList.toggle('is-on',i===index);});
        previous.hidden=index===0;next.hidden=index===steps.length-1;save.hidden=index!==steps.length-1;
        if (focus) steps[index].querySelector('h2').focus();
    }
    function fail(message) { errorNode.textContent=message;errorNode.hidden=false;errorNode.focus(); }
    function validate(index,required) {
        renderStep(index);
        const controls=[...steps[index].querySelectorAll('input,select,textarea')];
        controls.forEach(control=>{ if(control.dataset.required)control.required=required && control.dataset.required==='1'; });
        const invalid=controls.find(control=>!control.checkValidity());
        if(invalid) { activate(index);invalid.reportValidity();return false; }
        const key=definition.steps[index];
        if(key==='pricing') {
            for(const item of brief.offer_items) {
                const margin=item.margin_pct==='' || item.margin_pct===null || item.margin_pct===undefined?brief.margin_pct_default:item.margin_pct;
                if(item.mechanic_type==='PERCENT' && item.discount_pct!=='' && item.discount_pct!==null && margin!=='' && margin!==null && Number(item.discount_pct)>=Number(margin)) {
                    activate(index);fail((item.label || '')+': '+label('margin_error'));return false;
                }
                if(required) {
                    const needed=({PERCENT:['discount_pct'],CROSSED_PRICE:['fixed_price'],BUNDLE_FIXED:['fixed_price'],BUY_X_GET_Y:['buy_qty','get_qty']})[item.mechanic_type] || [];
                    if(needed.some(name=>item[name]==='' || item[name]===null || item[name]===undefined)) {activate(index);fail(label('promotion_values'));return false;}
                }
            }
        }
        if(key==='communication' && required) {
            if(brief.image_url && !brief.formats.length) {activate(index);fail(label('choose_format'));return false;}
            if(brief.pos_survey_enabled && (!brief.pos_questions.length || brief.pos_questions.some(q=>q.answer_type==='choice' && String(q.options || '').split('\n').filter(value=>value.trim()).length<2))) {activate(index);fail(label('question_options'));return false;}
        }
        return true;
    }
    function validateHeader(publishing) {
        const start=form.elements.starts_on, end=form.elements.ends_on;
        start.required=publishing;end.required=publishing;end.min=start.value;
        const invalid=['name','description','starts_on','ends_on'].map(name=>form.elements[name]).find(input=>!input.checkValidity());
        if(invalid) {show(0);invalid.reportValidity();return false;}return true;
    }
    async function persist(destination,final=false,exit=false) {
        if(busy)return false;
        deriveTargets();
        const status=final?form.elements.status.value:initialStatus;
        if(!validateHeader(status!=='draft'))return false;
        if(final && status!=='draft') for(let i=0;i<steps.length;i++)if(!validate(i,true))return false;
        errorNode.hidden=true;busy=true;
        // Freeze editable controls before awaiting: late typing must never be reported as saved.
        const controls=[...form.querySelectorAll('input,select,textarea,button')];
        const disabled=controls.map(control=>control.disabled);
        brief.draft_step=definition.steps[destination];
        form.elements.brief_json.value=JSON.stringify(brief);
        const payload=new FormData(form);payload.set('status',status);if(final)payload.set('_finalize','1');
        controls.forEach(control=>control.disabled=true);statusNode.textContent=label('saving');
        try {
            const response=await fetch(form.action,{method:'POST',body:payload,headers:{Accept:'application/json'},credentials:'same-origin',redirect:'error'});
            const result=await response.json();
            if(!response.ok || !result.success || !Number.isInteger(Number(result.data?.id)) || Number(result.data?.id)<=0 || !Number.isInteger(Number(result.data?.version)) || Number(result.data?.version)<=0) throw new Error(tr[result.error] || tr.error);
            form.elements.id.value=result.data.id;form.elements.version.value=result.data.version;
            dirty=false;history.replaceState(null,'',config.base+'/'+result.data.id+'/edit');statusNode.textContent=label('saved');
            if(exit || final) {location.assign(config.base+'/'+result.data.id);return true;}
            return true;
        } catch(error) {statusNode.textContent='';fail(error.message===tr.conflict?tr.conflict:(Object.values(tr).includes(error.message)?error.message:tr.error));return false;}
        finally {controls.forEach((control,i)=>control.disabled=disabled[i]);busy=false;}
    }
    next.addEventListener('click',async()=>{if(validate(current,true) && await persist(current+1))show(current+1,true);});
    previous.addEventListener('click',()=>show(Math.max(0,current-1),true));
    navigation.forEach((button,index)=>button.addEventListener('click',async()=>{
        if(busy)return;
        if(index>current) { for(let i=current;i<index;i++)if(!validate(i,true))return;if(!await persist(index))return; }
        show(index,true);
    }));
    leave.addEventListener('click',()=>persist(current,false,true));
    form.addEventListener('submit',event=>{event.preventDefault();persist(current,true,true);});
    form.addEventListener('input',()=>{changed();renderCreative();});
    form.addEventListener('change',renderCreative);
    form.elements.client_target.addEventListener('change',()=>{if(form.elements.client_target.value==='b2c'){brief.lead_keys=[];brief.create_crm_leads=false;}});
    window.addEventListener('beforeunload',event=>{if(dirty || busy){event.preventDefault();event.returnValue='';}});
    [next,save,leave].forEach(button=>button.disabled=false);
    show(current);
})();
