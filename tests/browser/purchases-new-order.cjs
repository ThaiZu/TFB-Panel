// Supplier orders > New order: one category at a time, everything to 0 and back; TF Buddy's answers are fixtures.
// Run: node tests/browser/purchases-new-order.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const script = process.env.PURCHASES_JS ? fs.readFileSync(process.env.PURCHASES_JS, 'utf8') : read('js/shop-dashboard/purchases.js');
const line = (id, nom, cat, propose, prixColis, more = {}) => ({ id, nom, cat, stock: 0, mini: 0, aCommander: propose * 4, conso: propose * 4, enRoute: 0, clients: 0, unite: 'pcs', colis: 6, sansColis: false, prixColis, faux: false, actif: true, plafond: null, propose, ...more });
const year = new Date().getFullYear();
const LINES = [
    line(1, 'Cookie Avoine', 'Cookies', 2, 48.46, { modif: `${year}-12-12 12:20` }), line(2, 'Cookie Caramel', 'Cookies', 1, 55.18, { modif: `${year - 1}-11-03T08:05` }), line(3, 'Cookie Nature', 'Cookies', 0, 40),
    line(4, 'Duo Chocolat', 'Entremets <b> & "190"', 1, 48.34, { stock: 12, clients: 2, conso: 12, mini: 6 }), line(5, 'Sablé breton', 'Fond à garnir', 1, 35.64, { mini: 10 }), line(6, 'Granola', 'Granola', 0, 90.59, { stock: 5 }),
];
// The last 6 weeks: 42 a day or none; what is set today for each.
const WEEKS = LINES.map((l, i) => ({ id: l.id, nom: l.nom, cat: l.cat, unite: 'pcs', vendu: [42, 84, 0, 42, 63, 21][i], actuel: [0, 1.8, 3, 1, 5, 0.4][i], propose: [1, 2, 0, 1, 1.5, 0.5][i] }));
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px"><div id="sd"></div><script>
window.posts=[];window.gets=[];const WEEKS=${JSON.stringify(WEEKS).replace(/</g, '\\u003c')};const LINES=${JSON.stringify(LINES).replace(/</g, '\\u003c')};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,client:()=>({entetes:{},connecte:()=>true,connecter(){},attente:t=>'<p class="ach-vide">'+esc(t)+'</p>',refus:t=>'<p>'+esc(t)+'</p>',
 get:async(url,prm)=>window.gets.push([url,prm])&&url.endsWith('/matieres')?{ok:true,matieres:[],fournisseurs:[{id:7,nom:'SLFood'},{id:8,nom:'Autre'}]}:url.endsWith('/besoin')?{ok:true,lignes:structuredClone(LINES),conditions:{jours:[2,6],delai:0,minimum:0,paliers:[]},dates:['2027-01-02','2027-01-05','2027-01-09'],suites:['2027-01-05','2027-01-09','2027-01-12'].filter(d=>d>(prm.livraison||'2027-01-02')),parametres:{jours:prm.tenir==='2027-01-09'?10:prm.livraison==='2027-01-05'?10:6,debut:'2026-12-30',ventes:prm.ventes,livraison:prm.livraison||'2027-01-02',tenir:prm.tenir||(prm.livraison==='2027-01-05'?'2027-01-09':'2027-01-05')},enRouteLu:!window.noRoute,demande:null,faux:0}:url.endsWith('/consommation')?(window.noWeeks?Promise.reject(new Error('non')):{ok:true,jours:42,lignes:structuredClone(WEEKS)}):{ok:true,enCours:[],recues:[],demandes:[]},
 post:async(action,body)=>{window.posts.push([action,body]);if(action==='minimums'){const no=body.lignes.map(l=>l.matiere).filter(i=>i===2);body.lignes.forEach(l=>{if(l.matiere!==2)WEEKS.find(w=>w.id===l.matiere).actuel=l.minimum;});return {ok:true,faits:body.lignes.map(l=>l.matiere).filter(i=>i!==2),refuses:no};}return {ok:true};}})};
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
            const category = page.locator('[data-champ=nvCat]'), zero = page.locator('[data-act=nv-zero]'), back = page.locator('[data-act=nv-propose]'), next = page.locator('.ach-nv-suite .btn--primary');
            const amount = async () => (await page.locator('.ach-nv-somme').innerText()).replace(/\s+/g, ' ');
            const order = async () => { for (const n of [2, 3, 4]) { await next.click(); await page.waitForSelector(`.ach-nv-etapes [data-id="${n}"][aria-current=step]`); } await page.click('[data-act=nv-commander]'); };
            equal(await category.locator('option').allInnerTexts(), ['Toutes les catégories', 'Cookies', 'Entremets <b> & "190"', 'Fond à garnir', 'Granola'], 'Every category once, in the order of the list');
            equal(await rows(), [[1, 2], [2, 1], [4, 1], [5, 1]], 'What TF Buddy proposes');
            const cells = n => page.locator(`.ach-carte tbody tr:not(.ach-gr):not(.ach-tot) td:nth-child(${n})`).allInnerTexts().then(L => L.map(t => t.replace(/\s+/g, ' ').trim()));
            const titles = () => page.locator('.ach-carte thead th').allTextContents();
            const table = async (...columns) => { const C = []; for (const n of columns) C.push(await cells(n)); return C[0].map((_, i) => C.map(c => c[i])); };
            equal(await titles(), ['Matière', 'Ventes prévues', '+Commandes clients', '+Stock min. calculé', '=Besoin total', '−En stock', 'Mis à jour', '=À commander', 'Proposé', 'Colis', 'Pièces', 'Prix colis HT', 'Valeur HT'], 'The columns read as a sum');
            equal(await table(2, 3, 4, 5, 6, 8), [['8', '0', '1', '9', '0 pcs', '9'], ['4', '0', '2', '6', '0 pcs', '6'], ['12', '2', '1', '15', '12 pcs', '3'], ['4', '0', '2', '6', '0 pcs', '6']], 'Sales, clients and one day kept aside, less the stock');
            equal(await cells(7), ['12/12 - 12:20', `03/11/${year - 1} - 08:05`, '—', '—'], 'When the stock last changed; the year when it is another one; a dash when not known');
            check(await page.locator('.ach-carte table').evaluate(t => { const w = r => [...r.cells].reduce((n, c) => n + c.colSpan, 0); return [...t.rows].every(r => w(r) === w(t.rows[0])); }), 'Every row spans all the columns');
            if (width >= 1000) check(await page.locator('.ach-carte table').evaluate(t => t.getBoundingClientRect().right <= t.closest('.ach-carte').getBoundingClientRect().right + 1), 'The value is seen without scrolling sideways at ' + width);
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
            check(await next.isDisabled(), 'Nothing to order');
            await page.click('[data-act=colis][data-id="5"][data-v="1"]');
            equal(await rows(), [[1, 0], [2, 0], [4, 0], [5, 1]], 'A line filled in does not move');
            await category.selectOption('Cookies'); await order();
            await page.waitForFunction(() => window.posts.length);
            equal((await page.evaluate(() => window.posts))[0][1].lignes, [{ matiere: 5, colis: 1 }], 'Ordered: the lines above 0, even hidden by the category');

            await page.click('[data-act=onglet][data-v=nouvelle]'); await page.waitForSelector('.ach-qte');
            await zero.click(); await back.click();
            equal([await rows(), await amount()], [[[1, 2], [2, 1], [4, 1], [5, 1]], all], 'Back to what TF Buddy proposes');
            await category.selectOption('Cookies'); await page.selectOption('[data-champ=nvF]', { index: 1 }); await page.waitForSelector('.ach-qte');
            equal(await category.inputValue(), '', 'Another supplier: every category again');
            const sizes = await page.locator('.ach-nv-tete .ach-outils > *').evaluateAll(list => list.map(n => n.getBoundingClientRect()).map(r => [r.left >= 0, r.right <= innerWidth]));
            check(sizes.flat().every(Boolean), 'Both controls on the screen at ' + width);
            // The dates: only the supplier's deliveries; the days follow.
            const last = () => page.evaluate(() => window.gets.filter(g => g[0].endsWith('/besoin')).at(-1)[1]);
            const options = f => page.locator(`[data-champ=${f}] option`).allInnerTexts();
            equal([await options('nvDate'), await options('nvTenir'), await page.locator('.ach-jours').innerText()], [['sam. 02/01', 'mar. 05/01', 'sam. 09/01'], ['mar. 05/01', 'sam. 09/01', 'mar. 12/01'], '6 jours'], 'Deliveries only, until the next one');
            await page.selectOption('[data-champ=nvTenir]', '2027-01-09'); await page.waitForFunction(() => document.querySelector('.ach-jours')?.textContent === '10 jours');
            equal([(await last()).livraison, (await last()).tenir], ['2027-01-02', '2027-01-09'], 'Holding out longer');
            await page.selectOption('[data-champ=nvDate]', '2027-01-05'); await page.waitForSelector('.ach-qte');
            equal([(await last()).livraison, (await last()).tenir], ['2027-01-05', undefined], 'Another delivery: until the one after it');
            equal(await page.evaluate(() => window.gets.filter(g => g[0].endsWith('/consommation')).length), 2, 'The 6 weeks are read once for each supplier');
            // The days kept aside, then the two ways to order.
            const reserve = page.locator('[data-champ=nvReserve]');
            await reserve.fill('3'); await reserve.press('Tab'); equal(await cells(4), ['3', '6', '3', '5'], 'Three days kept aside, whole pieces');
            await reserve.fill('99'); await reserve.press('Tab'); equal(await reserve.inputValue(), '14', 'Kept within its limits');
            await reserve.fill('0'); await reserve.press('Tab'); equal(await cells(4), ['0', '0', '0', '0'], 'None');
            await reserve.fill('1'); await reserve.press('Tab');
            await page.getByRole('button', { name: 'Stock minimum', exact: true }).click();
            equal((await titles()).slice(1, 9), ['Stock minimum', '+Commandes clients', '=Besoin total', '−En stock', 'Mis à jour', '=À commander', 'Proposé', 'Colis'], 'By the minimum: neither sales nor days aside');
            equal([await rows(), await table(2, 3, 4, 5, 7), await reserve.count()], [[[5, 2]], [['10', '0', '10', '0 pcs', '10']], 0], 'Only what is under its minimum'); await shot('minimum');
            await page.getByRole('button', { name: 'Calcul', exact: true }).click(); equal(await rows(), [[1, 2], [2, 1], [4, 1], [5, 1]], 'Back to the calculation');

            // The automatic mode: seen with its deliveries and what it needs, not open.
            const auto = page.locator('[data-act=nv-mode][data-v=auto]'), deliveries = page.getByLabel('Livraisons prévues');
            equal([await auto.textContent(), await auto.isDisabled(), await deliveries.inputValue(), await deliveries.isDisabled()], ['Automatique en construction', true, '2', true], 'Automatic: grey, two deliveries');
            const info = page.getByRole('button', { name: 'Comment fonctionne le mode automatique' }), bubble = page.getByRole('tooltip');
            equal([await bubble.count(), await info.getAttribute('aria-describedby') === await page.locator('.sd-bulle').getAttribute('id')], [0, true], 'The explanation is closed, and tied to its button');
            check(await info.evaluate(n => n.closest('.sd-info').previousElementSibling.dataset.v === 'auto'), 'Right beside Automatic');
            await info.click(); await bubble.waitFor();
            equal(await bubble.innerText().then(t => t.replace(/\s+/g, ' ').trim()), 'Mode automatique TF Buddy prépare la commande seul : stock minimum + commandes clients, pour le nombre de livraisons prévues. Il faut Portique RFID installé Stripe connecté', 'What it does and what it needs');
            check(await bubble.evaluate(n => { const r = n.getBoundingClientRect(), e = document.elementFromPoint(r.left + r.width / 2, r.bottom - 8); return r.left >= 0 && r.right <= innerWidth && n.contains(e); }), 'The bubble is whole and above the table at ' + width); await shot('auto');
            await page.mouse.move(0, 0); await info.press('Escape'); equal(await bubble.count(), 0, 'Closed with Escape');
            await info.hover(); await bubble.waitFor(); await bubble.hover(); equal(await bubble.count(), 1, 'Open under the mouse, and while it is read'); await page.mouse.move(0, 0); equal(await bubble.count(), 0, 'And closed after');
            check(await page.locator('.ach-choix > *').evaluateAll(L => L.map(n => n.getBoundingClientRect()).every(r => r.left >= 0 && r.right <= innerWidth)), 'The three ways to order fit at ' + width);

            // The minimums from the last 6 weeks: the old one beside the new one.
            await page.getByRole('button', { name: 'Calculer les minimums' }).click(); await page.waitForSelector('.ach-min');
            const ticked = () => page.locator('[data-champ=minPris]').evaluateAll(L => L.filter(n => n.checked).map(n => +n.dataset.id));
            const gaps = () => page.locator('.ach-min tbody tr:not(.ach-min-cat) td:last-child').evaluateAll(L => L.map(n => [n.textContent, n.firstElementChild?.className ?? '']));
            equal(await gaps(), [['nouveau', ''], ['+ 11 %', ''], ['− 100 %', 'ach-ko'], ['identique', 'ach-faible'], ['− 70 %', 'ach-ko'], ['+ 25 %', 'ach-att']], 'The gap and its colour');
            equal(await ticked(), [1, 2, 6], 'A big gap is left to tick by hand'); await shot('minimums');
            const box = await page.locator('.ach-fen .confirm__box').boundingBox();
            check(box.x >= 0 && box.x + box.width <= width, 'The window fits at ' + width);
            check(await page.locator('.ach-fen-table').evaluate(n => n.scrollWidth <= n.clientWidth), 'The gap is seen without scrolling sideways at ' + width);
            const whole = page.locator('[data-champ=minTous][data-id="Fond à garnir"]');
            await whole.check(); equal(await ticked(), [1, 2, 5, 6], 'A whole category'); await whole.uncheck(); equal(await ticked(), [1, 2, 6], 'And back');
            const every = page.locator('[data-champ=minTous][data-id=""]');
            await every.check(); equal(await ticked(), [1, 2, 3, 5, 6], 'Everything, but what does not change'); await every.uncheck(); equal([await ticked(), await page.locator('[data-act=minimums-ok]').isDisabled()], [[], true], 'Nothing to save');
            await page.locator('[data-champ=minVal][data-id="5"]').fill('4.5'); await page.locator('[data-champ=minVal][data-id="5"]').press('Tab');
            equal([await ticked(), (await gaps())[4]], [[5], ['− 10 %', '']], 'A minimum typed by hand is ticked');
            await page.locator('[data-champ=minPris][data-id="2"]').check(); await page.locator('[data-champ=minPris][data-id="1"]').check();
            await page.getByRole('button', { name: 'Enregistrer 3 minimums' }).click(); await page.waitForSelector('.ach-msg.ach-ko');
            equal((await page.evaluate(() => window.posts.filter(p => p[0] === 'minimums'))).map(p => p[1].lignes), [[{ matiere: 1, minimum: 1 }, { matiere: 2, minimum: 2 }, { matiere: 5, minimum: 4.5 }]], 'Only what is ticked is sent');
            const said = await page.locator('.ach-msg').first().innerText();
            check(said.includes('2 minimums enregistrés sur 3') && said.includes('Cookie Caramel'), 'What passed, and what TF Buddy refused by name: ' + said);
            await page.waitForSelector('.ach-qte'); await page.getByRole('button', { name: 'Calculer les minimums' }).click(); await page.waitForSelector('.ach-min');
            equal((await gaps())[0], ['identique', 'ach-faible'], 'Read again after saving'); await page.getByRole('button', { name: 'Annuler' }).click();

            // The 6 weeks unreadable, the orders on the way unreadable: said, and the order still works.
            await page.evaluate(() => { window.noWeeks = window.noRoute = true; }); await page.selectOption('[data-champ=nvF]', { index: 0 });
            await page.evaluate(() => { window.LINES_ROUTE = LINES[0].enRoute = 4; }); await page.selectOption('[data-champ=nvDate]', '2027-01-09'); await page.waitForSelector('.ach-qte');
            check((await page.locator('.ach-res').innerText()).includes('en route n’ont pas pu être lues'), 'Said when the orders on the way are not known');
            check((await page.locator('.ach-res').innerText()).includes('6 dernières semaines n’ont pas pu être lues'), 'Said when the 6 weeks are not known');
            equal([(await titles())[7], (await cells(8))[0], (await cells(9))[0]], ['−En route', '4', '6'], 'What is on the way has its column when there is any');
            equal(errors, [], 'No script error');
            await page.close();
        }
        console.log(`Purchases, new order: ${checks} checks passed`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
