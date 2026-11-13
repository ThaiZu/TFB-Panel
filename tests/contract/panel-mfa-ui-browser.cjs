const fs=require('node:fs'),path=require('node:path');
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const dir=process.argv[2]||'/tmp/panel-mfa-ui';
const results=[];let checks=0;
function check(value,message){checks++;if(!value)throw new Error(message);}
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
 try {
 const page=await browser.newPage({viewport:{width:390,height:844}});let errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://ui.test/**',async route=>{
  const uri=new URL(route.request().url()).pathname;
  if(uri.startsWith('/fixtures/')){const file=path.join(dir,path.basename(uri));return route.fulfill({status:fs.existsSync(file)?200:404,contentType:'text/html',body:fs.existsSync(file)?fs.readFileSync(file):'Missing render fixture'});}
  const app=uri.startsWith('/admin/')?'TFB-Admin':'TFB-Panel';const relative=uri.replace(/^\/(admin|panel)/,'');const local=path.join('/workspace',app,'public',relative);
  if(fs.existsSync(local)&&fs.statSync(local).isFile())return route.fulfill({contentType:uri.endsWith('.css')?'text/css':uri.endsWith('.js')?'text/javascript':'application/octet-stream',body:fs.readFileSync(local)});
  return route.fulfill({status:204,body:''});
 });
 const run=async(name,f)=>{errors=[];try{await f();check(errors.length===0,'JavaScript errors: '+errors.join('; '));results.push({case:name,status:'PASS'});}catch(e){results.push({case:name,status:'FAIL',message:e.message,jsErrors:errors});await page.screenshot({path:path.join(dir,name.replace(/[^a-z0-9-]/gi,'-')+'.png'),fullPage:true});}};
 for(const lang of ['pl','en','fr','nl','it']){
  for(const kind of ['login','otp','otp-timer','otp-expired','new','edit'])await run(`panel-${lang}-${kind}`,async()=>{
   await page.goto(`https://ui.test/fixtures/panel-${lang}-${kind}.html`);
   for(const width of [320,390,768,1280]){await page.setViewportSize({width,height:844});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),`Horizontal overflow at ${width}`);}
   check(await page.locator('script').evaluateAll(nodes=>!nodes.some(n=>n.textContent.includes('Correct-password-2026'))),'Credentials reflected');
   if(kind==='login'){
    check(await page.locator('[name=phone]').getAttribute('autocomplete')==='username','Phone autofill metadata');
    check(await page.locator('[name=password]').getAttribute('type')==='password','Password hidden');check(await page.locator('form').evaluate(f=>!f.checkValidity()),'Blank login form blocked');
    check(await page.locator('[name=_csrf]').inputValue()==='fixture-csrf','Login CSRF present');
   }else if(kind.startsWith('otp')){
    check(await page.locator('[name=phone],[name=password]').count()===0,'OTP does not repeat credentials');
    await page.locator('[name=code]').fill('001234');check(await page.locator('[name=code]').inputValue()==='001234','Code preserves zeros');
    check(await page.locator('[name=code]').getAttribute('autocomplete')==='one-time-code','OTP autofill metadata');
    check(await page.locator('form').count()===3,'Confirm/resend/cancel forms present');
    check(await page.locator('form').evaluateAll(forms=>forms.every(f=>!!f.querySelector('[name=_csrf]'))),'CSRF on each OTP operation');
    if(kind==='otp') {check((await page.locator('[role=alert]').innerText()).trim().length>0,'Translated error visible');check(await page.locator('#pa-remaining').count()===0,'Optional deadline absent renders safely');}
    if(kind==='otp-timer'){const before=await page.locator('#pa-remaining').innerText();check(/^\d+:\d{2}$/.test(before),'Countdown initially displays remaining time');await page.waitForTimeout(1100);const after=await page.locator('#pa-remaining').innerText();check(/^\d+:\d{2}$/.test(after)&&after!==before,'Countdown updates while page stays open');}
    if(kind==='otp-expired'){check((await page.locator('#pa-remaining').innerText()).includes('Expired </script>'),'Expired message shown as text');check(await page.evaluate(()=>!window.expiredInjected),'Expired translation cannot break out of script');}
   }else{
    check(await page.locator('[name=login],[name=password]').count()===0,'Employee has no legacy credentials');
    check(await page.locator('#pin').getAttribute('type')==='password','PIN hidden');
    if(kind==='new'){
     await page.locator('#first_name').fill('Test');await page.locator('#surname').fill('Worker');await page.locator('#phone').fill('+32470123456');
     await page.locator('#pin').fill('0080');await page.locator('#create_btn').click();await page.waitForFunction(()=>window.calls.length===1,null,{timeout:3000});
     const data=await page.evaluate(()=>window.calls[0].data);check(data.pin==='0080','Create sends string PIN');check(!('login'in data)&&!('password'in data),'Create excludes legacy credentials');
    }else{
     check(await page.locator('#pin').inputValue()==='','Edit never reflects PIN');await page.locator('#save_btn').click();await page.waitForFunction(()=>window.calls.length===1,null,{timeout:3000});
     const data=await page.evaluate(()=>window.calls[0].data);check(!('pin'in data),'Blank edit preserves PIN');check(!('phone'in data),'Unchanged canonical phone preserved');check(!('login'in data)&&!('password'in data),'Edit excludes legacy credentials');
    }
   }
   check(await page.evaluate(()=>!window.shopInjected&&!window.nameInjected),'Hostile employee/shop records escaped');
  });
  await run(`admin-${lang}-access`,async()=>{
   await page.goto(`https://ui.test/fixtures/admin-${lang}-access.html`);
   for(const width of [320,390,768,1280]){await page.setViewportSize({width,height:844});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),`Horizontal overflow at ${width}`);}
   check(await page.locator('#pa-new-employee').isVisible(),'New employee fields visible by default');check(!await page.locator('#pa-new-employee').evaluate(n=>n.disabled),'New employee fields enabled');
   check(await page.locator('#pa-existing-pin-group').isHidden(),'Existing PIN hidden for new employee');
   check(await page.locator('#panel-access-form').evaluate(f=>!f.checkValidity()),'Blank account grant blocked');
   await page.locator('#pa-employee').selectOption('8');check(await page.locator('#pa-new-employee').isHidden()&&await page.locator('#pa-new-employee').evaluate(n=>n.disabled),'Existing employee disables new-employee fields');
   await page.locator('#pa-account').selectOption('10');check(await page.locator('#pa-passwords').isHidden()&&await page.locator('#pa-passwords').evaluate(n=>n.disabled),'Existing central account disables passwords');
   check(await page.locator('#panel-access-form').evaluate(f=>f.checkValidity()),'Reusing existing employee/account does not require disabled fields');
   let data=await page.locator('#panel-access-form').evaluate(f=>Object.fromEntries(new FormData(f)));check(!('employee[name]'in data)&&!('password'in data),'Reuse payload excludes new credentials/data');
   await page.locator('#pa-existing-pin').fill('0080');data=await page.locator('#panel-access-form').evaluate(f=>Object.fromEntries(new FormData(f)));check(data.pin==='0080','Existing employee PIN preserves zeros');
   await page.locator('#pa-employee').selectOption('');await page.locator('#pa-account').selectOption('');check(await page.locator('#pa-new-employee').isVisible()&&!await page.locator('#pa-new-employee').evaluate(n=>n.disabled),'Switch back enables employee fields');check(await page.locator('#pa-passwords').isVisible()&&!await page.locator('#pa-passwords').evaluate(n=>n.disabled),'Switch back enables passwords');
   const ops=await page.locator('form input[name=action]').evaluateAll(n=>n.map(x=>x.value));check(ops.includes('revoke')&&ops.includes('restore'),'Access revoke and restore available');
   check(await page.evaluate(()=>!window.shopInjected&&!window.ownerInjected&&!window.employeeInjected),'Hostile Admin records escaped');
   check(await page.locator('#pa-password').getAttribute('maxlength')==='72'&&await page.locator('#pa-confirm').getAttribute('maxlength')==='72','Grant controls align with password byte cap');
   check(await page.locator('#pa-password').inputValue()===''&&await page.locator('#pa-new-pin').inputValue()==='','Credentials never reflected');
  });
  for(const kind of ['empty','unavailable'])await run(`admin-${lang}-${kind}`,async()=>{
   await page.goto(`https://ui.test/fixtures/admin-${lang}-${kind}.html`);
   if(kind==='unavailable'){check(await page.locator('#panel-access-form').count()===0,'No grant form on unavailable backend');check((await page.locator('[role=alert]').allTextContents()).every(t=>t.trim().length>0),'Errors translated/fallback visible');}
   else check(await page.locator('#panel-access-form').count()===1,'Empty state allows new access');
  });
 }
 fs.writeFileSync(path.join(dir,'browser-results.json'),JSON.stringify({checks,results},null,2));console.log(JSON.stringify({checks,failed:results.filter(x=>x.status==='FAIL')},null,2));
 if(results.some(x=>x.status==='FAIL'))process.exitCode=1;
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
