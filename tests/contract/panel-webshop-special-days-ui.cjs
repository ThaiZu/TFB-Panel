// Run PanelWebshopSettingsRenderTest.php first to generate the HTML fixtures. Controlled API fixtures only.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..'),shots=process.env.TFB_SCREENSHOT_DIR;
const t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/fr/webshop-settings.json','utf8'));
const hours=(from,to)=>Array.from({length:to-from},(_,i)=>String(from+i).padStart(2,'0')+':00–'+String(from+i+1).padStart(2,'0')+':00');
const types={'.js':'application/javascript','.css':'text/css','.otf':'font/otf','.woff2':'font/woff2'};
(async()=>{const browser=await chromium.launch({headless:true,args:['--no-sandbox']});try{await Promise.all([1920,1024,390].map(async width=>{
 const page=await browser.newPage({viewport:{width,height:width===390?844:1080},locale:'fr-BE'}),errors=[],writes=[];page.on('pageerror',e=>errors.push(e.message));
 await page.clock.setFixedTime(new Date('2026-12-22T10:00:00Z'));
 const empty={collect_enabled:'',collect_hours_start:'',collect_hours_end:'',delivery_enabled:'',delivery_hours_start:'',delivery_hours_end:''};
 const data={settings:{timezone:'Europe/Brussels'},slots:[...hours(10,18).map(label=>({mode:'collect',label})),...hours(10,14).map(label=>({mode:'delivery',label}))],exceptions:[
  {...empty,exception_date:'2026-11-11',type:'closed',reason:'Armistice'},{...empty,exception_date:'2026-12-26',type:'closed',reason:'Lendemain'},
  {...empty,exception_date:'2026-12-24',type:'custom',reason:'<img src=x onerror=alert(1)>',collect_enabled:1,collect_hours_start:'10:00:00',collect_hours_end:'16:00:00'}]};
 for(const m of ['collect','delivery'])Object.assign(data.settings,{[m+'_enabled']:1,[m+'_open_days']:[1,2,3,4,5,6],[m+'_hours_start']:'10:00:00',[m+'_hours_end']:m==='collect'?'18:00:00':'14:00:00',[m+'_capacity_per_slot']:7,[m+'_slot_duration_min']:60,[m+'_lead_hours']:2,[m+'_cutoff_hour']:15,[m+'_cutoff_minute']:30});
 let fail=null;
 await page.route('https://panel.test/**',route=>{const request=route.request(),p=new URL(request.url()).pathname;
  if(p==='/panel/ajax/webshop/settings'){if(request.method()==='POST'){const body=request.postDataJSON();if(fail===body.scope){fail=null;return route.fulfill({status:502,json:{success:false,reason:'failed'}});}writes.push(body);for(const [m,slots]of Object.entries(body.slots||{}))data.slots=[...data.slots.filter(r=>r.mode!==m),...slots.map(s=>({mode:m,label:s.start+'–'+s.end}))];if(body.exceptions)data.exceptions=body.exceptions;}return route.fulfill({json:{success:true,data}});}
  if(p==='/panel/ajax/webshop/weekday-discounts')return route.fulfill({json:{success:true,data:{discounts:[]}}});
  if(p==='/panel/ajax/webshop/mail-settings')return route.fulfill({json:{success:true,data:{}}});
  if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-settings-fixture-fr.html','utf8').replace('<link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css">','<link rel="stylesheet" href="/panel/assets/vendors/bootstrap-icons/bootstrap-icons.css">$&')});
  const file=path.join(base,'public',p.slice('/panel/'.length));if(p.startsWith('/panel/assets/')&&fs.existsSync(file))return route.fulfill({contentType:types[path.extname(file)]||'application/octet-stream',body:fs.readFileSync(file)});
  return route.fulfill({status:404,body:'missing'});});
 const shot=name=>shots?page.screenshot({path:`${shots}/${width}-${name}.png`}):null;
 await page.goto('https://panel.test/panel/webshop/settings');await page.locator('[data-special-days]').waitFor();
 const list=page.locator('[data-special-list] .ws-special-row'),row=date=>page.locator(`[data-special-date="${date}"]`),tile=date=>page.locator(`[data-special-tile="${date}"]`),dialog=page.locator('dialog.ws-day'),mode=m=>dialog.locator(`[data-day-mode="${m}"]`),error=dialog.locator('[data-day-error]'),save=dialog.locator('[data-day-save]:visible'),active=()=>page.evaluate(()=>JSON.stringify(document.activeElement.dataset));
 // Sorted upcoming dates, past ones folded, reason never parsed as HTML.
 assert.deepEqual(await list.evaluateAll(n=>n.map(x=>x.dataset.specialDate)),['2026-12-24','2026-12-26']);assert.equal(await row('2026-11-11').isVisible(),false);assert.equal(await page.locator('[data-special-days] img').count(),0);
 assert((await row('2026-12-24').textContent()).includes('10:00–14:00'));assert((await tile('2027-01-01').textContent()).includes('1er janvier'));assert((await tile('2026-12-25').textContent()).includes(t.ws_special_state_usual));
 // An unsaved draft in the weekly form must not leak into a special-day save.
 await page.locator('a[href="#ws-collect"]').click();assert.equal(await page.locator('#ws-collect').getAttribute('open'),'');await page.locator('[name=collect_capacity_per_slot]').fill('99');
 // 25 December, 8:00-12:00: hours before the first slot are flagged and can be filled.
 await tile('2026-12-25').click();assert.equal(await dialog.locator('[data-day-reason]').inputValue(),'Noël');assert.equal(await dialog.locator('[data-day-title]').textContent(),'Vendredi 25 décembre');
 await dialog.locator('[data-day-kind=custom]').click();assert((await active()).includes('dayChoice'));
 await mode('collect').locator('[data-day-choice=open]').click();assert((await active()).includes('dayStart'));
 await mode('collect').locator('[data-day-start]').fill('08:00');await mode('collect').locator('[data-day-end]').fill('07:00');await save.click();assert.equal(await error.textContent(),t.ws_hours_invalid);assert.equal(writes.length,0);
 await mode('collect').locator('[data-day-end]').fill('12:00');assert.equal(await error.isVisible(),false);
 assert.deepEqual(await mode('collect').locator('[data-day-slots] span').allTextContents(),['10:00–11:00','11:00–12:00']);assert((await mode('collect').locator('[data-day-gap-text]').textContent()).replaceAll('\u2060','').includes('08:00–09:00, 09:00–10:00'));
 await mode('delivery').locator('[data-day-choice=closed]').click();await shot('day');
 await mode('collect').locator('[data-day-fill]').click();assert.equal(await mode('collect').locator('[data-day-slots] span').count(),4);assert.equal(await mode('collect').locator('[data-day-gap]').isVisible(),false);
 // Leaving asks first; Escape behaves like the close button.
 await page.keyboard.press('Escape');assert.equal(await dialog.locator('[data-day-leaving]').isVisible(),true);assert.equal(await dialog.isVisible(),true);await shot('leave');
 // Failure keeps the day open. Slots already saved are not sent twice on retry.
 fail='exceptions';await save.click();await error.waitFor();assert.equal(await error.textContent(),t.ws_special_save_failed);assert.equal(writes.length,1);
 await save.click();await dialog.waitFor({state:'hidden'});assert.deepEqual(writes.map(w=>w.scope),['collect','exceptions']);
 assert.deepEqual(writes[0].settings,{collect_enabled:1,collect_open_days:[1,2,3,4,5,6],collect_hours_start:'10:00',collect_hours_end:'18:00',collect_cutoff:'15:30',collect_lead_hours:2,collect_capacity_per_slot:7,collect_slot_duration_min:60});
 assert.equal(writes[0].slots.collect.length,10);assert.equal(await page.locator('[data-slots=collect] .ws-slot').count(),10);assert.equal(await page.locator('[name=collect_capacity_per_slot]').inputValue(),'99');
 assert.deepEqual(writes[1].exceptions.map(e=>e.exception_date),['2026-11-11','2026-12-24','2026-12-25','2026-12-26']);
 assert.deepEqual(writes[1].exceptions[2],{exception_date:'2026-12-25',type:'custom',reason:'Noël',collect_enabled:'1',collect_hours_start:'08:00',collect_hours_end:'12:00',delivery_enabled:'0',delivery_hours_start:'',delivery_hours_end:''});
 assert.equal(await page.locator('[data-special-notice]').textContent(),'Vendredi 25 décembre est enregistré.');await page.evaluate(()=>scrollTo(0,0));await shot('page');
 // Usual hours without a slot (gap inside the weekly hours) are not proposed: they would show every week.
 await page.locator('[data-special-add]').click();await save.click();assert.equal(await error.textContent(),t.ws_special_date_required);await dialog.locator('[data-day-date]').fill('2026-12-26');assert.equal(await error.textContent(),t.ws_special_date_taken);
 await dialog.locator('[data-day-date]').fill('2026-12-27');await dialog.locator('[data-day-kind=custom]').click();assert.equal(await mode('collect').locator('[data-day-mode-note]').textContent(),t.ws_special_usually_closed);
 await dialog.locator('[data-day-close]').click();await dialog.locator('[data-day-discard]').click();assert.equal(await dialog.isVisible(),false);assert.equal(writes.length,2);
 // Remove.
 page.once('dialog',d=>d.accept());await row('2026-12-26').getByRole('button').click();await dialog.locator('[data-day-remove]').click();await dialog.waitFor({state:'hidden'});assert.equal(await row('2026-12-26').count(),0);assert.equal(writes.at(-1).exceptions.length,3);
 // Opening an entry and closing it untouched neither asks nor writes.
 await row('2026-12-24').getByRole('button').click();await dialog.locator('[data-day-close]').click();assert.equal(await dialog.isVisible(),false);assert.equal(writes.length,3);
 // Deep link.
 await page.goto('about:blank');await page.goto('https://panel.test/panel/webshop/settings#ws-mail');await page.waitForFunction(()=>document.querySelector('#ws-mail').open);assert.equal(await page.locator('[data-ws-tab][aria-current]').getAttribute('href'),'#ws-mail');
 assert.deepEqual(errors,[]);assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2));console.log(`PASS ${width}: list, tiles, slot gap and fill, validation, leave prompt, retry, saved settings only, remove, deep link`);await page.close();
 }));}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1);});
