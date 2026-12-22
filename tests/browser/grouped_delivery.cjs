const {chromium} = require('playwright');
const {execFileSync} = require('node:child_process');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || undefined, args:['--no-sandbox']});
    try {
        const page = await browser.newPage({viewport:{width:1920,height:1080}});
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        const fixture = path.join(__dirname, '../fixtures/grouped_delivery.php');
        const html = execFileSync(process.env.PHP_BIN || 'php', [fixture], {encoding:'utf8'});
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/') return route.fulfill({contentType:'text/html', body:html});
            if (url.pathname === '/assets/js/grouped-receipt.js') {
                return route.fulfill({path:path.join(__dirname,'../../public/assets/js/grouped-receipt.js')});
            }
            return route.abort();
        });
        await page.addInitScript(() => {
            window.requests = [];
            window.api = async (url, options) => {
                window.requests.push({url, ...structuredClone(options)});
                return window.unmapped && !options.data.confirm_exclude_unmapped_products
                    ? {success:false, errors:{unmapped_products:[{material_name:'Chleb'}]}}
                    : {success:false, status:409};
            };
            window.Swal = {fire: async () => ({isConfirmed:true})};
        });
        await page.goto('http://fixture.invalid/');
        for (const file of ['bootstrap','franchise-ui/tokens','franchise-ui/ui','franchise-ui/operations','franchise-ui/material-orders']) {
            await page.addStyleTag({path:path.join(__dirname,'../../public/assets/css/'+file+'.css')});
        }
        const scope = page.locator('#receipt-scope');
        const visible = page.locator('section[data-pallet]:visible');
        const review = page.locator('[data-review]');
        const confirm = page.locator('[data-confirm]');
        const requests = () => page.evaluate(() => window.requests);
        assert.equal(await visible.count(),2);
        assert.equal(await page.locator('[data-test-xss]').count(),0);
        assert.equal(await page.locator('[data-missing]').isVisible(),false);
        if (process.env.PALLET_SCREENSHOTS) await page.screenshot({path:'/tmp/grouped-desktop.png'});
        await page.locator('[data-step="-1"]').first().click();
        await page.locator('[data-step="1"]').nth(1).click();
        await review.click();
        await confirm.click();
        const [all] = await requests();
        assert.equal(all.url,'/ajax/material-orders/7/delivery');
        assert.equal(all.method,'POST');
        assert.deepEqual(all.data.quantities, {'0':1,'1':3});
        assert.deepEqual(all.data.claims,[]);
        assert.equal(all.data.pallet_id,'all');
        assert.equal(all.data.shipment_revision,4);
        assert.equal(all.data.pack_price_net,undefined);
        await scope.selectOption('100');
        assert.equal(await visible.count(),1);
        await visible.locator('[data-damage]').fill('2');
        await review.click();
        assert.equal(await page.locator('dialog').isVisible(),false);
        await visible.locator('[data-damage]').fill('1');
        await visible.locator('[data-add]').click();
        await visible.locator('[data-extra] input[data-name]').fill('Rogal');
        await page.locator('#receipt-note').fill('Kontrola');
        await review.click();
        await page.keyboard.press('Escape');
        assert.equal((await requests()).length,1);
        await review.click();
        const claims = page.locator('dialog input');
        assert.equal(await claims.count(),2);
        await claims.first().check();
        await claims.last().check();
        await confirm.click();
        const single = (await requests())[1].data;
        assert.deepEqual(single.claims,['0']);
        assert.deepEqual(single.damaged,{'0':1});
        assert.deepEqual(single.quantities,{'0':1});
        assert.equal(single.note,'Kontrola');
        assert.deepEqual(single.extras,[{pallet_id:'100',name:'Rogal',quantity:1,claim:true}]);
        await scope.selectOption('101');
        await page.locator('[data-missing]').click();
        await confirm.click();
        assert.deepEqual((await requests())[2].data, {pallet_id:'101',action:'missing',claims:[],note:'',confirm_missing:true,shipment_revision:4});
        await scope.selectOption('102');
        assert.match(await visible.innerText(),/Anna Test/);
        assert.match(await visible.innerText(),/Mąka/);
        assert.equal(await review.isVisible(),false);
        await scope.selectOption('104');
        assert.equal(await review.isVisible(),false);
        await scope.selectOption('103');
        await page.evaluate(() => window.unmapped = true);
        await review.click();
        await confirm.click();
        assert.equal((await requests())[3].data.action,'found');
        assert.equal((await requests())[4].data.confirm_exclude_unmapped_products,true);
        await scope.selectOption('100');
        for (const width of [1200,1199,767,390]) {
            await page.setViewportSize({width,height:844});
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Viewport overflow at '+width);
        }
        if (process.env.PALLET_SCREENSHOTS) await page.screenshot({path:'/tmp/grouped-mobile.png',fullPage:true});
        assert.deepEqual(errors,[]);
        console.log('PASS: grouped receipt scopes, claims, validation, missing/found, mapping confirmation, history and widths');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
