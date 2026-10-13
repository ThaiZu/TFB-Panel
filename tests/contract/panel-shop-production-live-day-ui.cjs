// Test-only interactive driver. Real loopback panel/API; no synthetic HTTP DTOs.
const {chromium}=require('playwright'),assert=require('assert/strict'),readline=require('readline');
const input=readline.createInterface({input:process.stdin}),lines=input[Symbol.asyncIterator]();
(async()=>{
    const config=JSON.parse((await lines.next()).value);
    assert(/^http:\/\/127\.0\.0\.1:[0-9]+$/.test(config.base),'Explicit loopback fixture');
    const browser=await chromium.launch({headless:true,args:['--no-sandbox']}),context=await browser.newContext({viewport:{width:1280,height:1000}}),page=await context.newPage();
    let checks=0;const errors=[];page.on('pageerror',error=>errors.push(error.message));
    const check=(ok,message)=>{assert(ok,message);checks++;};
    const [name,...cookie]=config.cookie.split('=');await context.addCookies([{name,value:cookie.join('='),url:config.base,httpOnly:true,sameSite:'Lax'}]);
    const view=async kind=>{await page.goto(config.base+'/production?page='+kind+'&date='+config.date);await page.locator('#sp-workspace-bootstrap').waitFor({state:'attached'});};
    const dto=()=>page.locator('#sp-workspace-bootstrap').textContent().then(text=>JSON.parse(text).workspace);
    async function submit(form){const response=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname.startsWith('/production/'));await form.locator('[data-submit]').click();const r=await response;check(r.status()===200,'Real command status 200');const body=await r.json();check(body.success===true,'Real command successful');return body.data;}
    try {
        await view('plan');let w=await dto();check(w.plans.exists===false,'Initial unsaved plan');check(w.forecast.lines.length===0 || w.forecast.lines.every(l=>l.total_quantity==='0.0000'),'No invented historical demand');
        const plan=page.locator('[data-command=plan]');check(await plan.locator('[data-input=planned_quantity]').count()===1,'Eligible zero-demand product exposed');
        await plan.locator('[data-input=planned_quantity]').fill('20.0000');const saved=await submit(plan);check(saved.cycles[0].lines[0].planned_quantity==='20.0000','Saved actual plan20');
        await view('tracking');w=await dto();check(w.tracking.lines[0].current_stock==='10.0000','Opening10 unchanged by plan');
        const receipt=page.locator('[data-command="receipt-'+saved.cycles[0].lines[0].id_cycle_line+'"]');await receipt.locator('[data-input=quantity]').fill('20.0000');
        const capture=page.waitForRequest(r=>r.method()==='POST'&&new URL(r.url()).pathname==='/production/receipts');
        const received=await submit(receipt);check(received.inventory.stock_after==='30.0000','Receipt20 gives30');
        const sent=await capture;
        const receiptReplay=await page.evaluate(async ({url,raw,csrf})=>{const r=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:raw});return {status:r.status,body:await r.json()};},
            {url:sent.url(),raw:sent.postData(),csrf:sent.headers()['x-csrf-token']});
        check(receiptReplay.status===200&&receiptReplay.body.data.replayed===true,'Exact actual browser receipt replay');
        check(receiptReplay.body.data.inventory.stock_after==='30.0000','Receipt retry does not duplicate20');
        const receiptRequest=await page.evaluate(()=>Object.values(sessionStorage).map(v=>{try{return JSON.parse(v);}catch{return null;}}).filter(Boolean));
        check(receiptRequest.every(v=>!v.pending),'Successful receipt clears pending state');
        process.stdout.write('{"phase":"sources"}\n');check(JSON.parse((await lines.next()).value).phase==='sources_done','Trusted physical sale8/pickup4 committed');
        await view('tracking');w=await dto();check(w.tracking.lines[0].current_stock==='18.0000','30−8−4=18 actual panel tracking');check(w.tracking.lines[0].sold_quantity==='8.0000'&&w.tracking.lines[0].ordered_issued_quantity==='4.0000','Both physical sale classifications counted');
        const waste=page.locator('[data-command=waste]');await waste.locator('input[type=checkbox]').check();await waste.locator('[data-input=quantity]').fill('3.0000');await waste.locator('[data-input=reason]').selectOption('damage');
        let lostBody,originalHeaders,lost=false,forwardError=null;
        await page.route(config.base+'/production/waste',async route=>{
            try {
                lostBody=route.request().postData();originalHeaders=route.request().headers();
                const actual=await route.fetch({timeout:15000});const body=await actual.json();
                check(actual.status()===200,'Waste commit status '+actual.status()+' code '+(body.code||body.reason||'none'));lost=true;await route.abort('failed');
            } catch(error) {
                // Playwright exceptions can include auth headers in their call
                // log. Keep only our own safe diagnostics, never that log.
                forwardError=error.name==='AssertionError'?error.message:'Lost-response forwarding failed ('+error.name+')';
                await route.fulfill({status:503,json:{success:false,reason:'unavailable'}}).catch(()=>{});
            }
        });
        await waste.locator('[data-submit]').click();
        await page.waitForFunction(()=>{const retry=document.querySelector('[data-command=waste] [data-retry]');return retry&&!retry.hidden&&!retry.disabled;});
        check(forwardError===null,forwardError||'Lost-response forwarding');check(lost,'Real waste response deliberately lost');
        await page.unroute(config.base+'/production/waste');await page.reload();await page.locator('[data-command=waste] [data-retry]').waitFor({state:'visible'});
        const retryResponse=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/production/waste');
        await page.locator('[data-command=waste] [data-retry]').click();const replay=await retryResponse;check(replay.request().postData()===lostBody,'Waste retry byte-identical after committed reload');check(replay.request().headers()['x-csrf-token']===originalHeaders['x-csrf-token'],'Same authenticated CSRF');check((await replay.json()).data.replayed===true,'Real committed command replayed');
        await view('tracking');w=await dto();check(w.tracking.lines[0].current_stock==='15.0000','Waste3 applied exactly once');check(w.tracking.lines[0].waste_quantity==='3.0000','Physical waste counter3');
        await view('closing');w=await dto();check(w.closing.lines[0].current_stock==='15.0000','Closing sees15');check(w.closing.lines[0].waste_already_recorded==='3.0000','Earlier waste displayed without reapplication');
        const close=page.locator('[data-command=closing]');await close.locator('[data-input=counted_quantity]').fill('14.0000');await close.locator('[data-input=keep_quantity]').fill('12.0000');await close.locator('[data-input=new_waste_quantity]').fill('2.0000');await close.locator('[data-input=reason]').selectOption('damage');
        const closed=await submit(close);check(closed.day_status==='closed','Actual day closed');check(closed.lines[0].current_stock==='12.0000','Count14−new waste2 gives12');check(closed.movements[0].stock_before==='15.0000'&&closed.movements[0].stock_after==='14.0000','Count15→14 explicit−1');check(closed.movements[1].stock_before==='14.0000'&&closed.movements[1].stock_after==='12.0000','New physical closing waste only2');
        await view('tracking');w=await dto();check(w.tracking.lines[0].current_stock==='12.0000','Final physical stock12');check(w.tracking.lines[0].waste_quantity==='5.0000','Total waste3+2, no duplicates');check(errors.length===0,'No module JavaScript errors');
        process.stdout.write(JSON.stringify({phase:'done',checks})+'\n');
    } finally {await page.unrouteAll({behavior:'ignoreErrors'});await context.close();await browser.close();input.close();}
})().catch(error=>{console.error(error.message);input.close();process.exitCode=1;});
