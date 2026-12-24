// The option "orders without an account" goes to TF Buddy only when it is or was on: a TF Buddy that does not know it yet
// must still save the pickup hours. Run PanelWebshopSettingsRenderTest.php first. No request leaves this test.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..'),t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/fr/webshop-settings.json','utf8'));
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 // knows: TF Buddy stores the option. loaded: what it gives on opening (undefined: it does not know the option).
 async function open({knows,loaded}){
  const page=await browser.newPage({viewport:{width:1280,height:900}}),writes=[],errors=[];page.on('pageerror',e=>errors.push(e.message));page.setDefaultTimeout(5000);
  const settings={timezone:'Europe/Brussels',...(loaded===undefined?{}:{quick_order_enabled:loaded})},state={lost:false,crash:false,bare:false,abort:false};
  for(const m of ['collect','delivery'])Object.assign(settings,{[m+'_enabled']:m==='collect'?1:0,[m+'_open_days']:[1,2,3,4,5,6,7],[m+'_hours_start']:'07:00:00',[m+'_hours_end']:'17:30:00',[m+'_cutoff_hour']:14,[m+'_cutoff_minute']:0,[m+'_capacity_per_slot']:1500,[m+'_slot_duration_min']:60,[m+'_lead_hours']:0});
  const data={settings,slots:[{mode:'collect',label:'07:00–08:00'},{mode:'collect',label:'17:00–17:30'}],exceptions:[]};
  await page.route('https://panel.test/**',route=>{
   const request=route.request(),p=new URL(request.url()).pathname;
   if(p==='/panel/ajax/webshop/settings'){
    if(request.method()==='POST'){
     const body=request.postDataJSON();writes.push(body.settings);
     if(state.lost){state.lost=false;return route.fulfill({status:502,json:{success:false,reason:'failed',code:'NO_ANSWER'}});}
     if(state.crash){state.crash=false;Object.assign(settings,body.settings);return route.fulfill({status:502,json:{success:false,reason:'failed',code:'HTTP 500'}});}
     if(!knows&&'quick_order_enabled' in body.settings)return route.fulfill({status:502,json:{success:false,reason:'failed',code:'HTTP 500'}});
     Object.assign(settings,body.settings);
     if(state.bare)return route.fulfill({json:{success:true,data:[]}});
    }
    return route.fulfill({json:{success:true,data}});
   }
   if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-settings-fixture-fr.html')});
   if(p.startsWith('/panel/assets/')){const file=base+'/public/'+p.slice(7);if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
   return route.fulfill({status:404,body:'{}'});
  });
  await page.goto('https://panel.test/panel/webshop/settings');await page.locator('#ws-collect summary').click();
  const box=page.locator('[name=quick_order_enabled]');
  const save=async (text,sent=1)=>{const before=writes.length;await page.locator('[data-save=collect]').click();await page.waitForFunction(text=>{const n=document.querySelector('[data-section=collect] [data-section-notice]');return !n.hidden&&n.textContent===text;},text);assert.equal(writes.length,before+sent);return writes.at(-1).quick_order_enabled;};
  return {page,box,save,state,errors,settings,data};
 }
 async function dashboard({knows}){
  const page=await browser.newPage({viewport:{width:1280,height:900}}),writes=[],errors=[],state={lost:false,crash:false,refuse:false,unread:false,restrictions:null};page.setDefaultTimeout(5000);page.on('pageerror',e=>errors.push(e.message));
  const mode=()=>({actif:true,jours:[1],debut:'08:00',fin:'12:00',limite:'',delai:0,capacite:10,duree:60,creneaux:[{debut:'08:00',fin:'09:00'}]}),retrait={...mode(),sansCompte:false};
  await page.route('https://panel.test/**',route=>{
   const request=route.request(),p=new URL(request.url()).pathname;
   if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-dashboard-fixture.html')});
   if(p.includes('/ajax/shop-dashboard/')&&request.method()==='POST'){
    const body=request.postDataJSON();writes.push(body);
    if(state.lost){state.lost=false;return route.fulfill({status:504,json:{ok:false,incertain:true,error:'issue incertaine'}});}
    if(state.crash){state.crash=false;retrait.sansCompte=body.sansCompte;return route.fulfill({status:502,json:{ok:false,error:'TF Buddy refuse le retrait : HTTP 500.'}});}
    if(state.refuse&&body.sansCompte===false)return route.fulfill({status:502,json:{ok:false,error:'TF Buddy refuse le retrait : HTTP 503.'}});
    if(!knows&&'sansCompte' in body)return route.fulfill({status:502,json:{ok:false,error:'TF Buddy refuse le retrait : HTTP 500.'}});
    if('sansCompte' in body)retrait.sansCompte=body.sansCompte;
    return route.fulfill({json:{ok:true}});
   }
   if(p.includes('/ajax/shop-dashboard/')&&state.unread)return route.fulfill({status:502,json:{ok:false,error:'TF Buddy ne répond pas.'}});
   if(p.includes('/ajax/shop-dashboard/'))return route.fulfill({json:{ok:true,magasin:true,configure:true,fuseau:'Europe/Brussels',fuseaux:['Europe/Brussels'],exceptions:[],restrictions:state.restrictions,remises:null,mail:null,chiffrements:[],retrait,livraison:mode()}});
   if(p.includes('/ajax/'))return route.fulfill({status:404,json:{success:false}});
   const file=path.join(base,'public',p.slice('/panel'.length));
   return p.startsWith('/panel/assets/')&&fs.existsSync(file)?route.fulfill({contentType:file.endsWith('.js')?'application/javascript':file.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(file)}):route.fulfill({status:404,body:''});
  });
  await page.goto('https://panel.test/panel/webshop/settings');
  const box=page.locator('[data-b="collect.sansCompte"]');await box.waitFor();
  const save=async (text,sent=1)=>{const before=writes.length;await page.locator('[data-act=enregistrer][data-bloc=collect]').click();await page.waitForFunction(text=>{const b=document.querySelector('.btq-bloc[data-bloc=collect]');return !b.querySelector('.is-busy')&&(b.querySelector('.btq-pied [role=status]')?.textContent||'').includes(text);},text);await page.waitForTimeout(150);assert.equal(writes.length,before+sent);return writes.at(-1).sansCompte;};
  return {page,box,save,state,errors,retrait};
 }
 try{
  const saved=t.ws_saved,refused=code=>t.ws_failed_code.replace('{code}',code);
  // TF Buddy does not know the option: the hours are saved, and only switching the option on is refused.
  let s=await open({knows:false});
  assert.equal(await s.box.isChecked(),false);assert.equal(await s.save(saved),undefined);
  await s.box.check();assert.equal(await s.save(refused('HTTP 500')),1);
  await s.box.uncheck();assert.equal(await s.save(saved),undefined,'A refused option leaves the hours free again');
  assert.deepEqual(s.errors,[]);await s.page.close();
  // TF Buddy knows it: on, saved again as on, off, then left alone.
  s=await open({knows:true,loaded:0});
  await s.box.check();assert.equal(await s.save(saved),1);assert.equal(await s.save(saved),1);
  await s.box.uncheck();assert.equal(await s.save(saved),0,'Switching off is sent');assert.equal(await s.save(saved),undefined);
  // No answer after switching on: it may be on, so switching off must be sent.
  await s.box.check();s.state.lost=true;assert.equal(await s.save(refused('NO_ANSWER')),1);
  await s.box.uncheck();assert.equal(await s.save(saved),0,'Off is sent after a doubt');
  assert.deepEqual(s.errors,[]);await s.page.close();
  // Switched on although the answer was an error: TF Buddy then says it is on, and the same save switches it off.
  s=await open({knows:true,loaded:0});
  await s.box.check();s.state.crash=true;assert.equal(await s.save(refused('HTTP 500')),1);
  await s.box.uncheck();assert.equal(await s.save(saved,2),0,'The save ends with the option off');assert.equal(s.settings.quick_order_enabled,0);
  await s.box.check();s.state.crash=true;assert.equal(await s.save(refused('HTTP 500')),1);
  s.state.bare=true;await s.box.uncheck();assert.equal(await s.save(saved,2),0,'Also when the answer does not repeat the settings');assert.equal(s.settings.quick_order_enabled,0);s.state.bare=false;
  // An answer without the settings keeps the pickup restrictions on the page; an aborted request has no code to report.
  s.data.pickup_cutoffs={products:[{id:3,name:'Éclair café'}],categories:[],category_groups:[],slots:[{id:1,label:'07:00–08:00'}],restrictions:[{id:7,product_id:3,product_name:'Éclair café',cutoff_time:'12:00',minimum_slot_id:1,minimum_slot_label:'07:00–08:00'}]};
  s.state.bare=true;await s.save(saved);assert.match(await s.page.locator('[data-pickup-cutoffs]').textContent(),/Éclair café/,'The restrictions stay');
  await s.page.evaluate(()=>{window.fetch=()=>Promise.reject(new DOMException('aborted','AbortError'));});
  await s.page.locator('[data-save=collect]').click();await s.page.waitForFunction(text=>document.querySelector('[data-section=collect] [data-section-notice]').textContent===text,t.ws_failed);
  assert.deepEqual(s.errors,[]);await s.page.close();
  // Already on when the page opens.
  s=await open({knows:true,loaded:1});
  assert.equal(await s.box.isChecked(),true);assert.equal(await s.save(saved),1);
  await s.box.uncheck();assert.equal(await s.save(saved),0);assert.deepEqual(s.errors,[]);await s.page.close();
  // The same on the shop dashboard.
  s=await dashboard({knows:false});
  assert.equal(await s.save('Enregistré'),undefined);
  await s.box.check();assert.equal(await s.save('HTTP 500'),true);
  await s.box.uncheck();assert.equal(await s.save('Enregistré'),undefined,'Dashboard: a refused option leaves the hours free again');
  assert.deepEqual(s.errors,[]);await s.page.close();
  s=await dashboard({knows:true});
  await s.box.check();assert.equal(await s.save('Enregistré'),true);assert.equal(await s.save('Enregistré'),true);
  await s.box.uncheck();assert.equal(await s.save('Enregistré'),false,'Dashboard: switching off is sent');assert.equal(await s.save('Enregistré'),undefined);
  await s.box.check();s.state.lost=true;assert.equal(await s.save('incertaine'),true);
  await s.box.uncheck();assert.equal(await s.save('Enregistré'),false,'Dashboard: off is sent after a doubt');
  // Dashboard: switched on although the answer was an error, then the same save switches it off, as the page shows it.
  await s.box.check();s.state.crash=true;assert.equal(await s.save('HTTP 500'),true);
  await s.box.uncheck();assert.equal(await s.save('Enregistré',2),false,'Dashboard: the save ends with the option off');
  assert.equal(s.retrait.sansCompte,false);assert.equal(await s.box.isChecked(),false);
  // Dashboard: when TF Buddy refuses that, the page says so and shows the option on.
  s.retrait.sansCompte=true;s.state.refuse=true;assert.equal(await s.save('HTTP 503',2),false);assert.equal(await s.box.isChecked(),true,'Dashboard: the page shows what TF Buddy has');
  s.state.refuse=false;await s.box.uncheck();assert.equal(await s.save('Enregistré'),false);
  // Dashboard: settings read again without the restrictions keep their list; a reading that fails after the save is no failed save.
  s.state.restrictions={liste:[{id:7,type:'product',typeNom:'Produit',cible:3,nom:'Éclair café',heure:'12:00',creneau:1,creneauNom:'08:00–09:00'}],produits:[{id:3,nom:'Éclair café'}],categories:[],groupes:[],creneaux:[{id:1,nom:'08:00–09:00'}]};
  const list=s.page.locator('.btq-bloc[data-bloc=restrictions] tbody');
  await s.save('Enregistré');assert.match(await list.textContent(),/Éclair café/);
  s.state.restrictions=null;await s.save('Enregistré');assert.match(await list.textContent(),/Éclair café/,'Dashboard: the restrictions stay');
  s.state.unread=true;await s.page.locator('[data-b="collect.capacite"]').fill('25');await s.save('Rechargez la page');
  assert.equal(await s.page.locator('.btq-bloc[data-bloc=collect] .btq-pied .cai-ko').count(),0,'Dashboard: the save is not reported as failed');
  assert.equal(await s.page.locator('[data-b="collect.capacite"]').inputValue(),'25');
  assert.deepEqual(s.errors,[]);await s.page.close();
  console.log('PASS: orders without an account: hours saved without it, on, off, refused, no answer, already on');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
