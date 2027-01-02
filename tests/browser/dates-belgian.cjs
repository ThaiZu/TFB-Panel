// Les dates du Panel au modèle belge : un champ de date s'écrit jj/mm/aaaa même dans un navigateur anglais,
// garde sa valeur AAAA-MM-JJ pour l'écran et pour le formulaire, et ouvre toujours le calendrier du navigateur.
// L'écran est celui des factures (Paiements différés), avec ses vrais scripts et styles ; TF Buddy est un fixture.
// Lancer : node tests/browser/dates-belgian.cjs   (SHOTS=<dossier> garde les images)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const shots = process.env.SHOTS ? path.resolve(process.env.SHOTS) : null;
if (shots) { fs.mkdirSync(shots, { recursive: true }); }

const client = { id: 7, nom: 'META SYSTEM', tva: 'BE0818645752', ville: 'GEMBLOUX', delai: 14, remisePerso: 0, peppol: false };
const tickets = [
    { id: 1, cle: '1020092612010009', jour: '2026-12-01', h: '11:02', total: 12.9, po: null, produits: [] },
    { id: 2, cle: '1020112612080180', jour: '2026-12-08', h: '18:31', total: 49.7, po: null, produits: [] },
];
const ATTENTE = { ok: true, clients: [{ id: 7, nom: 'META SYSTEM', tva: 'BE0818645752', ville: 'GEMBLOUX', tickets: 2, montant: 62.6, depuis: '2026-12-01' }], resume: null, tronque: false };
const TICKETS = { ok: true, client, tickets, date: '2026-12-22', delai: 14 };

const json = v => JSON.stringify(v).replace(/</g, '\\u003c');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><style>${read('css/franchise-ui/tokens.css')}
${read('css/franchise-ui/ui.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}${read('css/panel-dates.css')}
body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui">
<form id="essai"><label>Jour du relevé <input type="date" class="form-control" id="essai-jour" name="jour" value="2027-01-02"></label>
<label>Échéance <input type="date" class="form-control" id="essai-ech" name="echeance" required max="2027-01-02"></label>
<label>Mois <input type="month" class="form-control" id="essai-mois" name="mois" value="2026-12"></label>
<label>Quand <input type="datetime-local" class="form-control" id="essai-quand" name="quand" value="2026-12-24T18:30"></label></form>
<div id="sd" data-shop-name="Gosselies"><div data-sd-screen></div></div>
<script type="application/json" id="sd-config">${json({ screen: 'invoices', page: '', shop: 3, csrf: 'x', api: '/api', urls: {}, tabs: {} })}</script>
<script>
window.writes = [];
window.fetch = async (url, o) => {
  const u = new URL(url, 'https://panel.test'), p = u.pathname, out = (a, s = 200) => ({ ok: s < 300, status: s, redirected: false, url: String(u), json: async () => structuredClone(a) });
  if (o && o.method === 'POST') { window.writes.push({ p, corps: JSON.parse(o.body) }); return out({ ok: true, id: 1, numero: 'F1' }); }
  if (p.endsWith('/a-facturer')) { return out(${json(ATTENTE)}); }
  if (p.endsWith('/tickets')) { return out(${json(TICKETS)}); }
  if (p.endsWith('/compte')) { return out({ ok: true, compte: null }); }
  if (p.endsWith('/emises')) { return out({ ok: true, factures: [] }); }
  return out({ error: 'route' }, 404);
};
</script><script>${read('js/panel-dates.js')}</script><script>${read('js/shop-dashboard/panel.js')}</script><script>${read('js/shop-dashboard/invoices.js')}</script></body></html>`;

const lu = (page, sel) => page.$eval(sel, el => el.getAttribute('value') === null ? '' : el.value);
const texte = (page, sel) => page.$eval(sel, el => Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').get.call(el));

async function main() {
    const navigateur = await chromium.launch({ args: ['--no-sandbox'] });
    // Un navigateur en anglais : sans le Panel, ses champs de date écriraient mm/jj/aaaa.
    const page = await navigateur.newPage({ locale: 'en-US', timezoneId: 'Europe/Brussels', viewport: { width: 1920, height: 1080 } });
    page.on('pageerror', e => { throw e; });
    await page.route('**/*', r => r.fulfill({ contentType: 'text/html; charset=utf-8', body: html }));
    await page.goto('https://panel.test/panel/factures');
    await page.waitForSelector('#essai-jour[data-pdate]');

    // 1. Les champs d'un formulaire ordinaire : la forme belge, la valeur inchangée.
    assert.equal(await texte(page, '#essai-jour'), '02/01/2027', 'le jour s’écrit jj/mm/aaaa');
    assert.equal(await texte(page, '#essai-mois'), '12/2026', 'le mois s’écrit mm/aaaa');
    assert.equal(await texte(page, '#essai-quand'), '24/12/2026 18:30', 'la date et l’heure s’écrivent jj/mm/aaaa hh:mm');
    assert.equal(await lu(page, '#essai-jour'), '2027-01-02', 'la valeur lue reste AAAA-MM-JJ');
    assert.deepEqual(await page.evaluate(() => [...new FormData(document.getElementById('essai'))]),
        [['jour', '2027-01-02'], ['echeance', ''], ['mois', '2026-12'], ['quand', '2026-12-24T18:30']], 'le formulaire envoie AAAA-MM-JJ');

    assert.deepEqual(await page.evaluate(() => ['#essai-jour', '#essai-mois', '#essai-quand'].map(q => getComputedStyle(document.querySelector(q)).paddingRight)),
        ['26px', '26px', '26px'], 'l’icône du calendrier a sa place');

    // 1 bis. Un champ obligatoire retient le formulaire tant qu'il est vide, et ne le retient pas une fois rempli :
    // aucun champ invisible ne peut bloquer l'envoi sans que l'on voie où.
    assert.equal(await page.evaluate(() => document.getElementById('essai').checkValidity()), false, 'le champ obligatoire vide retient l’envoi');
    assert.equal(await page.evaluate(() => { const f = document.getElementById('essai'); return [...f.elements].filter(e => !e.checkValidity()).map(e => e.id).join(','); }),
        'essai-ech', 'c’est le champ que l’on voit qui est invalide');
    await page.fill('#essai-ech', '');
    await page.type('#essai-ech', '02012027');
    assert.equal(await page.evaluate(() => document.getElementById('essai').checkValidity()), true, 'le champ rempli laisse partir le formulaire');
    assert.equal(await page.evaluate(() => [...new FormData(document.getElementById('essai'))].find(p => p[0] === 'echeance')[1]), '2027-01-02');

    // 1 ter. window.PanelDates : la même forme pour les dates que les vues écrivent elles-mêmes.
    assert.deepEqual(await page.evaluate(() => {
        const P = window.PanelDates;
        return [P.jour('2027-01-02'), P.jour('2026-12-24 18:30:00'), P.jour(new Date(2027, 0, 2)), P.jour(1767312000 * 1000),
            P.mois('2026-12'), P.jourHeure('2026-12-24 18:30:00'), P.jourHeure('2026-12-24T17:30:00Z'), P.jour(null), P.jour('')];
    }), ['02/01/2027', '24/12/2026', '02/01/2027', '02/01/2026', '12/2026', '24/12/2026 18:30', '24/12/2026 18:30', '—', '—'],
        'les dates écrites par les vues : l’horodatage suit l’heure de Bruxelles, la date écrite reste telle quelle');

    // 2. La saisie : les séparateurs se posent seuls et la valeur ne change qu'une fois la date entière.
    await page.fill('#essai-jour', '');
    await page.type('#essai-jour', '1503');
    assert.equal(await texte(page, '#essai-jour'), '15/03', 'les « / » se posent pendant la frappe');
    assert.equal(await lu(page, '#essai-jour'), '', 'une date à moitié tapée ne vaut rien');
    await page.type('#essai-jour', '2026');
    assert.equal(await texte(page, '#essai-jour'), '15/03/2026');
    assert.equal(await lu(page, '#essai-jour'), '2026-03-15', 'la date entière devient la valeur');
    await page.fill('#essai-jour', '');
    await page.type('#essai-jour', '31022026');                                   // 31 février : rien
    assert.equal(await lu(page, '#essai-jour'), '', 'une date qui n’existe pas ne vaut rien');
    await page.click('body');
    await page.waitForFunction(() => Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').get.call(document.getElementById('essai-jour')) === '',
        null, { timeout: 2000 }).catch(() => { throw new Error('le champ quitté doit reprendre la valeur qu’il tient'); });

    // 3. L'écran des factures : Paiements différés, la date de la facture et ce qu'elle change.
    await page.click('[data-act="onglet"][data-v="differes"]');
    await page.click('.fac-cl');
    await page.waitForSelector('.fac-form [data-champ="date"][data-pdate]');
    assert.equal(await texte(page, '.fac-form [data-champ="date"]'), '22/12/2026', 'la date proposée s’écrit jj/mm/aaaa');
    assert.match(await page.textContent('.fac-form .cai-aide'), /à payer le 05\/01\/2027/);
    if (shots) { await page.screenshot({ path: path.join(shots, 'differes-1920.png'), fullPage: false }); }
    assert.deepEqual(await page.$$eval('.pdate-porte', els => els.map(el => getComputedStyle(el).position)).then(l => [...new Set(l)]), ['fixed'], 'le champ porteur reste hors de l’écran');

    const champ = '.fac-form [data-champ="date"]';
    assert.equal(await page.$eval(champ, el => getComputedStyle(el).paddingRight), '26px', 'l’icône a sa place aussi dans le dashboard');
    await page.fill(champ, '');
    await page.type(champ, '15122026');
    await page.waitForFunction(() => /à payer le 29\/12\/2026/.test(document.querySelector('.fac-form .cai-aide').textContent));
    assert.equal(await lu(page, champ), '2026-12-15', 'l’écran a reçu AAAA-MM-JJ');

    // 4. Le calendrier du navigateur s'ouvre encore (le champ porteur le tient).
    assert.equal(await page.evaluate(() => {
        const el = document.querySelector('.fac-form [data-champ="date"]');
        try { el.pdate.porte.showPicker(); return 'ok'; } catch (e) { return e.name; }
    }), 'ok', 'le calendrier s’ouvre');
    await page.click(champ, { position: { x: 140, y: 14 } });                      // l'icône, à droite du champ
    assert.equal(await page.$eval(champ, el => el.pdate.porte.max), '2027-01-02', 'les bornes suivent le champ');
    assert.equal(await page.$eval(champ, el => el.pdate.porte.getAttribute('form')), 'pdate-aucun', 'le champ porteur reste hors des formulaires');
    await page.keyboard.press('Escape');

    // 5. Plus étroit : le champ tient dans la colonne.
    await page.setViewportSize({ width: 1280, height: 900 });
    const boite = await page.$eval(champ, el => { const r = el.getBoundingClientRect(), p = el.closest('.fac-form').getBoundingClientRect(); return { dedans: r.right <= p.right + 1, largeur: r.width }; });
    assert.ok(boite.dedans, 'le champ reste dans sa carte');
    assert.ok(boite.largeur > 90 && boite.largeur < 200, 'largeur du champ : ' + boite.largeur);
    if (shots) { await page.screenshot({ path: path.join(shots, 'differes-1280.png') }); }

    await navigateur.close();
    console.log('dates-belgian : tout est passé');
}

main().catch(e => { console.error(e); process.exit(1); });
