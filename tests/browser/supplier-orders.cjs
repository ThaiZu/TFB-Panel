// Supplier orders: a click opens the followed order beside the list, the discrepancies after a reception, and several lines claimed at once; with the page's own scripts and styles, TF Buddy's answers are fixtures.
// Run: node tests/browser/supplier-orders.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const NOW = new Date('2026-12-30T08:00:00+01:00');
const KEY = 'SUPP-01K34M29DXJFJ1CWKQH924V7FX-';
const order = (id, le, attendue, more) => ({ id, cle: `CMD-${id}`, fournisseur: 'SLFood', idFournisseur: 5, le, attendue, livree: '', statut: 'NEW', logistique: '', prep: '', change: false, valeur: 1284.6, integre: true, email: '', revision: 0, lignes: null, idShop: 3, ...more });
const extra = (id, end, le, attendue, lignes, valeur) => ({ id, cle: KEY + end, fournisseur: 'SLFood', le, attendue, statut: 'NEW', idShop: 3, lignes, valeur });
const item = (nom, qte, sku = 'S1') => ({ nom, sku, qte });
const LISTS = () => ({ ok: true, compte: null, matiere: null, matieres: [{ id: 1, nom: 'Beurre' }], complementsLus: true, demandes: [], demandesLues: true, recuesLues: true, vieilles: 0, magasin: true,
    enCours: [order(12, '2026-12-20', '2026-12-29', { prep: 'ACCEPTED', valeur: 99 }), order(10, '2026-12-29', '2026-12-31', { prep: 'IN_PREPARATION', change: true }),
        order(11, '2026-12-29', '2027-01-04', { fournisseur: 'Ferme <Dupont>', integre: false, valeur: 80 })],
    complements: [extra(1, '20261228-876313', '2026-12-28', '2027-01-01', [item('Beurre doux 82 %', 4), item('', 2, 'S9')], 3847.73), extra(2, '20260706-e7f1e2', '2026-07-06', '2026-07-07', [item('Farine T65', 10)], 140)],
    recues: [order(30, '2026-12-18', '2026-12-22', { livree: '2026-12-22', statut: 'DELIVERED', valeur: 500 }), order(31, '2026-11-18', '2026-11-20', { livree: '2026-11-20', statut: 'DELIVERED', fournisseur: 'Moulin Test', valeur: 60 })] });
const TRACK = { ok: true, execution: { statut: 'IN_PREPARATION', logistique: '', motif: '', livraison: '2026-12-31', acceptee: '2026-12-29T14:10', finalisee: '', refusee: '', annulee: '',
    changements: [{ nom: 'Beurre doux 82 %', sku: 'S1', final: 4, ecart: -2, raison: 'Rupture partielle' }, { nom: 'Framboises', sku: 'S2', final: 0, ecart: -3, raison: 'Rupture' }, { nom: 'Sel', sku: 'S3', final: 5, ecart: 0, raison: '' }],
    totaux: { commande: 1284.6, final: 1221.4, ecart: -63.2 }, transport: { transporteur: 'Trans Test', chauffeur: '', plaque: '', enlevement: '2026-12-31', livraison: '', consignes: '' }, documents: [{ id: 7, type: 'DELIVERY_NOTE', numero: '', nom: 'Bon de livraison', le: '' }], cmr: null } };
// The supplier has not answered yet: TF Buddy already lists every line, without a final quantity (one with a difference all the same).
const WAITING = { ok: true, execution: { ...TRACK.execution, statut: 'NEW', acceptee: '', transport: null, documents: [], totaux: { commande: 99, final: null, ecart: null },
    changements: [{ nom: 'Beurre doux 82 %', sku: 'S1', final: null, ecart: null, raison: '' }, { nom: '', sku: '', final: null, ecart: -3, raison: '' }] } };
const LINES = (o) => ({ ok: true, commande: o, preparation: null, lignes: ['Beurre doux 82 %', 'Framboises', 'Sel'].map((nom, i) => ({ cle: 'l' + i, id: 50 + i, nom, sku: 'S' + i, unite: 'kg', idUnite: 2, colis: 5, prixColis: 20, commande: [6, 3, 5][i], enRoute: [4, 0, 5][i], palette: '', prixGere: null, prixModifiable: false })) });
const got = (id, nom, commande, livre, colis = 1) => ({ id, nom, sku: 'S' + id, idUnite: 2, unite: 'kg', colis, commande, livre, ecart: livre - commande, prixColis: 10, valeur: livre * 10 });
const GOODS = { ok: true, valeur: 440, lignes: [got(50, 'Beurre doux 82 %', 6, 5, 2.5), got(51, 'Framboises', 3, 0), got(52, 'Œufs plein air', 9, 2), got(53, 'Sel', 5, 6), got(54, 'Farine T65', 20, 20), got(55, 'Sucre', 4, 3)] };
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/franchise-ui/dashboard-shell.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;background:#faf7f2}main{padding:16px}@media(min-width:1200px){main{margin-left:246px;padding:16px 24px}}</style><body class="fb-shell pdb fb-ui"><main><div id="sd" data-tabs><div data-sd-screen></div></div></main>
<script type="application/json" id="sd-config">${JSON.stringify({ screen: 'supplier-orders', page: 'cours', shop: 3, csrf: 'x', api: '/api', urls: {}, tabs: {} })}</script>
<script>window.docs=[];window.DashDoc={ouvrir:o=>window.docs.push(o.url)};</script><script src="/panel/assets/js/shop-dashboard/panel.js"></script><script src="/panel/assets/js/shop-dashboard/purchases.js"></script></body></html>`;
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const flat = s => s.replace(/\s+/g, ' ').trim();

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (width, height) => {
            const context = await browser.newContext({ viewport: { width, height }, locale: 'fr-BE', timezoneId: 'Europe/Brussels', deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), page = await context.newPage(), errors = [], calls = [];
            const state = { lists: LISTS(), goods: GOODS, posts: [], refuse: {}, claimed: [] };
            page.setDefaultTimeout(5000);
            await page.clock.setFixedTime(NOW);
            page.on('pageerror', e => errors.push(e.message));
            await context.route('**/*', async route => {
                const u = new URL(route.request().url()), p = u.pathname, id = +u.searchParams.get('id');
                if (p.startsWith('/panel/assets/')) { const f = path.join(root, p.slice(14)); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (!p.startsWith('/api/')) { return route.fulfill({ contentType: 'text/html', body: html }); }
                const what = p.slice('/api/dashboard/'.length), json = (j, status = 200) => route.fulfill({ status, json: j });
                calls.push(what + (id ? '|' + id : ''));
                if (route.request().method() === 'POST') {
                    const b = route.request().postDataJSON();
                    state.posts.push([what, b]);
                    if (what === 'achats/receptionner') {
                        const o = state.lists.enCours.find(x => x.id === b.id); state.lists.enCours = state.lists.enCours.filter(x => x !== o);
                        state.lists.recues.unshift({ ...o, statut: 'DELIVERED', livree: '2026-12-30' });
                        return json({ ok: true, ecarts: 5, recalcul: true, exclus: [] });
                    }
                    if (what === 'reclamations') {
                        const no = state.refuse[b.idMatiere];
                        if (no === 'silence') { return route.abort(); }
                        if (no) { return json({ error: no }, 422); }
                        state.claimed.push({ commande: 'CMD-' + b.idLivraison, idMatiere: b.idMatiere });
                        return json({ ok: true, id: 900 + b.idMatiere, photos: 1, annexes: { ok: !state.noPhotos, envoyees: 1, gardees: 1 } });
                    }
                    return json({ ok: true, annexes: { ok: !state.noPhotos } });
                }
                if (what === 'achats/commandes') { return json(state.lists); }
                if (what === 'achats/execution') { return json(id === 10 ? TRACK : id === 12 ? WAITING : { ok: true, execution: null }); }
                if (what === 'achats/commande') { return json(LINES(state.lists.enCours.find(x => x.id === id))); }
                if (what === 'achats/livree') { return json(state.goods); }
                if (what === 'reclamations') { return json({ lignes: state.claimed }); }
                if (what === 'reclamations/refs') { return json({ motifs: ['lack_of_conformity', 'product_quality'].map(code => ({ code, nom: code })) }); }
                return json({ ok: true, fournisseurs: [], matieres: [] });
            });
            await page.goto('https://panel.test/'); await page.waitForSelector('.ach-cmds');
            const pan = page.locator('#ach-pan'), row = ref => page.locator('#ach-l-' + ref), text = async l => flat(await l.innerText());
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(150); await page.screenshot({ path: path.join(process.env.SHOTS, `${width}-${name}.png`) }); } };
            const heads = () => page.locator('.ach-cmds').first().locator('th:visible').allInnerTexts().then(L => L.map(x => flat(x).toLowerCase()).filter(Boolean));
            const noScroll = () => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth);
            return { context, page, errors, calls, state, pan, row, text, shot, heads, noScroll };
        };

        const follow = async (width, height) => {
            const { context, page, errors, calls, pan, row, text, shot, heads, noScroll } = await open(width, height), side = width >= 1366, phone = width < 500;
            equal(await page.locator('.ach-grp h2').allInnerTexts(), ['À venir · 3', 'En retard · 2'], 'What is coming, then what is late');
            equal(await page.locator('.ach-tabs button').allInnerTexts(), ['En cours', 'Reçues', 'Demandes d’achat'], 'The new order is a button, not a tab as well');
            equal(await heads(), phone ? ['commande', 'livraison', 'suivi', 'valeur ht'] : ['commande', 'commandée le', 'livraison', 'suivi', 'articles', 'valeur ht'], 'The full list');
            const cols = await page.locator('.ach-cmds').evaluateAll(L => L.map(t => [...t.querySelectorAll('th')].map(e => Math.round(e.getBoundingClientRect().x))));
            equal(cols[0], cols[1], 'The columns of the two lists are in line');
            equal(await page.locator('.ach-go').allInnerTexts().then(L => L.map(flat)), ['SLFood CMD-10', 'SLFood 876313 · complémentaire', 'Ferme <Dupont> CMD-11', 'SLFood CMD-12', 'SLFood e7f1e2 · complémentaire'], 'By date, one list, short references');
            const states = await page.locator('.ach-cmds tbody tr').evaluateAll(L => L.map(tr => tr.children[3].innerText.replace(/\s+/g, ' ').trim()));
            equal(states, ['Articles modifiés', 'Dans 2 jours', 'Pas encore averti', 'En retard de 1 jour Acceptée', 'En retard de 176 jours'], 'What needs an action first');
            check(await page.locator('.ach-cmds td.num:visible').evaluateAll(L => L.every(e => e.scrollWidth <= e.clientWidth)), 'The amounts fit on one line');
            check(await noScroll(), 'No sideways scroll'); await shot('liste');

            // The whole row opens; one more click on another row changes the order; the same row closes.
            await page.locator('.ach-cmds tbody tr').first().locator('td').last().click({ force: true, position: { x: 2, y: 5 } }).catch(() => row('o10').click());
            await pan.getByText('Modifié par le fournisseur').waitFor();
            equal(await row('o10').getAttribute('aria-expanded'), 'true', 'The open row says so');
            equal(await heads(), ['commande', 'livraison', 'suivi', 'valeur ht'], 'The list makes room');
            equal(await pan.locator('.ach-etapes li').evaluateAll(L => L.map(e => [e.className, e.innerText.replace(/\s+/g, ' ').trim()])), [['ach-fait', 'Commandée 29/12'], ['ach-fait', 'Acceptée 29/12'], ['ach-la', 'Préparation en cours'], ['', 'En route —'], ['', 'Livraison jeu. 31/12']], 'Where it stands');
            const t = await text(pan);
            for (const x of ['1 221,40 €', 'au lieu de 1 284,60 € HT', 'Beurre doux 82 % Rupture partielle 4 au lieu de 6', 'Framboises Rupture 0 au lieu de 3', 'Enlèvement jeu. 31/12 Trans Test', '3 articles', '× 6']) { check(t.includes(x), 'Panel: ' + x + ' in ' + t); }
            check(!t.includes('Sel 5'), 'An unchanged article is not a change');
            equal(await text(page.locator('.ach-clic.is-on td').nth(2)), '2 articles modifiés', 'The list counts the changes once read');
            const [a, b] = await Promise.all([page.locator('.ach-duo-l').boundingBox(), page.waitForTimeout(100).then(() => pan.boundingBox())]);
            check(side ? b.x > a.x + a.width - 1 && b.y >= 0 && b.y + b.height <= height : b.y >= -1 && b.y < height / 2, 'The panel is in sight, beside or under the list');
            check(await pan.locator('.ach-etapes li').evaluateAll(L => L.every(e => e.scrollWidth <= e.clientWidth)), 'The steps do not overlap');
            check(await noScroll(), 'No sideways scroll with the panel'); await shot('suivi');
            const widths = await pan.locator('.ach-pan-a .btn').evaluateAll(L => L.map(e => Math.round(e.getBoundingClientRect().width)));
            check(widths.length === 3 && Math.max(...widths) - Math.min(...widths) <= 1, 'Equal buttons');
            await pan.getByRole('button', { name: 'Bon de livraison' }).click(); check((await page.evaluate(() => window.docs[0])).includes('type=fournisseur&id=10&doc=7'), 'The document of the supplier');

            await row('k2').click(); check((await text(pan)).includes('Farine T65 × 10'), 'A complementary order says its articles');
            equal(await pan.locator('.ach-etapes li').evaluateAll(L => L.map(e => e.innerText.replace(/\s+/g, ' ').trim())), ['Commandée 06/07', 'Livraison en retard mar. 07/07 · 176 jours'], 'Two steps');
            equal(await pan.locator('.ach-pan-a .btn').allInnerTexts(), ['PDF', 'Archiver'], 'It is not received here'); await shot('complement');
            await row('k1').click(); check((await text(pan)).includes('SKU S9'), 'An article without a name shows its reference, never an empty line');
            await row('o12').click(); await pan.getByText('3 articles').waitFor(); const w = await text(pan);
            check(!w.includes('Modifié par le fournisseur') && !w.includes('Article sans nom'), 'Without an answer of the supplier, nothing is said to be modified: ' + w);
            check(w.includes('Beurre doux 82 % × 6'), 'The ordered articles are there'); await shot('sans-reponse');
            await row('o11').click(); equal(await pan.locator('.ach-pan-a .btn').allInnerTexts(), ['PDF', 'Envoyer l’e-mail'], 'A supplier to warn first');
            check(!calls.includes('achats/execution|11'), 'No follow-up asked for a supplier who has none');
            await row('o11').click(); equal(await pan.count(), 0, 'The same row closes');
            await row('k2').click(); await pan.getByLabel('Fermer le suivi').click(); equal([await pan.count(), await page.evaluate(() => document.activeElement.id)], [0, 'ach-l-k2'], 'Closing gives the focus back to the row');
            await row('k2').click(); await page.click('[data-act=k-archiver]'); check((await text(page.locator('.confirm'))).includes(KEY + '20260706-e7f1e2'), 'Archiving still asks'); await page.click('.confirm [data-act=fermer]:not([aria-label])');
            equal(errors, [], 'No script error'); await context.close();
        };

        // From the reception straight to the discrepancies, then the claim.
        const claim = async (width, height) => {
            const { context, page, errors, state, pan, row, text, shot, noScroll } = await open(width, height);
            await row('o10').click(); await pan.getByRole('button', { name: 'Réceptionner' }).click();
            await page.click('[data-act=rec-valider]'); await page.getByRole('button', { name: 'Voir les 5 écarts' }).waitFor(); await shot('receptionnee');
            await page.click('[data-act=ecarts]'); await pan.getByText('5 écarts').waitFor();
            equal(await page.locator('.ach-grp h2').allInnerTexts(), ['Décembre 2026', 'Novembre 2026'], 'By month');
            equal(await row(10).getAttribute('aria-expanded'), 'true', 'The order just received');
            equal(await pan.locator('label').evaluateAll(L => L.map(e => [e.innerText.replace(/\s+/g, ' ').trim(), e.querySelector('input').checked])),
                [['Beurre doux 82 % 5 sur 6 − 1', true], ['Framboises 0 sur 3 − 3', true], ['Œufs plein air 2 sur 9 − 7', true], ['Sel 6 sur 5 + 1', false], ['Sucre 3 sur 4 − 1', true]], 'What is missing is ticked, not what came in excess');
            await page.waitForTimeout(100); check(await pan.evaluate(e => { const y = e.getBoundingClientRect().top; return y >= -1 && y < innerHeight / 2; }), 'The discrepancies are in sight'); await shot('ecarts');
            await pan.locator('label', { hasText: 'Sucre' }).click(); await pan.getByRole('button', { name: 'Réclamer 3 lignes' }).waitFor();
            await pan.getByRole('button', { name: 'Voir les 6 articles' }).click(); equal(await pan.locator('label').count(), 6, 'All the articles'); await pan.getByRole('button', { name: 'Voir les écarts' }).click();

            await pan.getByRole('button', { name: 'Réclamer 3 lignes' }).click(); const box = page.locator('.confirm__box'), send = box.locator('[data-act=rcEnvoyer]');
            await box.getByText('Qualité du produit').waitFor();
            equal(await box.locator('[data-champ=rcQ]').evaluateAll(L => L.map(e => e.value)), ['1', '3', '2'], 'What is missing, within what TF Buddy accepts');
            equal([await text(send), await send.isDisabled()], ['Ajoutez une photo', true], 'TF Buddy refuses a claim without a photo');
            await box.locator('input[type=file][multiple]').setInputFiles({ name: 'bon.png', mimeType: 'image/png', buffer: PNG }); await box.locator('.ach-ph img').waitFor();
            equal(await text(box.locator('.ach-on')), 'Non conforme à la commande', 'The problem of missing goods is chosen');
            await box.locator('[data-champ=rcQ]').first().fill('9'); await box.locator('[data-champ=rcQ]').first().blur(); equal(await text(send), 'Corrigez les quantités', 'Not more than allowed');
            await box.locator('[data-champ=rcQ]').first().fill('1'); await box.locator('[data-champ=rcQ]').first().blur(); await box.locator('[data-champ=rcNote]').fill('Bon du <30/12>');
            check(await noScroll(), 'The window fits'); await shot('reclamer');
            state.refuse[51] = 'unité inconnue'; await send.click(); await box.getByText('unité inconnue').waitFor();
            check((await text(box)).includes('2 réclamations envoyées à SLFood, 1 ligne refusée.') && await box.locator('[data-champ=rcQ]').count() === 1, 'Only the refused line stays, with its reason'); await shot('refus');
            const claims = state.posts.filter(x => x[0] === 'reclamations').map(x => x[1]);
            equal(claims.map(b => [b.idMatiere, b.quantite, b.idLivraison, b.motif, b.texte, b.idFournisseur, b.photos.length]), [[50, 2.5, 10, 'lack_of_conformity', 'Bon du <30/12>', 5, 1], [51, 3, 10, 'lack_of_conformity', 'Bon du <30/12>', 5, 1], [52, 2, 10, 'lack_of_conformity', 'Bon du <30/12>', 5, 1]], 'One claim a line, in the unit of the material');
            delete state.refuse[51]; await send.click(); await box.waitFor({ state: 'detached' });
            equal(state.posts.filter(x => x[0] === 'reclamations').map(x => x[1].idMatiere), [50, 51, 52, 51], 'Nothing is sent twice');
            await pan.locator('label', { hasText: /Framboises\s*déjà réclamé/ }).waitFor();
            equal(await pan.locator('input:checked').evaluateAll(L => L.map(e => e.closest('label').innerText.split('\n')[0])), ['Sucre'], 'A claimed line is not offered again');

            // No answer: the sending stops, the line is named.
            await pan.locator('label', { hasText: 'Sel' }).click(); await pan.getByRole('button', { name: 'Réclamer 2 lignes' }).click();
            await box.locator('input[type=file][multiple]').setInputFiles({ name: 'bon.png', mimeType: 'image/png', buffer: PNG }); await box.locator('.ach-ph img').waitFor();
            equal(await text(send), 'Choisissez le problème', 'Another problem than missing goods is asked'); await box.locator('[data-v=product_quality]').click();
            state.refuse[53] = 'silence'; const before = state.posts.length; await send.click(); await box.waitFor({ state: 'detached' });
            check((await text(page.locator('.ach-msg'))).startsWith('Pas de réponse pour « Sel »') && state.posts.length === before + 1, 'It stops at the first silence');

            await page.locator('#ach-q').fill('moulin'); equal([await pan.count(), await page.locator('.ach-go').count()], [0, 1], 'A search that hides the order hides its panel');
            equal(errors, [], 'No script error'); await context.close();
        };
        // A long delivery: its articles scroll, the button stays in sight.
        const long = async () => {
            const { context, page, state, pan, row, shot } = await open(1366, 768);
            state.goods = { ok: true, valeur: 900, lignes: Array.from({ length: 38 }, (_, i) => got(100 + i, 'Article ' + i, 6, i < 31 ? 5 : 6)) };
            await page.getByRole('button', { name: 'Reçues' }).click(); await row(30).click(); await pan.getByText('31 écarts').waitFor();
            const b = await pan.boundingBox(), c = await pan.getByRole('button', { name: 'Réclamer 31 lignes' }).boundingBox();
            check(b.y >= 0 && c.y + c.height <= 768, 'The claim button is in sight'); await shot('long'); await context.close();
        };
        await Promise.all([long(), follow(1920, 1080), follow(1366, 768), follow(900, 800), follow(390, 844), claim(1920, 1080), claim(390, 844)]);
        console.log(`supplier-orders: ${checks} checks`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
