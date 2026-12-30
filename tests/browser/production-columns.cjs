// Production › Ventes et commandes : le choix des colonnes (tests/fixtures/production-needs-panel.php).
// Les réponses de TF Buddy sont des exemples et rien ne sort de cette machine.
// Lancer : node tests/browser/production-columns.cjs   (SHOTS=<dossier> garde les images)
const { chromium } = require('playwright');
const { spawn } = require('node:child_process');
const net = require('node:net');
const path = require('node:path');
const fs = require('node:fs');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..'), shots = process.env.SHOTS || '';
let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const free = () => new Promise(done => { const s = net.createServer().listen(0, '127.0.0.1', () => { const { port } = s.address(); s.close(() => done(port)); }); });
const ready = async port => { for (let i = 0; i < 100; i++) { if (await new Promise(done => { const c = net.connect(port, '127.0.0.1', () => { c.destroy(); done(true); }); c.on('error', () => done(false)); })) { return; } await new Promise(r => setTimeout(r, 50)); } throw new Error('Pas de serveur sur ' + port); };
const cells = (page, selector) => page.$$eval(selector, list => list.map(c => c.textContent.trim()));
/** Le tableau de la page lue ; sa lecture passe par TF Buddy, jour par jour. */
const table = page => page.waitForSelector('table.rpt-prod tfoot', { timeout: 60000 });
const heads = page => cells(page, 'table.rpt-prod thead th');

(async () => {
    const port = await free();
    const server = spawn('php', ['-S', '127.0.0.1:' + port, 'tests/fixtures/production-needs-panel.php'],
        { cwd: root, stdio: ['ignore', 'pipe', 'pipe'], env: { ...process.env, NEEDS_RUN: Math.random().toString(36).slice(2) + Date.now() } });
    const browser = await chromium.launch();
    try {
        await ready(port);
        if (shots) { fs.mkdirSync(shots, { recursive: true }); }
        for (const [width, height, name] of [[1920, 1080, 'large'], [1280, 900, 'etroit']]) {
            const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: shots ? 2 : 1 });
            const broken = [];
            page.on('pageerror', e => broken.push(e.message));
            await page.goto('http://127.0.0.1:' + port + '/', { waitUntil: 'domcontentloaded' });
            await table(page);

            // 1. Ce qui s'est vendu : toutes les colonnes sont là, et la liste en tient une par colonne.
            const tout = await heads(page);
            equal(tout, ['Produit', 'Vendu', 'Dont commandes', 'Jeté', '%', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'], name + ' : le tableau entier');
            check(await page.$('.dcol-pop') === null, name + ' : la liste s’ouvre fermée');
            await page.click('[data-dcol-dd]');
            await page.waitForSelector('.dcol-pop');
            equal(await cells(page, '.dcol-pop .dcol-cb'), ['Vendu', 'Dont commandes', 'Jeté', 'Part jetée', 'Les sept jours'], name + ' : une case par colonne');
            equal(await page.$eval('[data-dcol-dd] .v', e => e.textContent), '5 sur 5', name + ' : le bouton les compte');

            // 2. Les sept jours s'en vont d'un coup ; chaque ligne garde le compte de l'en-tête.
            await page.uncheck('[data-dcol="jours"]');
            await page.waitForFunction(() => document.querySelectorAll('table.rpt-prod thead th').length === 5);
            equal(await heads(page), ['Produit', 'Vendu', 'Dont commandes', 'Jeté', '%'], name + ' : sans les sept jours');
            equal(await page.$$eval('table.rpt-prod tbody tr:not(.rpt-fam)', rs => [...new Set(rs.map(r => r.children.length))]), [5], name + ' : chaque ligne suit');
            equal(await page.$eval('tr.rpt-fam th', e => e.getAttribute('colspan')), '5', name + ' : la famille tient toute la largeur');
            check(await page.$('.dcol-pop') !== null, name + ' : la liste reste ouverte pendant qu’on coche');
            if (shots) { await page.screenshot({ path: path.join(shots, `prod-vendu-${name}.png`) }); }

            // 3. Le trait qui sépare les blocs suit les colonnes cochées.
            await page.uncheck('[data-dcol="jete"]');
            await page.waitForFunction(() => document.querySelectorAll('table.rpt-prod thead th').length === 4);
            equal(await page.$$eval('table.rpt-prod thead th', t => t.filter(x => x.classList.contains('rpt-deb')).map(x => x.textContent.trim())),
              ['Vendu', '%'], name + ' : le trait passe sur la première colonne encore cochée');

            // 4. Tout décocher ne laisse que le produit ; tout cocher remet le tableau entier.
            await page.click('[data-dcol-tout="0"]');
            await page.waitForFunction(() => document.querySelectorAll('table.rpt-prod thead th').length === 1);
            equal(await heads(page), ['Produit'], name + ' : tout décocher ne laisse que le nom');
            await page.click('[data-dcol-tout="1"]');
            await page.waitForFunction(n => document.querySelectorAll('table.rpt-prod thead th').length === n, tout.length);

            // 5. Échap referme la liste, et le choix tient au rechargement.
            await page.uncheck('[data-dcol="pct"]');
            await page.waitForFunction(() => document.querySelectorAll('table.rpt-prod thead th').length === 11);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('.dcol-pop') === null);
            await page.reload({ waitUntil: 'domcontentloaded' });
            await table(page);
            equal(await heads(page), tout.filter(h => h !== '%'), name + ' : le choix tient au rechargement');

            // 6. À prévoir a ses propres colonnes et son propre choix.
            await page.click('[data-act="vue"][data-v="prevoir"]');
            await table(page);
            const futur = await heads(page);
            equal(futur.slice(-3), ['Comptoir', 'Commandé', 'Total'], name + ' : les trois colonnes d’À prévoir');
            await page.click('[data-dcol-dd]');
            await page.waitForSelector('.dcol-pop');
            equal(await cells(page, '.dcol-pop .dcol-cb'), ['Le détail des jours', 'Comptoir', 'Commandé', 'Total'], name + ' : la liste d’À prévoir');
            await page.uncheck('[data-dcol="jours"]');
            await page.waitForFunction(() => document.querySelectorAll('table.rpt-prod thead th').length === 4);
            equal(await heads(page), ['Produit', 'Comptoir', 'Commandé', 'Total'], name + ' : sans le détail des jours');
            if (shots) { await page.screenshot({ path: path.join(shots, `prod-prevoir-${name}.png`) }); }
            // Un clic dehors referme la liste, et Ce qui s'est vendu a gardé son propre choix.
            await page.click('h1, .rpt-tuiles, body');
            await page.waitForFunction(() => document.querySelector('.dcol-pop') === null);
            check(true, name + ' : un clic dehors referme la liste');
            await page.click('[data-act="vue"][data-v="vendu"]');
            await table(page);
            equal(await heads(page), tout.filter(h => h !== '%'), name + ' : chaque page garde son choix');

            equal(broken, [], name + ' : aucune erreur dans la page');
            await page.close();
        }
        console.log(`PASS: production colonnes (${checks} checks)`);
    } finally {
        await browser.close();
        server.kill();
    }
})().catch(e => { console.error('FAIL:', e.message); process.exit(1); });
