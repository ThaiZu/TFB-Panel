// Real Chromium with explicit synthetic HTTP responses, never live panel/API/database writes.
const {chromium}=require('playwright');
const fs=require('fs'), path=require('path'), assert=require('assert/strict');
const root=path.resolve(__dirname,'../..');
(async () => {
    const browser=await chromium.launch({headless:true,args:['--no-sandbox']}); let checks=0;
    const check=(value,message) => {assert(value,message); checks++;};
    async function open(kind,language='en',width=390,change=()=>{},variant='standard',changeBootstrap=()=>{}) {
        const context=await browser.newContext({viewport:{width,height:1000}}), page=await context.newPage();
        const fixture=variant==='reference' ? `${kind}-reference` : kind;
        let html=fs.readFileSync(`/tmp/panel-shop-production-workspace-${fixture}-${language}.html`,'utf8');
        const pattern=/(<script type="application\/json" id="sp-workspace-bootstrap">)(.*?)(<\/script>)/s;
        const seed=JSON.parse(html.match(pattern)[2]);
        if (seed.workspace.tracking?.hourly_format==='grid-v1') {
            const tracking=seed.workspace.tracking;
            for (const line of tracking.lines) line.hourly=line.hourly.map(row=>{
                const [start_at,end_at,kind]=tracking.hourly_grid[row[0]];
                return {start_at,end_at,kind,stock_quantity:row[1],average_spontaneous_quantity:row[2],spontaneous_quantity:row[3],ordered_quantity:row[4],waste_quantity:row[5],received_quantity:row[6]};
            });
            delete tracking.hourly_grid;delete tracking.hourly_format;
        }
        change(seed.workspace); changeBootstrap(seed);
        if (kind==='tracking') {
            const tracking=seed.workspace.tracking,grid=[],indices=new Map();
            for (const line of tracking.lines) line.hourly=line.hourly.map(hour=>{
                const interval=[hour.start_at,hour.end_at || new Date(new Date(hour.start_at).getTime()+3600000).toISOString(),hour.kind],key=JSON.stringify(interval);
                if (!indices.has(key)) {indices.set(key,grid.length);grid.push(interval);}
                return [indices.get(key),hour.stock_quantity,hour.average_spontaneous_quantity ?? null,hour.spontaneous_quantity,hour.ordered_quantity,hour.waste_quantity,hour.received_quantity];
            });
            tracking.hourly_format='grid-v1';tracking.hourly_grid=grid;
        }
        html=html.replace(pattern,(_,a,b,c)=>a+JSON.stringify(seed).replace(/</g,'\\u003c')+c);
        const run={context,page,seed,data:structuredClone(seed.workspace),mode:'success',writes:[],errors:[],prints:0,commits:new Map()};
        page.on('pageerror',error=>run.errors.push(error.message));
        await page.exposeFunction('workspacePrinted',()=>run.prints++);
        await page.addInitScript(()=>{window.print=()=>window.workspacePrinted();});
        await page.route('https://workspace.test/**',async route=>{
            const request=route.request(),url=new URL(request.url());
            if(url.pathname==='/panel/production' && url.searchParams.get('format')==='json') return route.fulfill({json:{success:true,data:run.data}});
            if(url.pathname==='/panel/production') return route.fulfill({contentType:'text/html',body:html});
            if(url.pathname==='/panel/production/events') {run.cursor=url.searchParams.get('cursor'); return route.fulfill({json:{success:true,data:{...run.data.events,events:[],next_cursor:null}}});}
            if(request.method()==='POST' && url.pathname.startsWith('/panel/production/')) {
                const raw=request.postData(), body=JSON.parse(raw); run.writes.push({path:url.pathname,raw,body,csrf:request.headers()['x-csrf-token']});
                if(request.headers()['x-csrf-token']!=='fixture-csrf')return route.fulfill({status:403,json:{success:false,reason:'access'}});
                if(/^\d+$/.test(run.mode))return route.fulfill({status:Number(run.mode),json:{success:false,reason:'invalid',code:'PRODUCTION_REVISION_CONFLICT'}});
                if(run.mode==='validation')return route.fulfill({status:422,json:{success:false,reason:'invalid',validation:{expected_resources_revision:'Invalid or missing value'}}});
                if(run.mode==='malformed')return route.fulfill({json:{success:true,data:{replayed:false}}});
                if(run.commits.has(body.request_id))return route.fulfill({json:{success:true,data:{...run.commits.get(body.request_id),replayed:true}}});
                let result;
                if(url.pathname.endsWith('/resources')) result={...run.data.resources,revision:body.expected_revision+1,config:body.config,persisted:true,warnings:[]};
                else if(url.pathname.endsWith('/simulate')) result={...run.data.schedule,persisted:false,exists:false,id:null,revision:0};
                else if(url.pathname.endsWith('/schedule'))result={...run.data.schedule,revision:3,replayed:false};
                else if(url.pathname.endsWith('/plans') || url.pathname.endsWith('/recalculate') || url.pathname.endsWith('/regenerate')) result={...run.data.plans,revision:10,replayed:false};
                else if(url.pathname.endsWith('/receipts/cycle')) {
                    const receipts=body.lines.map((line,index)=>{const id=`90071992547410${20+index}`,movement=`90071992547410${40+index}`,inventory={id_product:line.id_product,id_product_movement:movement,stock_before:'2.1250',stock_after:'5.1250',last_movement_id:movement},receivedAt=body.received_at ?? `${body.received_local_date}T${body.received_local_time}:00Z`;return {id_receipt:id,id_cycle_line:line.id_cycle_line,id_product:line.id_product,quantity:line.quantity,receipt:{id,id_plan:body.id_plan,id_cycle_line:line.id_cycle_line,original_id_cycle_line:line.id_cycle_line,id_product:line.id_product,quantity:line.quantity,corrected_quantity:line.quantity,received_at:receivedAt,plan_revision:5,actor:{type:'panel',identity_type:'auth_user',id_auth_user:3,id_panel_employee:null},id_product_movement:movement,corrections:[],assignment:null},inventory};});
                    result={shop_id:7,date:run.data.date,id_plan:body.id_plan,id_cycle:body.id_cycle,plan_revision:5,day_revision:7,receipts,warnings:[],replayed:false};
                }
                else if(url.pathname.includes('/receipts')) {
                    const id=url.pathname.match(/\/receipts\/(\d+)\//)?.[1] || '9007199254740995', receipt={...run.data.plans.receipts.find(r=>r.id===id),...(url.pathname.endsWith('/assignment') ? {id_cycle_line:body.id_cycle_line} : {})};
                    const inventory={id_product:101,id_product_movement:'9007199254740996',stock_before:'2.1250',stock_after:'5.1250',last_movement_id:'9007199254740996'};
                    result={shop_id:7,date:run.data.date,id_receipt:id,id_plan:'9007199254740993',plan_revision:5,day_revision:7,receipt,inventory:url.pathname.endsWith('/assignment') ? null : inventory,warnings:[],...inventory,id_cycle_line:receipt.id_cycle_line,quantity:'3.0000',received_at:receipt.received_at,actor:receipt.actor,replayed:false};
                }
                else if(url.pathname.endsWith('/sales/retry')) result={shop_id:7,date:run.data.date,applied:3,new_movements:1,shared_movements:1,excluded:1,
                    skipped:[{id_event:'9007199254741010',id_product:101,code:'INSUFFICIENT_STOCK'}],remaining:1,day_revision:9,day_status:'reconciliation_required',replayed:false};
                else if(url.pathname.endsWith('/waste')) result={id_document:'9007199254741044',date:run.data.date,day_revision:7,lines:[],replayed:false};
                else result={...run.data.closing,id_closing:'9007199254741022',day_status:'closed',closing_revision:2,day_revision:7,replayed:false};
                if(run.invalidRetryReplay && url.pathname.endsWith('/sales/retry')) delete result.replayed;
                if(body.request_id) run.commits.set(body.request_id,structuredClone(result));
                if(run.mode==='commit-lost')return route.abort('failed');
                return route.fulfill({json:{success:true,data:result}});
            }
            if(url.pathname.startsWith('/panel/assets/')) {const file=path.join(root,'public',url.pathname.slice('/panel/'.length)); if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
            return route.fulfill({status:404,body:'missing synthetic fixture'});
        });
        await page.goto(`https://workspace.test/panel/production?page=${kind}&date=2026-10-05`);
        await page.locator('[data-production-workspace]').waitFor();
        return run;
    }
    const message=state=>state.locator('[role=status]').first();
    const finish=async run=>{check(run.errors.length===0,'No browser errors: '+run.errors.join(';'));await run.context.close();};
    try {
        for(const language of ['en','pl','fr','it','nl'])for(const kind of ['plan','tracking','closing','ovens']) {
            const width=language==='en'?1440:language==='fr'?768:390, run=await open(kind,language,width,kind==='plan' ? w=>{w.settings.catalog.products=[];} : undefined),{page,seed}=run;
            check(await page.locator('h1').textContent()===seed.translations['tab_'+kind],'Localized heading '+language+kind);
            check(await page.locator('.sp-tabs .sp-tab--disabled').evaluate((node,title)=>node.getAttribute('aria-disabled')==='true'&&!node.hasAttribute('href')&&node.getAttribute('title')===title,seed.translations.ovens_temporarily_unavailable),'Oven schedule is visibly disabled without removing the future page '+language+kind);
            check(await page.evaluate(()=>!window.spXss && !document.querySelector('.sp-production img')),'Escaped product text/script');
            check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'No page horizontal overflow '+kind+language);
            check(run.writes.length===0,'Viewing is read-only');
            const print=page.locator('[data-print]');
            if(kind==='tracking') check(await print.count()===0,'Tracking omits the non-operational print action');
            else { await print.click(); await page.waitForTimeout(20); check(run.prints===1 && run.writes.length===0,'Print never posts'); }
            await page.emulateMedia({media:'print'}); check(await page.locator('[data-submit]').first().evaluate(n=>getComputedStyle(n).display)==='none','Print hides commands');
            if(kind==='ovens')check(await page.locator('.sp-gantt-bar').count()===1,'Actual DTO intervals produce Gantt geometry');
            if(kind==='ovens')check(await page.locator('[data-section=resources]').count()===1 && await page.locator('[data-technology]').count()===1,'Ovens page owns the resources and preparation configuration');
            if(kind==='tracking')check(await page.locator('[data-tracking]').evaluate(node=>{const action=node.querySelector('[data-open-waste-modal]'),table=node.querySelector('[data-tracking-hourly]');return action!==null&&table!==null&&(action.compareDocumentPosition(table)&Node.DOCUMENT_POSITION_FOLLOWING)!==0; }) && await page.locator('[data-readiness]').isHidden() && await page.locator('[data-tracking]').textContent().then(text=>!text.includes(seed.translations.as_of)),'Tracking leads with the waste action and an hourly monitoring table without technical activation or snapshot time');
            if(kind==='plan')check(await page.locator('[data-readiness]').isHidden(),'Plan hides the technical activation and day-status line');
            if(kind==='closing') {
                const form=page.locator('[data-command=closing]'), closingTable=form.locator('.sp-closing-table');
                check(await page.locator('[data-readiness]').isHidden() && !(await page.locator('[data-closing]').textContent()).includes('1.0000') && await form.locator('[data-closing-hero] .sp-closing-hero-card').count()===4
                    && await closingTable.evaluate(table=>table.querySelectorAll('thead th').length===11&&table.querySelectorAll('.sp-closing-category').length===1)
                    && await form.locator('[data-input=counted_quantity]').inputValue()==='2.125' && await form.locator('[data-input=keep_quantity]').inputValue()==='2.125' && await form.locator('[data-input=new_waste_quantity]').inputValue()==='0' && await closingTable.locator('.sp-tracking-life-badge').textContent()==='SSL',
                'Closing presents one reference-style sheet with four summaries and an editable, prefilled proposal');
            }
            if(kind==='plan')check(await page.locator('[data-plan-explanation]').textContent().then(v=>v.includes(seed.translations.forecast_completeness_unverified)&&v.includes(seed.translations.plan_spontaneous_explanation)&&v.includes(seed.translations.plan_safety_source.replace('{pct}','10%'))&&v.includes(seed.translations.plan_j7_explanation)) && await page.locator('[data-command=plan] .sp-plan-reference-table').evaluate((table,t)=>table.querySelectorAll('thead tr').length===3&&getComputedStyle(table.tHead).position==='sticky'&&table.querySelectorAll('tbody tr').length===3&&table.querySelector('[data-input=planned_quantity]')?.type==='number'&&table.textContent.includes(t.plan_product_category)&&table.textContent.includes(t.plan_j7_reference)&&table.textContent.includes(t.average_spontaneous_demand)&&table.textContent.includes('8')&&table.textContent.includes(t.plan_safety_formula.replace('{pct}','10%').replace('{demand}','10')),seed.translations) && await page.locator('[data-command=plan] .sp-plan-date-heading').evaluate((heading,t)=>heading.tagName==='TH'&&heading.textContent===t.plan_creating_for_day.replace('{date}','05-10-2026')&&getComputedStyle(heading).textAlign==='center',seed.translations) && await page.locator('[data-command=plan] [data-plan-product-search]').count()===1 && await page.locator('[data-command=plan] [data-plan-hide-zero]').count()===1 && await page.locator('[data-forecast] .sp-plan-excluded-products').evaluate((details,t)=>details.open===false&&details.querySelector('summary')?.textContent===t.excluded_products,seed.translations) && await page.locator('[data-forecast]').textContent().then(v=>v.includes(seed.translations.exclusion_reason_weighted_unsupported)&&!v.includes('weighted_unsupported')&&!v.includes(seed.translations.hourly)&&!v.includes('10.0000')&&!v.includes(seed.translations.prepare_tomorrow)) && await page.locator('[data-unallocated]').count()===0,'Plan joins the four-week spontaneous-sales average, transparent safety-stock formula and editable proposal');
            if(kind==='plan')check(await page.locator('[data-weekly-plan-pdf]').count()===1 && await page.locator('[data-weekly-plan-pdf]').textContent().then(v=>v===seed.translations.weekly_plan_pdf),'Plan exposes a separate weekly PDF action');
            if(kind==='plan') { const input=page.locator('[data-command=plan] [data-input=planned_quantity]'); await input.fill('17'); check((await page.locator('[data-command=plan] .sp-plan-reference-table tfoot').textContent()).includes('17'),'Plan category/day totals follow a manual cycle edit'); }
            await finish(run);
        }
        {
            const run=await open('plan','en',390,()=>{},'standard',seed=>delete seed.translations.plan_creating_for_day),{page}=run;
            check(await page.locator('[data-command=plan] .sp-plan-date-heading').textContent()==='Plan for: 05-10-2026','Plan remains available with a service-worker-cached translation bootstrap');await finish(run);
        }
        {
            const run=await open('plan','en'),{page}=run,table=page.locator('[data-command=plan] .sp-plan-reference-table');
            const sticky=await table.evaluate(node=>{const scroll=node.parentElement;scroll.style.maxHeight='120px';scroll.scrollTop=100;const head=node.tHead.getBoundingClientRect(),box=scroll.getBoundingClientRect();return {scrollTop:scroll.scrollTop,headerTop:head.top,scrollTopEdge:box.top};});
            check(sticky.scrollTop>0&&Math.abs(sticky.headerTop-sticky.scrollTopEdge)<1,'Plan header remains visible while the table itself scrolls');await finish(run);
        }
        {
            const run=await open('plan','en'),{page,seed}=run,orders=page.locator('[data-orders]'),products=orders.locator('.sp-plan-order-products');
            check(await orders.locator('table').first().textContent().then(text=>text.includes('45')&&text.includes('05-10-2026 10:00')&&text.includes(seed.translations.order_status_new)) && await products.evaluate(details=>details.open===false),'Orders show the selected local pickup time and a translated status without browser timezone conversion');
            await products.locator('summary').click();
            check(await products.locator('table').textContent().then(text=>text.includes(seed.workspace.settings.catalog.products[0].name)&&text.includes('2')),'An order expands to a compact product-and-quantity table');await finish(run);
        }
        {
            const run=await open('closing','en',390,w=>{
                const source=w.closing.lines[0];
                w.closing.lines.push({...source,id_product:102,id_category:10,name:'Medium-life closing',current_stock:'4.0000',calculated_remaining:'4.0000',expected_last_movement_id:'9007199254741098'});
                w.closing.lines.push({...source,id_product:103,id_category:11,name:'Zero long-life closing',current_stock:'0.0000',calculated_remaining:'0.0000',expected_last_movement_id:'9007199254741099'});
            }),{page}=run,table=page.locator('.sp-closing-table');
            check(await table.locator('[data-closing-line="103"]').count()===0 && await table.locator('[data-closing-line]').evaluateAll(rows=>rows.filter(row=>!row.hidden).map(row=>row.dataset.closingLine).join(','))==='101,102','Closing omits zero calculated stock while keeping positive rows');
            await page.locator('[data-closing-shelf-filter=MSL]').evaluate(input=>{input.checked=true;input.onchange();});
            const visible=await table.locator('[data-closing-line]').evaluateAll(rows=>rows.filter(row=>!row.hidden).map(row=>row.dataset.closingLine).join(','));
            check(visible==='102','Closing shelf-life filters support a selected product type: '+visible);
            await finish(run);
        }
        {
            const run=await open('ovens'),{page,seed}=run,resources=page.locator('[data-section=resources]'),name=resources.locator('[data-field="resources.ovens.0.name"]');
            await name.fill('Oven saved from ovens page'); await resources.locator('[data-save]').click(); await resources.locator('[data-notice]').filter({hasText:seed.translations.saved}).waitFor();
            check(run.writes.length===1 && run.writes[0].path.endsWith('/resources') && run.writes[0].body.config.ovens[0].name==='Oven saved from ovens page','Ovens page saves resources independently');
            await page.locator('[data-save-status-close]').click();
            await name.fill('Draft after resource conflict'); run.mode='409'; await resources.locator('[data-save]').click();
            await resources.locator('[data-rebase]').waitFor({state:'visible'}); await page.locator('[data-save-status-close]').click();
            run.data.resources.revision=8;
            const refresh=page.waitForRequest(request=>request.url().includes('format=json'));
            page.once('dialog',dialog=>dialog.accept()); await resources.locator('[data-rebase]').click();
            check(new URL((await refresh).url()).searchParams.get('page')==='ovens','Resource rebase reads the workspace that still contains resources');
            await resources.locator('[data-notice]').filter({hasText:seed.translations.rebased}).waitFor();
            check(await name.inputValue()==='Draft after resource conflict','Resource rebase preserves the draft');
            run.mode='success'; await resources.locator('[data-save]').click();
            await resources.locator('[data-notice]').filter({hasText:seed.translations.saved}).waitFor();
            check(run.writes.at(-1).body.expected_revision===8,'Resource retry uses the refreshed revision');
            await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>{const source=w.plans.cycles[0].lines[0];w.plans.cycles[0].lines.push({...source,id_product:102,planned_quantity:'0.0000'});w.plans.lines[0].name='Search plan product';w.plans.lines.push({...w.plans.lines[0],id_product:102,name:'Zero plan product',planned_quantity:'0.0000',produced_quantity:'0.0000',remaining_quantity:'0.0000'});}),{page,seed}=run,t=seed.translations,form=page.locator('[data-command=plan]'),qty=form.locator('[data-input=planned_quantity]');
            const hideZero=form.locator('[data-plan-hide-zero]');
            check(await hideZero.isChecked(),'Plan hides zero-quantity products by default');
            const search=form.locator('[data-plan-product-search]'); await search.fill('search plan');
            check(await form.locator('.sp-plan-product-row').count()===1 && await search.evaluate(input=>document.activeElement===input) && run.writes.length===0,'Plan search filters product rows locally without losing focus');
            await search.fill('');
            await hideZero.click();
            check(!(await hideZero.isChecked()) && await form.locator('[data-input=planned_quantity]').count()===2 && run.writes.length===0,'Plan can reveal zero-quantity products without changing the plan');
            await hideZero.click();
            await qty.fill('17.0000'); run.mode='422'; await form.locator('[data-submit]').click(); await message(form).filter({hasText:t.invalid}).waitFor();
            check(await qty.inputValue()==='17.0000','422 preserves exact decimal draft');
            await page.locator('[data-refresh]').click(); check(await page.locator('[data-workspace-notice]').textContent()===t.refresh_blocked,'Refresh does not overwrite dirty input');
            page.once('dialog',d=>d.accept()); await form.locator('[data-discard]').click();
            check(await qty.inputValue()==='12' && run.writes.length===1,'Explicit draft discard resets form without a write'); await qty.fill('17.0000');
            run.mode='409';await form.locator('[data-submit]').click();await form.locator('[data-review]').waitFor({state:'visible'});
            check(await form.locator('[data-submit]').isDisabled(),'409 prevents blind retry with changed preconditions');
            run.data.plans.revision=9;run.data.plans.cycles[0].lines[0].planned_quantity='99.0000';
            page.once('dialog',d=>d.accept());await form.locator('[data-review]').click();await message(form).filter({hasText:t.reviewed}).waitFor();
            check(await qty.inputValue()==='17.0000','Explicit conflict review preserves entered quantities');
            run.mode='commit-lost';const before=run.writes.length;
            await form.evaluate(f=>{f.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}));f.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}));});
            const connectionError=t.operation_connection_error || 'The server could not be reached. The operation may still have been saved. Retry the original request to check the outcome.';
            await message(form).filter({hasText:connectionError}).waitFor();const raw=run.writes.at(-1).raw;
            check(run.writes.length===before+1 && await qty.isDisabled(),'One request for double click, uncertain outcome locks editor');
            check(await form.locator('[data-discard]').isDisabled(),'Cannot discard an uncertain command');
            check(run.writes.at(-1).body.expected_revision===9 && run.writes.at(-1).body.cycles[0].lines[0].planned_quantity==='17.0000','Reviewed revision and untouched draft transported');
            check(run.writes.at(-1).csrf==='fixture-csrf' && !('shop_id' in run.writes.at(-1).body),'CSRF and no shop override');
            page.once('dialog',d=>d.accept());await page.reload();await form.locator('[data-retry]').waitFor({state:'visible'});
            check(await qty.inputValue()==='17' && await qty.isDisabled(),'Reload retains immutable pending draft');
            run.mode='success';await form.locator('[data-retry]').click();await message(form).filter({hasText:t.replayed}).waitFor();
            check(run.writes.at(-1).raw===raw,'Post-commit timeout retry byte-identical including UUID');
            await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>{w.forecast.plan_products.find(row=>row.id_product===101).availability_periods=[
                {id:11,name:'Tomorrow selection',description:'Begins tomorrow',start_date:'2026-10-06',end_date:'2026-10-20',is_recurring:false,is_active:true},
                {id:12,name:'Duplicate selection',description:'Same window',start_date:'2026-10-06',end_date:'2026-10-20',is_recurring:false,is_active:true},
                {id:13,name:'Later selection',description:'Outside window',start_date:'2026-10-07',end_date:'2026-10-20',is_recurring:false,is_active:true},
            ];}),{page,seed}=run,table=page.locator('[data-command=plan] .sp-plan-reference-table');
            const badges=table.locator('.sp-plan-availability-badge');
            check(await table.locator('.sp-plan-product-row').count()===1 && await badges.count()===1 && (await badges.textContent()).includes('Tomorrow selection / Duplicate selection') && (await badges.textContent()).includes(seed.translations.plan_availability_tomorrow),'Plan shows a next-day availability badge once for duplicated complete overlaps');await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>{w.forecast.plan_products.find(row=>row.id_product===101).availability_periods=[
                {id:14,name:'Later selection',start_date:'2026-10-07',end_date:'2026-10-20',is_recurring:false,is_active:true},
            ];});
            check(await run.page.locator('[data-command=plan] .sp-plan-product-row').count()===0,'Plan omits products unavailable today and tomorrow');await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>w.forecast.warnings.push({code:'FUTURE_STOCK_UNCONFIRMED',id_product:1110103,details:[]},{code:'STOCK_UNINITIALIZED',id_product:1200001,details:[]}));
            check((await run.page.locator('[data-global-warnings]').textContent()).match(/FUTURE_STOCK_UNCONFIRMED|STOCK_UNINITIALIZED/)===null,'Technical stock-confirmation warnings remain hidden in the workspace');await finish(run);
        }
        {
            const run=await open('tracking','en',390,w=>w.tracking.alerts.push({code:'RECOOK_UNKNOWN',id_product:101,details:{reason:'PHYSICAL_OR_DEMAND_DATA_INCOMPLETE'}}));
            check(!(await run.page.locator('[data-global-warnings]').textContent()).includes('RECOOK_UNKNOWN')&&!(await run.page.locator('[data-tracking]').textContent()).includes(run.seed.translations.recook),'Unknown recook advisory remains hidden in the workspace');await finish(run);
        }
        {
            const run=await open('tracking','en',390,w=>w.tracking.warnings.push({code:'TRACKING_PRODUCT_EXCLUDED',id_product:101,details:[]}));
            const message=await run.page.locator('[data-global-warnings]').textContent(),product=run.seed.workspace.settings.catalog.products.find(row=>row.id_product===101).name;
            check(message.includes(run.seed.translations.tracking_product_excluded.replace('{product}',product))&&!message.includes('TRACKING_PRODUCT_EXCLUDED'),'Tracking exclusion warning is user-facing');await finish(run);
        }
        {
            const run=await open('tracking','en',1280,w=>{w.tracking.as_of='2026-10-05T13:34:00Z';w.tracking.lines[0].hourly.push(
                {start_at:'2026-10-05T04:00:00+02:00',kind:'actual',stock_quantity:'3.0000',spontaneous_quantity:'0.0000',average_spontaneous_quantity:'0.0000',ordered_quantity:'0.0000',waste_quantity:'0.0000',received_quantity:'0.0000'},
                {start_at:'2026-10-05T21:00:00+02:00',kind:'projected',stock_quantity:'1.0000',spontaneous_quantity:'0.0000',average_spontaneous_quantity:'0.0000',ordered_quantity:'0.0000',waste_quantity:'0.0000',received_quantity:'0.0000'},
                {start_at:'2026-10-05T15:00:00+02:00',kind:'actual',stock_quantity:'42.0000',spontaneous_quantity:'0.0000',average_spontaneous_quantity:'0.0000',ordered_quantity:'0.0000',waste_quantity:'0.0000',received_quantity:'0.0000'},
                {start_at:'2026-10-05T13:00:00Z',kind:'projected',stock_quantity:'99.0000',spontaneous_quantity:'0.0000',average_spontaneous_quantity:'0.0000',ordered_quantity:'0.0000',waste_quantity:'0.0000',received_quantity:'0.0000'}
            );},'reference'),{page}=run;
            const cycles=page.locator('[data-tracking-cycle]');
            check(await cycles.count()===2,'Tracking presents one card for each planned production cycle');
            const morning=page.locator('[data-tracking-cycle="morning"]'),afternoon=page.locator('[data-tracking-cycle="afternoon"]');
            check(await morning.textContent().then(v=>v.includes('Morning')&&v.includes('18')&&v.includes('2')) && await afternoon.textContent().then(v=>v.includes('Afternoon')&&v.includes('6')),'Cycle cards show their window and planned versus validated output');
            check(await morning.locator('[data-cycle-receipt]').count()===1 && await afternoon.locator('[data-cycle-receipt]').count()===0,'Only a cycle with remaining planned output exposes its receipt action');
            const hourly=page.locator('[data-tracking-hourly]');
            check(await hourly.count()===1 && await hourly.textContent().then(v=>v.includes('7 h')&&v.includes('8 h')&&v.includes('13 h')),'Tracking hourly view includes compact actual and projected hour labels');
            check(await hourly.locator('thead').textContent().then(v=>!v.includes('04:00')&&!v.includes('21:00')),'Tracking limits displayed hours to 05:00–20:00 in the shop timezone');
            check(await hourly.locator('thead th').evaluateAll(nodes=>nodes.filter(node=>node.textContent.trim()==='15 h').length)===1 && await hourly.locator('thead th.is-current').count()===1 && await hourly.locator('tbody .sp-tracking-product-row').evaluateAll(rows=>rows.some(row=>row.textContent.includes('42')&&!row.textContent.includes('99'))),'Tracking renders the current local hour once and prefers an actual value over a duplicate projection');
            const historicalAverage=page.locator('[data-tracking-historical-average]');
            check(await historicalAverage.isChecked() && await hourly.locator('.sp-tracking-average-row').count()===3 && await hourly.textContent().then(v=>v.includes(run.seed.translations.tracking_historical_average)&&v.includes('3')),'Tracking shows the historical hourly average under each product by default');
            check(await hourly.locator('.sp-tracking-average-row').first().locator('.sp-tracking-sub-label').count()===1 && await hourly.locator('.sp-tracking-average-row').first().locator('.sp-tracking-sub-total').count()===1 && await hourly.locator('.sp-tracking-average-row .sp-tracking-hour').first().evaluate(node=>getComputedStyle(node).textAlign)==='center','Tracking uses a compact, centered hourly average directly under hourly stock');
            const tableIdentity=await hourly.evaluate(node=>{node.dataset.trackingIdentity='stable';return node.dataset.trackingIdentity;});
            await historicalAverage.click();
            check(!(await historicalAverage.isChecked()) && await hourly.locator('.sp-tracking-average-row:visible').count()===0 && await page.locator('[data-tracking-hourly]').evaluate(node=>node.dataset.trackingIdentity)===tableIdentity && await hourly.locator('.sp-tracking-product-row').first().locator('td').first().evaluate(node=>{const style=getComputedStyle(node);return Number.parseFloat(style.paddingBottom)>=9&&style.borderBottomWidth==='1px';}),'Historical hourly averages are hidden locally without recreating the table or collapsing the product/badge spacing');
            const hourlySales=page.locator('[data-tracking-hourly-sales]'); await hourlySales.click();
            check(await hourlySales.isChecked() && await hourly.locator('.sp-tracking-sales-row:visible').count()===3 && await page.locator('[data-tracking-hourly]').evaluate(node=>node.dataset.trackingIdentity)===tableIdentity,'Hourly sales are shown without recreating the table');
            const shelfLife=page.locator('[data-tracking-shelf-life]');
            check(await shelfLife.evaluateAll(nodes=>nodes.map(node=>node.dataset.trackingShelfLife).sort().join(',')==='LSL,MSL,SSL') && await shelfLife.nth(0).textContent().then(v=>v.includes('reference')) && await shelfLife.nth(1).textContent().then(v=>v.includes('reference')) && await shelfLife.nth(2).textContent().then(v=>v.includes('reference')),'Tracking retains the shelf-life type for every displayed product');
            check(await hourly.locator('.sp-tracking-category-row').count()>=1 && await shelfLife.first().locator('.sp-tracking-product').evaluate(node=>{const children=[...node.children];return children[0]?.tagName==='STRONG'&&children[1]?.classList.contains('sp-tracking-life-badge')&&children.length===2;}),'Tracking groups products under category rows and keeps only the shelf-life badge below the product name');
            const shelfSummary=page.locator('[data-tracking-shelf-summary]');
            check(await shelfSummary.evaluateAll(nodes=>nodes.map(node=>node.dataset.trackingShelfSummary).join(',')==='SSL,MSL,LSL') && await hourly.locator('.sp-tracking-shelf-row').count()===0 && await hourly.locator('thead').textContent().then(v=>v.includes(run.seed.translations.tracking_carryover)&&v.includes(run.seed.translations.received_quantity)&&v.includes(run.seed.translations.sold_quantity)&&v.includes(run.seed.translations.current_stock)),'Tracking uses a shelf-life summary above one category-grouped hourly table');
            const alertsOnly=page.locator('[data-tracking-alerts-only]');
            check(await alertsOnly.isChecked()===false,'Alert-only filter is initially disabled');
            const visibleBefore=await hourly.locator('tbody tr:visible').count(); await alertsOnly.click();
            check(await alertsOnly.isChecked() && (await hourly.locator('tbody tr:visible').count())<visibleBefore && run.writes.length===0,'Alert-only filter hides healthy products locally without creating a command');
            const waste=page.locator('[data-open-waste-modal]');
            check(await waste.evaluate(node=>{const hourly=node.closest('[data-tracking]').querySelector('[data-tracking-hourly]');return node.classList.contains('sp-primary-action') && hourly!==null && (node.compareDocumentPosition(hourly)&Node.DOCUMENT_POSITION_FOLLOWING)!==0;}),'Waste reporting remains a prominent action before the hourly monitoring table');
            await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>w.forecast.warnings.push({code:'LEGACY_WASTE_TIMESTAMP',id_product:101,details:{date:'2026-10-02'}}));
            const message=await run.page.locator('[data-global-warnings]').textContent();
            const product=run.seed.workspace.settings.catalog.products.find(row=>row.id_product===101).name;
            check(message.includes(run.seed.translations.legacy_waste_timestamp.replace('{product}',product).replace('{date}','2026-10-02'))&&!message.includes('LEGACY_WASTE_TIMESTAMP'),'Legacy waste warning is user-facing');await finish(run);
        }
        {
            const run=await open('tracking','en',390,w=>{w.tracking.alerts=[{code:'UNRECEIVED_CYCLE',id_product:101,details:{id_cycle_line:'986'}}];}),{page}=run;
            check(await page.locator('[data-tracking]').textContent().then(text=>!text.includes('UNRECEIVED_CYCLE')&&!text.includes('986')),'Tracking hides unreconciled-cycle implementation warnings from the operator');await finish(run);
        }
        {
            const run=await open('closing','fr',390,w=>w.closing.warnings=[{code:'TRACKING_PRODUCT_EXCLUDED',id_product:101,details:[]}]);
            check(await run.page.locator('[data-global-warnings]').textContent().then(value=>!value.includes(run.seed.translations.tracking_product_excluded)),'Closing hides non-trackable product notices');await finish(run);
        }
        {
            const run=await open('plan'),{page,seed}=run,recalculate=page.locator('[data-command=recalculate]'),regenerate=page.locator('[data-command=regenerate]'),plan=page.locator('[data-command=plan]'),action=page.locator('[data-recalculate-plan-action]'),regenerateAction=page.locator('[data-regenerate-plan-action]');
            check(await action.count()===1 && await action.evaluate(button=>button.form?.dataset.command==='recalculate') && await regenerateAction.count()===1 && await regenerateAction.evaluate(button=>button.form?.dataset.command==='regenerate') && await plan.locator('.sp-actions').evaluate(actions=>actions.contains(document.querySelector('[data-recalculate-plan-action]'))&&actions.contains(document.querySelector('[data-regenerate-plan-action]'))) && await page.locator('[data-discard]').count()===1 && await plan.locator('[data-discard]').textContent()===seed.translations.discard_draft,'Safe redistribution and confirmed forecast regeneration are placed beside the plan save action without duplicating discard');
            await action.click();await message(recalculate).filter({hasText:seed.translations.operation_saved}).waitFor();
            page.once('dialog',dialog=>dialog.accept());await regenerateAction.click();await message(regenerate).filter({hasText:seed.translations.operation_saved}).waitFor();
            check(await recalculate.locator('.sp-operation-result').count()===0 && await regenerate.locator('.sp-operation-result').count()===0 && run.writes.some(write=>write.path.endsWith('/regenerate')),'Plan redistribution and confirmed forecast regeneration do not expose technical JSON to the operator');await finish(run);
        }
        {
            const run=await open('plan'),{page,seed}=run,recalculate=page.locator('[data-command=recalculate]'),action=page.locator('[data-recalculate-plan-action]');
            run.mode='commit-lost'; await action.click();
            const connectionError=seed.translations.operation_connection_error || 'The server could not be reached. The operation may still have been saved. Retry the original request to check the outcome.';
            await message(recalculate).filter({hasText:connectionError}).waitFor();
            const raw=run.writes.at(-1).raw;
            check(await recalculate.locator('[data-retry]').isVisible() && await action.isDisabled(),'An interrupted recalculation keeps one immutable request and exposes its retry action');
            page.once('dialog',dialog=>dialog.accept()); await page.reload();
            const recoveryAction=page.locator('[data-recalculate-recovery-action]');
            const pending=page.locator('.sp-plan-recalculate-pending');
            check(await recoveryAction.isVisible() && !await recoveryAction.isDisabled() && await pending.isVisible() && await action.isHidden(),'After a reload, a pending recalculation is shown as a clear recovery action instead of a disabled loading button');
            run.mode='success'; await recoveryAction.click(); await message(recalculate).filter({hasText:seed.translations.replayed}).waitFor();
            check(run.writes.at(-1).raw===raw,'Recalculation retry transports the byte-identical original request'); await finish(run);
        }
        {
            const run=await open('plan'),{page,seed}=run,recalculate=page.locator('[data-command=recalculate]'),action=page.locator('[data-recalculate-plan-action]');
            run.mode='validation'; await action.click();
            const field=seed.translations.validation_expected_resources_revision || 'production resources version';
            await message(recalculate).filter({hasText:field}).waitFor();
            check(await message(recalculate).textContent().then(text=>text.includes(field)&&!text.includes('PRODUCTION_INPUT_INVALID')),'Recalculation displays the user-facing validation field instead of an opaque API code');
            await finish(run);
        }
        {
            const run=await open('plan'),{page,seed}=run,action=page.locator('[data-recalculate-plan-action]');
            const staleKey=`shop-production:v2:${seed.draftScope}:${run.data.settings.shop_id}:${run.data.date}:recalculate`;
            await page.evaluate(([key])=>sessionStorage.setItem(key,JSON.stringify({body:{request_id:'obsolete'},raw:{},pending:null,dirty:true,conflict:false,completed:false,endpoint:'plans/9007199254740993/recalculate',operation:'recalculate',uncertain:false})),[staleKey]);
            await page.reload();
            check(!await action.isDisabled(),'A rejected old recalculation draft is discarded on reload instead of disabling the current action');
            await action.click();
            const body=run.writes.at(-1).body;
            check(Number.isInteger(body.expected_revision)&&Number.isInteger(body.expected_settings_revision)&&Number.isInteger(body.expected_resources_revision),'Fresh recalculation after a rejected recovery uses all current revision preconditions');
            await finish(run);
        }
        {
            const run=await open('plan'),{page,seed}=run,recalculate=page.locator('[data-command=recalculate]'),action=page.locator('[data-recalculate-plan-action]');
            run.mode='commit-lost'; await action.click();
            await message(recalculate).filter({hasText:seed.translations.operation_connection_error || 'The server could not be reached.'}).waitFor();
            page.once('dialog',dialog=>dialog.accept()); await page.reload();
            const recoveryAction=page.locator('[data-recalculate-recovery-action]');
            run.mode='validation'; await recoveryAction.click();
            const field=seed.translations.validation_expected_resources_revision || 'production resources version';
            await message(recalculate).filter({hasText:field}).waitFor();
            check(await action.isVisible() && !await action.isDisabled() && await recoveryAction.isHidden(),'A rejected old recovery discards only that stale request and restores a fresh recalculation action');
            await finish(run);
        }
        {
            const run=await open('plan','en',390,w=>{
                w.settings.config.cycles=[
                    {...w.settings.config.cycles[0],share_pct:'50.0000'},
                    {key:'c2',name:'Later',start:'12:00',end:'24:00',share_pct:'50.0000',id_sales_daypart:null},
                ];
                w.settings.config.weekdays=w.settings.config.weekdays.map(day=>({...day,cycle_count:2}));
                w.settings.config.categories[0]={...w.settings.config.categories[0],cycle_keys:['c1','c2']};
            }),{page,seed}=run;
            const expected=seed.translations.plan_cycles_changed || 'The number of production cycles has changed. Recalculate the plan to refresh its allocation.';
            const notice=page.locator('.sp-plan-cycle-change-notice');
            check(await notice.count()===1 && (await notice.textContent()).includes(expected),'Plan shows a clear, dedicated warning when its saved cycle topology no longer matches current Parameters');
            await finish(run);
        }
        {
            const run=await open('tracking','en',768,w=>{w.events.next_cursor='9007199254741999';const r={...w.plans.receipts[0],id:'9007199254741005',id_cycle_line:null,original_id_cycle_line:null};w.plans.receipts.push(r);w.plans.unallocated_receipts=[r];});
            const {page,seed}=run,t=seed.translations,form=page.locator('[data-cycle-receipt]');
            const assignment=page.locator('[data-command="assignment-9007199254741005"]');await assignment.locator('select').selectOption('9007199254740994');await assignment.locator('[data-submit]').click();await message(assignment).filter({hasText:t.operation_saved}).waitFor();
            check(run.writes.at(-1).body.id_cycle_line==='9007199254740994' && !('quantity' in run.writes.at(-1).body),'Assignment is relation only, no new quantity');
            await page.locator('[data-events] button').click();check(run.cursor==='9007199254741999','Event cursor retains BIGINT');
            const quantity=form.locator('[data-input=cycle_quantity]').first();await quantity.fill('3.0000'); run.mode='401';await form.locator('[data-submit]').click();await message(form).filter({hasText:t.session}).waitFor();
            check(await quantity.inputValue()==='3.0000' && await form.locator('[data-input=received_local_date]').count()===1 && await form.locator('[data-input=received_local_hour]').count()===1 && await form.locator('[data-input=received_local_minute]').count()===1,'Cycle receipt uses simple local date and time controls and preserves drafts after 401');
            run.mode='403';await form.locator('[data-submit]').click();await message(form).filter({hasText:t.access}).waitFor();
            check(await quantity.inputValue()==='3.0000','403 retains a cycle-receipt draft');
            const serverUnavailable=t.operation_server_unavailable || 'The server did not confirm the operation result. Retry the original request to check the outcome.';
            const invalidResponse=t.operation_response_invalid || 'The server returned an invalid response. Retry the original request to check the outcome.';
            run.mode='500';await form.locator('[data-submit]').click();await message(form).filter({hasText:serverUnavailable}).waitFor();const raw=run.writes.at(-1).raw;
            run.mode='503';await form.locator('[data-retry]').click();await message(form).filter({hasText:serverUnavailable}).waitFor();check(run.writes.at(-1).raw===raw,'503 retains original cycle-receipt command');
            run.mode='malformed';await form.locator('[data-retry]').click();await message(form).filter({hasText:invalidResponse}).waitFor();check(await quantity.isDisabled(),'Malformed cycle receipt success is not accepted');
            run.mode='success';await form.locator('[data-retry]').click();await page.waitForTimeout(25);
            const body=run.writes.at(-1).body;check(body.id_plan==='9007199254740993' && body.id_cycle==='9007199254741000' && body.lines[0].id_cycle_line==='9007199254740994' && body.lines[0].expected_last_movement_id==='9007199254740996' && body.received_local_date==='2026-10-05' && body.received_local_time==='08:00' && !('received_at' in body),'Cycle receipt preserves BIGINTs and sends a shop-local date/time instead of a browser-calculated offset');
            check(body.lines.length===1 && body.lines[0].expected_stock==='2.1250' && body.lines[0].quantity==='3.0000','Cycle receipt carries a physical-stock precondition for every unconfirmed line');
            const trackingText=await page.locator('[data-tracking]').textContent();
            check(trackingText.includes('5.125') && await page.locator('[data-cycle-receipt] .sp-operation-result').count()===0 && !trackingText.includes(t.uncertain),'Confirmed cycle receipt updates visible stock without raw API JSON or a stale uncertain retry');
            check(await page.locator('[data-tracking-cycle]').first().textContent().then(value=>value.includes('7')),'Confirmed cycle receipt updates the remaining quantity of its cycle');
            await finish(run);
        }
        {
            const run=await open('tracking'),{page,seed}=run,openWaste=page.locator('[data-open-waste-modal]');
            await openWaste.click();const dialog=page.locator('[data-waste-modal]'),form=dialog.locator('[data-command=waste]');
            check(await dialog.evaluate(node=>node.open),'Waste command opens in a modal');
            await form.locator('[data-waste-product]').selectOption('101');
            await form.locator('[data-input=reason]').selectOption('other_waste');
            check(await form.locator('[data-input=comment]').evaluate(node=>node.required),'Other waste requires a comment in the modal');
            await form.locator('[data-input=reason]').selectOption('damage');await form.locator('[data-input=quantity]').fill('1.0000');
            const reload=page.waitForNavigation();await form.locator('[data-submit]').click();await reload;
            const body=run.writes.at(-1).body;
            check(run.writes.at(-1).path.endsWith('/waste')&&body.lines.length===1&&body.lines[0].id_product===101&&body.lines[0].quantity==='1.0000'&&body.lines[0].reason==='damage','Waste modal submits exactly one selected product with stock preconditions');await finish(run);
        }
        {
            const run=await open('closing'),{page,seed}=run,form=page.locator('[data-command=closing]');
            await form.locator('[data-input=counted_quantity]').fill('2.1250');await form.locator('[data-input=keep_quantity]').fill('2.0000');await form.locator('[data-input=new_waste_quantity]').fill('0.1250');await form.locator('[data-input=reason]').selectOption('damage');await form.locator('[data-submit]').click();await message(form).filter({hasText:seed.translations.operation_saved}).waitFor();
            const line=run.writes[0].body.lines[0];check(line.new_waste_quantity==='0.1250' && line.counted_quantity==='2.1250' && !('waste_already_recorded' in line),'Closing exact fractions and no repeated historical waste');await finish(run);
        }
        {
            const run=await open('closing','en',390,w=>{w.closing.id_closing='9007199254741022';w.closing.day_status='reconciliation_required';w.closing.closing_revision=1;Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250'});}),{page}=run,form=page.locator('[data-command=closing-correction]');
            check(await form.locator('[data-input=count_included_event]').inputValue()==='','Late event has no guessed count-inclusion decision');await form.locator('[data-input=reason]').fill('Physical count verified');await form.locator('[data-input=count_included_event]').selectOption('true');await form.locator('[data-submit]').click();await message(form).filter({hasText:run.seed.translations.operation_saved}).waitFor();
            check(run.writes[0].body.event_resolutions[0].id_event==='9007199254741010' && run.writes[0].body.event_resolutions[0].count_included_event===true,'Explicit event decision typed and preserved');await finish(run);
        }
        {
            const run=await open('ovens'),{page,seed}=run,form=page.locator('[data-command=simulate]');
            const proposal={cycles:[{key:'c1',start_at:'2026-10-05T06:00:00+02:00',end_at:'2026-10-06T00:00:00+02:00',lines:[{id_cycle_line:null,id_product:101,planned_quantity:'12.0000'}]}]};
            await form.locator('[data-json=plan]').fill(JSON.stringify(proposal));await form.locator('[data-submit]').click();await message(form).filter({hasText:seed.translations.operation_saved}).waitFor();
            check(run.writes.length===1 && run.writes[0].path.endsWith('/simulate') && !('request_id' in run.writes[0].body),'Simulation invokes only read-only command');
            check(run.writes[0].body.id_plan===null && run.writes[0].body.expected_plan_revision===null && JSON.stringify(run.writes[0].body.plan)===JSON.stringify(proposal),'Explicit unsaved proposal mode, offsets unchanged');
            check(await page.locator('[data-schedule]').textContent().then(v=>v.includes(seed.translations.simulation_only)),'Simulation not presented as saved schedule');
            await form.locator('[data-json=resources]').fill('{broken');page.once('dialog',d=>d.accept());await page.reload();
            check(await form.locator('[data-json=resources]').inputValue()==='{broken','Invalid JSON draft also retained');await finish(run);
        }
        {
            const run=await open('closing'),{page}=run;
            await page.locator('[data-command=closing] [data-input=counted_quantity]').first().fill('2');
            await page.locator('[data-command=sale-retry] [data-submit]').click();
            check(run.writes.length===0 && await page.locator('[data-workspace-notice]').textContent()===run.seed.translations.sale_retry_dirty,'Retry cannot discard other unsaved inventory decisions');
            await finish(run);
        }
        {
            const run=await open('tracking'),{page}=run,form=page.locator('[data-command=sale-retry]');run.invalidRetryReplay=true;
            await form.locator('[data-submit]').click();await message(form).filter({hasText:run.seed.translations.operation_response_invalid}).waitFor();
            check(await form.locator('[data-retry]').isVisible() && await form.locator('li').count()===0,'Incomplete retry identity cannot be reported as a confirmed batch');
            const original=run.writes[0].raw;run.invalidRetryReplay=false;await form.locator('[data-retry]').click();
            await form.locator('li').filter({hasText:run.seed.translations.sale_retry_insufficient}).waitFor();
            check(run.writes[1].raw===original && run.commits.size===1,'Incomplete response is checked using the original request');await finish(run);
        }
        for(const kind of ['tracking','closing']) {
            const run=await open(kind,'pl',390,w=>{
                if(kind==='tracking')w.plans.day_status='reconciliation_required';
                (w.tracking || w.closing).day_status='reconciliation_required';
            }),{page,seed}=run,form=page.locator('[data-command=sale-retry]');
            check(await form.locator('[data-submit]').isEnabled(),'Retry is available for a day requiring reconciliation '+kind);
            await form.locator('[data-submit]').click();await form.locator('p').filter({hasText:seed.translations.sale_retry_insufficient}).count();
            await form.locator('li').filter({hasText:seed.translations.sale_retry_insufficient}).waitFor();
            const body=run.writes[0].body;
            check(run.writes[0].path.endsWith('/sales/retry') && body.date==='2026-10-05' && body.expected_day_revision===6 && typeof body.request_id==='string'
                && Object.keys(body).length===3,'Retry submits only the authenticated day and revision '+kind);
            check(await form.textContent().then(text=>text.includes('9007199254741010')&&text.includes(seed.translations.sale_retry_insufficient)),'Real shortages have a readable result '+kind);
            check(await page.locator('[data-command] [data-submit]').evaluateAll(nodes=>nodes.every(node=>node.disabled)),'Successful retry locks stale inventory forms '+kind);
            check(await page.locator('[data-workspace-notice]').textContent()===seed.translations.sale_retry_refresh && await form.locator('pre').count()===0,'Retry requests refresh without raw API JSON '+kind);
            await finish(run);
        }
        {
            const run=await open('tracking'),{page}=run,form=page.locator('[data-command=sale-retry]');run.mode='commit-lost';
            await form.locator('[data-submit]').click();await form.locator('[data-retry]:visible').waitFor();
            const original=run.writes[0].raw;run.mode='success';
            page.once('dialog',dialog=>dialog.accept());await page.reload();
            await form.locator('[data-retry]').click();await form.locator('li').filter({hasText:run.seed.translations.sale_retry_insufficient}).waitFor();
            check(run.writes.length===2 && run.writes[1].raw===original && run.commits.size===1,'Lost retry response is recovered with the original UUID and body');await finish(run);
        }
        {
            const run=await open('closing','en',390,w=>{w.closing.id_closing='9007199254741022';w.closing.day_status='reconciliation_required';});
            check(await run.page.locator('[data-command=sale-retry] [data-submit]').isDisabled(),'Existing closing keeps retry disabled');await finish(run);
        }
        for(const state of ['NEVER_ACTIVE','PAUSED']) {
            const run=await open('tracking','en',390,w=>{w.readiness.state=state;w.readiness.ready=false;w.readiness.ledger_active=state==='PAUSED';});
            check(await run.page.locator('[data-command] [data-submit]').evaluateAll(nodes=>nodes.every(n=>n.disabled)),'Operational controls blocked '+state);await finish(run);
        }
        const historical=await open('tracking','en',390,w=>{w.plans.today='2026-10-06';w.tracking.today='2026-10-06';});
        check(await historical.page.locator('[data-command]:not([data-command=sale-retry]) [data-submit]').evaluateAll(nodes=>nodes.every(n=>n.disabled)),'Historical receipts blocked');await finish(historical);
        console.log(`PASS ${checks} workspace Chromium checks; four pages/five locales, actual JS, mocked HTTP only. No DB.`);
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
