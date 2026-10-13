// Actual Twig/current production JS; all HTTP is synthetic, no API/database.
const {chromium}=require('playwright'),fs=require('fs'),path=require('path'),assert=require('assert/strict');
const root=path.resolve(__dirname,'../..');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});let checks=0;
 const check=(ok,message)=>{assert(ok,message);checks++;};
 const sale={sale_movement_id:'9007199254742999',id_product:101,occurred_at:'2026-10-05T06:00:00Z',issued_quantity:'2.0000',returned_quantity:'0.0000',remaining_quantity:'2.0000'};
 const receiptId='9007199254743999';
 async function open(kind,change=()=>{}) {
  const context=await browser.newContext({viewport:{width:390,height:1000}}),page=await context.newPage();
  const pattern=/(<script type="application\/json" id="sp-workspace-bootstrap">)(.*?)(<\/script>)/s;
  const html=fs.readFileSync(`/tmp/panel-shop-production-workspace-${kind}-en.html`,'utf8'),seed=JSON.parse(html.match(pattern)[2]);change(seed.workspace);
  const run={page,context,seed,data:structuredClone(seed.workspace),writes:[],errors:[],commit:null,result:null,mode:'lost',committed:false};
  page.on('pageerror',error=>run.errors.push(error.message));
  await page.route('https://second-fix.test/**',async route=>{
   const req=route.request(),url=new URL(req.url());
   if(req.method()==='POST') {
    const raw=req.postData(),body=JSON.parse(raw);run.writes.push({raw,body,url:url.pathname+url.search,csrf:req.headers()['x-csrf-token']});
    if(!run.committed){run.result=run.commit(body,run.data);run.committed=true;return route.abort('failed');}
    if(['401','403'].includes(run.mode))return route.fulfill({status:Number(run.mode),json:{success:false,reason:'access'}});
    if(run.mode==='malformed')return route.fulfill({json:{success:true,data:{replayed:true}}});
    if(run.mode==='wrong-sale')return route.fulfill({json:{success:true,data:{...run.result,sale_movement_id:'9007199254741111',replayed:true}}});
    return route.fulfill({json:{success:true,data:{...run.result,replayed:true}}});
   }
   if(url.pathname==='/panel/production')return route.fulfill({contentType:'text/html',body:html.replace(pattern,(_,a,b,c)=>a+JSON.stringify({...run.seed,workspace:run.data}).replace(/</g,'\\u003c')+c)});
   if(url.pathname.startsWith('/panel/assets/')){const file=path.join(root,'public',url.pathname.slice('/panel/'.length));if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
   return route.fulfill({status:404,body:'Synthetic fixture only'});
  });
  await page.goto(`https://second-fix.test/panel/production?page=${kind}&date=2026-10-05`);await page.locator('[data-command]').first().waitFor();return run;
 }
 const status=form=>form.locator('[role=status]').first();
 const pending=run=>run.page.evaluate(()=>Object.entries(sessionStorage).filter(([key,raw])=>{try{return JSON.parse(raw).pending;}catch{return false;}}));
 const finish=async run=>{check(run.errors.length===0,'No JS errors: '+run.errors.join(';'));await run.context.close();};
 const fillClose=async form=>{for(const [key,qty] of [['counted_quantity','2.1250'],['keep_quantity','2.0000'],['new_waste_quantity','0.1250']])await form.locator(`[data-input=${key}]`).fill(qty);await form.locator('[data-input=reason]').selectOption('damage');};
 async function prepare(kind,legacy=false) {
  let run,form,original;
  if(kind==='physical-return') {
   run=await open('tracking',w=>{w.physical_return_sales.sales=[sale];});original='physical-return-'+sale.sale_movement_id;form=run.page.locator(`[data-command="${original}"]`);
   await form.locator('[data-input=quantity]').fill('2.0000');await form.locator('[data-input=disposition]').selectOption('resalable');await form.locator('[data-input=reason]').fill('Full returned goods physically checked');
   run.commit=(b,w)=>{w.physical_return_sales.sales=[];w.tracking.day_revision++;w.tracking.lines[0].current_stock='4.1250';return {shop_id:7,date:w.date,sale_movement_id:b.sale_movement_id,quantity:b.quantity,disposition:b.disposition,reason:b.reason,actor:w.plans.receipts[0].actor,day_revision:w.tracking.day_revision,inventory:{id_product:101,id_product_movement:'9007199254745555',stock_before:b.expected_stock,stock_after:'4.1250',last_movement_id:'9007199254745555'},replayed:false};};
  } else if(kind==='assignment') {
   run=await open('tracking',w=>{const r={...w.plans.receipts[0],id:receiptId,id_cycle_line:null,original_id_cycle_line:null,assignment:null};w.plans.receipts.push(r);w.plans.unallocated_receipts=[r];});original='assignment-'+receiptId;form=run.page.locator(`[data-command="${original}"]`);
   await form.locator('select').selectOption(run.data.plans.cycles[0].lines[0].id_cycle_line);
   run.commit=(b,w)=>{w.plans.unallocated_receipts=[];const r=w.plans.receipts.find(r=>r.id===receiptId);r.id_cycle_line=b.id_cycle_line;w.plans.revision++;return {shop_id:7,date:w.date,id_receipt:receiptId,id_plan:w.plans.id,plan_revision:w.plans.revision,day_revision:w.plans.day_revision,receipt:structuredClone(r),inventory:null,warnings:[],replayed:false};};
  } else {
   run=await open('closing');original='closing';form=run.page.locator('[data-command=closing]');await fillClose(form);
   run.commit=(b,w)=>{w.closing.id_closing='9007199254744999';w.closing.closing_revision=1;w.closing.day_status='closed';w.closing.day_revision++;Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250'});return {...structuredClone(w.closing),replayed:false};};
  }
  await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();
  check(run.writes.length===1,'One initial actual source request '+kind);
  if(legacy)await run.page.evaluate(()=>{for(const key of Object.keys(sessionStorage)){const old=JSON.parse(sessionStorage.getItem(key));delete old.endpoint;delete old.operation;const legacyKey=key.replace(':tracking:',':suivi:').replace(':closing:',':cloture:').replace(':ovens:',':fours:');sessionStorage.setItem(legacyKey,JSON.stringify(old));sessionStorage.removeItem(key);}});
  run.data.readiness.state='PAUSED';await run.page.reload();await run.page.locator('[data-command-recovery]').waitFor({state:'visible'});
  check(await run.page.locator(`[data-command="${original}"]:not([data-recovery-command])`).count()===0,'Committed current DTO removed original form '+kind);
  check(await run.page.locator('[data-recovery-command] [data-retry]:enabled').count()===1,'Exactly one safe recovery evenPAUSED '+kind+(legacy?' legacyv2':''));
  const saved=(await pending(run))[0];check(JSON.parse(saved[1]).pending===run.writes[0].raw,'Unknown body preserved after changed source '+kind);
  return run;
 }
 try {
  for(const kind of ['physical-return','assignment','closing'])for(const legacy of [false,true]) {
   const run=await prepare(kind,legacy),form=run.page.locator('[data-recovery-command]');
   check(await form.locator('[data-submit]').isHidden() && await form.locator('[data-discard]').isHidden(),'Recovery cannot become newwrite/discard '+kind);
   run.mode='malformed';await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();
   check((await pending(run)).length===1,'Placeholder success cannot resolve pending '+kind);
   for(const code of ['401','403']) {run.mode=code;await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();check((await pending(run)).length===1,'Auth-rejected unknown retry cannotdiscard original '+kind+code);}
   if(kind==='physical-return'){run.mode='wrong-sale';await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();check((await pending(run)).length===1,'Different source cannot resolve return');}
   run.mode='success';await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.replayed}).waitFor();
   check(run.writes.every(write=>write.raw===run.writes[0].raw && write.url===run.writes[0].url && write.csrf==='fixture-csrf'),'ExactURL/body/UUID/CSRF throughout recovery '+kind);
   check((await pending(run)).length===0,'Actual semantic originalresult resolves pending '+kind);
   if(kind==='closing')check(!run.writes.some(write=>write.url.includes('/corrections')),'Firstclosing never rewritten as correction');
   await finish(run);
  }
  {
   const run=await prepare('physical-return'),before=(await pending(run))[0];
   await run.page.evaluate(()=>{for(const key of Object.keys(sessionStorage)){const old=JSON.parse(sessionStorage.getItem(key));if(old.pending){old.endpoint='https://evil.test/write';sessionStorage.setItem(key,JSON.stringify(old));}}});
   await run.page.reload();check(await run.page.locator('[data-recovery-blocked]').count()===1 && await run.page.locator('[data-command-recovery] [data-retry]').count()===0,'Tampered target never gets retry control');
   check(run.writes.length===1 && JSON.parse((await pending(run))[0][1]).pending===JSON.parse(before[1]).pending,'Blocked unsafe URL retains immutable pending withoutpost');
   await run.page.locator('[data-refresh]').click();check(await run.page.locator('[data-workspace-notice]').textContent()===run.seed.translations.refresh_blocked,'Blocked recovery still protects dirty state');await finish(run);
  }
  {
   const run=await prepare('closing'),original=(await pending(run))[0];
   for(const scope of ['date','shop','actor']) {
    const originalScope=run.seed.draftScope,originalShop=run.data.settings.shop_id,originalDate=run.data.date;
    if(scope==='date')run.data.date='2026-10-04';if(scope==='shop')run.data.settings.shop_id=8;if(scope==='actor')run.seed.draftScope='another-authenticated-session';
    await run.page.reload();check(await run.page.locator('[data-recovery-command]').count()===0,'No recovery across '+scope+' scope');
    check(JSON.parse((await pending(run))[0][1]).pending===JSON.parse(original[1]).pending,'Other scope does notdiscard command '+scope);
    run.seed.draftScope=originalScope;run.data.settings.shop_id=originalShop;run.data.date=originalDate;
   }
   await run.page.reload();check(await run.page.locator('[data-recovery-command]').count()===1,'Originalscope restores pending');await finish(run);
  }
  {
   const run=await open('closing',w=>{w.closing.id_closing='9007199254744111';w.closing.closing_revision=1;Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250'});}),form=run.page.locator('[data-command=closing-correction]');
   await form.locator('[data-input=reason]').fill('Historical physical amendment');run.commit=(b,w)=>{w.closing.id_closing='9007199254744222';w.closing.closing_revision++;return {...structuredClone(w.closing),replayed:false};};
   await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();run.data.readiness.state='PAUSED';await run.page.reload();
   for(const code of ['401','403']) {run.mode=code;await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();check((await pending(run)).length===1,'Normal restored unknown authretry preserves pending '+code);}
   run.mode='success';
   await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.replayed}).waitFor();
   check(run.writes[1].url===run.writes[0].url && run.writes[1].url.includes('9007199254744111') && run.writes[1].raw===run.writes[0].raw,'Newmetadata preserves originalcorrectiontarget despite latestclosingID change');await finish(run);
  }
  {
   const run=await open('tracking',w=>{w.physical_return_sales.sales=[sale];}),form=run.page.locator(`[data-command="physical-return-${sale.sale_movement_id}"]`);
   await form.locator('[data-input=quantity]').fill('2.0000');await form.locator('[data-input=disposition]').selectOption('resalable');await form.locator('[data-input=reason]').fill('Physically verified fullreturn');
   run.commit=(b,w)=>({shop_id:7,date:w.date,sale_movement_id:b.sale_movement_id,quantity:b.quantity,disposition:b.disposition,reason:b.reason,actor:w.plans.receipts[0].actor,day_revision:7,inventory:{id_product:101,id_product_movement:'9007199254745555',stock_before:b.expected_stock,stock_after:'4.1250',last_movement_id:'9007199254745555'},replayed:false});
   await run.page.evaluate(()=>{const original=Storage.prototype.setItem;window.restoreTestStorage=()=>Storage.prototype.setItem=original;Storage.prototype.setItem=()=>{throw new DOMException('Fixture quota','QuotaExceededError');};});
   await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.storage_unavailable}).waitFor();
   check(run.writes.length===0 && await form.locator('[data-input=quantity]').isDisabled() && await form.locator('[data-discard]').isDisabled(),'Quota failure blocks firstPOST, retainslocked immutable in-memory command');
   check(await run.page.locator('[data-storage-warning]').isVisible(),'Quota warning explicit');
   await form.locator('[data-retry]').click();check(run.writes.length===0,'Retry cannot send untildurablependingpersist succeeds');
   await run.page.evaluate(()=>window.restoreTestStorage());await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();
   check(run.writes.length===1 && (await pending(run)).length===1,'FirstrealPOST afterdurablepersist exactlyonce');
   const record=JSON.parse((await pending(run))[0][1]);check(record.body===null && JSON.stringify(record.raw)==='{}' && record.pending===run.writes[0].raw,'Pending persisted once with oldv2-compatible reconstruction, no duplicatebody/raw');
   run.mode='success';await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.replayed}).waitFor();check(run.writes[1].raw===run.writes[0].raw,'Quota recovery preserves firstUUID/body');await finish(run);
  }
  {
   const run=await open('closing',w=>{w.closing.id_closing='9007199254744111';w.closing.closing_revision=1;Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250'});}),form=run.page.locator('[data-command=closing-correction]');
   await form.locator('[data-input=reason]').fill('Historical amendment');run.commit=(b,w)=>{w.closing.id_closing='9007199254744222';return {...structuredClone(w.closing),replayed:false};};
   await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();
   await run.page.evaluate(()=>{for(const key of Object.keys(sessionStorage)){const old=JSON.parse(sessionStorage.getItem(key));delete old.endpoint;delete old.operation;sessionStorage.setItem(key,JSON.stringify(old));}});
   await run.page.reload();check(await form.locator('[data-retry]').isDisabled(),'Legacyunproven correctiontarget blocked ratherthanretargeted');
   check((await status(form).textContent()).includes(run.seed.translations.recovery_unverified) && (await pending(run)).length===1 && run.writes.length===1,'Legacyblocked warning +preservation');await finish(run);
  }
  {
   const boundary={id_count:null,count_movement_id:'9007199254746333',counted_at:null,confirmed_at:'2026-10-05T06:00:00Z',provenance:'countFromKitchen',time_confidence:'legacy_server_clock_not_physical'};
   const run=await open('closing',w=>{w.closing.id_closing='9007199254744111';w.closing.closing_revision=1;Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250',later_count_boundary:boundary});}),form=run.page.locator('[data-command=closing-correction]');
   check((await form.textContent()).includes(boundary.count_movement_id) && (await form.textContent()).includes(run.seed.translations.legacy_count_audit),'Actualmovementnamespace +unknownphysicaltime visible');
   check(await form.locator('[data-input=count_included_change]').inputValue()==='','Legacycount inclusion initiallyblank');await form.locator('[data-input=count_included_change]').selectOption('false');await form.locator('[data-input=reason]').fill('Verified legacy physicalcount');
   run.commit=(b,w)=>({...w.closing,replayed:false});await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();
   const resolution=run.writes[0].body.lines[0].later_count_resolution;
   check(JSON.stringify(resolution)===JSON.stringify({count_movement_id:boundary.count_movement_id,count_included_change:false}),'XOR movement evidence explicitfalse, no fakeid_count/nullkeys');await finish(run);
  }
  console.log(`PASS ${checks} second-fix browser regressions: changed committed DTO recovery, exact replay/semantic response, scope/tamper/legacy guards, verified count namespace; mocked HTTP only, no DB.`);
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
