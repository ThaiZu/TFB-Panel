(()=>{
 function init(){const root=document.querySelector('[data-webshop-settings]');if(!root||root.dataset.ready)return;root.dataset.ready='1';
 const t=JSON.parse(root.querySelector('[data-ws-messages]').textContent),form=root.querySelector('form'),notice=root.querySelector('[data-notice]'),retry=root.querySelector('[data-retry]');let busy=false;const validated=new Set();
 const field=name=>form.elements.namedItem(name),msg=(key,type='danger')=>{notice.textContent=t['ws_'+key]||t.ws_failed;notice.className='alert alert-'+type;notice.hidden=false;};
 const time=v=>v?String(v).slice(0,5):'',el=(tag,attrs={},text='')=>{const node=document.createElement(tag);Object.entries(attrs).forEach(([k,v])=>node.setAttribute(k,v));node.textContent=text;return node;};
 const replace=(text,values={})=>String(text||'').replace(/\{(\w+)\}/g,(_,key)=>values[key]??'');
 const cutoffSection=root.querySelector('[data-section="pickup-cutoffs"]');let cutoffData={restrictions:[],products:[],slots:[]},cutoffBusy=false,cutoffChoices=null;
 const cutoffField=name=>cutoffSection.querySelector('[data-cutoff-'+name+']');
 function cutoffNotice(text,type='danger'){const n=cutoffSection.querySelector('[data-cutoff-notice]');n.textContent=text;n.className='alert alert-'+type+' mt-3';n.hidden=false;}
 function setCutoffProduct(value){const product=cutoffField('product');product.value=String(value||'');if(cutoffChoices)cutoffChoices.setChoiceByValue(String(value||''));}
 const cutoffTypeLabel=type=>t[type==='category'?'ws_category':type==='category_group'?'ws_category_group':'ws_product'];
 const cutoffTarget=row=>({type:row.target_type||'product',id:row.target_id??row.product_id,name:row.target_name??row.product_name});
 function renderCutoffTargets(selected){
  const product=cutoffField('product'),type=cutoffField('type').value,key=type==='category'?'categories':type==='category_group'?'category_groups':'products';
  const options=[{value:'',label:t.ws_choose_target,placeholder:true},...(cutoffData[key]||[]).map(row=>({value:String(row.id),label:String(row.name||'')}))];
  // Keep the saved target visible even if its last product left this shop's assortment.
  if(selected&&selected.id&&!options.some(row=>row.value===String(selected.id)))options.push({value:String(selected.id),label:String(selected.name||'')});
  if(cutoffChoices){cutoffChoices.destroy();cutoffChoices=null;}
  product.replaceChildren(...options.map(row=>new Option(row.label,row.value)));
  if(typeof window.Choices==='function')cutoffChoices=new window.Choices(product,{searchEnabled:true,searchChoices:true,searchResultLimit:50,shouldSort:false,itemSelectText:'',searchPlaceholderValue:t.ws_choose_target,position:'auto',allowHTML:false});
  setCutoffProduct(selected?.id||'');
 }
 function resetCutoff(){cutoffField('id').value='';cutoffField('type').value='product';renderCutoffTargets();cutoffField('time').value='';cutoffField('slot').value='';cutoffSection.querySelector('[data-cutoff-save]').textContent=t.ws_product_cutoff_add;cutoffSection.querySelector('[data-cutoff-cancel]').hidden=true;}
 function renderCutoffs(data){
  cutoffData=data&&typeof data==='object'?data:{restrictions:[],products:[],categories:[],category_groups:[],slots:[]};
  const slotInput=cutoffField('slot'),tbody=cutoffSection.querySelector('[data-pickup-cutoffs]');
  slotInput.replaceChildren(el('option',{value:''},t.ws_choose_slot));
  (cutoffData.slots||[]).forEach(row=>slotInput.append(el('option',{value:row.id},row.label)));
  tbody.replaceChildren();
  (cutoffData.restrictions||[]).forEach(row=>{
   const target=cutoffTarget(row),tr=el('tr');
   for(const text of [cutoffTypeLabel(target.type),target.name,row.cutoff_time,row.minimum_slot_label])tr.append(el('td',{},text));
   const actions=el('td',{class:'text-end'}),edit=el('button',{type:'button',class:'btn btn-sm btn-outline-primary me-2'},t.ws_edit),remove=el('button',{type:'button',class:'btn btn-sm btn-outline-danger'},t.ws_remove);
   edit.onclick=()=>{cutoffField('id').value=row.id;cutoffField('type').value=target.type;renderCutoffTargets(target);cutoffField('time').value=row.cutoff_time;cutoffField('slot').value=String(row.minimum_slot_id);cutoffSection.querySelector('[data-cutoff-save]').textContent=t.ws_save;cutoffSection.querySelector('[data-cutoff-cancel]').hidden=false;cutoffSection.scrollIntoView({block:'nearest'});};
   remove.onclick=()=>removeCutoff(row);actions.append(edit,remove);tr.append(actions);tbody.append(tr);
  });
  cutoffSection.querySelector('[data-cutoff-empty]').hidden=(cutoffData.restrictions||[]).length>0;resetCutoff();
 }
 cutoffField('type').onchange=()=>renderCutoffTargets();
 async function cutoffRequest(method,id,payload){const url=root.dataset.cutoffEndpoint+(id?'/'+id:'');const response=await fetch(url,{method,credentials:'same-origin',headers:{Accept:'application/json',...(method!=='GET'?{'Content-Type':'application/json'}:{})},...(method!=='GET'?{body:JSON.stringify({...payload,_csrf:root.dataset.csrf})}:{})});const body=await response.json();if(!response.ok||body.success!==true)throw Object.assign(new Error(body.reason||'failed'),{errors:body.errors||{}});return body.data;}
 async function saveCutoff(){if(cutoffBusy)return;const id=cutoffField('id').value,productId=cutoffField('product').value,timeValue=cutoffField('time').value,slotId=cutoffField('slot').value;if(!productId||!timeValue||!slotId){cutoffNotice(t.ws_product_cutoff_required);return;}cutoffBusy=true;const button=cutoffSection.querySelector('[data-cutoff-save]');button.disabled=true;cutoffSection.querySelector('[data-cutoff-notice]').hidden=true;try{await cutoffRequest(id?'PUT':'POST',id,{[cutoffField('type').value+'_id']:Number(productId),cutoff_time:timeValue,minimum_slot_id:Number(slotId)});renderCutoffs(await cutoffRequest('GET'));cutoffNotice(t.ws_product_cutoff_saved,'success');}catch(e){cutoffNotice(t['ws_'+e.message]||t.ws_failed);}finally{cutoffBusy=false;button.disabled=false;}}
 async function removeCutoff(row){if(cutoffBusy||!window.confirm(replace(t.ws_product_cutoff_delete_confirm,{product:cutoffTarget(row).name})))return;cutoffBusy=true;try{await cutoffRequest('DELETE',row.id,{});renderCutoffs(await cutoffRequest('GET'));cutoffNotice(t.ws_product_cutoff_deleted,'success');}catch(e){cutoffNotice(t['ws_'+e.message]||t.ws_failed);}finally{cutoffBusy=false;}}
 const weekdaySection=root.querySelector('[data-section="weekday-discounts"]');let weekdayBusy=false;
 function weekdayNotice(key,type='danger'){const n=weekdaySection.querySelector('[data-weekday-discount-notice]');n.textContent=t['ws_'+key]||t.ws_failed;n.className='alert alert-'+type+' mt-3';n.hidden=false;}
 function renderWeekdayDiscounts(data){const values=new Map((data?.discounts||[]).map(row=>[String(row.weekday),row]));weekdaySection.querySelectorAll('[data-weekday-discount]').forEach(input=>input.value=String(values.get(input.dataset.weekdayDiscount)?.discount_percent??'0'));weekdaySection.querySelectorAll('[data-weekday-discount-minimum]').forEach(input=>input.value=String(values.get(input.dataset.weekdayDiscountMinimum)?.minimum_cart_gross??'0'));}
 async function weekdayRequest(method,payload){const response=await fetch(root.dataset.weekdayDiscountEndpoint,{method,credentials:'same-origin',headers:{Accept:'application/json',...(payload?{'Content-Type':'application/json'}:{})},...(payload?{body:JSON.stringify({...payload,_csrf:root.dataset.csrf})}:{})});const body=await response.json();if(!response.ok||body.success!==true)throw new Error(body.reason||'failed');return body.data;}
 async function loadWeekdayDiscounts(){try{renderWeekdayDiscounts(await weekdayRequest('GET'));}catch(_){weekdayNotice('weekday_discounts_load_failed');}}
 weekdaySection.querySelectorAll('[data-weekday-discount],[data-weekday-discount-minimum]').forEach(input=>{input.addEventListener('focus',()=>input.select());input.addEventListener('mouseup',event=>event.preventDefault());});
 weekdaySection.querySelector('[data-weekday-discount-save]').onclick=async()=>{if(weekdayBusy)return;const discounts=[];let invalid=false;for(let weekday=1;weekday<=7;weekday++){const percentInput=weekdaySection.querySelector(`[data-weekday-discount="${weekday}"]`),minimumInput=weekdaySection.querySelector(`[data-weekday-discount-minimum="${weekday}"]`),percent=Number(percentInput.value),minimum=Number(minimumInput.value),badPercent=!Number.isFinite(percent)||percent<0||percent>100,badMinimum=!Number.isFinite(minimum)||minimum<0||minimum>9999999999.99;percentInput.classList.toggle('is-invalid',badPercent);minimumInput.classList.toggle('is-invalid',badMinimum);if(badPercent||badMinimum)invalid=true;discounts.push({weekday,discount_percent:percent,minimum_cart_gross:minimum});}if(invalid){weekdayNotice('weekday_discounts_invalid');return;}weekdayBusy=true;const button=weekdaySection.querySelector('[data-weekday-discount-save]');button.disabled=true;weekdaySection.querySelector('[data-weekday-discount-notice]').hidden=true;try{renderWeekdayDiscounts(await weekdayRequest('PUT',{discounts}));weekdayNotice('weekday_discounts_saved','success');}catch(e){weekdayNotice(e.message);}finally{weekdayBusy=false;button.disabled=false;}};
 function slot(mode,data={}){const row=el('div',{class:'ws-slot'});for(const key of ['start','end']){const input=el('input',{type:'time',class:'form-control',required:'','aria-label':t['ws_'+(key==='start'?'hours_start':'hours_end')],['data-slot-'+key]:''});input.value=time(data[key]);input.required=field(mode+'_enabled').checked;row.append(input);}const remove=el('button',{type:'button',class:'btn btn-outline-danger','aria-label':t.ws_remove},'×');remove.onclick=()=>{row.remove();if(validated.has(mode))validate(mode);};row.append(remove);root.querySelector('[data-slots="'+mode+'"]').append(row);}
 // Special days: one date per entry, always built on the last saved settings, never on unsaved form edits.
 const MODES=['collect','delivery'],dialog=root.querySelector('[data-special-dialog]'),dq=selector=>dialog.querySelector(selector);
 let server={settings:null,slots:[],exceptions:[]},day=null,dayBusy=false;
 const minutes=v=>Number(v.slice(0,2))*60+Number(v.slice(3,5)),clock=n=>String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');
 const slotLabel=s=>s.start+'–'+s.end,flag=v=>v===null||v===undefined||v===''?'':String(Number(v));
 const today=()=>{try{return new Intl.DateTimeFormat('en-CA',{timeZone:server.settings?.timezone||undefined,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}catch(_){return new Date().toISOString().slice(0,10);}};
 const calendar=date=>new Date(date+'T12:00:00Z');
 const dateText=(date,options)=>{const text=new Intl.DateTimeFormat(t.ws_locale,{...options,timeZone:'UTC'}).format(calendar(date));return t.ws_locale==='fr'?text.replace(/(^|\s)1(?=\s)/,'$11er'):text;};
 const capital=text=>text.charAt(0).toUpperCase()+text.slice(1);
 const dayTitle=date=>capital(dateText(date,{weekday:'long',day:'numeric',month:'long',...(date.slice(0,4)!==today().slice(0,4)?{year:'numeric'}:{})}));
 function normalDay(row={}){const value={exception_date:String(row.exception_date||'').slice(0,10),type:row.type==='custom'?'custom':'closed',reason:row.reason||''};for(const m of MODES){value[m+'_enabled']=flag(row[m+'_enabled']);for(const edge of ['start','end'])value[m+'_hours_'+edge]=time(row[m+'_hours_'+edge]);}return value;}
 const savedSlots=mode=>(server.slots||[]).filter(r=>r.mode===mode).map(r=>{const parts=r.label.split(/\s*[–-]\s*/);return{start:time(parts[0]),end:time(parts[1])};}).filter(s=>s.start&&s.end);
 const usualHours=mode=>({start:time(server.settings?.[mode+'_hours_start']),end:time(server.settings?.[mode+'_hours_end'])});
 const modeOff=mode=>Number(server.settings?.[mode+'_enabled'])!==1;
 const choiceOf=(value,mode)=>value[mode+'_enabled']==='0'?'closed':value[mode+'_enabled']==='1'||value[mode+'_hours_start']||value[mode+'_hours_end']?'open':'inherit';
 // What customers get on that date: slots that fit the hours, and the uncovered time outside the usual hours.
 function dayMode(value,mode,slots=savedSlots(mode)){
  const result={open:false,invalid:false,usuallyClosed:false,start:'',end:'',list:[],missing:[]},a=value[mode+'_hours_start'],b=value[mode+'_hours_end'];
  if(value.type==='closed'||modeOff(mode)||value[mode+'_enabled']==='0')return result;
  if(Boolean(a)!==Boolean(b)||(a&&a>=b))return{...result,invalid:true};
  if(value[mode+'_enabled']===''){if(!value.exception_date)return result;const weekday=calendar(value.exception_date).getUTCDay()||7;if(!(server.settings[mode+'_open_days']||[]).map(Number).includes(weekday))return{...result,usuallyClosed:true};}
  const usual=usualHours(mode);result.start=a||usual.start;result.end=b||usual.end;if(!result.start||!result.end)return{...result,invalid:choiceOf(value,mode)==='open'};
  result.open=true;result.list=slots.filter(s=>s.start>=result.start&&s.end<=result.end).sort((x,y)=>x.start.localeCompare(y.start));
  const step=Number(server.settings[mode+'_slot_duration_min'])||60,end=minutes(result.end),taken=slots.map(s=>[minutes(s.start),minutes(s.end)]).sort((x,y)=>x[0]-y[0]);
  let at=minutes(result.start);
  for(const [from,to] of [...taken,[end,end]]){for(;at+step<=Math.min(from,end);at+=step){const s={start:clock(at),end:clock(at+step)};if(!(usual.start&&s.start>=usual.start&&s.end<=usual.end))result.missing.push(s);}at=Math.max(at,to);}
  return result;
 }
 function dayWarning(value){return MODES.map(m=>{const info=dayMode(value,m);if(!info.open)return'';return!info.list.length?replace(t.ws_special_no_slot,{mode:t['ws_'+m]}):info.missing.length?replace(t.ws_special_missing,{mode:t['ws_'+m],count:info.missing.length}):'';}).filter(Boolean).join('. ');}
 const dayClosed=value=>value.type==='closed'||MODES.every(m=>!dayMode(value,m).open);
 const icon=name=>el('i',{class:'bi bi-'+name+' me-1','aria-hidden':'true'});
 function dayRow(value){
  const title=dayTitle(value.exception_date),row=el('div',{class:'ws-special-row','data-special-date':value.exception_date}),name=el('div'),state=el('div'),edit=el('button',{type:'button',class:'btn btn-outline-secondary','aria-label':replace(t.ws_special_edit_day,{day:title})});
  name.append(el('span',{},title),el('small',{},value.reason));
  if(dayClosed(value))state.append(el('span',{class:'ws-tone-closed'},t.ws_special_state_closed));
  else{const modes=el('div',{class:'ws-special-modes'});for(const m of MODES){const info=dayMode(value,m),cell=el('div'),label=el('small',{},t['ws_'+m]);label.prepend(icon(m==='collect'?'shop':'truck'));cell.append(label,el('span',{},info.open?info.start+'–'+info.end:t.ws_closed));if(info.open)cell.append(el('small',{},replace(t.ws_special_slots_count,{count:info.list.length})));modes.append(cell);}state.append(modes);const warning=value.exception_date>=today()?dayWarning(value):'';if(warning){const p=el('div',{class:'ws-tone-warn mt-2'},warning);p.prepend(icon('exclamation-triangle'));state.append(p);}}
  edit.append(icon('pencil'),t.ws_edit);edit.onclick=()=>openDay(value.exception_date);row.append(name,state,edit);return row;
 }
 function renderSpecialDays(data){
  server={settings:data.settings||null,slots:data.slots||[],exceptions:(data.exceptions||[]).map(normalDay).filter(v=>v.exception_date).sort((a,b)=>a.exception_date.localeCompare(b.exception_date))};
  const now=today(),box=root.querySelector('[data-special-days]'),next=server.exceptions.filter(v=>v.exception_date>=now),past=server.exceptions.filter(v=>v.exception_date<now).reverse();
  box.querySelector('[data-special-list]').replaceChildren(...next.map(dayRow));box.querySelector('[data-special-empty]').hidden=next.length>0;
  box.querySelector('[data-special-past-list]').replaceChildren(...past.map(dayRow));box.querySelector('[data-special-past]').hidden=!past.length;
  const year=Number(now.slice(0,4))-(now.slice(5)==='01-01'?1:0);
  box.querySelector('[data-special-quick]').replaceChildren(...['12-24','12-25','12-26','12-31','01-01'].map(md=>{
   const date=(md==='01-01'?year+1:year)+'-'+md,value=server.exceptions.find(v=>v.exception_date===date),[state,tone]=!value?['usual','usual']:dayClosed(value)?['closed','closed']:dayWarning(value)?['warn','warn']:['open','open'];
   const tile=el('button',{type:'button',class:'ws-special-tile','data-special-tile':date}),name=el('span');name.append(el('small',{},capital(dateText(date,{weekday:'long'}))),el('b',{},dateText(date,{day:'numeric',month:'long'})));
   tile.append(name,el('span',{class:'ws-tone-'+tone},state==='closed'?t.ws_closed:t['ws_special_state_'+state]));tile.disabled=date<now;tile.onclick=()=>openDay(date,t['ws_holiday_'+md.replace('-','')]);return tile;}));
 }
 function openDay(date='',reason=''){
  const saved=server.exceptions.find(v=>v.exception_date===date);
  day={original:saved?date:null,value:saved?{...saved}:normalDay({exception_date:date,reason}),slots:{},dirty:false,leaving:false,error:'',tried:false};
  root.querySelector('[data-special-notice]').hidden=true;dq('[data-day-date]').value=day.value.exception_date;dq('[data-day-reason]').value=day.value.reason;dq('.ws-day-body').scrollTop=0;
  renderDay();if(!dialog.open)dialog.showModal();(date?dq('[data-day-kind="'+day.value.type+'"]'):dq('[data-day-date]')).focus();
 }
 function closeDay(){day=null;dialog.close();}
 function leaveDay(){if(!day||dayBusy)return;if(!day.dirty){closeDay();return;}day.leaving=true;renderDay();dq('[data-day-leaving] [data-day-save]').focus();}
 function dayError(){
  if(!day.value.exception_date)return'special_date_required';
  if(server.exceptions.some(v=>v.exception_date===day.value.exception_date&&v.exception_date!==day.original))return'special_date_taken';
  return MODES.some(m=>dayMode(day.value,m).invalid)?'hours_invalid':'';
 }
 function renderDay(){
  const value=day.value,closed=value.type==='closed',set=(node,on)=>node.setAttribute('aria-pressed',String(on));
  dq('[data-day-title]').textContent=value.exception_date?dayTitle(value.exception_date):t.ws_special_add;
  dialog.querySelectorAll('[data-day-kind]').forEach(b=>set(b,b.dataset.dayKind===value.type));dq('[data-day-closed-note]').hidden=!closed;
  for(const m of MODES){
   const box=dq('[data-day-mode="'+m+'"]'),q=name=>box.querySelector('[data-day-'+name+']'),slots=day.slots[m]||savedSlots(m),info=dayMode(value,m,slots),choice=choiceOf(value,m),none=info.open&&!info.list.length;box.hidden=closed;
   box.querySelectorAll('[data-day-choice]').forEach(b=>set(b,b.dataset.dayChoice===choice));
   q('hours').hidden=choice!=='open';for(const edge of ['start','end']){const input=q(edge);if(input!==document.activeElement)input.value=value[m+'_hours_'+edge];input.setAttribute('aria-invalid',String(info.invalid&&day.tried));input.classList.toggle('is-invalid',info.invalid&&day.tried);}
   q('hours-error').hidden=!(info.invalid&&day.tried);
   q('mode-note').textContent=modeOff(m)?t.ws_mode_disabled:info.usuallyClosed?t.ws_special_usually_closed:'';q('mode-note').hidden=!q('mode-note').textContent;
   q('preview').hidden=!info.list.length;q('slots').replaceChildren(...info.list.map(s=>el('span',{},slotLabel(s))));
   q('gap').hidden=!(none||info.missing.length);q('fill').hidden=!info.missing.length;
   const first=info.list[0],reason=none?t.ws_special_gap_none:first&&info.missing.length&&info.missing.every(s=>s.end<=first.start)?replace(t.ws_special_gap_first,{start:info.start,slot:first.start}):t.ws_special_gap_part;
   q('gap-text').textContent=reason+' '+(info.missing.length?replace(t.ws_special_gap_shared,{slots:info.missing.map(s=>s.start+'\u2060–\u2060'+s.end).join(', ')}):replace(t.ws_special_no_usual_slots,{mode:t['ws_'+m]}));
  }
  dq('[data-day-remove]').hidden=!day.original;dq('[data-day-cancel]').hidden=Boolean(day.original);dq('[data-day-actions]').hidden=day.leaving;dq('[data-day-leaving]').hidden=!day.leaving;
  const error=day.error||(day.tried&&dayError());dq('[data-day-error]').textContent=error?t['ws_'+error]||t.ws_special_save_failed:'';dq('[data-day-error]').hidden=!error;
  dialog.querySelectorAll('[data-day-save],[data-day-remove],[data-day-discard]').forEach(b=>b.disabled=dayBusy);
 }
 function changeDay(values){Object.assign(day.value,values);day.dirty=true;day.leaving=false;day.error='';renderDay();}
 function focusDay(node){node.focus();node.closest('.ws-day-body')&&node.closest('.ws-day-mode')?.scrollIntoView({block:'nearest'});}
 dq('[data-day-date]').oninput=e=>changeDay({exception_date:e.target.value});dq('[data-day-reason]').oninput=e=>changeDay({reason:e.target.value});
 dialog.querySelectorAll('[data-day-kind]').forEach(b=>b.onclick=()=>{changeDay({type:b.dataset.dayKind});focusDay(day.value.type==='closed'?dq('[data-day-actions] [data-day-save]'):dq('[data-day-mode="collect"] [data-day-choice]'));});
 for(const m of MODES){const box=dq('[data-day-mode="'+m+'"]');
  box.querySelectorAll('[data-day-choice]').forEach(b=>b.onclick=()=>{const choice=b.dataset.dayChoice,usual=usualHours(m),keep=choiceOf(day.value,m)==='open'&&choice==='open';
   if(!keep)changeDay({[m+'_enabled']:{inherit:'',open:'1',closed:'0'}[choice],[m+'_hours_start']:choice==='open'?usual.start:'',[m+'_hours_end']:choice==='open'?usual.end:''});
   focusDay(choice==='open'?box.querySelector('[data-day-start]'):m==='collect'?dq('[data-day-mode="delivery"] [data-day-choice]'):dq('[data-day-actions] [data-day-save]'));});
  for(const edge of ['start','end'])box.querySelector('[data-day-'+edge+']').oninput=e=>changeDay({[m+'_hours_'+edge]:e.target.value});
  box.querySelector('[data-day-fill]').onclick=()=>{const slots=day.slots[m]||savedSlots(m);day.slots[m]=[...slots,...dayMode(day.value,m,slots).missing].sort((x,y)=>x.start.localeCompare(y.start));changeDay({});focusDay(m==='collect'?dq('[data-day-mode="delivery"] [data-day-choice]'):dq('[data-day-actions] [data-day-save]'));};
 }
 function slotsPayload(mode,slots){const s=server.settings,settings={[mode+'_enabled']:Number(s[mode+'_enabled'])===1?1:0,[mode+'_open_days']:(s[mode+'_open_days']||[]).map(Number),[mode+'_hours_start']:time(s[mode+'_hours_start']),[mode+'_hours_end']:time(s[mode+'_hours_end']),[mode+'_cutoff']:s[mode+'_cutoff_hour']!=null?clock(Number(s[mode+'_cutoff_hour'])*60+Number(s[mode+'_cutoff_minute']||0)):''};for(const [key,fallback] of Object.entries({lead_hours:0,capacity_per_slot:10,slot_duration_min:60}))settings[mode+'_'+key]=Number(s[mode+'_'+key]??fallback);return{scope:mode,settings,slots:{[mode]:slots}};}
 async function storeDays(exceptions,message){
  dayBusy=true;renderDay();
  try{
   for(const m of MODES){const slots=day.slots[m];if(!slots||day.value.type==='closed'||!dayMode(day.value,m,slots).open)continue;const added=slots.filter(s=>!savedSlots(m).some(old=>old.start===s.start&&old.end===s.end));
    const saved=await request(slotsPayload(m,slots));delete day.slots[m];renderSpecialDays(saved?.settings&&saved.slots?saved:await request());renderCutoffs(saved.pickup_cutoffs||cutoffData);
    // Keep the section form in step, so that saving it later does not drop the new slots.
    added.forEach(s=>slot(m,s));}
   const saved=await request({scope:'exceptions',settings:{},slots:{},exceptions});renderSpecialDays(saved?.settings&&saved.exceptions?saved:await request());
   closeDay();const n=root.querySelector('[data-special-notice]');n.textContent=message;n.hidden=false;
  }catch(e){day.leaving=false;day.error=e.message==='invalid'?'exceptions_invalid':t['ws_'+e.message]&&e.message!=='failed'?e.message:'special_save_failed';}
  finally{dayBusy=false;if(day)renderDay();}
 }
 function saveDay(){
  if(dayBusy)return;day.tried=true;day.leaving=false;day.error='';renderDay();const error=dayError();
  if(error){focusDay(error==='hours_invalid'?dq('[data-day-mode] [data-day-start][aria-invalid=true]'):dq('[data-day-date]'));return;}
  const value=normalDay(day.value);if(value.type==='closed')for(const m of MODES)for(const key of ['enabled','hours_start','hours_end'])value[m+'_'+key]='';
  storeDays([...server.exceptions.filter(v=>v.exception_date!==day.original),value].sort((a,b)=>a.exception_date.localeCompare(b.exception_date)),replace(t.ws_special_saved,{day:dayTitle(value.exception_date)}));
 }
 dialog.querySelectorAll('[data-day-save]').forEach(b=>b.onclick=saveDay);dq('[data-day-close]').onclick=leaveDay;dq('[data-day-cancel]').onclick=leaveDay;dq('[data-day-discard]').onclick=closeDay;
 dq('[data-day-remove]').onclick=()=>{if(dayBusy)return;const title=dayTitle(day.original);if(!window.confirm(replace(t.ws_special_remove_confirm,{day:title})))return;day.slots={};storeDays(server.exceptions.filter(v=>v.exception_date!==day.original),replace(t.ws_special_removed,{day:title}));};
 dialog.addEventListener('cancel',e=>{e.preventDefault();leaveDay();});dialog.addEventListener('close',()=>{day=null;});
 root.querySelector('[data-special-add]').onclick=()=>openDay();
 const warnUnsaved=e=>{if(!root.isConnected){window.removeEventListener('beforeunload',warnUnsaved);return;}if(day?.dirty)e.preventDefault();};window.addEventListener('beforeunload',warnUnsaved);
 // Section links open the folded section, move to it and stay highlighted while scrolling.
 const tabs=[...root.querySelectorAll('[data-ws-tab]')],tabTarget=a=>root.querySelector(a.getAttribute('href'));let tabHold=0;
 const markTab=tab=>tabs.forEach(a=>a===tab?a.setAttribute('aria-current','true'):a.removeAttribute('aria-current'));
 function goToSection(tab){const target=tabTarget(tab);if(target.matches('details'))target.open=true;tabHold=Date.now()+800;markTab(tab);target.scrollIntoView({block:'start'});(target.querySelector(':scope>summary')||target).focus({preventScroll:true});}
 function openFromHash(){const tab=tabs.find(a=>a.getAttribute('href')===location.hash);if(tab)goToSection(tab);}
 tabs.forEach(a=>a.onclick=e=>{e.preventDefault();history.replaceState(history.state,'',a.getAttribute('href'));goToSection(a);});
 const followScroll=()=>{if(!root.isConnected){window.removeEventListener('scroll',followScroll);return;}if(form.hidden||Date.now()<tabHold)return;markTab(tabs.filter(a=>tabTarget(a).getBoundingClientRect().top<=150).pop()||tabs[0]);};window.addEventListener('scroll',followScroll,{passive:true});
 function summary(mode){root.querySelectorAll('[data-slots="'+mode+'"] input').forEach(i=>i.required=field(mode+'_enabled').checked);const days=[...form.querySelectorAll('[name="'+mode+'_day"]:checked')].map(i=>t['ws_day_'+i.value]);root.querySelector('[data-mode="'+mode+'"] [data-mode-summary]').textContent=field(mode+'_enabled').checked?(t.ws_open+': '+(days.join(', ')||t.ws_no_days)+'. '+t.ws_unchecked_closed):t.ws_mode_disabled;}
 function render(data){form.querySelectorAll('input').forEach(i=>i.setCustomValidity(''));root.querySelectorAll('[data-slots]').forEach(n=>n.replaceChildren());const s=data.settings||{};let zone=s.timezone;try{zone=zone||Intl.DateTimeFormat().resolvedOptions().timeZone;}catch(_){}field('timezone').value=zone||'Europe/Brussels';if(!field('timezone').value)field('timezone').value='Europe/Brussels';
 field('quick_order_enabled').checked=Number(s.quick_order_enabled)===1;
 for(const mode of ['collect','delivery']){field(mode+'_enabled').checked=Number(s[mode+'_enabled'])===1;form.querySelectorAll('[name="'+mode+'_day"]').forEach(n=>n.checked=(s[mode+'_open_days']||[]).includes(Number(n.value)));for(const key of ['hours_start','hours_end'])field(mode+'_'+key).value=time(s[mode+'_'+key]);field(mode+'_cutoff').value=s[mode+'_cutoff_hour']!=null?String(s[mode+'_cutoff_hour']).padStart(2,'0')+':'+String(s[mode+'_cutoff_minute']||0).padStart(2,'0'):'';
 for(const [key,value] of Object.entries({lead_hours:0,capacity_per_slot:10,slot_duration_min:60}))field(mode+'_'+key).value=s[mode+'_'+key]??value;
 (data.slots||[]).filter(r=>r.mode===mode).forEach(r=>{const parts=r.label.split(/\s*[–-]\s*/);slot(mode,{start:parts[0],end:parts[1]});});summary(mode);}
 form.hidden=false;renderSpecialDays(data);renderCutoffs(data.pickup_cutoffs);notice.hidden=true;if(!data.settings){msg('not_configured','warning');for(const scope of ['timezone','collect','delivery'])section(scope).open=true;}openFromHash();}
 async function request(payload){const response=await fetch(root.dataset.endpoint,{method:payload?'POST':'GET',credentials:'same-origin',headers:{Accept:'application/json',...(payload?{'Content-Type':'application/json'}:{})},...(payload?{body:JSON.stringify({...payload,_csrf:root.dataset.csrf})}:{})});const body=await response.json();if(!response.ok||body.success!==true)throw Object.assign(new Error(body.reason||'failed'),{field:body.field,errors:body.errors||{}});return body.data;}
 async function load(){retry.hidden=true;msg('loading','info');try{render(await request());}catch(_){msg('failed');retry.hidden=false;}}
 root.addEventListener('change',e=>{if(e.target.name)for(const mode of ['collect','delivery'])summary(mode);});
 root.querySelectorAll('[data-add-slot]').forEach(b=>b.onclick=()=>slot(b.dataset.addSlot));retry.onclick=load;
 root.querySelectorAll('[data-generate]').forEach(b=>b.onclick=()=>{const mode=b.dataset.generate,start=field(mode+'_hours_start').value,end=field(mode+'_hours_end').value,duration=Number(field(mode+'_slot_duration_min').value),minutes=v=>Number(v.slice(0,2))*60+Number(v.slice(3));if(!start||!end||start>=end||!Number.isInteger(duration)||duration<5||duration>1440){clearErrors(mode);errorAt(mode,field(mode+'_slot_duration_min'),'generate_invalid');validated.add(mode);return;}if(root.querySelector('[data-slots="'+mode+'"] .ws-slot')&&!window.confirm(t.ws_generate_confirm))return;root.querySelector('[data-slots="'+mode+'"]').replaceChildren();const fmt=n=>String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');for(let a=minutes(start);a<minutes(end);a+=duration)slot(mode,{start:fmt(a),end:fmt(Math.min(a+duration,minutes(end)))});clearErrors(mode);sectionNotice(mode,'generated','info');});
 const section=scope=>root.querySelector('[data-section="'+scope+'"]');
 function sectionNotice(scope,key,type='danger',values={}){const n=section(scope).querySelector('[data-section-notice]');n.textContent=replace(t['ws_'+key]||t.ws_failed,values);n.className='alert alert-'+type+' mt-3';n.hidden=false;}
 function clearErrors(scope){section(scope).querySelectorAll('[data-field-error]').forEach(n=>n.remove());section(scope).querySelectorAll('[aria-invalid]').forEach(n=>{n.removeAttribute('aria-invalid');n.removeAttribute('aria-describedby');n.classList.remove('is-invalid');});}
 function errorAt(scope,target,key){const n=el('div',{class:'text-danger small mt-1 mb-2','data-field-error':'',role:'alert'},t['ws_'+key]||t.ws_invalid);n.id='ws-error-'+Math.random().toString(36).slice(2);target.insertAdjacentElement('afterend',n);const inputs=target.matches('input,select')?[target]:[...target.querySelectorAll('input,select')];inputs.forEach(i=>{i.setAttribute('aria-invalid','true');i.setAttribute('aria-describedby',n.id);i.classList.add('is-invalid');});}
 function payload(scope){const data={scope,settings:{},slots:{}};
 if(scope==='timezone')data.settings.timezone=field('timezone').value;
 if(['collect','delivery'].includes(scope)){const mode=scope;if(mode==='collect')data.settings.quick_order_enabled=field('quick_order_enabled').checked?1:0;data.settings[mode+'_enabled']=field(mode+'_enabled').checked?1:0;data.settings[mode+'_open_days']=[...form.querySelectorAll('[name="'+mode+'_day"]:checked')].map(i=>Number(i.value));for(const key of ['hours_start','hours_end','cutoff'])data.settings[mode+'_'+key]=field(mode+'_'+key).value;for(const key of ['lead_hours','capacity_per_slot','slot_duration_min'])data.settings[mode+'_'+key]=field(mode+'_'+key).value===''?null:Number(field(mode+'_'+key).value);
 data.slots[mode]=[...root.querySelectorAll('[data-slots="'+mode+'"] .ws-slot')].map(row=>({start:row.querySelector('[data-slot-start]').value,end:row.querySelector('[data-slot-end]').value}));if(!data.settings[mode+'_enabled'])data.slots[mode]=data.slots[mode].filter(r=>r.start||r.end);}
 return data;}
 function validate(scope){clearErrors(scope);const data=payload(scope),s=data.settings;let valid=true;const fail=(target,key)=>{valid=false;errorAt(scope,target,key);};
 if(scope==='timezone'&&!s.timezone)fail(field('timezone'),'invalid');
 if(['collect','delivery'].includes(scope)){const m=scope,enabled=s[m+'_enabled'],a=s[m+'_hours_start'],b=s[m+'_hours_end'];
 if(enabled&&!s[m+'_open_days'].length)fail(section(m).querySelector('[name="'+m+'_day"]').parentElement.parentElement,'days_required');
 if(Boolean(a)!==Boolean(b)||(a&&a>=b)||(enabled&&!a))fail(field(m+'_hours_end'),'hours_invalid');
 for(const [key,min,max] of [['lead_hours',0,720],['capacity_per_slot',enabled?1:0,100000],['slot_duration_min',5,1440]]){const v=s[m+'_'+key];if(!Number.isInteger(v)||v<min||v>max)fail(field(m+'_'+key),key==='capacity_per_slot'?'capacity_invalid':'number_invalid');}
 const slots=data.slots[m],sorted=[...slots].sort((a,b)=>a.start.localeCompare(b.start));if((enabled&&!slots.length)||sorted.some((r,i)=>!r.start||!r.end||r.start>=r.end||(i&&r.start<sorted[i-1].end)))fail(root.querySelector('[data-slots="'+m+'"]'),'slots_invalid');
 }
 return {valid,data};}
 async function save(scope){if(busy)return;validated.add(scope);section(scope).querySelector('[data-section-notice]').hidden=true;const result=validate(scope);if(!result.valid){section(scope).querySelector('[aria-invalid]')?.focus();return;}busy=true;const button=root.querySelector('[data-save="'+scope+'"]');button.disabled=true;
 try{const saved=await request(result.data);renderSpecialDays(saved?.settings&&saved.slots?saved:await request());if(['collect','delivery'].includes(scope))renderCutoffs(saved.pickup_cutoffs);clearErrors(scope);validated.delete(scope);sectionNotice(scope,'saved','success');}
 catch(e){if(e.message==='WEBSHOP_PICKUP_SLOT_IN_USE'){sectionNotice(scope,'pickup_slot_in_use','danger',{slot:e.errors.slot_label||'',products:(e.errors.products||[]).join(', ')});}else if(e.field){const target=field(e.field)||(e.field.endsWith('_open_days')?section(scope).querySelector('[name="'+scope+'_day"]').parentElement.parentElement:null)||(e.field.endsWith('_slots')?root.querySelector('[data-slots="'+scope+'"]'):null);if(target)errorAt(scope,target,e.field.endsWith('_slots')?'slots_invalid':e.field.endsWith('_open_days')?'days_required':'invalid');else sectionNotice(scope,e.message);}else sectionNotice(scope,e.message);}
 finally{busy=false;button.disabled=false;}}
 root.querySelectorAll('[data-save]').forEach(b=>b.onclick=()=>save(b.dataset.save));
 cutoffSection.querySelector('[data-cutoff-save]').onclick=saveCutoff;cutoffSection.querySelector('[data-cutoff-cancel]').onclick=()=>resetCutoff();
 form.onsubmit=e=>{e.preventDefault();};
 const mail=root.querySelector('[data-mail-settings]');
 if(mail){const mf=name=>form.elements.namedItem('mail_'+name),mailNotice=mail.querySelector('[data-mail-notice]'),mailButton=mail.querySelector('[data-mail-save]'),testButton=mail.querySelector('[data-mail-test]'),passwordHelp=mail.querySelector('[data-mail-password-help]');let mailConfigured=false;
 const mailMessage=(key,type='danger')=>{mailNotice.textContent=t['ws_'+key]||t.ws_failed;mailNotice.className='alert alert-'+type+' mt-3';mailNotice.hidden=false;};
 const mailPayload=()=>({enabled:mf('enabled').checked?1:0,host:mf('host').value.trim(),port:Number(mf('port').value||465),encryption:mf('encryption').value,username:mf('username').value.trim(),password:mf('password').value,from_email:mf('from_email').value.trim(),from_name:mf('from_name').value.trim(),reply_to_email:mf('reply_to_email').value.trim()});
 const mailEnabled=()=>{const on=mf('enabled').checked;const canTest=!busy&&on&&mailConfigured;['host','port','encryption','username','from_email'].forEach(n=>mf(n).required=on);mailButton.disabled=busy;testButton.disabled=!canTest;passwordHelp.textContent=!on?t.ws_mail_test_enable:(mailConfigured?t.ws_mail_password_saved:t.ws_mail_password_required);testButton.title=canTest?'':(!on?t.ws_mail_test_enable:t.ws_mail_password_required);};
 const renderMail=data=>{mailConfigured=Boolean(data.configured);const hasSavedSettings=Boolean(data.updated_at||data.host||data.username||data.from_email);mf('enabled').checked=hasSavedSettings?Boolean(data.enabled):true;mf('host').value=data.host||'';mf('port').value=data.port||465;mf('encryption').value=data.encryption||'smtps';mf('username').value=data.username||'';mf('password').value='';mf('from_email').value=data.from_email||'';mf('from_name').value=data.from_name||'';mf('reply_to_email').value=data.reply_to_email||'';mailEnabled();};
 async function mailRequest(method,payload){const response=await fetch(root.dataset.mailEndpoint,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json'},...(payload?{body:JSON.stringify({...payload,_csrf:root.dataset.csrf})}:{})});const body=await response.json();if(!response.ok||body.success!==true)throw new Error(body.reason||'failed');return body.data;}
 async function loadMail(){try{renderMail(await mailRequest('GET'));}catch(_){mailMessage('mail_load_failed');}}
 mf('enabled').onchange=mailEnabled;
 mailButton.onclick=async()=>{if(busy)return;const data=mailPayload();if(data.enabled&&(!data.host||!data.username||!data.from_email||(!data.password&&!mailConfigured))){mailMessage('mail_required');return;}busy=true;mailEnabled();try{renderMail(await mailRequest('PUT',data));mailMessage('mail_saved','success');}catch(_){mailMessage('mail_save_failed');}finally{busy=false;mailEnabled();}};
 testButton.onclick=async()=>{if(busy)return;busy=true;mailEnabled();try{await mailRequest('POST',{});mailMessage('mail_test_sent','success');}catch(_){mailMessage('mail_test_failed');}finally{busy=false;mailEnabled();}};
 loadMail();}
 function changed(e){const scope=e.target.closest('[data-section]')?.dataset.section;if(!scope)return;const notice=section(scope).querySelector('[data-section-notice]');if(!notice)return;notice.hidden=true;if(validated.has(scope))validate(scope);}
 form.addEventListener('input',changed);form.addEventListener('change',changed);form.addEventListener('click',e=>{if(e.target.closest('[data-save]'))return;const scope=e.target.closest('[data-section]')?.dataset.section;if(scope&&validated.has(scope))queueMicrotask(()=>validate(scope));});
 load();loadWeekdayDiscounts();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();document.addEventListener('app:page-loaded',init);document.addEventListener('page:loaded',init);
})();
