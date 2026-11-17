// Independent regression: actual mobile_base PJAX block + actual reminder component/JS/CSS.
const fs=require('node:fs'),assert=require('node:assert/strict');
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const root=process.env.PANEL_ROOT||require('node:path').resolve(__dirname,'../..');
const template=fs.readFileSync(root+'/views/page_components/task_reminder.twig','utf8');
const catalog=JSON.parse(fs.readFileSync(root+'/public/resources/lang/page/pl/page_components.json','utf8'));
const component=template.replace(/{%[^%]*%}/g,'').replace(/{{\s*root\s*}}/g,'/panel').replace(/{{\s*task_reminder_asset\s*}}/g,'test').replace(/{{\s*translations\.(\w+)\s*}}/g,(_,key)=>catalog[key]);
const layout=fs.readFileSync(root+'/views/layouts/mobile_base.twig','utf8');
const pjax=[...layout.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(x=>x[1]).find(s=>s.includes('function pjaxNavigate(href)'));
assert.ok(pjax,'Actual PJAX navigation block must exist');
const reminderJs=fs.readFileSync(root+'/public/assets/js/task-reminders.js');
const reminderCss=fs.readFileSync(root+'/public/assets/css/task-reminders.css');
let calls=0,mode='tasks',delayNext=0,checks=0,requestStarted;
const check=(condition,message)=>{assert.ok(condition,message);checks++;};
const html=name=>`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><div class="pwa-topbar-text">${name}</div><div id="pjax-topbar-actions"></div><main class="pwa-content"><h1>${name}</h1><a id="next" href="/panel/pwa/b">Next page</a><button id="work" onclick="window.worked=true">Work</button></main><!-- PJAX_SCRIPTS_START --><!-- PJAX_SCRIPTS_END --><script>${pjax}</script>${component}</body></html>`;
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
 try{
  const page=await browser.newPage({viewport:{width:390,height:844}});page.setDefaultTimeout(5000);const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('https://panel-review.test/**',async route=>{
   const pathname=new URL(route.request().url()).pathname;
   if(pathname.endsWith('/task-reminders.js'))return route.fulfill({contentType:'text/javascript',body:reminderJs});
   if(pathname.endsWith('/task-reminders.css'))return route.fulfill({contentType:'text/css',body:reminderCss});
   if(pathname==='/panel/ajax/shops/task-reminders'){
    calls++;if(requestStarted){requestStarted();requestStarted=null;}const thisMode=mode,delay=delayNext;delayNext=0;
    const body=JSON.stringify({success:true,data:{count:thisMode==='empty'?0:1,tasks:thisMode==='empty'?[]:[{name:'Task <img src=x onerror="window.injected=1">',due:'17.11.2026 08:00'}],valid_until:new Date(Date.now()+60000).toISOString()}});
    if(delay)await new Promise(r=>setTimeout(r,delay));
    try{return await route.fulfill({status:thisMode==='error'?503:200,contentType:'application/json',body:thisMode==='error'?'{}':body});}catch(e){if(!route.request().failure())throw e;return;}
   }
   return route.fulfill({contentType:'text/html',body:html(pathname.endsWith('/b')?'B':'A')});
  });
  const open=()=>page.locator('dialog').evaluate(d=>d.open);
  await page.goto('https://panel-review.test/panel/pwa/a');await page.waitForFunction(()=>document.querySelector('dialog').open);
  check(calls===1,'Initial document checks task snapshot once');
  check(await page.locator('dialog').evaluate(d=>{const r=d.getBoundingClientRect();return r.width===innerWidth&&r.height===innerHeight&&r.left===0&&r.top===0;}),'Reminder fills viewport');
  check(!await page.evaluate(()=>!!window.injected),'Task names cannot execute HTML');
  check((await page.locator('[data-task-list]').innerText()).includes('<img'),'Task names rendered as literal text');
  await page.locator('[data-task-dismiss]').click();check(!await open(),'Acknowledgement closes modal');
  await page.locator('#next').click();await page.waitForURL('**/panel/pwa/b');await page.waitForFunction(()=>document.querySelector('dialog').open);
  check(calls===2,'Actual PJAX forward navigation requests a new snapshot');check(await page.locator('main h1').innerText()==='B','Actual PJAX replaced page content');check(await open(),'Modal returns on actual PJAX navigation');
  await page.keyboard.press('Escape');check(!await open(),'Escape closes dialog');
  await page.goto('https://panel-review.test/panel/desktop/b');await page.waitForFunction(()=>document.querySelector('dialog').open);check(calls===3,'Full-document navigation requests a fresh snapshot');
  await page.locator('[data-task-dismiss]').click();await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true})));await page.waitForFunction(()=>document.querySelector('dialog').open);check(calls===4,'Persisted pageshow handler refreshes reminder');
  mode='error';await page.goto('https://panel-review.test/panel/pwa/a');await page.waitForTimeout(150);await page.locator('#work').click();check(!await open()&&await page.evaluate(()=>window.worked===true),'API failure does not block work');
  mode='empty';await page.goto('https://panel-review.test/panel/pwa/a');await page.waitForTimeout(150);check(!await open(),'No modal when snapshot is empty');
  // Old snapshot arrives after navigation. It must not reopen the modal over a fresh empty page.
  mode='tasks';delayNext=400;const initialRequest=new Promise(resolve=>{requestStarted=resolve;});await page.goto('https://panel-review.test/panel/pwa/a');await initialRequest;const before=calls;mode='empty';await page.locator('#next').click();await page.waitForURL('**/panel/pwa/b');await page.waitForTimeout(500);check(calls===before+1,'PJAX race still fetches fresh snapshot');check(!await open(),'Late aborted snapshot cannot reopen modal after empty new page');
  check(errors.length===0,'No JavaScript errors: '+errors.join('; '));
  console.log(`PASS ${checks} independent actual-PJAX reminder checks`);
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
