// Run PanelWebshopSettingsRenderTest.php first to generate the HTML fixture.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..');
const fixture=process.env.TFB_SETTINGS_FIXTURE||'/tmp/panel-webshop-settings-fixture.html';
const t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/pl/webshop-settings.json','utf8'));
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 try{for(const width of [1440,390])for(const choices of [false,true]){
  const page=await browser.newPage({viewport:{width,height:1000}}),errors=[],writes=[];
  page.on('pageerror',e=>errors.push(e.message));
  const cutoffs={products:[{id:101,name:'Roll'}],categories:[{id:10,name:'Bread'}],category_groups:[{id:50,name:'Bakery <img src=x onerror=alert(1)>'}],slots:[{id:1,label:'08:00–10:00'},{id:2,label:'14:00–16:00'}],restrictions:[{id:7,product_id:101,product_name:'Roll',cutoff_time:'12:00',minimum_slot_id:1,minimum_slot_label:'08:00–10:00'}]};
  const data={settings:{timezone:'Europe/Brussels'},slots:[],exceptions:[],pickup_cutoffs:cutoffs};
  for(const mode of ['collect','delivery'])Object.assign(data.settings,{[mode+'_enabled']:0,[mode+'_open_days']:[],[mode+'_lead_hours']:0,[mode+'_capacity_per_slot']:10,[mode+'_slot_duration_min']:60});
  let failWrite=false;
  await page.route('https://panel.test/**',route=>{
   const request=route.request(),url=new URL(request.url()),p=url.pathname,method=request.method();
   if(p==='/panel/webshop/settings'){
    let html=fs.readFileSync(fixture,'utf8');
    if(choices)html=html.replace('<script src="/panel/assets/js/webshop-settings.js', '<script src="/panel/assets/vendors/choices.js/choices.js"></script><script src="/panel/assets/js/webshop-settings.js');
    return route.fulfill({contentType:'text/html',body:html});
   }
   if(p==='/panel/ajax/webshop/settings')return route.fulfill({json:{success:true,data}});
   if(p==='/panel/ajax/webshop/weekday-discounts')return route.fulfill({json:{success:true,data:{discounts:[]}}});
   if(p==='/panel/ajax/webshop/mail-settings')return route.fulfill({json:{success:true,data:{}}});
   if(p.startsWith('/panel/ajax/webshop/pickup-cutoffs')){
    if(method==='GET')return route.fulfill({json:{success:true,data:cutoffs}});
    const body=request.postDataJSON();writes.push({method,body});
    assert.equal(body._csrf,'fixture-csrf');
    if(failWrite){failWrite=false;return route.fulfill({status:422,json:{success:false,reason:'PICKUP_RESTRICTION_EXISTS'}});}
    const id=Number(p.split('/').at(-1));
    if(method==='DELETE')cutoffs.restrictions=cutoffs.restrictions.filter(row=>row.id!==id);
    else{
     const type=['product','category','category_group'].find(type=>body[type+'_id']!=null),key=type==='product'?'products':type==='category'?'categories':'category_groups';
     assert(type);assert.equal(['product','category','category_group'].filter(type=>body[type+'_id']!=null).length,1);
     const target=cutoffs[key].find(row=>row.id===body[type+'_id']);
     const row={id:method==='POST'?8:id,target_type:type,target_id:target.id,target_name:target.name,cutoff_time:body.cutoff_time,minimum_slot_id:body.minimum_slot_id,minimum_slot_label:cutoffs.slots.find(slot=>slot.id===body.minimum_slot_id).label};
     cutoffs.restrictions=[...cutoffs.restrictions.filter(old=>old.id!==row.id),row];
    }
    return route.fulfill({json:{success:true,data:{deleted:true}}});
   }
   if(p.startsWith('/panel/assets/')){
    const file=path.join(base,'public',p.slice('/panel/'.length));
    if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});
   }
   return route.fulfill({status:404,body:'missing'});
  });
  await page.goto('https://panel.test/panel/webshop/settings');
  const section=page.locator('[data-section="pickup-cutoffs"]'),rows=section.locator('tbody tr');
  await page.locator('a[href="#ws-pickup-cutoffs"]').click();
  await rows.first().waitFor();
  assert((await rows.first().textContent()).includes('Roll'));
  await rows.first().getByRole('button',{name:t.ws_edit,exact:true}).click();
  assert.equal(await section.locator('[data-cutoff-type]').inputValue(),'product');
  assert.equal(await section.locator('[data-cutoff-product]').inputValue(),'101');
  await section.locator('[data-cutoff-cancel]').click();
  await section.locator('[data-cutoff-type]').selectOption('category');
  const selectTarget=async id=>{
   if(choices){await section.locator('.choices').click();await section.locator('.choices__list--dropdown [data-choice][data-value="'+id+'"]').click();}
   else await section.locator('[data-cutoff-product]').selectOption(String(id));
  };
  await selectTarget(10);
  await section.locator('[data-cutoff-time]').fill('13:00');
  await section.locator('[data-cutoff-slot]').selectOption('2');
  await section.locator('[data-cutoff-save]').click();
  await page.waitForFunction(()=>document.querySelectorAll('[data-pickup-cutoffs] tr').length===2);
  assert.equal(writes.at(-1).body.category_id,10);
  let targetRow=rows.filter({hasText:'Bread'});
  await targetRow.getByRole('button',{name:t.ws_edit,exact:true}).click();
  await section.locator('[data-cutoff-type]').selectOption('category_group');
  await selectTarget(50);
  await section.locator('[data-cutoff-save]').click();
  await page.waitForFunction(()=>document.querySelector('[data-pickup-cutoffs]').textContent.includes('Bakery'));
  assert.equal(writes.at(-1).method,'PUT');assert.equal(writes.at(-1).body.category_group_id,50);
  assert.equal(await section.locator('img').count(),0);
  targetRow=rows.filter({hasText:'Bakery'});
  await targetRow.getByRole('button',{name:t.ws_edit,exact:true}).click();
  failWrite=true;
  await section.locator('[data-cutoff-save]').click();
  await page.waitForFunction(text=>document.querySelector('[data-cutoff-notice]').textContent===text,t.ws_PICKUP_RESTRICTION_EXISTS);
  assert.equal(await section.locator('[data-cutoff-type]').inputValue(),'category_group');
  assert.equal(await section.locator('[data-cutoff-product]').inputValue(),'50');
  await section.locator('[data-cutoff-cancel]').click();
  page.once('dialog',dialog=>dialog.accept());
  await targetRow.getByRole('button',{name:t.ws_remove,exact:true}).click();
  await page.waitForFunction(()=>document.querySelectorAll('[data-pickup-cutoffs] tr').length===1);
  assert.equal(writes.at(-1).method,'DELETE');
  assert.deepEqual(errors,[]);
  assert(await section.evaluate(node=>node.scrollWidth<=node.clientWidth+2));
  console.log(`PASS ${width}, Choices=${choices}: legacy product, category create, group edit, validation recovery, delete, safe labels, no overflow`);
  await page.close();
 }}finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
