// Usage: php tests/contract/EmployeeGroupsRenderTest.php <dir> && node tests/contract/employee-groups-ui.cjs <dir>
const {chromium}=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs=require('node:fs'),os=require('node:os'),path=require('node:path'),assert=require('node:assert/strict');
const fixtures=process.argv[2] || path.join(os.tmpdir(),'employee-groups'),shots=process.argv[3];
const root=path.resolve(__dirname,'../..');
const sections={1:{name:'Boulangerie',counter:false},2:{name:null,counter:true},3:{name:null,counter:false},4:{name:'Traiteur',counter:false},5:{name:'Boulangerie',counter:false}};
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox'],...(process.env.CHROMIUM_PATH ? {executablePath:process.env.CHROMIUM_PATH} : {})});let checks=0,down=false,reads=0;
 const same=(a,b,m)=>{assert.deepEqual(a,b,m);checks++};
 try {
  const page=await (await browser.newContext({viewport:{width:1920,height:1080}})).newPage();
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('https://panel.test/**',route=>{
   const uri=new URL(route.request().url()).pathname,json=(status,body)=>route.fulfill({status,contentType:'application/json',body:JSON.stringify(body)});
   if(uri==='/ajax/employees/sections'){reads++;return down?json(503,{success:false}):json(200,{success:true,sections});}
   if(uri==='/ajax/employees/evaluation-summary')return json(200,{success:true});
   if(uri.startsWith('/fixtures/'))return route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(fixtures,path.basename(uri)))});
   const local=path.join(root,'public',uri);
   if(fs.existsSync(local)&&fs.statSync(local).isFile())return route.fulfill({contentType:uri.endsWith('.css')?'text/css':'application/octet-stream',body:fs.readFileSync(local)});
   return route.fulfill({status:204,body:''});
  });
  // What a person sees: each visible title, its number, then the names below it.
  const list=()=>page.evaluate(()=>{const out=[];for(const r of document.querySelectorAll('#emp_tbody tr')){if(r.style.display==='none')continue;
   if(r.classList.contains('emp-group'))out.push([r.querySelector('th').firstChild.textContent,Number(r.querySelector('.emp-group-count').textContent)]);else out.at(-1).push(r.querySelector('.employee-name').textContent.trim());}return out;});
  const pressed=()=>page.locator('[data-group-by][aria-pressed="true"]').getAttribute('data-group-by');
  const choose=async by=>{await page.locator(`[data-group-by="${by}"]`).click();await page.waitForFunction(()=>!document.querySelector('[data-group-by]').disabled);};
  const open=()=>page.goto('https://panel.test/fixtures/fr.html');
  const byStation=[['Four <b>1</b>',1,'Paul'],['Nettoyage',1,'Rita'],['Production Boulangerie',1,'Boris'],['Production Traiteur',1,'Lola'],['Vente',2,'Dora','Zoe'],['Sans poste',1,'Nina']];
  const bySection=[['Boulangerie',2,'Boris','Paul'],['Comptoir',2,'Dora','Zoe'],['Nettoyage',1,'Rita'],['Traiteur',1,'Lola'],['Sans poste',1,'Nina']];

  await open();same(await list(),byStation,'opens by workstation');same([await pressed(),reads],['workstation',0],'sections are not read before they are asked for');
  if(shots)await page.screenshot({path:path.join(shots,'poste.png')});
  await choose('section');same(await list(),bySection,'by section, with the rule of the planning');same(await pressed(),'section','section pressed');
  if(shots)await page.screenshot({path:path.join(shots,'section.png')});
  await page.locator('th[data-col="salary"]').click();await page.locator('th[data-col="salary"]').click();
  same((await list())[0],['Boulangerie',2,'Boris','Paul'],'salary, highest first, inside the group');same((await list())[1],['Comptoir',2,'Dora','Zoe'],'the groups keep their order');
  await page.locator('th[data-col="salary"]').click();same((await list())[1],['Comptoir',2,'Zoe','Dora'],'salary, lowest first');
  await choose('workstation');same((await list())[4],['Vente',2,'Zoe','Dora'],'the sort survives the toggle');
  await page.locator('#emp_search').fill('zoe');same(await list(),[['Vente',1,'Zoe']],'empty groups disappear and the number follows');
  await page.locator('#clear_filters').click();await page.locator('#filter_status').selectOption('');
  same((await list()).find(g=>g[0]==='Nettoyage')[1],2,'inactive people join their group when shown');
  await choose('section');same(reads,1,'sections are read once');
  await open();await page.waitForFunction(()=>document.querySelector('[data-group-by="section"]').getAttribute('aria-pressed')==='true');same(await list(),bySection,'the last choice is remembered');

  down=true;await open();await page.waitForFunction(()=>window.toasts.length===1);same(await list(),byStation,'an outage leaves the list by workstation');same(await pressed(),'workstation','and the toggle says so');
  down=false;await open();await page.waitForFunction(()=>document.querySelector('[data-group-by="section"]').getAttribute('aria-pressed')==='true');checks++;

  const widths=await page.locator('[data-group-by]').evaluateAll(b=>b.map(x=>Math.round(x.getBoundingClientRect().width)));same(widths[0],widths[1],'equal buttons');
  for(const width of [390,768,1199]){await page.setViewportSize({width,height:900});same(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true,'no page overflow at '+width);if(shots)await page.screenshot({path:path.join(shots,`section-${width}.png`)});}
  same(errors,[],'no script error');
  console.log(`PASS ${checks} employee group browser checks`);
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
