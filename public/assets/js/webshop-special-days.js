// Special days of the webshop: the card and its dialog (views/webshop-settings/special-days.twig).
// Used by the webshop settings page and by the shop dashboard screen; request(payload) reads (no payload) or saves.
window.WebshopSpecialDays=(root,{t,request,...hooks})=>{
 const time=v=>v?String(v).slice(0,5):'',el=(tag,attrs={},text='')=>{const node=document.createElement(tag);Object.entries(attrs).forEach(([k,v])=>node.setAttribute(k,v));node.textContent=text;return node;};
 const replace=(text,values={})=>String(text||'').replace(/\{(\w+)\}/g,(_,key)=>values[key]??'');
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
    const saved=await request(slotsPayload(m,slots));delete day.slots[m];renderSpecialDays(saved?.settings&&saved.slots?saved:await request());hooks.slots?.(m,added,saved);}
   const saved=await request({scope:'exceptions',settings:{},slots:{},exceptions});renderSpecialDays(saved?.settings&&saved.exceptions?saved:await request());
   closeDay();const n=root.querySelector('[data-special-notice]');n.textContent=message;n.hidden=false;hooks.saved?.();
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
 return {render:renderSpecialDays};
};
