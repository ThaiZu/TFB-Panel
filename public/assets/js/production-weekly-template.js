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
    const needsWeekdays=product=>product.weekdays===null || product.weekdays.some(value=>value===null || (product.is_mandatory_assortment&&value<1));
    const displayDate=value=>value.split('-').reverse().join('.');
    let loading=false, modalState=null, modalInputs=[];
    async function request(url,options={}) {
        const controller=new AbortController(), timer=window.setTimeout(()=>controller.abort(),30000);
        try {
            const response=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,signal:controller.signal});
            let data;try { data=await response.json(); } catch { throw new Error(t.request_failed); }
            if (!response.ok || data.success!==true) throw new Error(response.status===409?t.conflict:response.status===422?(data.code==='mandatory_minimum'?t.mandatory_minimum:t.invalid):response.status===403?t.forbidden:t.request_failed);
            if (!data.data || data.data.shop_id!==model.shop_id) throw new Error(t.request_failed);
            return data.data;
        } catch(error) { if(error.name==='AbortError')throw new Error(t.timeout);throw error; }
        finally { window.clearTimeout(timer); }
    }
    let snackbarTimer;
    function showSaved(name) {
        const snackbar=root.querySelector('[data-snackbar]');
        window.clearTimeout(snackbarTimer);snackbar.textContent=label('saved_snackbar',{product:name});snackbar.hidden=false;
        snackbarTimer=window.setTimeout(()=>{snackbar.hidden=true;},5000);
    }
    function setupExport() {
        const modal=root.querySelector('[data-export-dialog]'),form=root.querySelector('[data-export-form]'),error=root.querySelector('[data-export-error]'),submit=root.querySelector('[data-export-submit]');
        const checkbox=(target,value,caption)=>{const wrapper=el('label'),input=el('input');input.type='checkbox';input.value=value;input.checked=true;wrapper.append(input,document.createTextNode(caption));root.querySelector(target).append(wrapper);};
        weekdays.forEach((name,index)=>checkbox('[data-export-days]',String(index+1),name));
        ['SSL','MSL','LSL'].forEach(life=>checkbox('[data-export-lives]',life,`${life} · ${t['shelf_'+life.toLowerCase()]}`));
        root.querySelector('[data-export]').addEventListener('click',()=>{error.textContent='';modal.showModal();});
        root.querySelectorAll('[data-export-close]').forEach(button=>button.addEventListener('click',()=>modal.close()));
        form.addEventListener('submit',async event=>{
            event.preventDefault();error.textContent='';
            const values=selector=>[...root.querySelectorAll(selector+' input:checked')].map(input=>input.value).join(',');
            const days=values('[data-export-days]'),lives=values('[data-export-lives]');
            if(!days||!lives){error.textContent=t.export_selection_required;return;}
            submit.disabled=true;submit.textContent=t.export_loading;
            try {
                const params=new URLSearchParams({days,shelf_lives:lives,mandatory:root.querySelector('[data-mandatory-filter]').value||'all'});
                const response=await fetch(path('/pdf?'+params),{credentials:'same-origin',cache:'no-store',signal:AbortSignal.timeout(60000)});
                if(!response.ok||!response.headers.get('content-type')?.includes('application/pdf'))throw new Error(t.export_failed);
                const blob=await response.blob();
                if(await blob.slice(0,5).text()!=='%PDF-')throw new Error(t.export_failed);
                const url=URL.createObjectURL(blob),link=el('a');link.href=url;link.download='production-list.pdf';document.body.append(link);link.click();link.remove();window.setTimeout(()=>URL.revokeObjectURL(url),60000);modal.close();
            } catch {error.textContent=t.export_failed;}
            finally {submit.disabled=false;submit.textContent=t.download_pdf;}
        });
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
        if(product.is_seasonal){const clock=el('span','🕒','wp-seasonal');clock.setAttribute('role','img');clock.setAttribute('aria-label',t.seasonal);clock.title=[t.seasonal,...(product.availability_periods||[]).map(period=>`${period.name}: ${periodRange(period)}`)].join('\n');name.append(clock,document.createTextNode(' '));}
        name.append(document.createTextNode(product.name));cell.append(name);
        const badges=el('div',undefined,'wp-product-badges'),life=el('span',product.shelf_life_category||t.unknown_shelf_life,'wp-life-badge');
        life.title=t[`shelf_${(product.shelf_life_category||'').toLowerCase()}`]||t.unknown_shelf_life;badges.append(life);
        if(product.category_name||product.sector_name)badges.append(el('small',[product.category_name,product.sector_name].filter(Boolean).join(' · '),'wp-category-name'));
        if(!product.is_seasonal)badges.append(el('span',t.year_round,'wp-year-round'));
        cell.append(badges);
        if(product.is_mandatory_assortment){const hint=el('small',t.mandatory_minimum,'wp-minimum-hint');hint.id=`wp-minimum-${product.id_product}`;cell.append(hint);}
    }
    function setupFilters() {
        const metadata=model.filters||{category_groups:[],categories:[],availability_periods:[]};
        const filters={life:'',group:'',category:'',sector:'',period:'',query:'',mandatory:''},search=root.querySelector('[data-search]');
        const group=root.querySelector('[data-group-filter]'),category=root.querySelector('[data-category-filter]'),sector=root.querySelector('[data-sector-filter]');
        const lifeButtons=[],periodButtons=[];
        const emptyRow=el('tr'),emptyCell=el('td',t.no_matches);emptyCell.colSpan=dayCount+2+model.events.length;emptyRow.append(emptyCell);emptyRow.hidden=true;emptyRow.dataset.noMatches='';body.append(emptyRow);
        const option=(select,value,caption)=>{const item=el('option',caption);item.value=String(value);select.append(item);};
        option(group,'',t.all_categories);option(group,'none',t.no_category);
        for(const item of metadata.category_groups)option(group,item.id,item.name);
        option(sector,'',t.all_sectors);option(sector,'none',t.no_sector);for(const item of metadata.sectors||[])option(sector,item.id,item.name);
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
                    && (!filters.mandatory||Boolean(p.is_mandatory_assortment)===(filters.mandatory==='mandatory'))
                    && (!filters.life||(filters.life==='unknown'?!p.shelf_life_category:p.shelf_life_category===filters.life))
                    && (!filters.group||(filters.group==='none'?groups.length===0:groups.some(g=>String(g.id)===filters.group)))
                    && (!filters.category||(filters.category==='none'?p.id_category==null:String(p.id_category)===filters.category))
                    && (!filters.sector||(filters.sector==='none'?p.sector_id==null:String(p.sector_id)===filters.sector))
                    && (!filters.period||(filters.period==='none'?periods.length===0:periods.some(p=>String(p.id)===filters.period)));
                state.row.hidden=!match;if(match)visible++;
            }
            emptyRow.hidden=visible>0||states.size===0;
            root.querySelector('[data-filter-count]').textContent=label('filter_count',{visible,total:states.size});
            lifeButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.life===filters.life)));
            periodButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.period===filters.period)));
            root.querySelector('[data-filter-summary="life"]').textContent=lifeButtons.find(button=>button.dataset.life===filters.life)?.textContent||t.all_shelf_lives;
            root.querySelector('[data-filter-summary="period"]').textContent=filters.period==='none'?t.no_period:metadata.availability_periods.find(period=>String(period.id)===filters.period)?.name||t.all_periods;
            root.querySelector('[data-filter-summary="taxonomy"]').textContent=[filters.group?group.selectedOptions[0]?.textContent:null,filters.category?category.selectedOptions[0]?.textContent:null,filters.sector?sector.selectedOptions[0]?.textContent:null].filter(Boolean).join(' · ')||t.all_categories;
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
        sector.addEventListener('change',()=>{filters.sector=sector.value;apply();});
        root.querySelector('[data-mandatory-filter]').addEventListener('change',event=>{filters.mandatory=event.target.value;apply();});
        search.addEventListener('input',()=>{filters.query=search.value.trim().toLocaleLowerCase();apply();});
        root.querySelector('[data-clear-filters]').addEventListener('click',()=>{Object.keys(filters).forEach(key=>filters[key]='');search.value='';group.value='';sector.value='';root.querySelector('[data-mandatory-filter]').value='';categories();apply();});
        categories();apply();
    }
    // Preview of the first eligible cycle: category shares override cycle shares;
    // otherwise the weekday minimum can raise the first cycle's normalized share.
    function firstBatchRatio(product,weekday) {
        const config=model.production_config;
        if(!config)return null;
        const day=config.weekdays?.find(rule=>Number(rule.weekday)===weekday);
        const count=Number(day?.cycle_count);
        if(!Number.isInteger(count)||count<1||count>(config.cycles?.length||0))return null;
        const category=config.categories?.find(rule=>Number(rule.id_category)===Number(product.id_category));
        if(!category)return null;
        const cycles=config.cycles.slice(0,count),selected=cycles.filter(cycle=>category.cycle_keys?.includes(cycle.key));
        if(!selected.length&&category.cycle_keys?.length)selected.push(cycles.at(-1));
        if(!selected.length)return null;
        const percent=value=>{
            if(!/^(?:[0-9]{1,3})(?:\.[0-9]{1,4})?$/.test(String(value)))return null;
            const [whole,fraction='']=String(value).split('.'),scaled=Number(whole)*10000+Number(fraction.padEnd(4,'0'));
            return scaled<=1000000?scaled:null;
        };
        let weights;
        if(category.shares?.length){
            const custom=new Map(category.shares.map(share=>[share.cycle_key,percent(share.share_pct)]));
            if([...custom.values()].some(value=>value===null))return null;
            weights=selected.map(cycle=>custom.get(cycle.key)||0);
            weights[weights.length-1]+=[...custom.values()].reduce((sum,value)=>sum+value,0)-weights.reduce((sum,value)=>sum+value,0);
        }else{
            weights=selected.map(cycle=>percent(cycle.share_pct));
            if(weights.some(value=>value===null))return null;
            if(weights.every(value=>value===0))weights=weights.map(()=>1);
        }
        const total=weights.reduce((sum,value)=>sum+value,0);
        if(total<=0)return null;
        if(!category.shares?.length&&selected.length>1){
            const minimum=percent(day.first_cycle_min_pct);
            if(minimum===null)return null;
            if(weights[0]*1000000<minimum*total)return [minimum,1000000];
        }
        return [weights[0],total];
    }
    function updateFirstBatch(cell,product,weekday) {
        if(!cell.firstBatch)return;
        const ratio=firstBatchRatio(product,weekday);
        cell.firstBatch.classList.toggle('is-unavailable',!ratio);
        if(!ratio){cell.firstBatch.textContent=t.first_batch_unavailable;return;}
        const [numerator,denominator]=ratio;
        const effective=cell.input.value===''?acceptedSuggestion(cell.input):Number(cell.input.value);
        const quantity=effective!==null&&validateQuantity(cell.input)?Math.floor((effective*numerator+denominator-1)/denominator):'—';
        cell.firstBatch.textContent=label('first_batch',{quantity,percent:(100*numerator/denominator).toLocaleString(undefined,{maximumFractionDigits:2})});
        cell.firstBatch.title=t.first_batch_help;
    }
    function changed(state) {
        state.cells.forEach((cell,index)=>{validateQuantity(cell.input);if(index<dayCount)updateFirstBatch(cell,state.product,index+1);});
        state.dirty=true;state.row.classList.add('is-dirty');state.message.classList.remove('is-error');state.message.textContent=t.unsaved;
    }
    function acceptedSuggestion(input) {
        const value=input.dataset.suggestedQuantity;
        if(value===undefined||!/^(0|[1-9][0-9]{0,7})$/.test(value))return null;
        const quantity=Number(value);
        return quantity>=Number(input.min)&&quantity<=99999999?quantity:null;
    }
    function setSuggestion(input,metric,weekday) {
        delete input.dataset.suggestedQuantity;
        const quantity=metric?.suggested;
        if(weekday&&Number.isInteger(quantity)&&quantity>=0&&quantity<=99999999)input.dataset.suggestedQuantity=String(Math.max(Number(input.min),quantity));
        input.placeholder=weekday?String(acceptedSuggestion(input)??'—'):(quantity===null||quantity===undefined?'—':String(quantity));
    }
    function validateQuantity(input) {
        const invalid=(input.required&&input.value===''&&acceptedSuggestion(input)===null)||(input.value!==''&&(!/^(0|[1-9][0-9]{0,7})$/.test(input.value)||Number(input.value)<Number(input.min)||Number(input.value)>99999999));
        input.setAttribute('aria-invalid',String(invalid));return !invalid;
    }
    function quantityInput(state,value,caption,day) {
        const input=el('input');input.type='number';input.min=state.product.is_mandatory_assortment?'1':'0';input.required=!!day;input.max='99999999';input.step='1';input.inputMode='numeric';input.value=value??'';input.setAttribute('aria-label',`${state.product.name}: ${caption}`);
        if(state.product.is_mandatory_assortment)input.setAttribute('aria-describedby',`wp-minimum-${state.product.id_product}`);
        validateQuantity(input);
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
            setSuggestion(cell.input,metric,index<dayCount);
            validateQuantity(cell.input);if(index<dayCount)updateFirstBatch(cell,state.product,index+1);
        });
        if(state.suggestionButton)state.suggestionButton.disabled=state.busy || !state.stats;
    }
    function applySuggestions(state) {
        if(!state.stats)return;
        state.cells.forEach((cell,index)=>{
            const metric=index<dayCount?state.stats.weekdays?.[index+1]:state.stats.events?.[model.events[index-dayCount].event_date];
            if(metric?.suggested!==null && metric?.suggested!==undefined && cell.input.value==='')cell.input.value=String(Math.max(Number(cell.input.min),metric.suggested));
        });changed(state);
    }
    function readQuantity(input,acceptSuggested=false) {
        validateQuantity(input);
        if(input.value===''){if(acceptSuggested&&acceptedSuggestion(input)!==null)return acceptedSuggestion(input);if(input.required)throw new Error(t.mandatory_minimum);return null;}
        if(!/^(0|[1-9][0-9]{0,7})$/.test(input.value))throw new Error(t.invalid);
        if(Number(input.value)<Number(input.min))throw new Error(Number(input.min)===1?t.mandatory_minimum:t.invalid);
        return Number(input.value);
    }
    async function save(state) {
        if(state.busy)return;
        state.busy=true;state.buttons.forEach(button=>button.disabled=true);state.cells.forEach(cell=>cell.input.disabled=true);
        state.message.classList.remove('is-error');state.message.textContent=t.saving;
        try {
            // Reject invalid typed values before any additional statistics request.
            state.cells.forEach(cell=>{if(cell.input.value!=='')readQuantity(cell.input);});
            const blankDays=state.cells.slice(0,dayCount).map((cell,index)=>cell.input.value===''?index:null).filter(index=>index!==null);
            if(blankDays.some(index=>state.stats?.weekdays?.[index+1]===undefined)) {
                const data=await request(path(`/statistics?${new URLSearchParams({date:model.week,products:state.product.id_product,mode:'product'})}`));
                const stats=data.products?.find(product=>product.id_product===state.product.id_product);
                if(!stats)throw new Error(t.request_failed);
                state.stats=stats;updateMetrics(state);
            }
            const missing=blankDays.filter(index=>acceptedSuggestion(state.cells[index].input)===null);
            if(missing.length){
                missing.forEach(index=>state.cells[index].input.setAttribute('aria-invalid','true'));
                throw new Error(label('missing_suggestions',{days:missing.map(index=>weekdays[index]).join(', ')}));
            }
            const values=state.cells.slice(0,dayCount).map(cell=>readQuantity(cell.input,true));
            const overrides=model.events.map((event,index)=>({date:event.event_date,quantity:readQuantity(state.cells[index+dayCount].input)}))
                .filter(item=>item.quantity!==null || Object.hasOwn(state.product.overrides,item.date));
            const payload={expected_revision:state.product.revision,weekdays:values,overrides};
            const result=await request(path(`/products/${state.product.id_product}`),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(payload)});
            if(result.id_product!==state.product.id_product || result.revision!==payload.expected_revision+1)throw new Error(t.request_failed);
            state.product.revision=result.revision;state.product.weekdays=payload.weekdays;
            values.forEach((value,index)=>state.cells[index].input.value=String(value));
            overrides.forEach(item=>{if(item.quantity===null)delete state.product.overrides[item.date];else state.product.overrides[item.date]=item.quantity;});
            state.dirty=false;state.row.classList.remove('is-dirty');state.message.textContent=t.saved;summary();showSaved(state.product.name);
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
            const input=cell.input.cloneNode();input.disabled=false;input.setAttribute('aria-label',cell.input.getAttribute('aria-label'));input.addEventListener('input',()=>validateQuantity(input));modalInputs.push(input);
            card.append(input,el('p',metricText(metric),'wp-metric'));
            if(metric?.suggested!==null && metric?.suggested!==undefined){const use=el('button',t.use_suggestion,'btn btn-sm btn-outline-primary');use.type='button';use.addEventListener('click',()=>{input.value=String(Math.max(Number(input.min),metric.suggested));validateQuantity(input);});card.append(use);}
            const list=el('ul');for(const sample of metric?.samples || []){const item=el('li');item.append(el('span',displayDate(sample.date)),el('strong',sample.quantity===null?t.no_data:Number(sample.quantity).toLocaleString(undefined,{maximumFractionDigits:2})));list.append(item);}card.append(list);grid.append(card);
        });dialogContent.append(grid);dialog.showModal();
    }
    root.querySelectorAll('[data-close]').forEach(button=>button.addEventListener('click',()=>dialog.close()));
    root.querySelector('[data-apply]').addEventListener('click',()=>{
        if(!modalState)return;
        try {modalInputs.forEach(input=>{if(input.value!=='')readQuantity(input);});modalInputs.forEach((input,index)=>modalState.cells[index].input.value=input.value);changed(modalState);dialog.close();}
        catch(error){const message=el('p',error.message,'is-error');message.setAttribute('role','alert');dialogContent.prepend(message);}
    });
    const header=el('tr');header.append(el('th',t.product));weekdays.forEach(day=>header.append(el('th',day)));
    model.events.forEach(event=>{const th=el('th',event.name,'wp-event');th.append(el('small',displayDate(event.event_date)),el('small',`${t.comparison}: ${displayDate(event.comparison_date)}`));header.append(th);});header.append(el('th',t.actions));head.append(header);
    model.products.forEach(product=>{
        if(product.weekdays!==null)product.weekdays=Array.from({length:dayCount},(_,index)=>product.weekdays[index]??null);
        const row=el('tr'),state={product,row,cells:[],buttons:[],stats:null,dirty:false,busy:false};states.set(product.id_product,state);
        const productCell=el('td');productIdentity(product,productCell);state.message=el('small',needsWeekdays(product)?t.not_saved:t.saved,'wp-row-status');state.message.setAttribute('aria-live','polite');productCell.append(state.message);row.append(productCell);
        [...weekdays,...model.events.map(event=>event.name)].forEach((caption,index)=>{
            const td=el('td'),value=index<dayCount?product.weekdays?.[index]:product.overrides[model.events[index-dayCount].event_date];const input=quantityInput(state,value,caption,index<dayCount);const firstBatch=index<dayCount?el('small',undefined,'wp-first-batch'):null;state.cells.push({input,firstBatch});td.append(input);if(firstBatch){firstBatch.dataset.firstBatch=String(index+1);td.append(firstBatch);}row.append(td);
        });
        const actions=el('td'),buttons=el('div',undefined,'wp-row-actions');
        [[t.save,()=>save(state),'btn-primary'],[t.statistics,()=>productStatistics(state),'btn-outline-secondary'],[t.use_suggestions,()=>applySuggestions(state),'btn-outline-secondary']].forEach(([caption,action,style],index)=>{const button=el('button',caption,`btn ${style}`);button.type='button';button.addEventListener('click',action);state.buttons.push(button);if(index===2)state.suggestionButton=button;buttons.append(button);});actions.append(buttons);row.append(actions);body.append(row);updateMetrics(state);
    });
    if(!states.size){const row=el('tr'),cell=el('td',t.empty);cell.colSpan=dayCount+2+model.events.length;row.append(cell);body.append(row);}
    summary();setupFilters();setupExport();
    window.addEventListener('beforeunload',event=>{if([...states.values()].some(state=>state.dirty || state.busy)){event.preventDefault();event.returnValue='';}});
    async function initialStatistics() {
        if(loading)return;loading=true;retry.hidden=true;
        const pending=[...states.values()].filter(state=>needsWeekdays(state.product) || model.events.some(event=>!Object.hasOwn(state.product.overrides,event.event_date)||(state.product.is_mandatory_assortment&&state.product.overrides[event.event_date]<1)));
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
