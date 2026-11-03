// Real Twig + application JS with synthetic browser transport. SQL is tested separately.
const {chromium}=require('playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const panel=path.resolve(__dirname,'../..'),fixtureDir=process.argv[2]||'/tmp';
const escape=value=>String(value).replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;').replaceAll('>','&gt;');
(async()=>{
    const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||undefined,args:['--no-sandbox']});let checks=0;
    const check=(condition,message)=>{assert(condition,message);checks++;};
    try{
        for(const [language,width] of [['pl',1440],['en',390],['fr',390],['nl',768],['it',390]]){
            const context=await browser.newContext({viewport:{width,height:900}}),page=await context.newPage();
            const html=fs.readFileSync(path.join(fixtureDir,`weekly-template-${language}.html`),'utf8');
            const model={shop_id:2,week:'2026-11-02',timezone:'Europe/Warsaw',batch_size:300,events:[{id:1,name:'Holiday',event_date:'2026-11-02',comparison_date:'2025-11-03'}],products:[
                {id_product:101,name:'Bread <img src=x onerror="window.planningXss=1">',revision:0,weekdays:null,overrides:{}},
                {id_product:102,name:'Baguette',revision:1,weekdays:[3,3,3,3,3],overrides:{'2026-11-02':0}},
                {id_product:103,name:'Roll',revision:0,weekdays:null,overrides:{}}
            ]};
            const labels=JSON.parse(fs.readFileSync(path.join(panel,'public/resources/lang/page',language,'production-planning.json'))),calls=[],writes=[],errors=[];
            let saveMode=200,statsFail=false;
            page.on('pageerror',error=>errors.push(error.message));
            await page.route('https://planning.test/**',async route=>{
                const request=route.request(),url=new URL(request.url());
                if(url.pathname==='/panel/production/weekly-template')return route.fulfill({contentType:'text/html',body:html.replace(/data-model="[^"]*"/,`data-model="${escape(JSON.stringify(model))}"`)});
                if(url.pathname.endsWith('/statistics')){
                    const ids=url.searchParams.get('products').split(',').map(Number),mode=url.searchParams.get('mode');calls.push({ids,mode});
                    if(statsFail)return route.fulfill({status:503,json:{success:false}});
                    const metric={average:'10.5000',suggested:11,observed_days:6,expected_days:6,samples:[{date:'2026-10-26',quantity:'10.5000',status:'observed'}]};
                    return route.fulfill({json:{success:true,data:{shop_id:2,week:model.week,products:ids.map(id=>({id_product:id,weekdays:Object.fromEntries([1,2,3,4,5].map(day=>[day,metric])),events:{'2026-11-02':metric}}))}}});
                }
                if(url.pathname.includes('/products/')){
                    const id=Number(url.pathname.split('/').at(-1)),payload=request.postDataJSON();writes.push({id,payload,csrf:request.headers()['x-csrf-token']});
                    if(saveMode!==200)return route.fulfill({status:saveMode,json:{success:false}});
                    const product=model.products.find(p=>p.id_product===id);assert.equal(payload.expected_revision,product.revision);product.revision++;product.weekdays=payload.weekdays;
                    payload.overrides.forEach(item=>{if(item.quantity===null)delete product.overrides[item.date];else product.overrides[item.date]=item.quantity;});
                    return route.fulfill({json:{success:true,data:{shop_id:2,id_product:id,revision:product.revision,weekdays:product.weekdays}}});
                }
                if(url.pathname.startsWith('/panel/assets/')){const file=path.join(panel,'public',url.pathname.slice('/panel/'.length));if(fs.existsSync(file))return route.fulfill({path:file});}
                return route.fulfill({status:404,body:'No fixture'});
            });
            await page.goto('https://planning.test/panel/production/weekly-template');await page.locator('[data-status]').filter({hasText:labels.loaded.split('{')[0]}).waitFor();
            check(JSON.stringify(calls[0].ids)==='[101,103]','Initial load excludes the saved product');
            check(await page.locator('tbody tr').count()===3,'All products render');
            check(await page.locator('img').count()===0&&!await page.evaluate(()=>window.planningXss),'Product names are escaped');
            const first=page.locator('tbody tr').nth(0),inputs=first.locator('input');
            await inputs.nth(0).fill('77');await first.getByRole('button',{name:labels.use_suggestions,exact:true}).click();await inputs.nth(5).fill('0');
            check(await inputs.nth(0).inputValue()==='77'&&await inputs.nth(1).inputValue()==='11','Suggestions preserve manual edits');
            await first.getByRole('button',{name:labels.save,exact:true}).click();await first.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes[0].csrf==='fixture-csrf'&&writes[0].payload.overrides[0].quantity===0,'Row save carries CSRF and explicit zero exception');
            await page.reload();await page.waitForFunction(prefix=>document.querySelector('[data-status]').textContent.startsWith(prefix),labels.loaded.split('{')[0]);
            check(JSON.stringify(calls.at(-1).ids)==='[103]','Reload only requests the remaining product');
            const second=page.locator('tbody tr').nth(1);await second.getByRole('button',{name:labels.statistics,exact:true}).click();await page.locator('dialog[open]').waitFor();
            check((await page.locator('[data-dialog-content]').textContent()).includes(labels.modal_help),'Product modal uses the selected language');
            check(calls.at(-1).mode==='product'&&JSON.stringify(calls.at(-1).ids)==='[102]','On-demand request is scoped to one product');
            await page.locator('dialog input').first().fill('29');await page.getByRole('button',{name:labels.apply_changes,exact:true}).click();
            check(await second.locator('input').first().inputValue()==='29','Modal edits update only the product row');
            saveMode=409;await second.getByRole('button',{name:labels.save,exact:true}).click();await second.locator('.wp-row-status').filter({hasText:labels.conflict}).waitFor();
            check(await second.locator('input').first().inputValue()==='29','Conflict preserves unsaved quantities');
            saveMode=200;await second.getByRole('button',{name:labels.save,exact:true}).click();await second.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            await page.locator('[data-search]').fill('Roll');check(await page.locator('tbody tr:visible').count()===1,'Product search filters rows');
            await page.locator('[data-search]').fill('');
            check(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'Horizontal scrolling stays inside table');
            statsFail=true;await page.reload();await page.locator('[data-retry]:visible').waitFor();
            check(await page.locator('tbody tr').nth(1).locator('input').first().inputValue()==='29','Saved plan remains available when statistics fail');
            statsFail=false;await page.locator('[data-retry]').click();await page.locator('[data-retry]').waitFor({state:'hidden'});
            check(errors.length===0,'No browser exceptions');await context.close();
        }
        for(const language of ['pl','en','fr','nl','it']){
        const context=await browser.newContext(),page=await context.newPage(),admin=path.resolve(panel,'../TFB-Admin');
        const html=fs.readFileSync(path.join(fixtureDir,`planning-calendar-${language}.html`),'utf8'),writes=[];
        const labels=JSON.parse(fs.readFileSync(path.join(admin,'public/resources/lang/page',language,'production-planning.json')));
        await page.route('https://calendar.test/**',async route=>{
            const url=new URL(route.request().url());
            if(url.pathname.endsWith('/events')){writes.push({payload:route.request().postDataJSON(),csrf:route.request().headers()['x-csrf-token']});return route.fulfill({json:{success:true,data:{id:2,revision:1}}});}
            if(url.pathname.includes('/assets/')){const file=path.join(admin,'public',url.pathname.slice('/panel/'.length));if(fs.existsSync(file))return route.fulfill({path:file});}
            return route.fulfill({contentType:'text/html',body:html});
        });
        await page.goto('https://calendar.test/panel/production-planning/calendar');check(await page.locator('h1').textContent()===labels.calendar_title,'Admin calendar uses its selected locale dictionary');await page.locator('#calendar-name').fill('Movable holiday');await page.locator('#calendar-date').fill('2027-03-28');await page.locator('#calendar-reference').fill('2026-04-05');
        await page.locator('[data-save]').click();await page.waitForURL('**/calendar?year=2027');
        check(writes.length===1&&writes[0].payload.comparison_date==='2026-04-05'&&writes[0].csrf==='fixture-csrf','Admin writes an explicit movable holiday reference with CSRF');
        await context.close();
        }
        console.log(`Weekly planning browser: ${checks} checks PASS (five locales, desktop/mobile, reload, product modal, conflicts, retries, calendar)`);
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
