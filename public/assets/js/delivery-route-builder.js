(function () {
    'use strict';
    const boot = document.getElementById('dr-bootstrap');
    if (!boot) return;
    const state = JSON.parse(boot.textContent), t = state.t, root = state.root || '', endpoint = root + '/ajax/client-orders/delivery-routes';
    const q = (s, parent = document) => parent.querySelector(s);
    const node = (tag, text, cls) => {const el = document.createElement(tag); if (text != null) el.textContent = text; if (cls) el.className = cls; return el;};
    const label = key => t['delivery_' + ({start_time:'start'}[key] || key)] || t[key] || key;
    const button = (text, action, cls = 'btn btn-sm btn-outline-secondary') => {const b = node('button', text, cls); b.type = 'button'; b.addEventListener('click', action); return b;};
    const copy = value => JSON.parse(JSON.stringify(value));
    const copySite = value => ({...copy(value),office_id:value.office_id || value.office_ids?.[0] || null});
    let selected = state.routes?.[0]?.id, draft, mode, busy = false, preview = null, revision = 0, map, layer;
    const calculatedRoutes = new Map();
    let overviewRevision = 0, dashboardBusy = false;
    const dialog = q('#dr-modal');
    const modal = () => bootstrap.Modal.getInstance(dialog) || new bootstrap.Modal(dialog);
    const items = key => Array.isArray(state[key]) ? state[key].filter(item=>key!=='sites'||Number(item.active ?? 1)!==0) : [];
    const route = () => items('routes').find(r => String(r.id) === String(selected));
    const routeSites = r => (r?.site_ids || []).map(id => items('sites').find(s => String(s.id) === String(id))).filter(Boolean);
    const days = value => (Array.isArray(value) ? value : String(value || '').split(',')).map(Number).filter(Boolean);
    const notice = (target, text, error = false) => {
        target.replaceChildren();
        if (text) target.append(node('div', text, 'alert alert-' + (error ? 'danger' : 'success')));
        if (error && text) {target.tabIndex = -1;target.scrollIntoView({block:'nearest'});target.focus({preventScroll:true});}
    };
    async function request(path, payload, base = endpoint) {
        const response = await fetch(base + path, {method: payload ? 'POST' : 'GET', credentials: 'same-origin', headers: payload ? {'Content-Type':'application/json','X-CSRF-Token':state.csrf} : {}, ...(payload ? {body:JSON.stringify(payload)} : {})});
        const result = await response.json();
        if (!response.ok || result.ok === false || result.success === false) throw new Error(label(result.error || 'delivery_error'));
        return result.data || result;
    }
    async function reload() {overviewRevision++;calculatedRoutes.clear();render();Object.assign(state, await request('?date=' + encodeURIComponent(state.date))); if (!route()) selected = items('routes')[0]?.id; render();}
    function invalidate() {revision++; preview = null; q('#dr-preview')?.replaceChildren();q('#dr-form-error').replaceChildren();}
    function field(parent, key, value, type = 'text', change, opts = {}) {
        const wrap = node('label', label(key), opts.wide ? 'dr-wide' : '');
        const input = node(type === 'select' ? 'select' : 'input', null, type === 'select' ? 'form-select' : 'form-control');
        input.name = key;
        if (type === 'select') (opts.choices || []).forEach(o => {const option = node('option', o.label); option.value = o.value; input.append(option);}); else input.type = type;
        input.value = value ?? ''; if (opts.required) input.required = true;
        if (type === 'number') {input.min = key === 'max_orders' || key === 'max_offices' ? '1' : '0'; input.step = opts.step || '1';}
        if (type === 'text') input.maxLength = key === 'short_name' ? 50 : key === 'postcodes' ? 2000 : key === 'address' || key === 'depot_address' ? 500 : 160;
        input.addEventListener(type === 'select' ? 'change' : 'input', () => {change(input.value); invalidate();});
        wrap.append(input); parent.append(wrap); return input;
    }
    function section(title) {const s = node('section', null, 'dr-step');s.append(node('h3', title));q('#dr-fields').append(s);return s;}
    function render() {
        const r = route(), search = q('#dr-search').value.toLowerCase();
        const assigned = new Set(items('routes').filter(x => Number(x.active)).flatMap(x => x.site_ids || []).map(String));
        q('#dr-stats').replaceChildren();
        [[items('routes').filter(x => Number(x.active)).length,'active_routes'],[items('sites').length,'sites'],[items('assignments').length,'assigned_orders'],[items('sites').filter(x => !assigned.has(String(x.id))).length,'unassigned_sites']].forEach(([n,key]) => {const card = node('div', null, 'dr-stat');card.append(node('strong', n),node('span',label(key)));q('#dr-stats').append(card);});
        q('#dr-routes').replaceChildren();
        items('routes').filter(x => [x.name,x.vehicle,x.driver,...routeSites(x).map(s => s.address)].join(' ').toLowerCase().includes(search)).forEach(x => {
            const tile=node('article',null,'dr-route-tile'),color=/^#[0-9a-f]{6}$/i.test(x.color || '')?x.color:'#8a263a',isSelected=String(x.id)===String(selected),sites=routeSites(x),calculation=savedCalculation(x);
            tile.style.setProperty('--route-color',color);tile.setAttribute('data-route-id',String(x.id));tile.setAttribute('aria-current',isSelected?'true':'false');
            tile.addEventListener('click',()=>{if(String(selected)!==String(x.id)){selected=x.id;render();}});
            const compact=(symbol,title,action,variant='')=>{const control=node('button',symbol,'dr-route-icon '+variant);control.type='button';control.title=title;control.setAttribute('aria-label',title);control.addEventListener('click',event=>{event.stopPropagation();action();});return control;};
            const head=node('div',null,'dr-route-tile-head'),identity=node('button',null,'dr-route-identity'),dot=node('i',null,'dr-route-color-dot'),title=node('strong',x.name),actions=node('div',null,'dr-route-tile-actions');
            identity.type='button';identity.addEventListener('click',event=>{event.stopPropagation();selected=x.id;render();});dot.style.backgroundColor=color;title.title=x.name;identity.append(dot,title);head.append(identity);
            actions.append(
                compact(Number(x.active)?'●':'○',label(Number(x.active)?'active':'archived'),()=>updateSavedRoute(x,payload=>payload.route.active=Number(x.active)?0:1),Number(x.active)?'is-active':''),
                compact('🗺',label('map'),()=>{selected=x.id;render();selectVisualization('map');q('#dr-map-view').scrollIntoView({behavior:'smooth',block:'center'});}),
                compact('✎',label('edit'),()=>openRoute(x)),
                compact('×',label('delete'),()=>archive(x),'is-danger')
            );head.append(actions);tile.append(head);
            const duration=node('p',[String(x.start_time || '').slice(0,5),calculation ? calculation.km+' km · '+calculation.minutes+' min' : [x.vehicle,x.driver].filter(Boolean).join(' · ')].filter(Boolean).join(' · '),'dr-route-duration');tile.append(duration);
            const officeCount=new Set(sites.flatMap(s=>s.office_ids || (s.office_id?[s.office_id]:[]))).size,meta=node('div',null,'dr-route-pills'),capacity=node('span',officeCount+(x.max_offices?' / '+x.max_offices:'')+' '+label('offices'),'dr-route-pill'),siteCount=node('span',sites.length+' '+label('sites'),'dr-route-pill');
            if(x.max_offices&&officeCount>Number(x.max_offices))capacity.classList.add('is-over');meta.append(capacity,siteCount);if(!Number(x.active))meta.append(node('span',label('archived'),'dr-route-pill is-muted'));tile.append(meta);
            const stops=node('div',null,'dr-route-tile-stops');sites.forEach((site,index)=>{const stop=node('div',null,'dr-route-tile-stop'),stopHead=node('div',null,'dr-route-stop-heading'),stopIdentity=node('span',null,'dr-route-stop-identity'),number=node('span',String(index+1),'dr-route-stop-number'),name=node('strong',site.name),controls=node('span',null,'dr-route-stop-actions');
                stopIdentity.append(number,name);const move=d=>{const next=index+d;if(next<0||next>=sites.length)return;updateSavedRoute(x,p=>{[p.sites[index],p.sites[next]]=[p.sites[next],p.sites[index]];});};
                const up=compact('↑',label('move_up'),()=>move(-1)),down=compact('↓',label('move_down'),()=>move(1)),detach=compact('×',label('remove_stop'),()=>updateSavedRoute(x,p=>p.sites.splice(index,1)),'is-plain');up.disabled=index===0;down.disabled=index===sites.length-1;controls.append(up,down,detach);stopHead.append(stopIdentity,controls);stop.append(stopHead);
                const officeNames=(site.office_ids || (site.office_id?[site.office_id]:[])).map(id=>items('offices').find(o=>Number(o.id)===Number(id))?.name).filter(Boolean);stop.append(node('small',officeNames.length?officeNames.join(' · '):site.address || '—'));stops.append(stop);});
            if(!sites.length)stops.append(node('p',label('empty'),'dr-route-stops-empty'));tile.append(stops);
            const picker=node('select',null,'form-select form-select-sm dr-route-site-picker');picker.setAttribute('aria-label',label('existing_site'));const placeholder=node('option',label('choose_site'));placeholder.value='';picker.append(placeholder);items('sites').filter(site=>!(x.site_ids||[]).map(Number).includes(Number(site.id))).forEach(site=>{const option=node('option',site.name);option.value=site.id;picker.append(option);});picker.disabled=!Number(x.active);picker.addEventListener('click',event=>event.stopPropagation());picker.addEventListener('change',()=>{if(picker.value){openRoute(x);addExisting(picker.value);}picker.value='';});
            tile.append(picker);q('#dr-routes').append(tile);
        });
        if (!q('#dr-routes').children.length) q('#dr-routes').append(node('p',label('empty'),'text-muted'));
        q('#dr-unassigned').replaceChildren();
        items('sites').filter(s => !assigned.has(String(s.id)) && [s.name,s.address].join(' ').toLowerCase().includes(search)).forEach(s => {const row = node('div',null,'dr-unassigned-row');row.append(node('strong',s.name),node('small',s.address)); const b = button(label('add_selected'),()=>{openRoute(r);addExisting(s.id);});b.disabled = !r || !Number(r.active);row.append(b);q('#dr-unassigned').append(row);});
        q('#dr-selected').replaceChildren();q('#dr-timeline').replaceChildren();q('#dr-assignments').replaceChildren();
        if (r) {
            const head = node('div',null,'dr-route-heading'), actions = node('div',null,'dr-actions');actions.append(button(dashboardBusy?label('loading'):label('calculate'),()=>calculateSaved(r)),button(label('edit'),()=>openRoute(r)),button(label('delete'),()=>archive(r),'btn btn-sm btn-outline-danger'));
            head.append(node('h2',r.name,'fs-4'),actions);q('#dr-selected').append(head,node('p',[r.depot_address,r.driver,r.vehicle].filter(Boolean).join(' · '),'text-muted'));
            q('#dr-selected').append(node('p',label('dashboard_calculation_hint'),'dr-hint'));
            renderTimeline(r);
            items('assignments').filter(a => String(a.route_id) === String(r.id)).forEach(a => {const row = node('div',null,'dr-unassigned-row');row.append(node('span','#'+a.id_order+' · '+a.pick_up_datetime+(Number(a.stale)?' · '+label('stale'):'')),button(label('unassign'),async()=>{try{await request('/assignment',{date:state.date,id_order:a.id_order,route_id:0});await reload();}catch(e){notice(q('#dr-message'),e.message,true);}}));q('#dr-assignments').append(row);});
        } else q('#dr-selected').append(node('p',label('empty')));
        drawMap();q('#dr-print').href = root+'/client-orders/delivery-routes/print?date='+encodeURIComponent(state.date);
        document.dispatchEvent(new CustomEvent('delivery:render'));
    }
    function savedPayload(r) {return {date:state.date,use_schedule:1,route:{...copy(r),weekdays:days(r.weekdays)},sites:routeSites(r).map(copySite),optimize:0};}
    async function updateSavedRoute(r,change) {
        if(busy)return;
        const payload={route:{...copy(r),weekdays:days(r.weekdays)},sites:routeSites(r).map(copySite)};change(payload);busy=true;
        try{await request('/wizard',payload);await reload();notice(q('#dr-message'),label('saved'));}
        catch(error){notice(q('#dr-message'),error.message,true);}finally{busy=false;}
    }
    function savedSignature(r) {return JSON.stringify([state.date,savedPayload(r),items('offices')]);}
    function savedCalculation(r) {
        if(!r)return null;
        const cached=calculatedRoutes.get(String(r.id));
        return cached&&cached.signature===savedSignature(r)?cached.result:null;
    }
    async function calculateSaved(r) {
        if(dashboardBusy)return;
        const signature=savedSignature(r), generation=overviewRevision;
        dashboardBusy=true;render();
        try {
            const result=await request('/preview',savedPayload(r));
            if(generation!==overviewRevision)return;
            const current=items('routes').find(x=>String(x.id)===String(r.id));
            if(current&&savedSignature(current)===signature)calculatedRoutes.set(String(r.id),{signature,result});
        } catch(error) {notice(q('#dr-message'),error.message,true);}
        finally {dashboardBusy=false;render();}
    }
    function renderTimeline(r) {
        const box=q('#dr-timeline'), result=savedCalculation(r), currency=state.currency_symbol || '';
        box.append(node('p',label(result?'calculated_session':'timeline_hint'),'dr-hint'));
        renderDayTimeline(box,r);
        if(result) {
            const metrics=node('div',null,'dr-preview');
            metrics.append(node('strong',result.km+' km · '+label('travel')+': '+result.minutes+' min · '+label('total_time')+': '+(result.total_minutes ?? '—')+' min'));
            metrics.append(node('p',label('base_cost')+': '+result.base_cost+' '+currency+' · '+label('distance_cost')+': '+result.distance_cost+' '+currency+' · '+label('cost')+': '+result.cost+' '+currency));
            if(result.schedule_complete===false)metrics.append(node('p',label('incomplete_schedule'),'text-warning'));
            box.append(metrics);
        }
        const departure=node('div',null,'dr-timeline-stop dr-depot-stop');departure.append(node('strong',String(result?.start_time || r.start_time || '').slice(0,5)+' · '+label('depot')),node('p',r.depot_address || '—'));box.append(departure);
        const stops=result?.stops || routeSites(r);
        stops.forEach((s,i)=>{
            const office=items('offices').find(o=>String(o.id)===String(s.office_id || s.office_ids?.[0]));
            const stop=node('div',null,'dr-timeline-stop');
            if(result)stop.append(node('div',label('arrival')+': '+(s.arrival || '—'),'dr-time'));
            stop.append(node('strong',(i+1)+'. '+s.name),node('p',s.address));
            const badges=node('div',null,'dr-actions');
            if(result)badges.append(node('span',label('travel')+': '+s.travel_minutes+' min','dr-badge'));
            badges.append(node('span',label('access')+': '+s.access_minutes+' min','dr-badge'));
            if(office || s.office_id)badges.append(node('span',label('drop_time')+': '+(s.drop_minutes ?? office?.drop_minutes ?? '—')+' min','dr-badge'));
            if(result&&s.office_id)badges.append(node('span',label('waiting')+': '+(s.wait_minutes ?? '—')+' min','dr-badge'));
            stop.append(badges);
            const windowStart=s.delivery_window_start || office?.delivery_window_start, windowEnd=s.delivery_window_end || office?.delivery_window_end;
            if(windowStart || windowEnd)stop.append(node('p',label('delivery_window')+': '+(windowStart || '—')+' – '+(windowEnd || '—')));
            if(s.service_start)stop.append(node('p',label('service_start')+': '+s.service_start));
            if(s.late===true)stop.append(node('strong',label('late'),'text-danger'));
            if(s.notice)stop.append(node('p',label('incomplete_schedule'),'text-warning'));
            box.append(stop);
        });
        if(Number(r.return_to_depot)){const back=node('div',null,'dr-timeline-stop dr-depot-stop');back.append(node('strong',label('return')),node('p',r.depot_address || '—'));box.append(back);}
    }
    function renderDayTimeline(box,selectedRoute) {
        const routes=items('routes').filter(r=>Number(r.active));
        if(!routes.length)return;
        const toMinutes=value=>{const parts=String(value || '08:00').slice(0,5).split(':').map(Number);return (parts[0] || 0)*60+(parts[1] || 0);};
        const durations=routes.map(r=>{
            const result=savedCalculation(r);
            return Math.max(30,Number(result?.total_minutes || result?.minutes || 0) || routeSites(r).reduce((sum,site)=>sum+Number(site.access_minutes || 0)+15,20));
        });
        const starts=routes.map(r=>toMinutes(r.start_time));
        const from=Math.min(...starts),to=Math.max(...starts.map((start,index)=>start+durations[index]),from+60),span=Math.max(60,to-from);
        const title=node('h3',label('day_timeline'),'dr-day-timeline-title'),wrap=node('section',null,'dr-day-timeline'),axis=node('div',null,'dr-day-timeline-axis');
        title.tabIndex=-1;box.append(title,wrap);wrap.append(axis);
        for(let tick=Math.floor(from/60)*60;tick<=to;tick+=60){const mark=node('span',String(Math.floor(tick/60)).padStart(2,'0')+':00','dr-day-timeline-tick');mark.style.left=((tick-from)/span*100)+'%';axis.append(mark);}
        routes.forEach((route,index)=>{
            const row=node('button',null,'dr-day-timeline-row');row.type='button';row.setAttribute('aria-pressed',String(String(route.id)===String(selectedRoute.id)));row.addEventListener('click',()=>{selected=route.id;render();});
            const meta=node('span',null,'dr-day-timeline-meta'),dot=node('i',null,'dr-day-timeline-dot'),bar=node('span',null,'dr-day-timeline-bar');
            dot.style.backgroundColor=/^#[0-9a-f]{6}$/i.test(route.color || '')?route.color:'#8a263a';meta.append(dot,node('strong',route.name),node('small',String(route.start_time || '').slice(0,5)+' · '+routeSites(route).length+' '+label('sites')));
            const left=(starts[index]-from)/span*100,width=Math.max(2,durations[index]/span*100);bar.style.left=left+'%';bar.style.width=width+'%';bar.title=label(savedCalculation(route)?'calculated_session':'timeline_estimate');row.append(meta,bar);wrap.append(row);
        });
    }
    function drawMap() {
        const hasCoordinates=s=>s.latitude != null && s.latitude !== '' && s.longitude != null && s.longitude !== '' && Number.isFinite(+s.latitude) && Number.isFinite(+s.longitude);
        const selectedRoute=route(), stops=routeSites(selectedRoute);
        q('#dr-map-status').textContent=(stops.length-stops.filter(hasCoordinates).length)+' '+label('missing_coordinates');
        q('#dr-map-view .dr-hint').textContent=label('map_hint');
        if (!window.L) {q('#dr-map-status').textContent=label('map_unavailable');return;}
        if (!map) {map=L.map('dr-map').setView([50.85,4.35],8);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors',maxZoom:19}).addTo(map);layer=L.layerGroup().addTo(map);}
        layer.clearLayers();const allPoints=[],selectedPoints=[],assigned=new Set();
        const marker=(site,number,color,opacity,r)=>{
            const point=[+site.latitude,+site.longitude], badge=node('span',number,'dr-map-number');badge.style.backgroundColor=color;
            const icon=L.divIcon({className:'dr-map-icon',html:badge,iconSize:[28,28],iconAnchor:[14,14]});
            const pin=L.marker(point,{icon,opacity,zIndexOffset:r&&String(r.id)===String(selected)?500:0}).bindPopup(node('span',[r?.name,number+'. '+site.name,site.address].filter(Boolean).join(' · '))).addTo(layer);
            if(r)pin.on('click',()=>{selected=r.id;render();});allPoints.push(point);return point;
        };
        items('routes').filter(r=>Number(r.active)||String(r.id)===String(selected)).forEach(r=>{
            const isSelected=String(r.id)===String(selected), color=/^#[0-9a-f]{6}$/i.test(r.color || '')?r.color:'#8a263a', points=[];
            routeSites(r).forEach((site,index)=>{assigned.add(String(site.id));if(!hasCoordinates(site))return;points.push(marker(site,index+1,color,isSelected?1:0.45,r));});
            const result=savedCalculation(r), road=result?.encoded_polyline?decodePolyline(result.encoded_polyline):[];
            if(road.length)L.polyline(road,{color,opacity:isSelected?0.95:0.25,weight:isSelected?5:3}).addTo(layer);
            else if(points.length>1)L.polyline(points,{color,opacity:isSelected?0.9:0.25,dashArray:'5 8',weight:isSelected?4:2}).addTo(layer);
            if(isSelected)selectedPoints.push(...(road.length?road:points));
        });
        items('sites').filter(s=>!assigned.has(String(s.id))&&hasCoordinates(s)).forEach(s=>marker(s,'•','#777',0.7,null));
        const bounds=selectedPoints.length?selectedPoints:allPoints;
        if(bounds.length)map.fitBounds(L.latLngBounds(bounds),{padding:[35,35],maxZoom:14});
        setTimeout(()=>map.invalidateSize(),0);
    }
    async function archive(r) {if(!window.confirm(label('delete_confirm')+' '+r.name))return;try{await request('/delete',{id:r.id,version:r.version});await reload();notice(q('#dr-message'),label('saved'));}catch(e){notice(q('#dr-message'),e.message,true);}}
    function open(title,hint) {q('#dr-modal-title').textContent=label(title);q('#dr-modal-hint').textContent=label(hint);q('#dr-fields').replaceChildren();q('#dr-form-error').replaceChildren();q('#dr-save').hidden=false;preview=null;revision++;modal().show();}
    function newSite() {return {id:0,version:0,name:'',address:'',access_minutes:5,office_id:null,latitude:null,longitude:null,postal_code:'',city:'',place_id:''};}
    function openRoute(r,quick=false) {
        mode='route';draft={route:r?copy(r):{id:0,version:0,name:'',short_name:'',start_time:'06:00',weekdays:[1,2,3,4,5],vehicle:'',driver:'',color:'#8a263a',active:1,return_to_depot:1,max_orders:'',max_offices:'',base_cost:0,cost_per_km:0,postcodes:'',depot_address:state.depot_address || ''},sites:routeSites(r).map(copySite)};
        draft.route.weekdays=days(draft.route.weekdays);open(quick?'quick':'route_edit','wizard_hint');renderRoute(quick);
    }
    function renderRoute(quick) {
        q('#dr-fields').replaceChildren();const s=section('1 · '+label('title')),grid=node('div',null,'dr-grid');s.append(grid);
        const r=draft.route;
        [['name','text',true],['short_name','text'],['start_time','time',true],['vehicle','text'],['driver','text'],['color','color']].forEach(([k,type,required])=>field(grid,k,r[k],type,v=>r[k]=v,{required}));
        [['max_offices','number'],['max_orders','number'],['base_cost','number'],['cost_per_km','number'],['depot_address','text']].forEach(([k,type])=>field(grid,k,r[k],type,v=>r[k]=v,{step:k==='base_cost'?'0.01':k==='cost_per_km'?'0.0001':'1'}));
        ['active','return_to_depot'].forEach(k=>field(grid,k,r[k],'select',v=>r[k]=Number(v),{choices:[{value:1,label:label('yes')},{value:0,label:label('no')}]}));
        const week=node('div',null,'dr-wide dr-days');for(let d=1;d<=7;d++){const l=node('label',label('day_'+d)),c=node('input');c.type='checkbox';c.checked=r.weekdays.includes(d);c.addEventListener('change',()=>{r.weekdays=c.checked?[...r.weekdays,d].sort():r.weekdays.filter(v=>v!==d);invalidate();});l.prepend(c);week.append(l);}grid.append(week);
        postcodePicker(grid,r);
        if(quick){s.append(button(label('continue_wizard'),()=>renderRoute(false),'btn btn-outline-primary mt-3'));return;}
        const sites=section('2 · '+label('sites'));sites.append(node('p',label('site_order'),'dr-hint'));const list=node('div');list.id='dr-stops';sites.append(list);
        const choices=[{value:'',label:label('choose_site')},...items('sites').filter(s=>!draft.sites.some(x=>String(x.id)===String(s.id))).map(s=>({value:s.id,label:s.name+' — '+s.address}))];
        field(sites,'existing_site','','select',id=>{if(id)addExisting(id);},{choices});sites.append(button('+ '+label('new_site'),()=>{draft.sites.push(newSite());invalidate();renderRoute(false);}));renderStops();
        const calc=section('3 · '+label('preview'));calc.append(node('p',label('preview_hint'),'dr-hint'));const actions=node('div',null,'dr-actions');actions.append(button(label('calculate'),()=>calculate(false)),button(label('optimize'),()=>calculate(true)));calc.append(actions);const result=node('div',null,'dr-preview');result.id='dr-preview';calc.append(result);
    }
    function postcodePicker(grid,r) {
        const wrap=node('div',null,'dr-wide'), chips=node('div',null,'dr-actions'), suggestions=node('div',null,'dr-geo');let timer,serial=0;
        const codes=()=>String(r.postcodes || '').split(/[,;\s]+/).filter(Boolean);
        const paint=()=>{chips.replaceChildren();codes().forEach(code=>chips.append(button(code+' ×',()=>{r.postcodes=codes().filter(c=>c!==code).join(',');invalidate();paint();})));};
        const input=field(wrap,'postcodes','','text',()=>{},{});
        const add=code=>{code=code.trim();if(!code)return;r.postcodes=[...new Set([...codes(),...code.split(/[,;\s]+/).filter(Boolean)])].join(',');input.value='';serial++;suggestions.replaceChildren();invalidate();paint();};
        input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();add(input.value);}});
        input.addEventListener('input',()=>{clearTimeout(timer);const token=++serial;suggestions.replaceChildren();if(input.value.trim().length<2)return;timer=setTimeout(async()=>{try{const result=await request('/postcodes?query='+encodeURIComponent(input.value));if(token!==serial)return;(result.postcodes||[]).forEach(item=>suggestions.append(button(item.postal_code+' · '+item.city,()=>add(item.postal_code))));}catch(e){/* Manual postcode entry remains available. */}},250);});
        wrap.append(button(label('add_postcode'),()=>add(input.value)),suggestions,chips);grid.append(wrap);paint();
    }
    function sharedRoutes(site) {return items('routes').filter(r=>Number(r.active)&&Number(r.id)!==Number(draft?.route?.id)&&(r.site_ids||[]).map(Number).includes(Number(site.id)));}
    function sharedNotice(parent,site) {const routes=sharedRoutes(site);if(routes.length)parent.append(node('p',label('shared_site')+' '+routes.map(r=>r.name).join(', '),'alert alert-warning dr-wide'));}
    function addExisting(id) {const original=items('sites').find(x=>String(x.id)===String(id));if(original&&!draft.sites.some(x=>String(x.id)===String(id))){const s=copySite(original);draft.sites.push(s);}invalidate();renderRoute(false);}
    function renderStops() {
        const list=q('#dr-stops');list.replaceChildren();draft.sites.forEach((s,i)=>{const row=node('div',null,'dr-stop'),head=node('div',null,'dr-stop-head'),actions=node('div',null,'dr-actions');
            const move=d=>{const j=i+d;if(j<0||j>=draft.sites.length)return;[draft.sites[i],draft.sites[j]]=[draft.sites[j],draft.sites[i]];invalidate();renderRoute(false);};
            const up=button('↑',()=>move(-1)),down=button('↓',()=>move(1)),remove=button('×',()=>{draft.sites.splice(i,1);invalidate();renderRoute(false);},'btn btn-sm btn-outline-danger');up.title=label('move_up');down.title=label('move_down');remove.title=label('remove_stop');up.setAttribute('aria-label',up.title);down.setAttribute('aria-label',down.title);remove.setAttribute('aria-label',remove.title);up.disabled=i===0;down.disabled=i===draft.sites.length-1;actions.append(up,down,remove);head.append(node('strong',label('stop')+' '+(i+1)),actions);row.append(head);const grid=node('div',null,'dr-grid');row.append(grid);siteFields(grid,s);sharedNotice(row,s);list.append(row);});
    }
    function siteFields(grid,s) {
        field(grid,'name',s.name,'text',v=>s.name=v,{required:true});
        const address=field(grid,'address',s.address,'text',v=>{s.address=v;s.latitude=null;s.longitude=null;s.place_id='';},{required:true,wide:true});
        const suggestions=node('div',null,'dr-geo');address.parentElement.append(suggestions);let timer,sequence=0;
        address.addEventListener('input',()=>{clearTimeout(timer);const token=++sequence;suggestions.replaceChildren();if(address.value.trim().length<3)return;timer=setTimeout(async()=>{try{const data=await request('/geo/autocomplete?'+new URLSearchParams({query:address.value,country:'BE',lang:document.documentElement.lang||'en'}),null,root+'/ajax/offices');if(token!==sequence)return;(data.suggestions||[]).forEach(item=>suggestions.append(button(item.label,async()=>{const placeToken=++sequence;try{const result=await request('/geo/place?'+new URLSearchParams({id:item.id,lang:document.documentElement.lang||'en'}),null,root+'/ajax/offices');if(placeToken!==sequence)return;const p=result.place;if(!p?.verified)throw Error(label('geo_manual'));Object.assign(s,{address:p.formatted_address || [p.street,p.street_number,p.postal_code,p.city].filter(Boolean).join(' '),latitude:p.lat,longitude:p.lng,place_id:p.place_id,postal_code:p.postal_code,city:p.city});address.value=s.address;suggestions.replaceChildren(node('small',label('geo_verified')));invalidate();}catch(e){suggestions.replaceChildren(node('small',label('geo_manual')));}})));}catch(e){if(token===sequence)suggestions.replaceChildren(node('small',label('geo_manual')));}},350);});
        ['postal_code','city'].forEach(key=>field(grid,key,s[key],'text',v=>{s[key]=v;s.latitude=null;s.longitude=null;s.place_id='';}));
        field(grid,'access',s.access_minutes,'number',v=>s.access_minutes=Number(v));
        if(mode==='route') field(grid,'office',s.office_id || '','select',v=>{
            const office=items('offices').find(o=>Number(o.id)===Number(v));
            if(!office){if(s.office_id&&s.id){notice(q('#dr-form-error'),label('office_existing'),true);renderRoute(false);return;}s.office_id=null;return;}
            let next;
            if(office.delivery_site_id){const canonical=items('sites').find(x=>Number(x.id)===Number(office.delivery_site_id));if(!canonical||draft.sites.some(x=>x!==s&&Number(x.id)===Number(canonical.id))){notice(q('#dr-form-error'),label('office_existing'),true);renderRoute(false);return;}next=copySite(canonical);}
            else next={...newSite(),name:office.name,address:office.address || '',access_minutes:office.access_minutes ?? 5,latitude:office.latitude,longitude:office.longitude,postal_code:office.postal_code || '',city:office.city || '',place_id:office.place_id || ''};
            next.office_id=Number(v);next.id_client=office.id_company_client;
            draft.sites[draft.sites.indexOf(s)]=next;renderRoute(false);
        },{choices:[{value:'',label:'—'},...items('offices').map(o=>({value:o.id,label:o.name || o.company_name || '#'+o.id}))]});
        const clientInput=field(grid,'client',s.id_client || '','select',v=>s.id_client=v?Number(v):null,{choices:[{value:'',label:'—'},...items('clients').map(c=>({value:c.id,label:[c.company_name,c.name,c.surname].filter(Boolean).join(' ') || '#'+c.id}))]});clientInput.disabled=Boolean(s.office_id);
        if(s.office_ids?.length>1)grid.append(node('p',label('multiple_offices'),'dr-hint dr-wide'));
    }
    function decodePolyline(encoded) {
        const points=[];let index=0,lat=0,lng=0;
        while(index<encoded.length){const delta=[];for(let axis=0;axis<2;axis++){let shift=0,result=0,b;do{if(index>=encoded.length||shift>30)return [];b=encoded.charCodeAt(index++)-63;result|=(b&31)<<shift;shift+=5;}while(b>=32);delta.push(result&1?~(result>>1):result>>1);}lat+=delta[0];lng+=delta[1];points.push([lat/1e5,lng/1e5]);}return points;
    }
    async function calculate(optimize) {
        if(busy || !q('#dr-form').reportValidity())return;
        const token=revision;busy=true;const box=q('#dr-preview');box.replaceChildren(node('p',label('loading')));
        try{const result=await request('/preview',{...draft,optimize:optimize?1:0});if(token!==revision)return;preview=result;box.replaceChildren(node('strong',[result.km+' km',result.minutes+' min',label('cost')+': '+result.cost+' '+(state.currency_symbol || '')].join(' · ')));box.append(node('p',label('base_cost')+': '+result.base_cost+' '+(state.currency_symbol || '')+' · '+label('distance_cost')+': '+result.distance_cost+' '+(state.currency_symbol || '')));
            box.append(node('p',label('service_time')+': '+(result.service_minutes ?? '—')+' min · '+label('waiting')+': '+(result.wait_minutes ?? '—')+' min · '+label('total_time')+': '+(result.total_minutes ?? '—')+' min'));
            if(result.schedule_complete===false)box.append(node('p',label('incomplete_schedule'),'text-warning'));
            const ol=node('ol');(result.stops||[]).forEach(s=>{const li=node('li');li.append(node('strong',s.name),node('p',label('arrival')+': '+(s.arrival || '—')+' · '+label('travel')+': '+s.travel_minutes+' min · '+label('waiting')+': '+(s.wait_minutes ?? (s.office_id?'—':0))+' min · '+label('access')+': '+s.access_minutes+' · '+label('drop_time')+': '+(s.drop_minutes ?? '—')));if(s.late)li.append(node('span',label('late'),'text-danger'));if(s.notice)li.append(node('span',label('incomplete_schedule'),'text-warning'));ol.append(li);});box.append(ol);
            if(result.encoded_polyline&&window.L){const mapBox=node('div',null,'dr-preview-map');box.append(mapBox);const roadMap=L.map(mapBox);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors',maxZoom:19}).addTo(roadMap);const points=decodePolyline(result.encoded_polyline);if(points.length){L.polyline(points,{color:draft.route.color || '#8a263a'}).addTo(roadMap);roadMap.fitBounds(points,{padding:[20,20]});}else roadMap.setView([50.85,4.35],8);setTimeout(()=>roadMap.invalidateSize(),0);}
            if(optimize&&result.optimized)box.append(button(label('apply_order'),()=>{const indices=(result.stops||[]).map(s=>Number(s.client_index));if(indices.length===draft.sites.length&&new Set(indices).size===indices.length&&indices.every(i=>Number.isInteger(i)&&i>=0&&i<draft.sites.length)){draft.sites=indices.map(i=>draft.sites[i]);invalidate();renderRoute(false);}else notice(q('#dr-form-error'),label('invalid'),true);},'btn btn-primary'));}catch(e){if(token===revision)box.replaceChildren(node('p',e.message,'text-danger'));}finally{busy=false;}
    }
    function openSite(site=null) {mode='site';draft=site?.id?copySite(site):newSite();open(site?.id?'edit_site':'new_site','site_hint');const grid=node('div',null,'dr-grid');q('#dr-fields').append(grid);if(site?.id)q('#dr-fields').append(node('p',label('shared_edit_hint'),'alert alert-info'));siteFields(grid,draft);}
    function openSiteManager() {
        mode='site-manager';open('manage_sites','shared_edit_hint');q('#dr-save').hidden=true;
        const box=q('#dr-fields'),search=node('input',null,'form-control mb-3'),list=node('div');search.type='search';search.placeholder=label('search_sites');search.setAttribute('aria-label',label('search_sites'));
        box.append(search,button('+ '+label('new_site'),()=>openSite(), 'btn btn-outline-primary mb-3'),list);
        const paint=()=>{list.replaceChildren();const query=search.value.toLocaleLowerCase();items('sites').filter(s=>[s.name,s.address,s.city,s.postal_code].join(' ').toLocaleLowerCase().includes(query)).forEach(s=>{
            const row=node('div',null,'dr-site-manager-row'),details=node('div'),actions=node('div',null,'dr-actions');details.append(node('strong',s.name),node('p',[s.address,s.postal_code,s.city].filter(Boolean).join(' '),'text-muted mb-1'));
            const links=items('routes').filter(r=>(r.site_ids||[]).map(Number).includes(Number(s.id)));if(links.length)details.append(node('small',links.map(r=>r.name).join(' · ')));
            actions.append(button(label('edit'),()=>openSite(s)),button(label('delete_site'),async()=>{if(busy||!window.confirm(label('delete_site_confirm')+' '+s.name))return;busy=true;try{await request('/site-delete',{id:s.id,version:s.version});await reload();openSiteManager();notice(q('#dr-form-error'),label('saved'));}catch(e){notice(q('#dr-form-error'),e.message,true);}finally{busy=false;}},'btn btn-sm btn-outline-danger'));row.append(details,actions);list.append(row);
        });if(!list.children.length)list.append(node('p',label('empty'),'text-muted'));};search.addEventListener('input',paint);paint();
    }
    function orderClient(o) {return o.client_name || [o.company_name,o.client_first_name,o.client_surname].filter(Boolean).join(' ') || '#'+o.id_client;}
    function officeCandidates(o) {return Array.isArray(o?.office_candidates)?o.office_candidates:[];}
    function openAssignment() {
        mode='assignment';draft={date:state.date,id_order:'',route_id:selected || 0,site_id:0};open('assign','assign_notice');
        const box=q('#dr-fields'),grid=node('div',null,'dr-grid'),details=node('div',null,'dr-order-details'),siteBox=node('div'),candidatesBox=node('div');
        const search=field(box,'search_orders','','search',()=>renderOrders());
        const filter=node('label',null,'dr-filter'),check=node('input');check.type='checkbox';filter.append(check,node('span',label('office_orders_only')));box.append(filter,grid,details,candidatesBox,siteBox);
        const select=field(grid,'order','','select',v=>{draft.id_order=v;draft.site_id=0;renderDetails();renderSites();},{choices:[],required:true});
        field(grid,'title',draft.route_id,'select',v=>{draft.route_id=v;draft.site_id=0;renderSites();},{choices:[{value:0,label:label('unassign')},...items('routes').filter(r=>Number(r.active)).map(r=>({value:r.id,label:r.name}))]});
        function renderOrders(){const query=search.value.toLocaleLowerCase();const orders=items('orders').filter(o=>(!check.checked||officeCandidates(o).length)&&[o.id,orderClient(o),o.client_phone,o.client_email,o.pick_up_datetime,o.comment].join(' ').toLocaleLowerCase().includes(query));select.replaceChildren();const empty=node('option',label('choose_order'));empty.value='';select.append(empty);orders.forEach(o=>{const option=node('option','#'+o.id+' · '+orderClient(o)+' · '+o.pick_up_datetime);option.value=o.id;select.append(option);});if(!orders.some(o=>String(o.id)===String(draft.id_order)))draft.id_order='';select.value=draft.id_order;draft.site_id=0;renderDetails();renderSites();}
        function renderDetails(){details.replaceChildren();candidatesBox.replaceChildren();const o=items('orders').find(o=>String(o.id)===String(draft.id_order));if(!o)return;
            details.append(node('h3','#'+o.id+' · '+orderClient(o)));if(o.reference)details.append(node('p',o.reference));if(o.office_name)details.append(node('p',label('office')+': '+o.office_name));[[label('date'),o.pick_up_datetime],[label('phone'),o.client_phone],[label('email'),o.client_email],[label('order_status'),o.order_status_name || o.status_name || (t['delivery_order_status_'+o.id_order_status] || '—')],[label('order_amount'),o.total_amount!=null?o.total_amount+' '+(state.currency_symbol||''):null],[label('order_comment'),o.comment]].forEach(([title,value])=>{if(value!=null&&value!=='')details.append(node('p',title+': '+value));});
            const candidates=officeCandidates(o);if(candidates.length){candidatesBox.append(node('p',label('office_candidates_hint'),'dr-hint'));candidates.forEach(office=>{const card=node('div',null,'dr-unassigned-row');card.append(node('strong',office.name));const siteIds=office.site_ids || (office.delivery_site_id?[office.delivery_site_id]:[]);siteIds.forEach(id=>{const site=items('sites').find(s=>Number(s.id)===Number(id));if(!site)return;items('routes').filter(r=>Number(r.active)&&(r.site_ids||[]).map(Number).includes(Number(id))).forEach(r=>card.append(button(label('use_site')+': '+site.name+' · '+r.name,()=>{if(!window.confirm(label('confirm_site')+' '+site.name+' · '+r.name))return;draft.route_id=r.id;draft.site_id=site.id;grid.querySelector('[name="title"]').value=r.id;renderSites();})));});candidatesBox.append(card);});}
        }
        function renderSites(){siteBox.replaceChildren();const r=items('routes').find(r=>String(r.id)===String(draft.route_id));field(siteBox,'sites',draft.site_id,'select',v=>draft.site_id=v,{choices:[{value:0,label:'—'},...routeSites(r).filter(s=>{const o=items('orders').find(o=>String(o.id)===String(draft.id_order));return o&&(!Array.isArray(o.eligible_site_ids)||o.eligible_site_ids.map(Number).includes(Number(s.id)));}).map(s=>({value:s.id,label:s.name+' — '+s.address}))]});}
        check.addEventListener('change',renderOrders);renderOrders();renderSites();
    }
    q('#dr-form').addEventListener('submit',async e=>{e.preventDefault();if(busy||mode==='site-manager')return;if(mode==='route'&&!draft.route.weekdays.length){notice(q('#dr-form-error'),label('days')+': '+label('invalid'),true);return;}busy=true;q('#dr-save').disabled=true;try{const result=await request(mode==='route'?'/wizard':mode==='site'?'/site':'/assignment',draft);if(mode==='route'&&result.id)selected=result.id;modal().hide();try{await reload();notice(q('#dr-message'),label('saved'));}catch(error){notice(q('#dr-message'),label('saved')+' · '+error.message,true);}}catch(error){notice(q('#dr-form-error'),error.message,true);}finally{busy=false;q('#dr-save').disabled=false;}});
    q('#dr-google-settings').addEventListener('click', async () => {
        const trigger=q('#dr-google-settings');trigger.disabled=true;
        try {
            const settings=await request('/google-settings');
            const box=node('div',null,'modal fade');box.tabIndex=-1;
            const content=node('div',null,'modal-content'),shell=node('div',null,'modal-dialog modal-lg');shell.append(content);box.append(shell);
            const form=node('form'),header=node('div',null,'modal-header'),title=node('h2',label('google_settings'),'modal-title fs-5');
            const close=button('×',()=>instance.hide(),'btn btn-outline-secondary');close.setAttribute('aria-label',label('close'));
            header.append(title,close);form.append(header);
            const body=node('div',null,'modal-body'),status=node('p'),error=node('div');error.setAttribute('role','alert');
            const describe=value=>status.textContent=label(value.source==='shop'?'google_configured':value.source==='server'?'google_server':'google_missing');describe(settings);
            body.append(status,node('p',label('google_help'),'text-muted'));
            const keyLabel=node('label',label('google_key'),'form-label');keyLabel.htmlFor='dr-google-key';
            const key=node('input',null,'form-control');key.id='dr-google-key';key.type='password';key.autocomplete='new-password';key.maxLength=256;key.spellcheck=false;
            const remove=node('input');remove.type='checkbox';remove.className='form-check-input';remove.id='dr-google-remove';
            const removeLabel=node('label',label('google_remove'),'form-check-label');removeLabel.htmlFor=remove.id;
            const check=node('div',null,'form-check mt-3');check.append(remove,removeLabel);
            remove.addEventListener('change',()=>{key.disabled=remove.checked;if(remove.checked)key.value='';});
            body.append(keyLabel,key,node('p',label('google_keep'),'text-muted mt-2'),check,error);form.append(body);
            const footer=node('div',null,'modal-footer'),cancel=button(label('cancel'),()=>instance.hide()),save=node('button',label('save'),'btn btn-primary');save.type='submit';footer.append(cancel,save);form.append(footer);content.append(form);
            document.body.append(box);const instance=new bootstrap.Modal(box);
            box.addEventListener('hidden.bs.modal',()=>{key.value='';instance.dispose();box.remove();trigger.focus();},{once:true});
            form.addEventListener('submit',async e=>{e.preventDefault();if(save.disabled)return;save.disabled=true;close.disabled=true;cancel.disabled=true;
                try {const result=await request('/google-settings',{api_key:key.value.trim(),remove:remove.checked});key.value='';describe(result);instance.hide();notice(q('#dr-message'),label('google_saved'));}
                catch(e){notice(error,e.message,true);}finally{save.disabled=false;close.disabled=false;cancel.disabled=false;}
            });instance.show();
        } catch(e){notice(q('#dr-message'),e.message,true);}finally{trigger.disabled=false;}
    });
    q('#dr-new').addEventListener('click',()=>openRoute(null));q('#dr-quick').addEventListener('click',()=>openRoute(null,true));q('#dr-site-new').addEventListener('click',()=>openSite());q('#dr-site-manage').addEventListener('click',openSiteManager);q('#dr-assign').addEventListener('click',openAssignment);q('#dr-search').addEventListener('input',render);
    q('#dr-date').addEventListener('change',async e=>{if(!e.target.value)return;state.date=e.target.value;try{await reload();}catch(error){notice(q('#dr-message'),error.message,true);}});
    function selectVisualization(view) {
        const mapView = view === 'map';
        q('#dr-map-view').hidden = !mapView;
        q('#dr-timeline').hidden = mapView;
        q('#dr-map-tab').classList.toggle('is-active', mapView);
        q('#dr-timeline-tab').classList.toggle('is-active', !mapView);
        q('#dr-map-tab').setAttribute('aria-selected', String(mapView));
        q('#dr-timeline-tab').setAttribute('aria-selected', String(!mapView));
        if (mapView) drawMap();
    }
    q('#dr-map-tab').addEventListener('click',()=>selectVisualization('map'));
    q('#dr-timeline-tab').addEventListener('click',()=>selectVisualization('timeline'));
    render();
    const size=q('#dr-map-size');size.addEventListener('input',()=>{q('#dr-map').style.height=size.value+'px';map?.invalidateSize();});
    if(window.ResizeObserver)new ResizeObserver(()=>map?.invalidateSize()).observe(q('#dr-map'));
    const params=new URLSearchParams(location.search), linkedRoute=items('routes').find(r=>String(r.id)===params.get('route')), linkedSite=items('sites').find(s=>String(s.id)===params.get('site'));
    window.DeliveryRouteBuilder={state:()=>state,reload,openSite,openRoute,selectRoute:id=>{selected=id;render();},assignSite:(siteId,routeId)=>{const r=items('routes').find(x=>String(x.id)===String(routeId));if(r){openRoute(r);addExisting(siteId);}},refreshMap:()=>{map?.invalidateSize();drawMap();}};
    if(linkedRoute){selected=linkedRoute.id;render();openRoute(linkedRoute);}else if(linkedSite){mode='site';draft=copySite(linkedSite);open('sites','site_hint');const grid=node('div',null,'dr-grid');q('#dr-fields').append(grid);siteFields(grid,draft);}
})();
