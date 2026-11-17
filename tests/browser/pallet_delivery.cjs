// Run with the existing Playwright installation and PHP executable (PHP_BIN if needed).
const {chromium}=require('playwright');
const {execFileSync}=require('node:child_process');
const path=require('node:path');
const assert=require('node:assert/strict');
const php=process.env.PHP_BIN||'php';
const fixture=path.join(__dirname,'../fixtures/pallet_delivery.php');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||undefined,args:['--no-sandbox']});
 try {
  const page=await browser.newPage(); const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  async function render(mode) {
   await page.goto('about:blank');
   await page.evaluate(()=>{
    window.Swal={fire:()=>Promise.resolve({isConfirmed:false}),close:()=>{}};
    window.api=async(url,options)=>{window.__receipt={url,...options};return {success:false,description:'TEST_CAPTURE'};};
    window.showSnack=()=>{};
   });
   await page.setContent(execFileSync(php,[fixture,mode],{encoding:'utf8'}),{waitUntil:'load'});
  }
  await render('normal');
  assert.equal(await page.locator('#pallet-preview option').count(),4);
  assert.equal(await page.locator('#pallet-preview-count').innerText(),'4/4');
  assert.equal(await page.locator('#grand-total').innerText(),'35,00');
  await page.selectOption('#pallet-preview','123');
  assert.equal(await page.locator('#delivery-table tbody tr:not([hidden])').count(),2);
  assert.equal(await page.locator('#pallet-preview-count').innerText(),'2/4');
  assert.equal(await page.locator('#grand-total').innerText(),'35,00','Total always covers the entire order');
  await page.getByRole('button',{name:'Przyjmij całe zamówienie',exact:true}).click();
  const request=await page.evaluate(()=>window.__receipt);
  assert.equal(request.url,'/ajax/material-orders/7/delivery');
  assert.equal(request.data.shipment_revision,3);
  assert.equal(request.data.materials.length,4,'Hidden pallets must remain in the receipt');
  assert.deepEqual(request.data.materials.map(x=>x.line_key),['0','1','2','3']);
  assert.equal(request.data.materials[1].pack_price,0,'Gift survives filtering and submission');
  assert.equal(request.data.materials[2].delivered_pack_qty,3,'Hidden pallet quantity is preserved');
  assert.ok(!('pallet_id' in request.data),'No partial-pallet receipt command exists');
  await page.selectOption('#pallet-preview','_unassigned');
  assert.equal(await page.locator('#delivery-table tbody tr:not([hidden])').count(),1);
  await page.selectOption('#pallet-preview','');
  assert.equal(await page.locator('#delivery-table tbody tr:not([hidden])').count(),4);
  await render('legacy');
  assert.match(await page.locator('#pallet-preview-notice').innerText(),/całe zamówienie/);
  assert.match(await page.locator('body').innerText(),/Dostawca nie przekazał numerów palet/);
  await page.getByRole('button',{name:'Przyjmij całe zamówienie',exact:true}).click();
  assert.equal((await page.evaluate(()=>window.__receipt)).data.materials.length,4);
  assert.equal((await page.evaluate(()=>window.__receipt)).data.shipment_revision,0);
  await render('hostile');
  assert.equal(await page.locator('img[data-attack]').count(),0,'Pallet values are escaped in labels and attributes');
  assert.equal(await page.evaluate(()=>window.__xss),undefined);
  assert.deepEqual(errors,[]);
  console.log('PASS: pallet preview, unassigned/legacy rows, escaping and whole-order receipt including hidden pallets');
 } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
