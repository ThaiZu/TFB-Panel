// Real UI and Choices assets, mocked API. No database or mail operations.
const {chromium} = require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs = require('fs'), path = require('path');
const base = path.resolve(__dirname, '../..');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});let checks=0;
 const check=(ok,message)=>{if(!ok)throw Error(message);checks++;};
 for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:1000}});const errors=[],writes=[];page.on('pageerror',e=>errors.push(e.message));
  const office={id:13,id_shop:2,id_company_client:9,name:'Biuro główne',tax_number:'BE0123456789',contact_person:'Jan Test',contact_email:'jan@example.test',status:'active',billing_mode:'company',show_prices:true,assortment_mode:'custom',site_count:2,department_count:1,catalog_count:2,primary_postal_code:'1000',primary_city:'Bruxelles',segment:'corporate',payment_terms:'30 days',credit_limit:'1000.00',webshop_discount_percent:'10.00',free_shipping_terms:'From 250 EUR',delivery_window_start:'09:00',delivery_window_end:'10:00',delivery_days:[1,2],delivery_validation:'qr'};
  const detail={office,company:{id:9,name:'Firma testowa'},catalog:{product_ids:[1,2]},offers:[],members:[],staff:[],vouchers:[],departments:[{id:7,name:'Support',headcount:12,active:1}],contacts:[{id:8,name:'Jan Test',email:'jan@example.test',phone:'+32123456789',role:'contact',function:'Manager',active:1}],sites:[{id:10,name:'Budynek A',address:'Rue A 1',postal_code:'1000',city:'Bruxelles',country:'BE',route_id:4,access_minutes:30,is_default:1,notes:'Front desk'},{id:11,name:'Budynek B',address:'Rue B 2',postal_code:'2000',city:'Antwerpen',country:'BE',route_id:null,access_minutes:5,is_default:0}]};
  const options={companies:[{id:9,name:'Firma testowa',tax_number:office.tax_number}],clients:[],products:[],routes:[{id:4,name:'Trasa poranna',allowed_days:[1,3,5],cutoff_time:null}],vouchers:[]};
  await page.route('https://panel.test/**',async route=>{
   const url=new URL(route.request().url());
   if(url.pathname==='/panel/offices')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-offices-fixture.html')});
   if(url.pathname.startsWith('/panel/assets/')){const file=base+'/public/'+url.pathname.slice('/panel/'.length);return route.fulfill({contentType:file.endsWith('.css')?'text/css':file.endsWith('.js')?'application/javascript':'application/octet-stream',body:fs.readFileSync(file)});}
   let data=url.pathname.endsWith('/options')?options:url.pathname==='/panel/ajax/offices'?{offices:[office]}:detail;
   if(url.pathname.endsWith('/geo/autocomplete'))data={available:false,suggestions:[]};
   if(route.request().method()!=='GET'){writes.push({path:url.pathname,method:route.request().method(),body:route.request().postDataJSON()});data=detail;}
   return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data})});
  });
  await page.goto('https://panel.test/panel/offices');await page.locator('[data-office-row="13"]').waitFor();
  check(await page.locator('.office-overview-table th').count()===8,'Source table columns');
  check(await page.locator('[data-office-row="13"] .office-row-actions a[href="/panel/offices/13/catalog"]').count()===1,'Catalogue has dedicated route');
  check(!await page.locator('[data-office-workspace]').isVisible(),'No expanded legacy workspace by default');
  await page.screenshot({path:'/tmp/panel-offices-overview-'+width+'.png',fullPage:true});
  await page.locator('[data-office-action=edit][data-id="13"]').last().click();
  await page.locator('#office-editor.office-edit-modal').waitFor();
  check(await page.locator('.office-edit-section').count()===8,'All source edit sections');
  check(await page.locator('#office-editor [name=status]').count()===0,'Status is read-only');
  check(await page.locator('#office-editor [name=site_id] option').count()===3,'Only own two sites plus new site');
  check(await page.locator('[name=access_minutes]:checked').inputValue()==='30','Existing custom duration preserved');
  check(await page.locator('#office-editor [name=webshop_discount_percent]').count()===0 && (await page.locator('.office-edit-section').allTextContents()).join(' ').includes('From 250 EUR'),'Commercial profile is read-only and preserves text');
  check((await page.locator('[data-edit-route-inheritance]').textContent()).includes('Pon') && (await page.locator('[data-edit-route-inheritance]').textContent()).includes('Nie określono'),'Inherited route days and unknown cutoff honest');
  await page.locator('[name=name]').fill('Biuro zmienione');await page.locator('[name=contact_name]').fill('Anna Kontakt');await page.locator('[name=contact_email]').fill('anna@example.test');
  await page.locator('[name=address]').fill('Nowa 5');await page.locator('[name=postal_code]').fill('01-234');await page.locator('[name=city]').fill('Warszawa');await page.locator('[name=country]').fill('PL');
  await page.locator('#office-editor main').evaluate(el=>el.scrollTop=0);
  await page.screenshot({path:'/tmp/panel-office-edit-top-'+width+'.png'});
  await page.locator('[name=billing_mode][value=person]').check();
  await page.locator('[data-edit-settings]').last().scrollIntoViewIfNeeded();
  await page.screenshot({path:'/tmp/panel-office-edit-bottom-'+width+'.png'});
  check(await page.evaluate(()=>document.querySelector('#office-editor').scrollWidth<=document.querySelector('#office-editor').clientWidth+2),'Edit modal no horizontal overflow');
  await page.locator('[data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);
  check(writes.length===1&&writes[0].path==='/panel/ajax/offices/13/editor'&&writes[0].method==='PATCH','One atomic editor write');
  const payload=writes[0].body;check(payload.office.billing_mode==='person'&&payload.office.name==='Biuro zmienione','Office fields persisted');
  check(payload.site.id===10&&payload.site.access_minutes===30&&payload.site.postal_code==='01-234'&&payload.site.latitude===null,'Site context and duration kept; stale coordinates cleared');
  check(payload.contact.id===8&&payload.contact.email==='anna@example.test','Existing contact updated');
  check(!('logo_data_url' in payload.office)&&!('webshop_discount_percent' in payload.office),'Untouched logo and read-only commercial profile not overwritten');
  await page.locator('[data-office-action=settings][data-id="13"]').last().click();
  await page.locator('[data-edit-delivery]').waitFor();
  check(await page.locator('[data-settings] [name=delivery_window_start]').count()===0,'Delivery controls moved out of the inline settings form');
  await page.locator('[data-edit-delivery]').click();
  await page.locator('[name=delivery_site_id]').waitFor();
  check(await page.locator('[name=delivery_access_minutes]:checked').inputValue()==='30','Existing non-standard site duration is preserved');
  await page.locator('[name=delivery_site_id]').selectOption('11');
  check(await page.locator('[name=delivery_access_minutes]:checked').inputValue()==='5','Selected site loads its own service duration');
  await page.locator('[name=delivery_route_id]').selectOption('4');
  await page.locator('[name=delivery_access_minutes][value="10"]').check();
  await page.locator('[name=delivery_notes]').fill('Rear entrance');
  await page.locator('[data-submit]').click();await page.waitForFunction(()=>!document.querySelector('#office-editor').open);
  const deliveryWrites=writes.slice(1);check(deliveryWrites.length===2&&deliveryWrites[0].path==='/panel/ajax/offices/13/settings'&&deliveryWrites[0].method==='PUT'&&deliveryWrites[1].path==='/panel/ajax/offices/13/sites/11'&&deliveryWrites[1].method==='PATCH','Delivery modal uses existing office and site endpoints');
  check(deliveryWrites[0].body.delivery_days.join(',')==='1,2'&&deliveryWrites[1].body.route_id===4&&deliveryWrites[1].body.access_minutes===10&&deliveryWrites[1].body.notes==='Rear entrance','Delivery window, route, duration and notes are persisted in their canonical records');
  check(errors.length===0,'No browser errors '+errors.join(','));
  await page.close();
 }
 await browser.close();console.log('Office overview/edit: '+checks+' checks PASS');
})().catch(error=>{console.error(error);process.exit(1);});
