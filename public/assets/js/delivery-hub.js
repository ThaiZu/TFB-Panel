(function () {
    'use strict';
    const builder = window.DeliveryRouteBuilder;
    if (!builder || !document.getElementById('dr-hub-routes')) return;
    const state = () => builder.state(), root = state().root || '', t = state().t;
    const label = key => t['delivery_' + key] || key;
    const q = selector => document.querySelector(selector);
    const node = (tag, text, cls) => {const el = document.createElement(tag);if(text != null) el.textContent = text;if(cls)el.className=cls;return el;};
    const button = (text, action, cls='btn btn-sm btn-outline-secondary') => {const el=node('button',text,cls);el.type='button';el.addEventListener('click',action);return el;};
    const rows = key => Array.isArray(state()[key]) ? state()[key] : [];
    const hubRows = key => Array.isArray(hub[key]) ? hub[key] : [];
    const dialog=q('#dr-hub-dialog'), dialogFields=q('#dr-hub-dialog-fields'), dialogError=q('#dr-hub-dialog-error');
    let hub={},loaded=false,loading=false,mutationBusy=false,onSubmit=null,armedSite=null,armedOffice=null,clientLimit=100;
    const viesResults=new Map();
    const filters={query:'',route:'',site:'',office:'',department:'',phone:'',email:'',delivery:''};
    const errorText = error => error?.message || label('error');
    function message(target,text,error=false) {target.replaceChildren();if(text)target.append(node('p',text,'alert alert-'+(error?'danger':'success')));}
    async function request(path,payload) {
        const response=await fetch(root+'/ajax/client-orders/delivery-routes/'+path,{method:payload?'POST':'GET',credentials:'same-origin',headers:payload?{'Content-Type':'application/json','X-CSRF-Token':state().csrf}:{},...(payload?{body:JSON.stringify(payload)}:{})});
        const result=await response.json();if(!response.ok||result.ok===false)throw Error(t[result.error]||label('error'));return result.data || result;
    }
    async function load() {
        if(loading)return;loading=true;
        try{hub=await request('hub');loaded=true;message(q('#dr-hub-message'),'');renderHub();}
        catch(error){message(q('#dr-hub-message'),label('hub_load_error')+' '+errorText(error),true);}
        finally{loading=false;}
    }
    async function refresh() {await builder.reload();await load();}
    async function mutate(operation,payload) {
        if(mutationBusy)throw Error(label('loading'));mutationBusy=true;
        try{return await request(operation,payload);}finally{mutationBusy=false;}
    }
    function choices(list,title='name') {return list.map(item=>({value:item.id,label:item[title] || '#'+item.id}));}
    const activeRoutes=()=>rows('routes').filter(r=>Number(r.active));
    const routeName=id=>rows('routes').find(r=>Number(r.id)===Number(id))?.name || '—';
    const officeName=id=>hubRows('offices').find(o=>Number(o.id)===Number(id))?.name || rows('offices').find(o=>Number(o.id)===Number(id))?.name || '#'+id;
    const siteName=id=>rows('sites').find(s=>Number(s.id)===Number(id))?.name || '—';
    const memberName=member=>[member.name,member.surname].filter(Boolean).join(' ') || '#'+member.client_id;
    function field(parent,key,value,type='text',options={}) {
        const wrap=node('label',label(key),options.wide?'dr-wide':''),input=node(type==='select'?'select':type==='textarea'?'textarea':'input',null,type==='select'?'form-select':'form-control');
        input.name=options.name || key;
        if(type==='select')(options.choices || []).forEach(item=>{const option=node('option',item.label);option.value=item.value;input.append(option);});
        else if(type!=='textarea')input.type=type;
        input.value=value ?? '';input.required=Boolean(options.required);
        if(type==='number'){input.min=String(options.min ?? 0);if(options.max!=null)input.max=String(options.max);input.step='1';}
        if(type==='text')input.maxLength=options.maxLength || 200;
        wrap.append(input);parent.append(wrap);return input;
    }
    function values(form) {return Object.fromEntries(new FormData(form).entries());}
    function openDialog(title,submit) {q('#dr-hub-dialog-title').textContent=label(title);dialogFields.replaceChildren();message(dialogError,'');onSubmit=submit;const submitButton=dialog.querySelector('button[type="submit"]');submitButton.hidden=!submit;submitButton.textContent=label('save');if(!dialog.open)dialog.showModal();}
    async function remove(operation,row,text) {if(!confirm(text))return;try{await mutate(operation,{id:row.id,version:row.version,route_id:row.route_id});await refresh();}catch(error){message(q('#dr-hub-message'),errorText(error),true);}}
    function table(target,headers,data,paint) {
        target.replaceChildren();if(!data.length){target.append(node('p',label(loaded?'empty':'loading'),'dr-hint'));return;}
        const wrap=node('div',null,'dr-hub-table-wrap'),tab=node('table',null,'dr-hub-table'),head=node('thead'),tr=node('tr'),body=node('tbody');
        headers.forEach(text=>tr.append(node('th',label(text))));head.append(tr);data.forEach(row=>{const tr=node('tr');paint(tr,row);body.append(tr);});tab.append(head,body);wrap.append(tab);target.append(wrap);
    }
    function cell(row,text) {const td=node('td',text);row.append(td);return td;}
    function renderSchedules() {
        table(q('#dr-schedule-list'),['title','day','start','end_time','cutoff_time','cutoff_days_before','capacity','actions'],hubRows('schedules'),(tr,s)=>{
            [routeName(s.route_id),label('day_'+s.weekday),String(s.start_time||'').slice(0,5),String(s.end_time||'').slice(0,5),String(s.cutoff_time||'').slice(0,5),s.cutoff_days_before,s.capacity ?? '—'].forEach(value=>cell(tr,value));
            const actions=cell(tr);actions.append(button(label('edit'),()=>editSchedule(s)),button(label('delete'),()=>remove('schedule-delete',s,label('delete_window_confirm')),'btn btn-sm btn-outline-danger'));
        });
        table(q('#dr-closure-list'),['date','title','closure_kind','reason','actions'],hubRows('closures'),(tr,c)=>{
            [c.date,c.route_id?routeName(c.route_id):label('all_routes'),label('closure_'+(c.kind || 'other')),c.reason].forEach(value=>cell(tr,value));
            cell(tr).append(button(label('edit'),()=>editClosure(c)),button(label('delete'),()=>remove('closure-delete',c,label('delete_closure_confirm')),'btn btn-sm btn-outline-danger'));
        });
    }
    function editSchedule(row={}) {
        openDialog('recurring_windows',async data=>{await mutate('schedule-save',{...data,id:row.id || 0,version:row.version || 0,route_id:Number(data.route_id),weekday:Number(data.weekday),cutoff_days_before:Number(data.cutoff_days_before),capacity:data.capacity===''?null:Number(data.capacity)});});
        field(dialogFields,'title',row.route_id || '', 'select',{name:'route_id',required:true,choices:[{value:'',label:label('choose_route')},...choices(activeRoutes())]});
        field(dialogFields,'day',row.weekday || 1,'select',{name:'weekday',choices:Array.from({length:7},(_,i)=>({value:i+1,label:label('day_'+(i+1))}))});
        [['start_time','start'],['end_time','end_time'],['cutoff_time','cutoff_time']].forEach(([key,title])=>field(dialogFields,title,String(row[key]||'').slice(0,5),'time',{name:key,required:true}));
        field(dialogFields,'cutoff_days_before',row.cutoff_days_before ?? 0,'number',{required:true,max:30});field(dialogFields,'capacity',row.capacity ?? '','number');
    }
    function editClosure(row={}) {
        openDialog('closures',async data=>{await mutate('closure-save',{...data,id:row.id || 0,version:row.version || 0,route_id:data.route_id?Number(data.route_id):null});});
        field(dialogFields,'title',row.route_id || '','select',{name:'route_id',choices:[{value:'',label:label('all_routes')},...choices(activeRoutes())]});
        field(dialogFields,'date',row.date || state().date,'date',{required:true});
        field(dialogFields,'closure_kind',row.kind || 'other','select',{name:'kind',choices:['holiday','driver','maintenance','other'].map(k=>({value:k,label:label('closure_'+k)}))});
        field(dialogFields,'reason',row.reason || '','text',{required:true,wide:true,maxLength:500});
    }
    function siteOffices(site) {return [...new Set(hubRows('office_sites').filter(link=>Number(link.delivery_site_id)===Number(site.id)).map(link=>Number(link.office_id)))];}
    function renderPlaces() {
        const routeBox=q('#dr-hub-route-tiles');routeBox.replaceChildren();
        activeRoutes().forEach(route=>{
            const color=/^#[0-9a-f]{6}$/i.test(route.color || '')?route.color:'#8a263a';
            const card=button('',()=>{if(armedSite){builder.assignSite(armedSite,route.id);armedSite=null;renderPlaces();}else{builder.selectRoute(route.id);selectTab('routes');}},'dr-hub-route-target');
            card.style.setProperty('--route-color',color);
            const title=node('strong',route.name),meta=node('small',[(route.site_ids || []).length+' '+label('sites'),route.max_orders?route.max_orders+' '+label('capacity'):null].filter(Boolean).join(' · '));
            card.append(title,meta,node('span',armedSite?label('assign_here'):label('open_route'),'dr-hub-route-target-action'));
            routeBox.append(card);
        });
        if(!routeBox.children.length)routeBox.append(node('p',label('empty'),'dr-hint'));

        const target=q('#dr-hub-sites-list'),query=q('#dr-hub-site-search').value.toLocaleLowerCase();target.replaceChildren();
        rows('sites').filter(s=>Number(s.active ?? 1)&&[s.name,s.address,s.city,s.postal_code].join(' ').toLocaleLowerCase().includes(query)).forEach(site=>{
            const links=rows('routes').filter(r=>(r.site_ids||[]).map(Number).includes(Number(site.id))),officeIds=siteOffices(site);
            const card=node('article',null,'dr-hub-site-card'),head=node('div',null,'dr-hub-site-head'),identity=node('div',null,'dr-hub-site-identity'),pin=node('span','⌖','dr-hub-site-pin'),text=node('div'),metrics=node('div',null,'dr-hub-site-metrics'),actions=node('div',null,'dr-hub-site-actions');
            text.append(node('h3',site.name),node('p',[site.address,site.postal_code,site.city].filter(Boolean).join(' · ')));
            identity.append(pin,text);metrics.append(node('strong',String(site.access_minutes ?? 0)+' min'),node('small',label('access')));
            const edit=button('✎',()=>builder.openSite(site),'dr-route-icon');edit.title=label('edit');edit.setAttribute('aria-label',label('edit'));
            const del=button('×',()=>remove('site-delete',site,label('delete_site_confirm')+' '+site.name),'dr-route-icon is-danger');del.title=label('delete_site');del.setAttribute('aria-label',label('delete_site'));
            actions.append(metrics,edit,del);head.append(identity,actions);card.append(head);
            if(!links.length)card.append(node('span',label('unassigned_sites'),'dr-hub-site-warning'));

            const routeRow=node('label',null,'dr-hub-site-route'),routeLabel=node('span',label('route')),select=node('select',null,'form-select');
            select.append(node('option',label('choose_route')));select.options[0].value='';activeRoutes().forEach(route=>{const option=node('option',route.name);option.value=route.id;if(links.some(link=>Number(link.id)===Number(route.id)))option.selected=true;select.append(option);});
            select.addEventListener('change',()=>{if(select.value){builder.assignSite(site.id,select.value);select.value='';}});routeRow.append(routeLabel,select);card.append(routeRow);

            const companies=node('section',null,'dr-hub-site-companies');companies.append(node('h4',label('offices')));
            if(officeIds.length){officeIds.forEach(id=>companies.append(node('span',officeName(id),'dr-hub-chip')));}else companies.append(node('p',label('empty'),'dr-hint'));
            card.append(companies);
            const chain=node('div',null,'dr-hub-site-chain');links.forEach((route,index)=>{const chip=button(route.name,()=>{builder.selectRoute(route.id);selectTab('routes');},'dr-hub-chain-link');chip.style.setProperty('--route-color',route.color || '#8a263a');chain.append(chip);if(index<links.length-1)chain.append(node('span','›','dr-hub-chain-separator'));});if(links.length)chain.append(node('span','›','dr-hub-chain-separator'));chain.append(node('span',site.name,'dr-hub-chain-current'));officeIds.forEach(id=>{chain.append(node('span','›','dr-hub-chain-separator'),node('span',officeName(id),'dr-hub-chain-office'));});card.append(chain);
            const move=button(armedSite===site.id?label('choose_route'):label('move_site'),()=>{armedSite=armedSite===site.id?null:site.id;renderPlaces();},'btn btn-sm btn-outline-secondary');card.append(move);target.append(card);
        });
        if(!target.children.length)target.append(node('p',label('empty'),'dr-hint'));
    }
    async function linkOffice(officeId,siteId,officeSiteId=null) {try{await mutate('office-site',{office_id:Number(officeId),site_id:siteId==null?null:Number(siteId),...(officeSiteId?{office_site_id:Number(officeSiteId)}:{})});await refresh();document.dispatchEvent(new CustomEvent('delivery:offices-refresh'));}catch(error){message(q('#dr-hub-message'),errorText(error),true);}}
    function renderOfficeSites() {
        const free=q('#dr-hub-office-free'),target=q('#dr-hub-office-sites'),allAssigned=q('#dr-hub-office-all-assigned');free.replaceChildren();target.replaceChildren();
        const activeSites=rows('sites').filter(s=>Number(s.active ?? 1));
        const servedSites=new Set(activeRoutes().flatMap(route=>(route.site_ids||[]).map(Number)));
        const activeOffices=hubRows('offices').filter(office=>office.status==='active');
        const assigned=new Set(hubRows('office_sites').filter(link=>link.delivery_site_id!=null&&servedSites.has(Number(link.delivery_site_id))).map(link=>Number(link.office_id)));
        const pending=activeOffices.filter(office=>!assigned.has(Number(office.id)));
        allAssigned.hidden=pending.length!==0;
        pending.forEach(office=>{
            const card=node('article',null,'dr-office-unassigned-card'),head=node('div',null,'dr-office-unassigned-head'),name=node('strong',office.name),grab=button(armedOffice===Number(office.id)?label('office_selected'):label('office_select'),()=>{armedOffice=armedOffice===Number(office.id)?null:Number(office.id);renderOfficeSites();},'btn btn-sm btn-outline-secondary');
            head.append(name,grab);card.append(head,node('small',[office.primary_postal_code||office.postal_code,office.primary_city||office.city].filter(Boolean).join(' ') || label('no_delivery_site')));
            const direct=node('select',null,'form-select form-select-sm');direct.append(node('option',label('choose_site')));direct.options[0].value='';activeSites.filter(site=>servedSites.has(Number(site.id))).forEach(site=>{const option=node('option',site.name);option.value=site.id;direct.append(option);});direct.addEventListener('change',()=>{if(direct.value&&confirm(label('attach_office_confirm')+' '+office.name+' → '+siteName(direct.value)))linkOffice(office.id,direct.value);direct.value='';});card.append(direct);free.append(card);
        });
        if(!pending.length)free.hidden=true;else free.hidden=false;
        activeSites.filter(site=>servedSites.has(Number(site.id))).forEach(site=>{
            const ids=siteOffices(site),routes=activeRoutes().filter(route=>(route.site_ids||[]).map(Number).includes(Number(site.id))),card=node('article',null,'dr-office-site-card'),head=node('div',null,'dr-office-site-head'),identity=node('div',null,'dr-office-site-identity'),pin=node('span','⌖','dr-office-site-pin'),text=node('div'),routePill=node('span',routes.map(route=>route.name).join(' · ') || label('no_route'),'dr-office-route-pill');
            text.append(node('h3',site.name),node('p',[site.address,site.postal_code,site.city].filter(Boolean).join(' · ')));identity.append(pin,text);head.append(identity,routePill);card.append(head);
            const chips=node('div',null,'dr-office-chips');ids.forEach(id=>{const chip=node('span',null,'dr-office-chip'),link=hubRows('office_sites').find(row=>Number(row.office_id)===id&&Number(row.delivery_site_id)===Number(site.id)),detach=button('×',()=>{if(link&&confirm(label('detach_office_confirm')+' '+officeName(id)))linkOffice(id,null,link.id);},'dr-office-chip-remove');detach.setAttribute('aria-label',label('detach_office_confirm')+' '+officeName(id));chip.append(node('span',officeName(id)),detach);chips.append(chip);});if(!ids.length)chips.append(node('span',label('empty'),'dr-hint'));card.append(chips);
            const add=node('section',null,'dr-office-add');add.append(node('label',label('add_office')));const search=node('input',null,'form-control');search.type='search';search.placeholder=label('office_search');search.disabled=!pending.length;add.append(search);const hits=node('div',null,'dr-office-search-results');
            const attach=office=>{if(confirm(label('attach_office_confirm')+' '+office.name+' → '+site.name))linkOffice(office.id,site.id);};
            const renderHits=()=>{hits.replaceChildren();const query=search.value.toLocaleLowerCase(),matches=pending.filter(office=>[office.name,office.primary_city,office.city,office.tax_number].join(' ').toLocaleLowerCase().includes(query)).slice(0,8);matches.forEach(office=>hits.append(button(office.name+((office.primary_city||office.city)?' · '+(office.primary_city||office.city):''),()=>attach(office),'dr-office-search-hit')));if(!matches.length&&query)hits.append(node('small',label('empty'),'dr-hint'));};
            search.addEventListener('input',renderHits);search.addEventListener('focus',renderHits);if(armedOffice){const selected=activeOffices.find(office=>Number(office.id)===Number(armedOffice));if(selected){const assign=button(label('assign_office_here')+' '+selected.name,()=>attach(selected),'btn btn-sm btn-primary');add.append(assign);}}card.append(add);target.append(card);
        });
        if(!target.children.length)target.append(node('p',label('no_route'),'dr-hint'));
    }
    function members() {return hubRows('members');}
    function memberships(member) {return Array.isArray(member.memberships)?member.memberships:(member.office_ids||[]).map(id=>({office_id:id}));}
    function memberSites(member) {const ids=(member.office_ids || memberships(member).map(m=>m.office_id)).map(Number);return hubRows('office_sites').filter(s=>ids.includes(Number(s.office_id)));}
    function filterMembers() {
        return members().filter(member=>{
            const links=memberships(member),sites=memberSites(member),query=[member.name,member.surname,member.email,member.phone,member.company_name,member.city,...(member.office_names||[])].join(' ').toLocaleLowerCase();
            if(filters.query&&!query.includes(filters.query.toLocaleLowerCase()))return false;
            if(filters.office&&!links.some(m=>Number(m.office_id)===Number(filters.office)))return false;
            if(filters.department&&!links.some(m=>Number(m.department_id)===Number(filters.department)))return false;
            if(filters.site&&!sites.some(s=>Number(s.delivery_site_id)===Number(filters.site)))return false;
            if(filters.route&&!sites.some(s=>(s.route_ids || (s.route_id?[s.route_id]:[])).map(Number).includes(Number(filters.route))))return false;
            if(filters.phone&&(Boolean(member.phone)!==(filters.phone==='yes')))return false;
            if(filters.email&&(Boolean(member.email)!==(filters.email==='yes')))return false;
            if(filters.delivery&&Boolean(Number(member.office_delivery))!==(filters.delivery==='yes'))return false;
            return true;
        });
    }
    function renderClientFilters() {
        const box=q('#dr-client-filters'),quick=q('#dr-client-quick-filters');box.replaceChildren();quick.replaceChildren();
        const fields=[['query','member_search','search',null],['route','route','select',choices(activeRoutes())],['site','sites','select',choices(rows('sites'))],['office','office','select',choices(hubRows('offices'))],['department','department','select',hubRows('departments').map(d=>({value:d.id,label:d.name+' · '+officeName(d.office_id)}))]];
        fields.forEach(([key,title,type,list])=>{const input=field(box,title,filters[key],type,{choices:list?[{value:'',label:label('all')},...list]:[],wide:key==='query'});if(key==='query'){input.placeholder=label('member_search');input.setAttribute('aria-label',label('member_search'));}input.addEventListener(type==='select'?'change':'input',()=>{filters[key]=input.value;clientLimit=100;renderClients();});});
        const toggle=(key,value,text)=>{const active=filters[key]===value,control=button(text,()=>{filters[key]=active?'':value;clientLimit=100;renderClientFilters();renderClients();},'dr-client-toggle'+(active?' is-active':''));control.setAttribute('aria-pressed',String(active));quick.append(control);};
        toggle('delivery','yes',label('office_delivery'));toggle('phone','yes',label('has_phone'));toggle('phone','no',label('no_phone'));toggle('email','yes',label('has_email'));toggle('email','no',label('no_email'));
        q('#dr-client-reset').onclick=()=>{Object.keys(filters).forEach(k=>filters[k]='');clientLimit=100;renderClientFilters();renderClients();};
        q('#dr-client-vies-all').onclick=async event=>{const trigger=event.currentTarget;trigger.disabled=true;try{const vats=[...new Set(filterMembers().slice(0,clientLimit).map(m=>m.tax_number).filter(Boolean))];for(let i=0;i<vats.length;i+=4)await Promise.all(vats.slice(i,i+4).map(checkVies));renderClients();}finally{trigger.disabled=false;}};
    }
    async function checkVies(vat) {
        try {const response=await fetch(root+'/ajax/offices/vies',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({vat_number:vat,_csrf:state().csrf})});const result=await response.json();if(!response.ok||result.success!==true)throw Error();viesResults.set(vat,{text:label('vies_valid'),at:new Date().toLocaleString()});}
        catch(error){viesResults.set(vat,{text:label('vies_unavailable'),at:new Date().toLocaleString()});}
    }
    async function assignMemberToOffice(member,officeId,departmentId=null) {
        try {await mutate('membership',{action:'add',client_id:Number(member.client_id),office_id:Number(officeId),department_id:departmentId?Number(departmentId):null});await refresh();message(q('#dr-hub-message'),label('saved'));}
        catch(error){message(q('#dr-hub-message'),errorText(error),true);}
    }
    async function toggleOfficeDelivery(member) {
        if(Number(member.office_delivery)){
            if(!confirm(label('office_delivery_disable_confirm')))return;
            try{await mutate('office-delivery',{client_id:Number(member.client_id),enabled:0});await refresh();message(q('#dr-hub-message'),label('office_delivery_disabled'));}
            catch(error){message(q('#dr-hub-message'),errorText(error),true);}
            return;
        }
        openOfficeDeliveryForm(member);
    }
    function openOfficeDeliveryForm(member) {
        const officeIds=new Set(memberships(member).map(link=>Number(link.office_id)));
        const options=hubRows('office_sites').filter(link=>officeIds.has(Number(link.office_id))&&Number(link.active ?? 1)&&link.delivery_site_id!=null).map(link=>{
            const site=rows('sites').find(item=>Number(item.id)===Number(link.delivery_site_id));
            const route=activeRoutes().find(item=>(item.site_ids||[]).map(Number).includes(Number(link.delivery_site_id)));
            return {value:link.id,label:[officeName(link.office_id),site?.name || link.name,route?.name || label('office_delivery_no_route')].filter(Boolean).join(' — '),site,route};
        });
        openDialog('office_delivery_form',async data=>{await mutate('office-delivery',{client_id:Number(member.client_id),enabled:1,office_site_id:Number(data.office_site_id)});});
        dialog.querySelector('button[type="submit"]').textContent=label('office_delivery_activate');
        dialogFields.append(node('p',memberName(member)+' — '+label('office_delivery_form_hint'),'dr-hint dr-wide'));
        const select=field(dialogFields,'office_delivery_site','','select',{name:'office_site_id',required:true,choices:[{value:'',label:options.length?label('office_delivery_choose_site'):label('office_delivery_no_sites')},...options]});
        const details=node('section',null,'dr-office-delivery-preview dr-wide');
        const addSite=button('+ '+label('new_site'),()=>{dialog.close();selectTab('sites');builder.openSite();},'btn btn-outline-secondary btn-sm');
        const row=node('div',null,'dr-office-delivery-form-actions dr-wide');row.append(details,addSite);dialogFields.append(row);
        const update=()=>{const option=options.find(item=>String(item.value)===String(select.value));details.replaceChildren();details.append(node('strong',label('office_delivery_route')),node('p',option?[option.site?.name,option.route?.name || label('office_delivery_no_route')].filter(Boolean).join(' — '):label('office_delivery_choose_site_hint')));};
        select.addEventListener('change',update);update();
    }
    function renderClients() {
        const data=filterMembers(),counts=q('#dr-client-counts'),target=q('#dr-client-list');counts.replaceChildren();target.replaceChildren();
        [[data.length,'members'],[data.filter(m=>memberships(m).length).length,'with_office'],[data.filter(m=>Number(m.office_delivery)).length,'office_delivery'],[data.filter(m=>m.phone).length,'has_phone'],[data.filter(m=>m.email).length,'has_email']].forEach(([n,key])=>{const card=node('div',null,'dr-client-count');card.append(node('span',label(key)),node('strong',n));counts.append(card);});
        q('#dr-client-total').textContent=data.length+' '+label('members')+(data.length>clientLimit?' · '+clientLimit+' '+label('shown'):'');
        const wrap=node('div',null,'dr-client-table-wrap'),tableEl=node('table',null,'dr-client-table'),thead=node('thead'),header=node('tr'),tbody=node('tbody');['name','company','vat','contact','office','actions'].forEach(key=>header.append(node('th',label(key))));thead.append(header);
        data.slice(0,clientLimit).forEach(member=>{const tr=node('tr'),name=cell(tr,memberName(member)),company=cell(tr),vat=cell(tr),contact=cell(tr),offices=cell(tr),actions=cell(tr);name.className='dr-client-name';name.append(node('strong',memberName(member)),node('small',Number(member.active ?? 1)?label('active'):label('archived')));
            if(member.company_name)company.append(node('span',member.company_name,'dr-client-company'));else company.textContent='—';
            if(member.tax_number){vat.append(node('span',member.tax_number,'dr-client-vat'));const checked=viesResults.get(member.tax_number),control=button(checked?.text || label('vies_check'),async event=>{event.currentTarget.disabled=true;await checkVies(member.tax_number);renderClients();},'dr-client-vies');if(checked)control.title=checked.at;vat.append(control);}else vat.textContent='—';
            contact.append(node('span',member.email || '—'),node('small',[member.phone,[member.street,member.street_number,member.zip,member.city].filter(Boolean).join(' ')].filter(Boolean).join(' · ') || label('no_contact')));
            const officeChips=node('div',null,'dr-client-offices');memberships(member).forEach(link=>{const chip=node('span',officeName(link.office_id),'dr-client-office-chip');officeChips.append(chip);});if((member.department_names||[]).length)officeChips.append(node('small',(member.department_names||[]).join(' · ')));const assignSelect=node('select',null,'form-select form-select-sm dr-client-office-select');assignSelect.append(node('option',label('assign_office')));assignSelect.options[0].value='';hubRows('offices').filter(office=>!memberships(member).some(link=>Number(link.office_id)===Number(office.id))).forEach(office=>{const option=node('option',office.name);option.value=office.id;assignSelect.append(option);});assignSelect.disabled=assignSelect.options.length===1;assignSelect.addEventListener('change',()=>{if(assignSelect.value)assignMemberToOffice(member,assignSelect.value);assignSelect.value='';});officeChips.append(assignSelect);offices.append(officeChips);
            actions.className='dr-client-actions';const delivery=button('🚚',()=>toggleOfficeDelivery(member),'btn btn-sm '+(Number(member.office_delivery)?'btn-primary':'btn-outline-secondary'));delivery.title=label(Number(member.office_delivery)?'office_delivery_disable':'office_delivery_form');delivery.setAttribute('aria-label',delivery.title);actions.append(delivery,button(label('details'),()=>memberDetails(member),'btn btn-sm btn-outline-secondary'),button(label('edit'),()=>editMember(member),'btn btn-sm btn-outline-secondary'));tbody.append(tr);
        });
        if(!tbody.children.length){const row=node('tr'),empty=node('td',label('empty'));empty.colSpan=6;empty.className='dr-client-empty';row.append(empty);tbody.append(row);}tableEl.append(thead,tbody);wrap.append(tableEl);target.append(wrap);
        if(data.length>clientLimit)target.append(button(label('show_more'),()=>{clientLimit+=200;renderClients();},'btn btn-outline-secondary dr-client-more'));
    }
    async function saveMemberDetails(member,data) {
        try {await mutate('member-save',{client_id:Number(member.client_id),...data});Object.assign(member,data);await refresh();message(dialogError,label('saved'));}
        catch(error){message(dialogError,errorText(error),true);}
    }
    async function saveMemberStatus(member,data) {
        try {await mutate('member-status',{client_id:Number(member.client_id),...data});Object.assign(member,data);await refresh();memberDetails(member);}
        catch(error){message(dialogError,errorText(error),true);}
    }
    function memberDetails(member) {
        openDialog('member_details',null);
        const header=node('section',null,'dr-member-header dr-wide'),identity=node('div'),badges=node('div',null,'dr-member-badges');
        identity.append(node('strong',memberName(member)),node('p',[member.email,member.phone,[member.street,member.street_number,member.zip,member.city].filter(Boolean).join(' ')].filter(Boolean).join(' · ')));
        [[Number(member.blocked)?'blocked':'active',Number(member.blocked)?label('client_blocked'):label('active')],[Number(member.is_b2b)?'b2b':'b2c',Number(member.is_b2b)?label('business_customer'):label('individual_customer')],[Number(member.office_delivery)?'delivery':'neutral',Number(member.office_delivery)?label('office_delivery'):label('no_office_delivery')]].forEach(([kind,text])=>badges.append(node('span',text,'dr-member-badge is-'+kind)));header.append(identity,badges);dialogFields.append(header);
        const stats=node('section',null,'dr-member-stats dr-wide');[[member.orders_count || 0,label('orders')],[Number(member.orders_total || 0).toFixed(2)+' '+(state().currency_symbol || '€'),label('webshop_total')],[member.last_order || '—',label('last_order')],[Number(member.orders_count || 0)>=2?label('recurring'):label('occasional'),label('recurrence')]].forEach(([value,title])=>{const card=node('div');card.append(node('strong',String(value)),node('span',title));stats.append(card);});dialogFields.append(stats);
        const postal=node('section',null,'dr-member-row dr-wide'),postalText=node('div'),zip=node('input',null,'form-control');zip.type='text';zip.maxLength=15;zip.value=member.zip || '';postalText.append(node('strong',label('postal_code')),node('p',label('postal_code_hint')));const zipSave=button(label('save'),()=>saveMemberDetails(member,{zip:zip.value}),'btn btn-outline-secondary btn-sm');postal.append(postalText,zip,zipSave);dialogFields.append(postal);
        const account=node('section',null,'dr-member-section dr-wide'),blockRow=node('div',null,'dr-member-row'),blockText=node('div');blockText.append(node('strong',label('client_blocked')),node('p',label('client_blocked_hint')));blockRow.append(blockText,button(Number(member.blocked)?label('unblock_client'):label('block_client'),()=>saveMemberStatus(member,{blocked:Number(member.blocked)?0:1}),'btn btn-sm '+(Number(member.blocked)?'btn-outline-secondary':'btn-outline-danger')));account.append(blockRow);
        const billing=node('div',null,'dr-member-row'),billingText=node('div'),vat=node('input',null,'form-control');vat.type='text';vat.placeholder='BE0123456789';vat.value=member.tax_number || '';const vies=button(label('vies_check'),async()=>{await checkVies(vat.value);memberDetails(member);},'btn btn-sm btn-outline-secondary');const billingSave=button(label('save_billing'),async()=>{if(!vat.value.trim()){message(dialogError,label('vat_required'),true);return;}await saveMemberDetails(member,{tax_number:vat.value.trim()});await saveMemberStatus(member,{is_b2b:1});},'btn btn-sm btn-primary');billingText.append(node('strong',label('business_billing')),node('p',label('business_billing_hint')));const billingActions=node('div',null,'dr-member-inline-actions');billingActions.append(vat,vies,billingSave);billing.append(billingText,billingActions);account.append(billing);dialogFields.append(account);
        const office=node('section',null,'dr-member-section dr-wide'),officeRow=node('div',null,'dr-member-row'),officeText=node('div');officeText.append(node('strong',label('office_delivery')),node('p',label('office_delivery_form_hint')));officeRow.append(officeText,button(Number(member.office_delivery)?label('office_delivery_disable'):label('office_delivery_activate'),()=>toggleOfficeDelivery(member),'btn btn-sm '+(Number(member.office_delivery)?'btn-outline-secondary':'btn-primary')));office.append(officeRow);dialogFields.append(office);
        const footer=node('section',null,'dr-member-section dr-wide'),note=node('p',label('member_form_voucher_note'),'dr-hint');footer.append(note,button(label('edit'),()=>editMember(member),'btn btn-outline-secondary btn-sm'));dialogFields.append(footer);
    }
    function editMember(member) {
        openDialog('edit_member',async data=>{await mutate('member-save',{...data,client_id:Number(member.client_id)});});
        dialogFields.append(node('p',label('member_edit_hint'),'alert alert-info dr-wide'));
        ['name','surname','email','phone','street','street_number','zip','city'].forEach(key=>field(dialogFields,key,member[key] || '',key==='email'?'email':'text',{required:key==='name'||key==='surname',maxLength:key==='email'?190:150}));
    }
    function editMembership(member=null) {
        const initial=member || members()[0];
        openDialog('manage_membership',async data=>{await mutate('membership',{action:'add',client_id:Number(data.client_id),office_id:Number(data.office_id),department_id:data.department_id?Number(data.department_id):null});document.dispatchEvent(new CustomEvent('delivery:offices-refresh'));});
        const clientSelect=field(dialogFields,'name',initial?.client_id || '','select',{name:'client_id',required:true,choices:[{value:'',label:label('choose_member')},...members().map(m=>({value:m.client_id,label:memberName(m)+(m.email?' · '+m.email:'')}))]});
        const current=node('div',null,'dr-wide'),officeSelect=field(dialogFields,'office','','select',{name:'office_id',required:true,choices:[{value:'',label:label('add_office')},...choices(hubRows('offices'))]});
        const department=field(dialogFields,'department','','select',{name:'department_id',choices:[{value:'',label:'—'}]});dialogFields.append(current,node('p',label('membership_hint'),'dr-hint dr-wide'));
        function showLinks(){current.replaceChildren();const m=members().find(m=>Number(m.client_id)===Number(clientSelect.value));if(!m)return;memberships(m).forEach(link=>{const row=node('div',null,'dr-unassigned-row');row.append(node('span',officeName(link.office_id)+(link.department_id?' · '+(hubRows('departments').find(d=>Number(d.id)===Number(link.department_id))?.name || ''):'')),button(label('remove_membership'),async()=>{if(!confirm(label('remove_membership_confirm')))return;try{await mutate('membership',{action:'remove',client_id:m.client_id,office_id:link.office_id});await refresh();document.dispatchEvent(new CustomEvent('delivery:offices-refresh'));showLinks();}catch(error){message(dialogError,errorText(error),true);}},'btn btn-sm btn-outline-danger'));current.append(row);});}
        function showDepartments(){department.replaceChildren();[{value:'',label:'—'},...choices(hubRows('departments').filter(d=>Number(d.office_id)===Number(officeSelect.value)))].forEach(item=>{const option=node('option',item.label);option.value=item.value;department.append(option);});}
        clientSelect.addEventListener('change',showLinks);officeSelect.addEventListener('change',showDepartments);showLinks();
    }
    function renderHub() {renderSchedules();renderPlaces();renderOfficeSites();renderClientFilters();renderClients();const counts={routes:activeRoutes().length,sites:rows('sites').filter(s=>Number(s.active ?? 1)).length,offices:hubRows('offices').length,clients:members().length};Object.entries(counts).forEach(([key,value])=>q('[data-hub-count="'+key+'"]').textContent=key==='routes'||key==='sites'||loaded?value:'—');}
    function selectTab(tab) {
        if(tab==='toures'||tab==='tournees')tab='routes';
        if(!['routes','sites','offices','clients'].includes(tab))tab='routes';
        document.querySelectorAll('[data-hub-pane]').forEach(p=>p.hidden=p.dataset.hubPane!==tab);
        document.querySelectorAll('[data-hub-tab]').forEach(b=>b.setAttribute('aria-current',b.dataset.hubTab===tab?'page':'false'));
        const url=new URL(location.href);url.searchParams.set('tab',tab==='routes'?'tournees':tab);history.replaceState(null,'',url.pathname+url.search+url.hash);
        if(tab==='routes')setTimeout(()=>builder.refreshMap(),0);
    }
    document.querySelectorAll('[data-hub-tab]').forEach(button=>button.addEventListener('click',()=>selectTab(button.dataset.hubTab)));
    document.querySelectorAll('[data-hub-close]').forEach(button=>button.addEventListener('click',()=>{if(!mutationBusy)dialog.close();}));
    dialog.addEventListener('cancel',event=>{if(mutationBusy)event.preventDefault();});
    dialog.querySelector('form').addEventListener('submit',async event=>{event.preventDefault();if(!onSubmit||mutationBusy)return;const submit=dialog.querySelector('button[type="submit"]');submit.disabled=true;try{await onSubmit(values(event.target));dialog.close();await refresh();message(q('#dr-hub-message'),label('saved'));}catch(error){message(dialogError,errorText(error),true);}finally{submit.disabled=false;}});
    q('#dr-schedule-new').addEventListener('click',()=>editSchedule());q('#dr-closure-new').addEventListener('click',()=>editClosure());q('#dr-hub-site-new').addEventListener('click',()=>builder.openSite());q('#dr-hub-site-search').addEventListener('input',renderPlaces);q('#dr-hub-refresh').addEventListener('click',()=>refresh().catch(error=>message(q('#dr-hub-message'),errorText(error),true)));q('#dr-hub-office-new').addEventListener('click',()=>q('#offices-app [data-new-office]')?.click());
    document.addEventListener('delivery:render',()=>{if(loaded)renderHub();});document.addEventListener('offices:saved',()=>refresh().catch(error=>message(q('#dr-hub-message'),errorText(error),true)));
    selectTab(new URLSearchParams(location.search).get('tab') || 'routes');renderHub();load();
})();
