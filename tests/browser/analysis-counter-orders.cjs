// Analyse › Tous les produits : les pièces séparées en Comptoir, Commandes et Pièces (tests/fixtures/analysis-panel.php).
// Les réponses de TF Buddy sont des exemples et rien ne sort de cette machine.
// Lancer : node tests/browser/analysis-counter-orders.cjs   (SHOTS=<dossier> garde les images)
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
/** Les cellules d'une ligne du tableau. */
const cells = (page, selector) => page.$$eval(selector, list => list.map(c => c.textContent.trim()));

(async () => {
    const port = await free();
    const server = spawn('php', ['-S', '127.0.0.1:' + port, 'tests/fixtures/analysis-panel.php'],
        { cwd: root, stdio: ['ignore', 'pipe', 'pipe'], env: { ...process.env, ANALYSIS_RUN: Math.random().toString(36).slice(2) + Date.now() } });
    const browser = await chromium.launch();
    try {
        await ready(port);
        for (const [width, height, name] of [[1920, 1080, 'large'], [1280, 900, 'etroit']]) {
            const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: shots ? 2 : 1 });
            const broken = [];
            page.on('pageerror', e => broken.push(e.message));
            await page.goto('http://127.0.0.1:' + port + '/', { waitUntil: 'domcontentloaded' });
            await page.waitForSelector('table.an-tp tbody tr.tot');

            // 1. Les trois colonnes, dans cet ordre, à la place de la seule colonne des pièces.
            const heads = await cells(page, 'table.an-tp thead th');
            equal(heads.slice(0, 4), ['Famille · catégorie · produit', 'Comptoir', 'Commandes', 'Pièces'], name + ' : les trois colonnes');
            equal(heads.filter(h => h === 'Pièces').length, 1, name + ' : une seule colonne de pièces');

            // 2. Le comptoir et les commandes font les pièces, au total comme sur une ligne.
            const sum = texts => texts.map(t => Number(t.replace(/[^0-9]/g, '')));
            const [, counter, ordered, pieces] = sum(await cells(page, 'table.an-tp tbody tr.tot td'));
            equal(counter + ordered, pieces, name + ' : le total se recompose');
            const family = sum(await cells(page, 'table.an-tp tbody tr.fam:first-of-type td'));
            equal(family[1] + family[2], family[3], name + ' : une famille se recompose');
            check(ordered > 0 && counter > 0, name + ' : les deux colonnes portent des pièces');

            // 3. La liste « Colonnes » : chaque colonne se coche, le tableau suit, et le choix est gardé.
            check(await page.$('.dcol-pop') === null, name + ' : la liste s’ouvre fermée');
            await page.click('[data-dcol-dd]');
            await page.waitForSelector('.dcol-pop');
            equal(await cells(page, '.dcol-pop .dcol-cb'),
              ['Comptoir', 'Commandes', 'Pièces', 'CA TTC', 'CA HT', 'Prix moyen', 'Coût matière', 'Food cost', 'Marge brute', 'Part du CA', 'Évolution'],
              name + ' : une case par colonne');
            check(!heads.includes('Prix moyen') && !heads.includes('Coût matière'), name + ' : prix moyen et coût matière sont hors du tableau');
            equal(await page.$$eval('.dcol-pop input', l => l.filter(i => !i.checked).map(i => i.dataset.dcol)), ['prix', 'cout'], name + ' : elles seules sont décochées');
            await page.check('[data-dcol="prix"]');
            await page.check('[data-dcol="cout"]');
            await page.waitForFunction(n => document.querySelectorAll('table.an-tp thead th').length === n, heads.length + 2);
            const avec = await cells(page, 'table.an-tp thead th');
            const lignes = await page.$$eval('table.an-tp tbody tr', rs => [...new Set(rs.map(r => r.children.length))]);
            equal(lignes, [avec.length], name + ' : chaque ligne a le compte de l’en-tête');
            check(await page.$('.dcol-pop') !== null, name + ' : la liste reste ouverte pendant qu’on coche');
            // Une colonne de toujours s'enlève aussi : CA HT.
            await page.uncheck('[data-dcol="ht"]');
            await page.waitForFunction(() => !/CA HT/.test(document.querySelector('table.an-tp thead').textContent));
            equal(await page.$eval('[data-dcol-dd] .v', e => e.textContent), '10 sur 11', name + ' : le bouton compte les colonnes');
            await page.check('[data-dcol="ht"]');
            await page.waitForFunction(n => document.querySelectorAll('table.an-tp thead th').length === n, heads.length + 2);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('.dcol-pop') === null);
            await page.reload({ waitUntil: 'domcontentloaded' });
            await page.waitForSelector('table.an-tp tbody tr.tot');
            equal(await cells(page, 'table.an-tp thead th'), avec, name + ' : le choix tient au rechargement');
            await page.click('[data-dcol-dd]');
            await page.waitForSelector('.dcol-pop');
            await page.click('[data-dcol-tout="0"]');
            await page.waitForFunction(() => document.querySelectorAll('table.an-tp thead th').length === 1);
            equal(await cells(page, 'table.an-tp thead th'), ['Famille · catégorie · produit'], name + ' : tout décocher ne laisse que le nom');
            await page.click('[data-dcol-tout="1"]');
            await page.waitForFunction(n => document.querySelectorAll('table.an-tp thead th').length === n, heads.length + 2);
            await page.uncheck('[data-dcol="prix"]');
            await page.uncheck('[data-dcol="cout"]');
            await page.waitForFunction(n => document.querySelectorAll('table.an-tp thead th').length === n, heads.length);
            await page.click('[data-dcol-dd]');
            await page.waitForFunction(() => document.querySelector('.dcol-pop') === null);

            // 4. La règle est écrite sous le tableau, et l'écran ne casse pas.
            const note = await page.$eval('.an-tp + p.an-src, .an-src', e => e.textContent);
            check(note.includes('commandes') && note.includes('retrait') && note.includes('comptoir'), name + ' : la règle sous le tableau');
            equal(broken, [], name + ' : aucune erreur de l’écran');
            if (shots) { fs.mkdirSync(shots, { recursive: true }); await page.screenshot({ path: path.join(shots, 'analyse-' + name + '.png') }); }
            await page.close();
        }

        // 5. Quand TF Buddy ne donne pas les commandes : les pièces restent, la répartition est dite illisible.
        const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
        await page.goto('http://127.0.0.1:' + port + '/?muet', { waitUntil: 'domcontentloaded' });
        await page.waitForSelector('table.an-tp tbody tr.tot');
        const total = await cells(page, 'table.an-tp tbody tr.tot td');
        equal([total[1], total[2]], ['—', '—'], 'sans les commandes : rien n’est inventé');
        check(/^[0-9 ]+$/.test(total[3]) && total[3].replace(/\D/g, '') !== '', 'sans les commandes : les pièces sont là');
        check((await page.$eval('.an-src', e => e.textContent)).includes('ne se sont pas lues'), 'sans les commandes : le motif est dit');
        if (shots) { await page.screenshot({ path: path.join(shots, 'analyse-sans-commandes.png') }); }

        // 6. Le document « Exporter en PDF » porte les mêmes trois colonnes, et nomme personne.
        await page.goto('http://127.0.0.1:' + port + '/ajax/dashboard/analyse/document?shop=3&du=2026-10-05&au=2026-12-30', { waitUntil: 'domcontentloaded' });
        const docHeads = await cells(page, 'table.t thead th');
        equal(docHeads.slice(0, 4), ['Famille · catégorie · produit', 'Comptoir', 'Commandes', 'Pièces'], 'document : les trois colonnes');
        check(!(await page.content()).includes('Secret'), 'document : le nom que TF Buddy porte n’y est pas');
        if (shots) { await page.screenshot({ path: path.join(shots, 'analyse-document.png') }); }
        await page.close();
    } finally {
        await browser.close();
        server.kill();
    }
    console.log(`PASS: analyse comptoir et commandes (${checks} checks)`);
})().catch(e => { console.error(e); process.exit(1); });
