// Real generated Twig + production JavaScript; exclusively intercepted synthetic HTTP.
const {chromium}=require('playwright'),fs=require('fs'),path=require('path'),assert=require('assert/strict');
const root=path.resolve(__dirname,'../..');
(async()=>{
    const browser=await chromium.launch({headless:true,args:['--no-sandbox']});let checks=0;
    const check=(ok,message)=>{assert(ok,message);checks++;};
    const sale={sale_movement_id:'9007199254741099',id_product:101,occurred_at:'2026-10-05T05:20:00Z',issued_quantity:'2.0000',returned_quantity:'0.1250',remaining_quantity:'1.8750'};
    async function open(kind,change=()=>{}) {
        const context=await browser.newContext({viewport:{width:390,height:1000}}),page=await context.newPage();
        let html=fs.readFileSync(`/tmp/panel-shop-production-workspace-${kind}-en.html`,'utf8');const pattern=/(<script type="application\/json" id="sp-workspace-bootstrap">)(.*?)(<\/script>)/s;
        const seed=JSON.parse(html.match(pattern)[2]);change(seed.workspace);html=html.replace(pattern,(_,a,b,c)=>a+JSON.stringify(seed).replace(/</g,'\\u003c')+c);
        const run={context,page,seed,data:structuredClone(seed.workspace),writes:[],reads:[],errors:[],mode:'success',commits:new Map(),salesPage:[],eventPage:[]};
        page.on('pageerror',error=>run.errors.push(error.message));
        await page.route('https://amendment.test/**',async route=>{
            const req=route.request(),url=new URL(req.url());
            if(url.pathname==='/panel/production' && url.searchParams.get('format')==='json') return route.fulfill({json:{success:true,data:run.data}});
            if(url.pathname==='/panel/production') return route.fulfill({contentType:'text/html',body:html.replace(pattern,(_,a,b,c)=>a+JSON.stringify({...seed,workspace:run.data}).replace(/</g,'\\u003c')+c)});
            if(url.pathname.endsWith('/physical-returns/sales')) {run.reads.push(url.href);return route.fulfill({json:{success:true,data:{shop_id:7,date:run.data.date,sales:run.salesPage,next_cursor:null}}});}
            if(url.pathname.endsWith('/events')) {run.reads.push(url.href);return route.fulfill({json:{success:true,data:{...run.data.events,events:run.eventPage,next_cursor:null}}});}
            if(req.method()==='POST' && url.pathname.startsWith('/panel/production/')) {
                const raw=req.postData(),body=JSON.parse(raw);run.writes.push({raw,body,path:url.pathname,csrf:req.headers()['x-csrf-token']});
                if(run.mode==='409')return route.fulfill({status:409,json:{success:false,code:'PRODUCTION_REVISION_CONFLICT'}});
                if(run.commits.has(body.request_id))return route.fulfill({json:{success:true,data:{...run.commits.get(body.request_id),replayed:true}}});
                let result;
                if(url.pathname.endsWith('/physical-returns'))result={shop_id:7,date:body.date,sale_movement_id:body.sale_movement_id,quantity:body.quantity,disposition:body.disposition,reason:body.reason,actor:{type:'panel',identity_type:'auth_user',id_auth_user:3},day_revision:7,inventory:{id_product:101,id_product_movement:'9007199254741555',stock_before:body.expected_stock,stock_after:'2.2500',last_movement_id:'9007199254741555'},replayed:false};
                else if(url.pathname.endsWith('/plans'))result={...run.data.plans,revision:1,replayed:false};
                else result={...run.data.closing,id_closing:'9007199254741444',closing_revision:2,day_revision:7,replayed:false};
                run.commits.set(body.request_id,structuredClone(result));if(run.mode==='commit-lost')return route.abort('failed');
                return route.fulfill({json:{success:true,data:result}});
            }
            if(url.pathname.startsWith('/panel/assets/')) {const file=path.join(root,'public',url.pathname.slice('/panel/'.length));if(fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.js')?'application/javascript':'text/css',body:fs.readFileSync(file)});}
            return route.fulfill({status:404,body:'No synthetic fixture'});
        });
        await page.goto(`https://amendment.test/panel/production?page=${kind}&date=2026-10-05`);await page.locator('[data-command]').first().waitFor();return run;
    }
    const message=form=>form.locator('[role=status]').first();
    const saved=async(run,form)=>message(form).filter({hasText:run.seed.translations.operation_saved}).waitFor();
    const finish=async run=>{check(run.errors.length===0,'No JS errors '+run.errors.join(';'));check(await run.page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'No mobile page overflow');await run.context.close();};
    const closingQuantities=async(form,correction=false)=>{
        for(const [key,qty] of [['counted_quantity','2.1250'],['keep_quantity','2.0000'],['new_waste_quantity','0.1250']])await form.locator(`[data-input=${correction?'corrected_':''}${key}]`).fill(qty);
    };
    try {
        {
            const run=await open('plan',w=>{
                Object.assign(w.plans,{id:null,exists:false,revision:0,snapshot:null,cycles:[],lines:[],receipts:[],unallocated_receipts:[]});w.forecast.lines=[];
                w.settings.config.cycles=[{key:'c1',name:'Morning',start:'06:00',end:'12:00'},{key:'c2',name:'Noon',start:'12:00',end:'18:00'},{key:'c3',name:'Evening',start:'18:00',end:'24:00'}];w.settings.config.weekdays.forEach(d=>d.cycle_count=3);w.settings.config.categories[0].cycle_keys=['c1','c2','c3'];w.settings.config.products[0].sell_until='12:00';
                w.settings.catalog.products.push({...w.settings.catalog.products[0],id_product:103,name:'No selected category',id_category:11},{...w.settings.catalog.products[0],id_product:104,name:'Excluded'}, {...w.settings.catalog.products[0],id_product:105,name:'Later ordinary'});
                w.forecast.excluded_products.push({id_product:104,name:'Excluded',reason:'unsupported'});
            }),form=run.page.locator('[data-command=plan]');
            check(await form.locator('[data-input=planned_quantity]').count()===4,'Zero demand eligible products only, category/exclusion/sell-until preserved');
            check(await form.locator('[data-input=planned_quantity]').first().inputValue()==='0.0000','Explicit manual zero, no fabricated demand');
            await form.locator('[data-input=planned_quantity]').first().fill('3');await form.locator('[data-submit]').click();await saved(run,form);
            const b=run.writes[0].body;check(b.cycles.map(c=>c.key).join(',')==='c1,c2,c3','All configured cycle keys saved even sparse FC');
            check(b.cycles[0].lines.find(l=>l.id_product===101).planned_quantity==='3','Whole manual quantity exact');
            check(!b.cycles.slice(1).some(c=>c.lines.some(l=>l.id_product===101)),'Sell-until prevents later cycle manual proposal');
            check(!b.cycles.flatMap(c=>c.lines).some(l=>[102,103,104].includes(l.id_product)),'Unsupported/inactive/category absent/excluded not introduced');
            check(await form.locator('.sp-operation-result').count()===0,'Saved plan does not expose raw API JSON');await finish(run);
        }
        {
            const run=await open('closing',w=>{w.closing.day_status='reconciliation_required';w.closing.execution_gaps=[{id_cycle_line:'9007199254740994',id_product:101,remaining_quantity:'10.0000'}];w.events.next_cursor='9007199254741010';}),form=run.page.locator('[data-command=closing]');
            check(!(await form.locator('[data-submit]').isDisabled()),'First close allows explicit pending-event reconciliation while ACTIVE');
            check(await form.locator('[data-input=count_included_event]').inputValue()==='','No automatic count-included=false');
            check(await form.locator('[data-input=execution_exception_reason]').inputValue()==='','Unfinished cycle requires actual reason');
            await closingQuantities(form);await form.locator('[data-input=reason]').selectOption('damage');await form.locator('[data-submit]').click();check(run.writes.length===0,'Empty execution explanation prevents request');
            await form.locator('[data-input=execution_exception_reason]').fill('Unexpected early shutdown');await form.locator('[data-input=count_included_event]').selectOption('true');
            run.eventPage=[{...run.data.events.events[0],id:'9007199254741999'}];await run.page.locator('[data-events] button').click();await form.locator('[data-event-id="9007199254741999"]').waitFor();
            const late=form.locator('[data-event-id="9007199254741999"] [data-input=count_included_event]');check(await late.inputValue()==='','Paginated event decision remains explicit');await late.selectOption('false');
            await form.locator('[data-submit]').click();await saved(run,form);const b=run.writes[0].body;
            check(JSON.stringify(b.execution_exceptions)===JSON.stringify([{id_cycle_line:'9007199254740994',id_product:101,reason:'Unexpected early shutdown'}]),'Real cycle reference plus audited reason');
            check(b.event_resolutions.length===2 && b.event_resolutions[0].count_included_event===true && b.event_resolutions[1].count_included_event===false,'Both explicit BOOL decisions including paginated event');
            check(run.reads[0].includes('cursor=9007199254741010'),'Event cursor remains BIGINT string');await finish(run);
        }
        {
            const boundary={id_count:'9007199254741333',counted_at:'2026-10-06T04:00:00Z',confirmed_at:'2026-10-06T04:01:00Z'};
            const run=await open('closing',w=>{w.closing.id_closing='9007199254741444';w.closing.closing_revision=1;w.closing.day_status='closed';Object.assign(w.closing.lines[0],{counted_quantity:'2.1250',keep_quantity:'2.0000',new_waste_quantity:'0.1250',later_count_boundary:boundary});}),form=run.page.locator('[data-command=closing-correction]');
            check(await form.locator('[data-input=waste_reason]').inputValue()==='' && await form.locator('[data-input=count_included_change]').inputValue()==='','No guessed waste reason or later-count inclusion');
            check((await form.textContent()).includes(boundary.id_count),'API trusted count evidence visible');
            await form.locator('[data-input=reason]').fill('Verified replacement count');await form.locator('[data-input=waste_reason]').selectOption('damage');await form.locator('[data-input=count_included_change]').selectOption('false');
            run.mode='409';await form.locator('[data-submit]').click();await form.locator('[data-review]').waitFor({state:'visible'});
            run.data.closing.day_revision=8;run.data.closing.lines[0].later_count_boundary={...boundary,id_count:'9007199254741888'};
            run.page.once('dialog',d=>d.accept());await form.locator('[data-review]').click();await message(form).filter({hasText:run.seed.translations.reviewed}).waitFor();
            check(await form.locator('[data-input=count_included_change]').inputValue()==='','Changed latest trusted count clears previous inclusion choice');
            check(await form.locator('[data-input=corrected_counted_quantity]').inputValue()==='2.1250','Conflict review preserves physical quantity draft');
            await form.locator('[data-input=count_included_change]').selectOption('true');run.mode='success';await form.locator('[data-submit]').click();await saved(run,form);
            const row=run.writes.at(-1).body.lines[0];check(row.waste_reason==='damage' && row.later_count_resolution.id_count==='9007199254741888' && row.later_count_resolution.count_included_change===true,'Current API count id and explicit typed inclusion, canonical waste reason');
            check(run.writes.at(-1).body.expected_day_revision===8,'Reviewed day precondition updated');await finish(run);
        }
        {
            const run=await open('closing',w=>{w.readiness.state='PAUSED';w.closing.id_closing='9007199254741444';w.closing.closing_revision=1;}),form=run.page.locator('[data-command=closing-correction]');
            check(await form.locator('[data-submit]').isDisabled(),'PAUSED cannot issue new closing correction');await finish(run);
        }
        {
            const run=await open('tracking',w=>{w.physical_return_sales.sales=[sale];w.physical_return_sales.next_cursor='9007199254741199';}),form=run.page.locator('[data-command="physical-return-9007199254741099"]');
            check(await form.locator('[data-input=disposition]').inputValue()==='' && await form.locator('[data-input=quantity]').inputValue()==='','Physical return inspection explicit, no assumed disposition/quantity');
            await form.locator('[data-input=quantity]').fill('0.1250');await form.locator('[data-input=disposition]').selectOption('resalable');await form.locator('[data-input=reason]').fill('Goods physically received and checked');
            run.mode='commit-lost';await form.locator('[data-submit]').click();await message(form).filter({hasText:run.seed.translations.uncertain}).waitFor();const first=run.writes[0];
            check(first.body.sale_movement_id===sale.sale_movement_id && first.body.expected_stock==='2.1250' && first.body.expected_last_movement_id==='9007199254740996' && first.body.expected_day_revision===6,'Actual owned SALE and physical stock/day boundary');
            check(first.csrf==='fixture-csrf' && !('id_product' in first.body) && !('shop_id' in first.body) && !('refund_amount' in first.body),'CSRF/server actor/shop and no financial correction');
            check(await form.locator('[data-discard]').isDisabled() && await form.locator('[data-input=quantity]').isDisabled(),'Uncertain return locks source and payload');
            // An already committed operation may be replayed unchanged after pause.
            run.data.readiness.state='PAUSED';await run.page.reload();run.mode='success';await form.locator('[data-retry]').click();await message(form).filter({hasText:run.seed.translations.replayed}).waitFor();
            check(run.writes.at(-1).raw===first.raw,'Fresh-page committed return retry byte-identical including UUID');
            run.salesPage=[{...sale,sale_movement_id:'9007199254741200'}];await run.page.locator('[data-physical-returns] > button').click();await run.page.locator('[data-command="physical-return-9007199254741200"]').waitFor();
            check(run.reads.at(-1).includes('cursor=9007199254741199'),'Bounded trusted physical SALE pagination cursor');
            const second=run.page.locator('[data-command="physical-return-9007199254741200"]');check(await second.locator('[data-submit]').isDisabled(),'PAUSED still rejects new source-based return while exact committed replay succeeds');await finish(run);
        }
        {
            const run=await open('tracking',w=>{w.physical_return_sales.sales=[sale];w.physical_return_sales.next_cursor='9007199254741199';});run.salesPage=[{...sale,sale_movement_id:'9007199254741200'}];
            await run.page.locator('[data-physical-returns] > button').click();const second=run.page.locator('[data-command="physical-return-9007199254741200"]');await second.waitFor();
            await second.locator('[data-input=quantity]').fill('0.2500');await second.locator('[data-input=disposition]').selectOption('discarded');await second.locator('[data-input=reason]').fill('Returned goods unsafe for sale');await second.locator('[data-submit]').click();await saved(run,second);
            check(run.writes.at(-1).body.disposition==='discarded' && run.writes.at(-1).body.sale_movement_id==='9007199254741200','Discarded return uses separately paginated actual SALE evidence');await finish(run);
        }
        for(const mode of ['PAUSED','historical']) {
            const run=await open('tracking',w=>{w.physical_return_sales.sales=[sale];if(mode==='PAUSED')w.readiness.state='PAUSED';else {w.plans.today='2026-10-06';w.tracking.today='2026-10-06';}});
            check(await run.page.locator('[data-command="physical-return-9007199254741099"] [data-submit]').isDisabled(),'Physical return read-only '+mode);await finish(run);
        }
        console.log(`PASS ${checks} amendment Chromium checks: zero-demand plan, first close/events, trusted corrections, physical return sources/retry/guards; mocked HTTP only, no DB.`);
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
