// No Stripe calls or business mutations: browser/network replies are synthetic fixtures.
const {chromium}=require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const base=path.resolve(__dirname,'../..'),t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/pl/webshop-payments.json'));
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try{for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:1000}}),calls=[],external=[],errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  let mode='migration',onboardingUrl='https://connect.stripe.com/setup/test-only',refreshFail=false,releaseOnboarding=null;
  const account=()=>({seller:{name:'Test seller <safe>',tax_number:'BE0123456789',country:'BE'},environment:'test',status:mode==='ready'?'ready':mode==='pending'?'pending':'not_started',account_id:['pending','ready'].includes(mode)?'acct_fixture':null,can_onboard:mode!=='migration',can_refresh:['pending','ready'].includes(mode),charges_enabled:mode==='ready',payouts_enabled:mode==='ready',requirements:mode==='pending'?['pending_verification']:[],...(mode==='migration'?{disabled_reason:'migration_required'}:{})});
  await page.route('**/*',async route=>{
   const request=route.request(),u=new URL(request.url());
   if(['https://connect.stripe.com','https://accounts.stripe.com'].includes(u.origin)){external.push(u.href);return route.fulfill({contentType:'text/html',body:'Mock Stripe onboarding'});}
   if(u.origin!=='https://panel.test'){external.push(u.href);return route.abort();}
   if(u.pathname==='/panel/webshop/payments')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-payments-fixture.html')});
   if(u.pathname.startsWith('/panel/ajax/webshop/payments/')){
    const action=u.pathname.split('/').pop();calls.push({action,method:request.method(),body:request.postDataJSON()});
    if(action==='onboarding')await new Promise(resolve=>{releaseOnboarding=resolve;});
    if(mode==='denied')return route.fulfill({status:403,json:{success:false,reason:'denied'}});
    if(action==='refresh'&&refreshFail)return route.fulfill({status:502,json:{success:false,reason:'failed'}});
    return route.fulfill({json:{success:true,data:action==='onboarding'?{url:onboardingUrl}:account()}});
   }
   if(u.pathname.startsWith('/panel/assets/')){const file=base+'/public/'+u.pathname.slice(7);if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
   return route.fulfill({status:404,body:'missing'});
  });
  const visit=async(query='')=>{await page.goto('https://panel.test/panel/webshop/payments'+query);await page.waitForFunction(text=>document.querySelector('[data-notice]').textContent!==text,t.wp_loading);};
  await visit();assert.equal(await page.locator('[data-notice]').textContent(),t.wp_migration_required);assert(await page.locator('[data-onboard]').isDisabled());
  mode='denied';await visit();assert.equal(await page.locator('[data-notice]').textContent(),t.wp_denied);assert(await page.locator('[data-onboard]').isDisabled());assert(await page.locator('[data-retry]').isVisible());
  mode='new';await visit();assert.equal(await page.locator('[data-value=seller]').textContent(),'Test seller <safe> · BE0123456789 · BE');
  await page.locator('[data-onboard]').click();assert(await page.locator('[data-confirm-error]').isVisible());assert.equal(calls.filter(c=>c.action==='onboarding').length,0);
  await page.locator('[data-confirm]').check();assert(await page.locator('[data-confirm-error]').isHidden());
  const connect=async()=>{
   const before=calls.filter(c=>c.action==='onboarding').length;
   releaseOnboarding=null;await page.locator('[data-onboard]').click();
   await page.waitForFunction(()=>document.querySelector('[data-onboard]').getAttribute('aria-busy')==='true');
   assert(await page.locator('[data-onboarding-progress]').isVisible());
   assert.equal(await page.locator('[data-onboarding-progress]').innerText(),t.wp_connecting);
   assert(await page.locator('[data-onboarding-progress] .spinner-border').isVisible());
   assert(await page.locator('[data-onboard]').isDisabled());assert(await page.locator('[data-refresh]').isDisabled());
   await page.locator('[data-onboard]').dispatchEvent('click');
   await page.waitForTimeout(150);
   assert.equal(calls.filter(c=>c.action==='onboarding').length,before+1,'Duplicate onboarding request');
   assert(releaseOnboarding);releaseOnboarding();
  };
  for(const bad of ['javascript:alert(1)','https://connect.stripe.com.evil.test/x','https://user:pass@connect.stripe.com/x']){
   onboardingUrl=bad;await connect();await page.waitForFunction(text=>document.querySelector('[data-notice]').textContent===text,t.wp_failed);assert.equal(page.url(),'https://panel.test/panel/webshop/payments');assert.equal(external.length,0);assert(await page.locator('[data-onboarding-progress]').isHidden());assert.equal(await page.locator('[data-onboard]').getAttribute('aria-busy'),'false');
  }
  assert.deepEqual(calls.find(c=>c.action==='onboarding').body,{confirm_seller:true,retry_confirmed:false,_csrf:'fixture-csrf'});
  onboardingUrl='https://connect.stripe.com/setup/test-only';await connect();await page.waitForURL(onboardingUrl);assert.deepEqual(external,[onboardingUrl]);
  await visit();await page.locator('[data-confirm]').check();onboardingUrl='https://accounts.stripe.com/connect/test-only';await connect();await page.waitForURL(onboardingUrl);assert.equal(external[1],onboardingUrl);
  mode='pending';await visit('?stripe=return');await page.waitForFunction(text=>document.querySelector('[data-value=status]').textContent===text,t.wp_status_pending);await page.waitForTimeout(50);
  assert.equal(calls.at(-1).action,'refresh');assert.deepEqual(calls.at(-1).body,{_csrf:'fixture-csrf'});assert.equal(await page.locator('[data-value=charges_enabled]').textContent(),t.wp_no);assert(await page.getByText(t.wp_scope,{exact:true}).isVisible());
  refreshFail=true;await page.locator('[data-refresh]').click();await page.waitForFunction(text=>document.querySelector('[data-notice]').textContent===text,t.wp_failed);assert(await page.locator('[data-onboard]').isDisabled());assert(await page.locator('[data-refresh]').isDisabled());
  refreshFail=false;await page.locator('[data-retry]').click();await page.waitForFunction(()=>!document.querySelector('[data-onboard]').disabled);
  mode='ready';await visit();assert.equal(await page.locator('[data-notice]').textContent(),t.wp_connected);assert(await page.getByText(t.wp_scope,{exact:true}).isVisible());assert.equal(await page.locator('[data-value=charges_enabled]').textContent(),t.wp_yes);
  assert.equal(errors.length,0,errors.join(';'));assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'Overflow');await page.close();
 }
 console.log('PASS 1440/390: migration/403, seller confirmation+CSRF, malicious redirect refused, mocked Stripe redirect, return refresh, stale controls locked on error, pending and ready do not enable checkout, no overflow/JS errors');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
