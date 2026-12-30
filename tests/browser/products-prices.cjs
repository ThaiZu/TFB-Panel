// Products > Tarifs on a computer: categories, margin gauges and the price panel, with the page's own script and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/products-prices.cjs   (SHOTS=<folder> saves pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const CATS = { 'Anti-Gaspi': 2.15, 'B.2.B - Cartons': 2.15, Biscuiterie: 2.15, Boissons: 3, 'Boissons chaudes': 2.15, Tartes: 2.15 };
let next = 1;
const product = (nom, categorie, prix, cout, max, more = {}) => ({ id: next++, nom, categorie, idCat: Object.keys(CATS).indexOf(categorie) + 1, coefCible: CATS[categorie], tva: 6, prix, max, horsMax: null,
    cout, coutEtat: cout == null ? 'manquant' : 'complet', margeAttendue: null, concurrents: null, caisse: true, periodes: ['Gamme Standard'], portions: [], ...more });
const PRODUCTS = [
    product('Flip-Flap & Boisson', 'Anti-Gaspi', null, null, 9.9), product('FlipFlap + Dessert', 'Anti-Gaspi', 6.5, 3.99, 9.9), product('Lunch <b>', 'Anti-Gaspi', 6.9, null, 14.9),
    product('Baguette Poivre & Sel', 'B.2.B - Cartons', 39.6, 3.03, 39.6, { coutEtat: 'partiel' }), product('Baguette Tradition', 'B.2.B - Cartons', null, 27.19, null, { caisse: false }),
    product('Amandes & Cannelles', 'Biscuiterie', 4.9, 1.84, 9.9, { concurrents: { min: 4.5, max: 5.2, n: 1, releves: [{ nom: 'Voisin', prix: 4.5, vu: '2026-12-01' }] } }), product('Damier', 'Biscuiterie', 4.9, 1.51, 9.9, { concurrents: { min: 4, max: 5.6, med: 4.7, n: 15, releves: [4, 4.05, 4.1, 4.15, 4.2, 4.25, 4.3, 4.35].map((prix, i) => ({ nom: 'Voisin ' + (i + 1), prix, vu: '2026-12-01' })) } }), product('Pecan', 'Biscuiterie', 4.9, 2.18, 9.9, { margeAttendue: 60 }), product('Rocher Coco', 'Biscuiterie', 0.9, 0.88, 0.9),
    product('Café', 'Boissons', 2.5, 0.45, 2.8), product('Jus d’orange', 'Boissons', 3.5, 1.6, 3.2, { horsMax: 'Le prix en caisse (3,50 €) est au-dessus du maximum du réseau (3,20 €).' }),
    product('Tarte au sucre', 'Tartes', null, null, null, { portions: [{ id: 901, nom: 'Demi', prix: 6.5, max: 9, horsMax: null, aSonPrix: true, pret: true, cout: 3.5, coutEtat: 'complet' }, { id: 902, nom: 'Entière', prix: 12.9, max: 15, horsMax: null, aSonPrix: true, pret: true, cout: 4.1, coutEtat: 'complet' }] }),
    product('Tarte vendue à perte', 'Tartes', 5, 5.4, 12),
    product('Spéculoos', 'Biscuiterie', 3.2, 1.1, 3.2), product('Thé', 'Boissons chaudes', 2.2, 0.4, 2.2),
];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px;background:#faf7f2"><div id="sd"></div><script>
window.posts=[];window.answers=[];window.reads=0;window.account=true;window.products=${JSON.stringify(PRODUCTS).replace(/</g, '\\u003c')};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
// The server's own rules (products.php: pdtCoefEtat, pxpPlanTtc), as the page receives them.
const judge=(o,cible)=>{const sure=o.coutEtat==='complet'&&o.prix>0;o.coef=sure?Math.round(o.prix/o.cout*100)/100:null;o.coefEtat=!sure?null:o.coef>=cible?'ok':o.coef>=.7*cible?'att':'ko';o.marge=sure?Math.round((1-o.cout/o.prix)*1000)/10:null;};
const list=()=>window.products.map(p=>{judge(p,p.coefCible);p.portions.forEach(o=>judge(o,p.coefCible));p.conseille=p.coutEtat==='complet'?Math.round(p.cout*p.coefCible*100)/100:null;p.margeEcart=p.margeAttendue!=null&&p.marge!=null?p.marge-p.margeAttendue:null;return p;});
window.DashTfb={esc,adresses:{produits:'#',developpement:'#'},client:()=>({entetes:{},LIEN:'',connecte:()=>window.account,connecter(){},attente:t=>'<p>'+esc(t)+'</p>',refus:t=>'<p>'+esc(t)+'</p>',
 get:async p=>{if(!p.endsWith('/tarifs'))return {ok:false,texte:'—'};window.reads++;return {ok:true,date:'2026-12-29',produits:structuredClone(list()),resume:{},concurrents:true,categories:[]};},
 post:async(action,body)=>{window.posts.push([action,body]);const refusal=!body.apercu&&window.answers.shift();if(refusal)throw Object.assign(Error(refusal.error),{corps:refusal});
  const p=window.products.find(x=>x.id===(body.produit||body.id)),o=action==='portion'?p.portions.find(x=>x.id===body.id):p,prix=+String(body.prix).replace(',','.'),ecrit=Math.round(prix*20)/20,perte=o.coutEtat==='complet'&&ecrit<o.cout?o.cout-ecrit:null;
  if(body.apercu)return {ok:true,apercu:true,avant:window.moved??o.prix,ecrit,arrondi:Math.abs(ecrit-prix)>=.005,magasin:window.account,compte:'Compte absent',texte:'En caisse : '+ecrit+' €',perte,perteTexte:perte?'marge négative':null};
  o.prix=ecrit;return {ok:true,nom:p.nom,prix:ecrit,message:'Prix de '+p.nom+' enregistré.'};}})};
</script><script>${read('js/shop-dashboard/products.js')}</script><script>document.getElementById('sd').append(window.DashProduits.racine(3,{apiBase:'',onglet:'tarifs'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'], ignoreDefaultArgs: ['--hide-scrollbars'] });
    try {
        for (const [width, height, menu = 0] of [[1660, 900], [1366, 768, 262], [1040, 720], [760, 900]]) {
            const page = await browser.newPage({ viewport: { width, height } }), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html); if (menu) { await page.evaluate(n => { document.body.style.paddingLeft = n + 'px'; }, menu); }   // the menu of the Panel
            await page.waitForSelector('.pdt-r');
            const shot = async name => { if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `prices-${width}-${name}.png`) }); };
            const text = selector => page.locator(selector).innerText().then(t => t.replace(/\s+/g, ' ').trim());
            const names = () => page.locator('.pdt-ls .pdt-l-nom').allInnerTexts();
            const tiles = () => page.locator('.pdt-es b').allInnerTexts();
            const pick = name => page.locator('.pdt-ls .pdt-l-nom', { hasText: name }).click();
            const category = name => page.locator('.pdt-cs button', { hasText: name }).click();
            const field = page.locator('#pdt-prix'), save = page.locator('[data-act=prix-ok]'), search = page.locator('#pdt-tq');
            const posts = () => page.evaluate(() => window.posts.splice(0));

            // The list: worst margin first in each category, what has no margin yet is counted and kept for its own tile.
            equal(await names(), ['FlipFlap + Dessert', 'Rocher Coco', 'Pecan', 'Amandes & Cannelles', 'Spéculoos', 'Damier', 'Jus d’orange', 'Café', 'Tarte vendue à perte', 'Demi', 'Entière', 'Thé'], 'Worst first in its category');
            equal(await tiles(), ['4', '2', '5', '4'], 'Every product counted once');
            equal(await page.locator('.pdt-cs button').count(), 7, 'All, then each category');
            equal(await page.locator('.pdt-cat .pdt-cible').allInnerTexts(), ['cible 53 %', 'cible 53 %', 'cible 67 %', 'cible 53 %', 'cible 53 %'], 'The target follows the coefficient of the category');
            const gauge = await page.locator('.pdt-l', { hasText: 'FlipFlap' }).locator('.pdt-j').evaluate(n => { const b = n.getBoundingClientRect(), f = n.children[0].getBoundingClientRect(), t = n.children[1].getBoundingClientRect(); return [f.width / b.width * 100, (t.x + t.width / 2 - b.x) / b.width * 100].map(Math.round); });
            check(Math.abs(gauge[0] - 39) <= 1 && Math.abs(gauge[1] - 53) <= 1, 'The bar is the margin, the mark is the target: ' + gauge);
            check((await text('.pdt-l:has-text("Jus")')).includes('au-dessus du maximum') && (await text('.pdt-l:has-text("Pecan")')).includes('marge attendue 60'), 'Why a green margin is to correct');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No sideways scroll at ' + width);
            const sizes = await page.locator('.pdt-es button').evaluateAll(L => [...new Set(L.map(n => Math.round(n.getBoundingClientRect().width)))]);
            check(sizes.length === 1 || Math.max(...sizes) - Math.min(...sizes) <= 1, 'Equal tiles');
            await shot('list');

            // Categories, states and search.
            await category('B.2.B'); equal(await names(), ['Baguette Poivre & Sel', 'Baguette Tradition'], 'A category shows everything it holds');
            check((await text('.pdt-ls')).includes('coût partiel') && (await text('.pdt-ls')).includes('prix à fixer'), 'What is missing is said');
            await category('Toutes'); await page.click('.pdt-es [data-v=nc]'); equal((await names()).length, 4, 'To complete');
            check((await text('.pdt-ls')).includes('Lunch <b>'), 'Names are text');
            await page.click('.pdt-es [data-v=nc]'); equal((await names()).length, 12, 'A second click lifts the filter');
            await search.pressSequentially('biscui'); equal([(await names()).length, await page.locator('.pdt-cs button').count(), await page.evaluate(() => document.activeElement.id)], [5, 2, 'pdt-tq'], 'A category found by its name, the field keeps the cursor');
            await search.fill('lunch'); equal(await names(), ['Lunch <b>'], 'A product without a cost is found too');
            await search.fill('zzz'); check((await text('.pdt-ls')).includes('Aucun produit') && await page.locator('.pdt-r').count() === 0, 'Nothing found'); await search.fill('');

            // The panel: the price moves the gauge, nothing is written before « Enregistrer ».
            await pick('FlipFlap'); equal([await field.inputValue(), await save.isDisabled(), await text('.pdt-r-m')], ['6,50', true, '39 %'], 'The price of today');
            check(await page.locator('.pdt-r').evaluate(n => n.getBoundingClientRect().top < innerHeight - 100), 'The panel is on the screen');
            await page.click('[data-act=prix-plus]'); equal(await field.inputValue(), '6,55', 'Five cents'); await page.click('[data-act=prix-moins]'); check(await save.isDisabled(), 'Back to the price of today');
            await page.locator('#pdt-curseur').evaluate(n => { window.same = n; n.value = 7.2; n.dispatchEvent(new Event('input', { bubbles: true })); });
            equal([await field.inputValue(), await text('.pdt-r-m'), await page.evaluate(() => window.same.isConnected)], ['7,20', '45 %', true], 'The slider is not redrawn while it moves');
            await page.click('[data-act=prix-conseille]'); equal([await field.inputValue(), await text('.pdt-r-m'), await page.locator('[data-act=prix-conseille]').count()], ['8,60', '54 %', 0], 'The advised price reaches the target');
            await shot('panel'); equal(await posts(), [], 'Nothing sent yet');
            for (const bad of ['', 'abc', '0', '1,234', '10']) { await field.fill(bad); check(await save.isDisabled(), 'Refused: ' + bad); }
            await field.fill('8,60'); await save.click(); await page.waitForFunction(() => window.reads === 2 && !document.querySelector('.cai-fil'));
            equal((await posts()).map(([a, b]) => [a, b.id, b.prix, b.apercu || 0]), [['prix', 2, '8,60', 1], ['prix', 2, '8,60', 0]], 'Checked by the server, then written');
            check((await text('.cai-msg')).includes('enregistré') && await field.inputValue() === '8,60' && await save.isDisabled(), 'Said, and read again');

            // The network maximum under the target.
            await pick('Rocher'); check((await text('.pdt-r')).includes('La cible demande 1,90 €') && await page.locator('[data-act=prix-conseille]').count() === 0, 'A target out of reach is said, not offered');
            await pick('Baguette Tradition').catch(() => {}); await search.fill('tradition'); equal([await field.inputValue(), await save.isDisabled(), await page.locator('.pdt-r [data-act=pourquoi]').count()], ['', true, 1], 'No price yet, and why it is not at the till');
            await page.click('[data-act=prix-conseille]'); check(await save.isEnabled(), 'A first price'); await search.fill('');

            // A loss is ticked, a portion is written as a portion, a price that moved meanwhile is shown first.
            await pick('Tarte vendue à perte'); await field.fill('5,20'); await save.click(); await page.waitForSelector('[data-champ=tperte]');
            check(await page.locator('[data-act=prix-confirmer]').isDisabled(), 'A loss waits for its box'); await shot('loss');
            await page.check('[data-champ=tperte]'); await page.click('[data-act=prix-confirmer]'); await page.waitForFunction(() => window.reads === 3 && !document.querySelector('.cai-fil'));
            equal((await posts()).at(-1), ['prix', { id: 13, prix: '5,20', aPerte: true }], 'Sold at a loss, on purpose');
            await pick('Demi'); await page.click('[data-act=prix-conseille]'); await save.click(); await page.waitForFunction(() => window.reads === 4 && !document.querySelector('.cai-fil'));
            equal((await posts()).at(-1), ['portion', { id: 901, produit: 12, prix: '7,55' }], 'The portion');
            await page.evaluate(() => { window.moved = 4.1; }); await pick('Damier'); await field.fill('4,50'); await field.press('Enter'); await page.waitForSelector('[data-act=prix-confirmer]');
            equal((await posts()).length, 1, 'The till moved meanwhile: shown, not written'); await page.keyboard.press('Escape'); equal(await field.inputValue(), '4,90', 'Escape gives the price of today back');
            await page.evaluate(() => { window.moved = undefined; window.answers.push({ error: 'Une promotion fixe ce prix.' }); }); await field.fill('4,50'); await save.click(); await page.waitForFunction(() => document.body.innerText.includes('Une promotion fixe ce prix.'));
            equal(await field.inputValue(), '4,50', 'After a refusal the price typed is still there');
            await page.evaluate(() => { window.account = false; }); await save.click(); await page.waitForSelector('.pdt-r [data-act=tfb-connecter]'); check(await page.locator('[data-act=prix-confirmer]').count() === 0, 'Without the account of the shop, nothing to confirm');

            // Indexer les prix : la portée, le taux, l'arrondi, le plafond du marché, puis l'écriture une par une.
            if (width === 1660) {
                await page.evaluate(() => { window.account = true; });
                await page.click('[data-act=indexer]'); await page.waitForSelector('.pdt-ix');
                const scope = v => page.selectOption('[data-champ=ix-cat]', v);
                const rate = v => page.fill('#ix-taux', v);
                const line = name => page.locator('.pdt-ix tbody tr', { hasText: name });
                const newPrice = name => line(name).locator('.pdt-ix-p').inputValue();
                const said = name => line(name).locator('td').last().innerText().then(t => t.replace(/[▾▴]/g, '').trim());
                // Le taux redessine les prix à chaque frappe, pour tout ce qui a de la marge sous le plafond.
                await scope(''); await page.selectOption('[data-champ=ix-arr]', '');
                const avant = +(await line('FlipFlap + Dessert').locator('.pdt-ix-av').innerText()).replace(/[^\d,]/g, '').replace(',', '.');
                const attendu = taux => (Math.round(avant * (1 + taux / 100) * 100) / 100).toFixed(2).replace('.', ',');
                await page.fill('#ix-taux', '5'); equal(await newPrice('FlipFlap + Dessert'), attendu(5), 'Five per cent');
                await page.fill('#ix-taux', '10'); equal(await newPrice('FlipFlap + Dessert'), attendu(10), 'Ten, right away, without leaving the field');
                // Un prix déjà au maximum du réseau ne bouge pas, ne compte pas, et sa case est hors d'usage.
                equal(await newPrice('Spéculoos'), '3,20', 'But not one already at the network ceiling');
                equal(await said('Spéculoos'), 'ramené au maximum du réseau', 'And the line says why');
                // Chaque ligne montre le chemin : la marge et le coefficient d'aujourd'hui, puis ceux du nouveau prix.
                equal((await line('Pecan').locator('.pdt-ix-dv').allInnerTexts()).map(t => t.replace(/\u00a0/g, ' ')),
                    ['56 % 60 %', '2,25 2,47'], 'The margin and the coefficient, before and after');
                check((await text('.pdt-ix-avis')).includes('déjà au maximum du réseau'), 'A warning says the ceiling blocks them');
                await scope('Boissons chaudes'); await page.fill('#ix-taux', '1');
                check((await text('.pdt-ix-avis')).startsWith('Aucun prix ne peut monter ici'), 'And when none of them can move, it says so');
                await scope('');
                check(await line('Spéculoos').locator('input[type=checkbox]').isDisabled(), 'Its box cannot be ticked');
                // Les catégories se cochent d'un bloc, et tout se coche ou se décoche d'un coup.
                const compte = async () => +(await text('[data-act=ix-ecrire]')).replace(/\D+/g, '');
                const total = await compte();
                equal(await page.locator('.pdt-ix-c').count(), 6, 'One heading per category, each once');
                await page.locator('[data-champ=ix-cat-on][data-cat=Boissons]').uncheck();
                equal(await compte(), total - 2, 'A whole category unticks');
                await page.click('[data-act=ix-aucun]'); check(await page.locator('[data-act=ix-ecrire]').isDisabled(), 'None left to index');
                await page.click('[data-act=ix-tous]'); equal(await compte(), total, 'And all of them come back');
                await page.selectOption('[data-champ=ix-arr]', 'h10');
                await scope('Boissons'); await rate('3');
                equal(await newPrice('Café'), '2,60', 'Three per cent, rounded up to ten cents');
                equal(await newPrice('Jus d’orange'), '3,20', 'The maximum of the network caps it');
                equal(await said('Jus d’orange'), 'ramené au maximum du réseau', 'And the line says so');
                await page.selectOption('[data-champ=ix-arr]', 'b50');
                equal(await newPrice('Café'), '2,50', 'Down to fifty cents');
                await page.selectOption('[data-champ=ix-arr]', 'h10');
                await scope('Biscuiterie'); await page.selectOption('[data-champ=ix-plaf]', 'med');
                equal(await newPrice('Amandes & Cannelles'), '4,50', 'Capped at the median of the competitors');
                equal(await said('Amandes & Cannelles'), 'ramené à la médiane', 'And the line says so');
                // Le plafond prend la médiane que le serveur calcule sur tous les relevés, pas celle des huit
                // moins chers qu'il renvoie : sinon Damier tomberait à 4,18 € au lieu de 4,70 €.
                equal(await newPrice('Damier'), '4,70', 'The median comes from the server, over every reading');
                equal(await said('Damier'), 'ramené à la médiane', 'And the line says so');
                await page.selectOption('[data-champ=ix-plaf]', '');
                // Cinq biscuits, mais Rocher Coco et Spéculoos sont au plafond : le bouton ne promet que ce qu'il écrira.
                check((await text('[data-act=ix-ecrire]')).startsWith('Indexer 3'), 'Only the biscuits that can move');
                await line('Damier').locator('input[type=checkbox]').uncheck();
                check((await text('[data-act=ix-ecrire]')).startsWith('Indexer 2'), 'One less once unchecked');
                await line('Pecan').locator('.pdt-ix-p').fill('6,00');
                equal(await said('Pecan'), 'prix tapé', 'A price typed by hand wins');
                // Le résumé donne la hausse, la marge, le coefficient et le compte au-dessus du marché.
                equal((await text('.pdt-ix-fen .cai-res')).replace(/\u00a0/g, ' '),
                    '2 prix · hausse moyenne 13,3 % · marge moyenne 59,0 % → 63,8 % · coefficient moyen 2,46 → 2,76 · au-dessus du marché 0 · 2 sans changement, dont 2 au maximum du réseau',
                    'The summary adds the coefficient, the count above the market and what the ceiling blocks');
                // La position ouvre les relevés du produit, du moins cher au plus cher, avec l'écart au nouveau prix.
                await line('Amandes & Cannelles').locator('[data-act=ix-voir]').click();
                equal((await text('.pdt-ix-l')).replace(/\u00a0/g, ' '), 'Voisin vu le 01/12 4,50 € −0,60 €', 'The competitors, with the gap to the new price');
                await shot('index');
                await line('Amandes & Cannelles').locator('[data-act=ix-voir]').click(); check(await page.locator('.pdt-ix-l').count() === 0, 'And it closes');

                // L'écriture : l'aperçu du serveur, puis le prix, article par article.
                await posts();
                await scope('Boissons'); await rate('3'); await page.click('[data-act=ix-ecrire]');
                await page.waitForFunction(() => document.body.innerText.includes('2 prix écrits'));
                equal(await posts(), [['prix', { id: 10, prix: '2,60', apercu: 1 }], ['prix', { id: 10, prix: '2,60' }],
                    ['prix', { id: 11, prix: '3,20', apercu: 1 }], ['prix', { id: 11, prix: '3,20' }]], 'Each price checked, then written');

                // Une marge négative n'est pas écrite en masse : elle se confirme une par une.
                await posts(); await scope('Tartes'); await rate('-5');
                await page.click('[data-act=ix-ecrire]');
                await page.waitForFunction(() => document.body.innerText.includes('à reprendre à la main'));
                equal(await said('Tarte vendue à perte'), 'marge négative, à confirmer une par une', 'The loss is left alone');
                equal((await posts()).filter(x => x[1].id === 13 && !x[1].apercu).length, 0, 'And never written');
                equal(await said('Demi'), 'écrit 7,20 €', 'The portions are written');
                await page.click('.pdt-ix-fen [data-act=fermer]'); check(await page.locator('.pdt-ix').count() === 0, 'The window closes');
                await page.evaluate(() => { window.account = false; });
            }

            // La fenêtre à toutes les largeurs : elle tient dans l'écran, et c'est le tableau qui défile.
            await page.click('[data-act=indexer]'); await page.waitForSelector('.pdt-ix');
            equal(await page.locator('.pdt-ix-fen .confirm__box').evaluate((n, w) => [n.getBoundingClientRect().right <= w + 1, n.scrollWidth <= n.clientWidth + 1], width),
                [true, true], 'The window fits across');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), 'And the page does not spill sideways');
            await shot('index-fen'); await page.keyboard.press('Escape'); check(await page.locator('.pdt-ix').count() === 0, 'Escape closes it');

            // The list keeps its place.
            for (const part of ['.pdt-cs', '.pdt-ls']) {
                equal(await page.locator(part).evaluate(n => { n.style.maxHeight = '40px'; const w = [n.offsetWidth - n.clientWidth - 2 * n.clientLeft, getComputedStyle(n, '::-webkit-scrollbar-thumb').backgroundColor]; n.style.maxHeight = ''; return w; }), [3, 'rgb(141, 29, 44)'], 'A ruby line of 3 px scrolls ' + part);
            }
            const list = page.locator('.pdt-ls'); await page.addStyleTag({ content: '#sd .pdt-ls{max-height:200px!important}' });
            const row = page.locator('.pdt-l').nth(5); await row.scrollIntoViewIfNeeded(); const place = await list.evaluate(n => n.scrollTop); check(place > 0, 'Scrolled'); await row.click(); equal(await list.evaluate(n => n.scrollTop), place, 'Choosing a product does not move the list');
            await category('Biscuiterie'); equal(await list.evaluate(n => n.scrollTop), 0, 'A category starts at its top');
            equal(errors, [], 'No page error');
            await page.close();
        }
        console.log(`Products prices: ${checks} checks passed`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
