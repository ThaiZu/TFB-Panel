// Real Twig/JS/CSS, mocked HTTP transport. No live database, email or API mutation.
const {chromium} = require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs = require('fs'), path = require('path');
const base = path.resolve(__dirname, '../..');
const clone = value => JSON.parse(JSON.stringify(value));
const initial = {
    office: {id: 7, name: 'Biuro <test> & Partnerzy', assortment_mode: 'custom', show_prices: true, billing_mode: 'company'},
    capabilities: {webshop_price_visibility: false},
    categories: [
        {id: 1, name: 'Pieczywo', products: [
            {id: 10, name: 'Bagietka', price: 2.5, img: null, channels: ['webshop'], selected: true, portions: []},
            {id: 11, name: 'Bułka bez ustalonej ceny', price: null, img: null, channels: ['webshop'], selected: false, portions: []}
        ]},
        {id: 2, name: 'Słodkie', products: [
            {id: 12, name: 'Ciastko promocyjne', price: 0, img: null, channels: ['webshop'], selected: false, portions: []},
            {id: 13, name: '<img src=x onerror=alert(1)> Tort', price: 'n/a', img: null, channels: [], selected: false, portions: []}
        ]}
    ]
};
(async () => {
    const browser = await chromium.launch({headless:true,args:['--no-sandbox']});
    let checks=0;
    const check=(ok,msg)=>{if(!ok)throw Error(msg);checks++;};
    try {
        for (const width of [1440,390]) {
            const page=await browser.newPage({viewport:{width,height:1000}}), errors=[], writes=[], brochures=[];
            let saved=clone(initial), fail=false, acceptDiscard=true;
            page.on('pageerror',error=>errors.push(error.message));
            page.on('dialog',dialog=>acceptDiscard?dialog.accept():dialog.dismiss());
            await page.route('**/*',async route=>{
                const url=new URL(route.request().url());
                if(url.origin!=='https://panel.test') return route.abort();
                if(url.pathname==='/panel/offices/7/catalog') return route.fulfill({contentType:'text/html',body:fs.readFileSync('/tmp/panel-office-catalog-fixture.html')});
                if(url.pathname.startsWith('/panel/assets/')) {
                    const file=base+'/public/'+url.pathname.slice('/panel/'.length);
                    return route.fulfill({contentType:file.endsWith('.css')?'text/css':file.endsWith('.js')?'application/javascript':'application/octet-stream',body:fs.readFileSync(file)});
                }
                if(url.pathname==='/panel/ajax/offices/7/brochure') {
                    brochures.push(route.request().postDataJSON());
                    return route.fulfill({contentType:'application/pdf',body:'%PDF-1.4\nfixture'});
                }
                if(url.pathname==='/panel/ajax/offices/7/assortment') {
                    if(route.request().method()==='PUT') {
                        const body=route.request().postDataJSON();writes.push(body);
                        if(fail)return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({success:false,reason:'conflict'})});
                        saved.office.assortment_mode=body.assortment_mode;saved.office.show_prices=body.show_prices;
                        for(const category of saved.categories)for(const p of category.products)p.selected=(body.product_ids||[]).map(Number).includes(p.id);
                    }
                    return route.fulfill({contentType:'application/json',body:JSON.stringify({success:true,data:saved})});
                }
                return route.fulfill({status:404,contentType:'text/plain',body:'Unexpected test route'});
            });
            await page.goto('https://panel.test/panel/offices/7/catalog');
            await page.locator('[data-catalog-save]').waitFor({state:'visible'});
            await page.waitForFunction(()=>document.querySelectorAll('[data-product-id]').length===4);
            check((await page.locator('[data-office-name]').textContent()).includes('Biuro <test> & Partnerzy'),'Office name safely rendered');
            check(await page.locator('[data-catalog-groups] img[src=x]').count()===0,'Product names cannot create HTML');
            check(await page.locator('[data-visibility-pending]').isVisible(),'Future webshop price visibility honestly disclosed');
            check(await page.locator('[data-product-id="10"]').isChecked(),'Initial selection loaded');
            check(await page.locator('[data-selected-count]').first().textContent()==='1','Initial count reflects selected products');
            await page.locator('[data-catalog-brochure]').click();
            await page.waitForFunction(()=>document.querySelector('[data-catalog-feedback]').textContent.length>0);
            check(brochures.length===1&&brochures[0].catalog===true&&brochures[0].offer_ids.length===0&&brochures[0]._csrf==='test-csrf','Catalogue brochure sends only the saved catalogue selection');
            await page.screenshot({path:'/tmp/panel-office-catalog-editor-'+width+'.png',fullPage:true});
            const table=await page.locator('[data-catalog-groups]').textContent();
            check(!/NaN|undefined/.test(table),'Missing/invalid price never formatted as NaN');
            const translations=JSON.parse(await page.locator('#office-catalog-translations').textContent());
            check(table.includes(translations.unknown_price),'Unknown price explicitly labelled');
            check(/0[,.]00/.test(table),'Actual zero price is preserved');
            await page.locator('[data-product-id="12"]').check();
            await page.locator('[data-show-prices]').uncheck();
            await page.locator('[data-catalog-preview]').click();
            check(await page.locator('[data-catalog-preview-panel]').isVisible(),'Preview opens draft');
            const preview=await page.locator('[data-preview-groups]').textContent();
            check(preview.includes('Bagietka')&&preview.includes('Ciastko promocyjne')&&!preview.includes('Bułka bez'),'Preview uses unsaved chosen assortment');
            check(!preview.includes('€'),'Company may hide preview prices');
            check(writes.length===0,'Preview never persists draft');
            await page.locator('[data-preview-close]').click();
            await page.locator('[data-catalog-search]').fill('Pieczywo');
            check(await page.locator('[data-product-id="10"]').isVisible(),'Category name search matches products');
            check(!await page.locator('[data-product-id="12"]').isVisible(),'Category search hides other category');
            await page.locator('[data-group-all="0"]').click();
            check(await page.locator('[data-product-id="11"]').isChecked(),'Bulk selects category');
            await page.locator('[data-group-none="0"]').click();
            check(!await page.locator('[data-product-id="10"]').isChecked(),'Bulk clears category');
            await page.locator('[data-catalog-search]').fill('');
            check(await page.locator('[data-product-id="12"]').isChecked(),'Bulk change preserves other category');
            await page.locator('[data-product-id="10"]').check();
            fail=true;
            await page.locator('[data-catalog-save]').click();
            await page.waitForFunction(()=>document.querySelector('[data-catalog-feedback]').dataset.error==='true');
            check(writes.length===1&&writes[0]._csrf==='test-csrf','Save sends CSRF once');
            check(await page.locator('[data-product-id="10"]').isChecked()&&await page.locator('[data-product-id="12"]').isChecked(),'Failed save preserves draft selections');
            check(!await page.locator('[data-show-prices]').isChecked(),'Failed save preserves draft settings');
            acceptDiscard=false;
            await page.locator('[data-catalog-reload]').click();
            check(await page.locator('[data-product-id="12"]').isChecked(),'Cancelling reload preserves draft');
            await page.locator('[data-catalog-back]').click();
            check(new URL(page.url()).pathname==='/panel/offices/7/catalog','Cancelling navigation keeps draft on page');
            acceptDiscard=true;fail=false;
            await page.locator('[data-catalog-save]').click();
            await page.waitForFunction(()=>document.querySelector('[data-catalog-dirty]').hidden);
            check(writes.length===2&&writes[1].assortment_mode==='custom','Retry persists custom mode');
            check(writes[1].product_ids.map(Number).sort((a,b)=>a-b).join(',')==='10,12','Payload contains exactly selected product IDs');
            await page.locator('[data-catalog-mode][value=full]').check();
            await page.locator('[data-catalog-preview]').click();
            check((await page.locator('[data-preview-groups]').textContent()).includes('Bułka bez'),'Full preview includes complete catalog');
            await page.screenshot({path:'/tmp/panel-office-catalog-'+width+'.png',fullPage:true});
            check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Page fits viewport '+width);
            await page.locator('[data-preview-close]').click();
            await page.locator('[data-product-id="11"]').uncheck();
            check(await page.locator('[data-catalog-mode][value=custom]').isChecked(),'Deselecting one item in full mode switches to custom');
            check(await page.locator('[data-product-id="10"]').isChecked() && await page.locator('[data-product-id="12"]').isChecked() && await page.locator('[data-product-id="13"]').isChecked(),'Full-to-custom preserves all other products');
            // Reload a person-billed office: hiding prices must be prohibited.
            saved.office.billing_mode='person';saved.office.show_prices=true;
            await page.reload();
            await page.waitForFunction(()=>document.querySelectorAll('[data-product-id]').length===4);
            check(await page.locator('[data-show-prices]').isChecked()&&await page.locator('[data-show-prices]').isDisabled(),'Personal billing forces visible prices');
            check(errors.length===0,'No uncaught browser errors: '+errors.join('; '));
            await page.close();
        }
        console.log('Panel office catalog browser: '+checks+' checks PASS (mocked transport, desktop/mobile)');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
