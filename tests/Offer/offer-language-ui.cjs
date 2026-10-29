const {chromium}=require('playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
try{
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const root=path.resolve(__dirname,'../..');
 await page.route('http://panel.test/**',route=>{
  const pathname=new URL(route.request().url()).pathname;
  if(pathname.endsWith('offer-pdf-language.js'))return route.fulfill({contentType:'text/javascript',body:fs.readFileSync(path.join(root,'public/assets/js/offer-pdf-language.js'))});
  return route.fulfill({contentType:'text/html',body:fs.readFileSync(process.env.OFFER_PANEL_HTML,'utf8')});
 });
 await page.goto('http://panel.test/panel/client-offer/95');
 await page.addScriptTag({path:path.join(root,'public/assets/vendors/sweetalert2/sweetalert2.all.min.js')});
 await page.evaluate(()=>{window.downloads=[];window.downloadPdf=async(...args)=>window.downloads.push(args);});
 for(const lang of ['fr','nl','en','pl','it']){
  await page.evaluate(()=>{void downloadOfferPdf(95);});await page.waitForSelector('.swal2-select');
  assert.equal(await page.locator('.swal2-select option').count(),5);await page.selectOption('.swal2-select',lang);await page.click('.swal2-confirm');
  await page.waitForFunction(n=>window.downloads.length===n,1+['fr','nl','en','pl','it'].indexOf(lang));
  assert.deepEqual(await page.evaluate(()=>window.downloads.at(-1)),['/ajax/offers/95/document',{lang},'offer_95.pdf']);
  await page.waitForSelector('.swal2-container',{state:'hidden'});
 }
 await page.evaluate(()=>{void downloadOfferPdf(95);});await page.waitForSelector('.swal2-select');await page.click('.swal2-cancel');
 assert.equal(await page.evaluate(()=>window.downloads.length),5,'cancel does not download');
 // Exercise the actual legacy list download function with the same picker.
 const legacy=fs.readFileSync(path.join(root,'views/client/offer.view.php'),'utf8');
 let fn=legacy.match(/async function getOfferPDF\(idOffer\) \{[\s\S]*?\n                \}/)[0];
 const messages=JSON.parse(fs.readFileSync(path.join(root,'public/resources/lang/page/pl/client.json')));
 const config={title:messages.offer_pdf_language,help:messages.offer_pdf_language_help,download:messages.offer_pdf_download,cancel:messages.offer_pdf_cancel,language:'pl'};
 fn=fn.replace(/<\?= json_encode\([\s\S]*?\?>/,JSON.stringify(config));
 await page.addScriptTag({content:fn});await page.evaluate(()=>{void getOfferPDF(96);});await page.waitForSelector('.swal2-select');await page.selectOption('.swal2-select','fr');await page.click('.swal2-confirm');
 await page.waitForFunction(()=>window.downloads.length===6);assert.deepEqual(await page.evaluate(()=>window.downloads.at(-1)),['/ajax/offers/96/document',{lang:'fr'},'offer_96.pdf']);
 assert.deepEqual(errors,[]);console.log('PASS details and legacy list language picker: five locales, confirmed downloads and cancellation');
}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
