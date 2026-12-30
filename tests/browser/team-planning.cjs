// Team, tab « Planning », week: the cost of each shift, the subtotal of each section, the order by section or by person, and the printed planning. Its answers are fixtures.
// Run: node tests/browser/team-planning.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const MONDAY = '2026-12-28', TODAY = '2026-12-30';
const plus = (s, n) => { const d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
const person = (id, nom, taux, postes, more = {}) => ({ id, nom, taux, postes: postes.map((n, i) => ({ id: 10 * id + i, nom: n, secteur: null })), secteurs: [], fonctions: [], actif: true, contrat: null, statut: null, franchise: false, ...more });
const people = [person(1, 'Alain Roux', 25, ['Nettoyage']), person(2, 'Andrew <Verne>', 30, ['Production Patisserie']), person(3, 'Aurélie Poupaert', 22, ['Vente']), person(4, 'Bernadette Lalle', 18.75, ['Vente']),
    person(5, 'Chloé Alexandre', 42, ['Production Traiteur', 'Vente']), person(6, 'Denis Patron', null, ['Vente'], { franchise: true }), person(7, 'Emma Nouvelle', null, ['Production Traiteur']), person(8, 'Zoé Sansposte', 20, [])];
const shifts = { 0: [[1, '10:00', '18:00'], [4, '06:00', '11:00'], [5, '06:00', '14:00']], 1: [[1, '10:00', '18:00'], [5, '06:00', '13:30'], [7, '08:00', '12:00'], [2, '08:00', '16:00']], 2: [[3, '10:30', '13:15'], [3, '13:30', '18:30'], [6, '07:00', '12:00']] };
// Andrew is on paid leave on Tuesday: 8 h at 30 € stay in the cost.
const planning = (du, n) => { let id = 100; return { shop: 3, du, au: plus(du, n - 1), aujourdhui: TODAY, maintenant: '10:00', secteurs: [], objectif: { source: null, motif: null }, budget: { cible: 17, rouge: 20, noir: 22 }, durees: { min: 4, max: 8 }, etp: {}, options: {}, taches: null,
    nonLus: [], equipeSecours: null, ouvertures: { 1: [360, 1110], 2: [360, 1110], 3: [360, 1125] }, suites: {}, rechutes: {}, employes: people,
    jours: Array.from({ length: n }, (_, i) => { const date = plus(du, i), k = (Date.parse(date) - Date.parse(MONDAY)) / 864e5; return { date, objectif: null, ca: k >= 0 && k < 3 ? [3300, 3500, 900][k] : null, caSource: 'reel', lu: true,
        services: (shifts[k] || []).map(([employe, de, a]) => ({ id: employe === 2 ? 99 : id++, employe, de, a })), absences: k === 1 ? [{ id: 9, service: 99, employe: 2, du: date, au: date, motif: 'cp', payee: true, jour: 1, de: '08:00', a: '16:00' }] : [] }; }) }; };
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/franchise-ui/dashboard-shell.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;padding:24px;background:#faf7f2}@media(max-width:700px){body{padding:12px}}</style><body class="fb-shell pdb fb-ui"><main><div id="sd"></div></main>
<script>window.DashTfb={host:document.getElementById('sd'),entetes:async()=>({}),oublier(){},adresses:{primes:'#',absences:'#',roulements:'#'},fetch:(u,o)=>fetch(u,o)};</script>
<script src="/panel/assets/js/shop-dashboard/document.js"></script><script src="/panel/assets/js/shop-dashboard/attendance.js"></script><script src="/panel/assets/js/shop-dashboard/team.js"></script>
<script>document.getElementById('sd').append(window.DashEquipe.racine(3,{apiBase:'/api',onglet:'planning'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const plain = s => s.replace(/[\s\u202f\u00a0]+/g, ' ').trim();
const euros = s => { const m = /([\d ]+) €/.exec(plain(s)); return m ? +m[1].replace(/ /g, '') : 0; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [width, height] of [[1920, 1080], [1440, 900], [1280, 900], [390, 844]]) {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), page = await context.newPage(), errors = [], printed = []; let refuse = false;
            page.setDefaultTimeout(5000); page.on('pageerror', e => errors.push(e.message));
            await page.clock.setFixedTime(new Date(TODAY + 'T10:00:00'));
            await context.route('**/*', route => {
                const u = new URL(route.request().url()), p = u.pathname;
                if (p.startsWith('/panel/assets/')) { const f = path.join(root, p.slice(14)); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (!p.startsWith('/api/')) { return route.fulfill({ contentType: 'text/html', body: html }); }
                // The Panel sends the printed planning as a page (dmSortie), not as a PDF file.
                if (p.endsWith('/equipe/planning/pdf')) { printed.push(u.search); return refuse ? route.fulfill({ status: 422, json: { error: 'une date à un an au plus' } }) : route.fulfill({ contentType: 'text/html; charset=utf-8', body: '<!doctype html><title>Planning</title><h1>Planning de l’équipe</h1>' }); }
                return p.endsWith('/equipe/planning') ? route.fulfill({ json: planning(u.searchParams.get('du'), +u.searchParams.get('jours')) }) : route.fulfill({ status: 502, json: { error: 'fixture' } });
            });
            await page.goto('https://panel.test/'); await page.waitForSelector('section.eqp-sem tbody .eqp-sv');
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(200); await page.screenshot({ path: path.join(process.env.SHOTS, `planning-${width}-${name}.png`), fullPage: true }); } };
            await shot('section');
            const cells = async sel => (await page.locator(sel).evaluateAll(L => L.map(tr => [...tr.children].map(td => td.innerText)))).map(r => r.map(plain));
            const names = () => page.locator('section.eqp-sem tbody .eqp-fp-lien').allInnerTexts();

            // The cost of each shift; the owner has none, an unknown rate is not zero.
            const cost = async id => (await page.locator(`section.eqp-sem td[data-emp="${id}"] .eqp-sv-e`).allInnerTexts()).map(plain);
            equal([await cost(1), await cost(3), await cost(4), await cost(5), await cost(2)], [['200 €', '200 €'], ['61 €', '110 €'], ['94 €'], ['336 €', '315 €'], ['240 €']], 'Hours x rate, on each shift');
            equal([await cost(6), await cost(7)], [[], ['—']], 'Nothing for the owner, a dash for an unknown rate');
            check(await page.locator('.eqp-sv-e').evaluateAll(L => L.every(e => { const a = e.getBoundingClientRect(), b = e.closest('.eqp-sv').getBoundingClientRect(); return a.right <= b.right && a.left >= b.left && a.top - b.top < 12 && a.left >= e.previousElementSibling.getBoundingClientRect().right + 4; })), 'On the first line, inside its shift, beside the hours');

            // By section: a subtotal per day and for the week, and they add up to the total of the header.
            const sections = await cells('section.eqp-sem tbody tr.eqp-msec');
            equal(sections.map(r => r[0].toLowerCase()), ['nettoyage', 'production patisserie', 'production traiteur', 'vente', 'sans poste'], 'The sections written on the shifts');
            equal(sections[0].slice(1), ['200 € 8 h', '200 € 8 h', '—', '—', '—', '—', '—', '16 h', '400 €'], 'Cleaning');
            equal(sections[1].slice(1, 3), ['—', '240 € 8 h'], 'A paid absence stays in the cost'); equal(sections[2].slice(-2), ['19,5 h', '651 €'], 'Two jobs: counted once, where the shift says');
            equal(sections[4].slice(-2), ['—', '—'], 'Nobody planned');
            const total = euros(await page.locator('.eqp-pal .eqp-pd-tot').last().innerText());
            check(Math.abs(sections.reduce((t, r) => t + euros(r.at(-1)), 0) - total) <= 2, 'The sections add up to the week');
            equal((await names())[2], 'Chloé Alexandre', 'People under their section');

            // By person: the alphabetical list, without subtotals.
            const sort = name => page.locator('section.eqp-sem thead').getByRole('button', { name, exact: true });
            equal(await sort('Section').getAttribute('aria-pressed'), 'true', 'By section first');
            await sort('Personnel').click(); equal(await page.locator('tr.eqp-msec').count(), 0, 'No section'); equal(await names(), people.map(p => p.nom), 'By name'); equal(await cost(1), ['200 €', '200 €'], 'The costs stay');
            check(await page.evaluate(() => document.activeElement.dataset.eqpSemtri === 'personnel'), 'The focus stays on the choice'); await shot('personnel');
            await page.getByRole('button', { name: 'Semaine suivante' }).click(); await page.waitForFunction(() => /4 au 10/.test(document.querySelector('.eqp-nav').innerText) && document.querySelector('section.eqp-sem tbody'));
            equal(await page.locator('tr.eqp-msec').count(), 0, 'The choice is kept from week to week');
            await sort('Section').click(); equal(await page.locator('tr.eqp-msec').count(), 5, 'Back to the sections, even in an empty week');
            equal(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0, 'No sideways scroll of the page');

            // The printed planning opens in the document viewer (in a new tab on a phone), and a refusal is said in words.
            await page.getByRole('button', { name: 'Imprimer le planning' }).click();
            await page.locator('[data-eqp-pdfpres]').selectOption('departements');
            const open = page.locator('[data-eqp-pdfok]'), phone = width <= 700;
            if (phone) { const [tab] = await Promise.all([context.waitForEvent('page'), open.click()]); await tab.getByRole('heading', { name: 'Planning de l’équipe' }).waitFor(); await tab.close(); }
            else { await open.click(); await page.frameLocator('.doc-cadre').getByRole('heading', { name: 'Planning de l’équipe' }).waitFor(); await shot('print');
                check(await page.getByRole('button', { name: 'Imprimer', exact: true }).isEnabled(), 'The viewer prints it'); await page.keyboard.press('Escape'); equal(await page.locator('.doc-modale').count(), 0, 'Escape closes it'); }
            equal(printed[0], '?shop=3&du=2027-01-04&jours=7&presentation=departements', 'The week, the period and the layout asked'); equal(await page.locator('.eqp-pdf .error').count(), 0, 'No error');
            refuse = true; await open.click(); await page.locator(phone ? '.eqp-pdf .error' : '.doc-ko').filter({ hasText: 'une date à un an au plus' }).waitFor(); checks++;
            equal(errors, [], 'No script error'); await context.close();
        }
        console.log(`OK (${checks} checks)`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
