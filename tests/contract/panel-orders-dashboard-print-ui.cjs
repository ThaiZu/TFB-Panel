// The three printed lists on the orders screen of the shop dashboard: they follow the period and the channel on screen.
// Run OrderListPrintTest.php first. No request leaves this test.
const {chromium}=require(process.env.TFB_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'../..'),data=JSON.parse(fs.readFileSync('/tmp/panel-orders-dashboard-data.json','utf8'));
const LISTS=[['Clients','clients'],['Produits','products'],['Production','production']];
async function check(browser,width){
 const page=await browser.newPage({viewport:{width,height:900}}),errors=[];page.setDefaultTimeout(5000);page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://panel.test/**',route=>{
  const url=new URL(route.request().url()),p=url.pathname;
  if(p==='/panel/client-orders')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-orders-dashboard-fixture.html')});
  if(p.endsWith('/dashboard/commandes/jour'))return route.fulfill({json:{...data.jour,date:url.searchParams.get('date')}});
  if(p.endsWith('/dashboard/commandes/periode'))return route.fulfill({json:{...data.periode,du:url.searchParams.get('du'),au:url.searchParams.get('au')}});
  if(p.includes('/ajax/'))return route.fulfill({status:404,json:{error:'none'}});
  const file=path.join(base,'public',p.slice('/panel'.length));
  return p.startsWith('/panel/assets/')&&fs.existsSync(file)?route.fulfill({contentType:file.endsWith('.js')?'application/javascript':file.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(file)}):route.fulfill({status:404,body:''});
 });
 await page.goto('https://panel.test/panel/client-orders');await page.locator('.pco-table .pco-ligne').first().waitFor();
 const links=page.locator('.pco-imprimer a');
 const expects=async(from,to,channel,why)=>{
  const seen=await links.evaluateAll(L=>L.map(a=>{const u=new URL(a.href);return [a.textContent.trim(),u.pathname,Object.fromEntries(u.searchParams),a.target,a.rel];}));
  assert.deepEqual(seen,LISTS.map(([label,kind])=>[label,'/panel/client-orders/print/'+kind,{date_from:from,date_to:to,channel},'_blank','noopener']),why);
 };
 await expects('2026-09-09','2026-09-09','all','The day on screen');
 const boxes=await links.evaluateAll(L=>L.map(a=>{const r=a.getBoundingClientRect();return [Math.round(r.width),Math.round(r.height),Math.round(r.top)];}));
 assert.ok(boxes.every(([w,h,t])=>Math.abs(w-boxes[0][0])<=1&&h===boxes[0][1]&&t===boxes[0][2]),'Equal, on one line: '+JSON.stringify(boxes));
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No sideways scrolling');
 assert.deepEqual(await links.evaluateAll(L=>L.filter(a=>{const r=document.createRange(),b=a.getBoundingClientRect();r.selectNodeContents(a);const c=r.getBoundingClientRect();return c.left<b.left||c.right>b.right;}).map(a=>a.textContent)),[],'The words stay inside their button');
 assert.equal(await page.locator('.pco-imprimer').getAttribute('aria-label'),'Imprimer');
 for(const [value,channel] of [['webshop','webshop'],['comptoir','counter'],['bureau','office'],['','all']]){
  await page.locator('[data-act=canal][data-v="'+value+'"]').click();await expects('2026-09-09','2026-09-09',channel,'The channel on screen');
 }
 // The lists belong to the list: the routes and the preparation have their own documents.
 await page.locator('[data-act=canal][data-v=bureau]').click();
 await page.locator('[data-act=vue][data-v=tournees]').click();assert.equal(await links.count(),0);
 await page.locator('[data-act=vue][data-v=liste]').click();await expects('2026-09-09','2026-09-09','office','Back on the list, its channel');
 // The channel is only chosen for a day: a week or a month holds everything, like the screen.
 await page.locator('[data-act=per][data-v=semaine]').click();await page.locator('.pco-per-table').waitFor();await expects('2026-09-07','2026-09-13','all','The week');
 await page.locator('[data-act=per][data-v=mois]').click();await page.locator('.pco-cal').waitFor();
 assert.deepEqual(await page.locator('.pco-cal thead th').evaluateAll(L=>L.map(t=>getComputedStyle(t)).filter(s=>s.borderTopLeftRadius!=='0px'||s.borderTopRightRadius!=='0px').length),0,'The band of the days is square under the buttons');
 await expects('2026-09-01','2026-09-30','all','The month');
 await page.locator('[data-act=pas][data-pas="1"]').click();await links.first().waitFor();await expects('2026-10-01','2026-10-31','all','The next month');
 if(width>700){await page.locator('[data-act=vue][data-v=preparation]').click();assert.equal(await links.count(),0);}
 assert.deepEqual(errors,[]);await page.close();
 console.log('PASS '+width+': day, channel, week, month, other views');
}
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 try{await Promise.all([1920,1024,390,320].map(width=>check(browser,width)));}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
