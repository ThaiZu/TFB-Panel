const {chromium}=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const fixtures=process.argv[2] || '/tmp/employee-panel-credentials';
const root=path.resolve(__dirname,'../..');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium',headless:true,args:['--no-sandbox']});let checks=0;
 const check=(v,m)=>{assert.ok(v,m);checks++};
 try {
  const context=await browser.newContext({viewport:{width:390,height:844}}),page=await context.newPage();
  let count=2,unavailable=false;
  const shell=fs.readFileSync(path.join(root,'views/employee/phone-alert.twig'),'utf8');
  const bannerScript=[...shell.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(x=>x[1]).find(x=>x.includes('refreshEmployeePhoneAlert')).replaceAll('{{ root }}','');
  await page.route('https://panel.test/**',async route=>{
   const uri=new URL(route.request().url()).pathname;
   if(uri==='/ajax/employees/phone-issues') return route.fulfill({status:unavailable?503:200,contentType:'application/json',body:JSON.stringify({count})});
   if(uri==='/banner') return route.fulfill({contentType:'text/html',body:`<!doctype html><html lang="pl"><body><div id="employee-phone-alert" hidden><a id="employee-phone-alert-link" href="/employees?phone_issues=1"></a></div><script>${bannerScript}</script></body></html>`});
   if(uri.startsWith('/fixtures/')) return route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(fixtures,path.basename(uri)))});
   const local=path.join(root,'public',uri);
   if(fs.existsSync(local)&&fs.statSync(local).isFile()) return route.fulfill({contentType:uri.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(local)});
   return route.fulfill({status:204,body:''});
  });
  for(const lang of ['pl','en','fr','nl','it']) {
   await page.goto(`https://panel.test/fixtures/${lang}-new.html`);
   await page.locator('#first_name').fill('Anna');await page.locator('#surname').fill('Test');await page.locator('#display_name').fill('Anna Test');
   await page.locator('#phone-country').selectOption('BE');await page.locator('#phone').fill('0470 12 34 56');await page.locator('#pin').fill('0080');
   check(await page.locator('#pin').inputValue()==='0080',lang+' leading-zero PIN');
   await page.locator('#create_btn').click();await page.waitForFunction(()=>window.calls.length===1);
   let data=await page.evaluate(()=>window.calls[0].data);check(data.pin==='0080'&&data.phone_country==='BE',lang+' explicit country and string PIN sent');
   check(data.password==='',lang+' password optional');
   for(const width of [320,390,768]) {await page.setViewportSize({width,height:844});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),lang+' form responsive '+width);}
   await page.goto(`https://panel.test/fixtures/${lang}-edit.html`);
   check(await page.locator('#phone').inputValue()==='+32470123456',lang+' canonical phone shown');
   check(await page.locator('#pin').inputValue()==='',lang+' stored PIN never shown');
   await page.locator('#save_btn').click();await page.waitForFunction(()=>window.calls.length===1);
   data=await page.evaluate(()=>window.calls[0].data);check(!('pin' in data)&&!('phone' in data),lang+' untouched credentials preserved');
   await page.locator('#phone').fill('+48500123456');await page.locator('#pin').fill('0080');await page.locator('#save_btn').click();await page.waitForFunction(()=>window.calls.length===2);
   data=await page.evaluate(()=>window.calls[1].data);check(data.pin==='0080'&&data.phone==='+48500123456',lang+' correction submitted');
  }
  await page.goto('https://panel.test/banner');await page.waitForFunction(()=>!document.querySelector('#employee-phone-alert').hidden);
  check((await page.locator('#employee-phone-alert').innerText()).includes('2'),'persistent summary count');
  unavailable=true;await page.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));await page.waitForLoadState('networkidle');check(await page.locator('#employee-phone-alert').isVisible(),'outage does not hide known problem');
  unavailable=false;count=0;await page.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));await page.waitForFunction(()=>document.querySelector('#employee-phone-alert').hidden);check(true,'banner clears after all corrections');
  console.log(`PASS ${checks} Panel browser checks`);
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
