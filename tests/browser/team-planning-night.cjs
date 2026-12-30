// Team, tab « Planning », day view: a shift that crosses midnight. It belongs to the day it starts, keeps its clock
// hours, and the night of the day before is shown as a report without being counted. Its answers are fixtures.
// Run: node tests/browser/team-planning-night.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const JOUR = '2026-12-30', VEILLE = '2026-12-29';
const person = (id, nom, taux, poste) => ({ id, nom, taux, postes: [{ id: 10 * id, nom: poste, secteur: null }], secteurs: [], fonctions: [], actif: true, contrat: null, statut: null, franchise: false });
const people = [person(7, 'Nina Fournil', 20, 'Production Boulangerie'), person(8, 'Bernadette Lalle', 18, 'Vente')];
const planning = du => ({ shop: 3, du, au: du, aujourdhui: JOUR, maintenant: '10:00', secteurs: [], objectif: { source: null, motif: null },
    budget: { cible: 17, rouge: 20, noir: 22 }, durees: { min: 4, max: 8 }, etp: {}, options: {}, taches: null, nonLus: [], equipeSecours: null,
    ouvertures: { 3: [360, 1125] }, suites: {}, rechutes: {}, employes: people,
    jours: [{ date: du, objectif: null, ca: null, caSource: null, lu: true, absences: [],
        // Nina commence à 22:00 et finit à 06:00 : huit heures sur ce jour-ci.
        services: [{ id: 1, employe: 7, de: '22:00', a: '06:00', lendemain: true, fin: 1800 }, { id: 2, employe: 8, de: '09:00', a: '17:00', lendemain: false, fin: 1020 }],
        // La veille, quelqu'un d'autre a fait la nuit : elle déborde sur ce jour sans lui appartenir.
        reports: [{ employe: 8, de: -120, a: '07:00', fin: 420, source: VEILLE }] }] });
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/franchise-ui/dashboard-shell.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;padding:24px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><main><div id="sd"></div></main>
<script>window.DashTfb={host:document.getElementById('sd'),entetes:async()=>({}),oublier(){},adresses:{primes:'#',absences:'#',roulements:'#'},fetch:(u,o)=>fetch(u,o)};</script>
<script src="/panel/assets/js/shop-dashboard/document.js"></script><script src="/panel/assets/js/shop-dashboard/attendance.js"></script><script src="/panel/assets/js/shop-dashboard/team.js"></script>
<script>document.getElementById('sd').append(window.DashEquipe.racine(3,{apiBase:'/api',onglet:'planning'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const plain = s => s.replace(/[\s\u202f\u00a0]+/g, ' ').trim();

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [width, height] of [[1920, 1080], [1280, 900]]) {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000); page.on('pageerror', e => errors.push(e.message));
            await page.clock.setFixedTime(new Date(JOUR + 'T10:00:00'));
            await context.route('**/*', route => {
                const u = new URL(route.request().url()), p = u.pathname;
                if (p.startsWith('/panel/assets/')) { const f = path.join(root, p.slice(14)); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (!p.startsWith('/api/')) { return route.fulfill({ contentType: 'text/html', body: html }); }
                return p.endsWith('/equipe/planning') ? route.fulfill({ json: planning(u.searchParams.get('du')) }) : route.fulfill({ status: 502, json: { error: 'fixture' } });
            });
            await page.goto('https://panel.test/');
            await page.locator('[data-eqp-vue="jour"]').click();
            await page.waitForSelector('.eqp-pg-defil .eqp-bar');
            if (process.env.SHOTS) { await page.waitForTimeout(200); await page.screenshot({ path: path.join(process.env.SHOTS, `night-${width}.png`), fullPage: true }); }

            // La nuit garde ses heures d'horloge et sa durée.
            const nuit = page.locator('[data-eqp-bar="1"]');
            equal(await nuit.getAttribute('title'), '22:00–06:00', 'La nuit est titrée en heures d’horloge');
            check(plain(await nuit.innerText()).includes('22:00–06:00'), 'Ses heures sont écrites sur la barre');
            check(/\b8 h\b/.test(plain(await nuit.innerText())), 'Elle dure huit heures : ' + plain(await nuit.innerText()));
            check(await nuit.evaluate(e => e.getBoundingClientRect().width > 20), 'Sa barre a une largeur, pas une largeur négative');

            // Le total du jour compte ces huit heures, et pas le report.
            const meta = plain(await page.locator('#sd').innerText());
            check(/16 h planifi/.test(meta), 'Le jour compte 8 h de nuit plus 8 h de comptoir');

            // Le report de la veille est là, gris, et ne s'ouvre pas.
            const rep = page.locator('.eqp-bar.rep');
            equal(await rep.count(), 1, 'Un report, celui de la veille');
            check((await rep.getAttribute('title')).includes('la veille'), 'Le report dit d’où il vient : ' + await rep.getAttribute('title'));
            check((await rep.getAttribute('title')).startsWith('22:00–07:00'), 'Le report garde ses heures d’horloge');
            equal(await rep.getAttribute('data-eqp-bar'), null, 'Le report ne s’ouvre pas');

            // Quelqu'un au comptoir par le report : le comptoir n'est pas dit vide à cette heure-là.
            const alertes = plain(await page.locator('#sd').innerText());
            check(!/Comptoir vide de 6 h/.test(alertes), 'Le comptoir n’est pas dit vide quand le report de la veille le tient');
            check(/Comptoir vide de 7 h à 9 h/.test(alertes), 'Il est dit vide à partir de la fin du report : ' + (/Comptoir vide[^·\n]*/.exec(alertes) || [''])[0]);

            // L'axe va de 22 h à 06 h, sans heure impossible.
            const axe = await page.locator('.eqp-axe .eqp-t').allInnerTexts();
            equal([axe[0], axe[axe.length - 1]], ['22', '06'], 'L’axe va de 22 h à 06 h : ' + axe.join(' '));
            check(!axe.includes('24'), 'L’axe repasse par 00 à minuit, jamais par 24 : ' + axe.join(' '));
            check(!(await page.locator('.eqp-pg-defil').innerText()).includes('30:00'), 'Aucune heure au-delà de minuit n’est écrite telle quelle');

            equal(errors, [], 'Aucune erreur de page');
            await context.close();
        }
        process.stdout.write(`Team planning night: ${checks} checks passed\n`);
    } finally { await browser.close(); }
})();
