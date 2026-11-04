/* global document, window, fetch */
(() => {
    'use strict';
    const root=document.querySelector('[data-weekly-template]');
    if (!root || !root.querySelector('[data-body]')) return;
    const model=JSON.parse(root.dataset.model), t=JSON.parse(root.dataset.labels), states=new Map();
    const body=root.querySelector('[data-body]'), head=root.querySelector('[data-head]'), status=root.querySelector('[data-status]'), retry=root.querySelector('[data-retry]');
    const dialog=root.querySelector('[data-dialog]'), dialogContent=root.querySelector('[data-dialog-content]');
    const path=suffix=>`${root.dataset.root}/production/weekly-template${suffix}`;
    const el=(tag,text,className)=>{const node=document.createElement(tag);if(text!==undefined)node.textContent=text;if(className)node.className=className;return node;};
    const label=(key,values={})=>Object.entries(values).reduce((text,[k,v])=>text.replaceAll(`{${k}}`,String(v)),t[key] || key);
    const weekdays=[t.monday,t.tuesday,t.wednesday,t.thursday,t.friday,t.saturday,t.sunday], dayCount=weekdays.length;
    const needsWeekdays=product=>product.weekdays===null || product.weekdays.some(value=>value===null);
    const displayDate=value=>value.split('-').reverse().join('.');
    let loading=false, modalState=null, modalInputs=[];
    async function request(url,options={}) {
        const controller=new AbortController(), timer=window.setTimeout(()=>controller.abort(),30000);
        try {
            const response=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,signal:controller.signal});
            let data;try { data=await response.json(); } catch { throw new Error(t.request_failed); }
            if (!response.ok || data.success!==true) throw new Error(response.status===409?t.conflict:response.status===422?t.invalid:response.status===403?t.forbidden:t.request_failed);
            if (!data.data || data.data.shop_id!==model.shop_id) throw new Error(t.request_failed);
            return data.data;
        } catch(error) { if(error.name==='AbortError')throw new Error(t.timeout);throw error; }
        finally { window.clearTimeout(timer); }
    }
    function summary() {
        const saved=[...states.values()].filter(s=>!needsWeekdays(s.product)).length;
        root.querySelector('[data-summary]').textContent=label('summary',{saved,total:states.size});
    }
    function periodRange(period) {
        if(typeof period.start_date!=='string'||typeof period.end_date!=='string')return t.no_data;
        const format=date=>period.is_recurring?date.slice(5).split('-').reverse().join('.'):displayDate(date);
        return `${format(period.start_date)} – ${format(period.end_date)}${period.is_recurring?' ↻':''}`;
    }
    function periodBadge(period) {
        const badge=el('span',`${period.name} · ${periodRange(period)}`,'wp-period-badge');
        badge.classList.toggle('is-current',period.is_current===true);
        badge.title=[period.description,period.is_recurring?t.recurring:'',period.is_current?t.current:!period.is_active?t.inactive:''].filter(Boolean).join(' · ');
        if(period.is_current)badge.append(el('small',t.current));
        else if(!period.is_active)badge.append(el('small',t.inactive));
        return badge;
    }
    function productIdentity(product,cell) {
        const name=el('strong',undefined,'wp-product-name');
        if(product.is_mandatory_assortment){const lock=el('span','🔒','wp-mandatory');lock.setAttribute('role','img');lock.setAttribute('aria-label',t.mandatory);lock.title=t.mandatory;name.append(lock,document.createTextNode(' '));}
        name.append(document.createTextNode(product.name));cell.append(name);
        const badges=el('div',undefined,'wp-product-badges'),life=el('span',product.shelf_life_category||t.unknown_shelf_life,'wp-life-badge');
        life.title=t[`shelf_${(product.shelf_life_category||'').toLowerCase()}`]||t.unknown_shelf_life;badges.append(life);
        if(product.category_name)badges.append(el('small',product.category_name,'wp-category-name'));
        for(const period of product.availability_periods||[])badges.append(periodBadge(period));
        if(!product.availability_periods?.length)badges.append(el('span',t.no_period,'wp-period-badge'));
        cell.append(badges);
    }
    function setupFilters() {
        const metadata=model.filters||{category_groups:[],categories:[],availability_periods:[]};
        const filters={life:'',group:'',category:'',period:'',query:''},search=root.querySelector('[data-search]');
        const group=root.querySelector('[data-group-filter]'),category=root.querySelector('[data-category-filter]');
        const lifeButtons=[],periodButtons=[];
        const emptyRow=el('tr'),emptyCell=el('td',t.no_matches);emptyCell.colSpan=dayCount+2+model.events.length;emptyRow.append(emptyCell);emptyRow.hidden=true;emptyRow.dataset.noMatches='';body.append(emptyRow);
        const option=(select,value,caption)=>{const item=el('option',caption);item.value=String(value);select.append(item);};
        option(group,'',t.all_categories);option(group,'none',t.no_category);
        for(const item of metadata.category_groups)option(group,item.id,item.name);
        function categories() {
            category.replaceChildren();option(category,'',t.all_subcategories);
            if(!filters.group || filters.group==='none')option(category,'none',t.no_subcategory);
            for(const item of metadata.categories)if(!filters.group || (filters.group==='none'?item.group_ids.length===0:item.group_ids.some(id=>String(id)===filters.group)))option(category,item.id,item.name);
            category.value=filters.category;
        }
        function apply() {
            let visible=0;
            for(const state of states.values()){
                const p=state.product,groups=p.category_groups||[],periods=p.availability_periods||[];
                const match=(!filters.query||p.name.toLocaleLowerCase().includes(filters.query))
                    && (!filters.life||(filters.life==='unknown'?!p.shelf_life_category:p.shelf_life_category===filters.life))
                    && (!filters.group||(filters.group==='none'?groups.length===0:groups.some(g=>String(g.id)===filters.group)))
                    && (!filters.category||(filters.category==='none'?p.id_category==null:String(p.id_category)===filters.category))
                    && (!filters.period||(filters.period==='none'?periods.length===0:periods.some(p=>String(p.id)===filters.period)));
                state.row.hidden=!match;if(match)visible++;
            }
            emptyRow.hidden=visible>0||states.size===0;
            root.querySelector('[data-filter-count]').textContent=label('filter_count',{visible,total:states.size});
            lifeButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.life===filters.life)));
            periodButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.period===filters.period)));
        }
        for(const [value,caption] of [['',t.all_shelf_lives],['SSL','SSL'],['MSL','MSL'],['LSL','LSL'],['unknown',t.unknown_shelf_life]]){
            const button=el('button',caption,'wp-filter-button');button.type='button';button.dataset.life=value;
            button.title=t[`shelf_${value.toLowerCase()}`]||caption;button.addEventListener('click',()=>{filters.life=value;apply();});lifeButtons.push(button);root.querySelector('[data-life-filters]').append(button);
        }
        for(const [value,caption,period] of [['',t.all_periods,null],['none',t.no_period,null],...metadata.availability_periods.map(period=>[String(period.id),period.name,period])]){
            const button=el('button',undefined,'wp-filter-button wp-period-filter');button.type='button';button.dataset.period=value;
            if(period)button.append(periodBadge(period));else button.textContent=caption;
            button.addEventListener('click',()=>{filters.period=value;apply();});periodButtons.push(button);root.querySelector('[data-period-filters]').append(button);
        }
        group.addEventListener('change',()=>{filters.group=group.value;filters.category='';categories();apply();});
        category.addEventListener('change',()=>{filters.category=category.value;apply();});
        search.addEventListener('input',()=>{filters.query=search.value.trim().toLocaleLowerCase();apply();});
        root.querySelector('[data-clear-filters]').addEventListener('click',()=>{Object.keys(filters).forEach(key=>filters[key]='');search.value='';group.value='';categories();apply();});
        categories();apply();
    }
    function changed(state) {
        state.dirty=true;state.row.classList.add('is-dirty');state.message.classList.remove('is-error');state.message.textContent=t.unsaved;
    }
    function quantityInput(state,value,caption) {
        const input=el('input');input.type='number';input.min='0';input.max='99999999';input.step='1';input.inputMode='numeric';input.value=value??'';input.setAttribute('aria-label',`${state.product.name}: ${caption}`);
        input.addEventListener('input',()=>changed(state));return input;
    }
    function metricText(metric) {
        if(!metric)return t.not_loaded;
        if(metric.average===null)return t.no_data;
        return label('metric',{average:Number(metric.average).toLocaleString(undefined,{maximumFractionDigits:2}),suggested:metric.suggested,count:metric.observed_days,total:metric.expected_days});
    }
    function updateMetrics(state) {
        state.cells.forEach((cell,index)=>{
            const metric=index<dayCount?state.stats?.weekdays?.[index+1]:state.stats?.events?.[model.events[index-dayCount].event_date];
            cell.metric.textContent=metricText(metric);cell.input.placeholder=metric?.suggested===null || metric?.suggested===undefined?'—':String(metric.suggested);
        });
        if(state.suggestionButton)state.suggestionButton.disabled=state.busy || !state.stats;
    }
    function applySuggestions(state) {
        if(!state.stats)return;
        state.cells.forEach((cell,index)=>{
            const metric=index<dayCount?state.stats.weekdays?.[index+1]:state.stats.events?.[model.events[index-dayCount].event_date];
            if(metric?.suggested!==null && metric?.suggested!==undefined && cell.input.value==='')cell.input.value=String(metric.suggested);
        });changed(state);
    }
    function readQuantity(input) {
        if(input.value==='')return null;
        if(!/^(0|[1-9][0-9]{0,7})$/.test(input.value))throw new Error(t.invalid);
        return Number(input.value);
    }
    async function save(state) {
        if(state.busy)return;
        try {
            const values=state.cells.slice(0,dayCount).map(cell=>readQuantity(cell.input));
            if(values.some(v=>v===null) && !values.every(v=>v===null))throw new Error(t.fill_weekdays);
            const overrides=model.events.map((event,index)=>({date:event.event_date,quantity:readQuantity(state.cells[index+dayCount].input)}))
                .filter(item=>item.quantity!==null || Object.hasOwn(state.product.overrides,item.date));
            if(values.every(v=>v===null) && overrides.length===0 && state.product.revision===0)throw new Error(t.fill_weekdays);
            const payload={expected_revision:state.product.revision,weekdays:values.every(v=>v===null)?null:values,overrides};
            state.busy=true;state.buttons.forEach(button=>button.disabled=true);state.cells.forEach(cell=>cell.input.disabled=true);state.message.classList.remove('is-error');state.message.textContent=t.saving;
            const result=await request(path(`/products/${state.product.id_product}`),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(payload)});
            if(result.id_product!==state.product.id_product || result.revision!==payload.expected_revision+1)throw new Error(t.request_failed);
            state.product.revision=result.revision;state.product.weekdays=payload.weekdays;
            overrides.forEach(item=>{if(item.quantity===null)delete state.product.overrides[item.date];else state.product.overrides[item.date]=item.quantity;});
            state.dirty=false;state.row.classList.remove('is-dirty');state.message.textContent=t.saved;summary();
        } catch(error) {state.message.classList.add('is-error');state.message.textContent=error.message;}
        finally {state.busy=false;state.buttons.forEach(button=>button.disabled=false);state.cells.forEach(cell=>cell.input.disabled=false);updateMetrics(state);}
    }
    async function productStatistics(state) {
        if(state.busy)return;
        state.busy=true;state.buttons.forEach(button=>button.disabled=true);state.message.classList.remove('is-error');state.message.textContent=t.loading;
        try {
            const result=await request(path(`/statistics?${new URLSearchParams({date:model.week,products:state.product.id_product,mode:'product'})}`));
            const stats=result.products?.find(row=>row.id_product===state.product.id_product);if(!stats)throw new Error(t.request_failed);
            state.stats=stats;updateMetrics(state);state.message.textContent=label('cache_help',{minutes:15});showDialog(state);
        } catch(error) {state.message.classList.add('is-error');state.message.textContent=error.message;}
        finally {state.busy=false;state.buttons.forEach(button=>button.disabled=false);updateMetrics(state);}
    }
    function showDialog(state) {
        modalState=state;modalInputs=[];dialogContent.replaceChildren();root.querySelector('#wp-dialog-title').textContent=state.product.name;
        dialogContent.append(el('p',t.modal_help));const grid=el('div',undefined,'wp-dialog-grid');
        state.cells.forEach((cell,index)=>{
            const event=index<dayCount?null:model.events[index-dayCount],metric=index<dayCount?state.stats.weekdays?.[index+1]:state.stats.events?.[event.event_date];
            const card=el('section',undefined,'wp-day-card');card.append(el('h3',index<dayCount?weekdays[index]:`${event.name} · ${displayDate(event.event_date)}`));
            const input=cell.input.cloneNode();input.disabled=false;input.setAttribute('aria-label',cell.input.getAttribute('aria-label'));modalInputs.push(input);
            card.append(input,el('p',metricText(metric),'wp-metric'));
            if(metric?.suggested!==null && metric?.suggested!==undefined){const use=el('button',t.use_suggestion,'btn btn-sm btn-outline-primary');use.type='button';use.addEventListener('click',()=>input.value=String(metric.suggested));card.append(use);}
            const list=el('ul');for(const sample of metric?.samples || []){const item=el('li');item.append(el('span',displayDate(sample.date)),el('strong',sample.quantity===null?t.no_data:Number(sample.quantity).toLocaleString(undefined,{maximumFractionDigits:2})));list.append(item);}card.append(list);grid.append(card);
        });dialogContent.append(grid);dialog.showModal();
    }
    root.querySelectorAll('[data-close]').forEach(button=>button.addEventListener('click',()=>dialog.close()));
    root.querySelector('[data-apply]').addEventListener('click',()=>{
        if(!modalState)return;
        try {modalInputs.forEach(readQuantity);modalInputs.forEach((input,index)=>modalState.cells[index].input.value=input.value);changed(modalState);dialog.close();}
        catch(error){const message=el('p',error.message,'is-error');message.setAttribute('role','alert');dialogContent.prepend(message);}
    });
    const header=el('tr');header.append(el('th',t.product));weekdays.forEach(day=>header.append(el('th',day)));
    model.events.forEach(event=>{const th=el('th',event.name,'wp-event');th.append(el('small',displayDate(event.event_date)),el('small',`${t.comparison}: ${displayDate(event.comparison_date)}`));header.append(th);});header.append(el('th',t.actions));head.append(header);
    model.products.forEach(product=>{
        if(product.weekdays!==null)product.weekdays=Array.from({length:dayCount},(_,index)=>product.weekdays[index]??null);
        const row=el('tr'),state={product,row,cells:[],buttons:[],stats:null,dirty:false,busy:false};states.set(product.id_product,state);
        const productCell=el('td');productIdentity(product,productCell);state.message=el('small',needsWeekdays(product)?t.unconfigured:t.saved,'wp-row-status');state.message.setAttribute('aria-live','polite');productCell.append(state.message);row.append(productCell);
        [...weekdays,...model.events.map(event=>event.name)].forEach((caption,index)=>{
            const td=el('td'),value=index<dayCount?product.weekdays?.[index]:product.overrides[model.events[index-dayCount].event_date];const input=quantityInput(state,value,caption),metric=el('small',t.not_loaded,'wp-metric');state.cells.push({input,metric});td.append(input,metric);row.append(td);
        });
        const actions=el('td'),buttons=el('div',undefined,'wp-row-actions');
        [[t.save,()=>save(state),'btn-primary'],[t.statistics,()=>productStatistics(state),'btn-outline-secondary'],[t.use_suggestions,()=>applySuggestions(state),'btn-outline-secondary']].forEach(([caption,action,style],index)=>{const button=el('button',caption,`btn ${style}`);button.type='button';button.addEventListener('click',action);state.buttons.push(button);if(index===2)state.suggestionButton=button;buttons.append(button);});actions.append(buttons);row.append(actions);body.append(row);updateMetrics(state);
    });
    if(!states.size){const row=el('tr'),cell=el('td',t.empty);cell.colSpan=dayCount+2+model.events.length;row.append(cell);body.append(row);}
    summary();setupFilters();
    window.addEventListener('beforeunload',event=>{if([...states.values()].some(state=>state.dirty || state.busy)){event.preventDefault();event.returnValue='';}});
    async function initialStatistics() {
        if(loading)return;loading=true;retry.hidden=true;
        const pending=[...states.values()].filter(state=>needsWeekdays(state.product) || model.events.some(event=>!Object.hasOwn(state.product.overrides,event.event_date)));
        if(!pending.length){status.textContent=t.all_saved;loading=false;return;}
        let completed=0;
        try {
            for(let offset=0;offset<pending.length;offset+=model.batch_size){
                const batch=pending.slice(offset,offset+model.batch_size);status.textContent=label('loading_progress',{done:completed,total:pending.length});
                const result=await request(path(`/statistics?${new URLSearchParams({date:model.week,products:batch.map(state=>state.product.id_product).join(','),mode:'initial'})}`));
                if(!Array.isArray(result.products))throw new Error(t.request_failed);
                result.products.forEach(stats=>{const state=states.get(stats.id_product);if(!state)return;if(!state.stats)state.stats=stats;else {if(stats.weekdays)state.stats.weekdays={...state.stats.weekdays,...stats.weekdays};state.stats.events={...stats.events,...state.stats.events};}updateMetrics(state);});completed+=batch.length;
            }
            status.classList.remove('is-error');status.textContent=label('loaded',{count:completed});
        } catch(error) {status.classList.add('is-error');status.textContent=error.message;retry.hidden=false;}
        finally {loading=false;}
    }
    retry.addEventListener('click',initialStatistics);initialStatistics();
})();
