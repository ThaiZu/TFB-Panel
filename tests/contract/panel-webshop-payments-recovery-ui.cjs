// Recovery UI against synthetic replies only: no account creations or provider network calls.
const {chromium}=require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const base=path.resolve(__dirname,'../..'),t=JSON.parse(fs.readFileSync(base+'/public/resources/lang/page/pl/webshop-payments.json'));
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try{for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:1000}}),calls=[],errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.addInitScript(()=>Object.defineProperty(navigator,'clipboard',{value:{writeText:async()=>{throw Error('denied');}},configurable:true}));
  let state,statusFails=false,onboardingError='stripe_creation_reconciliation_required',afterOnboarding=null;
  const fixture=(kind='setup',environment='live',reference='stripe-attempt-123')=>({shop_id:2,environment,seller:{name:'Fixture seller',tax_number:'BE0123456789',country:'BE'},status:'not_started',account_id:null,can_onboard:['rejected'].includes(kind),can_refresh:false,charges_enabled:false,payouts_enabled:false,checkout_enabled:false,recovery:{kind,reference,reason:'stripe_platform_setup_required'},secret:'sk_live_DO_NOT_COPY',creation_payload:{email:'private@example.test'},url:'https://secret.example.test/link'});
  state=fixture();
  await page.route('**/*',route=>{
   const req=route.request(),u=new URL(req.url());
   if(u.origin!=='https://panel.test')throw Error('Unexpected external request '+u.origin);
   if(u.pathname==='/panel/webshop/payments')return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-webshop-payments-fixture.html')});
   if(u.pathname.startsWith('/panel/ajax/webshop/payments/')){
    const action=u.pathname.split('/').pop();calls.push({action,method:req.method(),body:req.postDataJSON()});
    if(action==='onboarding'){if(afterOnboarding)afterOnboarding();return route.fulfill({status:409,json:{success:false,reason:onboardingError}});}
    if(statusFails)return route.fulfill({status:502,json:{success:false,reason:'failed'}});
    return route.fulfill({json:{success:true,data:state}});
   }
   if(u.pathname.startsWith('/panel/assets/')){const file=base+'/public/'+u.pathname.slice(7);if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
   return route.fulfill({status:404,body:'missing'});
  });
  const visit=async()=>{await page.goto('https://panel.test/panel/webshop/payments');await page.locator('[data-recovery]').waitFor({state:'visible'});};
  const check=async()=>{const response=page.waitForResponse(r=>r.url().endsWith('/status'));await page.locator('[data-check-status]').click();await response;await page.waitForFunction(()=>!document.querySelector('[data-check-status]').disabled);};
  await visit();assert.equal(await page.locator('[data-value=environment]').textContent(),t.wp_environment_live);
  assert.equal(await page.locator('[data-recovery-explanation]').textContent(),t.wp_recovery_setup);
  const support=await page.locator('[data-support-details]').inputValue();assert(support.includes('Shop: 2')&&support.includes('Reference: stripe-attempt-123'));for(const secret of ['sk_live','private@','https:','creation_payload'])assert(!support.includes(secret));
  await page.locator('[data-copy-support]').click();assert.equal(await page.locator('[data-copy-result]').textContent(),t.wp_copy_manual);assert(await page.locator('[data-support-details]').evaluate(el=>el.selectionStart===0&&el.selectionEnd===el.value.length));
  await check();assert(calls.every(c=>c.method==='GET'));
  state=fixture('reconcile','test');await check();assert(await page.locator('[data-onboard]').isDisabled());assert.equal(await page.locator('[data-recovery-explanation]').textContent(),t.wp_recovery_reconcile);assert.equal(await page.locator('[data-value=environment]').textContent(),t.wp_environment_test);
  state=fixture('rejected');await check();await page.locator('[data-onboard]').click();assert(await page.locator('[data-confirm-error]').isVisible());
  await page.locator('[data-confirm]').check();await page.locator('[data-onboard]').click();assert(await page.locator('[data-retry-confirm-error]').isVisible());assert.equal(calls.filter(c=>c.action==='onboarding').length,0);
  await page.locator('[data-retry-confirm]').check();
  state.recovery.reference='stripe-attempt-456';await check();assert(!(await page.locator('[data-retry-confirm]').isChecked()));assert(await page.locator('[data-confirm-error]').isHidden());assert(await page.locator('[data-retry-confirm-error]').isHidden());await page.locator('[data-retry-confirm]').check();
  afterOnboarding=()=>{state=fixture('reconcile');};
  await page.locator('[data-onboard]').click();await page.waitForFunction(text=>document.querySelector('[data-notice]').textContent===text,t.wp_stripe_creation_reconciliation_required);
  assert.deepEqual(calls.find(c=>c.action==='onboarding').body,{confirm_seller:true,retry_confirmed:true,_csrf:'fixture-csrf'});assert.equal(calls.at(-1).action,'status');assert(await page.locator('[data-onboard]').isDisabled());assert(!(await page.locator('[data-retry-confirm]').isChecked()));
  // Unknown transport outcome + failed GET must never reuse old can_onboard.
  state=fixture('rejected');await check();await page.locator('[data-retry-confirm]').check();onboardingError='stripe_provider_unavailable';afterOnboarding=()=>{statusFails=true;};
  await page.locator('[data-onboard]').click();await page.waitForFunction(text=>document.querySelector('[data-notice]').textContent===text,t.wp_stripe_provider_unavailable);assert(await page.locator('[data-onboard]').isDisabled());assert(await page.locator('[data-retry]').isVisible());assert.equal(await page.locator('[data-recovery-explanation]').textContent(),t.wp_recovery_unknown);assert.equal(await page.locator('[data-recovery-next]').textContent(),t.wp_recovery_unknown_next);
  statusFails=false;state=fixture('rejected');await page.locator('[data-retry]').click();await page.waitForFunction(()=>!document.querySelector('[data-onboard]').disabled);
  // Changed seller must obtain consent again, even when status was re-read without a navigation.
  await page.locator('[data-confirm]').check();state.seller={...state.seller,name:'Other legal seller'};await check();assert(!(await page.locator('[data-confirm]').isChecked()));
  await page.locator('[data-onboard]').click();assert(await page.locator('[data-confirm-error]').isVisible());state=fixture('setup');await check();assert(await page.locator('[data-confirm-error]').isHidden());assert(await page.locator('[data-retry-confirm-error]').isHidden());
  assert.equal(errors.length,0,errors.join(';'));assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2));await page.close();
 }
 console.log('PASS recovery 1440/390: platform/help text, live/test, sanitized support+copy fallback, GET-only status, reconcile blocked, two confirmations, CSRF, post-error re-read, failed reread disables stale action, changed seller clears consent');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
