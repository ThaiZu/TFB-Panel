const {chromium}=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH || undefined,args:['--no-sandbox']});
 try{for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:1000},acceptDownloads:true}),writes=[],errors=[],historyReads=[];
  let failOnce=true;
  page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',async route=>{
   const req=route.request(),u=new URL(req.url());if(u.origin!=='https://panel.test')return route.abort();
   if(u.pathname==='/panel/offices')return route.fulfill({contentType:'text/html',body:fs.readFileSync(process.env.OFFICE_FIXTURE || '/tmp/panel-offices-fixture.html')});
   if(u.pathname.startsWith('/panel/assets/')){const file=path.resolve(__dirname,'../../public',u.pathname.slice('/panel/'.length));return fs.existsSync(file)?route.fulfill({path:file}):route.abort();}
   if(u.pathname.endsWith('/pdf')){historyReads.push(u.pathname);return route.fulfill({contentType:'application/pdf',body:Buffer.from('%PDF-1.7\noriginal saved bytes')});}
   if(u.pathname.endsWith('/print-batches')){historyReads.push(u.search);const old=u.searchParams.has('before');return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data:{batches:[{id:old?'9007199254740992':'9007199254740993',created_at:'2026-10-22 12:00:00',mode:'personalized',product_name:'Brownie <Fixture>',card_count:6,valid_to:'2026-11-21'}],next_before:old?null:'9007199254740993'}})});}
   if(/\/(cards|poster)$/.test(u.pathname)){
    writes.push({kind:u.pathname.split('/').pop(),...req.postDataJSON()});
    if(failOnce){failOnce=false;return route.fulfill({status:502,contentType:'application/json',body:JSON.stringify({success:false,reason:'print_failed'})});}
    return route.fulfill({contentType:'application/pdf',body:Buffer.from('%PDF-1.7\nfixture')});
   }
   const office={id:18,name:'Office <Fixture>',status:'active',show_prices:1,assortment_mode:'custom'};
   const data=u.pathname.endsWith('/options')?{products:[{id:1,name:'Brownie',base_price:'3.50'},{id:2,name:'Excluded product',base_price:'4.00'}],companies:[]}:u.pathname==='/panel/ajax/offices'?{offices:[office]}:{office,catalog:{product_ids:[1]},offers:[{id:5,name:'Lunch offer',status:'active'}]};
   return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});
  });
  await page.goto('https://panel.test/panel/offices');await page.locator('[data-office-action=cards]').click();await page.locator('[name=print_mode]').waitFor({state:'visible'});
  assert.match(await page.locator('#office-editor').innerText(),/Office <Fixture>/);
  await page.locator('[data-print-history]').click();await page.locator('[data-print-saved]').waitFor({state:'visible'});
  assert.match(await page.locator('[data-print-history-list]').innerText(),/Brownie <Fixture>/);
  await page.locator('[data-print-history-more]').click();await page.locator('[data-print-saved="9007199254740992"]').waitFor({state:'visible'});
  assert.equal(await page.locator('[data-print-saved]').count(),2);assert.ok(historyReads.includes('?before=9007199254740993'));
  const saved=page.waitForEvent('download');await page.locator('[data-print-saved="9007199254740993"]').click();await saved;
  assert.equal(writes.length,0);assert.ok(historyReads.includes('/panel/ajax/offices/18/print-batches/9007199254740993/pdf'));
  assert.equal(await page.locator('[name=print_product] option[value="2"]').count(),0);await page.locator('[name=print_product]').selectOption('1');
  await page.locator('[data-print-name]').fill('Camille Dupont');await page.locator('[data-print-add]').click();
  await page.locator('[data-print-name]').nth(1).fill('Alex Dupont');
  const codes=await page.locator('[data-print-code]').evaluateAll(inputs=>inputs.map(x=>x.value));assert.equal(new Set(codes).size,2);assert.ok(codes.every(c=>/^[A-Z0-9]{6}$/.test(c)));
  await page.locator('#office-editor [data-submit]').click();await page.locator('[data-modal-feedback][data-error=true]').waitFor();
  const download=page.waitForEvent('download');await page.locator('#office-editor [data-submit]').click();await download;
  assert.deepEqual(writes[0],writes[1]);assert.equal(writes[0]._csrf,'test-csrf');assert.equal(writes[0].cards[1].name,'Alex Dupont');
  await page.locator('[data-office-action=cards]').click();await page.locator('[name=print_mode]').selectOption('blank');await page.locator('[name=print_product]').selectOption('1');
  assert.equal(await page.locator('[data-print-name]').isDisabled(),true);
  await page.locator('[data-print-add]').click();const blankDownload=page.waitForEvent('download');await page.locator('#office-editor [data-submit]').click();await blankDownload;
  assert.equal(writes[2].mode,'blank');assert.ok(writes[2].cards.every(c=>c.name===''));
  await page.locator('[data-office-action=poster]').click();await page.locator('[name=print_offer]').selectOption('5');const posterDownload=page.waitForEvent('download');await page.locator('#office-editor [data-submit]').click();await posterDownload;assert.equal(writes[3].offer_id,5);
  assert.deepEqual(errors,[]);console.log(`PASS ${width}: personalized/blank cards, unique codes, stable retry, CSRF, poster offer, history pagination and saved PDF`);await page.close();
 }}finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
