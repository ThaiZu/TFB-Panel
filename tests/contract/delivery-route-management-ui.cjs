// First run: php panel/tests/contract/DeliveryRouteManagementRenderTest.php
// Real Twig/assets, isolated HTTP fixtures: no actual orders or Google calls.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE || '/tmp/tfb-analysis-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try {
  const page=await browser.newPage({viewport:{width:1440,height:1050}}),errors=[],writes=[],dialogs=[];
  const data=JSON.parse(fs.readFileSync('/tmp/delivery-route-management-data.json','utf8'));
  page.on('pageerror',e=>errors.push(e.message));page.on('dialog',async d=>{dialogs.push(d.message());await d.accept();});
  await page.route('**/*',async r=>{
   const req=r.request(),u=new URL(req.url());
   if(u.hostname!=='panel.test')return r.fulfill({body:'',contentType:'text/plain'});
   if(u.pathname==='/panel/client-orders/delivery-routes')return r.fulfill({path:'/tmp/delivery-route-management.html',contentType:'text/html'});
   if(u.pathname.startsWith('/panel/assets/')){const file=path.resolve(__dirname,'../../public',u.pathname.slice('/panel/'.length));if(fs.existsSync(file)&&fs.statSync(file).isFile())return r.fulfill({path:file});}
   if(u.pathname==='/panel/ajax/client-orders/delivery-routes')return r.fulfill({json:{ok:true,data}});
   if(u.pathname.startsWith('/panel/ajax/client-orders/delivery-routes/')&&req.method()==='POST'){
    const body=req.postDataJSON();assert.equal(req.headers()['x-csrf-token'],'fixture-csrf');writes.push({path:u.pathname,body});
    if(u.pathname.endsWith('/wizard')){const index=data.routes.findIndex(x=>x.id===body.route.id);data.routes[index]={...data.routes[index],...body.route,site_ids:body.sites.map(x=>x.id)};}
    if(u.pathname.endsWith('/site')){const index=data.sites.findIndex(x=>x.id===body.id);data.sites[index]={...data.sites[index],...body};}
    if(u.pathname.endsWith('/site-delete')){data.sites.find(x=>x.id===body.id).active=0;}
    return r.fulfill({json:{ok:true,data:{id:body.id||body.route?.id||1}}});
   }
   return r.fulfill({json:{ok:true,success:true,data:u.pathname.includes('/geo/')?{suggestions:[]}:[]}});
  });
  await page.goto('http://panel.test/panel/client-orders/delivery-routes');
  await page.locator('#dr-routes .dr-route-card').first().waitFor();
  const close=async()=>{await page.locator('#dr-modal .btn-close').click();await page.locator('#dr-modal').waitFor({state:'hidden'});};
  await page.locator('#dr-map-size').fill('700');
  await page.locator('#dr-map-size').dispatchEvent('input');
  assert.equal(await page.locator('#dr-map').evaluate(el=>el.style.height),'700px');
  // Shared point: adding to the second route must not ask to move it.
  await page.locator('#dr-routes .dr-route-card').filter({hasText:'Trasa druga'}).click();
  await page.locator('#dr-selected button').filter({hasText:'Edytuj'}).first().click();
  await page.locator('#dr-fields select[name=existing_site]').selectOption('1');
  await page.locator('#dr-fields .alert-warning').filter({hasText:'Ten punkt jest już dodany do innej trasy'}).waitFor();
  assert.equal(dialogs.length,0);
  await page.locator('#dr-save').click();await page.locator('#dr-modal').waitFor({state:'hidden'});
  const saved= writes.find(x=>x.path.endsWith('/wizard')).body;
  assert(saved.sites.some(x=>x.id===1));assert(saved.sites.every(x=>!x.move_from_route_id));assert(data.routes[0].site_ids.includes(1));
  // Dedicated point manager: edit and archive.
  await page.locator('#dr-site-manage').click();
  await page.locator('.dr-site-manager-row').filter({hasText:'Biuro Centrum'}).getByRole('button',{name:'Edytuj',exact:true}).click();
  await page.locator('#dr-fields input[name=name]').fill('Biuro Centrum poprawione');
  await page.locator('#dr-save').click();await page.locator('#dr-modal').waitFor({state:'hidden'});
  assert(writes.some(x=>x.path.endsWith('/site')&&x.body.name==='Biuro Centrum poprawione'));
  await page.locator('#dr-site-manage').click();
  await page.locator('.dr-site-manager-row').filter({hasText:'Punkt do usunięcia'}).getByRole('button',{name:'Usuń punkt',exact:true}).click();
  await page.waitForFunction(()=>!document.querySelector('#dr-fields').textContent.includes('Punkt do usunięcia'));
  assert(writes.some(x=>x.path.endsWith('/site-delete')&&x.body.id===3));await close();
  // Search, office-only filter, identifiable client and eligible point.
  await page.locator('#dr-assign').click();
  await page.locator('#dr-fields input[name=search_orders]').fill('Anna');
  assert.equal(await page.locator('#dr-fields select[name=order] option').count(),2);
  await page.locator('#dr-fields input[name=search_orders]').fill('');
  await page.locator('#dr-fields .dr-filter input').check();
  assert.equal(await page.locator('#dr-fields select[name=order] option').count(),2);
  await page.locator('#dr-fields select[name=order]').selectOption('17');
  assert((await page.locator('.dr-order-details').textContent()).includes('anna@example.test'));
  assert((await page.locator('.dr-order-details').textContent()).includes('Recepcja, parter'));
  await page.locator('#dr-fields select[name=title]').selectOption('1');
  assert.deepEqual(await page.locator('#dr-fields select[name=sites] option').evaluateAll(nodes=>nodes.map(n=>n.value)),['0','1']);
  await page.locator('#dr-fields select[name=sites]').selectOption('1');
  await page.locator('#dr-save').click();await page.locator('#dr-modal').waitFor({state:'hidden'});
  assert(writes.some(x=>x.path.endsWith('/assignment')&&Number(x.body.id_order)===17&&Number(x.body.site_id)===1));
  await page.setViewportSize({width:390,height:844});await page.locator('#dr-site-manage').click();
  await page.locator('#dr-modal.show').waitFor();await page.waitForTimeout(350);assert(await page.locator('.dr-site-manager-row').first().isVisible());await page.screenshot({path:'/tmp/delivery-route-management-mobile.png'});await close();
  assert.deepEqual(errors,[]);
  console.log('PASS: shared site without moving; manager edit/archive; map resize; order search, office filter/details/eligible assignment; mobile; no JS errors');
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
