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
            const periods=[{id:11,name:'Current season',description:'In season',start_date:'2000-01-01',end_date:'2000-12-31',is_recurring:true,is_active:true,is_current:true},{id:12,name:'Future <img src=x>',start_date:'2099-01-01',end_date:'2099-12-31',is_recurring:false,is_active:true,is_current:false},{id:13,name:'Disabled season',start_date:'2000-01-01',end_date:'2000-12-31',is_recurring:true,is_active:false,is_current:false}];
            const model={shop_id:2,week:'2026-11-02',timezone:'Europe/Warsaw',batch_size:300,production_config:{
                cycles:[{key:'c1',share_pct:'20.0000'},{key:'c2',share_pct:'30.0000'},{key:'c3',share_pct:'50.0000'}],
                weekdays:Array.from({length:7},(_,i)=>({weekday:i+1,cycle_count:i===6?1:i===5?2:3,first_cycle_min_pct:i===1?'0.0000':i===2?'80.0000':'60.0000'})),
                categories:[{id_category:10,cycle_keys:['c1','c2','c3'],shares:null},{id_category:20,cycle_keys:['c1','c2','c3'],shares:[{cycle_key:'c1',share_pct:'10.0000'},{cycle_key:'c2',share_pct:'20.0000'},{cycle_key:'c3',share_pct:'70.0000'}]}]
            },events:[{id:1,name:'Holiday',event_date:'2026-11-02',comparison_date:'2025-11-03'}],products:[
                {id_product:101,name:'Bread <img src=x onerror="window.planningXss=1">',revision:0,weekdays:null,overrides:{},shelf_life_category:'SSL',is_mandatory_assortment:true,is_seasonal:false,sector_id:1,sector_name:'Mixing',id_category:10,category_name:'Bread',category_groups:[{id:1,name:'Bakery'},{id:2,name:'Snacks'}],availability_periods:[periods[0],periods[1]]},
                {id_product:102,name:'Baguette',revision:1,weekdays:[3,3,3,3,3,3,3],overrides:{'2026-11-02':0},shelf_life_category:'MSL',is_mandatory_assortment:false,is_seasonal:false,sector_id:2,sector_name:'Baking',id_category:20,category_name:'Baguettes',category_groups:[{id:1,name:'Bakery'}],availability_periods:[]},
                {id_product:103,name:'Roll',revision:0,weekdays:null,overrides:{},shelf_life_category:'LSL',is_mandatory_assortment:false,is_seasonal:true,sector_id:null,sector_name:null,id_category:30,category_name:'Rolls',category_groups:[{id:2,name:'Snacks'}],availability_periods:[periods[2]]}
            ],filters:{sectors:[{id:1,name:'Mixing'},{id:2,name:'Baking'}],category_groups:[{id:1,name:'Bakery'},{id:2,name:'Snacks'}],categories:[{id:10,name:'Bread',group_ids:[1,2]},{id:20,name:'Baguettes',group_ids:[1]},{id:30,name:'Rolls',group_ids:[2]}],availability_periods:periods}};
            const labels=JSON.parse(fs.readFileSync(path.join(panel,'public/resources/lang/page',language,'production-planning.json'))),calls=[],writes=[],errors=[],exports=[];
            let saveMode=200,statsFail=false,exportFail=false;const missingDays=new Set(),suggestionByDay={};
            page.on('pageerror',error=>errors.push(error.message));
            await page.route('https://planning.test/**',async route=>{
                const request=route.request(),url=new URL(request.url());
                if(url.pathname==='/panel/production/weekly-template')return route.fulfill({contentType:'text/html',body:html.replace(/data-model="[^"]*"/,`data-model="${escape(JSON.stringify(model))}"`)});
                if(url.pathname.endsWith('/pdf')){
                    exports.push(Object.fromEntries(url.searchParams));
                    return exportFail?route.fulfill({status:503,json:{success:false}}):route.fulfill({contentType:'application/pdf',body:Buffer.from('%PDF-1.7\nfixture PDF')});
                }
                if(url.pathname.endsWith('/statistics')){
                    const ids=url.searchParams.get('products').split(',').map(Number),mode=url.searchParams.get('mode');calls.push({ids,mode});
                    if(statsFail)return route.fulfill({status:503,json:{success:false}});
                    const metric={average:'10.5000',suggested:11,observed_days:6,expected_days:6,samples:[{date:'2026-10-26',quantity:'10.5000',status:'observed'}]};
                    return route.fulfill({json:{success:true,data:{shop_id:2,week:model.week,products:ids.map(id=>({id_product:id,weekdays:Object.fromEntries([1,2,3,4,5,6,7].map(day=>[day,{...metric,suggested:missingDays.has(day)?null:(suggestionByDay[day]??metric.suggested)}])),events:{'2026-11-02':metric}}))}}});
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
            check(await page.locator('tbody tr:not([data-no-matches])').count()===3,'All products render');
            check(await page.locator('img').count()===0&&!await page.evaluate(()=>window.planningXss),'Product names are escaped');
            check(await page.locator('thead th').count()===10,'Seven weekdays, product, event and actions appear');
            check(await page.locator('tbody .wp-metric').count()===0,'Table rows omit averages, suggestions and sample-day counts');
            check(await page.locator('tbody tr').first().locator('.wp-row-status').textContent()===labels.not_saved,'Product without a saved plan is marked not saved');
            check(await page.locator('[data-first-batch]').evaluateAll(nodes=>nodes.every(node=>node===node.parentElement.lastElementChild)),'First batch is the last element below each weekday input');
            check(await page.locator('.wp-mandatory').count()===1&&await page.locator('.wp-mandatory').getAttribute('aria-label')===labels.mandatory,'Mandatory assortment lock is accessible');
            check(await page.locator('[data-period-filters] [data-period]').count()===5,'Every shop period is available, including future and disabled');
            check(await page.locator('[data-period="11"] .is-current').count()===1&&await page.locator('[data-period="12"] .is-current').count()===0,'Current marker is independent of selected period filter');
            check(await page.locator('[data-filter-section]').count()===3&&await page.locator('[data-filter-section][open]').count()===0,'Three logical filter groups start collapsed');
            check(!await page.locator('[data-life="SSL"]').isVisible()&&!await page.locator('[data-period="11"]').isVisible(),'Filter options stay hidden on initial open');
            check(await page.locator('.wp-seasonal').count()===1&&await page.locator('.wp-seasonal').getAttribute('aria-label')===labels.seasonal,'Seasonal product has an accessible time icon');
            check(await page.locator('tbody .wp-period-badge').count()===0,'Product rows no longer repeat availability period badges');
            check(await page.locator('.wp-row-actions').first().evaluate(node=>getComputedStyle(node).justifyContent==='flex-end'),'Action buttons align right');
            check(await page.locator('tbody tr').first().locator('input[required][aria-invalid=false]').count()===7,'Available suggestions make empty required weekdays valid for saving');
            check(await page.locator('[data-first-batch]').count()===21,'First batch preview for every product and weekday, separate from event overrides');
            check((await page.locator('tbody tr').nth(1).locator('[data-first-batch="1"]').textContent()).endsWith(': 1'),'Category shares override weekday minimum and round pieces upward');
            check(await page.locator('tbody tr').nth(2).locator('.wp-first-batch.is-unavailable').count()===7,'Missing category parameters show unavailable instead of inventing quantities');
            const previewRow=page.locator('tbody tr').first();
            for(const [day,quantity] of [[1,5],[2,2],[3,6],[6,5],[7,7]]) {
                const input=previewRow.locator('input').nth(day-1);await input.fill('7');
                check((await previewRow.locator(`[data-first-batch="${day}"]`).textContent()).endsWith(`: ${quantity}`),'Live first batch respects weekday cycle count, shares and minimum');await input.fill('');
            }
            check(await page.locator('.wp-toolbar').evaluate(node=>!!(node.compareDocumentPosition(document.querySelector('.wp-table-wrap'))&Node.DOCUMENT_POSITION_FOLLOWING)&&!!(document.querySelector('.wp-filters').compareDocumentPosition(node)&Node.DOCUMENT_POSITION_FOLLOWING)),'Search sits below filters and above table');
            check(await page.locator('.wp-planning').evaluate(node=>getComputedStyle(node).maxWidth==='none'),'Plan uses full available width');
            check(await page.locator('[data-search]').evaluate(node=>node.getBoundingClientRect().width>=Math.min(400,document.documentElement.clientWidth-60)),'Search field is wider and fits mobile');
            await page.locator('[data-mandatory-filter]').selectOption('mandatory');
            check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'Mandatory-only filter');
            await page.locator('[data-mandatory-filter]').selectOption('optional');
            check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===2,'Optional-only filter');
            await page.locator('[data-clear-filters]').click();
            check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===3&&await page.locator('[data-mandatory-filter]').inputValue()==='','Clear filters restores all requirement types');
            await page.locator('[data-export]').click();
            const exportDialog=page.locator('[data-export-dialog]');
            check(await exportDialog.isVisible()&&await exportDialog.locator('input:checked').count()===10,'Export defaults to seven weekdays and SSL/MSL/LSL');
            for(const input of await exportDialog.locator('[data-export-days] input').all())await input.uncheck();
            await page.locator('[data-export-submit]').click();
            check(exports.length===0&&await page.locator('[data-export-error]').textContent()===labels.export_selection_required,'Empty day selection cannot export');
            await exportDialog.locator('[data-export-days] input[value="1"]').check();
            for(const input of await exportDialog.locator('[data-export-lives] input').all())await input.uncheck();
            await page.locator('[data-export-submit]').click();
            check(exports.length===0,'Empty shelf-life selection cannot export');
            await exportDialog.locator('[data-export-lives] input[value="SSL"]').check();
            exportFail=true;await page.locator('[data-export-submit]').click();
            await page.locator('[data-export-error]').filter({hasText:labels.export_failed}).waitFor();
            check(await exportDialog.isVisible()&&!await page.locator('[data-export-submit]').isDisabled(),'Export failure is visible and retry stays available');
            exportFail=false;
            const downloadPromise=page.waitForEvent('download');await page.locator('[data-export-submit]').click();
            const download=await downloadPromise;
            check(download.suggestedFilename()==='production-list.pdf'&&exports.at(-1).days==='1'&&exports.at(-1).shelf_lives==='SSL'&&exports.at(-1).mandatory==='all','Download sends selected days and shelf lives');
            check(!await exportDialog.isVisible(),'Successful download closes export dialog');
            await page.locator('[data-mandatory-filter]').selectOption('mandatory');await page.locator('[data-export]').click();
            const mandatoryDownload=page.waitForEvent('download');await page.locator('[data-export-submit]').click();await mandatoryDownload;
            check(exports.at(-1).mandatory==='mandatory','PDF export carries the mandatory-product filter');
            await page.locator('[data-clear-filters]').click();
            for(const section of ['life','taxonomy','period'])await page.locator(`[data-filter-section="${section}"] summary`).click();
            check(await page.locator('[data-period="11"]').evaluate(node=>parseFloat(getComputedStyle(node).borderLeftWidth)>=3)&&await page.locator('[data-period="12"]').evaluate(node=>parseFloat(getComputedStyle(node).borderLeftWidth)===1),'Current periods have a visibly stronger border than other periods');
            await page.locator('[data-sector-filter]').selectOption('2');check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'Assigned product section filter');
            await page.locator('[data-filter-section="taxonomy"] summary').click();check((await page.locator('[data-filter-summary="taxonomy"]').textContent()).includes('Baking'),'Collapsed category group retains the selected section label');await page.locator('[data-filter-section="taxonomy"] summary').click();
            await page.locator('[data-sector-filter]').selectOption('none');check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'Products without a section can be filtered');
            await page.locator('[data-clear-filters]').click();
            await page.locator('[data-life="SSL"]').click();check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'SSL filter');
            await page.locator('[data-group-filter]').selectOption('2');check(await page.locator('[data-category-filter] option').count()===3,'Subcategories follow the selected parent, including multi-parent categories');
            await page.locator('[data-category-filter]').selectOption('30');check(await page.locator('[data-no-matches]').isVisible(),'Category and shelf-life filters combine');
            await page.locator('[data-life="LSL"]').click();check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'LSL and subcategory match together');
            await page.locator('[data-clear-filters]').click();await page.locator('[data-life="MSL"]').click();check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'MSL filter');
            await page.locator('[data-clear-filters]').click();await page.locator('[data-period="12"]').click();check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'Future availability period filter');
            await page.locator('[data-period="none"]').click();check(await page.locator('tbody tr:not([data-no-matches]):visible').count()===1,'Products without a period can be selected');
            await page.locator('[data-clear-filters]').click();
            const first=page.locator('tbody tr').nth(0),inputs=first.locator('input');
            await inputs.first().fill('0');await first.getByRole('button',{name:labels.save,exact:true}).click();await first.locator('.wp-row-status').filter({hasText:labels.mandatory_minimum}).waitFor();check(writes.length===0&&await inputs.first().getAttribute('aria-invalid')==='true','Zero required weekday is blocked without a write');
            await inputs.nth(0).fill('77');await first.getByRole('button',{name:labels.use_suggestions,exact:true}).click();await inputs.nth(5).fill('23');await inputs.nth(6).fill('24');await inputs.nth(7).fill('0');
            await page.locator('[data-period="none"]').click();await page.locator('[data-clear-filters]').click();check(await inputs.nth(0).inputValue()==='77','Filtering never discards an edited quantity');
            check(await inputs.nth(0).inputValue()==='77'&&await inputs.nth(1).inputValue()==='11','Suggestions preserve manual edits');
            await first.getByRole('button',{name:labels.save,exact:true}).click();await first.locator('.wp-row-status').filter({hasText:labels.mandatory_minimum}).waitFor();
            check(writes.length===0&&await inputs.nth(7).getAttribute('aria-invalid')==='true','A required date exception cannot bypass minimum one');await inputs.nth(7).fill('1');
            await first.getByRole('button',{name:labels.save,exact:true}).click();await first.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(await page.locator('[data-snackbar]').isVisible()&&(await page.locator('[data-snackbar]').textContent()).includes(model.products[0].name),'Successful product save announces a safe product-specific snackbar');
            check(writes[0].csrf==='fixture-csrf'&&writes[0].payload.overrides[0].quantity===1,'Required row save carries CSRF and positive exception');
            check(writes[0].payload.weekdays.length===7&&writes[0].payload.weekdays[5]===23&&writes[0].payload.weekdays[6]===24,'Saturday and Sunday quantities are saved');
            await page.reload();await page.waitForFunction(prefix=>document.querySelector('[data-status]').textContent.startsWith(prefix),labels.loaded.split('{')[0]);
            check(JSON.stringify(calls.at(-1).ids)==='[103]','Reload only requests the remaining product');
            check(await page.locator('tbody tr').first().locator('input').nth(6).inputValue()==='24','Sunday survives reload');
            await page.locator('tbody tr').first().getByRole('button',{name:labels.statistics,exact:true}).click();await page.locator('[data-dialog][open]').waitFor();
            check(await page.locator('[data-dialog] input[required][min="1"]').count()===7,'Product modal keeps required minimum for all weekdays');
            await page.locator('[data-dialog] input').first().fill('0');await page.getByRole('button',{name:labels.apply_changes,exact:true}).click();
            check(await page.locator('[data-dialog][open]').count()===1&&await page.locator('tbody tr').first().locator('input').first().inputValue()==='77','Modal cannot transfer a zero required quantity');await page.keyboard.press('Escape');
            const second=page.locator('tbody tr').nth(1);await second.getByRole('button',{name:labels.statistics,exact:true}).click();await page.locator('[data-dialog][open]').waitFor();
            check((await page.locator('[data-dialog-content]').textContent()).includes(labels.modal_help),'Product modal uses the selected language');
            check(calls.at(-1).mode==='product'&&JSON.stringify(calls.at(-1).ids)==='[102]','On-demand request is scoped to one product');
            await page.locator('[data-dialog] input').first().fill('29');await page.getByRole('button',{name:labels.apply_changes,exact:true}).click();
            check(await second.locator('input').first().inputValue()==='29','Modal edits update only the product row');
            check((await second.locator('[data-first-batch="1"]').textContent()).endsWith(': 3'),'First batch updates after modal changes');
            saveMode=409;await second.getByRole('button',{name:labels.save,exact:true}).click();await second.locator('.wp-row-status').filter({hasText:labels.conflict}).waitFor();
            check(await second.locator('input').first().inputValue()==='29','Conflict preserves unsaved quantities');
            saveMode=200;await second.getByRole('button',{name:labels.save,exact:true}).click();await second.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.overrides[0].quantity===0,'Optional products retain explicit zero exceptions');
            await page.locator('[data-search]').fill('Roll');check(await page.locator('tbody tr:visible').count()===1,'Product search filters rows');
            await page.locator('[data-search]').fill('');
            check(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'Horizontal scrolling stays inside table');
            statsFail=true;await page.reload();await page.locator('[data-retry]:visible').waitFor();
            check(await page.locator('tbody tr').nth(1).locator('input').first().inputValue()==='29','Saved plan remains available when statistics fail');
            statsFail=false;await page.locator('[data-retry]').click();await page.locator('[data-retry]').waitFor({state:'hidden'});
            model.products[1].weekdays=model.products[1].weekdays.slice(0,5);
            await page.reload();await page.waitForFunction(prefix=>document.querySelector('[data-status]').textContent.startsWith(prefix),labels.loaded.split('{')[0]);
            const legacy=page.locator('tbody tr').nth(1),legacyInputs=legacy.locator('input');
            check(await legacyInputs.first().inputValue()==='29'&&await legacyInputs.nth(5).inputValue()===''&&await legacyInputs.nth(6).inputValue()==='','Legacy weekday quantities survive and unknown weekends stay empty');
            check(calls.at(-1).ids.includes(102),'Legacy product receives missing-day statistics');
            await legacyInputs.nth(5).fill('31');await legacyInputs.nth(6).fill('32');await legacy.getByRole('button',{name:labels.save,exact:true}).click();await legacy.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.weekdays[0]===29&&writes.at(-1).payload.weekdays[5]===31&&writes.at(-1).payload.weekdays[6]===32,'Completing a legacy weekend keeps all saved weekdays');
            const third=page.locator('tbody tr').nth(2);
            await third.getByRole('button',{name:labels.save,exact:true}).click();await third.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(JSON.stringify(writes.at(-1).payload.weekdays)==='[11,11,11,11,11,11,11]'&&writes.at(-1).payload.overrides.length===0,'One-click save accepts all seven placeholders without inventing date exceptions');
            check(await third.locator('input').nth(6).inputValue()==='11','Successful save shows accepted suggestions as actual values');
            await page.reload();await page.locator('[data-status]').filter({hasText:labels.loaded.split('{')[0]}).waitFor();
            check(await page.locator('tbody tr').nth(2).locator('input').first().inputValue()==='11','Accepted suggestions survive reload');
            const partial=page.locator('tbody tr').nth(1),partialInputs=partial.locator('input');
            for(let day=0;day<7;day++)await partialInputs.nth(day).fill(day<4?String(20+day):'');
            await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(JSON.stringify(writes.at(-1).payload.weekdays)==='[20,21,22,23,11,11,11]','Saving four manual days fills the remaining three from suggestions');
            check(calls.at(-1).mode==='product'&&JSON.stringify(calls.at(-1).ids)==='[102]','Missing suggestions are fetched on demand for only the saved product');
            missingDays.add(7);await page.reload();await page.locator('[data-status]').filter({hasText:labels.loaded.split('{')[0]}).waitFor();
            await partialInputs.nth(6).fill('');const beforeMissing=writes.length;
            await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.missing_suggestions.replace('{days}',labels.sunday)}).waitFor();
            check(writes.length===beforeMissing&&await partialInputs.nth(6).getAttribute('aria-invalid')==='true','No-data weekday blocks writes and identifies the missing day');
            check(await partialInputs.first().inputValue()==='20','Missing data preserves manual quantities');
            await partialInputs.nth(6).fill('13');await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.weekdays[6]===13,'Missing-data day can be completed manually');missingDays.clear();
            suggestionByDay[2]=0;await page.reload();await page.locator('[data-status]').filter({hasText:labels.loaded.split('{')[0]}).waitFor();
            await partialInputs.nth(0).fill('0');await partialInputs.nth(1).fill('');await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.weekdays[0]===0&&writes.at(-1).payload.weekdays[1]===0,'Optional explicit zero and zero suggestion are saved as zero');delete suggestionByDay[2];
            suggestionByDay[1]=0;await page.reload();await page.locator('[data-status]').filter({hasText:labels.loaded.split('{')[0]}).waitFor();
            const mandatoryRow=page.locator('tbody tr').first();await mandatoryRow.locator('input').first().fill('');await mandatoryRow.getByRole('button',{name:labels.save,exact:true}).click();await mandatoryRow.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.weekdays[0]===1,'Required products keep minimum one when accepting a zero suggestion');delete suggestionByDay[1];
            statsFail=true;await page.reload();await page.locator('[data-retry]:visible').waitFor();await partialInputs.first().fill('');const beforeFailure=writes.length;
            await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.request_failed}).waitFor();
            check(writes.length===beforeFailure&&await partialInputs.first().inputValue()==='','Failed suggestion request never writes a partial plan');
            statsFail=false;await partial.getByRole('button',{name:labels.save,exact:true}).click();await partial.locator('.wp-row-status').filter({hasText:labels.saved}).waitFor();
            check(writes.at(-1).payload.weekdays[0]===11,'Suggestion save can be retried after a failed request');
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
