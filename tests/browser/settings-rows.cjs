// Settings (/settings/*): on every tab, one card per row over the whole width, and the fields still save. The Panel's own routes and views
// (tests/fixtures/mailbox-panel.php); the answers of the settings are examples given here, nothing reaches TF Buddy.
// Needs: composer install in public/. Run: node tests/browser/settings-rows.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..'), dir = fs.mkdtempSync(path.join(os.tmpdir(), 'panel-settings-'));
const TILLS = [{ id: 1, nom: 'Caisse 1', type: 'Caisse Windows', caisse: true }, { id: 2, nom: 'Caisse 2', type: 'Caisse Windows', caisse: true }];
const ANSWERS = {
    appareils: { ok: true, appareils: TILLS, imprimante: 1 },
    etiquettes: { ok: true, appareils: TILLS, appareil: 1, reception: true },
    vente: { ok: true, erreurs: {}, menus: { jours: [1, 2, 3, 4, 5] }, composes: { peut: true, stockPret: true, prix: { L: '6.50', XL: '8.50', XXL: '10.50' } } },
    modeles: { ok: true, types: { invoice: 'Facture', offer: 'Offre' }, langues: { fr: 'Français', nl: 'Nederlands' }, modele: { objet: 'Facture [[ invoice_number ]]', corps: 'Bonjour,', franchiseur: '', complement: '', complementHtml: '', cc: '', cci: '', variables: ['invoice_number'] } },
    profil: { ok: true, langues: { fr: 'Français', nl: 'Nederlands' }, fiche: { nom: 'Halle', raison: 'SRL EXEMPLE', adresse: 'Rue du Four 1', cpVille: '1500 Halle', tva: 'BE0123456789', tel: '02 123 45 67', peppol: '' },
        profil: { nom: 'Julie Martin', prenom: 'Julie', famille: 'Martin', affiche: 'Julie Martin', telephone: '', email: '', zone: '', langue: 'fr', magasin: 'Halle', depuis: '2025-06-02', postes: [], competences: [] } },
    abonnement: { ok: true, licence: { statut: 'active', statutNom: 'Actif', active: true, jusquau: '2030-01-31', grace: null, action: 'portail' }, factures: [] },
};
const free = () => new Promise(done => { const s = net.createServer().listen(0, '127.0.0.1', () => { const { port } = s.address(); s.close(() => done(port)); }); });

(async () => {
    const port = await free();
    const server = spawn('php', ['-S', '127.0.0.1:' + port, '-t', 'public', 'tests/fixtures/mailbox-panel.php'], { cwd: root, stdio: 'ignore', env: Object.assign({}, process.env, { PHP_CLI_SERVER_WORKERS: '6', PANEL_NEW_DASHBOARD: '1',
        MAILBOX_RUN: path.basename(dir), PANEL_MAILBOX_IMAP: '127.0.0.1:1:aucune', PANEL_MAILBOX_SMTP: '127.0.0.1:1:aucune', PANEL_MAILBOX_KEY: Buffer.alloc(32, 1).toString('base64'), PANEL_FOOTER_FOLDER: dir }) });
    let browser, checks = 0;
    const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
    try {
        for (let i = 0; i < 100 && !await new Promise(done => { const c = net.connect(port, '127.0.0.1', () => { c.destroy(); done(true); }); c.on('error', () => done(false)); }); i++) { await new Promise(r => setTimeout(r, 50)); }
        browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
        const page = await browser.newPage({ viewport: { width: 1920, height: 1080 }, locale: 'fr-BE' }), errors = [], sent = [];
        page.setDefaultTimeout(8000); page.on('pageerror', e => errors.push(e.message));
        await page.route(u => !['localhost', '127.0.0.1'].includes(u.hostname), r => r.fulfill({ contentType: 'text/html', body: '' }));
        await page.route(/\/dashboard\/reglages\/(appareils|etiquettes|vente|modeles|profil|abonnement)(\/|\?|$)/, r => {
            const q = r.request(), tab = q.url().match(/reglages\/(\w+)/)[1];
            if (q.method() === 'POST') { sent.push([q.url().replace(/.*reglages\/|\?.*/g, ''), q.postDataJSON()]); }
            return r.fulfill({ json: ANSWERS[tab] });
        });
        const open = async tab => { await page.click(`[data-act=onglet][data-v=${tab}]`); await page.waitForSelector({ pied: '.pe-cadre iframe', boite: '.bal-porte' }[tab] || '.rgl-carte'); };
        await page.goto(`http://localhost:${port}/panel/settings/email-footer`); await page.waitForSelector('.page-tabs__tab');

        // 1. One card per row, on every tab and width.
        const tabs = await page.$$eval('[data-act=onglet]', L => L.map(b => b.dataset.v)); equal(tabs.length, 8, 'Eight tabs');
        for (const width of [1920, 1280, 390]) {
            await page.setViewportSize({ width, height: 1080 });
            for (const tab of tabs) {
                await open(tab);
                const cards = await page.$$eval('.rgl .card', L => L.map(c => { const r = c.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.width), r.top, r.bottom]; }));
                equal(new Set(cards.map(c => c[0] + '/' + c[1])).size, 1, `${tab}, ${width}: the same left edge and width`);
                equal(cards.every((c, i) => !i || c[2] >= cards[i - 1][3]), true, `${tab}, ${width}: one under the other`);
                equal(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0, `${tab}: nothing wider than ${width}`);
                if (process.env.SHOTS) { await page.screenshot({ path: path.join(process.env.SHOTS, `settings-${tab}-${width}.png`), fullPage: true }); }
            }
        }
        // 2. The fields still save what is typed.
        await page.setViewportSize({ width: 1920, height: 1080 });
        await open('appareils'); await page.selectOption('[data-f=imprimante]', '2'); await page.click('[data-act=appareils-ok]');
        await open('etiquettes'); await page.uncheck('[data-f=etq-reception]'); await page.click('[data-act=etiquettes-ok]');
        await open('vente'); await page.check('[data-f=jour][data-v="6"]'); await page.click('[data-act=menus-ok]');
        await page.fill('[data-f=prix][data-v=L]', '9'); equal(await page.innerText('[data-ordre]'), 'L coûte plus que XL : vérifiez les prix avant d’enregistrer.', 'The order of the sizes'); await page.click('[data-act=composes-ok]');
        await open('modeles'); await page.fill('[data-f=modele-cc]', 'a@example.be'); await page.click('[data-act=variable]');
        equal([await page.innerText('.rgl-copies'), await page.innerText('.rgl-mien')], ['Cc : a@example.be', '[[ invoice_number ]]'], 'The message follows'); await page.click('[data-act=modele-ok]');
        await open('profil'); await page.selectOption('[data-f=langue]', 'nl'); await page.click('[data-act=langue-ok]'); await page.waitForFunction(() => document.querySelector('.cai-msg'));
        for (const [field, pin] of [['actuel', '1357'], ['nouveau', '2468']]) { await page.fill(`[data-f=pin][data-v=${field}]`, pin); }
        equal(await page.isDisabled('.rgl-pin [type=submit]'), true, 'A PIN is confirmed first'); await page.fill('[data-f=pin][data-v=confirmation]', '2468'); equal(await page.isDisabled('.rgl-pin [type=submit]'), false, 'then changed');
        equal(sent.map(([to, b]) => [to, b.appareil ?? b.jours ?? b.prix ?? b.cc ?? b.langue]), [['appareils', 2], ['etiquettes', 1], ['vente/menus', [1, 2, 3, 4, 5, 6]], ['vente/composes', { L: '9', XL: '8.50', XXL: '10.50' }], ['modeles', 'a@example.be'], ['profil/langue', 'nl']], 'What is sent');
        equal(errors, [], 'No error');
        console.log(`Settings, one card per row: OK (${checks} checks)`);
    } finally { if (browser) { await browser.close(); } server.kill(); fs.rmSync(dir, { recursive: true, force: true }); }
})().catch(e => { console.error(e); process.exitCode = 1; });
