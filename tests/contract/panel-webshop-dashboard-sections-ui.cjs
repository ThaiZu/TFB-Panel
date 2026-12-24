// The section bar of the online shop settings on the shop dashboard: same sections and same addresses as on the previous page.
// Run PanelWebshopSettingsRenderTest.php first. No request leaves this test.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..'),days=['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];
const mode=()=>({actif:true,jours:[1,2,3],debut:'07:00',fin:'17:00',limite:'14:00',delai:0,capacite:10,duree:60,creneaux:Array.from({length:10},(_,i)=>({debut:String(7+i).padStart(2,'0')+':00',fin:String(8+i).padStart(2,'0')+':00'}))});
const settings={ok:true,magasin:true,configure:true,fuseau:'Europe/Brussels',fuseauLu:true,fuseaux:['Europe/Brussels'],exceptions:[],
 restrictions:{liste:[],produits:[{id:3,nom:'Éclair café'}],categories:[],groupes:[],creneaux:[{id:1,nom:'07:00–08:00'}]},remises:days.map((nom,i)=>({jour:i+1,nom,pourcent:0,minimum:0})),
 mail:{configuree:false,enregistree:false,active:false,serveur:'',port:465,chiffrement:'smtps',utilisateur:'',expediteur:'',nom:'',reponse:'',majLe:null},chiffrements:[{cle:'smtps',nom:'SSL/TLS (port 465)'}],retrait:{...mode(),sansCompte:false},livraison:mode()};
const BAR=[['ws-special-days','Jours spéciaux'],['ws-collect','Retrait sur place'],['ws-delivery','Livraison'],['ws-pickup-cutoffs','Restrictions'],['ws-weekday-discounts','Réductions'],['ws-mail','E-mail']];
const LATER=Array.from({length:14},(_,i)=>({exception_date:(new Date().getFullYear()+1)+'-03-'+String(i+1).padStart(2,'0'),reason:'Fermé',is_closed:1}));
async function check(browser,width){
 async function open(hash='',special=true,long=false){
  const page=await browser.newPage({viewport:{width,height:900}}),errors=[];page.setDefaultTimeout(5000);page.on('pageerror',e=>errors.push(e.message));
  await page.route('https://panel.test/**',async route=>{
   const p=new URL(route.request().url()).pathname;
   if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-dashboard-fixture.html')});
   // The special days come last: they push the sections down after the first drawing.
   if(p.endsWith('/ajax/webshop/settings')){await new Promise(r=>setTimeout(r,250));return special?route.fulfill({json:{success:true,data:{settings:{timezone:'Europe/Brussels'},slots:[],exceptions:long?LATER:[]}}}):route.fulfill({status:502,json:{success:false}});}
   if(p.includes('/ajax/shop-dashboard/'))return route.fulfill({json:settings});
   if(p.includes('/ajax/'))return route.fulfill({status:404,json:{success:false}});
   const file=path.join(base,'public',p.slice('/panel'.length));
   return p.startsWith('/panel/assets/')&&fs.existsSync(file)?route.fulfill({contentType:file.endsWith('.js')?'application/javascript':file.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(file)}):route.fulfill({status:404,body:''});
  });
  await page.goto('https://panel.test/panel/webshop/settings'+hash);await page.locator('.btq-sections').waitFor();await page.waitForTimeout(450);await still(page);
  return {page,errors};
 }
 const current=page=>page.locator('.btq-sections [aria-current]').getAttribute('href');
 // The page scrolls smoothly: measured once it stands still.
 const still=page=>page.evaluate(()=>new Promise(done=>{let last=-1,same=0;const look=()=>{same=scrollY===last?same+1:0;last=scrollY;same>5?done():requestAnimationFrame(look);};look();}));
 const place=async(page,id)=>{await still(page);return page.evaluate(id=>({section:document.getElementById(id).getBoundingClientRect().top,bar:document.querySelector('.btq-sections').getBoundingClientRect().bottom,focus:document.activeElement.id,end:Math.ceil(scrollY+innerHeight)>=document.documentElement.scrollHeight}),id);};
 let {page,errors}=await open();
 assert.deepEqual(await page.locator('.btq-sections a').evaluateAll(L=>L.map(a=>[a.getAttribute('href').slice(1),a.textContent])),BAR);
 assert.equal(await current(page),'#ws-special-days');
 const boxes=await page.locator('.btq-sections a').evaluateAll(L=>L.map(a=>{const r=a.getBoundingClientRect();return [Math.round(r.width),Math.round(r.height)];}));
 assert.ok(boxes.every(([w,h])=>Math.abs(w-boxes[0][0])<=1&&h===boxes[0][1]),'Equal links');
 for(const [id] of BAR.slice(1)){
  await page.locator('.btq-sections a[href="#'+id+'"]').click();const at=await place(page,id);
  assert.equal(at.focus,id,'The section takes the focus');assert.ok(at.section>=at.bar-1,'Not under the bar: '+id);
  assert.ok(at.section<=at.bar+24||at.end,'At the top of the screen: '+id+' '+JSON.stringify(at));assert.ok(at.bar>0&&at.bar<220,'The bar stays on the screen');
  assert.equal(await current(page),'#'+id);assert.equal(new URL(page.url()).hash,'#'+id);
 }
 // Scrolling moves the highlight; a new drawing of the page keeps it.
 await page.waitForTimeout(850);await page.evaluate(()=>window.scrollTo(0,0));await page.waitForFunction(()=>document.querySelector('.btq-sections [aria-current]').getAttribute('href')==='#ws-special-days');
 await page.evaluate(()=>{document.getElementById('ws-pickup-cutoffs').scrollIntoView();});await page.waitForFunction(()=>document.querySelector('.btq-sections [aria-current]').getAttribute('href')==='#ws-pickup-cutoffs');await still(page);
 await page.locator('[data-act=cr-ajout][data-mode=collect]').evaluate(b=>b.click());assert.equal(await current(page),'#ws-pickup-cutoffs');
 // The other tabs have no section bar, and the settings find theirs again.
 await page.locator('[data-act=onglet][data-v=paiements]').click();assert.equal(await page.locator('.btq-sections').count(),0);
 await page.locator('[data-act=onglet][data-v=reglages]').click();assert.equal(await page.locator('.btq-sections a').count(),6);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No sideways scrolling');
 assert.deepEqual(errors,[]);await page.close();
 // A link to a section opens on it, once the special days have taken their place.
 ({page,errors}=await open('#ws-pickup-cutoffs'));
 const at=await place(page,'ws-pickup-cutoffs');assert.equal(at.focus,'ws-pickup-cutoffs');assert.ok(at.section>=at.bar-1&&(at.section<=at.bar+24||at.end),'The address opens its section');assert.equal(await current(page),'#ws-pickup-cutoffs');
 assert.deepEqual(errors,[]);await page.close();
 // On a long page, the last section stays marked once the smooth scroll ends.
 ({page,errors}=await open('',true,true));
 await page.locator('.btq-sections a[href="#ws-mail"]').click();await page.waitForTimeout(600);await still(page);await page.waitForTimeout(250);
 assert.equal(await current(page),'#ws-mail','Still marked after a long scroll');assert.deepEqual(errors,[]);await page.close();
 // Going back with the keyboard never lands under the bar.
 ({page,errors}=await open());
 for(const id of ['ws-delivery','ws-pickup-cutoffs','ws-weekday-discounts']){
  await page.locator('.btq-sections a[href="#'+id+'"]').click();await still(page);await page.keyboard.press('Shift+Tab');await still(page);
  const at=await page.evaluate(()=>({top:document.activeElement.getBoundingClientRect().top,bar:document.querySelector('.btq-sections').getBoundingClientRect().bottom,inBar:!!document.activeElement.closest('.btq-sections')}));
  assert.ok(at.inBar||at.top>=at.bar-1,'The focus is visible before '+id+' '+JSON.stringify(at));
 }
 assert.deepEqual(errors,[]);await page.close();
 // Without the special days, no link leads nowhere.
 ({page,errors}=await open('',false));
 assert.equal(await page.locator('.btq-sections a[href="#ws-special-days"]').isVisible(),false);assert.equal(await page.locator('.btq-sections a:visible').count(),5);
 assert.equal(await current(page),'#ws-collect','The first section shown is marked');
 assert.deepEqual(errors,[]);await page.close();
 console.log('PASS '+width+': same sections, focus, address, highlight, redraw, tabs, late special days');
}
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 try{await Promise.all([1920,1024,390].map(width=>check(browser,width)));}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
