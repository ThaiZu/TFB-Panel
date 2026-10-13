// Real rendered Twig and JavaScript; isolated HTTP fixtures, no business writes.
const {chromium}=require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try{
  const page=await browser.newPage();let removed=false,confirmed=false;const writes=[],errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  page.on('dialog',d=>confirmed?d.accept():d.dismiss());
  await page.route('**/*',async route=>{
   const req=route.request(),url=new URL(req.url());
   if(url.origin!=='https://panel.test')return route.abort();
   if(url.pathname==='/panel/offices/7/offers')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-office-offers-fixture.html')});
   if(url.pathname.startsWith('/panel/assets/')){
    const file=path.resolve(__dirname,'../../public',url.pathname.slice('/panel/'.length));
    return fs.existsSync(file)?route.fulfill({path:file}):route.abort();
   }
   let data={};
   if(req.method()==='DELETE'){
    const body=req.postDataJSON();writes.push(body);
    assert.equal(body._csrf,'test-csrf');assert.equal(req.headers()['content-type'],'application/json');
    assert.equal(url.pathname,'/panel/ajax/offices/7/offers/3');removed=true;data={success:true};
   }else if(url.pathname.endsWith('/options'))data={products:[]};
   else data={office:{id:7,name:'Test office'},offers:removed?[]:[{id:3,name:'Test offer',billing_mode:'person',status:'active',items:[]}]};
   return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});
  });
  await page.goto('https://panel.test/panel/offices/7/offers');
  await page.locator('[data-delete="3"]').click();assert.equal(writes.length,0);
  confirmed=true;await page.locator('[data-delete="3"]').click();
  await page.locator('[data-delete="3"]').waitFor({state:'detached'});
  assert.equal(writes.length,1);assert.deepEqual(errors,[]);
  await page.waitForFunction(()=>document.querySelector('[data-feedback]').textContent.includes('usuni'));
  console.log('PASS: cancel preserves offer; confirmed DELETE carries JSON/CSRF; list refreshed; success message.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
