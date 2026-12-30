// New supplier order: the list and the photo tiles share quantities and totals; with the page's own scripts and styles, TF Buddy's answers are fixtures.
// Run: node tests/browser/supplier-order-tiles.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const row = (id, nom, cat, stock, aCommander, colis, prixColis, more) => ({ id, nom, cat, stock, mini: 0, aCommander, conso: aCommander + stock - ((more && more.clients) || 0), enRoute: 0, clients: 0, unite: 'pcs', colis, sansColis: false, prixColis, faux: false, actif: true, plafond: null,
    propose: Math.ceil(aCommander / colis), photo: `https://img.test/${id}.svg`, ...more });
const LINES = [row(1, 'Cake Marbré - 300g.', 'Cake 100g.', 165, 1, 15, 43.72, { clients: 1 }), row(2, 'Cookie Avoine Raisins et Noisette (cru)', 'Cookies', 0, 9, 54, 48.46), row(3, 'Cookie Caramel & Noix de Pecan - 100g.', 'Cookies', 0, 14, 54, 55.18, { photo: null }),
    row(4, 'Cookie Double Chocolat', 'Cookies', 0, 6, 54, 62.75, { photo: 'https://img.test/dead.svg' }), row(5, 'Duo Chocolat - 180⌀', 'Entremets - 190Ø', 12, 2, 6, 48.34, { clients: 2 }), row(6, 'Duo Framboise & Passion - 180⌀', 'Entremets - 190Ø', 12, 4, 6, 54.02, { clients: 3, mini: 6 }),
    row(7, 'Javanais Ind.', 'Entremets - Individuel', 0, 2, 24, 65.72, { plafond: 2 }), row(8, 'Merveilleux (30 pieces)', 'Entremets - Individuel', 0, 12, 30, 56.54, { actif: false }), row(9, 'Buche Chocolat & Praline - 16 cm', 'Noël', 12, 62, 12, 70.37, { clients: 6 }),
    row(10, 'Granola <b>Citron</b>', 'Granola', 40, 0, 20, 90.59), row(11, 'Sablé breton', 'Fond à garnir', 9, 0, 8, 35.64, { faux: true })];
const NEED = { ok: true, lignes: LINES, conditions: { jours: [2, 3, 4, 5, 6], delai: 0, minimum: null, paliers: [] }, parametres: { jours: 6, debut: '2026-12-30', ventes: 100, livraison: '2027-01-02', tenir: '2027-01-05' }, dates: ['2027-01-02'], suites: ['2027-01-05'], enRouteLu: true, demande: null, faux: 1, magasin: true };
const json = v => JSON.stringify(v).replace(/</g, '\\u003c');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, "url('/fonts/$1')")}
${read('css/app.css')}${read('css/franchise-ui/ui.css')}${read('css/franchise-ui/dashboard-shell.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><div id="sd"><div data-sd-screen></div></div>
<script type="application/json" id="sd-config">${json({ screen: 'supplier-orders', page: 'nouvelle', shop: 3, csrf: 'x', api: '/api', urls: {}, tabs: {}, logo: '' })}</script><script>
window.writes=[];window.reads=0;
window.fetch=async(url,o)=>{const u=new URL(url,'https://panel.test'),p=u.pathname,out=(a,s=200)=>({ok:s<300,status:s,redirected:false,url:String(u),json:async()=>structuredClone(a)});
 if(o&&o.method==='POST'){window.writes.push(JSON.parse(o.body));return out({ok:true});}
 if(p.endsWith('/achats/matieres'))return out({ok:true,matieres:[],fournisseurs:[{id:7,nom:'SLFood',n:11}]});
 if(p.endsWith('/achats/besoin')){window.reads++;return out(${json(NEED)});}
 if(p.endsWith('/achats/consommation'))return out({ok:true,jours:42,lignes:${json(LINES.map(l => ({ id: l.id, nom: l.nom, cat: l.cat, unite: 'pcs', vendu: 0, actuel: 0, propose: 0 })))}});
 if(p.endsWith('/achats/photos')){window.photoReads=(window.photoReads||0)+1;if(u.searchParams.get('recettes'))window.lots=(window.lots||0)+1;const n=window.lots||0,photos={3:'https://img.test/shop-3.svg',5:'https://img.test/shop-5.svg',6:'https://img.test/dead-6.svg'};if(n>1)photos[7]='https://img.test/main-7.svg';
  return location.search==='?none'||(location.search==='?stop'&&n)?out({error:'non'},502):out({ok:true,photos,reste:location.search==='?stuck'?30:Math.max(0,30-24*n)});}
 return out({ok:true,enCours:[],recues:[],demandes:[],demandesLues:true});};
</script><script>${read('js/shop-dashboard/panel.js')}</script><script>${read('js/shop-dashboard/purchases.js')}</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, width, height] of [['computer', 1920, 1080], ['narrow', 1000, 900], ['phone', 390, 844]]) {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, timezoneId: 'Europe/Brussels' });
            const asked = [];
            await context.route('**/*', r => {
                const url = r.request().url();
                if (/img\.test/.test(url)) { asked.push(url); return /dead/.test(url) ? r.fulfill({ status: 404, body: '' }) : r.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 60"><path fill="#ead9c3" d="M0 0h80v60H0z"/><ellipse cx="40" cy="34" rx="22" ry="13" fill="#9a6236"/></svg>' }); }
                const font = url.match(/\/fonts\/(.+)$/);
                return font ? r.fulfill({ path: path.join(root, 'fonts/franchise-ui', font[1]) }) : r.fulfill({ contentType: 'text/html', body: html });
            });
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', e => errors.push(e.message));
            const shot = async part => { if (process.env.SHOTS) { await page.screenshot({ path: path.join(process.env.SHOTS, `${name}-${part}.png`) }); } };
            const total = () => page.locator('.ach-nv-somme').innerText().then(t => t.replace(/\s+/g, ' '));
            const tile = id => page.locator(`.ach-tuile[data-id="${id}"]`);
            await page.goto('https://panel.test/');
            await page.locator('.ach-carte thead').waitFor();
            const first = await total();
            equal(await page.locator('.ach-tuile').count(), 0, 'The list is shown first');
            check(await page.evaluate(() => !window.photoReads), 'The list does not read the photos');
            await shot('list');

            await page.getByRole('button', { name: 'Photos', exact: true }).click();
            equal(await page.locator('.ach-tuile').count(), 9, 'One tile for each proposed line');
            equal(await total(), first, 'Same total in both views');
            await page.waitForFunction(() => document.querySelectorAll('.ach-tuile img').length === 8 && document.querySelector('.ach-tuile[data-id="6"] img')?.src.endsWith('/6.svg'));
            equal(await tile(5).locator('img').getAttribute('src'), 'https://img.test/shop-5.svg', 'The photo of the webshop comes first');
            equal(await tile(3).locator('img').getAttribute('src'), 'https://img.test/shop-3.svg', 'The webshop fills a missing photo');
            check(await tile(4).locator('.ach-tuile__photo svg').isVisible(), 'No photo, or a dead one: the icon');
            const boxes = await page.locator('.ach-tuile').evaluateAll(L => L.map(e => e.getBoundingClientRect()).map(b => [Math.round(b.left), Math.round(b.width), Math.round(b.right)]));
            equal(new Set(boxes.map(b => b[1])).size, 1, 'Equal tiles');
            equal(new Set(boxes.map(b => b[0])).size, { computer: 3, narrow: 3, phone: 2 }[name], 'Tiles side by side, two on a phone');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No sideways scroll');
            check(await page.locator('.ach-tuile').evaluateAll(L => L.every(e => { const r = e.getBoundingClientRect(); return [...e.querySelectorAll('.ach-tuile__pied > *')].every(x => x.getBoundingClientRect().right <= r.right); })), 'Nothing leaves its tile');
            await shot('photos');

            // The categories: what is shown, never what is ordered.
            const cat = v => page.locator('[data-champ="nvCat"]').selectOption(v);
            const shelves = () => page.locator('.ach-rayon').evaluateAll(L => L.map(s => [s.querySelector('h2').firstChild.textContent.trim(), [...s.querySelectorAll('.ach-tuile')].map(t => +t.dataset.id)]));
            const expected = L => [...new Set(L.map(l => l.cat))].map(c => [c, L.filter(l => l.cat === c).map(l => l.id)]);
            equal(await shelves(), expected(LINES.slice(0, 9)), 'A category, then its tiles');
            await cat('Cookies');
            equal(await page.locator('.ach-tuile').count(), 3, 'One category');
            check((await page.locator('.ach-nv-etapes button').nth(2).innerText()).includes('9 références') && await total() === first, 'The total keeps the whole order');
            await shot('category');
            await page.getByRole('button', { name: 'Liste', exact: true }).click();
            equal(await page.locator('.ach-carte tbody tr').count(), 3, 'The list follows the category');
            await page.getByRole('button', { name: 'Photos', exact: true }).click();
            await cat('');
            equal(await page.locator('.ach-tuile').count(), 9, 'All again');

            // Quantities: shared, capped, photos kept.
            for (const image of await page.locator('.ach-tuile img').all()) { await image.scrollIntoViewIfNeeded(); await image.evaluate(e => e.complete || new Promise(done => { e.onload = done; })); }   // the photos load when they come into view
            const before = asked.length;
            await page.evaluate(() => { document.querySelector('.ach-tuile[data-id="9"] img').kept = true; });
            await tile(9).getByLabel('Un de plus').click();
            check(await page.evaluate(() => document.querySelector('.ach-tuile[data-id="9"] img').kept === true), 'The photo stays in place');
            equal(asked.slice(before), [], 'No photo is asked again');
            await tile(7).getByLabel('Un de plus').click();
            check(await tile(7).getByLabel('Un de plus').isDisabled(), 'No more than the supplier has');
            await tile(2).getByLabel('Un de moins').click();
            check(await page.locator('.ach-tuile').count() === 9 && await tile(2).locator('.ach-tuile__pied > span').last().innerText() === '—', 'A line at zero keeps its place');
            await page.locator('[data-act="nv-tout"]').click();
            equal(await shelves(), expected(LINES), 'Show all: the other materials are tiles of their own category');
            check((await tile(10).innerText()).includes('Granola <b>Citron</b>'), 'Names are text');
            await shot('others');
            const cards = await total();
            await page.getByRole('button', { name: 'Tout mettre à 0' }).click();
            equal(await page.locator('.ach-tuile--zero').count(), 11, 'All at zero, still there');
            await page.getByRole('button', { name: 'Reprendre la proposition' }).click();
            equal(await total(), first, 'Back to what is proposed');
            await tile(9).getByLabel('Un de plus').click(); await tile(7).getByLabel('Un de plus').click(); await tile(2).getByLabel('Un de moins').click();
            equal(await total(), cards, 'The same changes give the same total');
            await page.getByRole('button', { name: 'Liste', exact: true }).click();
            equal(await total(), cards, 'Back to the list: same total');
            await shot('list-all');
            equal(await page.locator('input[data-champ="colis"][data-id="9"]').inputValue(), '7', 'Back to the list: same quantity');
            equal(await page.evaluate(() => window.reads), 1, 'The need is read once');

            // The choice is kept, and the order holds what the tiles say.
            await page.getByRole('button', { name: 'Photos', exact: true }).click();
            for (const n of [2, 3, 4]) { await page.locator('.ach-nv-suite .btn--primary').click(); await page.waitForSelector(`.ach-nv-etapes [data-id="${n}"][aria-current=step]`); }
            await page.locator('[data-act="nv-commander"]').click();
            await page.waitForFunction(() => window.writes.length === 1);
            const lignes = await page.evaluate(() => window.writes[0].lignes);
            check(lignes.length === 8 && lignes.find(l => l.matiere === 9).colis === 7 && lignes.find(l => l.matiere === 7).colis === 2 && !lignes.some(l => l.matiere === 2), 'The order holds the quantities of the tiles');
            await page.reload();
            await page.locator('.ach-tuile').first().waitFor();
            check(true, 'The photos open again');
            await page.goto('https://panel.test/?none');
            await page.waitForFunction(() => document.querySelectorAll('.ach-tuile img').length === 7);
            check(true, 'Without the webshop: the photos of the materials');
            // The recipes are read lot after lot; a refusal or a count that no longer goes down stops the reading.
            for (const [search, lots] of [['?lots', 2], ['?stuck', 1], ['?stop', 1]]) {
                await page.goto('https://panel.test/' + search);
                await page.waitForFunction(n => window.lots >= n, lots);
                await page.waitForTimeout(150);
                equal(await page.evaluate(() => window.lots), lots, 'As many readings as needed ' + search);
                check(await tile(3).locator('img').getAttribute('src') === 'https://img.test/shop-3.svg', 'The photos already found stay ' + search);
            }
            await page.goto('https://panel.test/?lots');
            await page.waitForFunction(() => document.querySelector('.ach-tuile[data-id="7"] img')?.getAttribute('src') === 'https://img.test/main-7.svg');
            check(true, 'The photo found by the main ingredient appears');
            await page.getByRole('button', { name: 'Stock minimum', exact: true }).click();
            const tout = page.locator('[data-act="nv-tout"]'); if (!await tile(11).count()) { await page.getByRole('button', { name: 'Photos', exact: true }).click(); if (!await tile(11).count()) { await tout.click(); } }
            check((await tile(11).innerText()).includes('minimum à corriger'), 'A filling minimum is told, only when ordering by the minimum');
            equal(errors, [], 'No script error');
            await context.close();
        }
        console.log(`PASS: supplier order tiles, ${checks} checks.`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
