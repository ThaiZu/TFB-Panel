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
 await page.setViewportSize({width:390,height:844});
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
 assert.deepEqual(errors,[]);
 console.log('PASS: Chromium map selection, product search, empty search, assignment payload/conflict retry state, XSS escaping and mobile width');
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1)});
