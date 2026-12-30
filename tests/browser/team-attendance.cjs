// Team, tab « Pointages »: the day, a correction, an absence, the validation, the week, and the screen while TF Buddy has no route yet. Its answers are fixtures.
// Run: node tests/browser/team-attendance.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const DAY = '2026-12-18', TODAY = '2026-12-21';
const min = t => 60 * +t.slice(0, 2) + +t.slice(3);
const plus = (s, n) => { const d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
const base = () => [['Noé Lambert', ['06:00', '13:00'], '06:17', '13:02', 'retard', 17], ['Camille Renard', ['06:00', '14:00'], '05:56', '14:04', 'a_l_heure'], ['Inès <Dubois>', ['07:30', '15:30'], '07:28', null, 'depart_oublie'],
    ['Hugo Martin', ['09:00', '17:00'], '08:57', '17:06', 'a_l_heure'], ['Lina Peeters', ['12:00', '18:30'], '11:58', '18:33', 'a_l_heure'], ['Sarah Claes', ['13:00', '18:30'], null, null, 'pas_pointe'], ['Tom Janssens', null, '14:00', '18:00', 'hors_planning']]
    .map(([nom, p, de, a, etat, retard], i) => ({ employe: i + 1, nom, services: p ? [{ de: p[0], a: p[1] }] : [], prevu: p ? min(p[1]) - min(p[0]) : 0, retard: retard || 0, etat,
        pointages: de ? [{ id: 100 + i, de, a, lendemain: false, minutes: a ? min(a) - min(de) : null, oublie: !a, retard: retard || 0, corrige: false, version: 's' + i }] : [] }));
function view(state, du, jours) {
    const days = Array.from({ length: jours }, (_, i) => plus(du, i)).map(date => {
        const lignes = date.endsWith('20') ? [] : (date === DAY ? state.lines : base().filter(l => !['pas_pointe', 'depart_oublie'].includes(l.etat))).map(l => ({ ...l, complet: !!l.pointages.length && l.pointages.every(s => s.a),
            minutes: l.pointages.some(s => s.a) ? l.pointages.reduce((t, s) => t + (s.minutes || 0), 0) : null, ...(state.absent ? { etat: null, pointages: [], minutes: null, complet: false, retard: 0 } : {}) }));
        const n = lignes.filter(l => ['pas_pointe', 'depart_oublie'].includes(l.etat)).length, statut = state.absent ? null : date === DAY ? state.status : 'valide';
        return { date, statut, revision: state.revision, offsets: state.offsets, version: 'd1', planLu: true, prevu: lignes.reduce((t, l) => t + l.prevu, 0), pointe: state.absent ? null : lignes.reduce((t, l) => t + (l.minutes || 0), 0), retards: state.absent ? null : lignes.filter(l => l.retard).length,
            aCorriger: state.absent ? null : n, enCours: 0, lignes, validable: statut === 'ouvert' && !n && lignes.length > 0 };
    });
    return { shop: 3, du, au: plus(du, jours - 1), aujourdhui: TODAY, lu: !state.absent, motif: state.absent ? 'absent' : null, texte: state.absent ? 'TF Buddy ne transmet pas encore les pointages au Panel.' : null,
        equipe: [{ employe: 88, nom: 'Luc Martin' }], droits: { corriger: !state.absent, valider: !state.absent }, jours: days, nonLus: [] };
}
const css = ['css/bootstrap.css', 'css/franchise-ui/tokens.css', 'css/franchise-ui/ui.css', 'css/franchise-ui/dashboard-shell.css', 'css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${css.map(f => `<link rel="stylesheet" href="/panel/assets/${f}">`).join('')}
<style>body{margin:0;padding:24px;background:#faf7f2}@media(max-width:700px){body{padding:12px}}</style><body class="fb-shell pdb fb-ui"><main><div id="sd"></div></main>
<script>window.tabs=[];window.DashTfb={host:document.getElementById('sd'),entetes:async()=>({}),oublier(){},adresses:{primes:'#',absences:'#',roulements:'#'},fetch:(u,o)=>fetch(u,o)};</script>
<script src="/panel/assets/js/shop-dashboard/attendance.js"></script><script src="/panel/assets/js/shop-dashboard/team.js"></script>
<script>document.getElementById('sd').append(window.DashEquipe.racine(3,{apiBase:'/api',onglet:'pointages',date:'${DAY}',onOnglet:k=>window.tabs.push(k)}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (width, height, o = {}) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), page = await context.newPage(), errors = [], calls = [], writes = [];
            const state = { lines: base(), status: 'ouvert', fail: null, ...o };
            page.setDefaultTimeout(5000); page.on('pageerror', e => errors.push(e.message));
            await context.route('**/*', async route => {
                const q = route.request(), u = new URL(q.url()), p = u.pathname;
                if (p.startsWith('/panel/assets/')) { const f = path.join(root, p.slice(14)); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (!p.startsWith('/api/')) { return route.fulfill({ contentType: 'text/html', body: o.withoutDate ? html.replace("date:'" + DAY + "'", "date:null") : html }); }
                if (q.method() === 'GET') { calls.push(p.slice(4) + u.search); if (state.slow) { await new Promise(r => setTimeout(r, state.slow)); } return p.endsWith('/pointages') ? route.fulfill({ json: view(state, u.searchParams.get('du'), +u.searchParams.get('jours')) }) : route.fulfill({ status: 502, json: { error: 'fixture' } }); }
                const b = q.postDataJSON(); writes.push([q.method(), p.slice(4), b]);
                if (state.fail) { const [status, json, once] = state.fail; if (once) { state.fail = null; } return status ? route.fulfill({ status, json }) : route.abort(); }
                const l = state.lines.find(x => x.employe === b.employe || x.pointages.some(s => s.id === b.id));
                if (p.endsWith('/absence')) { l.etat = 'absence'; } else if (p.endsWith('/jour')) { state.status = b.statut; }
                else { l.etat = 'corrige'; l.pointages = [{ id: b.id || 200, de: b.de, a: b.a, lendemain: false, minutes: min(b.a) - min(b.de), oublie: false, retard: 0, corrige: true, version: 's9' }]; }
                return route.fulfill({ json: { ok: true } });
            });
            await page.goto('https://panel.test/'); await page.waitForSelector('.ptg-tab');
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(200); await page.screenshot({ path: path.join(process.env.SHOTS, `ptg-${width}-${name}.png`) }); } };
            const tiles = () => page.locator('.ptg-v').allInnerTexts(), flat = () => page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
            const focus = () => page.evaluate(() => { const a = document.activeElement; return a.id || [a.dataset.ptg, a.dataset.v || a.dataset.emp || ''].join(':'); });
            const button = name => page.getByRole('button', { name, exact: true });
            return { context, page, errors, calls, writes, state, shot, tiles, flat, focus, button };
        };

        for (const [width, height] of [[1920, 1080], [1280, 900], [900, 900], [390, 844], [320, 640]]) {
            const { context, page, errors, calls, writes, shot, tiles, flat, focus, button } = await open(width, height), wide = width > 760;
            equal(calls.map(c => c.split('?')[0]), ['/dashboard/equipe/pointages'], 'Only the clockings are read');
            equal(await page.locator('.page-tabs .is-on').innerText(), 'Pointages', 'Its tab');
            equal(await tiles(), ['43 h 00', '33 h 37', '1', '2'], 'The day in four tiles');
            check((await page.locator('.ptg-tuiles .card').evaluateAll(L => L.map(e => Math.round(e.getBoundingClientRect().width)))).every((w, i, A) => Math.abs(w - A[0]) <= 1), 'Equal tiles');
            equal(await page.locator('.ptg-tab tbody tr').count(), 7, 'Everyone');
            check(await button('Valider le jour').isDisabled(), 'Not before the corrections');
            equal(await page.locator('.ptg-corriger').count(), 2, 'Two to correct');
            equal(await page.locator('.ptg-tab td:nth-child(3)').first().isVisible(), wide, 'Planned hours when there is room');
            equal(await flat(), 0, 'No sideways scroll'); await shot('jour');

            await page.selectOption('#ptg-personne', '88');
            await button('Ajouter un pointage').click();
            equal(await focus(), 'ptg-de', 'Off-schedule addition opens directly on the hours');
            equal(await page.locator('#ptg-nom').innerText(), 'Luc Martin', 'Person without schedule');
            equal(await page.locator('[data-ptg="mode"]').count(), 0, 'No absence for an unscheduled person');
            await page.fill('#ptg-de', '14:00'); await page.fill('#ptg-a', '06:00');
            equal(await page.locator('#ptg-duree').innerText(), '16 h 00, départ le lendemain', 'Sixteen hours overnight');
            await page.keyboard.press('Escape');
            check(await page.locator('#ptg-personne').evaluate(e => document.activeElement === e), 'Return to the picker');

            // A forgotten departure: straight to the missing hour.
            await page.locator('.ptg-corriger').first().click();
            equal(await focus(), 'ptg-a', 'The missing hour'); equal(await page.locator('#ptg-nom').innerText(), 'Inès <Dubois>', 'Her name, as text');
            check(await button('Enregistrer').isDisabled(), 'Nothing to save yet');
            await page.keyboard.type('700'); await page.keyboard.press('Tab'); check((await page.locator('#ptg-duree').innerText()).includes('doit suivre'), 'Not before the arrival');
            await page.locator('#ptg-a').fill('1534'); await page.keyboard.press('Enter');
            equal(await page.locator('#ptg-a').inputValue(), '15:34', 'Typed without the colon'); equal(await page.locator('#ptg-duree').innerText(), '8 h 06', 'What it makes'); equal(await focus(), 'motif:oubli', 'Then the reason');
            await shot('tiroir');
            const box = await page.locator('.ptg-tiroir').boundingBox(); check(box.y === 0 && Math.round(box.x + box.width) === width && box.height === height, 'The drawer covers its side: ' + JSON.stringify(box));
            await button('Oubli').click(); equal(await focus(), 'enregistrer:', 'Then save'); await page.keyboard.press('Enter');
            await page.waitForSelector('.ptg-tiroir', { state: 'detached' }); await page.waitForFunction(() => document.querySelectorAll('.ptg-corriger').length === 1);
            check(/^[a-f0-9]{40}$/.test(writes[0][2].operation), 'A number for the write'); delete writes[0][2].operation;
            equal(writes[0], ['PATCH', '/dashboard/equipe/pointages', { shop: 3, id: 102, version: 's2', date: DAY, de: '07:28', a: '15:34', motif: 'oubli' }], 'What is sent');
            equal(await focus(), 'ouvrir:6', 'The next one to correct');

            // Nobody came: an absence.
            await page.keyboard.press('Enter'); equal(await focus(), 'mode:heures', 'First the question');
            await button('Absence').first().click(); equal(await focus(), 'enregistrer:', 'Nothing more to say'); await page.keyboard.press('Enter');
            await page.waitForFunction(() => !document.querySelector('.ptg-corriger, .ptg-tiroir')); equal(writes[1][1], '/dashboard/equipe/pointages/absence', 'Sent');
            equal(await tiles(), ['43 h 00', '41 h 43', '1', '0'], 'Counted'); equal(await focus(), 'valider:', 'Then the day');
            await page.keyboard.press('Enter'); await page.getByText('Jour validé').waitFor(); equal([writes[2][2].statut, writes[2][2].version], ['valide', 'd1'], 'Validated as seen');
            equal(await page.locator('.ptg-tab tbody button').count(), 0, 'Nothing to change in a validated day'); await shot('valide');
            await button('Rouvrir').click(); await button('Valider le jour').waitFor(); equal(writes[3][2].statut, 'ouvert', 'Opened again');

            // The week.
            await button('Semaine').click(); await page.waitForSelector('.ptg-sem');
            equal(await page.locator('.ptg-sem tfoot td').allInnerTexts().then(L => L.slice(0, 7)), ['Validé', 'Validé', 'Validé', 'Validé', 'À valider', 'Validé', '–'], 'The state of each day');
            check(calls.at(-1).includes('du=2026-12-14&jours=7'), 'Monday to Sunday'); equal(await flat(), 0, 'The table scrolls, not the page'); if (width < 860) { check(await page.locator('.ptg-carte').evaluate(e => { e.scrollLeft = 999; const x = e.scrollLeft; e.scrollLeft = 0; return x; }) > 0, 'And it does scroll'); } await shot('semaine');
            await page.locator('.ptg-sem tfoot button').nth(4).click(); await page.waitForSelector('.ptg-tuiles'); check((await page.locator('.eqp-nav').innerText()).includes('Vendredi 18 décembre 2026'), 'Back to the day');
            await page.getByRole('button', { name: 'Jour suivant' }).click(); await page.waitForFunction(() => document.querySelector('.ptg-tab')); equal(await focus(), 'pas:', 'The focus stays on the arrow'); check(calls.at(-1).includes('du=2026-12-19&jours=1'), 'The next day');
            equal(errors, [], 'No script error'); await context.close();
        }

        // A late register close and a skipped local hour are visible to the manager.
        {
            const transition = Date.parse(DAY + 'T01:00:00Z') / 1000;
            const { context, page, button } = await open(1280, 900, {
                revision: 'close_conflict', offsets: [[0, 3600], [transition, 7200]],
            });
            check(await page.getByText(/La caisse a fermé/).isVisible(), 'A preserved correction requires review');
            await page.selectOption('#ptg-personne', '88'); await button('Ajouter un pointage').click();
            await page.fill('#ptg-de', '02:30'); await page.fill('#ptg-a', '06:00');
            await button('Oubli').click();
            check(await button('Enregistrer').isDisabled(), 'Missing clock hour');
            await page.fill('#ptg-de', '01:00');
            equal(await page.locator('#ptg-duree').innerText(), '4 h 00', 'Actual elapsed time across clock change');
            await context.close();
        }

        for (const [width, height] of [[1920, 1080], [390, 844]]) {
            const transition = Date.parse(DAY + 'T01:00:00Z') / 1000;
            const lines = base();
            Object.assign(lines[0].pointages[0], { de: '02:50', a: '02:15', entree: transition - 600, sortie: transition + 900, minutes: 25 });
            const { context, page, button, shot } = await open(width, height, { lines, offsets: [[0, 7200], [transition, 3600]] });
            equal(await page.locator('.ptg-passage').allInnerTexts(), ['Arrivée au 1er passage', 'Départ au 2e passage'], 'Disambiguate the saved hours in the list');
            await page.selectOption('#ptg-personne', '88'); await button('Ajouter un pointage').click();
            await page.fill('#ptg-de', '02:50'); await page.fill('#ptg-a', '02:15');
            const preview = page.locator('#ptg-duree');
            equal(await preview.innerText(), '0 h 25', 'First entry and second departure on a clock rollback');
            check((await page.locator('[data-occurrence]').first().boundingBox()).height >= 44, 'Touch target for repeated hour');
            await shot('fold');
            await page.fill('#ptg-de', '01:45');
            await page.selectOption('[data-occurrence="a"]', '1');
            equal(await preview.innerText(), '0 h 30', 'Earlier passage');
            await page.selectOption('[data-occurrence="a"]', '2');
            equal(await preview.innerText(), '1 h 30', 'Later passage');
            await page.fill('#ptg-a', '04:00');
            equal(await page.locator('[data-occurrence]').count(), 0, 'No ambiguity for ordinary hours');
            await context.close();
        }

        // Without an answer, the same number goes again; a change made elsewhere is read again.
        {
            const { context, page, writes, state, button, focus, errors } = await open(1280, 900);
            state.fail = [504, { error: 'x', incertain: true, relire: true }, true];
            const save = async () => { await page.locator('#ptg-a').fill('15:34'); await button('Oubli').click(); await button('Enregistrer').click(); };
            await page.locator('.ptg-corriger').first().click(); await save(); await page.getByText('rien ne sera compté deux fois').waitFor();
            await button('Enregistrer').click(); await page.waitForSelector('.ptg-tiroir', { state: 'detached' }); equal(writes[0][2].operation, writes[1][2].operation, 'The same number');
            await page.getByRole('button', { name: /^Corriger 05:56/ }).click(); await button('Erreur').click();
            state.fail = [504, {}, true]; await button('Enregistrer').click(); await page.getByText('rien ne sera compté deux fois').waitFor(); state.fail = [503, { error: 'x', motif: 'panne', incertain: true }, true];
            await button('Enregistrer').click(); await page.waitForFunction(() => document.querySelector('.ptg-enr:not(:disabled)')); await button('Enregistrer').click(); await page.waitForSelector('.ptg-tiroir', { state: 'detached' });
            equal(new Set(writes.slice(2, 5).map(w => w[2].operation)).size, 1, 'Cut by a gateway, then not sent: still the same number'); writes.splice(2, 3);
            state.fail = [422, { error: 'TF Buddy refuse ces heures.', relire: false }, true];
            await page.getByRole('button', { name: /^Corriger 08:57/ }).click(); equal(await focus(), 'ptg-de', 'Other hours can be corrected too');
            await button('Erreur').click(); await button('Enregistrer').click(); await page.getByText('refuse ces heures').waitFor(); await button('Enregistrer').click(); await page.waitForSelector('.ptg-tiroir', { state: 'detached' });
            check(writes[2][2].operation !== writes[3][2].operation, 'A refusal is over: a new number');
            state.fail = [409, { error: 'Ce jour est déjà validé.', motif: 'day_validated', relire: true }, true]; state.status = 'valide';
            await page.locator('.ptg-corriger').first().click(); await button('Absence').click(); await button('Enregistrer').click(); await page.getByText('Ce jour est déjà validé.').waitFor();
            equal(await page.locator('.ptg-tiroir').count(), 0, 'The drawer closes'); equal(await page.locator('.ptg-valide').count(), 1, 'And the day is the one of TF Buddy');
            equal(errors, [], 'No script error'); await context.close();
        }
        // An answer that comes while someone types waits for the drawer; an expired session says what to do.
        {
            const { context, page, state } = await open(1280, 900);
            state.slow = 600; await page.evaluate(() => { window.DashPointages.relire(); }); await page.locator('.ptg-corriger').first().click(); await page.keyboard.type('15'); await page.waitForTimeout(900); await page.keyboard.type('34');
            equal(await page.locator('#ptg-a').inputValue(), '1534', 'Nothing typed is lost'); state.slow = 0;
            await page.evaluate(() => { window.DashTfb.fetch = () => Promise.reject(Object.assign(new Error('Votre session a expiré : rechargez la page.'), { code: 401 })); });
            await page.locator('[data-ptg="motif"]').first().click(); await page.locator('.ptg-enr').click(); await page.getByText('rechargez la page').waitFor(); checks++; await context.close();
        }
        // A person worked only the afternoon. Offer the free morning without altering that session.
        for (const [width, height] of [[1920, 1080], [390, 844]]) {
            const l = base()[0];
            l.services = [{ de: '09:00', a: '13:00' }, { de: '14:00', a: '18:00' }];
            Object.assign(l, { etat: 'a_l_heure', prevu: 480, retard: 0 });
            Object.assign(l.pointages[0], { de: '14:00', a: '18:00', minutes: 240 });
            const { context, page, button, writes, shot } = await open(width, height, { lines: [l] });
            check(await button('Valider le jour').isEnabled(), 'Partial day is allowed');
            const add = button('Ajouter un pointage de Noé Lambert');
            await add.click();
            equal(await page.locator('.ptg-heures input').evaluateAll(fields => fields.map(e => e.value)), ['09:00', '13:00'], 'Offer only the unrecorded shift');
            await page.keyboard.press('Escape');
            check(await add.evaluate(e => e === document.activeElement), 'Return to the exact action');
            equal(writes, [], 'No write on Escape');
            await shot('split');
            await button('Semaine').click();
            await page.waitForSelector('.ptg-sem');
            check(await page.locator('.ptg-sem thead [aria-current="date"]').evaluate(e => {
                const bounds = e.getBoundingClientRect();
                return bounds.left >= e.closest('tr').querySelector('th').getBoundingClientRect().right && bounds.right <= innerWidth;
            }), 'The selected day is in view');
            check(await page.locator('.ptg-carte').evaluate(e => {
                e.scrollLeft = e.scrollWidth;
                return Math.abs(e.querySelector('tbody th').getBoundingClientRect().left - e.getBoundingClientRect().left) < 3;
            }), 'The name stays next to weekly totals');
            await context.close();
        }
        {
            const l = base()[0];
            l.pointages.push({ ...l.pointages[0], id: 777, de: '22:00', a: '06:00', lendemain: true, minutes: 480 });
            const { context, page, button, shot } = await open(1920, 1080, { lines: [l] });
            const night = button('Corriger 22:00–06:00 (lendemain) de Noé Lambert');
            await night.click();
            await page.keyboard.press('Escape');
            check(await night.evaluate(e => e === document.activeElement), 'Return to the second session');
            check(await page.locator('.ptg-ech').innerText().then(s => s.includes('+1')), 'The timeline continues after midnight');
            await shot('night');
            await context.close();
        }

        {
            const lines = base().slice(0, 2);
            Object.assign(lines[0], { etat: 'corrige', retard: 17 });
            Object.assign(lines[1], { etat: 'corrige', services: [], horsPlanning: true });
            const { context, page } = await open(390, 844, { lines });
            const states = await page.locator('.ptg-e').allInnerTexts();
            check(states[0].includes('Corrigé') && states[0].includes('Retard 17 min'), 'A correction keeps the lateness visible');
            check(states[1].includes('Corrigé') && states[1].includes('Hors planning'), 'Show corrected off-plan work');
            await context.close();
        }

        {
            const { context, page, calls } = await open(1280, 900, { withoutDate: true });
            check(calls.at(-1).includes('du=' + TODAY), 'When no date was requested, open today in the shop');
            equal(await page.locator('[data-ptg="auj"]').count(), 0, 'Today selected without the browser clock');
            await context.close();
        }
        // Keyboard: Escape gives the focus back, Tab stays in the drawer.
        {
            const { context, page, focus } = await open(1280, 900);
            await page.locator('.ptg-corriger').first().click(); for (let i = 0; i < 12; i++) { await page.keyboard.press('Tab'); }
            check(await page.evaluate(() => !!document.activeElement.closest('.ptg-tiroir')), 'Tab stays inside'); await page.keyboard.press('Escape');
            equal([await page.locator('.ptg-tiroir').count(), await focus()], [0, 'ouvrir:3'], 'Escape'); await context.close();
        }
        // TF Buddy has no route yet; and the other tabs still work from here.
        for (const [width, height] of [[1920, 1080], [390, 844]]) {
            const { context, page, calls, tiles, shot, flat, errors } = await open(width, height, { absent: true });
            equal(await tiles(), ['43 h 00', '–', '–', '–'], 'Planned hours only'); check(await page.getByText('ne transmet pas encore').isVisible(), 'And why');
            equal(await page.locator('.ptg-tab tbody button, .btn--primary').count(), 0, 'Nothing to press'); check(!(await page.locator('.ptg-tab').innerText()).includes('Pas pointé'), 'Nobody is called missing');
            equal(await flat(), 0, 'No sideways scroll'); await shot('attente');
            await page.locator('[data-eqp-onglet="planning"]').click(); await page.locator('.eqp-pbar').getByText('Ajouter un service').waitFor(); check(calls.some(c => c.startsWith('/dashboard/equipe/carte')), 'The team is read when its tab opens');
            await page.locator('[data-eqp-onglet="pointages"]').click(); await page.waitForSelector('.ptg-tuiles'); equal(await page.evaluate(() => window.tabs), ['planning', 'pointages'], 'The address follows');
            equal(errors, [], 'No script error'); await context.close();
        }
        console.log(`Team attendance: ${checks} browser checks passed`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
