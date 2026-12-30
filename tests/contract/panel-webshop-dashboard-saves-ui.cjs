// Saving on the shop dashboard: what the page keeps when a special day adds a slot, when the user edits during a save, and
// when the pickup restrictions are not read again. Run PanelWebshopSettingsRenderTest.php first. No request leaves this test.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..'),hour=n=>String(n).padStart(2,'0')+':00';
// As in layouts/base.twig: the screen stands inside the page, the dialog of the special days leaves it.
const html=fs.readFileSync('/tmp/panel-webshop-dashboard-fixture.html','utf8').replace('<div id="sd"','<div id="main-content"><div id="sd"').replace('<script type="application/json" id="sd-config"','</div>$&');
assert.ok(html.includes('<div id="main-content"><div id="sd"')&&html.includes('</div><script type="application/json" id="sd-config"'));
// A TF Buddy that remembers. wait: ms before the settings are given again; unread: they are not; noList: without the restrictions.
function tfBuddy(){
 const settings={timezone:'Europe/Brussels'},s={settings,exceptions:[],slots:{collect:Array.from({length:10},(_,i)=>[hour(7+i),hour(8+i)]),delivery:[]},guest:false,rules:[{id:7,type:'product',typeNom:'Produit',cible:3,nom:'Éclair café',heure:'12:00',creneau:1,creneauNom:'07:00–08:00'}],writes:[],wait:0,unread:false,noList:false,mail:null,mailWrites:[]};
 for(const m of ['collect','delivery'])Object.assign(settings,{[m+'_enabled']:m==='collect'?1:0,[m+'_open_days']:[1,2,3,4,5,6,7],[m+'_hours_start']:'07:00:00',[m+'_hours_end']:'17:00:00',[m+'_cutoff_hour']:null,[m+'_cutoff_minute']:null,[m+'_capacity_per_slot']:10,[m+'_slot_duration_min']:60,[m+'_lead_hours']:0});
 s.panel=()=>({settings,exceptions:s.exceptions,slots:Object.entries(s.slots).flatMap(([mode,L])=>L.map(([a,b])=>({mode,label:a+'–'+b})))});
 const mode=m=>({actif:settings[m+'_enabled']===1,jours:settings[m+'_open_days'],debut:'07:00',fin:'17:00',limite:'',delai:0,capacite:settings[m+'_capacity_per_slot'],duree:60,creneaux:[...s.slots[m]].sort().map(([debut,fin])=>({debut,fin}))});
 s.dashboard=()=>({ok:true,magasin:true,configure:true,fuseau:'Europe/Brussels',fuseauLu:true,fuseaux:['Europe/Brussels'],exceptions:[],remises:null,mail:s.mail,chiffrements:[{cle:'smtps',nom:'SSL/TLS (port 465)'}],retrait:{...mode('collect'),sansCompte:s.guest},livraison:mode('delivery'),
  restrictions:s.noList?null:{liste:s.rules,produits:[{id:3,nom:'Éclair café'},{id:4,nom:'Tarte au riz'}],categories:[],groupes:[],creneaux:[{id:1,nom:'07:00–08:00'}]}});
 return s;
}
async function open(browser,start={}){
 const page=await browser.newPage({viewport:{width:1280,height:1000}}),errors=[],tfb=Object.assign(tfBuddy(),start);page.setDefaultTimeout(6000);page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://panel.test/**',async route=>{
  const request=route.request(),p=new URL(request.url()).pathname,body=request.method()==='POST'?request.postDataJSON():null;
  if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:html});
  if(p.endsWith('/ajax/webshop/settings')){
   if(body){for(const [m,L] of Object.entries(body.slots||{}))tfb.slots[m]=L.map(x=>[x.start,x.end]);if(body.scope==='exceptions')tfb.exceptions=body.exceptions;}
   return route.fulfill({json:{success:true,data:tfb.panel()}});
  }
  if(p.endsWith('/dashboard/boutique/reglages')){const data=tfb.dashboard();if(tfb.wait)await new Promise(r=>setTimeout(r,tfb.wait));return tfb.unread?route.fulfill({status:502,json:{ok:false,error:'TF Buddy ne répond pas.'}}):route.fulfill({json:data});}
  if(p.endsWith('/dashboard/boutique/mode')){tfb.writes.push(body);tfb.slots[body.mode]=body.creneaux.map(c=>[c.debut,c.fin]);tfb.settings[body.mode+'_capacity_per_slot']=+body.capacite;if('sansCompte' in body)tfb.guest=body.sansCompte;return route.fulfill({json:{ok:true,texte:'Enregistré dans TF Buddy : le retrait.'}});}
  if(p.endsWith('/dashboard/boutique/mail')){
   tfb.mailWrites.push(body);if(!body.serveur||!body.motdepasse)return route.fulfill({status:400,json:{ok:false,error:'Il manque un champ.'}});
   const {motdepasse,...mail}=body;tfb.mail={...mail,configuree:true};return route.fulfill({json:{ok:true,texte:'La boîte est enregistrée.',mail:tfb.mail}});
  }
  if(p.endsWith('/dashboard/boutique/restriction')){tfb.rules=[...tfb.rules,{id:8,type:'product',typeNom:'Produit',cible:4,nom:'Tarte au riz',heure:body.heure,creneau:1,creneauNom:'07:00–08:00'}];return route.fulfill({json:{ok:true,texte:'Restriction de retrait enregistrée.',restrictions:null}});}
  if(p.includes('/ajax/'))return route.fulfill({status:404,json:{success:false}});
  const file=path.join(base,'public',p.slice('/panel'.length));
  return p.startsWith('/panel/assets/')&&fs.existsSync(file)?route.fulfill({contentType:file.endsWith('.js')?'application/javascript':file.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(file)}):route.fulfill({status:404,body:''});
 });
 await page.goto('https://panel.test/panel/webshop/settings');await page.locator('[data-b="collect.capacite"]').waitFor();await page.locator('[data-special-tile$="12-31"]').waitFor();
 const said=(id,text)=>page.waitForFunction(([id,text])=>{const b=document.querySelector('.btq-bloc[data-bloc='+id+']');return !b.querySelector('.is-busy')&&(b.querySelector('.btq-pied [role=status]')?.textContent||'').includes(text);},[id,text]);
 const save=async (id,text)=>{await page.locator('[data-act=enregistrer][data-bloc='+id+']').click();await said(id,text);};
 return {page,tfb,errors,save,said};
}
const early=tfb=>tfb.slots.collect.some(([a])=>a==='06:00');
// The special day opens an hour earlier and adds the slot it misses.
async function specialDay(page){
 await page.locator('[data-special-tile$="12-31"]').click();const dialog=page.locator('dialog[data-special-dialog]'),mode=dialog.locator('[data-day-mode=collect]');
 await dialog.locator('[data-day-kind=custom]').click();await mode.locator('[data-day-choice=open]').click();await mode.locator('[data-day-start]').fill('06:00');await mode.locator('[data-day-fill]').click();
 await dialog.locator('[data-day-actions] [data-day-save]').click();await page.waitForFunction(()=>!document.querySelector('dialog[data-special-dialog]').open);
}
const scenarios={
 // With another change not saved yet: the slot joins it, and saving the pickup keeps both.
 async 'slot of a special day'(browser){
  for(const answer of ['Garder mes saisies',null]){
   const {page,tfb,errors,save}=await open(browser);
   await page.locator('[data-b="collect.capacite"]').fill('25');await specialDay(page);assert.ok(early(tfb));await page.locator('.btq-question').waitFor();
   if(answer)await page.getByRole('button',{name:answer}).click();
   await save('collect','Enregistré');assert.ok(early(tfb),'The slot of the special day stays');assert.equal(tfb.settings.collect_capacity_per_slot,25);
   assert.deepEqual(tfb.writes.at(-1).creneaux.map(c=>c.debut),Array.from({length:11},(_,i)=>hour(6+i)),'In order, once each');
   assert.deepEqual(errors,[]);await page.close();
  }
  const {page,tfb,errors,save}=await open(browser);
  await specialDay(page);await page.waitForFunction(()=>document.querySelector('[data-b="collect.creneaux.0.debut"]')?.value==='06:00');
  assert.equal(await page.locator('.btq-question').count(),0,'Nothing unsaved, nothing asked');await save('collect','Enregistré');assert.ok(early(tfb));
  assert.deepEqual(errors,[]);await page.close();
 },
 // TF Buddy has the option on, the page shows it off: the write that switches it off sends the slots of the save, not a later edit.
 async 'edit during a save'(browser){
  const {page,tfb,errors,said}=await open(browser);tfb.guest=true;tfb.wait=400;
  await page.locator('[data-act=enregistrer][data-bloc=collect]').click();await page.locator('[data-act=cr-ajout][data-mode=collect]').click();await said('collect','');
  assert.equal(tfb.writes.length,2);assert.equal(tfb.guest,false);assert.equal(tfb.writes[0].creneaux.length,10);assert.deepEqual(tfb.writes[1].creneaux,tfb.writes[0].creneaux);
  assert.deepEqual(errors,[]);await page.close();
 },
 // A restriction is saved, but its list does not come back: the page says to reload instead of showing the old list as up to date.
 async 'restrictions not read again'(browser){
  for(const missed of ['unread','noList']){
   const {page,tfb,errors,save}=await open(browser);tfb[missed]=true;
   await page.locator('[data-rs=cible]').selectOption('4');await page.locator('[data-rs=heure]').fill('16:00');await page.locator('[data-rs=creneau]').selectOption('1');
   await save('restrictions','Rechargez la page');assert.equal(await page.locator('.btq-bloc[data-bloc=restrictions] .btq-pied .cai-ko').count(),0);
   assert.match(await page.locator('.btq-bloc[data-bloc=restrictions] tbody').textContent(),/Éclair café/);
   tfb[missed]=false;await save('collect','Enregistré');assert.match(await page.locator('.btq-bloc[data-bloc=restrictions] tbody').textContent(),/Tarte au riz/);
   assert.deepEqual(errors,[]);await page.close();
  }
 },
 // A refused save keeps the password typed, so that the next one sends it. Once saved, it leaves the page.
 async 'password of the mailbox'(browser){
  const mail={configuree:false,active:true,serveur:'',port:465,chiffrement:'smtps',utilisateur:'shop@example.test',expediteur:'shop@example.test',nom:'',reponse:''};
  const {page,tfb,errors,save}=await open(browser,{mail}),password=page.locator('[data-mdp]');
  await password.fill('s3cret "é"');await save('mail','Il manque');assert.equal(await password.inputValue(),'s3cret "é"','A refused save keeps the password');
  await page.locator('[data-b="collect.actif"]').first().click();assert.equal(await password.inputValue(),'s3cret "é"','A change in another block keeps it');
  assert.ok(!(await page.content()).includes('s3cret'),'The password is never written in the page');
  await page.locator('[data-b="mail.serveur"]').fill('smtp.example.test');await save('mail','enregistrée');
  assert.equal(tfb.mailWrites.at(-1).motdepasse,'s3cret "é"');assert.equal(await password.inputValue(),'','A saved password leaves the page');
  assert.deepEqual(errors,[]);await page.close();
 },
};
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 try{
  const done=await Promise.allSettled(Object.values(scenarios).map(run=>run(browser)));
  Object.keys(scenarios).forEach((name,i)=>{if(done[i].status==='rejected'){process.exitCode=1;console.error('FAIL '+name+': ',done[i].reason);}else console.log('PASS '+name);});
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
