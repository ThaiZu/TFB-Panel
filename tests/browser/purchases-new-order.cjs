// Supplier orders > New order: one category at a time, everything to 0 and back; TF Buddy's answers are fixtures.
// Run: node tests/browser/purchases-new-order.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const script = process.env.PURCHASES_JS ? fs.readFileSync(process.env.PURCHASES_JS, 'utf8') : read('js/shop-dashboard/purchases.js');
const line = (id, nom, cat, propose, prixColis, more = {}) => ({ id, nom, cat, stock: 0, mini: 0, aCommander: propose * 4, clients: 0, unite: 'pcs', colis: 6, sansColis: false, prixColis, faux: false, actif: true, plafond: null, propose, ...more });
const LINES = [
    line(1, 'Cookie Avoine', 'Cookies', 2, 48.46), line(2, 'Cookie Caramel', 'Cookies', 1, 55.18), line(3, 'Cookie Nature', 'Cookies', 0, 40),
    line(4, 'Duo Chocolat', 'Entremets <b> & "190"', 1, 48.34, { stock: 12, clients: 2 }), line(5, 'Sablé breton', 'Fond à garnir', 1, 35.64), line(6, 'Granola', 'Granola', 0, 90.59),
];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px"><div id="sd"></div><script>
window.posts=[];const LINES=${JSON.stringify(LINES).replace(/</g, '\\u003c')};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,client:()=>({entetes:{},connecte:()=>true,connecter(){},attente:t=>'<p class="ach-vide">'+esc(t)+'</p>',refus:t=>'<p>'+esc(t)+'</p>',
 get:async(url,prm)=>url.endsWith('/matieres')?{ok:true,matieres:[],fournisseurs:[{id:7,nom:'SLFood'},{id:8,nom:'Autre'}]}:url.endsWith('/besoin')?{ok:true,lignes:structuredClone(LINES),conditions:{jours:[2,6],delai:0,minimum:0,paliers:[]},dates:['2027-01-02'],faux:0}:{ok:true,enCours:[],recues:[],demandes:[]},
 post:async(action,body)=>{window.posts.push([action,body]);return {ok:true};}})};
</script><script>${script}</script><script>document.getElementById('sd').append(window.DashAchats.racine(3,{apiBase:'',page:'cmdfour',onglet:'nouvelle'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, width, height] of [['1920', 1920, 1080], ['1000', 1000, 800], ['390', 390, 844]]) {
            const page = await browser.newPage({ viewport: { width, height } }), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html); await page.waitForSelector('.ach-qte');
            const shot = async state => { if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `new-order-${name}-${state}.png`) }); };
            await shot('open');
            if (process.env.PURCHASES_JS) { await page.close(); continue; }
            const rows = () => page.locator('.ach-qte input').evaluateAll(list => list.map(n => [+n.dataset.id, +n.value]));
            const category = page.locator('[data-champ=nvCat]'), zero = page.locator('[data-act=nv-zero]'), back = page.locator('[data-act=nv-propose]'), order = page.locator('[data-act=nv-commander]');
            const amount = async () => (await order.innerText()).replace(/\s/g, ' ');
            equal(await category.locator('option').allInnerTexts(), ['Toutes les catégories', 'Cookies', 'Entremets <b> & "190"', 'Fond à garnir', 'Granola'], 'Every category once, in the order of the list');
            equal(await rows(), [[1, 2], [2, 1], [4, 1], [5, 1]], 'What TF Buddy proposes');
            const cells = n => page.locator(`.ach-carte tbody tr:not(.ach-gr):not(.ach-tot) td:nth-child(${n})`).allInnerTexts();
            equal((await page.locator('.ach-carte thead th').allTextContents()).slice(3, 5), ['Commandes clients', 'Besoin 7 j'], 'The clients’ orders have their own column, before the need');
            equal([await cells(4), await cells(5)], [['0', '0', '2', '0'], ['8', '4', '4', '4']], 'What the clients ordered, and the need alone');
            const all = await amount();
            const heads = () => page.locator('tr.ach-gr').allInnerTexts();
            equal((await heads()).map(t => t.trim()), ['▾ Cookies 2 sur 3 tout montrer', '▾ Entremets <b> & "190" 1', '▾ Fond à garnir 1'], 'A heading for each category: what is shown, out of how many');
            await page.locator('tr.ach-gr').first().click();
            equal([await rows(), await amount()], [[[4, 1], [5, 1]], all], 'A folded category hides its lines, the order stays whole');
            await page.locator('tr.ach-gr').first().click();
            await page.click('[data-act=nv-tout]');
            equal(await rows(), [[1, 2], [2, 1], [3, 0], [4, 1], [5, 1], [6, 0]], 'Show all: every material, in its own category');
            equal([await heads().then(L => L.map(t => t.trim())), await amount()], [['▾ Cookies 3 réduire', '▾ Entremets <b> & "190" 1', '▾ Fond à garnir 1', '▾ Granola 1'], all], 'Every category, the order unchanged');
            const everything = page.getByRole('switch', { name: 'Tout montrer' }), one = page.getByRole('button', { name: 'Tout montrer : Cookies' });
            check(await everything.getAttribute('aria-checked') === 'true' && await everything.evaluate(e => e === document.activeElement), 'The switch is on and keeps the focus'); await shot('all');
            await one.click(); equal(await rows(), [[1, 2], [2, 1], [4, 1], [5, 1], [6, 0]], 'One category reduced, the others whole');
            await everything.click(); equal(await rows(), [[1, 2], [2, 1], [4, 1], [5, 1]], 'Off: what is proposed');
            await one.click(); equal(await rows(), [[1, 2], [2, 1], [3, 0], [4, 1], [5, 1]], 'One category whole');
            await one.click(); await page.locator('tr.ach-gr td').first().click({ position: { x: 5, y: 8 } });
            await one.click(); equal(await rows(), [[1, 2], [2, 1], [3, 0], [4, 1], [5, 1]], 'A folded category opens to show all');
            await one.click();

            await category.selectOption('Entremets <b> & "190"');
            equal([await rows(), await heads()], [[[4, 1]], []], 'One category, no heading to repeat it');
            equal(await amount(), all, 'The order stays whole');
            check((await page.locator('.ach-tot').first().innerText()).includes('4 lignes, toutes catégories'), 'The total says what it counts');
            await category.selectOption('Granola');
            equal([await rows(), await zero.isDisabled()], [[], true], 'Nothing proposed there');
            await page.click('[data-act=nv-tout]'); equal(await rows(), [[6, 0]], 'The others of that category only'); await page.click('[data-act=nv-tout]');

            await category.selectOption('Cookies'); await shot('category');
            await zero.click();
            equal(await rows(), [[1, 0], [2, 0]], 'The category to 0, its lines still there');
            await category.selectOption('');
            equal(await rows(), [[1, 0], [2, 0], [4, 1], [5, 1]], 'The other categories untouched');
            await zero.click(); await shot('zero');
            equal(await rows(), [[1, 0], [2, 0], [4, 0], [5, 0]], 'Everything to 0, in place');
            check(await order.isDisabled(), 'Nothing to order');
            await page.click('[data-act=colis][data-id="5"][data-v="1"]');
            equal(await rows(), [[1, 0], [2, 0], [4, 0], [5, 1]], 'A line filled in does not move');
            await category.selectOption('Cookies'); await order.click();
            await page.waitForFunction(() => window.posts.length);
            equal((await page.evaluate(() => window.posts))[0][1].lignes, [{ matiere: 5, colis: 1 }], 'Ordered: the lines above 0, even hidden by the category');

            await page.click('[data-act=onglet][data-v=nouvelle]'); await page.waitForSelector('.ach-qte');
            await zero.click(); await back.click();
            equal([await rows(), await amount()], [[[1, 2], [2, 1], [4, 1], [5, 1]], all], 'Back to what TF Buddy proposes');
            await category.selectOption('Cookies'); await page.selectOption('[data-champ=nvF]', { index: 1 }); await page.waitForSelector('.ach-qte');
            equal(await category.inputValue(), '', 'Another supplier: every category again');
            const sizes = await page.locator('.ach-nv-tete .ach-outils > *').evaluateAll(list => list.map(n => n.getBoundingClientRect()).map(r => [r.left >= 0, r.right <= innerWidth]));
            check(sizes.flat().every(Boolean), 'Both controls on the screen at ' + width);
            equal(errors, [], 'No script error');
            await page.close();
        }
        console.log(`Purchases, new order: ${checks} checks passed`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
