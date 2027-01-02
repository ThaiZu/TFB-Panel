// Paiements différés : les tickets se cochent par bon de commande, avec les scripts et les styles de la page.
// Run: node tests/browser/invoices-deferred.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const ticket = (id, cle, jour, h, total, po, more) => ({ id, cle, jour, h, total, remise: 0, webshop: false, commande: true, po, remarque: null, produits: [], ...more });
// Le cas de l'écran : un client dont les tickets portent quatre bons, et un ticket sans bon.
const TICKETS = [
    ticket(1, '1020112612030117', '2026-12-03', '13:44', 167, '14125'),
    ticket(2, '1020092612100011', '2026-12-10', '11:10', 123.2, null, { commande: false }),
    ticket(3, '1020112612140019', '2026-12-14', '07:29', 283, '14329'),
    ticket(4, '1020112612160047', '2026-12-16', '08:03', 127.5, '14615'),
    ticket(5, '1020112612160048', '2026-12-16', '08:05', 109, '14621'),
    ticket(6, '1020112612170050', '2026-12-17', '09:12', 64.4, '14125'),
    ticket(7, '1020112612180061', '2026-12-18', '10:30', 48, null, { webshop: true, commande: false }),
];
const CLIENT = { id: 7, nom: 'ITM', tva: 'BE0458113776', ville: 'LOUVAIN-LA-NEUVE', delai: null, remisePerso: 0, peppol: false, tickets: TICKETS.length, montant: 922.1, depuis: '2026-12-03' };
const ATTENTE = { ok: true, type: 'differe', clients: [CLIENT], resume: { clients: 1, tickets: TICKETS.length, montant: 922.1 }, tronque: false, magasin: { ok: true } };
const TK = { ok: true, type: 'differe', client: CLIENT, tickets: TICKETS, date: '2026-12-16', delai: 14, magasin: { ok: true } };
const json = v => JSON.stringify(v).replace(/</g, '\<');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, "url('/fonts/$1')")}
${read('css/app.css')}${read('css/franchise-ui/ui.css')}${read('css/franchise-ui/dashboard-shell.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><div id="main"><div id="main-content"><div id="sd"></div></div></div><script>
const ATTENTE=${json(ATTENTE)},TK=${json(TK)};window.posts=[];
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,adresses:{},entetes:async()=>({}),client:()=>({esc,maj:t=>t,entetes:async()=>({}),LIEN:'',BOUTON:'',connecte:()=>true,connecter(){},
 attente:t=>'<p class="cai-vide card">'+esc(t)+'</p>',refus:t=>'<p class="cai-refus card">'+esc(t)+'</p>',
 get:async p=>p.endsWith('/a-facturer')?structuredClone(ATTENTE):p.endsWith('/tickets')?structuredClone(TK):p.endsWith('/compte')?{ok:true,aFacturer:1}:{ok:false,texte:'—'},
 post:async(a,b)=>{window.posts.push([a,b]);return {ok:true,numero:'F1'};}})};
</script><script>${read('js/shop-dashboard/invoices.js')}</script><script>document.getElementById('sd').append(window.DashFactures.racine(3,{apiBase:'',onglet:'differes'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, width, height] of [['computer', 1920, 1080], ['narrow', 1100, 900]]) {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 });
            await context.route('**/*', r => /\/fonts\//.test(r.request().url())
                ? r.fulfill({ path: path.join(root, 'fonts/franchise-ui', path.basename(new URL(r.request().url()).pathname)) })
                : r.fulfill({ contentType: 'text/html', body: html }));
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.goto('https://panel.test/');
            await page.click('tr.fac-cl');
            await page.waitForSelector('tr.fac-grp');

            const groupes = await page.$$eval('tr.fac-grp', L => L.map(r => [r.cells[1].innerText.replace(/\s+/g, ' ').trim(), r.cells[2].innerText.trim()]));
            equal(groupes, [['Bon de commande 14125 2 tickets', '231,40 €'], ['Sans bon de commande', ''],
                ['Bon de commande 14329', ''], ['Bon de commande 14615', ''],
                ['Bon de commande 14621', ''], ['Demande du webshop facturée seule', '']], name + ' : un groupe par bon ; le nombre et le total quand il en porte plusieurs');
            check(await page.$('thead input[data-champ="tous"]') !== null, name + ' : le « tout cocher » de l’en-tête est là');

            // À la lecture, tous les tickets sont pris, quels que soient leurs bons ; seule la demande du webshop reste de côté.
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['1', '6', '2', '3', '4', '5'], name + ' : tous les tickets sont cochés au départ');
            equal(await page.$$eval('tbody input[data-champ="bon"]', L => L.map(i => i.checked)), [true, true, true, true, true, false], name + ' : chaque tête de bon suit ses tickets');
            check(/Bons de commande 14125, 14329, 14615, 14621 : ils figurent sur la facture/.test(await page.$eval('.fac-form', e => e.innerText)), name + ' : la facture annonce tous ses bons');
            check(/6 tickets · 874,10 €/.test(await page.$eval('.cai-fin', e => e.innerText)), name + ' : le total couvre les quatre bons et les tickets sans bon');

            // Une tête de bon ne touche qu'à ses tickets : les autres bons restent pris.
            await page.click('tr.fac-grp input[data-k="0"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['2', '3', '4', '5'], name + ' : lâcher un bon laisse les autres');
            await page.click('tr.fac-grp input[data-k="0"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['1', '6', '2', '3', '4', '5'], name + ' : reprendre le bon ajoute ses deux tickets');

            // Deux bons seuls : c'est une facture valable.
            await page.click('thead input[data-champ="tous"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), [], name + ' : le « tout cocher » lâche tout');
            await page.click('tr.fac-grp input[data-k="0"]');
            await page.click('tr.fac-grp input[data-k="2"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['1', '6', '3'], name + ' : deux bons se prennent ensemble');
            check(/Bons de commande 14125, 14329 : ils figurent sur la facture/.test(await page.$eval('.fac-form', e => e.innerText)), name + ' : les deux bons sont annoncés');
            check(await page.$eval('[data-act="etablir"]', b => !b.disabled), name + ' : la facture peut être établie');

            // Un ticket se décoche encore seul, et la tête de son bon le suit.
            await page.click('tbody input[data-champ="coche"][data-id="6"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['1', '3'], name + ' : le ticket se décoche seul');
            check(await page.$eval('tbody input[data-k="0"]', i => !i.checked), name + ' : la tête du bon n’est plus cochée');

            // Une demande du webshop se facture seule : elle attend que le reste soit lâché.
            check(await page.$eval('tbody input[data-k="5"]', i => i.disabled), name + ' : la demande du webshop attend son tour');
            await page.click('thead input[data-champ="tous"]');
            await page.click('thead input[data-champ="tous"]');
            await page.click('tr.fac-grp input[data-k="5"]');
            equal(await page.$$eval('tbody input[data-champ="coche"]:checked', L => L.map(i => i.dataset.id)), ['7'], name + ' : la demande du webshop se prend seule');
            equal(await page.$$eval('tbody input[data-champ="coche"]', L => L.map(i => i.disabled)), [true, true, true, true, true, true, false], name + ' : rien ne s’ajoute à une demande du webshop');
            equal(await page.$$eval('tbody input[data-champ="bon"]', L => L.map(i => i.disabled)), [true, true, true, true, true, false], name + ' : les têtes de bon attendent elles aussi');
            await page.click('tr.fac-grp input[data-k="5"]');
            check(await page.$eval('[data-act="etablir"]', b => b.disabled), name + ' : sans ticket, pas de facture');

            await page.click('button[data-act="onglet"][data-v="afacturer"]');
            await page.click('tr.fac-cl');
            await page.waitForSelector('tbody input[data-champ="coche"]');
            check(await page.$('tr.fac-grp') === null, name + ' : À facturer ne range pas par bon de commande');
            check(await page.$('thead input[data-champ="tous"]') !== null, name + ' : À facturer garde son « tout cocher »');
            await page.click('button[data-act="onglet"][data-v="differes"]');
            await page.waitForSelector('tr.fac-grp');

            if (process.env.SHOTS) { await page.screenshot({ path: `/tmp/claude-0/s/544694902096/scratchpad/differes-${name}.png`, fullPage: true }); }
            equal(errors, [], name + ' : aucune erreur de script');
            await context.close();
        }
        console.log(`invoices-deferred: ${checks} checks ok`);
    } finally {
        await browser.close();
    }
})();
