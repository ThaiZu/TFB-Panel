// Products > Stock, on a computer and on a phone, with the page's own script and styles; TF Buddy's answers are fixtures.
// Run: node tests/browser/products-stock.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const product = (id, nom, stock, more = {}) => ({ id, nom, piece: true, suivi: true, stock, reserve: 0, dispo: Math.max(0, stock), initialise: '2026-09-02 07:10:00', mouvement: String(500 + id), ...more });
const PRODUCTS = [
    product(1, 'Baguette', 8), product(2, 'Chausson <b>', 0), product(3, 'Croissant', 3), product(4, 'Pain au chocolat', 14, { reserve: 2, dispo: 12 }),
    product(5, 'Tarte au sucre', -2), product(6, 'Cake', null, { initialise: null }), product(7, 'Quiche', 1.2, { piece: false }), product(8, 'Sac', 0, { suivi: false }),
];
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}</style><body style="margin:0;padding:16px"><div id="sd"></div><script>
window.posts=[];window.answers=[];window.connected=true;window.products=${JSON.stringify(PRODUCTS).replace(/</g, '\\u003c')};
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
window.DashTfb={esc,adresses:{produits:'#',developpement:'#'},client:()=>({entetes:{},connecte:()=>window.connected,connecter(){},attente:t=>'<p>'+esc(t)+'</p>',refus:t=>'<p>'+esc(t)+'</p>',
 get:async()=>{const f=window.products.filter(p=>p.suivi);return {ok:true,produits:structuredClone(window.products),resume:{n:f.length,jamais:f.filter(p=>p.initialise===null).length,vides:f.filter(p=>p.initialise!==null&&p.dispo<=0).length,reserves:1}};},
 post:async(action,body)=>{window.posts.push([action,body]);const refusal=window.answers.shift();if(refusal)throw Object.assign(Error(refusal.error),{corps:refusal});const p=window.products.find(x=>x.id===body.id),avant=p.stock;p.stock=p.dispo=+body.compte;p.initialise??='2026-12-28';return {ok:true,nom:p.nom,stock:p.stock,avant};}})};
</script><script>${read('js/shop-dashboard/products.js')}</script><script>document.getElementById('sd').append(window.DashProduits.racine(3,{apiBase:'',onglet:'stock'}));</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        for (const [name, width] of [['computer', 1000], ['phone', 390]]) {
            const page = await browser.newPage({ viewport: { width, height: 844 } }), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', error => errors.push(error.message));
            await page.setContent(html); await page.waitForSelector('.pdt-stock');
            const names = () => page.locator('.pdt-stock .pdt-nom').allInnerTexts(), save = page.locator('[data-act=compte-ok]'), field = page.locator('#pdt-compte'), box = page.locator('[data-champ=sconf]');
            const correct = id => page.click(`[data-act=compter][data-id="${id}"]`);
            equal(await names(), ['Chausson <b>', 'Tarte au sucre', 'Baguette', 'Croissant', 'Pain au chocolat', 'Cake', 'Quiche'], 'Gone from the till first');
            equal(await page.locator('.pdt-stock .cai-ko').allInnerTexts(), ['Plus en caisse', 'Plus en caisse'], 'Said in words');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `stock-${name}.png`) });
            equal(await page.locator('.pdt-tel:visible').count(), width < 700 ? 4 : 0, 'The stock is written once');
            check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No sideways scroll on ' + name);
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `stock-${name}.png`) });
            const columns = () => page.locator('.pdt-stock th').evaluateAll(list => list.map(n => Math.round(n.getBoundingClientRect().x)));
            const before = await columns();
            await correct(2);
            equal(await columns(), before, 'The columns stay where they are');
            equal([await field.inputValue(), await save.isDisabled()], ['0', true], 'The same number is not a correction');
            for (let i = 0; i < 6; i++) await page.click('[data-act=compte-plus]');
            equal([await field.inputValue(), await save.isEnabled(), await box.count()], ['6', true, 0], 'Six, nothing to tick');
            await field.fill('150');
            equal([await save.isDisabled(), await box.count()], [true, 1], 'A number far from the stock is asked');
            if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, `stock-${name}-ask.png`) });
            await box.check(); check(await save.isEnabled(), 'Confirmed');
            await page.click('[data-act=compte-moins]'); equal([await field.inputValue(), await save.isDisabled()], ['149', true], 'Another number is asked again');
            for (const bad of ['', '-1', 'abc', '1,23456']) { await field.fill(bad); check(await save.isDisabled(), 'Refused: ' + bad); }
            await field.fill('6'); await save.click(); await page.waitForSelector('.pdt-stock .cai-ok');
            const [action, { cle, ...body }] = (await page.evaluate(() => window.posts))[0];
            equal([action, body], ['stock', { id: 2, compte: '6', confirme: 1, attendu: 0, attenduInit: '2026-09-02 07:10:00', attenduMouvement: '502' }], 'The number and what was read');
            check(/^[A-Za-z0-9_-]{16,100}$/.test(cle), 'One key for one count');
            equal([(await names())[0], await page.locator('.pdt-stock .cai-ok').innerText()], ['Chausson <b>', 'Stock corrigé'], 'Stays in place, said in words');
            await correct(5); equal([await field.inputValue(), await save.isEnabled()], ['0', true], 'A stock below zero starts from zero, and zero corrects it');
            await field.fill('12,25'); await field.press('Enter'); await page.waitForFunction(() => window.posts.length === 2);
            equal(await page.evaluate(() => [window.posts[1][1].compte, window.posts[1][1].attendu]), ['12.25', -2], 'Enter saves');
            await page.waitForFunction(() => !document.querySelector('#pdt-compte'));
            await page.evaluate(() => window.answers.push({ error: 'Le stock a bougé.', relire: true })); await correct(3); await field.fill('4'); await save.click();
            await page.waitForFunction(() => document.body.innerText.includes('Le stock a bougé.')); await page.waitForSelector('#pdt-compte');
            equal(await field.inputValue(), '4', 'After a refusal the number is still there');
            await page.click('[data-act=compte-annuler]'); equal(await field.count(), 0, 'Cancelled');
            equal(await page.locator('[data-act=compter][data-id="7"]').count(), 0, 'By weight: not counted here');
            await page.click('[data-act=sfiltre][data-v=nonsuivis]'); equal(await names(), ['Sac'], 'Not tracked');
            equal(errors, [], 'No page error');
            await page.close();
        }
        console.log(`Products stock: ${checks} checks passed`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
