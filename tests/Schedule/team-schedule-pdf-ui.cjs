const {chromium}=require('playwright');const fs=require('fs'),path=require('path'),assert=require('assert/strict');
(async()=>{const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});try{
const root=path.resolve(__dirname,'../..'),source=fs.readFileSync(process.env.SCHEDULE_PANEL_HTML,'utf8'),form=source.match(/<form id="schedule-pdf-export"[\s\S]*?<\/form>/)[0],styles=source.match(/<style>[\s\S]*?<\/style>/g).join('\n');
for(const width of [1440,390]){
 const page=await browser.newPage({viewport:{width,height:900}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.route('http://panel.test/**',route=>{const p=new URL(route.request().url()).pathname;if(p.endsWith('.js'))return route.fulfill({contentType:'text/javascript',body:fs.readFileSync(path.join(root,'public/assets/js/team-schedule-pdf.js'))});if(p.endsWith('.css'))return route.fulfill({contentType:'text/css',body:fs.readFileSync(path.join(root,'public/assets/css',p.slice(1)))});return route.fulfill({contentType:'text/html',body:'<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/bootstrap.css"><link rel="stylesheet" href="/franchise-ui/tokens.css"><link rel="stylesheet" href="/franchise-ui/ui.css"><link rel="stylesheet" href="/franchise-ui/operations.css">'+styles+'</head><body class="fb-ui"><main class="fb-operations" style="padding:16px"><div class="row"><div class="col-12">'+form+'</div></div></main><script>window.calls=[];window.downloadPdf=async(...args)=>{window.calls.push(args);await new Promise(resolve=>window.release=resolve);};</script><script src="/team-schedule-pdf.js"></script></body></html>'});});
 await page.goto('http://panel.test/panel/team/manage?tab=schedule');await page.evaluate(()=>window.dispatchEvent(new CustomEvent('team-schedule-range',{detail:{start:'2026-10-26'}})));
 const date=page.locator('[name=start_date]'),days=page.locator('[name=days]'),layout=page.locator('[name=layout]'),button=page.locator('button[type=submit]');assert.equal(await date.inputValue(),'2026-10-26');
 let count=0;for(const period of ['7','14'])for(const mode of ['shop','departments']){
  await days.selectOption(period);await layout.selectOption(mode);await button.click();count++;assert(await button.isDisabled());
  assert.deepEqual(await page.evaluate(()=>window.calls.at(-1)),['/team/schedule.pdf',{start_date:'2026-10-26',days:period,layout:mode},'team-schedule.pdf']);
  await page.evaluate(()=>window.release());await page.waitForFunction(()=>!document.querySelector('button[type=submit]').disabled);
 }
 assert((await page.locator('[data-print-preview]').innerText()).includes('2026-11-08'));
 await page.evaluate(()=>window.dispatchEvent(new CustomEvent('team-schedule-range',{detail:{start:'2026-11-02'}})));assert.equal(await date.inputValue(),'2026-11-02');
 const bounds=await page.locator('form').boundingBox();assert(bounds.x>=0&&bounds.x+bounds.width<=width+1,'toolbar fits viewport');assert(bounds.height<=(width>900?86:150),'export controls remain compact with real .fb-ui .row styles');
 const boxes=await page.locator('form>label,form>button').evaluateAll(nodes=>nodes.map(n=>({y:n.getBoundingClientRect().y,h:n.getBoundingClientRect().height,w:n.getBoundingClientRect().width})));if(width>900)assert(Math.max(...boxes.map(b=>b.y))-Math.min(...boxes.map(b=>b.y))<20,'desktop fields share one row');assert.deepEqual(errors,[]);
 if(process.env.SCHEDULE_SCREENSHOT_DIR)await page.screenshot({path:path.join(process.env.SCHEDULE_SCREENSHOT_DIR,'toolbar-'+width+'.png')});await page.close();
}
console.log('PASS export toolbar: all four variants, date navigation, preview, download lock and desktop/mobile layout');
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1)});
