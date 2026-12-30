// Run PanelWebshopSettingsRenderTest.php first to generate the HTML fixtures. Controlled answers, no writes to business data.
// One page only: add settings or dashboard to the command.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..');
const t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/fr/webshop-settings.json','utf8'));
const TYPES={'.js':'application/javascript','.css':'text/css','.otf':'font/otf','.woff2':'font/woff2','.woff':'font/woff','.svg':'image/svg+xml'};
const PAGES={
 settings:{fixture:'/tmp/panel-webshop-settings-fixture-fr.html',url:'/panel/webshop/settings',link:'[data-ws-tab][href="#ws-products"]',at:'/panel/webshop/settings#ws-products'},
 dashboard:{fixture:'/tmp/panel-webshop-dashboard-fixture.html',url:'/panel/webshop/settings',link:'[data-act=onglet][data-v=produits]',at:'/panel/webshop/settings?tab=produits'},
};
const row=(id,name,category,{mandatory=false,price='2.50',network={},shop={},...rest}={})=>({id_product:id,name,category,price_gross:price,is_mandatory_assortment:mandatory,webshop_image:null,
 network:{webshop_active:true,click_and_collect:true,office_delivery:true,...network},shop:{webshop_active:true,click_and_collect:true,office_delivery:true,...shop},...rest});
const catalogue=()=>[
 row(1,'Croissant','Viennoiserie',{mandatory:true,webshop_image:{url:'https://images.test/croissant.webp'}}),
 row(2,'Éclair café','Pâtisserie'),
 row(3,'Plateau de fromage','Fromages',{network:{office_delivery:false},webshop_image:'javascript:alert(1)'}),
 row(4,'Bûche <img src=x onerror=alert(1)>','Pâtisserie',{price:null}),
 row(5,'Melocake','Chocolaterie',{shop:{webshop_active:false}}),
 row(6,'Mini-wrap','Wraps',{mandatory:true,network:{click_and_collect:false},shop:{webshop_active:false}}),
 row(7,'Coupé par le réseau','Wraps',{network:{webshop_active:false}}),
];
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 async function open(name,width,{list=catalogue(),status=200,url}={}){
  const page=await browser.newPage({viewport:{width,height:1080}}),state={list,status,errors:[],writes:[],fail:null,hold:null,reads:0},P=PAGES[name];
  page.setDefaultTimeout(5000);page.on('pageerror',e=>state.errors.push(e.message));
  const settings={timezone:'Europe/Brussels'};
  for(const m of ['collect','delivery'])Object.assign(settings,{[m+'_enabled']:1,[m+'_open_days']:[1,2,3],[m+'_hours_start']:'08:00:00',[m+'_hours_end']:'12:00:00',[m+'_lead_hours']:0,[m+'_capacity_per_slot']:10,[m+'_slot_duration_min']:60});
  await page.route('https://images.test/**',route=>route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40"><rect width="40" height="40" fill="#c96"/></svg>'}));
  await page.route('https://panel.test/**',async route=>{
   const request=route.request(),p=new URL(request.url()).pathname,method=request.method();
   if(p==='/panel/webshop/settings')return route.fulfill({contentType:'text/html',body:fs.readFileSync(P.fixture,'utf8').replace('"page":"reglages"',url&&url.includes('tab=')?'"page":"produits"':'"page":"reglages"')});
   if(p==='/panel/ajax/webshop/settings')return route.fulfill({json:{success:true,data:{settings,slots:[{mode:'collect',label:'08:00–09:00'}],exceptions:[]}}});
   if(p==='/panel/ajax/webshop/products'){
    state.reads++;assert.equal(method,'GET');
    return state.status===200?route.fulfill({json:{success:true,data:{products:state.list}}}):route.fulfill({status:state.status,json:{success:false,reason:'failed'}});
   }
   if(p.startsWith('/panel/ajax/webshop/products/')){
    const {_csrf,...values}=request.postDataJSON(),id=Number(p.split('/').at(-1));assert.equal(method,'PUT');assert(_csrf);state.writes.push({id,values});
    if(state.hold)await state.hold;
    if(state.fail){const code=state.fail;state.fail=null;return code==='down'?route.abort():route.fulfill({status:code,json:{success:false,reason:'x'}});}
    const product=state.list.find(r=>r.id_product===id);const {confirm_mandatory,...flags}=values;Object.assign(product.shop,flags);
    return route.fulfill({json:{success:true,data:{id_product:id,shop:product.shop}}});
   }
   if(p.includes('/ajax/shop-dashboard/'))return route.fulfill({json:{ok:true,magasin:true,configure:true,fuseau:'Europe/Brussels',fuseaux:['Europe/Brussels'],exceptions:[],restrictions:null,remises:null,mail:null,chiffrements:[],
    retrait:{actif:true,jours:[1],debut:'08:00',fin:'12:00',limite:'',delai:0,capacite:10,duree:60,creneaux:[]},livraison:{actif:true,jours:[1],debut:'08:00',fin:'12:00',limite:'',delai:0,capacite:10,duree:60,creneaux:[]}}});
   if(p.includes('/ajax/'))return route.fulfill({json:{success:true,data:{discounts:[]}}});
   const file=path.join(base,'public',p.slice('/panel'.length));
   return p.startsWith('/panel/assets/')&&fs.existsSync(file)?route.fulfill({contentType:TYPES[path.extname(file)]||'application/octet-stream',body:fs.readFileSync(file)}):route.fulfill({status:404,body:''});
  });
  await page.goto('https://panel.test'+(url||P.url));
  return {page,state,link:page.locator(P.link)};
 }
 try{for(const name of process.argv[2]?[process.argv[2]]:Object.keys(PAGES)){
  // 1. TF Buddy does not offer the products yet: nothing to see, and the rest of the page as before.
  {const {page,state,link}=await open(name,1440,{list:null});
   if(name==='settings'){await page.locator('form').waitFor({state:'visible'});await page.waitForTimeout(200);assert.equal(await link.isVisible(),false);assert.equal(await page.locator('[data-ws-tab]:visible').count(),6);assert.equal(await page.locator('[data-ws-tab][aria-current]').getAttribute('href'),'#ws-special-days');await page.mouse.wheel(0,40);await page.waitForTimeout(150);assert.equal(await page.locator('[data-ws-tab][aria-current]').getAttribute('href'),'#ws-special-days');}
   else{await page.locator('.btq-bloc').first().waitFor();await page.waitForTimeout(200);assert.equal(await link.count(),0);assert.equal(await page.locator('.sd-soon').count(),1);}
   assert.equal(await page.locator('[data-products]:visible').count(),0);assert.equal(state.reads,1);assert.deepEqual(state.errors,[]);await page.close();}

  for(const width of [1920,1024,390]){
   const {page,state,link}=await open(name,width);await link.waitFor();await link.click();
   const line=id=>page.locator(`[data-product="${id}"]`),sw=(id,mode)=>line(id).locator(`[data-switch=${mode}]`),on=(id,mode)=>sw(id,mode).getAttribute('aria-checked');
   const names=()=>page.locator('[data-product]:visible .ws-product>div>div').allTextContents(),filter=f=>page.locator(`[data-products-filter=${f}]`).click();
   await line(1).waitFor();if(name==='dashboard')assert.equal(await page.locator('.sd-soon').count(),0);
   // 2. The list: including network-disabled items, by category then name, and never a value turned into markup.
   assert.deepEqual(await names(),['Melocake','Plateau de fromage','Bûche <img src=x onerror=alert(1)>','Éclair café','Croissant','Coupé par le réseau','Mini-wrap']);
   assert.equal(await page.locator('[data-products-count]').textContent(),'7 sur 7 produits');
   assert.equal(await line(3).locator('img').count(),0);assert.equal(await line(1).locator('img').getAttribute('src'),'https://images.test/croissant.webp');
   assert.equal(await line(4).locator('[data-no-price]').textContent(),t.ws_products_no_price);
   // 3. Mandatory products can go offline only after confirmation. A network block stays visible.
   assert.equal(await on(6,'online'),'false');
   assert.equal(await on(7,'online'),'true');assert(await sw(7,'online').isDisabled());
   assert.equal(await line(7).locator('[data-network-off]').textContent(),t.ws_products_network_local_on);
   assert.equal(await line(1).locator('.ws-product-word').textContent(),t.ws_products_mandatory);
   page.once('dialog',d=>d.dismiss());await sw(1,'online').click();
   assert.equal(await on(1,'online'),'true');assert.deepEqual(state.writes,[]);
   page.once('dialog',d=>{assert.equal(d.message(),t.ws_products_confirm_mandatory.replace('{name}','Croissant'));return d.accept();});
   await sw(1,'online').click();await page.waitForFunction(text=>document.querySelector('[data-products-status]').textContent===text,t.ws_products_saved);
   assert.equal(await on(1,'online'),'false');
   await sw(1,'online').click();await page.waitForFunction(text=>document.querySelector('[data-products-status]').textContent===text,t.ws_products_saved);
   assert.deepEqual(state.writes,[{id:1,values:{webshop_active:false,confirm_mandatory:true}},{id:1,values:{webshop_active:true}}]);
   state.writes=[];
   assert.equal(await sw(3,'delivery').count(),0);assert.equal(await sw(6,'collect').count(),0);assert.equal(await sw(6,'delivery').isDisabled(),true);
   assert.equal(await sw(2,'online').getAttribute('aria-label'),'En ligne, Éclair café');
   // 4. Filters, category and search without accents.
   for(const [f,ids] of [['mandatory',2],['online',4],['offline',3],['delivery',3],['network',1],['all',7]]){await filter(f);assert.equal((await names()).length,ids,f);assert.equal(await page.locator('[data-products-filter][aria-pressed=true]').getAttribute('data-products-filter'),f);}
   await page.locator('[data-products-search]').fill('#6');assert.deepEqual(await names(),['Mini-wrap']);
   await page.locator('[data-products-search]').fill('ECLAIR');assert.deepEqual(await names(),['Éclair café']);assert.equal(await page.locator('[data-products-count]').textContent(),'1 sur 7 produits');
   await page.locator('[data-products-search]').fill('zzz');assert.equal(await page.locator('[data-products-empty]').isVisible(),true);await page.locator('[data-products-search]').fill('');
   await page.locator('[data-products-category]').selectOption('Pâtisserie');assert.equal((await names()).length,2);await page.locator('[data-products-category]').selectOption('');
   // 5. A switch saves at once, only its own value; with the keyboard too. The other choices stay when the product goes offline.
   await sw(2,'online').focus();await page.keyboard.press('Space');await page.waitForFunction(text=>document.querySelector('[data-products-status]').textContent===text,t.ws_products_saved);
   assert.deepEqual(state.writes,[{id:2,values:{webshop_active:false}}]);assert.equal(await on(2,'online'),'false');assert.equal(await on(2,'collect'),'true');assert.equal(await line(2).getAttribute('data-offline'),'');
   assert.equal(await sw(2,'online').evaluate(n=>n===document.activeElement),true);
   // 6. A refusal puts the switch back and says why on the row.
   for(const [code,text] of [[422,t.ws_products_refused],[403,t.ws_denied],[502,t.ws_products_failed],['down',t.ws_products_failed]]){
    state.fail=code;await sw(5,'online').click();await line(5).locator('[data-row-error]').waitFor();
    assert.equal(await line(5).locator('[data-row-error]').textContent(),text);assert.equal(await on(5,'online'),'false');assert.equal(await page.locator('[data-products-status]').textContent(),'');
   }
   await sw(5,'online').click();await page.waitForFunction(text=>document.querySelector('[data-products-status]').textContent===text,t.ws_products_saved);assert.equal(await on(5,'online'),'true');assert.equal(await line(5).locator('[data-row-error]').count(),0);
   // 7. A mandatory product keeps pickup or delivery.
   await sw(1,'collect').click();assert.equal(await sw(1,'delivery').isDisabled(),true);assert.equal(await sw(1,'delivery').getAttribute('title'),t.ws_products_keep_one);
   await sw(1,'collect').click();assert.equal(await sw(1,'delivery').isDisabled(),false);
   // 8. Two quick changes leave in order, none is lost.
   await page.waitForTimeout(100);state.writes.length=0;let release;state.hold=new Promise(r=>release=r);
   await sw(4,'collect').click();await sw(4,'delivery').click();await page.waitForTimeout(100);assert.equal(state.writes.length,1);assert.equal(await on(4,'delivery'),'false');
   release();state.hold=null;await page.waitForFunction(text=>document.querySelector('[data-products-status]').textContent===text,t.ws_products_saved);await page.waitForTimeout(100);
   assert.deepEqual(state.writes,[{id:4,values:{click_and_collect:false}},{id:4,values:{office_delivery:false}}]);assert.equal(await on(4,'collect'),'false');assert.equal(await on(4,'delivery'),'false');
   // 9. The page never moves sideways and the switches stay easy to touch.
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'overflow '+width);
   assert(await page.evaluate(()=>{const l=document.querySelector('[data-products-list]');return l.scrollWidth<=l.clientWidth+1;}),'list overflow '+width);
   assert(await page.evaluate(()=>[...document.querySelectorAll('[data-products-list] thead th,[data-ws-tab]')].every(n=>n.scrollWidth<=n.clientWidth+1)));
   assert.equal(await line(1).locator('.ws-product-word').isVisible(),true);
   const size=await sw(2,'online').boundingBox();assert(size.width>=44&&size.height>=44);
   if(process.env.SHOTS)await page.screenshot({path:`${process.env.SHOTS}/${name}-${width}.png`});
   assert.deepEqual(state.errors,[]);await page.close();
  }
  // 10. The address opens the tab; a list that does not arrive says so and can be asked again.
  {const {page,state}=await open(name,1440,{status:503,url:PAGES[name].at});await page.locator('[data-products-failed]').waitFor();
   state.status=200;await page.locator('[data-products-retry]').click();await page.locator('[data-product="2"]').waitFor();assert.equal(await page.locator('[data-products-failed]').isVisible(),false);
   if(name==='dashboard')assert.equal(new URL(page.url()).search,'?tab=produits');assert.deepEqual(state.errors,[]);await page.close();}
  console.log(`PASS ${name}: hidden until offered, list, filters, search, instant save, refusals, mandatory products, order of changes, keyboard, 1920/1024/390, address, retry`);
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
