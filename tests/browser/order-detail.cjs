// Orders: a click opens the detail of the order, on a computer and on a phone, with the page's own scripts and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/order-detail.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const DATE = '2026-12-28';
const order = (id, heure, nom, montant, more) => ({ id, jour: DATE, heure, canal: 'webshop', livraison: true, client: { id, nom, pro: false }, note: '', montant, statut: 'remise', etatTexte: 'livrée', ton: '', aPreparer: false, retard: false, fait: null,
    paiement: { code: 'enligne', lib: 'Payée en ligne' }, tournee: null, mode: null, arret: null, sansTournee: true, ...more });
const Z = { n: 0, ca: 0 }, T = { n: 3, ca: 80.9 };
const DAY = { panel: true, motif: null, tfb: { ok: true }, toutes: [], candidats: {}, date: DATE, maintenant: null, demain: null, tournees: [],
    totaux: { total: T, webshop: T, comptoir: Z, bureau: Z, livrer: T, retirer: Z, aPreparer: 0 },
    commandes: [order(1, '07:30', 'Hermione <L>', 9.1, { fait: '07:17' }), order(2, '13:30', 'Pierre D.', 49.8), order(3, '15:00', 'Bureau Nord', 22, { canal: 'comptoir', livraison: false, sansTournee: false, statut: 'nouvelle', etatTexte: 'à préparer', aPreparer: true, paiement: { code: 'retrait', lib: 'À payer' } })] };
const line = (nom, quantite, prix, more) => ({ nom, quantite, prix, montant: prix == null ? null : +(quantite * prix).toFixed(2), piece: true, portion: null, poids: null, options: [], note: null, remise: 0, tva: 6, tvaMontant: 0.5, ...more });
const detail = (id, lignes, more) => ({ id, client: '', commentaire: null, bon: null, payeur: null, tva: null, bureau: null, facture: null, ticket: 900 + id, contact: { tel: '0470 00 00 0' + id, email: `client${id}@exemple.be`, adresse: null },
    livraison: { mode: 'livraison', creneau: null, adresse: `Rue de l’Exemple ${id} 1500 Halle` }, totaux: { net: null, tva: 2.82, remise: null, remiseSource: null, bonAchat: null }, lignes, ...more });
const DETAILS = { ok: true, date: DATE, commandes: [
    detail(1, [line('Croissant', 2, 1.8), line('Sandwich <jambon>', 1, 5.5, { options: ['Sans beurre'] })], { commentaire: 'Sonner <deux> fois' }),
    detail(2, [line('Tarte au sucre', 1, 18, { portion: 'entier' }), line('Quiche lorraine', 2, 6.5, { note: 'bien cuite' }), line('Croissant', 6, 1.8), line('Fromage', 0.25, 32, { piece: false, tva: 12 }), line('Surprise', 1, null)], { totaux: { net: null, tva: 2.82, remise: 5, remiseSource: 'bon d’achat', bonAchat: null },
        fil: [{ quand: '2026-12-27 16:20', quoi: 'Prise au comptoir', par: 'Lou <T>.', note: null },
            { quand: DATE + ' 07:14', quoi: 'Mise en production', par: null, note: null },
            { quand: DATE + ' 11:26', quoi: 'Livrée', par: 'Noa B.', note: 'Remise au voisin' }] }),
    detail(3, [line('Pain gris', 4, 5.5)], { ticket: null, contact: { tel: null, email: null, adresse: null }, livraison: { mode: 'retrait', creneau: null, adresse: null } }),
] };
const ROUTES = [{ id: 7, nom: 'Tournée Nord', depart: '08:00', retour: '10:00', etat: 'afaire', livreur: null, vehicule: null, commandes: [], sansCommande: 0, total: Z, bureaux: [{ commande: null, client: null, nom: 'Bureau A', bureau: true, consigne: 'Site A', site: 71 }] }];
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/franchise-ui/dashboard-shell.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><main><div id="sd"></div></main>
<script>window.docs=[];window.went=[];const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,entetes:async()=>({}),adresses:{commandes:'/panel/client-orders'},fetch:(u,o)=>fetch(u,o)};
window.DashDoc={ouvrir:o=>{window.docs.push(o.url);const d=document.createElement('div');d.id='db-doc';document.getElementById('sd').append(d);}};
window.DashPrepa={racine:()=>document.createElement('div'),ouvrirCommande:id=>window.went.push(id),occupe:()=>false};</script>
<script src="/panel/assets/js/shop-dashboard/orders.js"></script>
<script>document.getElementById('sd').append(window.DashCommandes.racine(3,{apiBase:'/api',date:'${DATE}',aller:v=>window.went.push(v)}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (width, height, o = {}) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), page = await context.newPage(), errors = [], calls = [], posts = [];
            const state = { day: o.day || DAY, details: o.details === undefined ? DETAILS : o.details };
            page.setDefaultTimeout(5000);
            page.on('pageerror', e => errors.push(e.message));
            await context.route('**/*', async route => {
                const u = new URL(route.request().url()), p = u.pathname;
                if (p.startsWith('/panel/assets/')) { const f = path.join(root, p.slice(14)); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (p.startsWith('/api/')) {
                    calls.push(p.slice(4) + u.search);
                    if (p.endsWith('/affecter')) { posts.push(route.request().postDataJSON()); return route.fulfill({ json: { ok: true } }); }
                    if (p.endsWith('/commandes/confirmation')) { (state.sent ??= []).push(route.request().postDataJSON()); if (state.wait) { await state.wait; } return route.fulfill(state.answer); }
                    if (p.endsWith('/commandes/jour')) { return route.fulfill({ json: state.day }); }
                    if (state.wait) { await state.wait; }
                    return state.details ? route.fulfill({ json: state.details }) : route.fulfill({ status: 502, json: { error: 'TF Buddy ne répond pas' } });
                }
                return route.fulfill({ contentType: 'text/html', body: html });
            });
            await page.goto('https://panel.test/'); await page.waitForSelector('.pco-ligne');
            const drawer = page.locator('.pco-tir'), row = id => page.locator(`.pco-ligne[data-id="${id}"]`);
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(300); await page.screenshot({ path: path.join(process.env.SHOTS, `order-${width}-${name}.png`) }); } };
            const focus = () => page.evaluate(() => { const a = document.activeElement; return a.id || a.dataset.act + ':' + (a.dataset.id || ''); });
            return { context, page, errors, calls, posts, state, drawer, row, shot, focus };
        };

        for (const [width, height] of [[1920, 1080], [1100, 900], [390, 844], [320, 640]]) {
            const { context, page, errors, calls, drawer, row, shot, focus } = await open(width, height), phone = width <= 700;
            check(!calls.some(c => c.startsWith('/dashboard/preparation')), 'Nothing more is read before a click');
            await row(2).locator('td').first().click(); await drawer.locator('.pco-art tbody tr').first().waitFor();
            equal(await drawer.getAttribute('aria-label'), 'Commande n° 2, Pierre D.', 'The order has its name');
            equal(await drawer.locator('.pcl-tuiles .v').allInnerTexts(), ['13:30', 'livrée', 'Payée en ligne', '49,80 €'], 'Four tiles');
            check((await drawer.locator('.pcl-tuiles>div').evaluateAll(L => L.map(e => Math.round(e.getBoundingClientRect().width)))).every((w, i, A) => Math.abs(w - A[0]) <= 1), 'Equal tiles');
            equal(await drawer.locator('.pcl-tuiles .v').evaluateAll(L => L.filter(e => e.scrollWidth > e.clientWidth).length), 0, 'Nothing cut in the tiles');
            // The thread of the order: a day, then one line per step, with the hour and whoever did it.
            equal(await drawer.locator('.pco-fil-j').allInnerTexts(), ['dimanche 27 décembre', 'lundi 28 décembre'], 'One head per day');
            equal(await drawer.locator('.pco-fil-p').evaluateAll(L => L.map(p => [...p.children].slice(1).map(e => e.innerText.replace(/\s+/g, ' ').trim()))),
                [['16:20', 'Prise au comptoir', 'Lou <T>.'], ['07:14', 'Mise en production', '—'], ['11:26', 'Livrée Remise au voisin', 'Noa B.']], 'The steps, escaped; nothing known is “—”');
            check(!(await drawer.locator('.pco-fil-m').first().evaluate(e => getComputedStyle(e).borderRadius)).match(/50%|9999?px/), 'Marks are not dots');
            equal(await drawer.locator('.pco-fil-p').evaluateAll(L => L.filter(p => p.scrollWidth > p.clientWidth).length), 0, 'Nothing cut in the thread');
            equal(await drawer.locator('.pco-art tbody tr').evaluateAll(L => L.map(r => [...r.cells].map(c => c.innerText.replace(/\s+/g, ' ').trim()))),
                [['1', 'Tarte au sucre entier', '18,00 €', '18,00 €'], ['2', 'Quiche lorraine bien cuite', '6,50 €', '13,00 €'], ['6', 'Croissant', '1,80 €', '10,80 €'], ['0,25 kg', 'Fromage', '32,00 €', '8,00 €'], ['1', 'Surprise', '—', '—']], 'The articles; an unknown price is not zero');
            equal(await drawer.locator('.pco-art tfoot tr').evaluateAll(L => L.map(r => r.innerText.replace(/\s+/g, ' ').trim())), ['Remise (bon d’achat) −5,00 €', 'Total 49,80 €', 'dont TVA 2,82 €'], 'Discount, total, VAT; two rates: no rate is named');
            equal(await drawer.locator('.pco-coord a').evaluateAll(L => L.map(a => a.getAttribute('href'))), ['tel:0470000002', 'mailto:client2@exemple.be'], 'Call and write');
            const place = (await drawer.locator('#pco-liv').innerText()).replace(/\s+/g, ' ');
            check(place.includes('Rue de l’Exemple 2 1500 Halle') && place.includes('Aucune tournée ce jour'), 'Where it goes');
            check(await row(2).evaluate(e => getComputedStyle(e.cells[0]).backgroundColor) !== await row(1).evaluate(e => getComputedStyle(e.cells[0]).backgroundColor), 'Its row stands out');
            if (phone) { equal(await drawer.locator('.pcl-e-pas button').evaluateAll(L => L.filter(b => b.offsetHeight < 40 || b.offsetWidth < 40).length), 0, 'Room for a thumb'); }
            equal(await focus(), 'pco-x', 'The focus is in the drawer');
            equal(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0, 'No sideways scroll');
            equal(await drawer.locator('.pcl-tir-corps').evaluate(e => e.scrollWidth - e.clientWidth), 0, 'Nor in the drawer');
            const feet = await drawer.locator('.pcl-tir-pied button').evaluateAll(L => L.map(b => [b.innerText.trim(), Math.round(b.getBoundingClientRect().width), b.scrollWidth > b.clientWidth]));
            equal(feet.map(f => f[0]), ['Fiche de préparation', 'Reçu', ...(phone ? [] : ['Voir en Préparation'])], 'The actions');
            check(feet.every(f => Math.abs(f[1] - feet[0][1]) <= 1 && !f[2]), 'Equal, nothing cut: ' + JSON.stringify(feet));
            await shot('detail');

            // From one order to the next, without another reading.
            await page.click('#pco-prec'); equal(await drawer.locator('.pcl-tir-nom').innerText(), 'Hermione <L>', 'Escaped'); check(await page.locator('#pco-prec').isDisabled(), 'The first one');
            equal(await focus(), 'pco-x', 'A button that goes out hands the focus over');
            equal(await drawer.locator('.pcl-tuiles .v').nth(1).innerText(), 'livrée à 07:17', 'The hour it left'); equal(await drawer.locator('.pco-tir-note').innerText(), 'Sonner <deux> fois', 'The whole note'); equal(await drawer.locator('.pco-fil').count(), 0, 'No thread, no section');
            await page.click('#pco-suiv'); equal(await focus(), 'pco-suiv', 'The arrow keeps the focus'); await page.click('#pco-suiv');
            equal(await drawer.locator('.pcl-tuiles .k').first().innerText(), 'Retrait', 'Taken at the shop'); check((await drawer.innerText()).includes('Pas de coordonnées'), 'No contact: said'); check(await drawer.locator('[data-act=mo-recu]').isDisabled(), 'No ticket yet');
            check(await page.locator('#pco-suiv').isDisabled(), 'The last one'); await shot('retrait');
            equal(calls.filter(c => c.startsWith('/dashboard/preparation')), ['/dashboard/preparation/jour?shop=3&date=' + DATE], 'One reading for the day');

            // Tab stays inside; Escape closes the document first, then the drawer, and gives the focus back to the row.
            for (let i = 0; i < 12; i++) { await page.keyboard.press('Tab'); check(await page.evaluate(() => !!document.activeElement.closest('.pco-tir')), 'Tab stays inside'); }
            await page.click('#pco-prec'); await page.click('[data-act=mo-fiche]'); await page.click('[data-act=mo-recu]', { force: true });
            equal(await page.evaluate(() => window.docs.map(u => u.split('?')[0] + '?' + [...new URLSearchParams(u.split('?')[1])].filter(x => x[0] !== 'shop' && x[0] !== 'date').join('&'))), ['/api/dashboard/preparation/document?type,fiche&id,2', '/api/dashboard/caisse/document?type,recu&id,902'], 'The two documents');
            await page.keyboard.press('Escape'); equal(await drawer.count(), 1, 'The document closes alone'); await page.evaluate(() => document.querySelectorAll('#db-doc').forEach(e => e.remove()));
            await page.keyboard.press('Escape'); equal(await drawer.count(), 0, 'Escape closes'); equal(await focus(), 'cmd:2', 'Back on the row'); equal(await page.locator('.is-vise').count(), 0, 'Nothing stands out any more');
            await page.keyboard.press('Enter'); equal(await drawer.count(), 1, 'Enter opens'); await page.waitForTimeout(250);
            if (phone) { equal(await drawer.evaluate(e => Math.round(e.getBoundingClientRect().left)), 0, 'The whole phone'); await page.click('#pco-x'); } else { await page.mouse.click(2, 300); }
            equal(await drawer.count(), 0, 'A click beside it, or on the cross, closes');

            // « Placer » opens it on the delivery.
            await row(1).locator('.pco-acc').click(); equal(await focus(), 'gerer:', '« Placer » goes to the delivery');
            check(await page.locator('#pco-liv').evaluate(e => { const a = e.getBoundingClientRect(), b = e.closest('.pcl-tir-corps').getBoundingClientRect(); return a.top >= b.top - 1 && a.top < b.bottom - 40; }), 'In sight'); await shot('placer');
            await page.click('#pco-liv [data-act=gerer]'); equal(await page.evaluate(() => window.went), ['tournees'], 'To the routes');
            equal(errors, [], 'No script error'); await context.close();
        }

        // The arrows follow the list on screen; the Préparation opens on the order.
        {
            const { context, page, errors, drawer, row } = await open(1920, 1080);
            await page.click('[data-act=canal][data-v=webshop]'); await row(2).click(); check(await page.locator('#pco-suiv').isDisabled(), 'The filter holds'); await page.click('[data-act=vers-prepa]'); equal(await page.evaluate(() => window.went), [2], 'The order in the Préparation'); equal(await drawer.count(), 0, 'The drawer is gone');
            equal(errors, [], 'No script error'); await context.close();
        }
        // Slow, then silent: what the list knows stays, the reason is said, « Relire » reads again.
        {
            const { context, page, errors, state, drawer, row } = await open(1920, 1080, { details: null }); let go; state.wait = new Promise(r => { go = r; });
            await row(1).locator('.pco-acc').click(); equal(await drawer.locator('.pcl-tuiles .v').first().innerText(), '07:30', 'The tiles at once'); check((await drawer.innerText()).includes('Lecture des articles'), 'It says it reads');
            go(); await drawer.locator('.pco-tir-err').waitFor(); check((await drawer.locator('.pco-tir-err').innerText()).includes('TF Buddy ne répond pas'), 'The reason'); check(!(await drawer.innerText()).includes('Pas de coordonnées'), 'Not read is not « none »');
            state.wait = null; state.details = DETAILS; await page.click('[data-act=mo-relire]'); await drawer.locator('.pco-art').waitFor(); equal(await drawer.locator('.pco-tir-err').count(), 0, 'Read again');
            equal(errors, [], 'No script error'); await context.close();
        }
        // TF Buddy's own refusal (200, ok: false), and an order missing from the reading.
        for (const [details, text] of [[{ ok: false, refus: true, motif: 'Pas le droit de lire' }, 'Pas le droit de lire'], [{ ...DETAILS, commandes: [] }, 'ne donne pas les articles']]) {
            const { context, page, errors, drawer, row } = await open(1100, 900, { details }); await row(2).click(); await drawer.locator('.pco-tir-err').waitFor(); check((await drawer.innerText()).includes(text), text); equal(errors, [], 'No script error'); await context.close();
        }
        // Routes that cannot be read are not « no route ».
        {
            const { context, drawer, row } = await open(1100, 900, { day: { ...DAY, tfb: { ok: false, motif: 'sans réponse' } } }); await row(2).click();
            check(!(await drawer.innerText()).includes('Aucune tournée ce jour') && (await drawer.innerText()).includes('ne se lisent pas'), 'Said as it is'); await context.close();
        }
        // A day with a route: the choice and its saving, from the list and from the routes.
        {
            const { context, page, errors, calls, posts, drawer, row, focus, shot } = await open(1920, 1080, { day: { ...DAY, tournees: ROUTES } });
            await row(2).locator('.pco-acc').click(); await drawer.locator('.pco-art').waitFor(); equal(await focus(), 'pco-aff', 'On the choice of the route, also once the articles are there');
            await page.selectOption('#pco-aff', '7'); equal(await focus(), 'pco-aff', 'The choice keeps the focus'); await page.selectOption('#pco-site', '71'); await shot('tournee'); await page.click('[data-act=aff-ok]'); await drawer.waitFor({ state: 'detached' });
            equal(posts, [{ shop: '3', commande: 2, date: DATE, tournee: 7, site: 71 }], 'What is saved'); equal(calls.filter(c => c.startsWith('/dashboard/commandes/jour')).length, 2, 'The day is read again');
            await page.click('[data-act=vue][data-v=tournees]'); await page.locator('.pco-arret[data-id="1"]').focus(); await page.keyboard.press('Enter'); await drawer.locator('.pco-art').waitFor(); equal(calls.filter(c => c.startsWith('/dashboard/preparation')).length, 2, 'The details are read again with the day');
            await page.keyboard.press('Escape'); equal(await focus(), 'cmd:1', 'Back on the card'); equal(errors, [], 'No script error'); await context.close();
        }
        // The confirmation e-mail of a webshop order: its state in the list and in the drawer, the failures alone, and sending it again.
        for (const [width, height] of [[1920, 1080], [390, 844]]) {
            const conf = (etat, more) => ({ etat, a: 'lea@exemple.be', le: null, raison: null, renvoyer: true, ...more }), C = DAY.commandes;
            const day = { ...DAY, commandes: [{ ...C[0], confirmation: conf('envoyee', { le: '2026-12-27 14:02' }) }, { ...C[1], confirmation: conf('echec', { raison: 'l’adresse du client est <refusée>' }) }, { ...C[2], confirmation: null }] };
            const { context, page, errors, state, drawer, row, shot, focus } = await open(width, height, { day });
            const said = id => row(id).locator('td').last().locator('.sub').allInnerTexts();
            equal([await said(1), await said(2), await said(3)], [['confirmation envoyée'], ['confirmation en échec'], []], 'Its state under the state of the order');
            check(await row(2).locator('td').last().locator('.sub').evaluate(e => getComputedStyle(e).color) !== await row(1).locator('td').last().locator('.sub').evaluate(e => getComputedStyle(e).color), 'A failure stands out');
            await shot('confirmations'); await page.click('[data-act=mode][data-v=mail]'); equal(await page.locator('.pco-ligne').count(), 1, 'The failures alone');
            await row(2).locator('td').first().click(); await drawer.locator('.pco-art').waitFor();
            const block = drawer.locator('#pco-conf'); equal((await block.innerText()).replace(/\s+/g, ' ').trim(), 'E-mail de confirmation En échec : l’adresse du client est <refusée> à lea@exemple.be Renvoyer', 'What happened, to whom'); await shot('confirmation-echec');
            state.answer = { status: 429, json: { error: 'La confirmation vient de partir : attendez 42 secondes avant de la renvoyer.' } };
            await block.locator('button').click(); await block.locator('.error').waitFor(); check((await block.innerText()).includes('attendez 42 secondes'), 'The refusal, there');
            equal(await focus(), 'conf:', 'The focus stays on the button');
            let go; state.wait = new Promise(r => { go = r; }); state.answer = { json: { ok: true, confirmation: conf('envoyee', { le: '2026-12-28 09:15', renvoyer: false }) } };
            await block.locator('button').click(); await block.locator('button').click({ force: true }); go(); state.wait = null;
            await page.waitForFunction(() => /Envoyée/.test(document.querySelector('#pco-conf').innerText)); equal((await block.innerText()).replace(/\s+/g, ' ').trim(), 'E-mail de confirmation Envoyée le 28/12 à 09:15 à lea@exemple.be', 'Gone, without another « Renvoyer »'); equal(await block.locator('.error').count(), 0, 'The refusal is over');
            equal(state.sent, [{ shop: '3', commande: 2 }, { shop: '3', commande: 2 }], 'One order each time'); await shot('confirmation-envoyee');
            await page.click('#pco-x'); equal(await page.locator('.pco-ligne').count(), 3, 'No failure left: the whole day'); equal(await page.locator('[data-act=mode][data-v=mail]').count(), 0, 'Nor its filter'); equal(await page.locator('[data-act=mode].is-on').innerText(), 'Tout', 'The filter says so');
            equal(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0, 'No sideways scroll');
            await row(3).locator('td').first().click(); equal(await drawer.locator('#pco-conf').count(), 0, 'None for the counter'); equal(errors, [], 'No script error'); await context.close();
        }
        console.log(`PASS: ${checks} order detail checks`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
