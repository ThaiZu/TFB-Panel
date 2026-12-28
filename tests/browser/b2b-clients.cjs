// Clients B2B, on a computer and on a phone, with the page's own scripts and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/b2b-clients.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const months = Array.from({ length: 13 }, (_, i) => new Date(Date.UTC(2025, 11 + i, 1)).toISOString().slice(0, 7));
const company = (id, nom, more) => ({ id, nom, tva: 'BE0413638187', ville: 'Gosselies', email: 1, tel: 1, score: null, type: null, mode: null, n12: 0, ca12: 0, origine: 'commandes', mois: null, avant: null, dernier: null, cycle: null, recurrence: null,
    depuis: null, differe: true, credit: null, manques: [], cherche: nom.toLowerCase(), ...more });
const series = values => Object.fromEntries(values.map((v, i) => [months[i], v]).filter(x => x[1]));
const LIST = { shop: 3, source: 'panel', facturesLues: true, mois: months, compte: null, alertes: [], total: 5, entreprises: [
    company(1, 'Verrerie <b>', { n12: 98, ca12: 18254, origine: 'factures', dernier: '2026-12-20', avant: 15000, cycle: 3, mois: series([900, 1500, 1320, 1800, 1610, 1240, 1900, 480, 700, 2100, 1750, 1980, 974]) }),
    company(2, 'Cabinet', { n12: 3, ca12: 500, score: 'A', type: 'corporate', dernier: '2026-11-02' }),
    company(3, 'Garage', { n12: 40, ca12: 900, dernier: '2026-12-01', manques: ['email'] }),
    company(4, 'Ancien client', { manques: ['tva'] }),
    company(5, 'Hôtel', { n12: 2, ca12: 300, dernier: '2026-10-01', credit: { limite: 1000, utilise: 950, pct: 95, alerte: 'attention' } }),
] };
const record = (id, more) => ({ shop: 3, id, b2b: true, manques: [], client: { id, nom: ['', 'Verrerie <b>', 'Cabinet', 'Garage', 'Ancien client', 'Hôtel'][id], tax_number: 'BE0413638187', city: 'Gosselies' }, profil: {}, releve: { ca: null, n: null }, credit: null, commandes: [], moisCommandes: null,
    impayes: null, ...more });
const RECORDS = {
    1: record(1, { impayes: { resume: { n: 3, montant: 600, echu: { n: 1, montant: 100 }, aEchoir: { n: 2, montant: 500 } }, factures: [
        { id: 1, numero: 'F1', date: '2026-10-01', echeance: '2026-11-01', montant: 100, retard: 57 }, { id: 2, numero: 'F2', date: '2026-12-01', echeance: '2027-01-15', montant: 200, retard: 0 }, { id: 3, numero: 'F3', date: '2026-12-02', echeance: null, montant: 300, retard: 0 }] } }),
    2: record(2, { moisCommandes: series([0, 0, 0, 0, 200, 0, 0, 0, 0, 0, 0, 300]) }), 3: record(3), 4: record(4), 5: record(5) };
const NEEDS = { petitdej: 'Petit-déjeuner', lunch: 'Lunch', plateaux: 'Plateaux', pain: 'Pain', desserts: 'Desserts', boissons: 'Boissons' };
const PROFILE = { client: 1, jours: 90, aLire: 0, besoins: NEEDS, entreprises: 12, places: { frequence: [92, 54], panier: [83, 54], gamme: [67, 60] },
    achats: { jours: 24, dernier: '2026-12-20', depuis: 8, tickets: 26, panier: 186.4, panierMoyen: 92.1, parts: { petitdej: 41, lunch: 34, plateaux: 0, pain: 19, desserts: 6, boissons: 0, autre: 0 },
        partsMoyennes: { petitdej: 26, lunch: 29, plateaux: 18, pain: 11, desserts: 9, boissons: 7 }, parJour: [6, 5, 4, 5, 6, 0, 0], canaux: { comptoir: 7, commande: 17, webshop: 2 }, euros: true,
        produits: [['Mini viennoiseries', 1420], ['Sandwich garni', 1180], ['Pain de campagne tranché', 640], ['Croissant', 410], ['Quiche lorraine', 290], ['Tarte au riz', 212]].map(([nom, v]) => ({ nom, v })) } };
const UNPAID = { ok: true, tous: true, clients: [{ id: 1, nom: 'Verrerie', resume: { n: 3, montant: 600, echu: { n: 1, montant: 100 }, aEchoir: { n: 2, montant: 500 } } }] };
const json = v => JSON.stringify(v).replace(/</g, '\\u003c');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, "url('/fonts/$1')")}
${read('css/app.css')}${read('css/franchise-ui/ui.css')}${read('css/franchise-ui/dashboard-shell.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><div id="sidebar"><div class="sidebar-wrapper"><div class="sidebar-menu">Menu</div></div></div><div id="main"><div id="main-content"><div id="sd"></div></div></div><script>if(innerWidth>1199)document.getElementById('sidebar').classList.add('active')</script><script>
const LIST=${json(LIST)},RECORDS=${json(RECORDS)},PROFILE=${json(PROFILE)};window.UNPAID=${json(UNPAID)};window.left=[59,28];window.calls=[];
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,entetes:async()=>({}),adresses:{},fetch:async url=>{const u=new URL(url,'https://panel.test'),p=u.pathname,id=+u.searchParams.get('id');window.calls.push(p+u.search);
 const a=p.endsWith('/entreprises')?LIST:p.endsWith('/fiche')?RECORDS[id]:p.endsWith('/impayes-clients')?window.UNPAID:p.endsWith('/profil')?(window.left.length?{client:id,jours:90,aLire:window.left.shift()}:id===1?PROFILE:{client:id,jours:90,aLire:0,achats:null}):p.endsWith('/bureaux')?{ok:true,data:{bureaux:[]}}:null;
 return a?{ok:true,status:200,json:async()=>structuredClone(a)}:{ok:false,status:502,json:async()=>({error:'TF Buddy ne répond pas'})};}};
</script><script>${read('js/shop-dashboard/radar.js')}</script><script>${read('js/shop-dashboard/offices.js')}</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, viewport, height] of [['computer', 1920, 1080], ['narrow', 1100, 900], ['phone', 390, 844]]) {
            const context = await browser.newContext({ viewport: { width: viewport, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 });
            await context.route('**/*', r => /\/fonts\//.test(r.request().url()) ? r.fulfill({ path: path.join(root, 'fonts/franchise-ui', path.basename(new URL(r.request().url()).pathname)) }) : r.fulfill({ contentType: 'text/html', body: html }));
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            const open = async before => {
                await page.goto('https://panel.test/');
                if (before) await page.evaluate(before);
                await page.evaluate(() => { document.getElementById('sd').append(window.DashClients.racine(3, { apiBase: '', onglet: 'b2b', titre: false, aller() {} })); });
                await page.waitForSelector('tr[data-id="1"]');
            };
            const ids = () => page.locator('tr[data-id]').evaluateAll(rows => rows.map(r => +r.dataset.id));
            const shot = async part => { if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `b2b-${name}-${part}.png`), fullPage: true }); };
            const sw = page.locator('[data-act=e-actifs][role=switch]'), row = id => page.locator(`tr[data-id="${id}"]`), reading = page.locator('[data-cb-lu]');

            // The active clients first, by revenue; the others one click away.
            await open(); await page.waitForFunction(() => document.querySelector('tr[data-id="1"] .pcl-ko'));
            equal(await sw.getAttribute('aria-checked'), 'true', 'On by default');
            equal(await ids(), [1, 3, 2, 5], 'Active clients, the highest revenue first');
            check(/18\s254\s€/.test(await row(1).innerText()), 'The invoiced revenue');
            check(/100\s€/.test(await row(1).locator('.pcl-ko').innerText()), 'What is overdue');
            check(await page.locator('table.pcl-ent b b').count() === 0, 'Names are escaped');
            check(await page.evaluate(() => document.querySelector('tr[data-id="1"] .pcl-ko').getBoundingClientRect().right <= innerWidth), 'The overdue amount is on the screen');
            await shot('liste');
            await sw.click(); equal(await ids().then(l => l.length), 5, 'Everyone'); equal(await sw.getAttribute('aria-checked'), 'false', 'Off');
            check(await sw.evaluate(b => b === document.activeElement), 'The switch keeps the keyboard');
            await page.locator('[data-act=e-raz]').first().click(); equal(await ids().then(l => l.length), 4, 'The reset brings the default back');
            await page.fill('#pcl-eq', 'ancien'); await page.locator('.pcl-vide [data-act=e-actifs]').click(); equal(await ids(), [4], 'An inactive client is found from the search');
            await page.locator('[data-act=e-raz]').first().click();

            // One click: a large drawer over the list, with every figure of the client.
            const drawer = page.locator('.pcl-tir-e'), width = async () => (await drawer.boundingBox()).width, body = page.locator('.pcl-tir-corps');
            const asked = () => page.evaluate(() => window.calls.filter(c => c.includes('/profil')).length);
            check(await drawer.count() === 0 && await asked() === 0, 'Closed, and no ticket read before');
            await row(1).click(); await page.waitForSelector('.pcl-e-radar'); await page.waitForTimeout(250);
            check(await width() >= Math.min(1280, viewport * 0.94) - 1, 'A large drawer: ' + await width());
            if (name === 'computer') { await page.setViewportSize({ width: 1366, height: 768 }); const [m, t] = await Promise.all(['.sidebar-wrapper', '.pcl-tir-e'].map(s => page.locator(s).boundingBox())); check(t.x >= m.x + m.width - 1 && t.width > 1000, 'On a laptop the menu does not cover the drawer'); await page.setViewportSize({ width: viewport, height }); }
            check(await page.locator('#pcl-e-x').evaluate(b => b === document.activeElement), 'The keyboard enters the drawer');
            const tiles = Object.fromEntries((await page.locator('#pcl-sec-chiffres .pcl-tuiles > *').evaluateAll(T => T.map(t => [...t.children].map(x => x.textContent.replace(/\s/g, ' '))))).map(([k, v, s]) => [k, [v, s]]));
            equal(tiles, { 'CA 12M': ['18 254 €', '+22 % sur un an'], 'Part du CA B2B': ['91,5 %', 'n° 1 sur 4'], 'Cycle d’achat': ['~ 3 j', tiles['Cycle d’achat'][1]], 'Échu': ['100 €', 'sur 600 € impayés'] }, 'Four figures first');
            check(/^dernier il y a /.test(tiles['Cycle d’achat'][1]), 'The last invoice');
            equal((await page.locator('.pcl-e-ca .pcl-e-det > div').allInnerTexts()).map(t => t.replace(/\s+/g, ' ')), ['CA moyen par mois 1 521 €', 'Meilleur mois 2 100 € septembre 2026', 'Factures 12M 98', 'Facture moyenne 186,27 €', 'Dernière facture 20/12/2026'], 'The others next to the line');
            check(!/aucune|Aucun bureau/i.test(await page.locator('.pcl-tir-corps').innerText()), 'No empty block');
            const boxes = await page.locator('#pcl-sec-chiffres .pcl-tuiles > *').evaluateAll(T => T.map(t => { const b = t.getBoundingClientRect(); return Math.round(b.width) + 'x' + Math.round(b.height); }));
            equal(new Set(boxes).size, 1, 'Equal tiles');
            await shot('drawer');
            if (process.env.SHOTS) { const h = await body.evaluate(b => b.scrollHeight - b.clientHeight); await page.setViewportSize({ width: viewport, height: height + h }); await shot('drawer-full'); await page.setViewportSize({ width: viewport, height }); }

            // The revenue month by month.
            equal(new Set((await page.locator('.pcl-cb polyline').evaluateAll(P => P.map(p => p.getAttribute('points')))).join(' ').split(' ')).size, 13, 'Thirteen months');
            check(/^décembre 2026 \(en cours\) · 974\s€$/.test(await reading.innerText()), 'The current month: ' + await reading.innerText());
            await page.locator('.pcl-cb-g').hover({ position: { x: 1, y: 40 } }); check(/^décembre 2025 · 900\s€$/.test(await reading.innerText()), 'Hover');
            await page.locator('.pcl-cb-g').focus(); await page.keyboard.press('ArrowRight'); check(/^janvier 2026 · 1\s500\s€$/.test(await reading.innerText()), 'Arrows');
            check(/janvier 2026/.test(await page.locator('.pcl-cb-g').getAttribute('aria-valuetext')), 'Said to a screen reader');

            check(await page.locator('.pcl-cb-t').evaluate(t => t.getBoundingClientRect().left >= document.querySelector('.pcl-cb-g').getBoundingClientRect().left - 1), 'The amount stays in the frame');

            // The shell draws every svg as an icon: the words of a chart must not get its outline.
            equal(await page.locator('.pcl-tir-e svg text').evaluateAll(L => [...new Set(L.map(t => getComputedStyle(t).stroke))]), ['none'], 'The words of the radars have no outline');

            // What they buy and how often, next to the other companies.
            equal(await asked(), 3, 'Ninety days in three requests');
            check(/Petit-déjeuner 41 %/.test(await page.locator('#pcl-sec-achats .fd-radar').textContent()), 'The needs, with their share of the amount');
            check(/Lunch 34, moyenne 29/.test(await page.locator('#pcl-sec-achats .fd-radar').getAttribute('aria-label')), 'The figures of the radar in words');
            equal(await page.locator('#pcl-sec-achats .pcl-hbs > div').count(), 6, 'The products');
            equal((await page.locator('.pcl-prop > div').allInnerTexts()).map(t => t.replace(/\s+/g, ' ')), ['Plateaux 18 %', 'Boissons 7 %'], 'What the other companies buy and this one does not');
            equal(await page.locator('#pcl-sec-habitudes .fd-radar').getAttribute('aria-label'), 'CA 100, moyenne 63 ; Fréquence 92, moyenne 54 ; Commande moyenne 83, moyenne 54 ; Gamme 67, moyenne 60 ; Paiement 25, moyenne 81', 'Its place among the companies');
            check(!/Goûter|Anti-gaspi|Récence/.test(await body.innerText()), 'Nothing of the private clients');
            check(/1 à échoir · 200,00/.test(await page.locator('.pcl-imp-res').innerText()) && /1 sans échéance · 300,00/.test(await page.locator('.pcl-imp-res').innerText()), 'Without due date is not « à échoir »');
            check(await page.locator('.pcl-e-radar text').evaluateAll(T => T.every(t => { const b = t.getBoundingClientRect(), c = document.querySelector('.pcl-tir-corps').getBoundingClientRect(); return b.left >= c.left && b.right <= c.right; })), 'No radar label is cut');
            await page.click('[data-act=e-aller][data-v=habitudes]'); await page.waitForFunction(() => document.querySelector('[data-act=e-aller][data-v=habitudes]').hasAttribute('aria-current'));
            check(await page.evaluate(() => document.activeElement.id === 'pcl-sec-habitudes'), 'The section takes the focus');
            check(await body.evaluate(b => b.scrollWidth <= b.clientWidth), 'No sideways scroll in the drawer');

            // From one client to the next without closing.
            await page.click('#pcl-e-pas1'); await page.waitForFunction(() => /Garage/.test(document.querySelector('.pcl-tir-nom').textContent) && /ne donne pas toutes/.test(document.querySelector('.pcl-tir-corps').textContent)); checks++;
            equal(await body.evaluate(b => b.scrollTop), 0, 'The next client from the top');
            await page.click('#pcl-e-pas1'); await page.waitForFunction(() => /Aucun ticket/.test(document.querySelector('#pcl-sec-achats')?.textContent || '')); checks++;
            check(/décembre 2026/.test(await reading.innerText()), 'Orders draw the line of a client without invoice');
            await page.keyboard.press('Escape'); equal(await drawer.count(), 0, 'Escape closes');
            check(await page.evaluate(() => document.activeElement.id === 'pcl-l2'), 'The keyboard is back on the line of the client');
            await page.keyboard.press('Enter'); equal(await drawer.count(), 1, 'Enter opens'); await page.keyboard.press('Shift+Tab'); await page.keyboard.press('Shift+Tab'); await page.keyboard.press('Shift+Tab');
            check(await page.evaluate(() => !!document.activeElement.closest('.pcl-tir-e')), 'Tab stays in the drawer'); await page.keyboard.press('Escape');
            await row(1).click(); await page.waitForSelector('.pcl-e-radar'); equal(await asked(), 5, 'Not read again');
            await page.click('#pcl-e-x'); equal(await drawer.count(), 0, 'The cross closes');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No sideways scroll');

            // Without the invoices the revenue is not known: nobody is hidden, and it is said.
            await open(() => { LIST.facturesLues = false; window.UNPAID = null; }); await page.waitForFunction(() => /non lu/.test(document.querySelector('tr[data-id="1"]').textContent));
            equal(await ids().then(l => l.length), 5, 'Nobody is hidden'); check(await sw.isDisabled(), 'The switch waits for the invoices');
            check(/Factures non lues/.test(await page.locator('#sd').innerText()), 'It is said');
            equal(errors, [], 'No script error');
            await context.close();
        }
    } finally { await browser.close(); }
    console.log(`PASS: ${checks} checks`);
})().catch(error => { console.error('FAIL:', error.message); process.exit(1); });
