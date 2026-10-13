const {chromium}=require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs=require('fs'),path=require('path');
const base=path.resolve(__dirname,'../..');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 let checks=0;const check=(ok,msg)=>{if(!ok)throw Error(msg);checks++;};
 for(const width of [1440,390]){
 const page=await browser.newPage({viewport:{width,height:1000}});const errors=[],writes=[];
 page.on('pageerror',e=>errors.push(e.message));
 const office={id:1,id_shop:2,id_company_client:9,name:'Biuro <bezpieczne>',tax_number:'PL1234567890',status:'active',billing_mode:'person',show_prices:true,conditions:'Warunki',contact_person:'Jan',contact_email:'jan@example.test'};
 const products=[{id:5,id_product:5,id_product_portion:null,name:'Bagietka',category_name:'Pieczywo',base_price:'10.00'},{id:5,id_product:5,id_product_portion:2,name:'Bagietka ½',category_name:'Pieczywo',base_price:'6.00'}];
 const opts={companies:[{id:9,name:'Firma',tax_number:'PL1234567890'}],products,clients:[{id:3,name:'Jan',surname:'Test',email:'jan@example.test'}],vouchers:[{id:4,code:'OFFICE10',name:'Voucher'}]};
 const detail={office,company:opts.companies[0],catalog:{product_ids:[5]},offers:[{id:2,name:'Oferta',billing_mode:'person',status:'draft',items:[{id_product:5,id_product_portion:null,discount_amount:'2.00'}]}],members:[{id:3,client_id:3,name:'Jan',surname:'Test',email:'jan@example.test'}],contacts:[],sites:[],departments:[],vouchers:[{id:4,code:'OFFICE10',status:'active',usage_count:0,usage_limit:10}]};
 await page.route('https://panel.test/**',async route=>{
 const url=new URL(route.request().url());
 if(url.pathname==='/panel/offices')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-offices-fixture.html','utf8')});
 if(url.pathname.startsWith('/panel/assets/')){const file=base+'/public/'+url.pathname.slice('/panel/'.length);return route.fulfill({contentType:file.endsWith('.css')?'text/css':file.endsWith('.js')?'application/javascript':'font/otf',body:fs.readFileSync(file)});}
 if(url.pathname.endsWith('/assets/js/offices.js'))return route.fulfill({contentType:'application/javascript',body:fs.readFileSync(base+'/public/assets/js/offices.js','utf8')});
 if(url.pathname.endsWith('/assets/css/offices.css'))return route.fulfill({contentType:'text/css',body:fs.readFileSync(base+'/public/assets/css/offices.css','utf8')});
 if(url.pathname.startsWith('/panel/ajax/offices')){
  let data;if(route.request().method()!=='GET'){writes.push({path:url.pathname,method:route.request().method(),data:route.request().postDataJSON()});data={id:10};}
  else if(url.pathname.endsWith('/options'))data=opts;else if(url.pathname==='/panel/ajax/offices')data=[office];else data=detail;
  return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});
 }
 return route.fulfill({status:404,body:'not found'});
 });
 await page.goto('https://panel.test/panel/offices');await page.locator('[data-office-action=settings]').click();await page.locator('[data-tab=offers]').waitFor();
 check(await page.locator('[data-office-detail] h2').textContent()==='Biuro <bezpieczne>','Escape office name');
 check(await page.locator('a[href="/panel/offices/1/catalog"]').count()>0,'Catalogue has dedicated page');
 await page.locator('[data-tab=offers]').click();await page.locator('[data-edit-offer]').click();
 check(await page.locator('[data-offer-row]').count()===2,'Offer shows portion variants');
 await page.screenshot({path:'/tmp/panel-office-offer-'+width+'.png'});
 await page.locator('[data-discount]').first().fill('3');check((await page.locator('[data-final]').first().textContent()).includes('7'),'Live discounted preview');
 await page.locator('#office-editor [data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);
 const itemWrite=writes.find(w=>w.path.endsWith('/products'));check(itemWrite.data.items[0].discount_amount==='3.00','Persist discount not fixed price');
 await page.locator('[data-tab=members]').click();await page.locator('[data-add-resource=members]').click();await page.locator('[name=client_id]').selectOption('3');await page.locator('#office-editor [data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);check(writes.at(-1).data.client_id===3,'Member chooses canonical client');
 await page.locator('[data-tab=vouchers]').click();check(await page.locator('[data-edit-resource=vouchers]').count()===0,'No fake voucher editor');check((await page.locator('[data-delete-resource=vouchers]').textContent()).includes('Wyłącz'),'Disable scoped voucher label');
 await page.locator('[data-add-resource=vouchers]').click();await page.locator('[name=voucher_id]').selectOption('4');await page.locator('#office-editor [data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);check(writes.at(-1).data.id_voucher_code===4,'Attach existing voucher');
 detail.offers[0].items.push({id_product:999,id_product_portion:null,discount_amount:'1.00'});
 await Promise.all([page.waitForResponse(r=>r.url().endsWith('/panel/ajax/offices/1')),page.locator('[data-refresh]').click()]);
 await page.locator('[data-tab=offers]').click();await page.locator('[data-edit-offer]').click();
 const beforeMissing=writes.length;page.once('dialog',dialog=>dialog.dismiss());await page.locator('#office-editor [data-submit]').click();
 check(await page.locator('#office-editor').evaluate(el=>el.open),'Declining unavailable product removal keeps editor open');
 check(writes.length===beforeMissing,'Declining removal does not mutate offer');
 await page.locator('#office-editor [data-close]').first().click();
 await page.locator('[data-new-office]').click();await page.locator('#office-editor .choices__inner').click();await page.locator('#office-editor .choices__list--dropdown [data-value="9"]').click();check(await page.locator('[name=tax_number]').inputValue()==='PL1234567890','NIP copies selected company');
 await page.locator('#office-editor [data-next]').click();await page.locator('[name=contact_name]').fill('Jan Test');await page.locator('[name=contact_email]').fill('contact@example.test');await page.locator('#office-editor [data-next]').click();await page.locator('[name=name]').fill('Nowe biuro');for(let i=0;i<4;i++)await page.locator('#office-editor [data-next]').click();
 check(await page.locator('[data-summary]').isVisible(),'Wizard summary');await page.locator('#office-editor [data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);
 const create=writes.find(w=>w.path==='/panel/ajax/offices/onboard'&&w.method==='POST');check(create.data.office.id_company_client===9,'Create with existing company');check(create.data._csrf==='test-csrf','CSRF forwarded');
 await page.screenshot({path:'/tmp/panel-offices-'+width+'.png',fullPage:true});
 check(errors.length===0,'No JS exceptions: '+errors.join(','));
 check(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+2),'No page horizontal overflow '+width);
 await page.close();
 }
 await browser.close();console.log(`Panel offices UI: ${checks} checks PASS`);
})().catch(e=>{console.error(e);process.exit(1)});
