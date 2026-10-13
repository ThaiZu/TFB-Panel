// php panel/tests/contract/DeliveryHubRenderTest.php first. No external requests/business writes.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'/tmp/tfb-analysis-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
(async()=>{const browser=await chromium.launch({headless:true,args:['--no-sandbox']});try{
 const page=await browser.newPage({viewport:{width:1440,height:1050}}),errors=[],writes=[];
 const data=JSON.parse(fs.readFileSync('/tmp/delivery-hub-data.json','utf8'));
 const hub={schedules:[],closures:[],offices:[{id:18,name:'Biuro Centrum',status:'active',tax_number:'BE0123456789',id_company_client:2}],office_sites:[{id:1,office_id:18,delivery_site_id:1,name:'Centrum',address:'Rue Royale 10',route_ids:[1]}],departments:[{id:1,office_id:18,name:'Recepcja'}],members:[{client_id:3,id:3,name:'Anna',surname:'Testowa',email:'anna@example.test',phone:'123456789',active:1,office_ids:[18],office_names:['Biuro Centrum'],memberships:[{office_id:18,office_name:'Biuro Centrum',department_id:null}],department_names:[]}]};hub.clients=hub.members;
 page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
 await page.route('**/*',async r=>{const req=r.request(),u=new URL(req.url());
  if(u.hostname!=='panel.test')return r.fulfill({body:''});
  if(u.pathname==='/panel/client-orders/delivery-routes')return r.fulfill({path:'/tmp/delivery-hub.html',contentType:'text/html'});
  if(u.pathname.startsWith('/panel/assets/')){const f=path.resolve(__dirname,'../../public',u.pathname.slice('/panel/'.length));if(fs.existsSync(f)&&fs.statSync(f).isFile())return r.fulfill({path:f});}
  if(u.pathname==='/panel/ajax/client-orders/delivery-routes')return r.fulfill({json:{ok:true,data}});
  if(u.pathname.endsWith('/delivery-routes/hub'))return r.fulfill({json:{ok:true,data:hub}});
  if(u.pathname==='/panel/ajax/offices')return r.fulfill({json:{success:true,data:{offices:hub.offices}}});
  if(u.pathname.endsWith('/offices/options'))return r.fulfill({json:{success:true,data:{companies:[],products:[],clients:[]}}});
  if(req.method()==='POST'&&u.pathname.includes('/delivery-routes/')){
   const d=req.postDataJSON();assert.equal(req.headers()['x-csrf-token'],'fixture-csrf');writes.push({action:u.pathname.split('/').pop(),data:d});
   if(u.pathname.endsWith('/schedule-save'))hub.schedules=[{...d,id:1,version:1}];
   if(u.pathname.endsWith('/schedule-delete')){assert.equal(d.route_id,1);hub.schedules=[];}
   if(u.pathname.endsWith('/closure-save'))hub.closures=[{...d,id:1,version:1}];
   if(u.pathname.endsWith('/closure-delete'))hub.closures=[];
   return r.fulfill({json:{ok:true,data:{id:1}}});
  }
  return r.fulfill({json:{ok:true,success:true,data:[]}});
 });
 await page.goto('http://panel.test/panel/client-orders/delivery-routes?tab=toures');
 await page.waitForFunction(()=>document.querySelector('[data-hub-count=clients]').textContent==='1');
 assert.match(page.url(),/tab=tournees/);
 assert.equal(await page.locator('.dr-driver-app-card[aria-disabled=true]').count(),1);
 assert.equal(await page.locator('.dr-driver-app-card').isVisible(),true);
 assert.equal(await page.locator('.dr-tour-unassigned').isVisible(),true);
 assert.equal(await page.locator('.dr-tour-routes .dr-route-tile').count(),2);
 assert.equal(await page.locator('.dr-publish-disabled[disabled]').count(),1);
 await page.locator('#dr-timeline-tab').click();
 assert.equal(await page.locator('#dr-timeline').isVisible(),true);
 assert.equal(await page.locator('#dr-map-view').isHidden(),true);
 await page.locator('#dr-map-tab').click();
 assert.equal(await page.locator('#dr-map-view').isVisible(),true);
 const dialog=page.locator('#dr-hub-dialog'),submit=dialog.locator('button[type=submit]');
 await page.locator('#dr-schedule-new').click();await dialog.locator('[name=route_id]').selectOption('1');await dialog.locator('[name=start_time]').fill('08:00');await dialog.locator('[name=end_time]').fill('10:00');await dialog.locator('[name=cutoff_time]').fill('07:00');await dialog.locator('[name=capacity]').fill('20');await submit.click();await dialog.waitFor({state:'hidden'});
 await page.locator('#dr-schedule-list tbody tr').waitFor();await page.locator('#dr-schedule-list tbody tr button').last().click();await page.waitForFunction(()=>!document.querySelector('#dr-schedule-list tbody'));
 await page.locator('#dr-closure-new').click();await dialog.locator('[name=date]').fill('2026-12-25');await dialog.locator('[name=reason]').fill('Święto');await submit.click();await dialog.waitFor({state:'hidden'});await page.locator('#dr-closure-list tbody tr').waitFor();
 await page.locator('[data-hub-tab=sites]').click();assert(await page.locator('#dr-hub-sites').isVisible());assert((await page.locator('#dr-hub-sites-list').textContent()).includes('Biuro Centrum'));
 await page.locator('[data-hub-tab=offices]').click();assert(await page.locator('#offices-app').isVisible());await page.locator('[data-office-list] tbody tr').waitFor();assert((await page.locator('[data-office-list]').textContent()).includes('Biuro Centrum'));
 await page.locator('[data-hub-tab=clients]').click();assert((await page.locator('#dr-client-list').textContent()).includes('anna@example.test'));
 await page.locator('#dr-membership-new').click();await dialog.locator('[name=office_id]').selectOption('18');await dialog.locator('[name=department_id]').selectOption('1');await submit.click();await dialog.waitFor({state:'hidden'});assert(writes.some(w=>w.action==='membership'&&w.data.client_id===3&&w.data.department_id===1));
 await page.screenshot({path:'/tmp/delivery-hub-clients.png'});
 await page.setViewportSize({width:390,height:844});await page.locator('[data-hub-tab=sites]').click();await page.screenshot({path:'/tmp/delivery-hub-mobile.png'});
 assert.deepEqual(errors,[]);console.log('PASS: 4 hub panes; schedule create/delete; closure create; full offices table; client membership; desktop/mobile; no JS errors');
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1)});
