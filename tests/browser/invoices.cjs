// Factures: a shop issues an invoice from its tickets, then pays it, emails it and credits it, with the screen's own
// script and styles; TF Buddy's answers are fixtures. Run: node tests/browser/invoices.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');

// The day the screen reads from the browser, and the month before it: the fixtures are built around them so the
// scenario holds whatever day the test is run.
const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const TODAY = ymd(new Date());
const MONTH = TODAY.slice(0, 7);
// The month before, on a day every month has: a ticket there is always in the past, whatever the day of the run.
const lastMonth = (() => { const d = new Date(MONTH + '-15T12:00:00'); d.setMonth(d.getMonth() - 1); return ymd(d).slice(0, 7); })();

const client = (id, nom, more = {}) => ({ id, nom, tva: null, ville: 'Namur', delai: null, remisePerso: 0, differe: false, peppol: false, email: true, ...more });
const ticket = (id, jour, total, more = {}) => ({ id, cle: 'T-' + id, jour, h: '11:42', total, remise: 0, webshop: false, commande: false, po: null, remarque: null, produits: [], ...more });
const LEMAIRE = client(41, 'Bureau Lemaire', { tva: 'BE0456789012', delai: 30, peppol: true, differe: true });
const LUTINS = client(42, 'Crèche Les Lutins <b>', { ville: 'Jambes' });
const TICKETS = {
    41: [ticket(9001, TODAY, 62.5), ticket(9002, TODAY, 48, { h: '14:05' }), ticket(9003, lastMonth + '-27', 38)],
    42: [ticket(9010, TODAY, 24), ticket(9011, TODAY, 19.5, { h: '16:20', webshop: true })],
};
// The invoice the shop ends up with, as the list and the detail of Émises give it.
const issued = (more = {}) => ({ client: { id: 41, nom: 'Bureau Lemaire', tva: 'BE0456789012' }, b2b: true,
    destinataire: { nom: 'Bureau Lemaire', adresse1: 'Rue de Fer 12', adresse2: '5000 Namur', tva: 'BE0456789012' },
    date: TODAY, echeance: TODAY, differee: false, montant: 148.5, avant: 148.5, credite: false, ht: 140.09, tva: 8.41,
    payee: false, payeeLe: null, retard: false, peppol: 'non', peppolErreur: null, peppolFiche: false,
    emailLe: null, reference: null, corrections: [], ...more });

const summary = F => ({ n: F.length, total: F.reduce((s, f) => s + f.montant, 0), payees: F.filter(f => f.payee).length,
    aPayer: F.filter(f => !f.payee && !f.credite).length, montantAPayer: F.filter(f => !f.payee && !f.credite).reduce((s, f) => s + f.montant, 0),
    enRetard: 0, montantEnRetard: 0, differees: 0, peppolNon: F.filter(f => f.peppol === 'non').length, peppolErreur: 0, peppolEncours: 0 });

const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px"><div id="sd"></div><script>
window.posts = []; window.pdfs = []; window.gone = [];
window.fx = { clients: ${JSON.stringify([LEMAIRE, LUTINS])}, tickets: ${JSON.stringify(TICKETS)}, invoices: [], answers: {} };
window.TODAY = ${JSON.stringify(TODAY)};
const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const summary = ${summary.toString()};
const attente = () => window.fx.clients.map(c => { const T = (window.fx.tickets[c.id] || []).filter(t => !window.gone.includes(t.id));
    return Object.assign({}, c, { tickets: T.length, montant: Math.round(T.reduce((s, t) => s + t.total, 0) * 100) / 100, depuis: T.length ? T.map(t => t.jour).sort()[0] : null }); })
    .filter(c => c.tickets !== 0);
window.DashTfb = {
  esc, fetch: (...a) => window.fetch(...a), entetes: () => Promise.resolve({}), adresses: { clients: '#' },
  client: (st, o) => ({
    esc, maj: t => String(t || '').charAt(0).toUpperCase() + String(t || '').slice(1), LIEN: '', BOUTON: '',
    entetes: () => Promise.resolve({}), vuExpire: d => d, connecte: () => true, connecter() {},
    attente: (t, cls) => '<div class="' + (cls || 'cai-vide') + ' card">' + esc(t) + '</div>',
    refus: (texte, b, suite, pre) => '<section class="card ' + (pre || 'cai') + '-refus"><p>' + esc(texte) + '</p><div class="' + (pre || 'cai') + '-acts"><button type="button" class="btn" data-act="relire">Relire</button></div>' + (suite || '') + '</section>',
    get: async (chemin, prm) => {
      const p = prm || {};
      if (chemin.endsWith('/compte')) { return { ok: true, aFacturer: attente().length }; }
      if (chemin.endsWith('/a-facturer')) { const C = p.type === 'differe' ? [] : attente();
        return { ok: true, type: p.type, clients: C, resume: { clients: C.length, tickets: C.reduce((s, c) => s + c.tickets, 0), montant: C.reduce((s, c) => s + c.montant, 0) }, tronque: false, magasin: true }; }
      if (chemin.endsWith('/tickets')) { const c = attente().find(x => String(x.id) === String(p.client));
        if (!c) { return { ok: true, client: null, tickets: [], date: window.TODAY }; }
        const T = (window.fx.tickets[c.id] || []).filter(t => !window.gone.includes(t.id));
        const sansWeb = T.filter(t => !t.webshop), base = sansWeb.length ? sansWeb : T;
        const mois = [...new Set(base.map(t => t.jour.slice(0, 7)))];
        return { ok: true, type: p.type, client: c, tickets: T, date: mois.length === 1 ? base.map(t => t.jour).sort().pop() : window.TODAY, delai: c.delai || 14, magasin: true }; }
      if (chemin.endsWith('/emises')) { const F = window.fx.invoices.filter(f => String(f.date).startsWith(p.periode));
        return { ok: true, periode: p.periode, factures: F, resume: summary(F), resumeEntreprises: null, particuliers: 0, notesNonLues: [], magasin: true }; }
      if (chemin.endsWith('/facture')) { const f = window.fx.invoices.find(x => String(x.id) === String(p.id));
        return { ok: true, facture: f, lignes: [{ nom: 'Sandwich club', q: 10, avant: null, pu: 8.5, tva: 6, total: 85 }, { nom: 'Café', q: 25, avant: null, pu: 2.54, tva: 6, total: 63.5 }],
          tickets: (window.fx.tickets[41] || []).map(t => ({ id: t.id, cle: t.cle, jour: t.jour, h: t.h, total: t.total, remarque: null, po: null })),
          entreprise: { id: 41, nom: 'Bureau Lemaire', peppolId: '0208:0456789012', verifie: true, manques: [], texte: null, sansId: false, avertissement: null }, magasin: true }; }
      if (chemin.endsWith('/avoir')) { return { ok: true, facture: window.fx.invoices.find(x => String(x.id) === String(p.id)),
          lignes: [{ cle: 'L1', idProduit: 11, nom: 'Sandwich club', nomTfb: 'Sandwich club', q: 10, pu: 8.5, tva: 6, remise: 0, total: 85 },
                   { cle: 'L2', idProduit: 12, nom: 'Café', nomTfb: 'Café', q: 25, pu: 2.54, tva: 6, remise: 0, total: 63.5 }], magasin: true }; }
      if (chemin.endsWith('/produits')) { return { ok: true, produits: [{ id: 7, nom: 'Tarte', pu: 14.5, tva: 6 }] }; }
      if (chemin.endsWith('/peppol')) { return { ok: true, magasinPeppol: { lu: true, participants: [{ identifiant: '0208:0123456789' }], actif: true }, entreprises: {} }; }
      if (chemin.endsWith('/impayes-clients')) { return { ok: true, clients: [], resume: { clients: 0, factures: 0, montant: 0, retard: 0 } }; }
      return { ok: true };
    },
    post: async (action, corps) => {
      window.posts.push([action, corps]);
      const refus = (window.fx.answers[action] || []).shift();
      if (refus && refus.incertain) { return refus; }
      if (refus) { throw Object.assign(new Error(refus.error), { corps: refus }); }
      if (action === 'etablir') {
        const T = corps.tickets; window.gone.push(...T);
        const montant = Math.round((window.fx.tickets[corps.client] || []).filter(t => T.includes(t.id)).reduce((s, t) => s + t.total, 0) * 100) / 100;
        const f = Object.assign(${JSON.stringify(issued())}, { id: 5001, numero: 'F-2026-0190', date: corps.date, echeance: corps.date, montant, avant: montant });
        window.fx.invoices.push(f);
        return { ok: true, facture: { id: f.id, numero: f.numero }, client: window.fx.clients.find(c => c.id === corps.client).nom, montant };
      }
      if (action === 'payee') { const f = window.fx.invoices.find(x => x.id === corps.id); f.payee = true; f.payeeLe = corps.date; return { ok: true, id: f.id, numero: f.numero, date: corps.date }; }
      if (action === 'email') { const f = window.fx.invoices.find(x => x.id === corps.id); f.emailLe = window.TODAY; return { ok: true, id: f.id, numero: f.numero, le: window.TODAY }; }
      if (action === 'avoir') { const f = window.fx.invoices.find(x => x.id === corps.id);
        f.corrections = [{ id: 7001, numero: 'NC-2026-0031', date: window.TODAY, montant: -85, peppol: 'non', peppolErreur: null, peppolFiche: false }];
        f.montant = Math.round((f.avant - 85) * 100) / 100;
        return { ok: true, id: f.id, numero: f.numero, note: 7001, montant: 85 }; }
      return { ok: true };
    },
  }),
};
window.DashDoc = { ouvrir: o => { window.pdfs.push(o.url); }, telecharger: () => {}, _nomDe: () => 'x.pdf', fermer() {} };
</script><script>${read('js/shop-dashboard/invoices.js')}</script>
<script>document.getElementById('sd').append(window.DashFactures.racine(3, { apiBase: '', onglet: 'afacturer' }));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, width] of [['computer', 1440], ['phone', 390]]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } }), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html);
            await page.waitForSelector('.fac-cl');

            // 1. The clients waiting to be invoiced.
            equal(await page.locator('.fac-cl td:first-child').allInnerTexts().then(L => L.map(t => t.split('\n')[0])),
                ['Bureau Lemaire', 'Crèche Les Lutins <b>'], 'The two clients to invoice');
            check((await page.locator('.cai-vide').innerText()).includes('Choisissez un client'), 'The panel waits for a client');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `factures-afacturer-${name}.png`), fullPage: true });

            // 2. A client: its tickets arrive ticked, the webshop request apart.
            await page.click('.fac-cl[data-id="41"]');
            await page.waitForSelector('[data-act=etablir]');
            equal(await page.locator('[data-champ=coche]:checked').count(), 3, 'The three tickets arrive ticked');
            const etablir = page.locator('[data-act=etablir]');
            equal(await etablir.innerText(), 'Établir la facture', 'The button says what it does');

            // 3. A ticket from another month: the invoice waits for the shop to confirm.
            const conf = page.locator('[data-champ=conf]');
            equal([await conf.count(), await etablir.isDisabled()], [1, true], 'A ticket outside the month is asked about');
            check((await page.locator('.fac-conf').innerText()).includes('n’est pas'), 'Said in words');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `factures-hors-mois-${name}.png`), fullPage: true });
            await conf.check();
            check(await etablir.isEnabled(), 'Confirmed: the invoice can be issued');

            // The same ticket unticked: the question goes away on its own.
            await page.uncheck('[data-champ=coche][data-id="9003"]');
            equal([await page.locator('[data-champ=conf]').count(), await etablir.isEnabled()], [0, true], 'Unticked: nothing left to confirm');
            await page.check('[data-champ=coche][data-id="9003"]');
            await page.check('[data-champ=conf]');

            // 4. Nothing ticked: nothing to issue.
            await page.uncheck('[data-champ=tous]');
            equal([await page.locator('[data-champ=coche]:checked').count(), await etablir.isDisabled()], [0, true], 'No ticket, no invoice');
            await page.check('[data-champ=tous]');
            await page.check('[data-champ=conf]');

            // 5. A date after today is refused by the field itself.
            equal(await page.locator('[data-champ=date]').getAttribute('max'), await page.evaluate(() => window.TODAY), 'The date stops at today');

            // 6. Issue it.
            await etablir.click();
            await page.waitForSelector('.cai-msg.cai-ok');
            const [action, body] = (await page.evaluate(() => window.posts))[0];
            equal([action, body.client, body.tickets.sort(), body.confirmeMois], ['etablir', 41, [9001, 9002, 9003], 1], 'What was sent');
            check((await page.locator('.cai-msg').innerText()).includes('F-2026-0190'), 'The invoice number comes back');
            check((await page.locator('.cai-msg').innerText()).includes('148,50 €'), 'And its amount');
            equal(await page.evaluate(() => window.pdfs.length), 1, 'Its PDF opens by itself');
            check((await page.evaluate(() => window.pdfs[0])).includes('type=facture'), 'The PDF of the invoice');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `factures-etablie-${name}.png`), fullPage: true });

            // 7. The client leaves the list; the rail count follows.
            await page.waitForFunction(() => document.querySelectorAll('.fac-cl').length === 1);
            equal(await page.locator('.fac-cl td:first-child').allInnerTexts().then(L => L.map(t => t.split('\n')[0])), ['Crèche Les Lutins <b>'], 'Invoiced: gone from the list');

            // 8. Émises: the invoice is there, and « voir dans Émises » opens it on its detail.
            await page.click('[data-act=aller-emises]');
            await page.waitForSelector('[data-act=fdet]');
            check((await page.locator('#sd').innerText()).includes('F-2026-0190'), 'The invoice is in Émises');
            await page.waitForSelector('[data-act=femail]');
            check(await page.locator('tr.cai-det').count() === 1, 'Its detail is already open');
            check((await page.locator('#sd').innerText()).includes('Sandwich club'), 'Its lines are read');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `factures-detail-${name}.png`), fullPage: true });

            // 9. Email, then paid, then a credit note.
            await page.click('[data-act=femail]');
            await page.waitForFunction(() => document.body.innerText.includes('envoyée par e-mail'));
            await page.click('[data-act=fpayer]');
            await page.waitForSelector('[data-act=payer-ok]');
            await page.click('[data-act=payer-ok]');
            await page.waitForFunction(() => document.body.innerText.includes('payée le'));
            check(await page.locator('.cai-ok', { hasText: 'payée' }).count() > 0, 'Paid, said in words');

            await page.waitForSelector('[data-act=favoir]');
            check(await page.locator('[data-act=fpayer]').count() === 0, 'Paid: nothing left to pay');
            await page.click('[data-act=favoir]');
            await page.waitForSelector('[data-act=avoir-ok]');
            const avoirOk = page.locator('[data-act=avoir-ok]');
            check(await avoirOk.isDisabled(), 'A credit note needs a reason and a line');
            await page.click('[data-act=asup][data-k="L1"]');
            check(await avoirOk.isDisabled(), 'A line taken off is not enough: the reason is required');
            await page.fill('[data-champ=motif]', 'Erreur de quantité');
            check(await avoirOk.isEnabled(), 'Reason given: it can be issued');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `factures-avoir-${name}.png`), fullPage: true });
            await avoirOk.click();
            await page.waitForFunction(() => document.body.innerText.includes('Note de crédit établie'));
            const posts = await page.evaluate(() => window.posts);
            equal(posts.at(-1)[0], 'avoir', 'The credit note was sent');
            equal(posts.at(-1)[1].motif, 'Erreur de quantité', 'With its reason');
            check((await page.evaluate(() => window.pdfs)).some(u => u.includes('type=correction')), 'Its PDF opens too');

            // 10. A refusal from TF Buddy is shown, and the number stays put.
            await page.evaluate(() => { window.fx.answers.email = [{ error: 'Ce client n’a pas d’adresse e-mail.' }]; });
            await page.waitForSelector('[data-act=femail]');
            await page.click('[data-act=femail]');
            await page.waitForFunction(() => document.body.innerText.includes('pas d’adresse e-mail'));
            check(await page.locator('.cai-msg.cai-ko').count() > 0, 'The refusal is shown as a refusal');

            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'No sideways scroll on ' + name);
            equal(errors, [], 'No page error');
            await page.close();
        }

        // What happens when it goes wrong: the shop must never be left guessing, and never invoice twice.
        {
            const page = await browser.newPage({ viewport: { width: 1440, height: 900 } }), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html);
            await page.waitForSelector('.fac-cl');
            await page.click('.fac-cl[data-id="41"]');
            await page.waitForSelector('[data-act=etablir]');
            await page.check('[data-champ=conf]');

            // A ticket invoiced meanwhile: the refusal is shown and the lists are read again.
            await page.evaluate(() => { window.fx.answers.etablir = [{ error: 'Un des tickets n’est plus à facturer (déjà facturé ?).', relire: true }]; });
            await page.click('[data-act=etablir]');
            await page.waitForFunction(() => document.body.innerText.includes('n’est plus à facturer'));
            check(await page.locator('.cai-msg.cai-ko').count() > 0, 'A stale ticket is said plainly');
            equal(await page.evaluate(() => window.fx.invoices.length), 0, 'Nothing was invoiced');

            // TF Buddy answered nothing certain: the shop is told to read again, and nothing is sent twice.
            await page.waitForSelector('[data-act=etablir]');
            await page.evaluate(() => { window.posts.length = 0; window.fx.answers.etablir = [{ incertain: true, texte: 'Issue incertaine : relisez dans un instant avant de recommencer.' }]; });
            await page.check('[data-champ=conf]');
            await page.click('[data-act=etablir]');
            await page.waitForFunction(() => document.body.innerText.includes('Issue incertaine'));
            check(await page.locator('.cai-msg.cai-att').count() > 0, 'An uncertain outcome is shown as a warning, not a success');
            equal(await page.evaluate(() => window.posts.filter(p => p[0] === 'etablir').length), 1, 'It is not sent a second time on its own');
            equal(await page.evaluate(() => window.fx.invoices.length), 0, 'And no invoice was invented on the screen');

            // Nothing to invoice: the screen says how a ticket gets here.
            await page.evaluate(() => { window.gone.push(9001, 9002, 9003, 9010, 9011); window.DashFactures.relire(); });
            await page.waitForFunction(() => document.body.innerText.includes('Aucun ticket à facturer'));
            check((await page.locator('.cai-res').innerText()).includes('Facture requise'), 'The empty screen says how a ticket gets there');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, 'factures-vide.png'), fullPage: true });

            equal(errors, [], 'No page error while it goes wrong');
            await page.close();
        }
        console.log(`Factures: ${checks} checks passed`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
