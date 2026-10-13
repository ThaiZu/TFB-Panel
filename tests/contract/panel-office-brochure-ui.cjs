const {chromium}=require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
(async()=>{const browser=await chromium.launch({headless:true,args:['--no-sandbox']});try{
for(const width of [1440,390]){
 const page=await browser.newPage({viewport:{width,height:1000},acceptDownloads:true}),writes=[],errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 const office={id:18,name:'Biuro testowe',status:'active',offer_count:2,show_prices:1};
 const offers=[{id:5,name:'Oferta A',status:'active'},{id:6,name:'Oferta B',status:'draft'}];
 await page.route('**/*',async route=>{const req=route.request(),u=new URL(req.url());if(u.origin!=='https://panel.test')return route.abort();
 if(u.pathname==='/panel/offices')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-offices-fixture.html')});
 if(u.pathname==='/panel/offices/18/offers')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-office-offers-fixture.html').toString().replace('data-office="7"','data-office="18"')});
 if(u.pathname.startsWith('/panel/assets/')){const f=path.resolve(__dirname,'../../public',u.pathname.slice('/panel/'.length));return fs.existsSync(f)?route.fulfill({path:f}):route.abort();}
 if(u.pathname.endsWith('/brochure')){writes.push(req.postDataJSON());return route.fulfill({contentType:'application/pdf',body:fs.readFileSync('/tmp/office-brochure-preview.pdf')});}
 const data=u.pathname.endsWith('/options')?{products:[{id:1,name:'Bagietka',base_price:'10.00'}],companies:[]}:u.pathname==='/panel/ajax/offices'?{offices:[office]}:{office,offers};
 return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});});
 await page.goto('https://panel.test/panel/offices');assert.equal(await page.locator('a[href*="/document?"]').count(),0);assert.equal(await page.locator('a[href="/panel/offices/18/catalog"]').count(),1);await page.locator('[data-office-action=brochure]').click();
 assert.equal(await page.locator('[data-office-row] td').nth(4).innerText(),'2');
 assert.equal(await page.locator('[name=brochure_catalog]').isChecked(),true);assert.equal(await page.locator('[data-brochure-offers]').isVisible(),false);
 await page.locator('[name=brochure_offers]').check();assert.equal(await page.locator('[data-brochure-offer]:checked').count(),2);
 await page.locator('[data-brochure-offer][value="6"]').uncheck();await page.screenshot({path:`/tmp/office-brochure-modal-${width}.png`});
 const download=page.waitForEvent('download');await page.locator('#office-editor [data-submit]').click();await download;
 assert.deepEqual(writes[0],{catalog:true,offer_ids:[5],_csrf:'test-csrf'});
 await page.goto('https://panel.test/panel/offices/18/offers');await page.locator('[data-add-offer]').click();
 const search=page.locator('[data-product-search]');await search.fill('Bagietka');await search.blur();await search.click();await page.keyboard.type('Test');assert.equal(await search.inputValue(),'Test');
 await search.fill('');await page.locator('[data-selected]').check();const discount=page.locator('[data-discount]');await discount.fill('3.50');await discount.blur();await discount.click();await page.keyboard.type('2');assert.equal(await discount.inputValue(),'2');
 assert.deepEqual(errors,[]);console.log(`PASS ${width}: offer count, brochure selection/download/CSRF, search+discount select-on-focus`);await page.close();
}}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1);});
