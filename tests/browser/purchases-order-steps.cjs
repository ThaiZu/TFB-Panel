// Supplier orders > New order in four steps: need, delivery, order, summary. With the page's own styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/purchases-order-steps.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const XMAS = { id: 4, nom: '🎄 Noël', du: '2025-12-01', au: '2026-01-06', chaque: true }, SUMMER = { id: 5, nom: 'Été', du: '2026-06-01', au: '2026-08-31', chaque: true };
const NOW = { du: '2026-12-01', au: '2027-01-08' };
const row = (id, nom, cat, conso, stock, colis, prixColis, more = {}) => ({ id, nom, cat, stock, mini: 0, conso, clients: 0, enRoute: 0, unite: 'pcs', sku: 'SL-' + (100 + id), colis, sansColis: false, prixColis, faux: false, actif: true, plafond: null, propose: 0, periodes: [], dispos: [], modif: '2025-12-12 12:20', ...more });
const LINES = [row(1, 'Cookie Avoine', 'Cookies', 12, 0, 6, 40), row(2, 'Cookie <i>Caramel</i>', 'Cookies', 6, 0, 6, 55.5, { actif: false }), row(3, 'Cookie Nature', 'Cookies', 0, 9, 6, 42),
    row(4, 'Duo Chocolat', 'Entremets', 20, 4, 8, 48, { plafond: 3 }), row(5, 'Farine T65', 'Farines', 12, 2, 5, 6.5, { unite: 'kg' }), row(6, 'Bûche praliné', 'Noël', 24, 0, 12, 70.2, { periodes: [XMAS], dispos: [NOW] }), row(7, 'Bûche citron', 'Noël', 0, 3, 12, 68, { periodes: [XMAS, SUMMER], dispos: [NOW] })];
const DAYS = ['2026-12-31', '2027-01-02', '2027-01-05', '2027-01-06', '2027-01-07', '2027-01-08', '2027-01-09', '2027-01-12', '2027-01-26', '2027-01-30'];
const TIERS = [{ des: 0, jusque: 300, frais: 35 }, { des: 300, jusque: 1000, frais: 20 }];
const json = v => JSON.stringify(v).replace(/</g, '\\u003c');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, "url('/fonts/$1')")}
${read('css/app.css')}${read('css/franchise-ui/ui.css')}${read('css/franchise-ui/dashboard-shell.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><div id="sd"></div><script>
window.posts=[];window.gets=[];const LINES=${json(LINES)},DAYS=${json(DAYS)};
window.supplier={7:{jours:[2,3,4,5,6],delai:24,minimum:250,paliers:${json(TIERS)}},8:{jours:[],delai:0,minimum:null,paliers:[]}};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const need=async q=>{if(window.wait)await window.wait;if(window.hold)await new Promise(go=>window.gates.push(go));if(window.broken)throw new Error('TF Buddy ne répond pas');if(window.mute)return {ok:false,refus:false,motif:'TF Buddy ne rend pas le besoin de ce fournisseur (TF Buddy injoignable).'};const d=q.livraison||DAYS[0],after=DAYS.filter(x=>x>d),t=q.tenir||after[0]||'2027-02-02',short=DAYS.slice(0,6);
 return {ok:true,lignes:structuredClone(LINES).map(l=>q.fournisseur===8?{...l,periodes:[],dispos:[]}:l).map(l=>q.demande?{...l,propose:l.id===5?4:0}:l).map(l=>({...l,conso:d>'2027-01-04'?l.conso*2:l.conso})),conditions:window.supplier[q.fournisseur],dates:short.includes(d)?short:[...short,d],calendrier:DAYS,suites:after.slice(0,8),
  parametres:{jours:Math.round((new Date(t)-new Date('2026-12-30'))/864e5),debut:'2026-12-30',ventes:q.ventes,livraison:d,tenir:t},enRouteLu:true,demande:q.demande||null,faux:0};};
window.DashTfb={esc,client:()=>({entetes:{},connecte:()=>!window.away,connecter(){},attente:t=>'<p class="ach-vide">'+esc(t)+'</p>',refus:t=>'<div class="ach-refus">'+esc(t)+'<button type="button" class="btn" data-act="relire">Relire</button></div>',LIEN:'',
 get:async(url,q)=>{window.gets.push([url,q]);if(url.endsWith('/matieres'))return {ok:true,matieres:[],fournisseurs:[{id:7,nom:'SL <Food>'},{id:8,nom:'Autre'}]};if(url.endsWith('/besoin'))return need(q);
  if(url.endsWith('/consommation'))return {ok:true,jours:42,lignes:LINES.map(l=>({id:l.id,nom:l.nom,cat:l.cat,unite:l.unite,vendu:0,actuel:0,propose:0}))};if(url.endsWith('/photos'))return {ok:true,photos:{},reste:0};
  return {ok:true,enCours:[],recues:[],demandes:[{id:31,date:'2026-12-29',jours:7,debut:'2026-12-30',ventes:100,statut:'NEW',lignes:1,fournisseurs:[]}],vieilles:0,demandesLues:true,complements:[]};},
 post:async(action,body)=>{window.posts.push([action,body]);if(window.refuse){const e=new Error('Refusé par TF Buddy');e.corps={error:e.message};throw e;}return {ok:true};}})};
</script><script>${read('js/shop-dashboard/purchases.js')}</script><script>document.getElementById('sd').append(window.DashAchats.racine(3,{apiBase:'',page:'cmdfour',onglet:'nouvelle'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const flat = t => t.replace(/\s+/g, ' ').trim();

async function run(browser, name, width, height) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, timezoneId: 'Europe/Brussels', locale: 'fr-BE' });
    await context.route('**/*', r => { const font = r.request().url().match(/\/fonts\/(.+)$/); return font ? r.fulfill({ path: path.join(root, 'fonts/franchise-ui', font[1]) }) : r.fulfill({ contentType: 'text/html', body: html }); });
    const page = await context.newPage(), errors = [];
    page.setDefaultTimeout(5000);
    page.on('pageerror', e => errors.push(e.message));
    await page.clock.setFixedTime(new Date('2026-12-30T09:00:00+01:00'));
    const shot = async part => { if (process.env.SHOTS) { await page.screenshot({ path: path.join(process.env.SHOTS, `steps-${name}-${part}.png`), fullPage: true }); } };
    const text = async s => flat(await page.locator(s).first().innerText()), all = async s => (await page.locator(s).allInnerTexts()).map(flat);
    const button = (n, o = {}) => page.getByRole('button', { name: n, exact: true, ...o });
    const colis = () => page.locator('.ach-qte input').evaluateAll(L => L.map(n => [+n.dataset.id, +n.value]));
    const next = page.locator('.ach-nv-suite .btn--primary'), steps = page.locator('.ach-nv-etapes button');
    const layout = async where => check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No sideways scroll: ' + where + ' ' + name);
    const on = async n => { await page.waitForFunction(i => document.querySelector('.ach-nv-etapes [aria-current=step]')?.dataset.id === String(i), n);
        equal([await page.evaluate(() => scrollY), await page.evaluate(() => document.activeElement?.dataset.id)], [0, String(n)], 'Step ' + n + ' starts at the top, with the focus'); };
    const open = async () => { await page.goto('https://panel.test/'); await page.waitForSelector('.ach-qte'); };
    await open();

    // 1. The need.
    equal((await all('.ach-nv-etapes button')), ['1. Besoin 3 jours dès le 30/12', '2. Livraison jeu. 31/12', '3. Commande 9 colis · 5 références', '4. Valider 404,90 € HT'], 'The four steps say what they hold');
    equal(await steps.evaluateAll(L => L.map(b => b.disabled)), [false, true, true, true], 'The next steps are not open yet');
    equal(new Set(await steps.evaluateAll(L => L.map(b => Math.round(b.getBoundingClientRect().width)))).size, 1, 'Equal tiles');
    equal(await colis(), [[1, 2], [2, 1], [4, 2], [5, 2], [6, 2]], 'What is proposed');
    equal(await text('.ach-nv-somme'), '9 colis 58 pièces · 10 kg 384,90 € HT', 'Kilos are not added to pieces');
    const cell = (id, n) => page.locator(`.ach-carte tr:has(input[data-id="${id}"]) td:nth-child(${n})`).evaluate(td => [...td.childNodes].map(x => x.textContent).join(' ')).then(flat);
    equal([await cell(1, 1), await cell(2, 1), await cell(4, 1)], ['Cookie Avoine SL-101', 'Cookie <i>Caramel</i> SL-102 le fournisseur ne le propose plus', 'Duo Chocolat SL-104 · 3 colis disponibles'], 'The reference, and what to know');
    equal([await cell(1, 9), await cell(1, 11), await cell(1, 12), await cell(5, 12)], ['2', '12', '40,00 € 6,67 € / pce', '6,50 € 1,30 € / kg'], 'Proposed, pieces, price of a pack and of a unit');
    if (width >= 1000) check(await page.locator('.ach-carte .table-scroll').evaluate(n => n.scrollWidth <= n.clientWidth), 'The value is seen without scrolling sideways at ' + width);
    await layout('need'); await shot('1-need');
    const filter = n => page.getByLabel(n, { exact: true });
    equal(await filter('Période de vente').locator('option').allInnerTexts(), ['Toutes les périodes', 'Été · 01/06 au 31/08', 'Noël · 01/12 au 06/01 · en cours'], 'The periods, without their emoji; the current one says so, over the new year');
    equal(await filter('Disponibilité chez le fournisseur').locator('option').allInnerTexts(), ['Toutes les disponibilités', '01/12 au 08/01 · en cours'], 'The dates of the supplier, once');
    await filter('Période de vente').selectOption('4'); equal(await colis(), [[6, 2]], 'Christmas only');
    equal(await text('.ach-nv-somme'), '9 colis 58 pièces · 10 kg 384,90 € HT', 'A filter never changes the order');
    await filter('Période de vente').selectOption('5'); check((await text('.ach-vide')).includes('Rien de proposé dans ce filtre'), 'Nothing in that filter');
    await page.getByRole('switch', { name: 'Tout montrer' }).click(); equal(await colis(), [[7, 0]], 'Show all keeps to the filter'); await page.getByRole('switch', { name: 'Tout montrer' }).click();
    await filter('Période de vente').selectOption(''); await filter('Disponibilité chez le fournisseur').selectOption({ index: 1 });
    equal(await colis(), [[6, 2]], 'What the supplier has for a time');
    await button('Mettre ces matières à 0').click(); await filter('Disponibilité chez le fournisseur').selectOption('');
    equal(await colis(), [[1, 2], [2, 1], [4, 2], [5, 2], [6, 0]], 'To zero: only what is shown');
    check((await page.locator('.ach-carte tr:has(input[data-id="6"]) td:nth-child(9)').getAttribute('class')).includes('ach-att'), 'A changed line shows what was proposed');
    await button('Reprendre la proposition').click(); equal((await colis()).at(-1), [6, 2], 'Back to the proposal'); check(await button('Reprendre la proposition').isDisabled(), 'Nothing more to take back');
    await button('Tout mettre à 0').click();
    equal([await next.isDisabled(), await text('.ach-nv-somme .ach-ko')], [true, 'Aucun colis choisi'], 'Nothing chosen: no next step');
    await button('Reprendre la proposition').click();
    await page.locator('input[data-champ="colis"][data-id="1"]').fill('3'); await page.locator('input[data-champ="colis"][data-id="1"]').press('Tab');

    // 2. The delivery.
    equal(await text('.ach-nv-suite'), 'Livraison', 'The button names the next step');
    await next.click(); await on(2);
    equal(await page.locator('.seg button').evaluateAll(L => L.map(b => [b.textContent, b.disabled, b.title])), [['1 livraison', false, ''], ['2 livraisons', true, 'Pas encore disponible']], 'The second delivery is seen, not open');
    equal(await all('.ach-nv-cases >> nth=0 >> .ach-nv-case'), ['SL <Food> livre mar. · mer. · jeu. · ven. · sam.', 'Commande à passer 24 h avant', 'Minimum de commande 250 € HT'], 'The terms of the supplier');
    equal(await all('.ach-nv-cases >> nth=1 >> .ach-nv-case'), ['Moins de 300 € 35,00 €', '300 € à 1 000 € votre commande 20,00 €', 'Dès 1 000 € Offerts'], 'The fees, and the one of this order');
    const days = () => page.locator('.ach-nv-cal button:not(:disabled)').evaluateAll(L => L.map(b => b.dataset.v));
    equal([await page.locator('.ach-nv-cal button').count(), await days(), await page.locator('.ach-nv-cal button').first().getAttribute('data-v')], [35, DAYS, '2026-12-28'], 'Five weeks from Monday; only the days of the supplier');
    equal(await page.locator('.ach-nv-cal [aria-pressed=true]').evaluateAll(L => L.map(b => b.dataset.v)), ['2026-12-31'], 'The next delivery is chosen');
    await layout('delivery'); await shot('2-delivery');
    const needs = () => page.evaluate(() => window.gets.filter(g => g[0].endsWith('/besoin')).length), before = await needs();
    await page.locator('[data-v="2026-12-31"]').click(); equal(await needs(), before, 'The same day reads nothing');
    await page.evaluate(() => { window.wait = new Promise(done => { window.go = done; }); });
    await page.locator('[data-v="2027-01-26"]').focus(); await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.querySelector('.ach-nv-somme').textContent.includes('Calcul des quantités'));
    await page.clock.setFixedTime(new Date('2026-12-30T09:00:12+01:00')); await page.waitForFunction(() => document.querySelector('.ach-nv-somme').textContent === 'Calcul des quantités… 12 s'); checks++;
    equal([await page.locator('.ach-nv-cal [aria-pressed=true]').getAttribute('data-v'), await next.isDisabled()], ['2027-01-26', true], 'The calendar stays while the need is read again');
    await page.evaluate(() => { window.wait = null; window.go(); });
    await page.waitForFunction(() => /1\. Besoin31 jours/.test(document.querySelector('.ach-nv-etapes').textContent));
    equal([await page.evaluate(() => document.activeElement.dataset.v), await text('.ach-nv-cal h2 span')], ['2027-01-26', 'mar. 26/01'], 'The day keeps the focus');
    check((await text('.ach-nv-somme')).startsWith('17 colis'), 'What was typed stays (3), the rest follows the new date: ' + await text('.ach-nv-somme'));
    // TF Buddy answers that it cannot, or not at all: said under the calendar, which stays; the same day or another one asks again.
    for (const [how, day, label] of [['mute', '2027-01-12', '12/01'], ['broken', '2027-01-09', '09/01']]) {
        await page.evaluate(h => { window[h] = true; }, how); await page.locator(`[data-v="${day}"]`).click(); await page.waitForSelector('.ach-refus', { timeout: 3000 });
        equal([await page.locator('.ach-nv-cal [aria-pressed=true]').getAttribute('data-v'), await next.isDisabled(), (await text('.ach-nv-somme')).includes('Calcul')], [day, true, false], 'No endless wait: ' + how);
        const asked = await needs(); await page.locator(`[data-v="${day}"]`).click(); await page.waitForFunction(n => window.gets.filter(g => g[0].endsWith('/besoin')).length > n, asked); await page.waitForSelector('.ach-refus');
        await page.evaluate(h => { window[h] = false; }, how); await page.locator('.ach-refus [data-act=relire]').click(); await page.waitForFunction(l => !document.querySelector('.ach-refus') && document.querySelector('.ach-nv-etapes').textContent.includes(l) && !document.querySelector('.ach-nv-suite .btn--primary').disabled, label);
        check(!await next.isDisabled(), 'Asked again, it goes on: ' + how);
        await page.locator('[data-v="2027-01-26"]').click(); await page.waitForFunction(() => /mar\. 26\/01/.test(document.querySelector('.ach-nv-etapes').textContent) && !document.querySelector('.ach-nv-suite .btn--primary').disabled);
    }
    // Back after a failure: the last delivery that was read.
    await page.evaluate(() => { window.mute = true; }); await page.locator('[data-v="2027-01-30"]').click(); await page.waitForSelector('.ach-refus'); await layout('failure'); await shot('2-failure');
    await steps.first().click(); await on(1); equal(await page.locator('[data-champ=nvDate]').inputValue(), '2027-01-26', 'Never stuck on a day that cannot be read'); await page.evaluate(() => { window.mute = false; });
    equal([await colis(), await page.locator('[data-champ=nvDate]').inputValue()], [[[1, 3], [2, 2], [4, 3], [5, 5], [6, 4]], '2027-01-26'], 'Back by the title of a done step: same date, same quantities');
    await page.locator('[data-champ=nvDate]').selectOption('2026-12-31'); await page.waitForFunction(() => document.querySelector('.ach-jours')?.textContent === '3 jours');
    equal((await colis())[0], [1, 3], 'The same rule in the list of dates');
    await next.click(); await on(2); await next.click(); await on(3);

    // 3. The order.
    equal(await colis(), [[1, 3], [2, 1], [4, 2], [5, 2], [6, 2]], 'What is ordered, nothing else');
    equal(await text('.ach-nv-total'), 'Livraison jeu. 31/12 10 colis Sous-total HT 424,90 € Frais de port 20,00 € Total HT 444,90 €', 'The totals');
    check(await page.locator('[data-act=colis][data-id="2"][data-v="-1"]').isDisabled(), 'One pack at least: a line leaves by its cross');
    check(await page.locator('.ach-nv-lignes .table-scroll').evaluate(n => n.scrollWidth <= n.clientWidth), 'Quantities and crosses are seen without scrolling ' + name);
    await layout('order'); await shot('3-order');
    await page.getByRole('button', { name: 'Retirer Duo Chocolat' }).click();
    equal([await colis(), await page.evaluate(() => document.activeElement.dataset.id)], [[[1, 3], [2, 1], [5, 2], [6, 2]], '5'], 'Removed, the focus on the next line');
    await filter('Catégorie').selectOption('Cookies');
    await button('Ajouter une matière').click();
    check(await page.evaluate(() => document.activeElement.id === 'ach-nv-q'), 'Ready to type');
    equal(await page.locator('.ach-nv-ajout li').evaluateAll(L => L.map(e => +e.dataset.id)), [3, 4, 7], 'Everything that is not ordered');
    await page.keyboard.type('sl-107'); equal(await page.locator('.ach-nv-ajout li').evaluateAll(L => L.map(e => +e.dataset.id)), [7], 'By its reference');
    await layout('adding'); await shot('3-adding');
    await page.getByRole('button', { name: 'Ajouter Bûche citron' }).click();
    equal([await colis(), await filter('Catégorie').inputValue(), await text('.ach-nv-ajout > .ach-aide')], [[[1, 3], [2, 1], [5, 2], [6, 2], [7, 1]], '', 'Aucune autre matière.'], 'Added and in sight, whatever the filter was');
    await page.fill('#ach-nv-q', 'duo'); await page.getByRole('button', { name: 'Ajouter Duo Chocolat' }).click(); equal((await colis())[2], [4, 2], 'Added again with what is proposed');
    await page.locator('.ach-nv-ajout').getByRole('button', { name: 'Fermer' }).click(); check(await page.evaluate(() => document.activeElement.id === 'ach-nv-plus'), 'Closed, the focus back on its button');
    // Under the minimum.
    for (const n of ['Cookie Avoine', 'Duo Chocolat', 'Bûche praliné']) { await page.getByRole('button', { name: 'Retirer ' + n }).click(); }
    check((await text('.ach-nv-total')).includes('Minimum de commande 250 € : il manque 113,50 €') && (await text('.ach-nv-somme .ach-ko')).includes('Minimum de commande non atteint'), 'Under the minimum: how much is missing');
    await next.click(); await on(4);
    equal([await button('Enregistrer comme demande d’achat').isDisabled(), await next.isDisabled()], [false, true], 'It can be kept as a request, not ordered');

    // 4. The summary.
    await button('Modifier').click(); await on(3);
    await button('Ajouter une matière').click(); await page.getByRole('button', { name: 'Ajouter Bûche praliné' }).click(); await page.getByRole('button', { name: 'Ajouter Duo Chocolat' }).click();
    await next.click(); await on(4);
    equal(await all('.ach-nv-case'), ['Fournisseur SL <Food>', 'Livraison jeu. 31/12', 'Références 5', 'Quantité 8 colis · 58 pièces · 10 kg', 'Total HT 392,90 €'], 'The order in five figures');
    equal((await page.locator('.ach-carte tbody tr').evaluateAll(L => L.map(tr => [...tr.cells].map(c => c.textContent.trim()).join(' ')))).map(t => flat(t).replace(/ € /g, '€ ')), ['Cookies', 'Cookie <i>Caramel</i> SL-102 6 1 55,50€ 55,50 €', 'Entremets', 'Duo Chocolat SL-104 16 2 48,00€ 96,00 €', 'Farines', 'Farine T65 SL-105 10 kg 2 6,50€ 13,00 €', 'Noël', 'Bûche praliné SL-106 24 2 70,20€ 140,40 €', 'Bûche citron SL-107 12 1 68,00€ 68,00 €'], 'The order, line by line');
    equal([await page.locator('.ach-qte').count(), await page.evaluate(() => window.posts)], [0, []], 'Nothing to change here, nothing sent so far');
    await layout('summary'); await shot('4-summary');
    await page.evaluate(() => { window.refuse = true; }); await next.click(); await page.waitForSelector('.ach-msg.ach-ko');
    equal([await text('.ach-msg'), await steps.nth(3).getAttribute('aria-current'), await next.isDisabled(), await page.evaluate(() => scrollY)], ['Refusé par TF Buddy', 'step', false, 0], 'Refused: said at the top, the order is still there');
    await page.evaluate(() => { window.refuse = false; window.posts = []; }); await next.click(); await page.waitForFunction(() => window.posts.length);
    equal(await page.evaluate(() => window.posts), [['commander', { fournisseur: 7, jours: 3, debut: '2026-12-30', ventes: 100, livraison: '2026-12-31', lignes: [{ matiere: 2, colis: 1 }, { matiere: 4, colis: 2 }, { matiere: 5, colis: 2 }, { matiere: 6, colis: 2 }, { matiere: 7, colis: 1 }], demande: 0 }]], 'One order, the same as before');
    await page.waitForSelector('.ach-msg.ach-ok'); equal(await text('.ach-msg'), 'Commande passée à SL <Food> pour le 31/12/2026.', 'Said once placed');

    // A supplier without minimum, fee, known days or periods; then a request; then the need that cannot be read.
    await button('Nouvelle commande').click(); await page.waitForSelector('.ach-qte');
    await page.locator('[data-champ=nvF]').selectOption('8'); await page.waitForFunction(() => !document.querySelector('[data-champ=nvPer]') && document.querySelector('.ach-qte'));
    equal([await filter('Période de vente').count(), await filter('Disponibilité chez le fournisseur').count()], [0, 0], 'No filter without a choice');
    await next.click(); await on(2);
    equal([await all('.ach-nv-case'), await page.locator('.ach-nv-h').count()], [['Autre livre tous les jours'], 0], 'Nothing is said that is not known');
    await page.evaluate(() => { window.broken = true; }); await page.locator('[data-v="2027-01-12"]').click(); await page.waitForSelector('.ach-refus');
    check(await next.isDisabled() && !await steps.first().isDisabled(), 'The need cannot be read: said, with a way back');
    await page.evaluate(() => { window.broken = false; }); await steps.first().click(); await on(1);
    // From a purchase request: its quantities, the same four steps, and the request closed with the order.
    await button('Demandes d’achat').click(); await page.locator('[data-act=dem-commander]').first().click(); await page.waitForSelector('.ach-qte');
    await page.locator('[data-champ=nvF]').selectOption('7'); await page.waitForFunction(() => document.querySelector('.ach-qte input')?.dataset.id === '5');
    equal([await colis(), (await text('.ach-msg')).startsWith('Depuis la demande d’achat n° 31')], [[[5, 4]], true], 'The quantities of the request');
    await page.evaluate(() => { window.away = true; window.posts = []; });
    for (const n of [2, 3, 4]) { await next.click(); await on(n); }
    check((await text('.ach-aide.ach-att')).includes('reconnectez-vous'), 'Signed out: said before sending');
    await button('Enregistrer comme demande d’achat').click(); await page.waitForFunction(() => window.posts.length);
    equal((await page.evaluate(() => window.posts))[0].map((x, i) => i ? [x.lignes, x.demande] : x), ['demande', [[{ matiere: 5, colis: 4 }], 0]], 'Kept as a request');
    equal(errors, [], 'No script error');

    // The next deliveries are worked out in advance, one at a time: choosing one of them waits for nothing.
    const asked = () => page.evaluate(() => window.gets.filter(g => g[0].endsWith('/besoin')).map(g => g[1].livraison || ''));
    await page.addInitScript(() => { window.gates = []; window.hold = true; });
    await page.goto('https://panel.test/'); await page.waitForFunction(() => window.gates.length === 1);
    const release = () => page.evaluate(() => window.gates.shift()());
    equal(await asked(), [''], 'Nothing in advance before the need that is asked for'); await release(); await page.waitForSelector('.ach-qte'); await page.waitForFunction(() => window.gates.length === 1);
    equal(await asked(), ['', '2027-01-02'], 'Then the next delivery, alone'); check(await page.locator('.ach-fil').count() === 0 && !await next.isDisabled(), 'Unseen: the screen stays free');
    // Chosen while it is being worked out: the same reading, not a second one.
    await next.click(); await on(2); await page.locator('[data-v="2027-01-02"]').click(); await page.waitForFunction(() => document.querySelector('.ach-nv-somme').textContent.includes('Calcul'));
    equal(await asked(), ['', '2027-01-02'], 'Not asked twice'); await release(); await page.waitForFunction(() => !document.querySelector('.ach-nv-suite .btn--primary').disabled);
    for (const day of ['2027-01-05', '2027-01-06']) { await page.waitForFunction(() => window.gates.length === 1); equal((await asked()).at(-1), day, 'The one after'); await release(); }
    await page.waitForTimeout(100); equal((await asked()).length, 4, 'Three in advance, no more');
    for (const [day, label] of [['2027-01-05', 'mar. 05/01'], ['2027-01-06', 'mer. 06/01'], ['2026-12-31', 'jeu. 31/12']]) { await page.locator(`[data-v="${day}"]`).click(); equal([(await all('.ach-nv-etapes button'))[1], await next.isDisabled()], ['2. Livraison ' + label, false], 'At once: ' + day); }
    equal((await asked()).length, 4, 'Nothing read again, the first delivery included');
    // Once an order is placed, what was worked out before it no longer holds, even what was still on its way.
    await steps.first().click(); await on(1); await page.locator('[data-champ=nvVentes]').fill('110'); await page.keyboard.press('Tab'); await page.waitForFunction(() => window.gates.length === 1); await release(); await page.waitForFunction(() => window.gates.length === 1 && !document.querySelector('.ach-nv-suite .btn--primary').disabled);
    for (const n of [2, 3, 4]) { await next.click(); await on(n); }
    await next.click(); await page.waitForSelector('.ach-msg.ach-ok'); await release(); await page.waitForTimeout(100); const old = (await asked()).length;
    await button('Nouvelle commande').click(); await page.waitForFunction(() => window.gates.length === 1); await release(); await page.waitForFunction(() => window.gates.length === 1);
    equal((await asked()).slice(old), ['', '2027-01-02'], 'After an order, everything is read again');
    // In advance and failed: nothing is said, and it is asked again once chosen.
    await page.evaluate(() => { window.mute = true; }); await release(); await page.waitForTimeout(100); equal([await page.locator('.ach-refus').count(), await page.evaluate(() => window.gates.length)], [0, 0], 'A failure in advance stops there, unseen');
    await page.evaluate(() => { window.mute = window.hold = false; }); await next.click(); await on(2); await page.locator('[data-v="2027-01-02"]').click(); await page.waitForFunction(() => /sam\. 02\/01/.test(document.querySelector('.ach-nv-etapes').textContent) && !document.querySelector('.ach-nv-suite .btn--primary').disabled);
    equal(errors, [], 'No script error in advance');
    await context.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        await Promise.all([['computer', 1920, 1080], ['narrow', 1000, 900], ['phone', 390, 844]].map(v => run(browser, ...v)));
        console.log(`PASS: supplier order in four steps, ${checks} checks.`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
