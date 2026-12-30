// The real Panel partial and JS with a stub Ajax boundary. Set PHP_BIN and CHROMIUM_PATH when needed.
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const fragment = execFileSync(process.env.PHP_BIN || 'php', ['-r', String.raw`
require 'public/vendor/autoload.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader('views'), ['autoescape'=>'html']);
echo $twig->render('product/composition.twig', [
   'product_data'=>new class {function getId(){return 5610002;} function getName(){return 'Plateau mini sandwiches - 20 pièces';}},
   'labels'=>json_decode(file_get_contents('public/resources/lang/page/fr/product.json'), true)['composition'],
   'user'=>['idShop'=>2], 'compositionCsrf'=>'test-token', 'currency_symbol'=>'€',
]);
`], {cwd:root, encoding:'utf8'});
const read = file => fs.readFileSync(path.join(root, 'public/assets', file), 'utf8');
const css = ['bootstrap', 'app', 'franchise-ui/tokens', 'franchise-ui/ui', 'franchise-ui/operations'].map(file=>read('css/'+file+'.css')).join('\n');
const html = `<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width">
<style>${css}</style><body class="fb-shell fb-ui fb-operations"><main id="main-content" style="padding:16px">
${fragment}</main><script>${read('js/product-composition.js')}</script></body></html>`;

async function scenario(browser, width) {
    const page = await browser.newPage({viewport: {width,height:1080}});
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    let state = {version:0, enabled:false, names:{fr:'',nl:'',pl:''}, min_pieces:20, max_pieces:20, items:[]};
    const candidates = [{id_product:1,name:'Mini Thon <b>'},{id_product:2,name:'Mini Club avec salade et tomates, sauce au choix'}];
    let reads = 0, writes = 0, conflict = false;
    await page.route('**/*', async route=>{
        const req=route.request(), url = new URL(req.url());
        if (url.pathname === '/') return route.fulfill({contentType:'text/html', body:html});
        if (url.pathname !== '/ajax/products/5610002/composition') return route.abort();
        assert.equal(req.headers()['x-composition-shop'],'2');
        if (req.method() === 'GET') reads++;
        else {
            assert.equal(req.method(),'PUT');
            assert.equal(req.headers()['x-csrf-token'],'test-token');
            if (conflict) return route.fulfill({status:409, json:{success:false}});
            writes++;
            const body = req.postDataJSON();
            assert.equal(body.version,state.version);
            state = {...body,version:body.version+1,items:body.items.map(item => ({...item, name:candidates.find(c=>c.id_product===item.id_product).name}))};
        }
        await route.fulfill({json:{success:true, data:{...state,candidates}}});
    });
    const q = s=>page.locator('#product-composition '+s);
    const open = async()=>{
        await page.goto('https://panel.test/');
        await q('summary').press('Enter');
        await q('[name=enabled]').waitFor();
    };
    await open();
    await q('[name=enabled]').check();
    await q('[name=fr]').fill('Ma sélection');
    await q('[name=min_pieces]').fill('16');
    await q('#comp-search').fill('absent');
    assert(await q('[data-add]').isDisabled());
    await q('#comp-search').fill('thon');
    await q('#comp-search').press('Enter');
    assert.match(await q('[data-name]').innerText(), /<b>/);
    await q('[data-limit]').fill('12');
    await q('[type=submit]').click();
    assert.match(await q('[data-notice]').innerText(),/minimum/);
    assert.equal(writes,0);
    await q('[data-add]').click();
    const delta = q('[data-delta]').last();
    await delta.fill('');
    await delta.pressSequentially('0,50');
    assert.equal((await delta.inputValue()).replace(',', '.'), '0.50');
    for (const invalid of ['-1', '1000', '0.555', '1,5.0', '1e2']) {
      await delta.fill(invalid);
      assert.equal(await delta.evaluate(el => el.checkValidity()), false);
    }
    await delta.fill('0,50');
    await q('[data-up]').last().click();
    assert.equal(await q('[data-item]').first().getAttribute('data-item'),'2');
    assert(await q('[data-add]').isDisabled());
    await q('[type=submit]').click();
    await q('.alert-success').waitFor();
    assert.equal(writes,1);
    assert.equal(state.min_pieces,16);
    assert.equal(state.enabled,true);
    assert.equal(state.items[0].price_delta,'0.50');
    assert.equal(state.items[1].max_quantity,12);
    await open();
    assert.equal(reads,2);
    assert.equal(await q('[name=fr]').inputValue(),'Ma sélection');
    assert.equal(await q('[data-delta]').first().inputValue(),'0.50');
    if(process.env.SHOTS) await page.screenshot({path:path.join(process.env.SHOTS,'panel-composition-'+width+'.png'),fullPage:true});
    assert(await page.evaluate(()=>document.documentElement.scrollWidth <= window.innerWidth));
    await q('[data-remove]').first().click();
    await q('[data-cancel]').click();
    assert.equal(await q('[data-item]').count(),2);
    conflict=true;
    await q('[name=fr]').fill('Modification');
    await q('[type=submit]').click();
    await q('[data-reload]').waitFor();
    assert.equal(await q('[name=fr]').inputValue(),'Modification');
    assert(await q('[type=submit]').isDisabled());
    await q('[data-reload]').click();
    await page.waitForFunction(()=>document.querySelector('#comp-fr').value==='Ma sélection');
    conflict=false;
    await q('[name=enabled]').uncheck();
    await q('[type=submit]').click();
    await q('.alert-success').waitFor();
    assert.equal(state.enabled,false);
    assert.equal(state.items.length,2);
    await open();
    assert.equal(await q('[name=enabled]').isChecked(),false);
    await q('[name=enabled]').check();
    await q('[type=submit]').click();
    await q('.alert-success').waitFor();
    assert.equal(state.enabled,true);
    assert.equal(writes,3);
    assert.equal(state.items[0].price_delta,'0.50');
    assert.equal(state.items[1].max_quantity,12);
    assert.deepEqual(errors,[]);
    await page.close();
}
(async()=>{
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || undefined, args:['--no-sandbox']});
    try {
        for(const width of [1920,992,991,768,767,390]) {
            await scenario(browser,width);
            console.log('Composition OK', width);
        }
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
