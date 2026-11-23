(() => {
'use strict';
const app=document.getElementById('offices-app'); if(!app)return;
const t=JSON.parse(document.getElementById('office-translations').textContent), root=app.dataset.root;
const q=(s,el=app)=>el.querySelector(s), qa=(s,el=app)=>[...el.querySelectorAll(s)];
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const label=k=>t[k]||t[String(k).toLowerCase()]||k;
const money=v=>new Intl.NumberFormat(document.documentElement.lang||'en',{minimumFractionDigits:2,maximumFractionDigits:2}).format(Number(v||0))+' '+app.dataset.currency;
const dialog=document.getElementById('office-editor'), fields=q('[data-fields]',dialog), form=q('form',dialog);
let offices=[], options={companies:[],products:[],clients:[]}, detail=null, current=null, tab='overview', busy=false, modal=null, loadSequence=0;
function feedback(message,error=false,el=q('[data-feedback]')){el.textContent=message;el.dataset.error=String(error);}
function saved(message=t.saved){feedback(message);if(typeof window.showSnack==='function')window.showSnack(true,message);document.dispatchEvent(new CustomEvent('offices:saved'));}
async function request(path='',method='GET',data={}){
 const res=await fetch(root+'/ajax/offices'+path,{method,credentials:'same-origin',headers:{Accept:'application/json',...(method==='GET'?{}:{'Content-Type':'application/json'})},...(method==='GET'?{}:{body:JSON.stringify({...data,_csrf:app.dataset.csrf})})});
 let json;try{json=await res.json();}catch(e){throw Error(t.failed);}
 if(!res.ok||json.success!==true)throw Error(t[json.reason]||t.failed);
 return json.data;
}
const array=(data,key)=>Array.isArray(data)?data:Array.isArray(data?.[key])?data[key]:[];
const officeData=()=>detail?.office||{};
const products=()=>options.products||[];
const productKey=p=>`${p.id_product??p.id}:${p.id_product_portion??''}`;
const productName=p=>[p.name,p.portion_name].filter(Boolean).join(' · ');
function field(name,type='text',value='',required=false,choices=null){
 const title=label(({id_company_client:'company',contact_email:'email',site_name:'name',extra_contact_name:'contact_person',extra_contact_email:'email',client_id:'person_name'})[name]||name), attrs=`name="${name}" ${required?'required':''}`;
 if(type==='checkbox')return `<label class="office-wide"><span><input type="checkbox" ${attrs} ${value?'checked':''}> ${esc(title)}</span></label>`;
 if(type==='select')return `<label>${esc(title)}<select ${attrs}>${!required?'':`<option value="">${esc(t.choose)}</option>`}${choices.map(c=>`<option value="${esc(c.value)}" ${String(c.value)===String(value)?'selected':''}>${esc(c.label)}</option>`).join('')}</select></label>`;
 return `<label ${type==='textarea'?'class="office-wide"':''}>${esc(title)}${type==='textarea'?`<textarea ${attrs} rows="3">${esc(value)}</textarea>`:`<input type="${type}" ${attrs} value="${esc(value)}" ${type==='number'?'min="0" step="0.01"':''}>`}</label>`;
}
const billingChoices=()=>[{value:'person',label:t.person},{value:'company',label:t.company_pays}];
const statusChoices=(offer=false)=>[{value:offer?'draft':'pending',label:offer?t.draft:t.pending},{value:'active',label:t.active}];
function values(container=fields){const d={};qa('[name]',container).forEach(input=>{if(input.type==='checkbox')d[input.name]=input.checked;else if(input.type==='radio'){if(input.checked)d[input.name]=input.value.trim();}else if(input.multiple)d[input.name]=[...input.selectedOptions].map(o=>o.value);else d[input.name]=input.value.trim();});return d;}
async function load(){
 feedback(t.loading);try{const [list,opts]=await Promise.all([request(),request('/options')]);offices=array(list,'offices');options=opts;current=null;detail=null;renderList();feedback('');}
 catch(e){feedback(e.message,true);}
}
const companyName=o=>o.company_name||(options.companies||[]).find(c=>Number(c.id)===Number(o.id_company_client))?.name||'';
const brochureFilename=name=>{const safe=String(name??'').trim().replace(/[\\/:*?"<>|\u0000-\u001F]+/g,'-').replace(/\s+/g,' ').replace(/^\.+|\.+$/g,'').slice(0,120);return `brochure-${safe||'office'}.pdf`;};
const icon=kind=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${{poster:'<rect x="5" y="2" width="14" height="20"/><path d="M8 6h8M8 10h8M8 14h4"/>',cards:'<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M5 9h8M5 13h5M17 9v6"/>',catalog:'<path d="M4 6h16M4 12h10M4 18h7"/><circle cx="18" cy="16" r="3"/>',offer:'<path d="M4 7h16v10H4z"/><path d="M8 7V5h8v2M8 12h8M10 15h4"/>',members:'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',brochure:'<path d="M3 4h7l2 2 2-2h7v16h-7l-2 2-2-2H3zM12 6v16"/>',invite:'<path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l2-2"/>',settings:'<circle cx="12" cy="12" r="3"/><path d="m9 3-1 3-3 1-2 3 2 2-1 4 3 2h3l2 3 3-2 3-1 2-3-1-3 1-3-3-2-3-1z"/>',edit:'<path d="M12 20h9M16 4l4 4L7 21l-4 1 1-4z"/>',delete:'<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>'}[kind]}</svg>`;
function renderList(){const search=q('[data-office-search]').value.toLocaleLowerCase(),status=q('[data-office-status]').value;
 const matches=offices.filter(o=>(!status||o.status===status)&&[o.name,companyName(o),o.tax_number,o.primary_city,o.contact_person].join(' ').toLocaleLowerCase().includes(search));
 q('[data-office-list]').innerHTML=`<div class="office-overview-scroll"><table class="office-overview-table"><thead><tr>${[t.edit_office,t.edit_city_vat,t.status,t.catalog,t.offers,t.show_prices,t.sites,t.departments,t.edit_actions].map(title=>`<th>${esc(title)}</th>`).join('')}</tr></thead><tbody>${matches.map(o=>{const id=Number(o.id);return `<tr data-office-row="${id}"><td><strong>${esc(o.name)}</strong><small>${esc([o.contact_person,o.billing_mode==='company'?t.company_pays:t.person].filter(Boolean).join(' · '))}</small></td><td>${esc([o.primary_postal_code,o.primary_city].filter(Boolean).join(' '))}<small>${esc(o.tax_number)}</small></td><td><button type="button" class="office-overview-status" data-status="${esc(o.status)}" data-office-action="edit" data-id="${id}">${esc(label(o.status))}</button></td><td><strong>${esc(o.assortment_mode==='full'?t.edit_catalog_full:t.edit_catalog_custom)}</strong><small>${o.catalog_count==null?'—':esc(o.catalog_count+' '+t.edit_products_count)}</small></td><td class="office-count">${esc(o.offer_count??0)}</td><td><strong>${esc(o.show_prices===false||Number(o.show_prices)===0?t.edit_no:t.edit_yes)}</strong><small>${esc(o.show_prices===false||Number(o.show_prices)===0?t.edit_prices_hidden:t.edit_prices_visible)}</small></td><td class="office-count"><button type="button" class="btn btn-outline-primary" data-office-action="sites" data-id="${id}" title="${esc(t.sites_manage)}">${esc(o.site_count??0)} · ${esc(t.sites_manage_short)}</button></td><td class="office-count">${esc(o.department_count??'—')}</td><td><div class="office-row-actions"><button type="button" class="btn btn-outline-primary" data-office-action="loyalty" data-id="${id}">${esc(t.company_loyalty)}</button><a class="office-action-members" href="${root}/offices/${id}/members" title="${esc(t.members)}" aria-label="${esc(t.members)}">${icon('members')}</a><a class="office-action-catalog" href="${root}/offices/${id}/catalog" title="${esc(t.catalog)}" aria-label="${esc(t.catalog)}">${icon('catalog')}</a><a class="office-action-offer" href="${root}/offices/${id}/offers" title="${esc(t.edit_action_offer)}" aria-label="${esc(t.edit_action_offer)}">${icon('offer')}</a><button type="button" class="office-action-document" data-office-action="brochure" data-id="${id}" title="${esc(t.brochure)}" aria-label="${esc(t.brochure)}">${icon('brochure')}</button><button type="button" class="office-action-document" data-office-action="poster" data-id="${id}" title="${esc(t.print_poster)}" aria-label="${esc(t.print_poster)}">${icon('poster')}</button><button type="button" class="office-action-document" data-office-action="cards" data-id="${id}" title="${esc(t.print_cards)}" aria-label="${esc(t.print_cards)}">${icon('cards')}</button>${['invite','settings','edit','delete'].map(action=>`<button type="button" class="office-action-${action}" data-office-action="${action}" data-id="${id}" title="${esc(t['edit_action_'+action])}" aria-label="${esc(t['edit_action_'+action])}">${icon(action)}</button>`).join('')}</div></td></tr>`;}).join('')||`<tr><td colspan="9" class="office-empty">${esc(t.empty)}</td></tr>`}</tbody></table></div>`;
}
async function selectOffice(id){const seq=++loadSequence;current=id;renderList();feedback(t.loading);try{const d=await request('/'+id);if(seq!==loadSequence)return;detail=d;renderDetail();feedback('');return true;}catch(e){if(seq!==loadSequence)return;detail=null;renderDetail();feedback(e.message,true);return false;}}
function openCompanyLoyalty() {
    const loyalty = detail.company_loyalty;
    const body = loyalty ? `<p><strong>${esc(t.company_balance)}</strong> ${esc(loyalty.balance)}</p>
        <h3>${esc(t.company_recent)}</h3>
        <div class="office-overflow"><table class="office-table"><thead><tr><th>${esc(t.name)}</th>
        <th>${esc(t.company_order)}</th><th>${esc(t.company_points)}</th></tr></thead>
        <tbody>${loyalty.history.map(row => `<tr><td>${esc(row.office_name || row.id_office)}</td>
        <td>#${esc(row.id_client_order)} <small>${esc(row.earned_at)}</small></td><td>${esc(row.points)}</td></tr>`).join('')
        || `<tr><td colspan="3">${esc(t.company_no_history)}</td></tr>`}</tbody></table></div>`
        : `<p>${esc(t.company_no_program)}</p>`;
    openModal(t.company_loyalty, body, null);
    q('[data-submit]', dialog).hidden = true;
}
function openBrochure(){
 const offers=detail.offers||[],officeId=current;
 openModal(t.brochure,`<p><strong>${esc(officeData().name)}</strong></p><p class="office-hint">${esc(t.brochure_hint)}</p><label class="office-fixed-switch"><input type="checkbox" name="brochure_catalog" checked> ${esc(t.brochure_catalog)}</label><label class="office-fixed-switch"><input type="checkbox" name="brochure_offers" ${offers.length?'':'disabled'}> ${esc(t.brochure_offers)}</label><div data-brochure-offers hidden>${offers.map(o=>`<label class="office-fixed-switch"><input type="checkbox" data-brochure-offer value="${Number(o.id)}" checked> ${esc(o.name)} · ${esc(label(o.status))} · ${esc(o.valid_from||'—')} – ${esc(o.valid_to||'—')}</label>`).join('')}</div>${offers.length?'':`<p class="office-hint">${esc(t.brochure_no_offers)}</p>`}`,async()=>{
  const catalog=q('[name=brochure_catalog]',fields).checked,withOffers=q('[name=brochure_offers]',fields).checked;
  const offer_ids=withOffers?qa('[data-brochure-offer]:checked',fields).map(el=>Number(el.value)):[];
  if((!catalog&&!offer_ids.length)||(withOffers&&!offer_ids.length))throw Error(t.brochure_select);
  const res=await fetch(`${root}/ajax/offices/${officeId}/brochure`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({catalog,offer_ids,_csrf:app.dataset.csrf})});
  if(!res.ok||!res.headers.get('Content-Type')?.includes('application/pdf'))throw Error(t.brochure_error);
  const blob=await res.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=brochureFilename(officeData().name);document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
  return t.brochure_ready;
 });
 dialog.classList.add('office-brochure-modal');q('[data-submit]',dialog).textContent=t.brochure_download;
 modal.change=event=>{if(event.target.name==='brochure_offers')q('[data-brochure-offers]',fields).hidden=!event.target.checked;};
}

async function downloadPrint(officeId,kind,payload){
 const res=await fetch(`${root}/ajax/offices/${officeId}/${kind}`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({...payload,_csrf:app.dataset.csrf})});
 if(!res.ok||!res.headers.get('Content-Type')?.includes('application/pdf')){let error;try{error=await res.json();}catch{}throw Error(t[error?.reason]||t.print_failed);}
 const blob=await res.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=`office-${officeId}-${kind}.pdf`;document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
 return t.print_ready;
}
function openPoster(){
 const officeId=current,offers=detail.offers||[];
 openModal(t.print_poster,`<p><strong>${esc(officeData().name)}</strong></p><p class="office-hint">${esc(t.print_poster_hint)}</p><label>${esc(t.print_source)}<select name="print_offer"><option value="">${esc(t.catalog)}</option>${offers.map(o=>`<option value="${Number(o.id)}">${esc(o.name)}</option>`).join('')}</select></label>`,()=>downloadPrint(officeId,'poster',{offer_id:q('[name=print_offer]',fields).value?Number(q('[name=print_offer]',fields).value):null}));
 dialog.classList.add('office-print-modal');q('[data-submit]',dialog).textContent=t.print_download;
}
function randomPrintCode(){
 const alphabet='ABCDEFGHJKLMNPQRSTUVWXYZ23456789',bytes=new Uint8Array(6);crypto.getRandomValues(bytes);
 // Alphabet contains 32 symbols, so the mapping is unbiased.
 return [...bytes].map(byte=>alphabet[byte%alphabet.length]).join('');
}
function openCards(){
 const officeId=current,office=officeData(),allowed=new Set((detail.catalog?.product_ids||[]).map(Number)),unique=[...new Map(products().filter(p=>!p.id_product_portion&&(office.assortment_mode!=='custom'||allowed.has(Number(p.id_product??p.id)))).map(p=>[Number(p.id_product??p.id),p])).values()];
 let rows=[{name:'',code:randomPrintCode()}],requestKey=crypto.randomUUID().replaceAll('-',''),lastPayload='';
 const expiry=new Date();expiry.setDate(expiry.getDate()+30);
 openModal(t.print_cards,`<p><strong>${esc(office.name)}</strong></p><p class="office-hint">${esc(t.print_cards_hint)}</p><div class="office-grid"><label>${esc(t.print_mode)}<select name="print_mode"><option value="personalized">${esc(t.print_personalized)}</option><option value="blank">${esc(t.print_blank)}</option></select></label><label>${esc(t.print_product)}<select name="print_product" required><option value="">${esc(t.choose)}</option>${unique.map(p=>`<option value="${Number(p.id_product??p.id)}">${esc(p.name)}</option>`).join('')}</select></label><label>${esc(t.print_valid_to)}<input name="print_valid_to" type="date" value="${expiry.getFullYear()}-${String(expiry.getMonth()+1).padStart(2,'0')}-${String(expiry.getDate()).padStart(2,'0')}" required></label></div><div class="office-print-cards" data-print-rows></div><div class="office-actions"><button type="button" class="btn btn-outline-primary" data-print-add>${esc(t.print_add)}</button><button type="button" class="btn btn-outline-secondary" data-print-regenerate>${esc(t.print_regenerate)}</button></div><p class="office-hint">${esc(t.print_voucher_hint)}</p><p class="office-hint">${esc(t.print_qr_validity)}</p><section class="office-print-history"><button type="button" class="btn btn-outline-secondary" data-print-history>${esc(t.print_history)}</button><div data-print-history-content hidden><div data-print-history-list></div><button type="button" class="btn btn-outline-secondary" data-print-history-more hidden>${esc(t.print_history_more)}</button><p data-print-history-feedback role="status"></p></div></section>`,async()=>{
  const mode=q('[name=print_mode]',fields).value;
  const payload={mode,product_id:Number(q('[name=print_product]',fields).value),valid_to:q('[name=print_valid_to]',fields).value,cards:rows.map(row=>({name:mode==='blank'?'':row.name.trim(),code:row.code}))};
  if(!payload.product_id||!payload.valid_to||payload.cards.some(c=>(mode==='personalized'&&!c.name)||!/^[A-Z0-9]{6}$/.test(c.code))||new Set(payload.cards.map(c=>c.code)).size!==rows.length)throw Error(t.print_invalid);
  const signature=JSON.stringify(payload);if(lastPayload&&lastPayload!==signature)requestKey=crypto.randomUUID().replaceAll('-','');lastPayload=signature;
  return downloadPrint(officeId,'cards',{...payload,request_key:requestKey});
 });
 dialog.classList.add('office-print-modal');q('[data-submit]',dialog).textContent=t.print_save_download;
 const historyBox=q('[data-print-history-content]',fields),historyList=q('[data-print-history-list]',fields),historyFeedback=q('[data-print-history-feedback]',fields);
 let historyBusy=false,historyLoaded=false,nextBefore=null;
 const historyLoad=async(more=false)=>{
  if(historyBusy)return;historyBusy=true;historyBox.hidden=false;historyFeedback.textContent=t.loading;
  try{
   const data=await request('/'+officeId+'/print-batches'+(more&&nextBefore?'?before='+encodeURIComponent(nextBefore):''));
   const items=(data.batches||[]).map(batch=>{
    const date=new Date(String(batch.created_at).replace(' ','T')+'Z');
    const created=Number.isNaN(date.getTime())?batch.created_at:date.toLocaleString(document.documentElement.lang||undefined);
    return `<tr><td>${esc(created)}</td><td>${esc(batch.mode==='personalized'?t.print_personalized:t.print_blank)}</td><td>${esc(batch.product_name)}</td><td>${esc(batch.card_count)}</td><td>${esc(batch.valid_to)}</td><td><button type="button" class="btn btn-outline-primary" data-print-saved="${esc(batch.id)}">${esc(t.print_download)}</button></td></tr>`;
   }).join('');
   if(more){q('tbody',historyList)?.insertAdjacentHTML('beforeend',items);}else{historyList.innerHTML=items?`<div class="office-overflow"><table class="office-table"><thead><tr>${[t.print_created,t.print_mode,t.product,t.print_quantity,t.print_valid_to,t.print_download].map(label=>`<th>${esc(label)}</th>`).join('')}</tr></thead><tbody>${items}</tbody></table></div>`:`<p>${esc(t.print_history_empty)}</p>`;}
   nextBefore=data.next_before;historyLoaded=true;q('[data-print-history-more]',historyBox).hidden=!nextBefore;historyFeedback.textContent='';
  }catch(error){historyFeedback.textContent=error.message||t.print_failed;}finally{historyBusy=false;}
 };
 const savedDownload=async batch=>{
  if(historyBusy||!/^[1-9][0-9]{0,19}$/.test(batch))return;historyBusy=true;historyFeedback.textContent=t.loading;
  try{
   const res=await fetch(`${root}/ajax/offices/${officeId}/print-batches/${batch}/pdf`,{credentials:'same-origin',headers:{Accept:'application/pdf'}});
   if(!res.ok||!res.headers.get('Content-Type')?.includes('application/pdf'))throw Error(t.print_failed);
   const url=URL.createObjectURL(await res.blob()),link=document.createElement('a');link.href=url;link.download=`office-${officeId}-cards-${batch}.pdf`;document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);historyFeedback.textContent=t.print_ready;
  }catch(error){historyFeedback.textContent=error.message||t.print_failed;}finally{historyBusy=false;}
 };
 const freshCode=()=>{let code;do{code=randomPrintCode();}while(rows.some(row=>row.code===code));return code;};
 const render=()=>{
  const blank=q('[name=print_mode]',fields).value==='blank';
  q('[data-print-rows]',fields).innerHTML=rows.map((row,i)=>`<div class="office-print-row" data-print-row="${i}"><span>${i+1}.</span><label>${esc(t.person_name)}<input data-print-name maxlength="100" value="${esc(row.name)}" ${blank?'disabled placeholder="................................"':'required'}></label><label>${esc(t.print_code)}<input data-print-code value="${esc(row.code)}" maxlength="6" minlength="6" pattern="[A-Z0-9]{6}" required autocomplete="off"></label><button type="button" class="btn btn-outline-danger" data-print-remove="${i}" ${rows.length===1?'disabled':''} aria-label="${esc(t.remove)}">×</button></div>`).join('');
  q('[data-print-add]',fields).disabled=rows.length>=60;
 };
 render();
 modal.change=e=>{if(e.target.name==='print_mode')render();};
 modal.input=e=>{const row=e.target.closest('[data-print-row]');if(!row)return;const item=rows[Number(row.dataset.printRow)];if(e.target.hasAttribute('data-print-name'))item.name=e.target.value;if(e.target.hasAttribute('data-print-code')){e.target.value=e.target.value.toUpperCase().replace(/[^A-Z0-9]/g,'');item.code=e.target.value;}};
 modal.click=e=>{if(busy)return;const button=e.target.closest('button');if(!button)return;if(button.hasAttribute('data-print-history')){if(historyLoaded)historyBox.hidden=!historyBox.hidden;else historyLoad();}if(button.hasAttribute('data-print-history-more'))historyLoad(true);if(button.hasAttribute('data-print-saved'))savedDownload(button.dataset.printSaved);if(button.hasAttribute('data-print-add')&&rows.length<60){rows.push({name:'',code:freshCode()});render();q('[data-print-row]:last-child input',fields)?.focus();}if(button.hasAttribute('data-print-remove')&&rows.length>1){rows.splice(Number(button.dataset.printRemove),1);render();}if(button.hasAttribute('data-print-regenerate')){rows.forEach(row=>row.code=freshCode());render();}};
}
function openSettings(){openDeliverySettings();}
async function copyText(value){
 if(navigator.clipboard?.writeText){await navigator.clipboard.writeText(value);return;}
 const input=q('[data-office-invite-url]',fields);input.focus();input.select();if(!document.execCommand('copy'))throw Error(t.failed);
}
async function editShopWebshopUrl() {
 try {
  const config = await request('/webshop-url');
  openModal(t.invite_webshop_url,
   `<p class="office-hint">${esc(t.shop_webshop_url_receipts_hint)}</p><label class="office-wide">${esc(t.invite_webshop_url)}<input name="webshop_base_url" type="url" value="${esc(config.webshop_base_url)}" placeholder="https://webshop.example.com" required></label>`,
   async data => { await request('/webshop-url', 'PUT', { webshop_base_url: data.webshop_base_url }); });
 } catch (error) {
  feedback(error.message, true);
 }
}
async function inviteOffice(){
 const office=officeData();let config, state;
 try{[config,state]=await Promise.all([request('/webshop-url'),request('/'+current+'/invite')]);}catch(error){feedback(error.message,true);return;}
 const render=()=>{
  const invite=state?.invite, url=invite?.url||'';
  const configForm=config.webshop_base_url?`<p class="office-hint">${esc(t.invite_webshop_configured)} <strong>${esc(config.webshop_base_url)}</strong></p>`:`<div class="office-grid"><label class="office-wide">${esc(t.invite_webshop_url)}<input name="webshop_base_url" type="url" required placeholder="https://webshop.example.com"></label></div><p class="office-hint">${esc(t.invite_webshop_url_hint)}</p>`;
  const active=invite?`<section class="office-invite-state"><p><strong>${esc(t.invite_active)}</strong></p><label class="office-wide">${esc(t.invite_link)}<input data-office-invite-url type="url" readonly value="${esc(url)}"></label><p class="office-hint">${esc(t.invite_expires)}: ${esc(invite.expires_at||'—')} · ${esc(t.invite_uses)}: ${esc(invite.uses??0)}</p><div class="office-actions"><button type="button" class="btn btn-outline-primary" data-office-invite-copy>${esc(t.edit_copy_link)}</button><button type="button" class="btn btn-outline-danger" data-office-invite-revoke>${esc(t.invite_revoke)}</button></div></section>`:`<p class="office-hint">${esc(t.invite_none)}</p>`;
  fields.innerHTML=`<p>${esc(t.invite_intro)}</p><p><strong>${esc(office.name)}</strong> · ${esc(office.tax_number)}</p>${configForm}${active}<section class="office-invite-state"><label class="office-wide">${esc(t.members_email)}<input type="email" data-office-invite-email autocomplete="email"></label><div class="office-actions"><button type="button" class="btn btn-outline-primary" data-office-invite-email-send>${esc(t.members_invite_email)}</button></div></section><div class="office-actions"><button type="button" class="btn btn-primary" data-office-invite-issue>${esc(invite?t.invite_rotate:t.invite_issue)}</button></div><p data-office-invite-result class="office-hint"></p>`;
 };
 openModal(t.edit_action_invite,'',async()=>false);dialog.classList.add('office-invite-modal');q('[data-submit]',dialog).hidden=true;render();
 modal.click=async event=>{
  const button=event.target.closest('button');if(!button)return;
  if(button.hasAttribute('data-office-invite-copy')){const url=q('[data-office-invite-url]',fields)?.value;if(!url)throw Error(t.invite_none);await copyText(url);q('[data-office-invite-result]',fields).textContent=t.edit_link_copied;}
  if(button.hasAttribute('data-office-invite-email-send')){
   const input=q('[data-office-invite-email]',fields),email=input.value.trim();
   if(!email||!input.checkValidity())throw Error(t.members_email_invalid);
   button.disabled=true;
   try{const result=await request('/'+current+'/members/invite','POST',{email,locale:document.documentElement.lang||'en'});state={invite:result.invite};render();q('[data-office-invite-result]',fields).textContent=t.members_invite_queued;}
   finally{button.disabled=false;}
  }
  if(button.hasAttribute('data-office-invite-issue')){
   const value=q('[name=webshop_base_url]',fields)?.value?.trim();
   if(value){config=await request('/webshop-url','PUT',{webshop_base_url:value});}
   if(!config.webshop_base_url)throw Error(t.invite_webshop_required);
   state=await request('/'+current+'/invite','POST');render();q('[data-office-invite-result]',fields).textContent=t.invite_issued;
  }
  if(button.hasAttribute('data-office-invite-revoke')){if(!confirm(t.invite_revoke_confirm))return;await request('/'+current+'/invite','DELETE');state={invite:null};render();q('[data-office-invite-result]',fields).textContent=t.invite_revoked;}
 };
}
function renderDetail(){const target=q('[data-office-detail]');if(!target)return;if(!detail){target.innerHTML=`<p class="office-empty">${esc(t.select_office)}</p>`;return;}
 const o=officeData();target.innerHTML=`<div class="office-heading"><div><h2>${esc(o.name)}</h2><p class="office-hint">${esc(detail.company?.name||detail.company?.company_name||o.company_name||'')} · ${esc(o.tax_number)}</p></div><a class="btn btn-outline-primary" href="${root}/offices/${Number(o.id)}/catalog">${esc(t.catalog)}</a></div><div class="office-tabs" role="tablist">${['overview','offers','sites','departments','staff','contacts','settings','vouchers'].map(k=>`<button type="button" role="tab" aria-selected="${tab===k}" data-tab="${k}">${esc(t[k])}</button>`).join('')}</div><section class="office-section" data-section></section>`;
 const section=q('[data-section]');
 if(tab==='overview'){section.innerHTML=`<dl class="office-grid">${['name','tax_number','contact_person','contact_email'].map(k=>`<div><dt>${esc(label(k==='contact_email'?'email':k))}</dt><dd>${esc(o[k]||'—')}</dd></div>`).join('')}</dl><p>${esc(o.conditions||'')}</p><div class="office-actions"><button class="btn btn-primary" type="button" data-edit-office>${esc(t.edit)}</button><button class="btn btn-outline-danger" type="button" data-delete-office>${esc(t.remove)}</button></div>`;}
 if(tab==='catalog')renderCatalog(section);
 if(tab==='offers')renderOffers(section);
 if(['sites','departments','contacts','vouchers','staff'].includes(tab))renderResource(section,tab);
 if(tab==='settings'){section.innerHTML=`<form data-settings><div class="office-grid">${field('billing_mode','select',o.billing_mode||'person',true,billingChoices())}${field('show_prices','checkbox',o.show_prices!==false&&Number(o.show_prices)!==0)}${field('conditions','textarea',o.conditions||'')}${profileFields(o)}</div><div class="office-delivery-settings"><div><h3>${esc(t.delivery_commitment)}</h3><p class="office-hint">${esc(t.delivery_modal_hint)}</p></div><button class="btn btn-outline-primary" type="button" data-edit-delivery>${esc(t.edit_change_delivery)}</button></div><p class="office-hint">${esc(t.voucher_hint)}</p><button class="btn btn-primary" type="submit">${esc(t.save)}</button></form>`;}
}
function renderCatalog(section){
 const catalog=detail.catalog||{}, ids=new Set((Array.isArray(catalog)?catalog:catalog.product_ids||[]).map(p=>Number(typeof p==='object'?p.id_product??p.product_id??p.id:p)));
 const seen=new Set();const unique=products().filter(p=>{const id=Number(p.id_product??p.id);if(seen.has(id))return false;seen.add(id);return true;});
 section.innerHTML=`<p class="office-hint">${esc(t.catalog_hint)}</p><input class="office-full" type="search" data-product-search aria-label="${esc(t.product)}" placeholder="${esc(t.product)}"><form data-catalog><div class="office-overflow"><table class="office-table"><thead><tr><th>${esc(t.choose)}</th><th>${esc(t.product)}</th></tr></thead><tbody>${unique.map(p=>`<tr data-product-row><td><input type="checkbox" name="product" value="${Number(p.id_product??p.id)}" ${ids.has(Number(p.id_product??p.id))?'checked':''} aria-label="${esc(productName(p))}"></td><td>${esc(p.name)}<small class="office-hint"> ${esc(p.category_name||'')}</small></td></tr>`).join('')}</tbody></table></div><div class="office-app-footer"><button class="btn btn-primary" type="submit">${esc(t.save)}</button></div></form>`;
}
function renderOffers(section){const offers=array(detail.offers,'offers');section.innerHTML=`<p class="office-hint">${esc(t.discount_hint)}</p><button type="button" class="btn btn-primary" data-add-offer>${esc(t.add)}</button><div class="office-overflow"><table class="office-table"><thead><tr><th>${esc(t.name)}</th><th>${esc(t.billing_mode)}</th><th>${esc(t.status)}</th><th></th></tr></thead><tbody>${offers.map(o=>`<tr><td>${esc(o.name)}<small class="office-hint"> ${esc(o.valid_from||'')} – ${esc(o.valid_to||'')}</small></td><td>${esc(o.billing_mode==='company'?t.company_pays:t.person)}</td><td>${esc(label(o.status))}</td><td><button type="button" class="btn btn-outline-primary" data-edit-offer="${Number(o.id)}">${esc(t.edit)}</button> <button type="button" class="btn btn-outline-danger" data-delete-resource="offers" data-id="${Number(o.id)}">${esc(t.remove)}</button></td></tr>`).join('')||`<tr><td colspan="4">${esc(t.empty)}</td></tr>`}</tbody></table></div>`;}
function renderResource(section,resource){
 const rows=array(detail[resource],resource);const columns={sites:['name','address','city'],departments:['name','headcount'],contacts:['name','email','phone','function'],staff:['name','email'],vouchers:['code','voucher_target','voucher_limits','voucher_validity','status']}[resource];
 section.innerHTML=`${resource==='sites'?`<p><a href="${root}/client-orders/delivery-routes" class="btn btn-outline-primary">${esc(t.routes_link)}</a></p>`:''}${resource==='vouchers'?`<p class="office-hint">${esc(t.voucher_hint)}</p>`:''}<button type="button" class="btn btn-primary" data-add-resource="${resource}">${esc(t.add)}</button><div class="office-overflow"><table class="office-table"><thead><tr>${columns.map(k=>`<th>${esc(label(k))}</th>`).join('')}<th></th></tr></thead><tbody>${rows.map(row=>`<tr>${columns.map(k=>`<td>${esc(k==='voucher_target'?(row.id_customer?'#'+row.id_customer:t.voucher_office):k==='voucher_limits'?[row.usage_count||0,row.usage_limit||row.usage_limit_total||'—'].join(' / '):k==='voucher_validity'?[row.valid_from||'—',row.valid_to||'—'].join(' – '):k==='role'||k==='status'?label(row[k]):row[k]??'—')}</td>`).join('')}<td>${resource!=='vouchers'?`<button type="button" class="btn btn-outline-primary" data-edit-resource="${resource}" data-id="${Number(row.id??row.client_id)}">${esc(t.edit)}</button>`:''} <button type="button" class="btn btn-outline-danger" data-delete-resource="${resource}" data-id="${Number(row.id??row.client_id)}">${esc(resource==='vouchers'?t.disable_voucher:t.remove)}</button></td></tr>`).join('')||`<tr><td colspan="${columns.length+1}">${esc(t.empty)}</td></tr>`}</tbody></table></div>`;
}
let choiceInstances=[];
function initChoices(){if(!window.Choices)return;qa('select.office-choices',fields).forEach(select=>{if(select.dataset.choice==='active')return;choiceInstances.push(new Choices(select,{searchEnabled:true,shouldSort:false,allowHTML:false,itemSelectText:'',searchPlaceholderValue:t.search,noResultsText:t.no_matching_people,noChoicesText:t.empty}));});}
function openModal(title,html,onSave){dialog.classList.remove('office-onboarding','office-edit-modal','office-invite-modal','office-delivery-modal','office-delete-modal','office-brochure-modal','office-sites-modal','office-print-modal');choiceInstances.forEach(instance=>instance.destroy());choiceInstances=[];form.noValidate=false;modal={onSave};q('#office-editor-title',dialog).textContent=title;fields.innerHTML=html;q('[data-steps]',dialog).innerHTML='';q('[data-next]',dialog).hidden=true;q('[data-back]',dialog).hidden=true;const submit=q('[data-submit]',dialog);submit.hidden=false;submit.textContent=t.save;feedback('',false,q('[data-modal-feedback]',dialog));dialog.showModal();initChoices();}
function companyChoices(){return (options.companies||[]).map(c=>({value:c.id,label:`${c.name||c.company_name} · ${c.tax_number||''}`}));}
function profileFields(o={}){return `${field('segment','select',o.segment||'',false,[{value:'',label:t.choose},...['horeca','retail','corporate','event'].map(value=>({value,label:t['segment_'+value]}))])}${field('payment_terms','text',o.payment_terms||'')}${field('credit_limit','number',o.credit_limit??'')}${field('webshop_discount_percent','number',o.webshop_discount_percent??'')}${field('free_shipping_terms','text',o.free_shipping_terms||'')}<p class="office-wide office-hint">${esc(t.commercial_profile_hint)}</p>`;}
function deliveryDays(o={}){return `<div class="office-wide office-chips">${[1,2,3,4,5,6,7].map(day=>`<label><input type="checkbox" data-delivery-day value="${day}" ${(o.delivery_days||[]).map(Number).includes(day)?'checked':''}><span>${esc(t['day_'+day])}</span></label>`).join('')}</div>`;}
async function openDeliverySettings(){
 let settings;try{settings=await request('/'+current+'/delivery-settings');}catch(error){feedback(error.message,true);return;}
 const office=officeData(), routeChoices=[{value:'',label:t.delivery_no_route},...(options.routes||[]).map(route=>({value:route.id,label:route.name}))];
 const days=[0,1,2,3].map(value=>({value,label:value===0?t.delivery_same_day:t.delivery_days_before.replace('{count}',value)}));
 const html=`<p class="office-hint">${esc(t.delivery_source_hint)}</p><section class="office-delivery-modal-section office-delivery-office"><label>${esc(t.delivery_office)}<input readonly value="${esc(office.name)}"></label><p class="office-hint">${esc(t.delivery_office_hint)}</p></section><section class="office-delivery-modal-section"><div class="office-grid">${field('route_id','select',settings.route?.id??'',false,routeChoices)}${field('delivery_window_start','time',settings.delivery_window_start||'')}${field('delivery_window_end','time',settings.delivery_window_end||'')}${field('cutoff_time','time',settings.cutoff_time||'')}<label>${esc(t.cutoff_days_before)}<select name="cutoff_days_before" required>${days.map(option=>`<option value="${option.value}" ${Number(settings.cutoff_days_before)===option.value?'selected':''}>${esc(option.label)}</option>`).join('')}</select><small class="office-hint">${esc(t.delivery_days_before_hint)}</small></label><div class="office-wide"><span>${esc(t.delivery_drop_minutes)}</span><div class="office-chips office-delivery-duration">${[5,10,15].map(value=>`<label><input type="radio" name="drop_minutes" value="${value}" ${Number(settings.drop_minutes)===value?'checked':''}><span>${value} min</span></label>`).join('')}</div><p class="office-hint">${esc(t.delivery_cutoff_hint)}</p></div></div></section>`;
 openModal(t.delivery_modal_title,html,async data=>{await request('/'+current+'/delivery-settings','PUT',{route_id:data.route_id?Number(data.route_id):null,delivery_window_start:data.delivery_window_start||null,delivery_window_end:data.delivery_window_end||null,cutoff_time:data.cutoff_time||null,cutoff_days_before:Number(data.cutoff_days_before),drop_minutes:Number(data.drop_minutes)});return t.delivery_saved;});
 dialog.classList.add('office-delivery-modal');
}
function officeFields(o={}){return `<div class="office-grid">${field('id_company_client','select',o.id_company_client||'',true,companyChoices()).replace('<select ','<select class="office-choices" ')}${field('name','text',o.name||'',true)}${field('tax_number','text',o.tax_number||'',true)}${field('status','select',o.status||'active',true,statusChoices())}</div><p class="office-hint">${esc(t.nip_hint)}</p>`;}
function manageSites(){
 const officeId=current;let changed=false;
 dialog.addEventListener('close',()=>{if(changed)load();},{once:true});
 const manager=window.OfficeSites({t,esc,field,detail,options,request,openModal,fields,dialog,onChanged:sites=>{
  detail.sites=sites;
  const primary=sites.find(site=>Number(site.is_default)===1)||sites[0]||{};
  offices=offices.map(o=>Number(o.id)===officeId?{...o,site_count:sites.length,primary_postal_code:primary.postal_code,primary_city:primary.city}:o);
  renderList();
  changed=true;
 }});
 Object.assign(modal,manager);
}
function editOffice(){const editor=window.OfficeEdit({t,esc,field,detail,options,request,openModal,fields,dialog,values,openSettings});Object.assign(modal,editor);}
function editResource(resource,id=null){const row=(array(detail[resource],resource).find(r=>Number(r.id??r.client_id)===id))||{};let html='';
 if(resource==='sites')html=field('name','text',row.name||'',true)+field('address','text',row.address||'',true)+field('postal_code','text',row.postal_code||'')+field('city','text',row.city||'')+field('country','text',row.country||'BE')+field('building','text',row.building||'')+field('floor','text',row.floor||'')+field('access_minutes','number',row.access_minutes??'')+field('route_id','select',row.route_id||'',false,[{value:'',label:t.choose},...(options.routes||[]).map(r=>({value:r.id,label:r.name}))])+field('notes','textarea',row.notes||'')+field('is_default','checkbox',!!Number(row.is_default))+field('active','checkbox',row.active!==false&&Number(row.active??1)!==0);
 if(resource==='departments')html=field('name','text',row.name||'',true)+field('headcount','number',row.headcount??'')+field('active','checkbox',row.active!==false&&Number(row.active??1)!==0);
 if(resource==='contacts')html=field('name','text',row.name||'',true)+field('email','email',row.email||'',true)+field('phone','tel',row.phone||'')+field('function','text',row.function||'')+field('active','checkbox',row.active!==false&&Number(row.active??1)!==0);
 if(resource==='staff')html=field('name','text',row.name||'',true)+field('email','email',row.email||'',true);
 if(resource==='vouchers'){openVoucher(row,id);return;}
 openModal(label(resource),`<div class="office-grid">${html}</div>`,async d=>{if(resource==='sites'&&['address','postal_code','city','country'].some(k=>String(d[k]||'')!==String(row[k]||''))){d.place_id='';d.latitude=null;d.longitude=null;d.street='';d.street_number='';}await request('/'+current+'/'+resource+(id?'/'+id:''),id?'PATCH':'POST',d);});
}
function editOffer(id=null){const offer=array(detail.offers,'offers').find(o=>Number(o.id)===id)||{};
 const items=new Map((offer.items||[]).map(p=>[productKey(p),p]));const availableKeys=new Set(products().map(productKey));const hasMissing=(offer.items||[]).some(p=>!availableKeys.has(productKey(p)));
 const html=`<div class="office-grid">${field('name','text',offer.name||'',true)}${field('billing_mode','select',offer.billing_mode||'person',true,billingChoices())}${field('status','select',offer.status||'draft',true,statusChoices(true))}${field('valid_from','date',offer.valid_from||'')}${field('valid_to','date',offer.valid_to||'')}${field('conditions','textarea',offer.conditions||'')}</div><p class="office-hint">${esc(t.discount_hint)}</p><input type="search" data-offer-search class="office-full" placeholder="${esc(t.product)}" aria-label="${esc(t.product)}"><div class="office-overflow"><table class="office-table"><thead><tr><th>${esc(t.choose)}</th><th>${esc(t.product)}</th><th>${esc(t.base_price)}</th><th>${esc(t.discount)}</th><th>${esc(t.final_price)}</th></tr></thead><tbody>${products().map(p=>{const key=productKey(p),item=items.get(key),base=Number(p.base_price??p.price??0);return `<tr data-offer-row data-product="${Number(p.id_product??p.id)}" data-portion="${p.id_product_portion==null?'':Number(p.id_product_portion)}" data-base="${base}"><td><input type="checkbox" data-selected ${item?'checked':''} aria-label="${esc(productName(p))}"></td><td>${esc(productName(p))}</td><td class="office-amount">${esc(money(base))}</td><td><input type="number" data-discount min="0" max="${base}" step="0.01" value="${esc(item?.discount_amount||'0.00')}" aria-label="${esc(t.discount+' '+productName(p))}" ${item?'':'disabled'}></td><td class="office-amount" data-final>${esc(money(Math.max(0,base-Number(item?.discount_amount||0))))}</td></tr>`;}).join('')}</tbody></table></div>`;
 let savedId=id;
 openModal(t.offers,html,async d=>{if(hasMissing&&!confirm(t.unavailable_products))return false;const payload={name:d.name,billing_mode:d.billing_mode,status:d.status,valid_from:d.valid_from||null,valid_to:d.valid_to||null,conditions:d.conditions};
 const isNew=!id;const result=await request('/'+current+'/offers'+(savedId?'/'+savedId:''),savedId?'PATCH':'POST',isNew?{...payload,status:'draft'}:payload);savedId=savedId||Number(result.id??result.offer?.id);if(!savedId)throw Error(t.failed);
 const lines=qa('[data-offer-row]',fields).filter(row=>q('[data-selected]',row).checked).map(row=>({id_product:Number(row.dataset.product),id_product_portion:row.dataset.portion?Number(row.dataset.portion):null,discount_amount:Number(q('[data-discount]',row).value||0).toFixed(2)}));
 try{await request('/'+current+'/offers/'+savedId+'/products','PUT',{items:lines});if(isNew&&payload.status!=='draft')await request('/'+current+'/offers/'+savedId,'PATCH',{status:payload.status});}catch(error){throw Error(t.offer_partial+' '+error.message);}});
}
function openVoucher(row,id){
 const vouchers=options.vouchers||[];
 if(!vouchers.length){feedback(t.no_vouchers,true);return;}
 const choices=vouchers.map(v=>({value:v.id,label:[v.code,v.name].filter(Boolean).join(' · ')}));
 openModal(t.vouchers,`<p class="office-hint">${esc(t.voucher_hint)}</p><div class="office-grid">${field('voucher_id','select','',true,choices)}</div>`,async d=>request('/'+current+'/vouchers','POST',{id_voucher_code:Number(d.voucher_id)}));
}
function onboard(){
 const wizard=window.OfficeOnboarding({t,esc,field,options,request,fields,dialog,root,shopId:app.dataset.shop,openModal,values,initChoices,setCurrent:id=>{current=id;}});
 Object.assign(modal,wizard);form.noValidate=true;showStep();
}
function showStep(){const i=modal.step;feedback('',false,q('[data-modal-feedback]',dialog));qa('[data-step]',fields).forEach(el=>el.hidden=Number(el.dataset.step)!==i);q('[data-steps]',dialog).innerHTML=modal.steps.map((s,n)=>`<button type="button" data-wizard-step="${n}" data-step-number="${n+1}" data-complete="${n<i}" ${n===i?'aria-current="step"':''}>${esc(s.title)}</button>`).join('');q('[data-back]',dialog).hidden=i===0;q('[data-next]',dialog).hidden=i===modal.steps.length-1;q('[data-submit]',dialog).hidden=i!==modal.steps.length-1;if(modal.afterShow){modal.afterShow(i);return;}if(i===modal.steps.length-1){const d=values();q('[data-summary]',fields).innerHTML=`<h3>${esc(d.name)}</h3><p>${esc(d.tax_number)}</p><p>${esc(d.billing_mode==='company'?t.company_pays:t.person)}</p><p>${esc(d.conditions)}</p><p class="office-hint">${esc(t.catalog_after)}</p>`;}}
async function saveAction(fn){if(busy)return;busy=true;try{await fn();await load();saved();}catch(e){feedback(e.message,true);}finally{busy=false;}}
function deleteOffice(){
 const office=officeData();openModal(t.delete_office_title,`<p>${esc(t.delete_office_text)}</p><p><strong>${esc(office.name)}</strong></p><p class="office-hint">${esc(t.delete_office_scope)}</p><label class="office-fixed-switch"><input name="confirm_office_delete" type="checkbox" required> ${esc(t.delete_office_confirm)}</label>`,async data=>{
  if(!data.confirm_office_delete)throw Error(t.delete_office_confirm);await request('/'+current,'DELETE');current=null;detail=null;
 });dialog.classList.add('office-delete-modal','office-brochure-modal','office-sites-modal');q('[data-submit]',dialog).textContent=t.remove;
}
app.addEventListener('click',e=>{
 const btn=e.target.closest('button');if(!btn)return;
 if(btn.hasAttribute('data-new-office'))onboard();
 if(btn.hasAttribute('data-shop-webshop-url'))editShopWebshopUrl();
 if(btn.hasAttribute('data-office-action')){const id=Number(btn.dataset.id),action=btn.dataset.officeAction;selectOffice(id).then(loaded=>{if(!loaded)return;if(action==='delete')deleteOffice();if(action==='edit')editOffice();if(action==='sites')manageSites();if(action==='settings')openDeliverySettings();if(action==='invite')inviteOffice();if(action==='brochure')openBrochure();if(action==='poster')openPoster();if(action==='cards')openCards();if(action==='loyalty')openCompanyLoyalty();});}

 if(btn.hasAttribute('data-select-office'))selectOffice(Number(btn.dataset.selectOffice));
 if(btn.hasAttribute('data-tab')){tab=btn.dataset.tab;renderDetail();}
 if(btn.hasAttribute('data-edit-office'))editOffice();
 if(btn.hasAttribute('data-edit-delivery'))openDeliverySettings();
 if(btn.hasAttribute('data-add-resource'))editResource(btn.dataset.addResource);
 if(btn.hasAttribute('data-edit-resource'))editResource(btn.dataset.editResource,Number(btn.dataset.id));
 if(btn.hasAttribute('data-add-offer'))editOffer();
 if(btn.hasAttribute('data-edit-offer'))editOffer(Number(btn.dataset.editOffer));
 if(btn.hasAttribute('data-refresh'))load();
 if(btn.hasAttribute('data-delete-office'))deleteOffice();
 if(btn.hasAttribute('data-delete-resource')&&confirm(t.confirm_remove))saveAction(()=>request('/'+current+'/'+btn.dataset.deleteResource+'/'+Number(btn.dataset.id),'DELETE'));
});
app.addEventListener('input',e=>{if(e.target.matches('[data-office-search]'))renderList();if(e.target.matches('[data-product-search]'))qa('[data-product-row]').forEach(row=>row.hidden=!row.textContent.toLocaleLowerCase().includes(e.target.value.toLocaleLowerCase()));});
q('[data-office-status]').addEventListener('change',renderList);
app.addEventListener('submit',e=>{if(e.target.matches('[data-catalog]')){e.preventDefault();const known=new Set(products().map(p=>Number(p.id_product??p.id)));const prior=detail.catalog?.product_ids||[];if(prior.some(id=>!known.has(Number(id)))&&!confirm(t.unavailable_products))return;saveAction(()=>request('/'+current+'/catalog','PUT',{product_ids:qa('[name=product]:checked',e.target).map(el=>Number(el.value))}));}if(e.target.matches('[data-settings]')){e.preventDefault();saveAction(()=>request('/'+current+'/settings','PUT',{...values(e.target),delivery_days:qa('[data-settings-day]:checked',e.target).map(el=>Number(el.value))}));}});
dialog.addEventListener('click',e=>{if(modal?.click)Promise.resolve(modal.click(e)).catch(error=>feedback(error.message,true,q('[data-modal-feedback]',dialog)));const btn=e.target.closest('button');if(!btn)return;if(btn.hasAttribute('data-wizard-step')){const target=Number(btn.dataset.wizardStep);if(target>modal.step&&modal.beforeNext){for(let step=modal.step;step<target;step++)if(!modal.beforeNext(step)){modal.step=step;showStep();return;}}modal.step=target;showStep();}if(btn.hasAttribute('data-close')&&!busy)dialog.close();if(btn.hasAttribute('data-back')){modal.step--;showStep();}if(btn.hasAttribute('data-next')){if(modal.beforeNext&&!modal.beforeNext(modal.step))return;const section=q(`[data-step="${modal.step}"]`,fields);for(const el of qa('input,select,textarea',section)){if(!el.checkValidity()){el.reportValidity();return;}}modal.step++;showStep();}});
dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
dialog.addEventListener('change',e=>{if(modal?.change)Promise.resolve(modal.change(e)).catch(error=>feedback(error.message,true,q('[data-modal-feedback]',dialog)));if(e.target.matches('[data-selected]')){q('[data-discount]',e.target.closest('[data-offer-row]')).disabled=!e.target.checked;}if(e.target.name==='id_company_client'){const c=(options.companies||[]).find(c=>String(c.id)===e.target.value);if(c)q('[name=tax_number]',fields).value=c.tax_number||'';}});
dialog.addEventListener('input',e=>{if(modal?.input)modal.input(e);if(e.target.matches('[data-offer-search]'))qa('[data-offer-row]',fields).forEach(row=>row.hidden=!row.textContent.toLocaleLowerCase().includes(e.target.value.toLocaleLowerCase()));if(e.target.matches('[data-discount]')){const row=e.target.closest('[data-offer-row]');q('[data-final]',row).textContent=money(Math.max(0,Number(row.dataset.base)-Number(e.target.value||0)));}});
form.addEventListener('submit',async e=>{e.preventDefault();if(busy)return;if(modal.beforeSubmit){const invalidStep=modal.beforeSubmit();if(invalidStep!==null){modal.step=invalidStep;showStep();return;}}busy=true;const disabledStates=new Map(qa('button',dialog).map(button=>[button,button.disabled]));qa('button',dialog).forEach(b=>b.disabled=true);feedback(t.loading,false,q('[data-modal-feedback]',dialog));try{const result=await modal.onSave(values());if(result===false){feedback('',false,q('[data-modal-feedback]',dialog));return;}dialog.close();await load();saved(typeof result==='string'?result:t.saved);}catch(err){feedback(err.message,true,q('[data-modal-feedback]',dialog));}finally{busy=false;disabledStates.forEach((disabled,button)=>{button.disabled=disabled;});}});
document.addEventListener('delivery:offices-refresh',()=>load());
load();
})();
