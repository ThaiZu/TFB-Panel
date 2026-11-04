// Real rendered Twig and styles; HTML transport uses local fixtures.
const {chromium}=require('playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
    const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||undefined,args:['--no-sandbox']});
    const panel=path.resolve(__dirname,'../..'),fixtures=process.argv[2]||'/tmp'; let checks=0;
    try {
        for(const language of ['pl','en','fr','nl','it']) for(const width of [390,1440]) {
            const context=await browser.newContext({viewport:{width,height:900}}),page=await context.newPage();
            await page.route('https://navigation.test/**',async route=>{
                const url=new URL(route.request().url());
                if(url.pathname.startsWith('/panel/assets/css/')) return route.fulfill({path:path.join(panel,'public',url.pathname.slice('/panel/'.length))});
                if(url.pathname==='/panel/production/weekly-template'||url.pathname==='/panel/production') {
                    const name=url.searchParams.get('page')==='params'?'panel-shop-production':'weekly-template';
                    return route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(fixtures,`${name}-${language}.html`),'utf8')});
                }
                return route.fulfill({status:404,body:''});
            });
            await page.goto('https://navigation.test/panel/production/weekly-template');
            for(const active of [1,0,1]) {
                const nav=page.locator('.production-navigation'),links=nav.locator('a');
                assert.equal(await links.count(),2);assert.equal(await links.nth(active).getAttribute('aria-current'),'page');
                assert.equal(await links.nth(1-active).getAttribute('aria-current'),null);
                assert.deepEqual(await links.locator('span').allTextContents(),['1','2']);
                const dimensions=await nav.evaluate(el=>({width:el.scrollWidth,client:el.clientWidth}));
                assert(dimensions.width<=dimensions.client);
                assert.equal(await links.nth(active).evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(148, 27, 46)');
                assert.equal(await links.nth(1-active).evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(255, 255, 255)'); checks+=7;
                if(active===1) await links.nth(0).click(); else await links.nth(1).click();
            }
            await context.close();
        }
        console.log(`Production navigation: ${checks} checks PASS (two-way links, active tab, numbering, styles, five locales, mobile/desktop)`);
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
