// The shop dashboard on a phone (/pwa): header, six tabs, sheet « Plus », with the page's own scripts and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/shop-phone.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public');
const NOW = '2026-11-18T14:43:00Z', TODAY = '2026-11-18'; // 15:43 in Brussels, a Wednesday
const row = (id, tache, statut, faitLe, checklist) => ({ taskId: String(id), tache, note: null, accepte: null, comment: null, date: TODAY, faitLe, faitePar: faitLe ? 'Lina' : null, statut,
    photo: statut === 'aControler', photoRequise: true, obligatoire: true, checklist, heure: '10:00' });
const product = (id, nom, cat, vie, stock, verdict) => ({ pid: id, nom, cat, groupe: cat, vie, oblig: true, prix: 2.5, sorti: 40, vendu: 40 - stock, stock, finJour: stock - 6, prevJ: 38, moyJ: 38,
    prevH: { 7: 4, 8: 6, 9: 5, 10: 4, 11: 4, 12: 5, 13: 3, 14: 2, 15: 2, 16: 2, 17: 1 }, cases: [{ h: 15, q: stock, prev: 2, reel: false }, { h: 16, q: stock - 2, prev: 2, reel: false }], verdict, manque: verdict === 'manque' ? { h: 16, q: 3 } : null,
    conseil: verdict === 'ok' ? null : { pieces: 6, plaque: null } });
const cat = (nom, groupe, v) => ({ nom, groupe, v, part: 20, c: v * .32, m: v * .62, taux: 66, refs: 1, q: 40, vChiffre: v, nSans: 0, vSans: 0, vHt: v / 1.06, mHt: v * .62, tauxHt: 66, vChiffreHt: v / 1.06, vSansHt: 0,
    produits: [{ id: nom, nom, q: 40, v, c: v * .32, m: v * .62, taux: 66, part: 100, vHt: v / 1.06, mHt: v * .62, tauxHt: 66 }] });
const heures = [[7, 120, 14], [8, 260, 31], [9, 240, 27], [10, 190, 20], [11, 210, 22], [12, 290, 30], [13, 230, 24], [14, 160, 18], [15, 90, 10]].map(([h, ca, tickets]) => ({ h, ca, tickets }));
const DAY = { date: TODAY, estAujourdhui: true, seuils: { food: 32, labour: 17, overhead: 13.5, personnel: 33 }, reference: { libelle: 'moyenne de 4 mercredis' }, reseau: null, cache: { le: TODAY + ' 15:42:00' },
    magasins: [{ shopId: '3', ca: 1790, caHt: 1689, tva: 101, tvaPart: 5.6, tvaSource: 'tickets', tickets: 196, refTickets: 231, panier: 9.13, panierRetenu: 8.6, panierBase: 'comptoir', caPro: 116, ticketsPro: 1, caComptoir: 1674,
        partProHabituelle: 4, objectifJour: 1950, projection: 2080, projectionPart: 82, projectionAtteinte: 1.07, coutMatiere: 548, coutMatierePct: 32.4, margeBrute: 1141, margeBrutePct: 67.6, invendus: 46, invendusPct: 2.7, invendusDeclare: true, invendusPieces: 18,
        labour: 480, labourPct: 28.4, labourProvisoire: 'heures faites', labourJour: 560, overhead: 228, overheadPct: 13.5, overheadJour: 270, net: 387, netPct: 22.9, provisoire: true, provisoirePart: 82, heures, categories: [], vendeurs: [{ nom: 'Lina', ca: 900, tickets: 100, articles: 210 }],
        planningHeures: 31.5, planning: [['Sarah', '05:00', '13:00', 'Fournil'], ['Lina', '07:00', '15:30', 'Vente'], ['Tom', '10:00', '18:30', 'Vente'], ['Inès', '16:00', '19:00', 'Vente']].map(([nom, debut, fin, p]) => ({ nom, debut, fin, postes: [p], tauxH: 21 })),
        j7: { date: '2026-11-11', moment: '15:43', ca: 1902, caJour: 2210, tickets: 205, ticketsJour: 236, caPro: 58, caProJour: 58, caComptoir: 1844, caComptoirJour: 2152, ticketsComptoir: 204, ticketsComptoirJour: 235 } }] };
const week = [['lun. 16', '2026-11-16', 1710, 1780], ['mar. 17', '2026-11-17', 1690, 1764], ['mer. 18', TODAY, 1790, 1950], ['jeu. 19', '2026-11-19', null, 1820], ['ven. 20', '2026-11-20', null, 2100], ['sam. 21', '2026-11-21', null, 2600], ['dim. 22', '2026-11-22', null, 1990]]
    .map(([court, date, ca, objectif]) => ({ court, date, ca, caHt: ca && ca / 1.06, objectif, ferme: false, nonLu: false, passe: date <= TODAY, aujourdhui: date === TODAY, tickets: ca && 180 }));
const answers = {
    '/meta': {}, '/exploitation/jour': DAY,
    '/ventes/stats': { totaux: { ca: 1790, tickets: 196 }, heures, periodes: { bornes: [], jours: {} }, categories: [cat('Pains', 'Boulangerie', 640), cat('Croissants', 'Viennoiserie', 430), cat('Sandwichs garnis', 'Traiteur', 420), cat('Cafés', 'Boissons', 300)] },
    '/exploitation/canaux': { jour: { webshop: 24, compt: 9.8, cc: 24, liv: 0, nCompt: 1, nCc: 2, nLiv: 0 }, liste: [] },
    '/exploitation/invendus': { lu: true, declare: true, pieces: 18, references: 2, cout: 46, caPerdu: 98, parMotif: [{ lib: 'Fin de journée', pieces: 18 }], produits: [{ nom: 'Croissant', motif: 'expiration', motifLib: 'fin de journée', pieces: 12, cout: 28, caPerdu: 60 }, { nom: 'Pain gris', motif: 'expiration', motifLib: 'fin de journée', pieces: 6, cout: 18, caPerdu: 38 }] },
    '/production/flux/suivi': { heures: [7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17], maintenant: '15:43', cuissons: [], base: { lus: 4, semaines: 4 }, totaux: { sorti: 200, vendu: 140, stock: 60 },
        produits: [product(1, 'Croissant', 'Viennoiserie', 'S', 0, 'rupture'), product(2, 'Pain au chocolat', 'Viennoiserie', 'S', 14, 'ok'), product(3, 'Baguette', 'Pains', 'S', 5, 'manque'), product(4, 'Pain gris', 'Pains', 'M', 12, 'ok'), product(5, 'Cookies', 'Biscuits', 'L', 29, 'ok')] },
    '/ventes/stock': { references: 42, alertes: 1, ruptures: 0, negatifs: 0, dernierComptage: '2026-11-16 09:12:00', lignes: [{ ref: 'Farine T65', categorie: 'Farines', stock: 4, mini: 6, manque: 2, unite: 'kg', alerte: true, modif: '2026-11-16 09:12:00' }] },
    '/exploitation/periode': { du: '2026-11-16', au: '2026-11-22', seuils: DAY.seuils, magasins: [{ shopId: '3', realise: 5190, realiseHt: 4896, attendu: 5494, ecart: -304, objectif: 14004, jours: week, net: 712, coutMatierePct: 31.8, invendus: 139, invendusPct: 2.7, invendusPieces: 64, tickets: 566, panierBase: 'comptoir', panierRetenu: 8.71, panier: 9.17 }] },
    '/exploitation/semaine-jours': { jours: [['2026-11-16', 8, 8, 41, 20], ['2026-11-17', 7, 8, 52, 26], [TODAY, 5, 8, 46, 18]].map(([date, rendus, total, cout, pieces]) => ({ date, futur: false, controles: { rendus, total, manquent: rendus < total ? ['Toilettes'] : [], sansPhoto: 0, sansPhotoNoms: [] }, poubelle: { pieces, cout } })) },
    '/pwa/tasks': { date: TODAY, seuil: 4, indispo: false, photosLues: true, repartition: [], api: { configure: true, erreur: null }, shops: [{ shopId: '3', checklists: [{ nom: '0.1.01 · Ouverture', heure: '07:00' }, { nom: '0.2.01 · Midi', heure: '12:00' }],
        taches: [row(1, 'Vitrine ouverture', 'aControler', TODAY + ' 07:12', '0.1.01 · Ouverture'), row(2, 'Toilettes', 'aControler', TODAY + ' 10:12', '0.1.01 · Ouverture'), row(3, 'Frigo traiteur', 'sansPhoto', TODAY + ' 10:20', '0.1.01 · Ouverture'), row(4, 'Vitrine midi', 'nonRendue', null, '0.2.01 · Midi')] }] },
    '/pwa/tasks/photos': { photos: [{ taskId: '1', photo: 'https://panel.test/photo.svg', reperes: [] }, { taskId: '2', photo: 'https://panel.test/photo.svg', reperes: [] }], checklists: {}, api: { erreur: null } },
    '/dashboard/taches/retard': { taches: [] },
    // Ma place dans le réseau : ce que TF Buddy rend au magasin — sa valeur, la moyenne, le meilleur chiffre et son rang ; jamais les autres magasins.
    '/dashboard/rapports/reseau': { ok: true, mois: '2026-11', insuffisant: false, magasins: 4, mesures: [
        { cle: 'revenue', nom: 'Chiffre d’affaires', unite: 'amount', dec: 0, bas: false, moi: 41280, moyenne: 47950, leader: 62400, rang: 3, sur: 4, ecart: -6670, ecartPct: -13.9, ecartNul: false, moinsBien: true },
        { cle: 'avg_ticket', nom: 'Panier moyen', unite: 'amount', dec: 0, bas: false, moi: 9.13, moyenne: 8.4, leader: 9.6, rang: 2, sur: 4, ecart: 0.73, ecartPct: 8.7, ecartNul: false, moinsBien: false },
        { cle: 'transactions_count', nom: 'Tickets', unite: 'count', dec: 0, bas: false, moi: 4520, moyenne: 5710, leader: 7030, rang: 4, sur: 4, ecart: -1190, ecartPct: -20.8, ecartNul: false, moinsBien: true }] },
};
const URLS = Object.fromEntries(Object.entries({ telephone: '/pwa', taches: '/pwa?onglet=tach', primes: '/pwa?onglet=prim', concurrence: '/benchmarks/competitors', bureaux: '/client-orders/delivery-routes?tab=offices', redevances: '/royalties', horaires: '/pwa/schedule', employes: '/pwa/employees', notifications: '/pwa/notifications',
    reseau: '/pwa/insight', profil: '/pwa/me', sortie: '/Auth/logout', ordinateur: '/statistics/sales', commandes: '/client-orders', tournees: '/client-orders/delivery-routes?tab=tournees', tickets: '/transactions', boutique: '/webshop/settings', produits: '/products/price-list',
    reclamation: '/material-complaints', inventaire: '/stocktakings/manual', stock: '/materials/inventory', pertes: '/products/waste', analyse: '/analysis/products', aide: '/cases/new', roulements: '/team/rotations' }).map(([k, v]) => [k, '/panel' + v]));
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css', 'css/shop-dashboard/phone.css'];
const shell = (screen, page, scripts, title, shops, phone = true) => `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.filter(f => phone || !f.endsWith('phone.css')).map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;background:var(--fb-bg)}</style><body><main class="fb-ui"><div id="sd" data-shop-name="Atelier &lt;Halle&gt;" data-title="${title}"><div data-sd-screen></div></div>
<script type="application/json" id="sd-config">${JSON.stringify({ screen, page, phone, shop: 3, csrf: 't', date: null, route: null, new: false, api: '/panel/ajax/shop-dashboard', urls: URLS, tabs: {}, pin: '', logo: '', reader: '', assets: '' })}</script></main>
<div data-sd-shops hidden>${shops ? '<details data-shop-selector><summary class="btn btn-sm btn-outline-secondary dropdown-toggle text-truncate" style="max-width:min(16rem,32vw)">Atelier Halle</summary><form method="post"><label>Changer de magasin<select><option>Halle</option></select></label><button class="btn btn-primary">Changer</button></form></details>' : ''}</div>
${['panel', ...scripts, ...(phone ? ['phone'] : [])].map(s => `<script src="/panel/assets/js/shop-dashboard/${s}.js" defer></script>`).join('')}</body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (width, height, url, o = {}) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, hasTouch: true }), page = await context.newPage(), errors = [], calls = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', e => errors.push(e.message));
            await page.clock.setFixedTime(new Date(NOW));
            await context.route('**/*', route => {
                const u = new URL(route.request().url()), p = u.pathname;
                if (p.startsWith('/panel/assets/')) { return route.fulfill({ path: path.join(root, p.slice(7)) }); }
                if (p.startsWith('/panel/ajax/shop-dashboard')) {
                    const k = p.slice('/panel/ajax/shop-dashboard'.length); calls.push(k + u.search);
                    const a = (o.answers || answers)[k];
                    return a ? route.fulfill({ json: a }) : route.fulfill({ status: 502, json: { error: 'TF Buddy ne répond pas' } });
                }
                if (p === '/photo.svg') { return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="400"><rect width="300" height="400" fill="#c9b79c"/></svg>' }); }
                if (p === '/panel/pwa') { return route.fulfill({ contentType: 'text/html', body: shell('phone', u.searchParams.get('onglet') || 'ops', ['figures', 'tasks', 'previews'], 'Opérationnel', o.shops) }); }
                if (p === '/panel/royalties') { return route.fulfill({ contentType: 'text/html', body: shell('royalties', '', ['royalties'], 'Redevances de franchise') }); }
                if (p === '/panel/statistics/sales') { return route.fulfill({ contentType: 'text/html', body: shell('figures', 'ops', ['figures'], 'Opérationnel', false, false) }); }
                if (p === '/panel/tasks/today') { return route.fulfill({ contentType: 'text/html', body: shell('tasks', 'taches', ['tasks'], 'Tâches', false, false) }); }
                return route.fulfill({ status: 404, body: '' });
            });
            await page.goto('https://panel.test/panel' + url);
            return { context, page, errors, calls };
        };
        const wide = page => page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        const small = (page, sel) => page.locator(sel).evaluateAll(L => L.filter(e => e.offsetParent && e.getBoundingClientRect().height < 40).map(e => e.outerHTML.slice(0, 90)));

        for (const [width, height] of [[390, 844], [360, 740], [820, 1100]]) {
            const { context, page, errors, calls } = await open(width, height, '/pwa');
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(250); await page.screenshot({ path: path.join(process.env.SHOTS, `phone-${width}-${name}.png`), fullPage: name.endsWith('-long') }); } };
            const tab = async (k, ready) => { await page.click(`.mb-tabs [data-tab=${k}]`); await page.waitForSelector(ready); equal(await wide(page), 0, `${k} at ${width} px: no sideways scroll`); };
            await page.waitForSelector('.op-dm'); await page.waitForSelector('.op-vl, .op-vvide');

            // The frame
            equal(await page.locator('.mb-tabs a').allInnerTexts().then(L => L.map(t => t.trim())), ['Opérationnel', 'Exploitation', 'Contrôle', 'Tâches', 'Semaine', 'Primes'], 'Six tabs, in the order of the model');
            equal(await page.locator('.mb-hd .t').innerText(), 'Atelier <Halle>', 'The shop, escaped');
            check((await page.locator('.ma-d b').innerText()).startsWith('aujourd’hui · mercredi 18'), 'The day in full');
            check(await page.locator('[data-tel=suivant]').isDisabled(), 'No day after today');
            equal(await small(page, '.mb-ic,.ma-d,.mb-tabs a'), [], 'Room for a thumb');
            equal(await wide(page), 0, 'No sideways scroll'); await shot('ops'); await shot('ops-long');
            check(calls.every(c => !c.startsWith('/exploitation/periode') && !c.startsWith('/pwa/tasks')), 'Only the readings of the open tab');
            equal(await page.locator('.jm-l').count(), 4, 'One bar per person'); equal(await page.locator('.op-duel').count(), 2, 'Counter and B2B');

            // Ma place dans le réseau : les trois jauges de l'ordinateur, l'une sous l'autre, après le duel.
            equal(await page.locator('.rx-mob .db-bt .k .n').allInnerTexts(), ['CHIFFRE D’AFFAIRES', 'PANIER MOYEN', 'TRAFIC CLIENT'], 'The three gauges, the traffic under the name of the comparison');
            equal(await page.locator('.rx-mob .db-mini').innerText(), '4 magasins · novembre 2026 · mois en cours', 'The month compared, never another shop');
            equal(await page.locator('.rx-mob .db-bt .rg.bas').innerText(), '4e / 4', 'The last rank stands out');
            equal(await page.evaluate(() => [...document.querySelectorAll('.rx-mob .jg .mo')].map(e => getComputedStyle(e).borderRadius)), ['5px', '5px', '5px'], 'The marker is a rounded rectangle, never a dot');
            check(await page.evaluate(() => { const L = [...document.querySelectorAll('.op-mob > *')]; return L.findIndex(e => e.classList.contains('rx-mob')) > L.findIndex(e => e.classList.contains('op-dm')); }), 'The band comes under the duel of the day');
            equal(await small(page, '.rx-mob .db-bt,.rx-mob .lien'), [], 'Room for a thumb on the gauges and their link');
            await page.click('.jm-l [data-eqsel=Lina]'); await page.waitForSelector('.eq-tab'); equal(await wide(page), 0, 'The team scrolls inside its card');
            await page.click('.op-eqm'); await page.waitForSelector('.eq-tab', { state: 'detached' });

            await page.mouse.move(width / 2, 400); await page.mouse.wheel(0, 600); await page.waitForFunction(() => scrollY > 100); await page.waitForTimeout(400);
            equal(await page.evaluate(() => Math.round(document.querySelector('.mb-hd').getBoundingClientRect().top)), 0, 'The header stays in sight');
            await tab('exp', '.ma-hero'); await page.waitForSelector('[data-cvue]');
            equal(await page.evaluate(() => [scrollY, Math.round(innerHeight - document.querySelector('.mb-tabs').getBoundingClientRect().bottom)]), [0, 0], 'A tab opens at its top, the tabs stay at the bottom');
            check((await page.locator('.ma-hero .big b').innerText()).includes('387'), 'The result of the day'); await shot('exp'); await shot('exp-long');
            await page.click('[data-invdrop]'); await page.waitForSelector('.ma-tir .db-inv-tab'); equal(await wide(page), 0, 'The detail of the waste fits');
            await page.click('[data-invdrop]'); equal(new URL(page.url()).searchParams.get('onglet'), 'exp', 'A reload keeps the tab');
            check(await page.locator('.mb-tabs [data-tab=exp] .pt').count() === 1, 'The tab carries its colour');

            await tab('ctrl', '.db-cqc'); equal(await page.locator('.cq-jm b').allInnerTexts(), ['2/4', '1', '1'], 'Handed in, still to do, without photo');
            equal(await page.locator('.db-cqc').count(), 4, 'One card per control'); await shot('ctrl');
            await page.click('.db-cqc:has(img)'); await page.waitForSelector('.db-cql.mob'); check(await page.locator('.mb-tabs').isHidden(), 'The photo takes the screen'); await shot('photo');
            await page.keyboard.press('Escape'); await page.waitForSelector('.db-cql', { state: 'detached' });

            await tab('tach', '.tj-mob .db-card'); await shot('tach');
            await tab('sem', '.ma-dam td.v'); check((await page.locator('.ma-d b').innerText()).includes('16/11'), 'The week, first day to last');
            equal(await page.locator('.ma-dam tbody tr').first().locator('td').allInnerTexts(), ['8/8', '7/8', '5/8', '·', '·', '·', '·'], 'The tasks day by day, nothing for the days to come'); await shot('sem'); await shot('sem-long');
            await page.click('[data-tel=avant]'); await page.waitForFunction(() => new URLSearchParams(location.search).get('date') === '2026-11-11');
            check(calls.some(c => c === '/exploitation/periode?vue=semaine&date=2026-11-11'), 'One week back');
            await tab('ops', '.op-duel'); check((await page.locator('.ma-d b').innerText()).startsWith('mercredi 11'), 'The date follows from a tab to the other'); check(calls.some(c => c === '/exploitation/jour?date=2026-11-11'), 'And its readings');
            await tab('ctrl', '.db-cqc, .db-card'); check(calls.some(c => c.startsWith('/pwa/tasks?') && c.includes('2026-11-11')), 'The tasks follow too');
            await tab('prim', '.sd-soon-card'); check(await page.locator('.ma-d').isHidden(), 'No date on a page still to come'); await shot('prim');

            await page.click('[data-tel=plus]'); equal(await page.locator('.mbp a[data-plus]').count(), 15, 'The other pages');
            equal(await page.locator('.mbp a[data-plus]').evaluateAll(L => L.filter(a => !a.getAttribute('href').startsWith('/panel/')).length), 0, 'Each one has its address');
            await shot('plus'); await page.keyboard.press('Escape'); check(await page.locator('.mbp').isHidden(), 'Escape closes the sheet');
            // Rounded rectangles only: no pill, no round button.
            equal(await page.evaluate(() => [...document.querySelectorAll('.mb-ic,.mb-tabs i,.pt,.ma-t')].filter(e => { const r = parseFloat(getComputedStyle(e).borderRadius), h = Math.min(e.offsetWidth, e.offsetHeight); return h && (getComputedStyle(e).borderRadius.includes('%') || r >= h / 2); }).length), 0, 'No round shape');
            equal(errors, [], 'No script error'); await context.close();
        }

        // TF Buddy silent: each tab says so and nothing breaks.
        {
            const { context, page, errors } = await open(390, 844, '/pwa?onglet=exp', { answers: {} });
            await page.waitForSelector('.db-err'); await page.click('.mb-tabs [data-tab=sem]'); await page.waitForSelector('.db-err'); await page.click('.mb-tabs [data-tab=ctrl]'); await page.waitForSelector('.db-err');
            await page.click('.mb-tabs [data-tab=ops]'); await page.waitForSelector('.op-duel'); equal(errors, [], 'No script error without answers'); await context.close();
        }
        // Several shops: the name opens the choice.
        {
            const { context, page, errors } = await open(390, 844, '/pwa', { shops: true });
            await page.click('.mb-hd summary'); check(await page.locator('.mb-hd select').isVisible(), 'The choice of the shop'); equal(await wide(page), 0, 'It fits');
            if (process.env.SHOTS) { await page.screenshot({ path: path.join(process.env.SHOTS, 'phone-390-shops.png') }); }
            equal(errors, [], 'No script error'); await context.close();
        }
        // Another page of the dashboard on a phone: a way back and the same tabs.
        {
            const { context, page, errors } = await open(390, 844, '/royalties');
            await page.waitForSelector('.mb-tabs'); equal(await page.locator('.mb-hd h1').innerText(), 'Redevances de franchise', 'Its title');
            equal(await page.locator('.mb-hd a').getAttribute('href'), '/panel/pwa', 'A way back'); equal(await page.locator('.mb-tabs [data-tab=sem]').getAttribute('href'), '/panel/pwa?onglet=sem', 'Each tab is a link'); equal(await wide(page), 0, 'No sideways scroll');
            if (process.env.SHOTS) { await page.screenshot({ path: path.join(process.env.SHOTS, 'phone-390-royalties.png') }); }
            equal(errors, [], 'No script error'); await context.close();
        }
        // The computer keeps its pages: same scripts, no tabs and no header of the phone.
        for (const [url, ready] of [['/statistics/sales', '.op-duel'], ['/tasks/today', '.tj-bande']]) {
            const { context, page, errors } = await open(1920, 1080, url);
            await page.waitForSelector(ready); equal(await page.locator('.mb-tabs,.mb-hd,.mob').count(), 0, `${url}: nothing of the phone`); equal(await wide(page), 0, 'It fits');
            if (process.env.SHOTS) { await page.waitForTimeout(250); await page.screenshot({ path: path.join(process.env.SHOTS, `computer${url.replace(/\//g, '-')}.png`) }); }
            equal(errors, [], `${url}: no script error`); await context.close();
        }
    } finally { await browser.close(); }
    console.log(`PASS shop-phone (${checks} checks)`);
})().catch(e => { console.error(e); process.exit(1); });
