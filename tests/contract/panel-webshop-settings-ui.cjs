// Controlled API fixtures, no writes to business data.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const base=path.resolve(__dirname,'../..'),t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/pl/webshop-settings.json'));
(async()=>{const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH,headless:true,args:['--no-sandbox']});try{for(const width of [1920,1440,390]){
 const page=await browser.newPage({viewport:{width,height:1000}}),errors=[],writes=[],weekdayWrites=[];page.on('pageerror',e=>errors.push(e.message));let failSave=false,slotInUse=false,refusal=null;
 const data={settings:{timezone:'America/New_York'},slots:[{mode:'collect',label:'08:00–09:00'}],exceptions:[]};
 const weekdayDiscounts={discounts:Array.from({length:7},(_,index)=>({weekday:index+1,discount_percent:index===0?'10.00':'0.00',minimum_cart_gross:index===0?'20.00':'0.00'}))};
 for(const m of ['collect','delivery'])Object.assign(data.settings,{[m+'_enabled']:m==='collect'?1:0,[m+'_open_days']:m==='collect'?[1,2,3,4,5,6]:[],[m+'_hours_start']:'08:00:00',[m+'_hours_end']:'10:30:00',[m+'_capacity_per_slot']:10,[m+'_slot_duration_min']:60,[m+'_lead_hours']:0});
 await page.route('https://panel.test/**',route=>{const p=new URL(route.request().url()).pathname;
 if(p==='/panel/ajax/webshop/settings'){if(route.request().method()==='POST'){const body=route.request().postDataJSON();writes.push(body);if(refusal){const answer=refusal;refusal=null;return route.fulfill(answer);}if(slotInUse){slotInUse=false;return route.fulfill({status:409,json:{success:false,reason:'WEBSHOP_PICKUP_SLOT_IN_USE',errors:{slot_label:'17:00–18:00',products:['Croissant','Pains']}}});}if(failSave){failSave=false;return route.fulfill({status:422,json:{success:false,reason:'invalid',field:'collect_capacity_per_slot'}});}Object.assign(data.settings,body.settings);for(const [m,slots]of Object.entries(body.slots||{}))data.slots=[...data.slots.filter(r=>r.mode!==m),...slots.map(s=>({mode:m,label:s.start+'–'+s.end}))];if(body.exceptions)data.exceptions=body.exceptions;}return route.fulfill({json:{success:true,data}});}
 if(p==='/panel/ajax/webshop/weekday-discounts'){if(route.request().method()==='PUT'){const body=route.request().postDataJSON();weekdayWrites.push(body);weekdayDiscounts.discounts=body.discounts;}return route.fulfill({json:{success:true,data:weekdayDiscounts}});}
 if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-settings-fixture.html')});
 if(p.startsWith('/panel/assets/')){const file=base+'/public/'+p.slice(7);if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}return route.fulfill({status:404,body:'missing'});});
 await page.goto('https://panel.test/panel/webshop/settings');await page.locator('form').waitFor({state:'visible'});
 // Sections are folded once the shop is configured; open them all to reach their fields.
 assert.equal(await page.locator('details[data-section][open]').count(),0);await page.evaluate(()=>document.querySelectorAll('details[data-section]').forEach(d=>d.open=true));
 assert.equal(await page.locator('[name=timezone]').inputValue(),'America/New_York');
 await page.locator('[data-weekday-discount-minimum="1"]').waitFor({state:'visible'});
 await page.waitForFunction(()=>document.querySelector('[data-weekday-discount-minimum="1"]').value==='20.00');
 assert.equal(await page.locator('[data-weekday-discount="1"]').inputValue(),'10.00');
 await page.locator('[data-weekday-discount-minimum="1"]').fill('25.50');
 await page.locator('[data-weekday-discount-save]').click();
 await page.waitForFunction(()=>document.querySelector('[data-weekday-discount-notice]').textContent.includes('zapisane'));
 assert.equal(weekdayWrites.at(-1).discounts[0].minimum_cart_gross,25.5);
 await page.locator('[data-weekday-discount-minimum="1"]').fill('-1');
 await page.locator('[data-weekday-discount-save]').click();
 assert(await page.locator('[data-weekday-discount-minimum="1"].is-invalid').count());
 assert.equal(weekdayWrites.length,1);
 // Invalid delivery draft cannot block a valid pickup save and must remain untouched.
 const quick=page.locator('[name=quick_order_enabled]');
 assert.equal(await quick.isChecked(),false);
 await quick.focus(); await page.keyboard.press('Space'); assert.equal(await quick.isChecked(),true);
 await page.locator('[name=delivery_enabled]').check();await page.locator('[name=delivery_capacity_per_slot]').fill('0');await page.locator('[data-save=delivery]').click();assert.equal(writes.length,0);assert(await page.locator('[data-section=delivery] [data-field-error]').count()>0);
 await page.locator('[name=collect_day][value="7"]').check();await page.locator('[data-save=collect]').click();await page.waitForFunction(()=>document.querySelector('[data-section=collect] [data-section-notice]').textContent.includes('zapisane'));assert.equal(writes[0].scope,'collect');assert.equal(writes[0].settings.quick_order_enabled,1);assert.equal(writes[0].settings.delivery_enabled,undefined);assert.equal(await page.locator('[name=delivery_capacity_per_slot]').inputValue(),'0');assert.equal(await page.locator('[name=delivery_enabled]').isChecked(),true);
 // Errors appear inline and disappear after their fields/group are corrected.
 while(await page.locator('[name=collect_day]:checked').count())await page.locator('[name=collect_day]:checked').first().uncheck();await page.locator('[data-save=collect]').click();assert.equal(writes.length,1);assert((await page.locator('[data-section=collect]').textContent()).includes(t.ws_days_required));await page.locator('[name=collect_day][value="7"]').check();assert.equal(await page.locator('[data-section=collect] [data-field-error]').count(),0);
 await page.locator('[name=collect_hours_end]').fill('07:00');await page.locator('[data-save=collect]').click();assert.equal(await page.locator('[name=collect_hours_end]').getAttribute('aria-invalid'),'true');await page.locator('[name=collect_hours_start]').fill('06:00');assert.equal(await page.locator('[name=collect_hours_end]').getAttribute('aria-invalid'),null);
 await page.locator('[name=collect_hours_start]').fill('08:00');await page.locator('[name=collect_hours_end]').fill('10:30');
 page.once('dialog',d=>d.dismiss());await page.locator('[data-generate=collect]').click();assert.equal(await page.locator('[data-slots=collect] .ws-slot').count(),1);page.once('dialog',d=>d.accept());await page.locator('[data-generate=collect]').click();assert.equal(await page.locator('[data-slots=collect] .ws-slot').count(),3);
 // API field errors survive response, appear by the input and clear on correction.
 failSave=true;await page.locator('[data-save=collect]').click();await page.waitForSelector('[name=collect_capacity_per_slot][aria-invalid=true]');await page.locator('[name=collect_capacity_per_slot]').fill('11');assert.equal(await page.locator('[name=collect_capacity_per_slot]').getAttribute('aria-invalid'),null);await page.locator('[data-save=collect]').click();await page.waitForFunction(()=>document.querySelector('[data-section=collect] [data-section-notice]').textContent.includes('zapisane'));
 // A removed slot still used by a pickup restriction: the section names the slot and the products, and the next save works.
 slotInUse=true;await page.locator('[data-save=collect]').click();await page.waitForFunction(()=>document.querySelector('[data-section=collect] [data-section-notice]').textContent.includes('17:00–18:00'));
 assert.equal(await page.locator('[data-section=collect] [data-section-notice]').textContent(),t.ws_pickup_slot_in_use.replace('{slot}','17:00–18:00').replace('{products}','Croissant, Pains'));
 await page.locator('[data-save=collect]').click();await page.waitForFunction(()=>document.querySelector('[data-section=collect] [data-section-notice]').textContent.includes('zapisane'));
 // Any other refusal shows the code of TF Buddy, so that it can be reported; without a code the message stays general.
 // A saved form whose redraw fails is not a failed save; an answer that is no JSON gives its status.
 const refused=json=>({status:502,json:{success:false,...json}}),withCode=code=>t.ws_failed_code.replace('{code}',code);
 for(const [answer,text] of [[refused({reason:'failed',code:'HTTP 500'}),withCode('HTTP 500')],[refused({reason:'WEBSHOP_OTHER_CONFLICT',code:'HTTP 409 WEBSHOP_OTHER_CONFLICT'}),withCode('HTTP 409 WEBSHOP_OTHER_CONFLICT')],
  [refused({reason:'denied',code:'HTTP 403'}),t.ws_denied],[refused({reason:'failed'}),t.ws_failed],[{status:504,contentType:'text/html',body:'<h1>Gateway</h1>'},withCode('PANEL 504')],
  [{json:{success:true,data:{settings:{},slots:[],exceptions:{}}}},t.ws_saved_reload]]){
  refusal=answer;await page.locator('[data-save=collect]').click();await page.waitForFunction(text=>{const n=document.querySelector('[data-section=collect] [data-section-notice]');return !n.hidden&&n.textContent===text;},text);
 }
 await page.locator('[data-save=collect]').click();await page.waitForFunction(()=>document.querySelector('[data-section=collect] [data-section-notice]').textContent.includes('zapisane'));
 // Shared timezone saves independently without losing another section's edits.
 await page.locator('[name=timezone]').selectOption('Europe/Warsaw');await page.locator('[data-save=timezone]').click();await page.waitForFunction(()=>document.querySelector('[data-section=timezone] [data-section-notice]').textContent.includes('zapisane'));assert.equal(writes.at(-1).scope,'timezone');assert.equal(await page.locator('[name=delivery_capacity_per_slot]').inputValue(),'0');
 assert.deepEqual(errors,[]);assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2));console.log(`PASS ${width}: independent sections, inline errors and recovery, server field errors, unchanged drafts, timezone, generator, no JS errors`);await page.close();
 }}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1)});
