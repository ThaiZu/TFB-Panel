// Actual B2B drawer handlers; isolated API, no customer data writes.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const source=fs.readFileSync(require('node:path').join(__dirname,'../../views/b2b/clients/index.twig'),'utf8');
const edit=source.slice(source.indexOf('function openInfoEdit(client)'),source.indexOf('async function loadViesIntoEdit()'));
const start=source.indexOf("document.getElementById('cl-info-save-btn').addEventListener");
const save=source.slice(start,source.indexOf("document.getElementById('cl-info-edit-cancel-btn').addEventListener",start));
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||undefined,headless:true,args:['--no-sandbox']});
 try{
  const page=await browser.newPage();const errors=[];page.on('pageerror',error=>errors.push(error.message));
  await page.setContent('<div id="cl-info-slider-body"></div><div id="cl-info-feedback"></div><div id="cl-info-slider-name"></div><button id="cl-info-save-btn">Save</button>');
  await page.addScriptTag({content:`
   const T=new Proxy({save_error:'Save failed'},{get:(obj,key)=>obj[key]||String(key)});
   let infoEditState,infoViesData,infoSliderMode,infoSliderId=42;
   let allClients=[{id:42,can_deferral:0,phone:null,email:'test@example.invalid',personal_discount_percent:0}];
   const VIES_FIELDS=[],writes=[];
   let response={success:true};
   function escHtml(s){return String(s??'').replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;');}
   function _setInfoFooter(){} function renderInfoView(){} function updateIncompleteBanner(){} function renderTable(){}
   async function api(path,options){writes.push({path,...options});return response;}
   ${edit}\n${save}
   openInfoEdit(allClients[0]);
  `});
  const toggle=page.locator('label').filter({has:page.locator('#cl-edit-can-deferral')});
  for(const expected of [1,0]){
   await toggle.click();await page.locator('#cl-info-save-btn').click();
   const payload=await page.evaluate(()=>writes.at(-1).data);
   assert.deepEqual(payload,{can_deferral:expected},'Only the changed deferral flag is sent');
   await page.evaluate(()=>openInfoEdit(allClients[0]));
   assert.equal(await page.locator('#cl-edit-can-deferral').isChecked(),!!expected);
  }
  await page.locator('#cl-info-save-btn').click();
  assert.equal(await page.evaluate(()=>writes.length),2,'Unchanged form does not send an empty PATCH');
  await page.evaluate(()=>{response={success:false,message:'',description:'INVALID_PHONE_NUMBER',code:422};openInfoEdit(allClients[0]);});
  await page.locator('#cl-edit-phone').fill('invalid');await page.locator('#cl-info-save-btn').click();
  assert.equal(await page.locator('#cl-info-feedback').textContent(),'INVALID_PHONE_NUMBER','Validation errors must remain visible');
  assert.deepEqual(await page.evaluate(()=>writes.at(-1).data),{phone:'invalid'});
  assert.equal(await page.locator('#cl-info-save-btn').isDisabled(),false);
  assert.deepEqual(errors,[]);
  console.log('PASS: B2B deferral enable/disable with missing phone, changed-only PATCH, reopening, no-op save and visible validation errors');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
