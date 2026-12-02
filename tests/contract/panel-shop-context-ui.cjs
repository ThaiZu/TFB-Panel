// Two documents share the same simulated API session. Twig and the context bridge are real.
const {chromium} = require('playwright');
const {execFileSync} = require('node:child_process');
const assert = require('node:assert/strict');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const shops = [{id:1,name:'Bruxelles'},{id:2,name:'Namur'}];
const php = String.raw`
require 'public/vendor/autoload.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader('views'));
$vars = ['shopContext'=>json_decode($argv[1],true),'shopContextScript'=>'test','shopContextCsrf'=>'test',
    'shopContextHome'=>'statistics/sales','root'=>'/panel','translations'=>json_decode(file_get_contents('public/resources/lang/page/en/page_components.json'),true)];
echo '<html><head><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css">',
    $twig->render('page_components/shop_context_head.twig',$vars), '</head><body><header class="d-flex justify-content-end">',
    $twig->render('page_components/shop_context_selector.twig',$vars), '</header><form method="post" action="/panel/save"><input name="draft"><button>Save</button></form></body></html>';`;
function render(context) {
    return execFileSync(process.env.PHP_BINARY || 'php', ['-r',php,JSON.stringify(context)], {encoding:'utf8', cwd:root});
}
(async () => {
    const browser = await chromium.launch({executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE || undefined, args:['--no-sandbox']});
    try {
        const session = await browser.newContext({viewport:{width:1920,height:1080}});
        let snapshot = {shop_id:1,shop_name:'Bruxelles',marker:'first',is_supervisor:true,shops};
        let switches = 0, writes = 0;
        await session.route('http://panel.test/**', async route => {
            const req = route.request(), url = new URL(req.url());
            if (url.pathname === '/panel/shop-context') return route.fulfill({json:{context:snapshot}});
            if (url.pathname === '/panel/shop-context/switch') {
                assert.equal(req.method(),'POST');
                assert.equal(req.headers()['x-panel-context'],'first');
                assert.match(req.postData(),/name="shop_id"\r?\n\r?\n2/);
                switches++;
                snapshot = {...snapshot, shop_id:2,shop_name:'Namur',marker:'second'};
                return route.fulfill({json:{context:snapshot}});
            }
            if (url.pathname === '/panel/save') {
                assert.equal(req.headers()['x-panel-context'], snapshot.marker);
                writes++;
                return route.fulfill({json:{success:true},headers:{'X-Panel-Context':snapshot.marker}});
            }
            if (url.pathname.startsWith('/panel/assets/')) return route.fulfill({path:path.join(root,'public',url.pathname.slice(7))});
            return route.fulfill({contentType:'text/html',body:render(snapshot)});
        });
        const first=await session.newPage(), second=await session.newPage();
        for (const page of [first,second]) await page.goto('http://panel.test/panel/statistics/sales');
        await second.setViewportSize({width:390,height:844});
        await second.locator('[name=draft]').fill('Draft from Bruxelles');
        await first.locator('summary').click();
        await first.locator('[name=shop_id]').selectOption('2');
        assert.equal(await first.locator('summary').textContent(),'Bruxelles');
        await first.locator('[data-shop-selector] button').click();
        await first.getByText('Namur',{exact:true}).filter({visible:true}).first().waitFor();
        await second.evaluate(()=>window.dispatchEvent(new Event('focus')));
        await second.locator('dialog[open]').waitFor();
        assert.equal(await second.locator('[name=draft]').inputValue(),'Draft from Bruxelles');
        await second.evaluate(()=>document.querySelector('form[action="/panel/save"]').requestSubmit());
        await second.locator('dialog a').click();
        await second.locator('summary').filter({hasText:'Namur'}).waitFor();
        assert.equal(await second.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
        assert.equal(switches,1);
        assert.equal(writes,0);
        await second.evaluate(()=>fetch('/panel/save',{method:'POST'}));
        assert.equal(writes,1);
        console.log('PASS: confirmed shop caption, switch, two-tab draft protection, stale submit blocked, new shop write and narrow layout');
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
