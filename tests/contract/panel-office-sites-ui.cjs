// Uses the rendered Twig fixture and real panel JS; API writes are mocked.
const {chromium}=require('playwright');
const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try{for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:1000}}),errors=[],writes=[];
  page.on('pageerror',e=>errors.push(e.message));
  const office={id:14,name:'Office A',status:'active',site_count:1,show_prices:1};
  const detail={office,sites:[{id:8,name:'First point',address:'Rue A 1',country:'BE',active:1,is_default:1,route_id:4,delivery_site_id:3}],contacts:[],departments:[]};
  const options={companies:[],products:[],clients:[],routes:[{id:4,name:'Morning route'}],delivery_sites:[{id:3,name:'First point',address:'Rue A 1'},{id:7,name:'Existing point',address:'Rue B 2'}]};
  let fail=false;
  await page.route('https://panel.test/**',async route=>{
   const req=route.request(),url=new URL(req.url());
   if(url.pathname==='/panel/offices')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-offices-fixture.html')});
   if(url.pathname.startsWith('/panel/assets/')){const file=base+'/public/'+url.pathname.slice('/panel/'.length);return route.fulfill({contentType:file.endsWith('.css')?'text/css':'application/javascript',body:fs.readFileSync(file)});}
   let data=url.pathname.endsWith('/options')?options:url.pathname==='/panel/ajax/offices'?{offices:[office]}:detail;
   if(req.method()!=='GET'){
    const body=req.postDataJSON();writes.push({path:url.pathname,method:req.method(),body});
    if(fail){fail=false;return route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({success:false,reason:'unavailable'})});}
    if(req.method()==='PATCH')detail.sites=detail.sites.map(s=>s.id===8?{...s,...body}:s);
    else detail.sites.push({id:9+detail.sites.length,...body,...(body.delivery_site_id?{address:'Rue B 2'}:{})});
    if(body.is_default)detail.sites.forEach(s=>{s.is_default=req.method()==='PATCH'?s.id===8:s===detail.sites.at(-1);});
    office.site_count=detail.sites.length;data={sites:detail.sites};
   }
   return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});
  });
  await page.goto('https://panel.test/panel/offices');
  await page.locator('[data-office-action=sites]').click();
  const modal=page.locator('#office-editor');await modal.locator('[data-sites-action=new]').waitFor();
  assert.equal(await modal.locator('[name=existing_delivery_site_id] option').count(),2,'already assigned point excluded');
  await modal.locator('[data-sites-action=edit]').click();
  assert.equal(await modal.locator('[name=address]').inputValue(),'Rue A 1');
  await modal.locator('[name=address]').fill('Updated street 5');
  await modal.locator('[name=postal_code]').fill('50-078');
  await modal.locator('[name=country]').fill('pl');
  fail=true;await modal.locator('[data-submit]').click();await modal.locator('[data-modal-feedback][data-error=true]').waitFor();
  assert.equal(await modal.locator('[name=address]').inputValue(),'Updated street 5','failed write keeps form');
  await modal.locator('[data-submit]').click();await modal.locator('[data-sites-result]').filter({hasText:'Punkt został zapisany.'}).waitFor();
  assert.equal(writes.at(-1).method,'PATCH');assert.equal(writes.at(-1).body.country,'PL');assert.equal(writes.at(-1).body.latitude,null);
  assert.match(await modal.innerText(),/Updated street 5/);
  await modal.locator('[data-sites-action=new]').click();
  for(const name of ['name','address','city','postal_code','country'])assert.equal(await modal.locator(`[name=${name}]`).inputValue(),'');
  await modal.locator('[name=name]').fill('New point');await modal.locator('[name=address]').fill('New street 10');await modal.locator('[name=route_id]').selectOption('4');await modal.locator('[name=is_default]').check();
  await modal.locator('[data-submit]').click();await modal.locator('[data-sites-result]').filter({hasText:'Punkt został zapisany.'}).waitFor();
  assert.equal(writes.at(-1).method,'POST');assert.equal(writes.at(-1).body.route_id,4);assert.equal(detail.sites.length,2);
  await modal.locator('[name=existing_delivery_site_id]').selectOption('7');await modal.locator('[data-sites-action=link]').click();
  await page.waitForFunction(()=>document.querySelectorAll('#office-editor tbody tr').length===3);
  assert.equal(writes.at(-1).body.delivery_site_id,7);assert.equal(await modal.locator('[name=existing_delivery_site_id] option[value="7"]').count(),0);
  assert.equal(await page.locator('[data-office-workspace]').count(),0);
  assert.deepEqual(errors,[]);
  await modal.locator('[data-close]').first().click();await page.locator('[data-office-action=sites]').filter({hasText:'3'}).waitFor();
  console.log(`PASS ${width}px: office points manager, edit, failed save/retry, empty new form, default/route, existing point link, count refresh.`);
  await page.close();
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
