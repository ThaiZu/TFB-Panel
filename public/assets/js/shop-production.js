(() => {
    'use strict';
    const bootstrap = document.getElementById('sp-bootstrap');
    if (!bootstrap) return;
    const seed = JSON.parse(bootstrap.textContent), t = seed.translations, states = {};
    const clone = value => JSON.parse(JSON.stringify(value));
    const el = (tag, text) => { const node = document.createElement(tag); if (text !== undefined) node.textContent = text; return node; };
    const number = (min, max, nullable = false) => ({type:'integer', min, max, nullable});
    const text = (nullable = false) => ({type:'text', nullable});
    const decimal = (max) => ({type:'decimal', max});
    const nativeTime = (endOfDay = false) => ({type:'time', native:true, endOfDay});
    const controlDecimal = value => typeof value==='string' && /^-?\d+\.\d+$/.test(value) ? value.replace(/(\.\d*?[1-9])0+$/,'$1').replace(/\.0+$/,'') : value;
    const choice = options => ({type:'choice', options});
    const multi = options => ({type:'multi', options});
    const list = (fields, empty, max, nullable = false, fixed = false) => ({type:'list', fields, empty, max, nullable, fixed});
    const option = (value, label) => [value, label];
    const weekdays = () => Array.from({length:7}, (_, i) => option(i + 1, t['day_' + (i + 1)]));
    const catalog = (kind, key) => () => seed.settings.catalog[kind].map(row => option(row[key], `${row.name} (#${row[key]})${row.is_active === false ? ' — ' + t.inactive : ''}${row.supported === false ? ' — ' + t.unsupported : ''}`));
    const cycleOptions = () => states.settings.config.cycles.map(row => option(row.key, `${row.name} (${row.start})`));
    const resourceOptions = kind => () => states.resources.config[kind].map(row => option(row.key, `${row.name} (${row.key})`));
    // Cycle keys are stable internal identifiers.  They bind saved plans, receipts and
    // category allocations, so operators must not be able to rename them.
    const nextCycleKey = () => {
        const used = new Set((states.settings?.config.cycles || []).map(cycle => cycle.key));
        let index = 1;
        while (used.has(`c${index}`)) index++;
        return `c${index}`;
    };
    const phase = choice(() => ['before','after'].map(key => option(key, t[key])));
    const step = {key:text(), name:text(), phase, duration_seconds:number(0,36000), duration_basis:choice(() => ['unit','tray','batch'].map(key => option(key,t[key]))), operator_keys:multi(resourceOptions('operators'))};
    const steps = list(step, () => ({key:'',name:'',phase:'before',duration_seconds:0,duration_basis:'batch',operator_keys:[]}), 8, true);
    const resourceOverride = id => ({[id]:choice(catalog(id === 'id_product' ? 'products' : 'categories',id)), oven_keys:multi(resourceOptions('ovens')), temperature_c:number(50,300,true), bake_minutes:number(1,240,true), pieces_per_tray:number(1,100000,true), steps});
    const newOverride = id => ({[id]:null,oven_keys:[],temperature_c:null,bake_minutes:null,pieces_per_tray:null,steps:null});
    const schema = {
        settings:{
            // key and id_sales_daypart remain in the saved DTO for compatibility.
            // A production cycle is configured independently from a sales daypart.
            cycles:list({name:text(),start:nativeTime(),end:nativeTime(true),share_pct:decimal(100)}, () => ({key:nextCycleKey(),name:'',start:'',end:'',share_pct:'0.0000',id_sales_daypart:null}), 6),
            weekdays:list({weekday:choice(weekdays),cycle_count:number(1,6),first_cycle_min_pct:decimal(100)}, () => ({}),7,false,true),
            rules:{type:'object',fields:{history_weeks:number(1,12),j7_weight_pct:decimal(100),safety_pct:decimal(50),min_trays:number(0,10),recook_threshold_pct:decimal(100),overproduction_threshold_pct:decimal(400),ready_advance_minutes:number(0,180),include_pos_orders:{type:'boolean'},include_webshop_orders:{type:'boolean'},adjust_j7:{type:'boolean'},shortage_mode:choice(() => ['production','stock'].map(key => option(key,t[key]))) }},
            categories:list({id_category:choice(catalog('categories','id_category')),cycle_keys:multi(cycleOptions),shares:list({cycle_key:choice(cycleOptions),share_pct:decimal(100)}, () => ({cycle_key:'',share_pct:'0.0000'}),6,true),prepare_previous_day:{type:'boolean'},allow_carryover:{type:'boolean'}}, () => ({id_category:null,cycle_keys:[],shares:null,prepare_previous_day:false,allow_carryover:false}),2000),
            products:list({id_product:choice(catalog('products','id_product')),required_weekdays:multi(weekdays),required_min:decimal(99999999),sell_until:{type:'time',nullable:true}}, () => ({id_product:null,required_weekdays:[],required_min:'0.0000',sell_until:null}),2000),
            history_days:list({date:{type:'date'},status:choice(() => ['open','closed','missing'].map(key => option(key,t[key]))),reason:text()}, () => ({date:'',status:'missing',reason:''}),1000)
        },
        resources:{
            ovens:list({key:text(),name:text(),capacity_trays:number(1,100000),heat_minutes:number(0,120),change_minutes:number(0,120),available_from:{type:'time'},available_until:{type:'time'}}, () => ({key:'',name:'',capacity_trays:1,heat_minutes:0,change_minutes:0,available_from:'',available_until:''}),6),
            operators:list({key:text(),name:text(),available_from:{type:'time'},available_until:{type:'time'}}, () => ({key:'',name:'',available_from:'',available_until:''}),12),
            categories:list(resourceOverride('id_category'), () => newOverride('id_category'),2000),
            products:list(resourceOverride('id_product'), () => newOverride('id_product'),2000)
        }
    };
    const storageWarning = () => { document.querySelector('[data-storage-warning]').hidden = false; };
    function remember(state) {
        try { sessionStorage.setItem(state.storageKey, JSON.stringify({config:state.config,revision:state.revision,pending:state.pending,dirty:state.dirty,conflict:state.conflict})); }
        catch (_) { storageWarning(); }
    }
    function notice(state, key, error = false) {
        const node = state.form.querySelector('[data-notice]'); node.textContent = t[key]; node.classList.toggle('sp-error', error);
    }
    function invalidCategoryRules(state) {
        if (state.section !== 'settings') return [];
        const available = new Set(seed.settings.catalog.categories.map(category => category.id_category));
        const names = new Map([...seed.settings.catalog.categories,...(seed.settings.catalog.configured_categories || [])].map(category => [category.id_category,category.name]));
        return state.config.categories.map((rule,index) => ({rule,index,id:rule?.id_category,name:names.get(rule?.id_category) || null}))
            .filter(entry => !Number.isInteger(entry.id) || entry.id < 1 || !available.has(entry.id));
    }
    function invalidProductRules(state) {
        if (state.section !== 'settings') return [];
        const products = new Map(seed.settings.catalog.products.map(product => [product.id_product,product]));
        const names = new Map([...seed.settings.catalog.products,...(seed.settings.catalog.configured_products || [])].map(product => [product.id_product,product.name]));
        return state.config.products.map((rule,index) => ({rule,index,id:rule?.id_product,product:products.get(rule?.id_product) || null,name:names.get(rule?.id_product) || null}))
            .filter(entry => !Number.isInteger(entry.id) || entry.id < 1 || entry.product===null || !eligibleProduct(entry.product));
    }
    function validationNotice(state, errors) {
        const entries=Object.entries(errors || {}).filter(([field,message]) => typeof field==='string' && typeof message==='string');
        if (!entries.length) { notice(state,'invalid',true); return; }
        const [field,message]=entries[0];
        const unavailableCategory=field==='id_category' ? /^Unknown category: ([1-9][0-9]*)$/.exec(message) : null;
        const invalidCategories=field==='id_category' ? invalidCategoryRules(state) : [];
        const staleCategoryIds=unavailableCategory ? [Number(unavailableCategory[1])] : invalidCategories.map(entry=>entry.id).filter(Number.isInteger);
        const invalidProducts=field==='id_product' ? invalidProductRules(state) : [];
        let detail;
        if (field==='cycles' && message==='Shares must total 100') detail=t.validation_cycle_shares;
        else if (field==='cycles' && message==='Overlapping or unordered intervals') detail=t.validation_cycle_order;
        else if (field==='shares') detail=t.validation_category_shares;
        else if (staleCategoryIds.length===1) detail=t.validation_unknown_category.replace('{id}',String(staleCategoryIds[0]));
        else if (staleCategoryIds.length>1) detail=t.validation_unknown_categories.replace('{ids}',staleCategoryIds.join(', '));
        else if (field==='id_category') detail=invalidCategories.length ? t.validation_invalid_category_rows : t.validation_invalid_category;
        else if (field==='id_product') detail=invalidProducts.length ? t.validation_invalid_product_rows : t.validation_invalid_product;
        else detail=t.validation_field.replace('{field}',t[field] || field);
        const node=state.form.querySelector('[data-notice]'); node.replaceChildren(detail); node.classList.add('sp-error');
    }
    function changed(state) { state.dirty = true; remember(state); notice(state,'unsaved'); }
    function optionsFor(input, descriptor, value) {
        const available = descriptor.options();
        if (descriptor.type === 'choice' && (descriptor.nullable || value === null || value === '')) available.unshift(option('',t.choose));
        const selected = descriptor.type === 'multi' ? value : [value];
        for (const original of selected) if (original !== null && original !== '' && !available.some(([v]) => v === original)) available.push(option(original, `${t.unavailable_reference}: ${original}`));
        for (const [v, label] of available) { const item = el('option',label); item.value = String(v); item.selected = selected.includes(v); item.dataset.kind = typeof v; input.append(item); }
    }
    function fields(container, definitions, object, state, path) {
        for (const [key, descriptor] of Object.entries(definitions)) {
            // These settings are rendered by their dedicated, BO-like cards below.
            if (path === 'settings' && key === 'rules') continue;
            if (path === 'settings' && key === 'categories') { categoryRules(container,state); continue; }
            if (path === 'settings' && key === 'products') { productRules(container,state); continue; }
            const currentPath = `${path}.${key}`;
            if (descriptor.type === 'object') {
                const section = el('section'); section.append(el('h3',t[key])); const grid = el('div'); grid.className = 'sp-fields';
                fields(grid,descriptor.fields,object[key],state,currentPath); section.append(grid); container.append(section); continue;
            }
            if (descriptor.type === 'list') { collection(container,descriptor,object,key,state,currentPath); continue; }
            const label = el('label'); label.append(el('span',t[key]));
            const isSelect = ['choice','multi'].includes(descriptor.type), input = el(isSelect ? 'select' : 'input');
            input.dataset.field = currentPath; input.name = currentPath;
            if (isSelect) { input.multiple = descriptor.type === 'multi'; optionsFor(input,descriptor,object[key]); }
            else if (descriptor.type === 'boolean') { input.type = 'checkbox'; input.checked = object[key]; }
            else {
                input.type = descriptor.type === 'date' ? 'date' : descriptor.type === 'time' && descriptor.native ? 'time' : 'text';
                const value = object[key] ?? '';
                input.value = descriptor.type === 'decimal' ? controlDecimal(value) : (descriptor.type === 'time' && descriptor.native && descriptor.endOfDay && value === '24:00' ? '00:00' : value);
                if (['integer','decimal'].includes(descriptor.type)) input.inputMode = descriptor.type === 'integer' ? 'numeric' : 'decimal';
                if (descriptor.type === 'time' && !descriptor.native) input.placeholder = 'HH:MM';
                if (descriptor.nullable) input.placeholder = t.inherit;
            }
            input.addEventListener(isSelect || descriptor.type === 'boolean' ? 'change' : 'input', () => {
                if (descriptor.type === 'boolean') object[key] = input.checked;
                else if (isSelect) {
                    const values = [...input.selectedOptions].map(item => item.dataset.kind === 'number' ? Number(item.value) : item.value);
                    object[key] = descriptor.type === 'multi' ? values : (values[0] === '' ? null : values[0]);
                } else if (input.value === '' && descriptor.nullable) object[key] = null;
                else if (descriptor.type === 'integer' && /^\d+$/.test(input.value) && Number.isSafeInteger(Number(input.value))) object[key] = Number(input.value);
                else if (descriptor.type === 'time' && descriptor.native && descriptor.endOfDay && input.value === '00:00') object[key] = '24:00';
                else object[key] = input.value; // Exact decimal strings; API is the business validator.
                changed(state);
                if (currentPath.startsWith('settings.cycles.')) { refreshCycleWindows(state); refreshCycleShare(state); }
            });
            // References are refreshed on focus after a cycle/resource key is edited in another row.
            if (isSelect) input.addEventListener('focus', () => { input.replaceChildren(); optionsFor(input,descriptor,object[key]); });
            label.append(input); container.append(label);
        }
    }
    function cycleWindows(state, count) {
        const cycles=state.config.cycles.slice(0,Math.min(count,state.config.cycles.length));
        return cycles.length ? cycles.map(cycle => `${cycle.name} ${cycle.start}`).join(' · ') : t.no_cycles_configured;
    }
    function refreshCycleWindows(state) {
        state.config.weekdays.forEach((row,index) => {
            const output=state.form.querySelector(`[data-cycle-windows="settings.weekdays.${index}"]`);
            if (output) output.textContent=cycleWindows(state,row.cycle_count);
        });
    }
    function refreshCycleShare(state) {
        const output=state.form.querySelector('[data-cycle-share-total]');
        if (!output) return;
        const total=state.config.cycles.reduce((sum,cycle) => {
            const share=Number(cycle.share_pct);
            return Number.isFinite(share) ? sum+share : sum;
        },0);
        state.cycleShareExceeded=total>100;
        output.textContent=`${t.cycle_share_total}: ${controlDecimal(String(total))}% / 100%`;
        output.classList.toggle('sp-error',state.cycleShareExceeded);
        output.setAttribute('role',state.cycleShareExceeded ? 'alert' : 'status');
        if (state.cycleShareExceeded) output.textContent+=` — ${t.cycle_share_exceeded}`;
        lock(state);
    }
    function weekdayRules(container, object, key, state, path) {
        const section=el('section'); section.className='sp-collection sp-weekday-rules'; section.append(el('h3',t[key]));
        section.append(el('p',t.weekday_cycles_help));
        const header=el('div'); header.className='sp-weekday-rule sp-weekday-rule--header';
        for (const label of ['weekday','cycle_count','first_cycle_min_pct','selected_cycle_windows']) header.append(el('span',t[label]));
        section.append(header);
        object[key].forEach((row,index) => {
            const rule=el('div'); rule.className='sp-weekday-rule';
            rule.append(el('strong',t['day_'+row.weekday]));
            const countLabel=el('label'); countLabel.append(el('span',t.cycle_count));
            const count=el('select'); count.dataset.field=`${path}.${index}.cycle_count`;
            if (!state.config.cycles.length) { count.disabled=true; count.append(new Option(t.no_cycles_configured,'')); }
            else for (let value=1;value<=state.config.cycles.length;value++) count.append(new Option(String(value),String(value),false,value===row.cycle_count));
            count.addEventListener('change',() => { row.cycle_count=Number(count.value); windows.textContent=cycleWindows(state,row.cycle_count); changed(state); });
            countLabel.append(count); rule.append(countLabel);
            const minimumLabel=el('label'); minimumLabel.append(el('span',t.first_cycle_min_pct));
            const minimum=el('input'); minimum.type='text'; minimum.inputMode='decimal'; minimum.dataset.field=`${path}.${index}.first_cycle_min_pct`; minimum.value=controlDecimal(row.first_cycle_min_pct);
            minimum.addEventListener('input',() => { row.first_cycle_min_pct=minimum.value; changed(state); });
            minimumLabel.append(minimum); rule.append(minimumLabel);
            const windows=el('output',cycleWindows(state,row.cycle_count)); windows.dataset.cycleWindows=`${path}.${index}`; windows.setAttribute('aria-live','polite'); rule.append(windows);
            section.append(rule);
        });
        container.append(section);
    }
    function cycleGeneralRules(section, state) {
        const group=el('div'); group.className='sp-cycle-general-rules'; group.append(el('h4',t.rules));
        const grid=el('div'); grid.className='sp-fields';
        fields(grid,schema.settings.rules.fields,state.config.rules,state,'settings.rules');
        group.append(grid); section.append(group);
    }
    function defaultCategoryRule(state, id) {
        return {id_category:id,cycle_keys:state.config.cycles.map(cycle=>cycle.key),shares:null,prepare_previous_day:false,allow_carryover:false};
    }
    function categoryRule(state, id, create = false) {
        let rule=state.config.categories.find(row=>row.id_category===id);
        if (!rule && create) { rule=defaultCategoryRule(state,id); state.config.categories.push(rule); }
        return rule || defaultCategoryRule(state,id);
    }
    function categoryTotal(rule, cycles) {
        const values=rule.shares === null ? rule.cycle_keys.map(key=>cycles.find(cycle=>cycle.key===key)?.share_pct ?? '0') : rule.shares.map(share=>share.share_pct);
        return values.reduce((sum,value)=>Number.isFinite(Number(value)) ? sum+Number(value) : sum,0);
    }
    function categoryCycleShare(rule, key) { return rule.shares === null ? '' : (rule.shares.find(share=>share.cycle_key===key)?.share_pct ?? ''); }
    function categoryShareInput(state, id, key, input) {
        const rule=categoryRule(state,id,true);
        if (rule.shares === null) rule.shares=rule.cycle_keys.map(cycleKey=>({cycle_key:cycleKey,share_pct:state.config.cycles.find(cycle=>cycle.key===cycleKey)?.share_pct ?? '0.0000'}));
        let share=rule.shares.find(entry=>entry.cycle_key===key);
        if (!share) { share={cycle_key:key,share_pct:'0.0000'}; rule.shares.push(share); }
        share.share_pct=input.value === '' ? '0.0000' : input.value;
        rule.shares=rule.shares.filter(entry=>Number(entry.share_pct)>0);
        rule.cycle_keys=rule.shares.map(entry=>entry.cycle_key);
        const total=input.closest('tr')?.querySelector('[data-category-total]');
        if (total) total.textContent=`${controlDecimal(String(categoryTotal(rule,state.config.cycles)))}%`;
        changed(state);
    }
    function categoryRules(container, state) {
        const section=el('section'); section.className='sp-collection sp-category-rules'; section.append(el('h3',t.categories)); section.append(el('p',t.category_cycles_help));
        const invalid=invalidCategoryRules(state);
        if (invalid.length) {
            const recovery=el('div'); recovery.className='sp-category-invalid'; recovery.append(el('strong',t.invalid_categories));
            recovery.append(el('p',t.invalid_categories_help));
            invalid.forEach(entry=>{
                const row=el('div'); row.className='sp-category-invalid-row'; row.dataset.invalidCategoryRule=String(entry.index);
                const label=entry.name!==null
                    ? t.invalid_category_name.replace('{name}',entry.name)
                    : t.invalid_category_missing_id.replace('{position}',String(entry.index+1));
                const remove=el('button',t.invalid_category_remove); remove.type='button'; remove.dataset.invalidCategoryRemove=String(entry.index);
                remove.addEventListener('click',()=>{ state.config.categories.splice(entry.index,1); changed(state); render(state); });
                row.append(el('span',label),remove); recovery.append(row);
            });
            section.append(recovery);
        }
        const scroll=el('div'); scroll.className='sp-table-scroll'; const table=el('table'), head=el('thead'), headRow=el('tr'); headRow.append(el('th',t.id_category));
        state.config.cycles.forEach((cycle,index)=>{ const cell=el('th'); cell.className='sp-category-cycle-heading'; cell.append(el('span',String(index+1)),el('small',`${cycle.name} %`)); headRow.append(cell); });
        for (const key of ['category_total','prepare_previous_day','allow_carryover']) headRow.append(el('th',t[key]));
        head.append(headRow); table.append(head); const body=el('tbody');
        const categories=[...seed.settings.catalog.categories].sort((a,b)=>a.name.localeCompare(b.name));
        categories.forEach(category=>{
            const rule=categoryRule(state,category.id_category), row=el('tr'); row.dataset.categoryRule=String(category.id_category); const name=el('td',category.name); name.className='sp-category-name'; row.append(name);
            state.config.cycles.forEach(cycle=>{
                const cell=el('td'); cell.className='sp-category-share'; const input=el('input'); input.type='text'; input.inputMode='decimal'; input.dataset.categoryCycle=`${category.id_category}:${cycle.key}`; input.value=controlDecimal(categoryCycleShare(rule,cycle.key));
                if (rule.shares===null && rule.cycle_keys.includes(cycle.key)) input.placeholder=controlDecimal(cycle.share_pct);
                input.setAttribute('aria-label',`${category.name}: ${cycle.name}`); input.addEventListener('input',()=>categoryShareInput(state,category.id_category,cycle.key,input)); input.addEventListener('change',()=>render(state)); cell.append(input); row.append(cell);
            });
            const total=el('td',`${controlDecimal(String(categoryTotal(rule,state.config.cycles)))}%`); total.dataset.categoryTotal=String(category.id_category); total.className='sp-category-total';
            if (rule.shares!==null) { const reset=el('button',t.category_use_cycle_shares); reset.type='button'; reset.dataset.categoryReset=String(category.id_category); reset.addEventListener('click',()=>{ categoryRule(state,category.id_category,true).shares=null; changed(state); render(state); }); total.append(el('br'),reset); }
            row.append(total);
            for (const [field,label] of [['prepare_previous_day',t.prepare_previous_day],['allow_carryover',t.allow_carryover]]) { const box=el('input'); box.type='checkbox'; box.checked=rule[field]===true; box.dataset.categoryField=`${category.id_category}:${field}`; box.setAttribute('aria-label',`${category.name}: ${label}`); box.addEventListener('change',()=>{ categoryRule(state,category.id_category,true)[field]=box.checked; changed(state); }); const cell=el('td'); cell.className='sp-category-check'; cell.append(box); row.append(cell); }
            body.append(row);
        });
        if (categories.length===0) { const row=el('tr'), cell=el('td',t.empty_day); cell.colSpan=state.config.cycles.length+4; row.append(cell); body.append(row); }
        table.append(body); scroll.append(table); section.append(scroll); container.append(section);
    }
    function ensureAllCategoryRules(state) {
        if (state.section !== 'settings') return;
        for (const category of seed.settings.catalog.categories) categoryRule(state,category.id_category,true);
    }
    function defaultProductRule(id) { return {id_product:id,required_weekdays:[],required_min:'2.0000',sell_until:null}; }
    function productRule(state, id, create = false) {
        let rule=state.config.products.find(row=>row.id_product===id);
        if (!rule && create) { rule=defaultProductRule(id); state.config.products.push(rule); }
        return rule || defaultProductRule(id);
    }
    function pruneProductRule(state, id) {
        const index=state.config.products.findIndex(row=>row.id_product===id);
        if (index<0) return;
        const rule=state.config.products[index];
        if (rule.required_weekdays.length===0 && rule.sell_until===null) state.config.products.splice(index,1);
    }
    function eligibleProduct(product) {
        return product.is_active === true && product.supported === true && product.production_planning_enabled !== false && product.is_personalization_addon !== true;
    }
    function periodDate(value, recurring) {
        if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return '';
        return recurring ? value.slice(5).split('-').reverse().join('.') : value.split('-').reverse().join('.');
    }
    function shopDate() {
        try {
            const values=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:seed.settings.timezone,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).filter(part=>part.type!=='literal').map(part=>[part.type,part.value]));
            return `${values.year}-${values.month}-${values.day}`;
        } catch (_) { return new Date().toISOString().slice(0,10); }
    }
    function periodCurrent(period) {
        if (!period?.start_date || !period?.end_date) return false;
        const today=shopDate(), monthDay=today.slice(5);
        if (period.is_recurring) {
            const start=period.start_date.slice(5), end=period.end_date.slice(5);
            return start<=end ? monthDay>=start && monthDay<=end : monthDay>=start || monthDay<=end;
        }
        return today>=period.start_date && today<=period.end_date;
    }
    function periodLabel(period) {
        const dates=[periodDate(period.start_date,period.is_recurring),periodDate(period.end_date,period.is_recurring)].filter(Boolean).join(' – ');
        return `${period.name || t.availability_period} · ${dates}${period.is_recurring ? ' ↻' : ''}`;
    }
    function catalogPeriods() {
        const periods=new Map();
        for (const product of seed.settings.catalog.products) for (const period of product.availability_periods || []) if (Number.isInteger(period.id)) periods.set(period.id,period);
        return [...periods.values()].sort((a,b)=>`${a.start_date || '9999-12-31'}\u0000${a.end_date || '9999-12-31'}\u0000${a.name || ''}\u0000${a.id}`.localeCompare(`${b.start_date || '9999-12-31'}\u0000${b.end_date || '9999-12-31'}\u0000${b.name || ''}\u0000${b.id}`));
    }
    const shelfLifeCategories=['SSL','MSL','LSL'];
    function refreshProductRuleRow(state, id, row) {
        const rule=productRule(state,id), required=rule.required_weekdays.length>0;
        const minimum=row.querySelector(`[data-product-field="${id}:required_min"]`);
        if (minimum) minimum.disabled=!required;
        const all=row.querySelector(`[data-product-all="${id}"]`);
        if (all) all.textContent=rule.required_weekdays.length===7 ? t.clear_all_weekdays : t.all_weekdays;
    }
    function refreshProductRule(state, id, row) {
        // Removing the last setting must hide the product when the configured-only filter is on.
        if (state.onlyConfiguredProducts && !state.config.products.some(rule=>rule.id_product===id)) { render(state); return; }
        refreshProductRuleRow(state,id,row);
    }
    function refreshProductSearch(state, input) {
        // Rendering the filter updates the table, but must not drop focus or make
        // the browser scroll back to the beginning of the long settings form.
        const position={left:window.scrollX,top:window.scrollY}, start=input.selectionStart, end=input.selectionEnd;
        state.productFilter=input.value; render(state);
        const restored=state.form.querySelector('[data-product-search]');
        if (!restored) return;
        restored.focus({preventScroll:true});
        if (start!==null && end!==null) restored.setSelectionRange(start,end);
        const restore=()=>window.scrollTo(position.left,position.top);
        restore(); requestAnimationFrame(restore);
    }
    function productRules(container, state) {
        const section=el('section'); section.className='sp-collection sp-product-rules'; section.append(el('h3',t.products)); section.append(el('p',t.products_help));
        const invalid=invalidProductRules(state);
        if (invalid.length) {
            const recovery=el('div'); recovery.className='sp-product-invalid'; recovery.append(el('strong',t.invalid_products));
            recovery.append(el('p',t.invalid_products_help));
            invalid.forEach(entry=>{
                const row=el('div'); row.className='sp-product-invalid-row'; row.dataset.invalidProductRule=String(entry.index);
                const label=entry.name!==null ? t.invalid_product_name.replace('{name}',entry.name) : t.invalid_product_missing_id.replace('{position}',String(entry.index+1));
                const remove=el('button',t.invalid_product_remove); remove.type='button'; remove.dataset.invalidProductRemove=String(entry.index);
                remove.addEventListener('click',()=>{ state.config.products.splice(entry.index,1); changed(state); render(state); });
                row.append(el('span',label),remove); recovery.append(row);
            });
            section.append(recovery);
        }
        const controls=el('div'); controls.className='sp-product-controls';
        const searchLabel=el('label'); searchLabel.append(el('span',t.product_search)); const search=el('input'); search.type='search'; search.dataset.productSearch=''; search.value=state.productFilter || ''; search.addEventListener('input',()=>refreshProductSearch(state,search)); searchLabel.append(search); controls.append(searchLabel);
        const configuredLabel=el('label'); configuredLabel.className='sp-product-configured'; const configured=el('input'); configured.type='checkbox'; configured.checked=state.onlyConfiguredProducts === true; configured.addEventListener('change',()=>{ state.onlyConfiguredProducts=configured.checked; render(state); }); configuredLabel.append(configured,el('span',t.only_configured_products)); controls.append(configuredLabel); section.append(controls);
        const periods=catalogPeriods(), selectedPeriods=new Set(state.availabilityPeriodIds), selectedShelfLives=new Set(state.shelfLifeCategories);
        if (periods.length) {
            const periodControls=el('div'); periodControls.className='sp-period-controls'; periodControls.append(el('span',t.availability_periods));
            const all=el('button',t.all_products); all.type='button'; all.className='sp-period-badge'; all.classList.toggle('is-active',selectedPeriods.size===0); all.setAttribute('aria-pressed',String(selectedPeriods.size===0)); all.addEventListener('click',()=>{ state.availabilityPeriodIds=[]; render(state); }); periodControls.append(all);
            for (const period of periods) {
                const button=el('button',periodLabel(period)); button.type='button'; button.className='sp-period-badge'; button.classList.toggle('is-active',selectedPeriods.has(period.id)); button.classList.toggle('is-current',periodCurrent(period)); button.classList.toggle('is-inactive',period.is_active===false); button.setAttribute('aria-pressed',String(selectedPeriods.has(period.id))); button.title=period.description || periodLabel(period); button.addEventListener('click',()=>{ const next=new Set(state.availabilityPeriodIds); if (next.has(period.id)) next.delete(period.id); else next.add(period.id); state.availabilityPeriodIds=[...next]; render(state); }); periodControls.append(button);
            }
            section.append(periodControls);
        }
        const shelfLifeControls=el('div'); shelfLifeControls.className='sp-shelf-life-controls'; shelfLifeControls.append(el('span',t.shelf_life_category));
        const allShelfLives=el('button',t.all_products); allShelfLives.type='button'; allShelfLives.className='sp-period-badge'; allShelfLives.classList.toggle('is-active',selectedShelfLives.size===0); allShelfLives.setAttribute('aria-pressed',String(selectedShelfLives.size===0)); allShelfLives.addEventListener('click',()=>{ state.shelfLifeCategories=[]; render(state); }); shelfLifeControls.append(allShelfLives);
        for (const shelfLife of shelfLifeCategories) {
            const button=el('button',shelfLife); button.type='button'; button.className='sp-period-badge sp-shelf-life-filter'; button.classList.toggle('is-active',selectedShelfLives.has(shelfLife)); button.dataset.shelfLifeFilter=shelfLife; button.setAttribute('aria-pressed',String(selectedShelfLives.has(shelfLife))); button.addEventListener('click',()=>{ const next=new Set(state.shelfLifeCategories); if (next.has(shelfLife)) next.delete(shelfLife); else next.add(shelfLife); state.shelfLifeCategories=[...next]; render(state); }); shelfLifeControls.append(button);
        }
        section.append(shelfLifeControls);
        const configuredIds=new Set(state.config.products.map(row=>row.id_product)); const categoryNames=new Map(seed.settings.catalog.categories.map(category=>[category.id_category,category.name]));
        const filter=(state.productFilter || '').trim().toLocaleLowerCase();
        const products=seed.settings.catalog.products.filter(product=>eligibleProduct(product) || configuredIds.has(product.id_product)).filter(product=>!state.onlyConfiguredProducts || configuredIds.has(product.id_product)).filter(product=>selectedPeriods.size===0 || (product.availability_periods || []).some(period=>selectedPeriods.has(period.id))).filter(product=>selectedShelfLives.size===0 || selectedShelfLives.has(product.shelf_life_category)).filter(product=>!filter || `${product.name} ${categoryNames.get(product.id_category) || ''}`.toLocaleLowerCase().includes(filter)).sort((a,b)=>`${categoryNames.get(a.id_category) || ''}\u0000${a.name}`.localeCompare(`${categoryNames.get(b.id_category) || ''}\u0000${b.name}`));
        const count=el('p',`${products.length} ${t.product_count}`); count.className='sp-product-count'; section.append(count);
        const scroll=el('div'); scroll.className='sp-table-scroll'; const table=el('table'), head=el('thead'), header=el('tr');
        for (const label of [t.id_product,...Array.from({length:7},(_,index)=>t['day_'+(index+1)]),t.all_weekdays,t.required_min,t.sell_until,t.sales_avg_4_weeks,t.sales_year_ago]) header.append(el('th',label));
        head.append(header); table.append(head); const body=el('tbody'); let categoryId=null;
        for (const product of products) {
            if (product.id_category!==categoryId) { categoryId=product.id_category; const group=el('tr'); group.className='sp-product-category'; const cell=el('td',categoryNames.get(categoryId) || t.id_category); cell.colSpan=13; group.append(cell); body.append(group); }
            const rule=productRule(state,product.id_product), row=el('tr'); row.dataset.productRule=String(product.id_product); const name=el('td',product.name); name.className='sp-product-name'; const shelfLife=el('span',shelfLifeCategories.includes(product.shelf_life_category) ? product.shelf_life_category : t.shelf_life_unknown); shelfLife.className='sp-shelf-life-badge'; name.append(shelfLife); row.append(name);
            for (let weekday=1;weekday<=7;weekday++) { const cell=el('td'); cell.className='sp-product-check'; const input=el('input'); input.type='checkbox'; input.checked=rule.required_weekdays.includes(weekday); input.dataset.productWeekday=`${product.id_product}:${weekday}`; input.setAttribute('aria-label',`${product.name}: ${t['day_'+weekday]}`); input.addEventListener('change',()=>{ const target=productRule(state,product.id_product,input.checked); target.required_weekdays=input.checked ? [...new Set([...target.required_weekdays,weekday])].sort((a,b)=>a-b) : target.required_weekdays.filter(value=>value!==weekday); pruneProductRule(state,product.id_product); changed(state); refreshProductRule(state,product.id_product,row); }); cell.append(input); row.append(cell); }
            const allCell=el('td'); allCell.className='sp-product-all'; const all=el('button',rule.required_weekdays.length===7 ? t.clear_all_weekdays : t.all_weekdays); all.type='button'; all.dataset.productAll=String(product.id_product); all.addEventListener('click',()=>{ const target=productRule(state,product.id_product,true); target.required_weekdays=target.required_weekdays.length===7 ? [] : [1,2,3,4,5,6,7]; for (const input of row.querySelectorAll('[data-product-weekday]')) input.checked=target.required_weekdays.includes(Number(input.dataset.productWeekday.split(':')[1])); pruneProductRule(state,product.id_product); changed(state); refreshProductRule(state,product.id_product,row); }); allCell.append(all); row.append(allCell);
            const minimumCell=el('td'); const minimum=el('input'); minimum.type='number'; minimum.min='0'; minimum.step='0.0001'; minimum.inputMode='decimal'; minimum.disabled=rule.required_weekdays.length===0; minimum.value=controlDecimal(rule.required_min); minimum.dataset.productField=`${product.id_product}:required_min`; minimum.setAttribute('aria-label',`${product.name}: ${t.required_min}`); minimum.addEventListener('input',()=>{ productRule(state,product.id_product,true).required_min=minimum.value; changed(state); }); minimumCell.append(minimum); row.append(minimumCell);
            const sellUntilCell=el('td'); const sellUntil=el('input'); sellUntil.type='time'; sellUntil.value=rule.sell_until || ''; sellUntil.dataset.productField=`${product.id_product}:sell_until`; sellUntil.setAttribute('aria-label',`${product.name}: ${t.sell_until}`); sellUntil.addEventListener('change',()=>{ const target=productRule(state,product.id_product,sellUntil.value!==''); if (target) target.sell_until=sellUntil.value==='' ? null : sellUntil.value; pruneProductRule(state,product.id_product); changed(state); refreshProductRule(state,product.id_product,row); }); sellUntilCell.append(sellUntil); row.append(sellUntilCell);
            for (const key of ['sales_avg_4_weeks','sales_year_ago']) { const metric=el('td',controlDecimal(product[key] || '0.0000')); metric.className='sp-product-metric'; row.append(metric); } body.append(row);
        }
        if (products.length===0) { const row=el('tr'),cell=el('td',t.no_products); cell.colSpan=13; row.append(cell); body.append(row); }
        table.append(body); scroll.append(table); section.append(scroll); container.append(section);
    }
    function collection(container, descriptor, object, key, state, path) {
        if (path==='settings.weekdays') { weekdayRules(container,object,key,state,path); return; }
        const section = el('section'); section.className = 'sp-collection';
        if (path==='settings.cycles') section.classList.add('sp-cycle-rules');
        section.append(el('h3',t[key]));
        if (path==='settings.cycles') { const total=el('p'); total.className='sp-cycle-share-total'; total.dataset.cycleShareTotal=''; section.append(total); }
        if (descriptor.nullable) {
            const label = el('label'), inherit = el('input'); inherit.type = 'checkbox'; inherit.checked = object[key] === null; inherit.dataset.inherit = path;
            label.append(el('span',t.inherit),inherit); section.append(label);
            inherit.addEventListener('change', () => { object[key] = inherit.checked ? null : []; changed(state); render(state); });
            section.append(el('p',t[key === 'steps' ? 'steps_help' : 'shares_help']));
        }
        if (object[key] !== null) {
            object[key].forEach((row,index) => {
                const box = el('div'); box.className = 'sp-row'; const grid = el('div'); grid.className = 'sp-fields';
                fields(grid,descriptor.fields,row,state,`${path}.${index}`); box.append(grid);
                if (!descriptor.fixed) {
                    const isCycle = path === 'settings.cycles', remove = el('button',isCycle ? '×' : t.remove);
                    remove.type = 'button'; remove.dataset.remove = `${path}.${index}`;
                    if (isCycle) { remove.className = 'sp-cycle-remove'; remove.setAttribute('aria-label',t.remove); remove.title = t.remove; }
                    remove.addEventListener('click', () => { object[key].splice(index,1); changed(state); render(state); }); box.append(remove);
                }
                section.append(box);
            });
            if (!descriptor.fixed) { const add = el('button',t.add); add.type = 'button'; add.dataset.add = path; add.disabled = object[key].length >= descriptor.max; add.addEventListener('click', () => { object[key].push(descriptor.empty()); changed(state); render(state); }); section.append(add); }
        }
        if (path==='settings.cycles') cycleGeneralRules(section,state);
        container.append(section);
    }
    function render(state) {
        const content = state.form.querySelector('[data-fields]'); content.replaceChildren();
        fields(content,schema[state.section],state.config,state,state.section);
        state.form.querySelector('[data-revision]').textContent = String(state.revision);
        lock(state);
        if (state.section==='settings') refreshCycleShare(state);
    }
    function lock(state) {
        state.form.querySelector('[data-editor]').disabled = !!state.pending || state.busy;
        state.form.querySelector('[data-save]').disabled = !!state.pending || state.busy || state.conflict || state.cycleShareExceeded === true;
        state.form.querySelector('[data-retry]').hidden = !state.pending;
        state.form.querySelector('[data-retry]').disabled = state.busy;
        state.form.querySelector('[data-rebase]').hidden = !state.conflict;
        state.form.querySelector('[data-rebase]').disabled = state.busy;
    }
    function validAggregate(data, state) {
        return data && data.shop_id === seed.settings.shop_id && Number.isInteger(data.revision) && data.revision >= 0 && data.schema_version === 1
            && typeof data.persisted === 'boolean' && shape(schema[state.section],data.config) && Array.isArray(data.warnings);
    }
    function validHistoryDay(day) {
        if (!day || typeof day.date!=='string' || !/^\d{4}-\d{2}-\d{2}$/.test(day.date)
            || !['open','closed','missing'].includes(day.status) || typeof day.reason!=='string' || !day.reason.trim() || day.reason.length>500 || /[\x00-\x1f]/.test(day.reason)) return false;
        const parsed=new Date(`${day.date}T00:00:00Z`);
        return !Number.isNaN(parsed.getTime()) && parsed.toISOString().slice(0,10)===day.date;
    }
    function discardInvalidHiddenHistoryDays(state) {
        if (state.section!=='settings' || !Array.isArray(state.config.history_days)) return;
        state.config.history_days=state.config.history_days.filter(validHistoryDay);
    }
    function saveStatusModal(state, error) {
        let dialog=document.querySelector('[data-save-status-modal]');
        if (!dialog) {
            dialog=document.createElement('dialog'); dialog.dataset.saveStatusModal=''; dialog.className='sp-save-status';
            const heading=el('h2'); heading.dataset.saveStatusTitle=''; const message=el('p'); message.dataset.saveStatusMessage='';
            const close=el('button',t.close); close.type='button'; close.dataset.saveStatusClose=''; close.addEventListener('click',()=>dialog.close());
            dialog.append(heading,message,close); dialog.addEventListener('click',event=>{ if (event.target===dialog) dialog.close(); }); document.body.append(dialog);
        }
        dialog.classList.toggle('sp-save-status-error',error); dialog.querySelector('[data-save-status-title]').textContent=error ? t.save_status_error : t.save_status_success;
        dialog.querySelector('[data-save-status-message]').textContent=state.form.querySelector('[data-notice]').textContent;
        if (dialog.open) dialog.close(); dialog.showModal(); dialog.querySelector('[data-save-status-close]').focus();
    }
    function shape(definitions, object) {
        if (!object || typeof object !== 'object' || Array.isArray(object)) return false;
        return Object.entries(definitions).every(([key,d]) => {
            const value = object[key];
            if (value === null) return d.nullable === true;
            if (d.type === 'object') return shape(d.fields,value);
            if (d.type === 'list') return Array.isArray(value) && value.every(row => shape(d.fields,row));
            if (d.type === 'multi') return Array.isArray(value) && value.every(v => typeof v === 'string' || Number.isInteger(v));
            if (d.type === 'integer') return Number.isInteger(value);
            if (d.type === 'boolean') return typeof value === 'boolean';
            if (d.type === 'choice') return typeof value === 'string' || Number.isInteger(value);
            return typeof value === 'string';
        });
    }
    const activeSections=['settings','resources'].filter(section=>document.querySelector(`[data-section="${section}"]`));
    if (!activeSections.length || !activeSections.every(section => validAggregate(seed[section],{section}))) {
        for (const form of document.querySelectorAll('[data-section]')) { form.querySelector('[data-notice]').textContent = t.unavailable; form.querySelector('[data-notice]').className = 'sp-error'; }
        return;
    }
    async function transmit(state) {
        if (state.busy || !state.pending) return;
        let saveError=true; state.busy = true; lock(state); notice(state,'saving');
        const abort = new AbortController(), timeout = setTimeout(() => abort.abort(),20000);
        try {
            const response = await fetch(state.form.action, {method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':seed.csrf},body:state.pending,signal:abort.signal});
            const body = await response.json();
            if (response.ok && body.success === true && validAggregate(body.data,state)) {
                state.config = clone(body.data.config); state.revision = body.data.revision; state.pending = null; state.dirty = false; state.conflict = false;
                state.form.querySelector('[data-persisted]').textContent = t.persisted;
                const warnings = state.form.querySelector('[data-warnings]'); warnings.replaceChildren(); body.data.warnings.forEach(warning => warnings.append(el('li',warning.code)));
                notice(state,body.data.replayed ? 'replayed' : 'saved'); render(state); saveError=false;
            } else if ([401,403,404,409,413,422].includes(response.status) && body.success === false) {
                state.pending = null; state.conflict = response.status === 409;
                if (response.status===422) validationNotice(state,body.validation);
                else notice(state, response.status === 401 ? 'session' : response.status === 403 ? 'access' : response.status === 409 ? 'conflict' : response.status === 413 ? 'invalid' : 'unavailable',true);
            } else { notice(state,'uncertain',true); }
        } catch (_) { notice(state,'uncertain',true); }
        finally { clearTimeout(timeout); state.busy = false; remember(state); lock(state); saveStatusModal(state,saveError); }
    }
    for (const section of activeSections) {
        const form = document.querySelector(`[data-section="${section}"]`), source = seed[section];
        states[section] = {section,form,config:clone(source.config),revision:source.revision,pending:null,dirty:false,conflict:false,busy:false,productFilter:'',availabilityPeriodIds:[],shelfLifeCategories:[],onlyConfiguredProducts:section==='settings',storageKey:`shop-production:v1:${seed.draftScope}:${seed.settings.shop_id}:${section}`};
    }
    for (const state of Object.values(states)) {
        try {
            const draft = JSON.parse(sessionStorage.getItem(state.storageKey));
            if (draft && (draft.dirty || draft.pending) && draft.config && Number.isInteger(draft.revision)) {
                state.config = draft.config; state.revision = draft.revision; state.dirty = true; state.pending = typeof draft.pending === 'string' ? draft.pending : null; state.conflict = draft.conflict === true;
                notice(state,state.pending ? 'uncertain' : state.conflict ? 'conflict' : 'restored',!!state.pending || state.conflict);
            }
        } catch (_) { storageWarning(); }
        render(state);
        state.form.addEventListener('submit', event => {
            event.preventDefault(); if (state.busy || state.pending || state.conflict) return;
            if (!window.crypto || typeof crypto.randomUUID !== 'function') { notice(state,'unavailable',true); return; }
            ensureAllCategoryRules(state);
            discardInvalidHiddenHistoryDays(state);
            state.pending = JSON.stringify({request_id:crypto.randomUUID(),expected_revision:state.revision,config:clone(state.config)});
            state.dirty = true; remember(state); transmit(state);
        });
        state.form.querySelector('[data-retry]').addEventListener('click', () => transmit(state));
        state.form.querySelector('[data-rebase]').addEventListener('click', async () => {
            if (state.busy || state.pending || !window.confirm(t.rebase_confirm)) return;
            state.busy = true; lock(state);
            try {
                const response = await fetch(`${seed.root}/production?page=${state.section === 'resources' ? 'ovens' : 'params'}&format=json`,{credentials:'same-origin',cache:'no-store'}), body = await response.json();
                const current = body.data && body.data[state.section];
                if (!response.ok || body.success !== true || !validAggregate(current,state)) throw new Error('unavailable');
                state.revision = current.revision; state.conflict = false; remember(state); notice(state,'rebased'); render(state);
            } catch (_) { notice(state,'unavailable',true); }
            finally { state.busy = false; lock(state); }
        });
    }
    document.querySelector('[data-params-print]')?.addEventListener('click', () => window.print());
    const technology = document.querySelector('[data-technology]');
    const paths = seed.resources?.technology?.paths || [], technologySteps = seed.resources?.technology?.steps || [];
    if (technology) {
        if (!paths.length) technology.append(el('p',t.no_technology));
        for (const path of paths) {
            const product = seed.settings.catalog.products.find(row => row.id_product === path.product_id);
            technology.append(el('h4',`${product ? product.name : t.unavailable_reference} (#${path.product_id})`));
            const entries = el('ol');
            for (const step of technologySteps.filter(row => row.preparation_path_id === path.id)) entries.append(el('li',`${step.description} — ${step.duration_seconds} ${t.seconds}${step.uses_oven ? ' — ' + t.uses_oven : ''}`));
            technology.append(entries);
        }
    }
    window.addEventListener('beforeunload', event => { if (Object.values(states).some(state => state.dirty || state.pending)) { event.preventDefault(); event.returnValue = ''; } });
})();
