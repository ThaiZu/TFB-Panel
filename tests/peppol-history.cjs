const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const asset = file => path.resolve(__dirname, '../public', file);
const dg = require(asset('resources/lang/page/pl/document.json')).invoice_digiteal;
const xml = '<?xml version="1.0"?><CreditNote>Łódź</CreditNote>\n';
(async () => {
    const browser = await chromium.launch();
    try {
        for (const width of [1920, 390]) {
            const page = await browser.newPage({viewport: {width, height:1080}});
            const paths = [];
            let channel = 'PEPPOL';
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.pathname === '/') return route.fulfill({contentType:'text/html',body:
                    '<meta charset="UTF-8"><table class="table"><tr><td></td></tr></table>'});
                paths.push(url.pathname);
                if (url.pathname.endsWith('/delivery-channel')) {
                    assert.equal(route.request().method(), 'GET');
                    if (!channel) return route.abort();
                    return route.fulfill({json:{success:true, data:{channel}}});
                }
                if (url.pathname.endsWith('/xml')) return route.fulfill({contentType:'application/xml',body:xml});
                return route.fulfill({json:{success:true,data:[
                    {id:57,peppol_phase:'DELIVERED',created_at:'2026-12-21',events:[
                        {event_type:'INVOICE_RESPONSE_RECEIVED',outcome:'BUYER_AP',event_code:'<img src=x>'}]},
                    {id:44,peppol_phase:'VALIDATION_REJECTED',events:[]}
                ]}});
            });
            await page.goto('https://panel.invalid/');
            await page.addStyleTag({path:asset('assets/css/bootstrap.css')});
            await page.addStyleTag({path:asset('assets/css/franchise-ui/ui.css')});
            await page.evaluate(({script,dg}) => {
                window.api = url => fetch('/panel'+url).then(r=>r.json());
                const tag = document.createElement('script');
                tag.dataset.digiteal = JSON.stringify(dg);
                tag.textContent = script;
                document.body.appendChild(tag);
            },{script:fs.readFileSync(asset('assets/js/pages/invoice-feedback.js'),'utf8'),dg});
            const check = page.locator('button[data-delivery-channel]');
            await page.evaluate(() => {
                const cell = document.querySelector('td');
                window.renderPeppol({id:9},cell,cell,true);
            });
            assert.equal(await check.count(),0);
            for (const serialized of [false,true]) {
                await page.evaluate(serialized => {
                    const cell = document.querySelector('td');
                    if (serialized) cell.innerHTML = window.peppolTableCell({id:8});
                    else window.renderPeppol({id:8},cell);
                }, serialized);
                for (const [mode, label] of [['PEPPOL',dg.channelPeppol], ['PDF',dg.channelPdf],
                        ['REVIEW',dg.channelReview], [null,dg.channelReview]]) {
                    paths.length = 0;
                    channel = mode;
                    await check.focus();
                    await page.keyboard.press('Enter');
                    await page.waitForFunction(label => document.querySelector('[role=status]')?.textContent === label &&
                        !document.querySelector('[data-delivery-channel]').disabled, label, {timeout:3000});
                    assert.deepEqual(paths,['/panel/ajax/invoices/8/delivery-channel']);
                    assert.ok(await page.evaluate(()=>document.body.scrollWidth <= innerWidth));
                }
            }
            for (const correction of [false,true]) {
                const id = correction ? 9 : 8;
                await page.evaluate(({correction,id}) => {
                    const cell = document.querySelector('td');
                    window.renderPeppol({id,peppol_status:'SENT'},cell,cell,correction);
                },{correction,id});
                paths.length = 0;
                assert.equal(await check.count(),0);
                await page.locator('summary').focus();
                await page.keyboard.press('Enter');
                await page.getByText(/BUYER_AP/).waitFor({timeout:3000});
                assert.equal(await page.locator('details img').count(),0);
                assert.equal(await page.locator('details button').count(),2);
                assert.ok(await page.evaluate(()=>document.body.scrollWidth <= innerWidth));
                const file = page.waitForEvent('download',{timeout:3000});
                await page.locator('details button').first().click();
                const download = await file;
                assert.equal(download.suggestedFilename(),'peppol-'+id+'-57.xml');
                assert.equal(fs.readFileSync(await download.path(),'utf8'),xml);
                const base = '/panel/ajax/invoices/'+id+'/peppol-history';
                assert.deepEqual(paths,[base,base+'/57/xml']);
            }
            console.log('History + XML passed at '+width);
            await page.close();
        }
    } finally { await browser.close(); }
})().catch(err => { console.error(err); process.exitCode = 1; });
