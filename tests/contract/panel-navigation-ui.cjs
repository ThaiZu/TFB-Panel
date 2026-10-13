// Render PanelNavigationRenderTest.php and PanelOrderDetailsRenderTest.php first.
const { chromium } = require('/tmp/tfb-ui-browser/node_modules/playwright');
const fs = require('fs'), path = require('path'), http = require('http'), assert = require('assert/strict');
const root = path.resolve(__dirname, '../..');
const styles = fs.readFileSync('/tmp/panel-shell-styles.html', 'utf8');
const orders = fs.readFileSync('/tmp/panel-order-details-fixture.html', 'utf8').replace(/<link[^>]+franchise-ui\/[^>]+>/g, '').replace('</head>', styles + '</head>');
let styleRequests = 0;
const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://localhost'), pathname = url.pathname;
    if (pathname === '/panel/client-orders') { res.setHeader('Content-Type', 'text/html'); return res.end(orders); }
    if (pathname === '/panel/start' || pathname === '/panel/pwa') { res.setHeader('Content-Type', 'text/html'); return res.end(fs.readFileSync('/tmp/panel-navigation-' + (pathname.endsWith('pwa') ? 'pwa' : 'panel') + '.html')); }
    const file = root + '/public/' + pathname.slice('/panel/'.length);
    if (pathname.startsWith('/panel/') && fs.existsSync(file) && fs.statSync(file).isFile()) {
        if (pathname.endsWith('/ui.css')) styleRequests++;
        res.setHeader('Content-Type', pathname.endsWith('.css') ? 'text/css' : pathname.endsWith('.js') ? 'application/javascript' : 'text/html');
        return res.end(fs.readFileSync(file));
    }
    res.statusCode = 404; res.end('Not found');
});
(async () => {
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const origin = 'http://127.0.0.1:' + server.address().port;
    const browser = await chromium.launch({headless:true,args:['--no-sandbox']});
    try {
        for (const width of [1440, 390]) {
            const context = await browser.newContext({viewport:{width,height:1000}});
            const page = await context.newPage();
            await page.goto(origin + '/panel/start');
            await page.evaluate(async () => {
                await navigator.serviceWorker.register('/panel/sw.js'); await navigator.serviceWorker.ready;
                if (!navigator.serviceWorker.controller) await new Promise(resolve => navigator.serviceWorker.addEventListener('controllerchange', resolve, {once:true}));
                const cache = await caches.open('tfbuddy-panel-v4');
                await cache.put('/panel/assets/css/franchise-ui/ui.css?v=20260907-4', new Response('.fb-order-hub-grid{display:block}', {headers:{'Content-Type':'text/css'}}));
            });
            // Normal navigation under the real service worker, with the old stylesheet already cached.
            await page.goto(origin + '/panel/start');
            const nav = await page.locator('#sidebar .menu > li > a').evaluateAll(items => items.map(el => ({color:getComputedStyle(el).color, font:getComputedStyle(el).fontFamily})));
            assert(nav.length > 15); assert(nav.every(item => item.color === nav[0].color && item.font === nav[0].font));
            await page.locator('#main a').click();
            const grid = await page.locator('.fb-order-hub-grid').evaluate(el => ({display:getComputedStyle(el).display,columns:getComputedStyle(el).gridTemplateColumns.split(' ').length}));
            assert.equal(grid.display, 'grid'); assert.equal(grid.columns,width===1440?2:1);
            assert.equal(await page.locator('.fb-order-hub-card').first().evaluate(el=>getComputedStyle(el).display), 'flex');
            await page.goto(origin + '/panel/pwa');
            assert.equal(await page.locator('#sidebar .menu a[href="/panel/webshop/settings"]').count(),1);
            await context.close();
        }
        assert(styleRequests > 0);
        console.log('PASS: uniform sidebar + settings link desktop/PWA; cards on normal navigation under real SW with old CSS cache; desktop 2 columns, mobile 1 column');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;}).finally(()=>server.close());
