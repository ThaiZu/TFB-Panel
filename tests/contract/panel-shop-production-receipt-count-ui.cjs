// Actual generated Twig/current workspace JS, synthetic intercepted HTTP only, no DB/API.
const {chromium}=require('playwright'),fs=require('fs'),path=require('path'),assert=require('assert/strict');
const root=path.resolve(__dirname,'../..');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE,headless:true,args:['--no-sandbox']});let checks=0;
 const check=(ok,message)=>{assert(ok,message);checks++;};
 const table={id_count:'9007199254746001',counted_at:'2026-10-05T06:00:00Z',confirmed_at:'2026-10-05T06:01:00Z'};
 const legacy={id_count:null,count_movement_id:'9007199254746002',counted_at:null,confirmed_at:'2026-10-05T06:01:00Z',provenance:'configureFromPanel',time_confidence:'legacy_server_clock_not_physical'};
 async function open(boundary){
  const context=await browser.newContext({viewport:{width:390,height:1000}}),page=await context.newPage();
  const html=fs.readFileSync(path.join(process.env.PRODUCTION_UI_FIXTURE_DIR||'/tmp','panel-shop-production-workspace-tracking-en.html'),'utf8'),pattern=/(<script type="application\/json" id="sp-workspace-bootstrap">)(.*?)(<\/script>)/s,seed=JSON.parse(html.match(pattern)[2]);
  seed.workspace.plans.receipts[0].later_count_boundary=boundary;
  const run={context,page,seed,data:structuredClone(seed.workspace),writes:[],errors:[],mode:'success',result:null};run.id=run.data.plans.receipts[0].id;
  page.on('pageerror',e=>run.errors.push(e.message));
  await page.route('https://receipt-count.test/**',async route=>{
   const request=route.request(),url=new URL(request.url());
   if(request.method()==='POST'){
    const raw=request.postData(),body=JSON.parse(raw);run.writes.push({url:url.pathname+url.search,raw,body,csrf:request.headers()['x-csrf-token']});
    if(/^\d+$/.test(run.mode))return route.fulfill({status:Number(run.mode),json:{success:false,code:'PRODUCTION_LATER_COUNT_RECONCILIATION_REQUIRED'}});
    const receipt=run.data.plans.receipts.find(r=>r.id===run.id)||seed.workspace.plans.receipts[0];
    if(!run.result)run.result={shop_id:7,date:'2026-10-05',id_receipt:run.id,id_plan:receipt.id_plan,plan_revision:5,day_revision:7,receipt:{...receipt,corrected_quantity:body.corrected_quantity,later_count_boundary:null},inventory:{id_product:101,id_product_movement:'9007199254747000',stock_before:body.expected_stock,stock_after:'2.1250',last_movement_id:'9007199254747000'},stock_after:'2.1250',warnings:[],replayed:false};
    if(run.mode==='lost'){run.data.plans.receipts=[];run.data.readiness.state='PAUSED';return route.abort('failed');}
    return route.fulfill({json:{success:true,data:{...run.result,replayed:run.mode==='replay'}}});
   }
   if(url.pathname==='/panel/production'&&url.searchParams.get('format')==='json')return route.fulfill({json:{success:true,data:run.data}});
   if(url.pathname==='/panel/production')return route.fulfill({contentType:'text/html',body:html.replace(pattern,(_,a,b,c)=>a+JSON.stringify({...seed,workspace:run.data}).replace(/</g,'\\u003c')+c)});
   if(url.pathname.startsWith('/panel/assets/')){const file=path.join(root,'public',url.pathname.slice('/panel/'.length));if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
   return route.fulfill({status:404,body:'Synthetic test only'});
  });
  await page.goto('https://receipt-count.test/panel/production?page=tracking&date=2026-10-05');run.form=page.locator(`[data-command="correction-${run.id}"]`);await run.form.locator('xpath=ancestor::details[1]').locator('summary').first().click();await run.form.waitFor();return run;
 }
 const status=form=>form.locator('[role=status]').first();
 const pending=run=>run.page.evaluate(()=>Object.values(sessionStorage).map(raw=>JSON.parse(raw)).filter(record=>record.pending));
 const fill=async(run,choice)=>{await run.form.locator('[data-input=corrected_quantity]').fill('1.0000');await run.form.locator('[data-input=reason]').fill('Operator explicitly reconciled later physical count');if(choice!==null)await run.form.locator('[data-input=count_included_change]').selectOption(String(choice));};
 const finish=async run=>{check(run.errors.length===0,'No runtime JS errors '+run.errors.join(';'));await run.context.close();};
 try{
  for(const boundary of [table,legacy])for(const flag of [true,false]){
   const run=await open(boundary),form=run.form,key=boundary.id_count===null?'count_movement_id':'id_count';
   check(await form.locator('[data-input=count_included_change]').inputValue()==='','No default true/false');check((await form.textContent()).includes(boundary[key]),'Actual count evidence ID visible');
   if(key==='count_movement_id')check((await form.textContent()).includes(run.seed.translations.legacy_count_audit),'Legacy audit explicitly not a physical timestamp');
   await fill(run,flag);await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.operation_saved}).waitFor();
   check(run.writes.length===1&&JSON.stringify(run.writes[0].body.later_count_resolution)===JSON.stringify({[key]:boundary[key],count_included_change:flag}),'Exact owned namespace, explicit strict boolean, no mixed/null keys');
   check(run.writes[0].csrf==='fixture-csrf'&&run.writes[0].url===`/panel/production/receipts/${run.id}/corrections`,'Original target and CSRF');await finish(run);
  }
  {
   const run=await open(legacy),form=run.form;await fill(run,null);run.mode='409';await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.operation_conflict}).waitFor();
   check(run.writes[0].body.later_count_resolution===null,'Blank choice never guessed');check((await pending(run)).length===0,'Definite refusal releases only rejected command');
   await form.locator('[data-input=count_included_change]').selectOption('true');run.data.plans.receipts[0].later_count_boundary=table;run.data.plans.revision=9;run.data.tracking.day_revision=10;
   run.page.once('dialog',dialog=>dialog.accept());await form.locator('[data-review]').click();await status(form).filter({hasText:run.seed.translations.reviewed}).waitFor();
   check(await form.locator('[data-input=count_included_change]').inputValue()==='','Fresh changed boundary requires new explicit operator decision');check((await form.textContent()).includes(table.id_count),'Refreshed actual boundary exposed');
   check(Number(await form.locator('[data-input=corrected_quantity]').inputValue())===1,'Conflict review preserves requested semantic correction');
   run.mode='success';await form.locator('[data-input=count_included_change]').selectOption('false');await form.locator('[data-submit]').click();await status(form).filter({hasText:run.seed.translations.operation_saved}).waitFor();
   check(run.writes[1].body.expected_revision===9&&run.writes[1].body.expected_day_revision===10&&run.writes[1].body.later_count_resolution.id_count===table.id_count,'New reviewed request binds fresh plan/day/count');
   check(run.writes[0].body.request_id!==run.writes[1].body.request_id,'Definite refusal and explicitly reviewed correction use a new UUID');await finish(run);
  }
  for(const boundary of [table,legacy]){
   const run=await open(boundary);await fill(run,true);run.mode='lost';await run.form.locator('[data-submit]').click();await status(run.form).filter({hasText:run.seed.translations.operation_connection_error}).waitFor();const original=run.writes[0];
   check((await pending(run))[0].pending===original.raw,'Lost response preserves exact request before reload');check(await run.form.locator('[data-input=corrected_quantity]').isDisabled(),'Lost response locks editing until original request is resolved');
   await run.page.reload();const form=run.page.locator('[data-recovery-command]');await form.waitFor();check(await run.page.locator(`[data-command="correction-${run.id}"]:not([data-recovery-command])`).count()===0,'Changed committed DTO removes original form');
   check((await pending(run))[0].pending===original.raw,'Reload preserves exact count decision/body/UUID');
   for(const code of ['401','403']){run.mode=code;await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.uncertain}).waitFor();check((await pending(run))[0].pending===original.raw,'Unknown retry auth refusal cannot discard/redecide '+code);}
   run.mode='replay';await form.locator('[data-retry]').click();await status(form).filter({hasText:run.seed.translations.replayed}).waitFor();
   check(run.writes.length===4&&run.writes.every(w=>w.raw===original.raw&&w.url===original.url&&w.csrf===original.csrf),'Canonical orphan retry remains original exact count decision/target/raw/UUID/CSRF while PAUSED');check((await pending(run)).length===0,'Semantic original replay resolves pending');await finish(run);
  }
  console.log(`PASS ${checks} receipt-count browser checks: blank explicit XOR decisions, refreshed conflicts, lost-response canonical orphan recovery; synthetic HTTP only, no DB/API.`);
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
