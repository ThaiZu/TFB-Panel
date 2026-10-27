// Generate fixtures with TeamManagementRenderTest.php; pass their directory as argv[2].
const {chromium}=require('playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..');
const fixtures=path.resolve(process.argv[2] || '/tmp/team-fixtures');
(async()=>{const browser=await chromium.launch({executablePath:'/usr/bin/chromium',headless:true,args:['--no-sandbox']});try{
 const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[],writes=[];
 let response={status:409,body:{success:false,reason:'assignment_conflict'}};
 page.on('pageerror',e=>errors.push(e.message));
 await page.addInitScript(fs.readFileSync(root+'/public/assets/js/modules/api.js','utf8').replace(/export /g,'')+'\nwindow.api=api;');
 await page.route('http://team.test/**',async route=>{const p=new URL(route.request().url()).pathname;
  if(p.startsWith('/panel/assets/')){const file=path.join(root,'public',p.slice(7));return route.fulfill({contentType:file.endsWith('.js')?'text/javascript':file.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(file)});}
  if(p.startsWith('/panel/ajax/team/')){writes.push(route.request().postDataJSON());return route.fulfill({status:response.status,json:response.body});}
  return route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(fixtures,'team-responsibility.html'))});
 });
 await page.goto('http://team.test/panel/team/manage');
 await page.locator('#tm-detail .tm-detail-head').waitFor();
 assert.equal(await page.locator('.tm-person-row').count(),3);
 assert.match(await page.locator('#tm-detail').textContent(),/Anna Kowalska/);
 assert.equal(await page.evaluate(()=>window.bad),undefined);
 await page.locator('#tm-search').fill('tort');
 assert.equal(await page.locator('.tm-person-row:visible').count(),1);
 assert.match(await page.locator('#tm-detail').textContent(),/Ewa/);
 await page.locator('#tm-search').fill('not-found');
 assert.equal(await page.locator('#tm-no-results').isVisible(),true);
 assert.equal(await page.locator('#tm-edit-selected').isDisabled(),true);
 await page.locator('#tm-search').fill('');
 assert.match(await page.locator('#tm-detail').textContent(),/Ewa/,'Clearing an empty search restores employee details');
 await page.locator('.tm-person[data-person="13"]').click();
 await page.locator('#tm-edit-selected').click();
 await page.locator('#tm-assignment-modal.show').waitFor();
 await page.locator('#tm-assignment-options input[value="3"]').check();
 await page.locator('#tm-save').click();
 await page.waitForFunction(()=>document.getElementById('tm-assignment-error').textContent.length>0);
 assert.deepEqual(writes[0],{csrf:'fixture-token',workstation_ids:[3],expected_workstation_ids:[]});
 assert.equal(await page.locator('#tm-assignment-options input[value="3"]').isChecked(),true);
 assert.equal(await page.locator('#tm-save').isDisabled(),false);
 await page.locator('#tm-assignment-modal .btn-close').click();
 await page.locator('#tm-assignment-modal.show').waitFor({state:'hidden'});
 // A long team list must keep the selected person's details in view.
 await page.evaluate(()=>{
  const tbody=document.querySelector('.tm-matrix tbody'), first=tbody.querySelector('.tm-person-row');
  const selected=tbody.querySelector('.tm-person-row[data-person="13"]');
  for(let i=0;i<27;i++) tbody.insertBefore(first.cloneNode(true),selected);
 });
 await page.locator('.tm-person[data-person="13"]').click();
 const pinned=await page.locator('#tm-detail').boundingBox();
 assert.equal(await page.locator('#tm-detail').evaluate(el=>getComputedStyle(el).position),'sticky');
 assert.ok(pinned.y>=15 && pinned.y<=17,'Detail stays 16px from the viewport top');
 assert.match(await page.locator('#tm-detail').textContent(),/Piotr/);
 await page.evaluate(()=>{
  const filler=document.createElement('div');filler.style.height='1800px';
  document.querySelector('#tm-detail .fb-card-body').append(filler);
  document.getElementById('tm-detail').scrollTop=500;
 });
 assert.ok(await page.locator('#tm-detail').evaluate(el=>el.scrollTop)>0,'Tall detail has an accessible internal scrollbar');
 await page.locator('.tm-person[data-person="11"]').click();
 assert.equal(await page.locator('#tm-detail').evaluate(el=>el.scrollTop),0,'Changing person resets detail scroll');
 await page.setViewportSize({width:390,height:844});
 assert.equal(await page.locator('#tm-detail').evaluate(el=>getComputedStyle(el).position),'static','Stacked mobile card must not cover the matrix');
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
 const navPage=await browser.newPage();
 const navHtml=fs.readFileSync(path.join(fixtures,'team-sidebar.html'),'utf8');
 await navPage.route('http://team.test/**',route=>route.fulfill({contentType:'text/html',body:navHtml}));
 for(const [query,tab] of [['','responsibility'],['?tab=employees','employees'],['?tab=responsibility','responsibility'],['?tab=schedule','schedule']]){
  await navPage.goto('http://team.test/panel/team/manage'+query);
  await navPage.addScriptTag({path:root+'/public/assets/js/franchise-ui.js'});
  const active=navPage.locator('#sidebar a[aria-current="page"]');
  assert.equal(await active.count(),1);
  assert.equal(await active.getAttribute('href'),'/panel/team/manage?tab='+tab);
 }
 await navPage.close();
 assert.deepEqual(errors,[]);
 console.log('PASS: Chromium map interactions, sticky details with 30 employees, detail scrolling/reset, mobile layout and sidebar tab highlighting');
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1)});
