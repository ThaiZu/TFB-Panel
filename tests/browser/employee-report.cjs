// The yearly report of a person in the real layout: a seller, a baker, a month that fails, another year, a phone. The answers are fixtures.
// Run: node tests/browser/employee-report.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const page = (who, lang = 'fr', view = 'report') => execFileSync('php', [path.join(root, 'tests/fixtures/employee_report.php'), who, lang, view], { encoding: 'utf8', maxBuffer: 1 << 26 });
const EMPTY = { minutes: 0, services: 0, ca: 0, tickets: 0, caHeures: 0, minutesVente: 0 };
/** Twelve different months; March has a day that was not read, May a sale on a day without a shift. */
function month(who, m) {
    const n = +m.slice(5), base = { mois: m, planningLu: true, ventesLues: true, nonLus: 0 };
    if (m < '2026-01') return { ...base, ...EMPTY, equipe: { ca: 0, tickets: 0, caHeures: 0, minutesVente: 0 } };
    const minutes = (120 + n * 2) * 60, ca = who === 'seller' ? 11000 + n * 310 : 0, tickets = who === 'seller' ? 900 + n * 13 : 4;
    return { ...base, nonLus: n === 3 && who === 'seller' ? 1 : 0, minutes, services: 18 + n % 4, ca, tickets, caHeures: n === 5 && ca ? ca - 240 : ca, minutesVente: minutes, equipe: { ca: 46000, tickets: 3700, caHeures: 46000, minutesVente: 540 * 60 } };
}
const NOTES = { lues: true, homonyme: false, evaluations: [['2026-11-17', 5, 'Très bon accueil <img src=x onerror=alert(1)>'], ['2026-10-02', 4, ''], ['2026-09-08', 4, 'Caisse juste, vitrine à soigner en fin de journée.'], ['2026-08-22', 3, ''],
    ['2026-06-11', 4, ''], ['2026-04-03', 5, ''], ['2026-02-14', 4, ''], ['2025-12-01', 1, 'Ancienne note']].map(([date, note, mot], i) => ({ id: i + 1, service: i + 1, date, de: '07:30', a: '14:00', note, mot, par: 'Sarah Claes' })) };

let checks = 0;
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const flat = s => s.replace(/[\u00a0\u202f]/g, ' ').replace(/\s+/g, ' ').trim();

(async () => {
    const browser = await chromium.launch({ args: ['--no-sandbox'] });
    try {
        const open = async (who, { width = 1920, height = 1080, lang = 'fr', view = 'report', query = '', fail = {}, notes = NOTES } = {}) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 }), p = await context.newPage(), errors = [], calls = [];
            const state = { fail }; const html = page(who, lang, view);
            p.setDefaultTimeout(8000); p.on('pageerror', e => errors.push(e.message));
            await context.route('**/*', async route => {
                const u = new URL(route.request().url());
                if (u.pathname.startsWith('/panel/assets/')) { const f = path.join(root, 'public/assets', decodeURIComponent(u.pathname.slice(14))); return fs.existsSync(f) ? route.fulfill({ path: f }) : route.fulfill({ status: 404, body: '' }); }
                if (u.pathname.includes('/personne/rapport')) {
                    calls.push(u.searchParams.get('mois') || 'notes');
                    const m = u.searchParams.get('mois');
                    if (state.fail[m || 'notes']) return route.fulfill({ status: 502, json: { error: 'fixture' } });
                    return route.fulfill({ json: m ? month(who, m) : notes });
                }
                if (u.pathname.endsWith('/report/pdf')) { calls.push('pdf ' + u.search); return state.fail.pdf ? route.fulfill({ status: 502, json: { error: 'fixture' } }) : route.fulfill({ status: 200, contentType: 'application/pdf', headers: { 'Content-Disposition': 'attachment; filename="Rapport_Renard-Camille_2026.pdf"' }, body: '%PDF-1.7' }); }
                if (u.pathname.startsWith('/panel/ajax/')) return route.fulfill({ json: {} });
                return u.hostname === 'panel.test' ? route.fulfill({ contentType: 'text/html', body: html }) : route.abort();
            });
            await p.goto('https://panel.test/panel/employees/7/report' + query);
            if (view === 'report') await p.waitForSelector('[data-tiles][aria-busy=false]');
            const shot = async name => { if (process.env.SHOTS) { await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(250); await p.screenshot({ path: path.join(process.env.SHOTS, name + '.png'), fullPage: name.endsWith('full') }); } };
            return { p, errors, calls, state, shot, tiles: async () => (await p.locator('.fb-kpi').allInnerTexts()).map(flat), row: async i => (await p.locator('[data-table] tbody tr').nth(i).locator('td').allInnerTexts()).map(flat),
                foot: async () => Promise.all((await p.locator('[data-table] tfoot tr').all()).map(async r => (await r.locator('td').allInnerTexts()).map(flat))), wide: () => p.evaluate(() => document.documentElement.scrollWidth - innerWidth) };
        };

        // The seller.
        let s = await open('seller');
        equal(s.calls.filter(c => c !== 'notes').length, 12, 'One request per month'); equal(s.calls.filter(c => c !== 'notes')[0], '2026-12', 'The latest month first');
        const ca = 12 * 11000 + 78 * 310, hours = 12 * 120 + 78 * 2, tickets = 12 * 900 + 78 * 13;
        const fr = (n, d = 0) => flat(n.toLocaleString('fr', { minimumFractionDigits: d, maximumFractionDigits: d }));
        const tiles = await s.tiles();
        equal(tiles.length, 5, 'Five tiles');
        check(tiles[0].includes(`${fr(ca)} €`) && tiles[0].includes(`${fr(tickets)} tickets`), 'Takings and tickets of the year: ' + tiles[0]);
        check(tiles[1].includes(`${fr((ca - 240) / hours)} €`) && tiles[1].includes('équipe 85 €'), 'Takings per hour, next to the team: ' + tiles[1]);
        check(tiles[2].includes(`${fr(ca / tickets, 2)} €`) && tiles[2].includes('équipe 12,43 €'), 'The average ticket: ' + tiles[2]);
        check(tiles[3].includes(`${fr(hours)} h`) && tiles[3].includes(`${fr(hours * 19.5)} €`), 'Hours and their cost: ' + tiles[3]);
        check(tiles[4].includes('4,1') && tiles[4].includes('7 éval.'), 'The rating of the year only: ' + tiles[4]);
        equal(await s.row(0), ['Janvier', '19', '122,0', '2 379 €', '11 310 €', '93 €', '913', '12,39 €', '—'], 'A month');
        equal((await s.foot()).map(r => r[0]), ['Total', 'Équipe de vente'], 'Total and team');
        equal((await s.foot())[0].slice(4, 8), [`${fr(ca)} €`, `${fr((ca - 240) / hours)} €`, fr(tickets), `${fr(ca / tickets, 2)} €`], 'The total divides the sums');
        check((await s.p.locator('[data-basis]').innerText()).includes('hors CA / heure'), 'The sales outside the planning are said');
        check(flat(await s.p.locator('[data-unread]').innerText()).startsWith('1 j. de vente pas lus'), 'The day that is missing is said');
        equal(await s.p.locator('.er-note').count(), 6, 'Six evaluations'); equal(await s.p.locator('.er-note img, .er-head h4 b').count(), 0, 'Names and words are text');
        await s.shot('seller-1920'); await s.shot('seller-1920-full');
        const marks = async () => (await s.p.locator('.er-line li').allInnerTexts()).map(flat);
        const line = await marks();
        equal(line.length, 12, 'Twelve months in the line'); equal([line[0], line[1], line[10]], ['Janv.', '14 4 Févr.', '17 5 Nov.'], 'An evaluation above its month, with its day'); equal(line[11], 'Déc. meilleur CA/h', 'The best month');
        await s.p.locator('.er-mark').first().click(); equal(await s.p.evaluate(() => document.activeElement.innerText.replace(/\s+/g, ' ').slice(0, 7)), '14 févr', 'A mark leads to its evaluation');
        await s.p.reload(); await s.p.waitForSelector('[data-tiles][aria-busy=false]');
        const [file] = await Promise.all([s.p.waitForEvent('download'), s.p.click('[data-pdf]')]);
        equal([file.suggestedFilename(), s.calls.at(-1)], ['Rapport_Renard-Camille_2026.pdf', 'pdf ?year=2026'], 'The PDF of the year shown');
        s.state.fail = { pdf: 1 }; await s.p.click('[data-pdf]'); await s.p.waitForFunction(() => document.querySelector('[data-pdf-error]').textContent); equal([await s.p.locator('[data-pdf-error]').innerText(), await s.p.locator('[data-pdf]').isDisabled()], ['Le PDF n’a pas pu être créé.', false], 'A PDF that fails is said, and can be asked again'); s.state.fail = {};
        await s.p.click('[data-all-notes]'); equal(await s.p.locator('.er-note').count(), 7, 'Then all of them');
        const widths = await s.p.locator('.fb-kpi').evaluateAll(l => l.map(x => Math.round(x.getBoundingClientRect().width))); equal(new Set(widths).size, 1, 'Equal tiles');
        equal(await s.p.evaluate(() => { const c = document.querySelector('.er-line-card'); return Math.round(c.nextElementSibling.getBoundingClientRect().top - c.getBoundingClientRect().bottom); }), 20, 'Room between the line and the table'); equal(await s.wide(), 0, 'Nothing overflows'); equal(await s.p.locator('[data-year="1"]').isDisabled(), true, 'No year to come');
        await s.p.click('[data-year="-1"]'); await s.p.waitForFunction(() => document.querySelector('[data-tiles]').getAttribute('aria-busy') === 'false');
        equal([await s.p.locator('[data-year-label]').innerText(), new URL(s.p.url()).search], ['2025', '?year=2025'], 'The year before'); equal((await s.tiles()).length, 4, 'A year without sales'); equal(await s.p.locator('.er-note').count(), 1, 'Its own evaluation');
        const before = s.calls.length; await s.p.click('[data-year="1"]'); await s.p.waitForTimeout(100); equal(s.calls.length, before, 'A year already read is not read again'); equal(s.errors, [], 'No script error');

        // The baker: four tickets a month do not make a seller.
        s = await open('baker', { notes: { lues: true, homonyme: false, evaluations: [] } });
        equal((await s.p.locator('[data-table] th').allInnerTexts()).length, 5, 'No sales column'); equal(await s.p.locator('.er-mark, .er-line small').count(), 0, 'Nothing above the line of the year'); equal((await s.tiles()).length, 4, 'Four tiles'); equal((await s.foot()).length, 1, 'No team line'); equal(flat(await s.p.locator('[data-basis]').innerText()), 'Heures du planning, jusqu’au 29 décembre. Coût au taux horaire actuel.', 'Nothing about sales under the table');
        equal(flat(await s.p.locator('[data-ratings]').innerText()), 'Aucune évaluation en 2026.', 'No evaluation'); await s.shot('baker-1920');

        // A month with many evaluations is one average, in the line of the year.
        s = await open('seller', { notes: { ...NOTES, evaluations: [5, 4, 4, 2, 5].map((note, i) => ({ id: i + 1, date: `2026-07-${String(20 - i).padStart(2, '0')}`, de: '07:30', a: '14:00', note, mot: '', par: 'Sarah Claes' })) } });
        equal([flat((await s.p.locator('.er-line li').allInnerTexts())[6]), await s.p.locator('.er-mark').count()], ['× 5 4,0 Juil.', 1], 'Five evaluations, one mark');

        // A month and the evaluations fail, then answer.
        s = await open('seller', { fail: { '2026-06': 1, notes: 1 } });
        equal((await s.row(5)).slice(0, 2), ['Juin', 'pas lu'], 'A month that failed is said, never a zero'); check((await s.p.locator('[data-unread]').innerText()).includes('juin'), 'And named under the table');
        check((await s.p.locator('[data-ratings]').innerText()).includes('pas lu'), 'So are the evaluations'); await s.shot('failed-1920');
        s.state.fail = {}; s.calls.length = 0; await s.p.click('[data-retry]'); await s.p.waitForFunction(() => document.querySelector('[data-tiles]').getAttribute('aria-busy') === 'false');
        equal(s.calls.sort(), ['2026-03', '2026-06'], 'Only what is missing is read again'); equal((await s.row(5))[0] + (await s.row(5))[2], 'Juin132,0', 'The month is there');
        await s.p.click('[data-retry-notes]'); await s.p.waitForSelector('.er-note'); checks++;

        // A namesake, a phone, the other languages, the way in.
        s = await open('seller', { notes: { ...NOTES, homonyme: true } }); equal(await s.p.locator('[data-namesake]').isVisible(), true, 'A namesake at the till is said');
        for (const width of [1280, 768, 390]) { s = await open('seller', { width, height: 844 }); equal(await s.wide(), 0, `Nothing overflows at ${width}`); equal(s.errors, [], 'No script error'); await s.shot(`seller-${width}-full`); }
        for (const lang of ['nl', 'en', 'it', 'pl']) { s = await open('seller', { lang }); check(!/undefined|null|\{\w+\}/.test(await s.p.locator('#employee-report').innerText()), `Every text in ${lang}`); equal(s.errors, [], 'No script error'); }
        for (const view of ['overview', 'show']) { s = await open('seller', { view }); equal(await s.p.locator('a[href="/panel/employees/7/report"]').count(), 1, `The report opens from ${view}`); await s.shot(view + '-1920'); }
        console.log(`PASS (${checks} checks)`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
