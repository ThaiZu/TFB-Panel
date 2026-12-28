// Ventes par catégorie > Promotions, on a computer and on a phone, with the page's own script and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/sales-promotions.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const day = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Brussels' }).format(new Date());
const product = (id, nom, q, v) => ({ id: String(id), nom, q, v, c: v * 0.4, m: v * 0.54, taux: 57, part: 50, vHt: v / 1.06, mHt: v * 0.54, tauxHt: 57 });
const category = (nom, groupe, produits) => {
    const sum = k => produits.reduce((t, p) => t + p[k], 0), v = sum('v');
    return { nom, groupe, v, part: 25, c: v * 0.4, m: v * 0.54, taux: 57, refs: produits.length, q: sum('q'), vChiffre: v, nSans: 0, vSans: 0, vHt: v / 1.06, mHt: v * 0.54, tauxHt: 57, vChiffreHt: v / 1.06, vSansHt: 0, produits };
};
const STATS = { totaux: { ca: 1000, tickets: 80 }, heures: [], periodes: { bornes: [], jours: {} }, categories: [
    category('Pains', 'Boulangerie', [product(1, 'Baguette <b>', 100, 300), product(2, 'Pain doré', 20, 100)]),
    category('Croissants', 'Viennoiserie', [product(3, 'Croissant', 100, 150)]),
    category('Grandes tartes', 'Tartes', [product(4, 'Tarte au sucre', 10, 200), product(5, 'Tarte aux pommes', 5, 100)]),
    category('Boissons chaudes', 'Boissons', [product(6, 'Café', 50, 150)]),
] };
const PROMOTIONS = { aLire: 0, tickets: 14, v: 150, r: 37.5, q: 23.5,
    regles: [{ id: 5, nom: 'Happy hour <i>tartes', texte: '− 20 % · tous les jours', fois: 6, tickets: 5, q: 6, v: 96, r: 24 }, { id: 'x', nom: 'Autres remises', texte: 'sans nom', fois: 9, tickets: 9, q: 17.5, v: 54, r: 13.5 }],
    produits: { 4: { 5: [5, 80, 20, 5], x: [0.5, 8, 2, 1] }, 5: { 5: [1, 16, 4, 1] }, 3: { x: [17, 46, 11.5, 8] } } };
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, (m, f) => `url(data:font/otf;base64,${fs.readFileSync(path.join(root, 'fonts/franchise-ui', f)).toString('base64')})`)}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px"><div id="sd"></div><script>
window.calls=[];window.promotions=[];
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const answers={'/ventes/stats':${JSON.stringify(STATS).replace(/</g, '\\u003c')},'/exploitation/jour':{magasins:[{shopId:'3',ca:1000,tickets:80,categories:[]}]}};
window.DashTfb={esc,adresses:{},fetch:async url=>{const p=url.split('?')[0];window.calls.push(url);
 const a=p==='/ventes/promotions'?(window.promotions.length>1?window.promotions.shift():window.promotions[0]):answers[p];
 return a&&!a.status?{ok:true,status:200,json:async()=>structuredClone(a)}:{ok:false,status:502,json:async()=>({error:'TF Buddy ne répond pas'})};}};
</script><script>${read('js/shop-dashboard/figures.js')}</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (page, answers) => {
            await page.goto('https://panel.test/');
            await page.evaluate(([list]) => { window.promotions = list; document.getElementById('sd').append(window.DashChiffres.racine(3, { apiBase: '', vue: 'ops', nomShop: 'Test', aller() {} })); }, [answers]);
            await page.waitForSelector('[data-cvue]');
        };
        for (const [name, width, height] of [['computer', 1920, 1080], ['narrow', 1100, 900], ['phone', 390, 844]]) {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1 });
            await context.route('**/*', r => r.fulfill({ contentType: 'text/html', body: html }));
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            const asked = () => page.evaluate(() => window.calls.filter(c => c.startsWith('/ventes/promotions')));
            const card = page.locator('.db-card:has([data-cvue])');

            // The three tabs of the shop dashboard; nothing more is read before the tab is opened.
            await open(page, [PROMOTIONS]);
            equal(await page.locator('[data-cvue]').allInnerTexts(), ['Liste', 'Treemap', 'Promotions'], 'Three tabs');
            equal(await asked(), [], 'Not read before it is asked for');
            if (process.env.SHOTS) await card.screenshot({ path: path.join(process.env.SHOTS, `promo-${name}-liste.png`) });
            await page.click('[data-cvue=promo]'); await page.waitForSelector('.pr-bd');
            equal(await asked(), [`/ventes/promotions?vue=jour&date=${day}`], 'Read once');

            // The band, then the groups by share sold with a discount.
            const plain = s => s.replace(/[\s\u00a0\u202f]+/g, ' ').trim();
            equal((await page.locator('.pr-bd .k b').allInnerTexts()).map(plain), ['15 %', '37,50 €', '14 / 80'], 'The band');
            equal((await page.locator('.pr-tg').allInnerTexts()).map(plain), ['Happy hour <i>tartes ×6', 'Autres remises ×9'], 'The promotions, as text');
            equal(await page.locator('.db-acc.promo .db-al.g > .nom').evaluateAll(L => L.map(x => x.firstChild.textContent)), ['Tartes', 'Viennoiserie', 'Sans promotion aujourd’hui'], 'The groups');
            equal(await page.locator('.db-acc.promo .db-al.p > .nom').evaluateAll(L => L.map(x => x.firstChild.textContent)), ['Tarte au sucre', 'Tarte aux pommes'], 'The first category is open');
            equal(await page.locator('.db-al.u3').count(), 3, 'One line per promotion');
            check(/88,00 €/.test(plain(await page.locator('.db-al.p').first().textContent())), 'Both kinds of discounts of a product add up');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Nothing wider than the page');
            const [head, line] = await page.evaluate(() => ['.db-ent', '.db-al.g'].map(s => [...document.querySelectorAll(`.db-acc.promo ${s} > *`)].filter(x => x.offsetWidth).map(x => Math.round(x.getBoundingClientRect().right))).map(a => a.slice(0, 8)));
            equal(head, line.slice(0, head.length), 'The titles stand above their columns');
            if (process.env.SHOTS) await card.screenshot({ path: path.join(process.env.SHOTS, `promo-${name}.png`) });

            await page.locator('.db-acc.promo .db-al.g').first().click();
            await page.waitForSelector('.db-al.p', { state: 'detached' }); checks++; // A click closes the group.
            await page.locator('.db-acc.promo .db-al.g').nth(1).click();
            await page.waitForSelector('.db-acc.promo .db-al.c');
            equal(await page.locator('.db-acc.promo .db-al.c > .nom').evaluateAll(L => L.map(x => x.firstChild.textContent)), ['Croissants'], 'Another one opens');
            await page.click('[data-cvue=liste]');
            await page.waitForSelector('.db-acc:not(.promo)'); check(await page.locator('.db-acc.promo').count() === 0, 'Back to the list');

            // A period read in parts, then what cannot be read.
            await page.evaluate(() => localStorage.setItem('db.cVue', 'promo'));
            await open(page, [{ ...PROMOTIONS, aLire: 9 }, { ...PROMOTIONS, aLire: 2 }, { ...PROMOTIONS, aLire: 2 }]);
            await page.waitForSelector('.pr-bd');
            equal((await asked()).length, 3, 'Asked again as long as days are being read');
            equal(plain(await page.locator('.pr-sans').innerText()), '2 jours sans lecture des tickets : sans promotions.', 'The days that did not come are said');
            await open(page, [{ aLire: 0, tickets: 0, v: 0, r: 0, q: 0, regles: [], produits: {} }]); await page.waitForSelector('.pr-bd');
            equal(await page.locator('.pr-chips').innerText(), 'aucune promotion aujourd’hui', 'A day without promotion');
            await open(page, [{ status: 502 }]);
            await page.getByText('Promotions : TF Buddy ne répond pas').waitFor(); checks++; // The reason is said.
            equal(errors, [], 'No script error');
            await context.close();
        }
    } finally { await browser.close(); }
    console.log(`PASS: ${checks} checks`);
})().catch(error => { console.error(error); process.exit(1); });
