// Offers: the past ones archived together, the drawer, the form and the record of the client; with the page's own scripts and styles, TF Buddy's answers are fixtures.
// Run: node tests/browser/offers.cjs   (SHOTS=<folder> keeps the pictures)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../../public/assets');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const NOW = '2026-12-28T10:00:00Z', PAST = 23;
const NAMES = ['Petit-déjeuner réunion', 'Anniversaire', 'Buffet de fin d’année', 'Plateaux conseil', 'Communion'];
const clients = {
    10: { id: 10, b2b: true, nom: 'SA AGC GLASS EUROPE', contact: '', tva: 'BE0413638187', rue: 'Avenue Jean Monnet 4', cp: '1348', ville: 'Louvain-la-Neuve', email: 'achats@agc.test', tel: '', langue: 'nl' },
    11: { id: 11, b2b: true, nom: 'Cabinet <b>', contact: '', tva: '', rue: 'Rue du Bois 1', cp: '6041', ville: 'Gosselies', email: '', tel: '', langue: '' },
    12: { id: 12, b2b: false, nom: 'Camille Dupont', contact: '', tva: '', rue: '', cp: '', ville: 'Gosselies', email: 'camille@test.test', tel: '', langue: 'fr' },
};
const line = (idProduit, nom, qte, pu) => ({ idProduit, nom, qte, pu, remiseValeur: null, remiseMontant: 0, remiseType: null, total: qte * pu, totalNet: qte * pu / 1.06, tva: 6, puNet: pu / 1.06 });
const offer = (id, nom, client, jour, etat = 'cours', more) => { const lignes = [line(1, 'Mini viennoiseries', 20 + id % 7, 1.5), line(2, 'Sandwich garni', 10, 4.5)], t = lignes.reduce((s, l) => s + l.total, 0); return { id, shop: 3, nom, description: '', client: clients[client] || null, retrait: id % 3 > 0,
    livraison: { rue: 'Rue du Bois 1', cp: '6041', ville: 'Gosselies', frais: 0 }, conditions: '', jour, heure: '', cree: '2026-06-01 09:00:00', etat, lignes, totalProduits: t, totalNet: t / 1.06, total: t, ...more }; };
const day = n => new Date(Date.UTC(2026, 11, 28 - n)).toISOString().slice(0, 10);
const LIST = [offer(203, 'Réveillon', 12, '2026-12-31'), offer(202, 'Réunion du personnel', 10, '2027-01-08'), offer(201, 'Demande sans date', 11, ''),
    ...Array.from({ length: PAST }, (_, i) => offer(200 - i, NAMES[i % 5], [10, 12, 11][i % 3], day(4 + 9 * i))), offer(90, 'Goûter', 12, '2026-05-02', 'conv'), offer(89, 'Journée sportive', 10, '2026-04-02', 'conv')];
LIST[2].lignes = [];
{ const o = LIST[0], L = [line(2, 'Menu midi · Sandwich garni', 3, 4.5), line(1, 'Mini viennoiseries', 2, 1.5), line(3, 'Menu midi · Café', 3, 2.6)]; Object.assign(L[0], { remiseValeur: .7, remiseType: 2, remiseMontant: 2.1, total: 11.4, totalNet: 11.4 / 1.06 }); Object.assign(L[2], { remiseValeur: .4, remiseType: 2, remiseMontant: 1.2, total: 6.6, totalNet: 6.6 / 1.06 }); o.lignes = L; o.totalProduits = o.total = 21; o.totalNet = 21 / 1.06; }
const PRODUCTS = [{ id: 1, nom: 'Mini viennoiseries', prixTtc: 1.5, prixHt: 1.42, tva: 6, cout: .42, catId: 7, cat: 'Viennoiseries', part: 1 }, { id: 2, nom: 'Sandwich garni', prixTtc: 4.5, prixHt: 4.25, tva: 6, cout: 1.6, catId: 5, cat: 'Sandwichs', part: 1 },
    { id: 3, nom: 'Café', prixTtc: 2.6, prixHt: 2.45, tva: 6, cout: .3, catId: 2, cat: 'Boissons', part: 1 }, { id: 4, nom: 'Bougie', prixTtc: 1, prixHt: .94, tva: 6, cout: null, catId: 0, cat: '', part: 1 },
    ...[[20, 'Dessert', 3.9], [21, 'Tartes – Ø 28 cm', 22.5]].map(([id, cat, prixTtc]) => ({ id, nom: 'Brownies', prixTtc, prixHt: prixTtc / 1.06, tva: 6, cout: 1, catId: id, cat, part: 1 })),
    ...[[22, 12.5], [23, 0], [24, 0]].map(([id, prixTtc]) => ({ id, nom: 'Tartocake', prixTtc, prixHt: prixTtc / 1.06, tva: 6, cout: 1, catId: 22, cat: 'Tartocake', part: 1 }))].map(p => ({ ...p, photo: p.id === 4 ? null : `https://img.test/${p.id}.svg`, menu: p.id === 2 }));
const DEALS = { promos: [{ id: 5, nom: 'Matin', texte: '− 20 % · tous les jours', type: 'PERCENTAGE_DISCOUNT', valeur: 20, du: null, au: null, p: [], c: [7], x: [] }, { id: 6, nom: 'Finie', texte: '− 50 %', type: 'PERCENTAGE_DISCOUNT', valeur: 50, du: null, au: '2026-12-01', p: [1], c: [], x: [] }],
    menus: [{ id: 8, nom: 'Menu midi', prix: 6, produits: [{ id: 2, qte: 1 }, { id: 3, qte: 1 }] }, { id: 9, nom: 'Trop cher', prix: 60, produits: [{ id: 2, qte: 1 }, { id: 3, qte: 1 }] }, { id: 12, nom: 'Six bougies', prix: 5.2, produits: [{ id: 4, qte: 6 }] }, { id: 10, nom: 'Inconnu', prix: 3, produits: [{ id: 2, qte: 1 }, { id: 99, qte: 1 }] }],
    compo: [{ id: 'ab', nom: 'Menu Lunch', etapes: [{ nom: 'Une boisson', requis: true, choix: [{ id: 3, plus: 1.9 }] }, { nom: 'Dessert', requis: false, choix: [{ id: 20, plus: 1.9 }, { id: 1, plus: 1.9 }, { id: 99, plus: 0 }] }], plats: [{ id: 2, prix: 6.5 }] }],
    autres: [{ nom: 'Quart offert', non: 'sur des portions' }],
    cadeaux: [{ id: 'x4', nom: 'Janvier', du: '2027-01-15', achat: { qte: 1, p: [1], c: [], x: [] }, cadeau: { qte: 1, p: [1], c: [], x: [], type: 'FREE', valeur: 0 }, max: null }, { id: 'q1', nom: '3 pour 2', achat: { qte: 2, p: [1], c: [], x: [] }, cadeau: { qte: 1, p: [1], c: [], x: [], type: 'FREE', valeur: 0 }, max: null },
        { id: 'x1', nom: 'Café malin', achat: { qte: 1, p: [2, 21], c: [], x: [] }, cadeau: { qte: 1, p: [3], c: [20], x: [], type: 'PERCENTAGE_DISCOUNT', valeur: 50 }, max: 1 },
        { id: 'x2', nom: 'Finie', au: '2026-12-01', achat: { qte: 1, p: [1], c: [], x: [] }, cadeau: { qte: 1, p: [1], c: [], x: [], type: 'FREE', valeur: 0 }, max: null },
        { id: 'x3', nom: 'Pas ici', achat: { qte: 1, p: [99], c: [], x: [] }, cadeau: { qte: 1, p: [1], c: [], x: [], type: 'FREE', valeur: 0 }, max: null }] };
const json = v => JSON.stringify(v).replace(/</g, '\\u003c');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${read('css/franchise-ui/tokens.css').replace(/url\('\.\.\/\.\.\/fonts\/franchise-ui\/([^']+)'\)/g, "url('/fonts/$1')")}
${read('css/app.css')}${read('css/franchise-ui/ui.css')}${read('css/franchise-ui/dashboard-shell.css')}${read('css/shop-dashboard/dashboard.css')}${read('css/shop-dashboard/panel.css')}body{margin:0;padding:16px;background:#faf7f2}</style><body class="fb-shell pdb fb-ui"><div id="sidebar"><div class="sidebar-wrapper"><div class="sidebar-menu">Menu</div></div></div><div id="main"><div id="main-content"><div id="sd" data-shop-name="Gosselies"><div data-sd-screen></div></div></div></div><script>if(innerWidth>1199)document.getElementById('sidebar').classList.add('active')</script>
<script type="application/json" id="sd-config">${json({ screen: 'offers', page: '', shop: 3, csrf: 'x', api: '/api', urls: { clients: '/panel/b2b/clients', particuliers: '/panel/clients/b2c' }, tabs: {}, logo: '', shopLogo: 'https://img.test/shop.svg' })}</script><script>
const LIST=${json(LIST)},PRODUCTS=${json(PRODUCTS)},DEALS=${json(DEALS)},CLIENTS=${json(clients)};{const q=new URLSearchParams(location.search),c=document.getElementById('sd-config');if(q.get('screen')){c.textContent=JSON.stringify({...JSON.parse(c.textContent),screen:q.get('screen'),page:q.get('page')});window.DashClients={racine:(s,o)=>{window.asked=o.client||null;return document.createElement('div');}};}}
if(sessionStorage.getItem('nus'))LIST[0].lignes.forEach(l=>{l.nom=l.nom.replace('Menu midi · ','');});
window.writes=[];window.refuse=[];window.ignore=[];window.busy=0;window.most=0;
window.fetch=async(url,o)=>{const u=new URL(url,'https://panel.test'),p=u.pathname,out=(a,s=200)=>({ok:s<300,status:s,redirected:false,url:String(u),json:async()=>structuredClone(a)});
 if(o&&o.method==='POST'){const b=JSON.parse(o.body);window.writes.push(b);window.most=Math.max(window.most,++window.busy);await new Promise(r=>setTimeout(r,window.slow||0));window.busy--;
  if(b.ids){const faites=[],refus=[];for(const id of b.ids){if(window.refuse.includes(id)){refus.push({id,motif:'HTTP 403'});continue;}if(!window.ignore.includes(id))LIST.find(x=>x.id===id).etat=b.action==='archiver'?'arch':'cours';faites.push(id);}return out({ok:true,faites,refus});}
  if(b.action==='envoyer')return window.noMail?out({error:'TF Buddy n’a pas envoyé l’e-mail (HTTP 500).'},502):out({ok:true,id:b.id,a:(LIST.find(x=>x.id===b.id).client||{}).email});
  if(b.action==='archiver')LIST.find(x=>x.id===b.id).etat='arch';
  if(b.action==='creer'){const n={...structuredClone(LIST[0]),id:300,nom:b.offre.nom,jour:b.offre.jour,client:CLIENTS[b.offre.clientId]||null};LIST.unshift(n);return out({ok:true,id:300,offre:n});}
  if(p.endsWith('/pdf'))return window.noPdf?out({error:'non'},502):out({ok:true,cle:'k'.repeat(32)});
  return out({ok:true,id:b.id});}
 if(p.endsWith('/offres-client'))return out({offres:LIST,n:{cours:26,conv:2,arch:0,tout:28},lu:'10:00'});
 if(p.endsWith('/produits'))return out({produits:PRODUCTS,vendeur:{nom:'Atelier by Test - Ville',lignes:['Test SRL','Rue Basse 2, 6041 Ville'],pied:'Test SRL · IBAN BE00'}});
 if(p.endsWith('/formules'))return window.noDeals?out({error:'403'},403):out(DEALS);
 if(p.endsWith('/email')){const o=LIST.find(x=>x.id===+u.searchParams.get('id')),c=o.client;return out(!c||!c.email?{id:o.id,motif:'le client n’a pas d’adresse e-mail valable'}:{id:o.id,a:c.email,langue:c.langue==='nl'?'Néerlandais':'Français',objet:'Offerte '+o.id,message:'Dag '+c.nom+',\\n\\nHierbij onze offerte.'});}
 if(p.endsWith('/employes'))return out({employes:[{id:7,nom:'Lina'}]});
 if(p.endsWith('/clients')){const id=u.searchParams.get('id');if(id)return CLIENTS[id]?out({client:CLIENTS[id]}):out({error:'fiche illisible'},502);return out({clients:Object.values(CLIENTS).filter(c=>c.b2b===(u.searchParams.get('type')==='b2b')).map(({id,nom,b2b,ville,tva})=>({id,nom,b2b,ville,tva}))});}
 return out({error:'route'},404);};
</script><script>${read('js/shop-dashboard/panel.js')}</script><script>${read('js/shop-dashboard/offers.js')}</script></body></html>`;

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        await Promise.all([['computer', 1920, 1080], ['narrow', 1000, 900], ['phone', 390, 844]].map(async ([name, width, height]) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, timezoneId: 'Europe/Brussels' });
            await context.route('**/*', r => /img\.test/.test(decodeURIComponent(r.request().url())) ? r.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 9"><path fill="#c98b4a" d="M0 0h9v9H0z"/></svg>' }) : /\/fonts\//.test(r.request().url()) ? r.fulfill({ path: path.join(root, 'fonts/franchise-ui', path.basename(new URL(r.request().url()).pathname)) }) : r.fulfill({ contentType: 'text/html', body: html }));
            const page = await context.newPage(), errors = [];
            page.setDefaultTimeout(5000);
            page.on('pageerror', e => errors.push(e.message));
            await page.clock.install({ time: new Date(NOW) }); await page.clock.resume();
            const open = async passage => {
                await page.goto('https://panel.test/');
                if (passage) { await page.evaluate(p => sessionStorage.setItem('sd-passage', JSON.stringify(p)), passage); await page.reload(); }
                await page.waitForSelector('.of-gr');
            };
            const shot = async part => { if (process.env.SHOTS) { await page.waitForTimeout(250); await page.screenshot({ path: path.join(process.env.SHOTS, `offres-${name}-${part}.png`) }); } };
            const ids = () => page.locator('[data-ofsel]').evaluateAll(r => r.map(x => +x.dataset.ofsel));
            const group = k => page.locator(`#of-g-${k}`), count = async k => +(await group(k).locator('b').innerText());
            const wide = async text => check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth && [...document.querySelectorAll('.of-tir,.of-gr,.of-g')].every(e => e.scrollWidth <= e.clientWidth + 1)), `${name}: nothing overflows (${text})`);
            const focus = () => page.evaluate(() => document.activeElement.id);

            // 1. Four groups instead of a wall of buttons.
            await open();
            equal([await count('cours'), await count('pass'), await count('conv'), await count('arch')], [3, PAST, 2, 0], 'The groups');
            equal(await ids(), [203, 202, 201], 'The next event first, without a date last');
            check(/sans produit/.test(await page.locator('#of-l-201').innerText()), 'What is missing is said in the line');
            check(await page.locator('.of-t b').count() === 0, 'Names are escaped');
            check(await page.locator('#of-archiver,.of-tir').count() === 0, 'Nothing to archive here, and no drawer');
            const w = await page.locator('.of-gr-b').evaluateAll(b => b.map(x => Math.round(x.getBoundingClientRect().width)));
            check(Math.max(...w) - Math.min(...w) <= 1, 'Four equal tiles');
            await wide('list'); await shot('liste');

            // 2. The past ones: all ticked, one unticked, archived a few at a time, then put back.
            await group('pass').click();
            equal((await ids()).length, PAST, 'Every past offer'); equal((await ids())[0], 200, 'The latest first');
            await wide('past'); await shot('passees');
            await page.locator('[data-ofcoche="200"]').click();
            check(await page.locator('.of-tir').count() === 0, 'Ticking does not open the offer');
            const go = page.locator('#of-archiver');
            equal(await go.innerText(), `Archiver ${PAST - 1} offres`, 'The button says how many');
            await go.click(); await page.locator('.dash-fen [data-fen]').click();
            equal(await page.evaluate(() => window.writes.length), 0, 'Cancelled: nothing is sent');
            await page.evaluate(() => { window.slow = 60; });
            await go.click(); await page.locator('.dash-fen [type=submit]').click();
            await page.waitForSelector('.of-lot'); await shot('archivage');
            await page.waitForSelector('.of-ok');
            equal(await page.evaluate(() => [window.writes.map(x => x.ids.length), window.writes.every(x => x.action === 'archiver'), window.writes.some(x => x.ids.includes(200)), window.most]), [[10, 10, 2], true, false, 1], 'Ten at most, one call after the other, without the unticked one');
            equal([await count('pass'), await count('arch')], [1, PAST - 1], 'Archived');
            check(/22 offres archivées/.test(await page.locator('.of-ok').innerText()), 'The result is said'); equal(await focus(), 'of-annuler-lot', 'The way back has the focus');
            await shot('archivees');
            await page.locator('#of-annuler-lot').click(); await page.waitForFunction(() => /remises en cours/.test((document.querySelector('.of-ok') || {}).textContent));
            equal([await count('pass'), await count('arch')], [PAST, 0], 'Put back');
            // Refused, or accepted but not kept: never said to be archived.
            await page.evaluate(() => { window.writes = []; window.slow = 0; window.refuse = [200]; window.ignore = [199]; });
            await page.locator('#of-toutes').check(); await go.click(); await page.locator('.dash-fen [type=submit]').click(); await page.waitForSelector('.db-err');
            check(/21 offres archivées\. 2 non archivées : HTTP 403/.test(await page.locator('.db-err').innerText()), 'What failed is counted: ' + await page.locator('.db-err').innerText());
            equal(await count('pass'), 2, 'They are still there');
            await open(); await page.evaluate(() => { window.refuse = LIST.map(o => o.id); }); await group('pass').click(); await go.click(); await page.locator('.dash-fen [type=submit]').click(); await page.waitForSelector('.db-err');
            equal(await page.evaluate(() => window.writes.length), 1, 'A whole batch refused: the others are not tried');

            // 3. A search goes through every group.
            await open(); await page.locator('#of-q').pressSequentially('sportive');
            equal(await ids(), [89], 'Found among the converted ones'); equal(await focus(), 'of-q', 'The search keeps the focus');
            check(/convertie/.test(await page.locator('#of-l-89').innerText()), 'Its state is said');
            await page.locator('#of-q').fill('zzz'); check(await page.locator('.of-vide').isVisible(), 'Nothing found');

            // 4. The drawer: the offer, the record of its client, the next one, closed with Escape.
            await open(); await page.locator('#of-l-202').click(); await page.waitForSelector('.of-marge-k');
            equal(await focus(), 'of-x', 'The focus is in the drawer');
            check(/TVA BE0413638187/.test(await page.locator('.of-avant').innerText()), 'The client is complete');
            await page.waitForFunction(() => document.querySelectorAll('.doc-a4 .of-ph').length === 2 && [...document.querySelectorAll('.doc-a4 .of-ph')].every(i => i.naturalWidth)); checks++;
            const card = page.locator('.of-tir [data-offiche]');
            equal([await card.getAttribute('href'), await card.getAttribute('target')], ['/panel/b2b/clients?client=10', '_blank'], 'The record of a company');
            await wide('drawer'); await shot('tiroir');
            // Two halves: what is known of the offer, then the A4 page.
            const halves = async () => { const [l, r, a] = await Promise.all(['#of-g', '#of-a4', '.doc-a4'].map(s => page.locator('.of-tir ' + s).boundingBox())); return { l, r, a }; };
            const beside = async () => { const [m, t] = await Promise.all(['.sidebar-wrapper', '.pcl-tir'].map(s => page.locator(s).boundingBox())); return t.x >= m.x + m.width - 1; };
            if (width >= 1200) check(await beside(), 'The menu does not cover the drawer');
            { const { l, r, a } = await halves(); if (width > 1100) { check(Math.abs(l.width - r.width) <= 2 && r.x >= l.x + l.width - 1 && Math.abs(l.y - r.y) <= 1, 'Two equal halves'); check(a.width > 600 && a.width <= 795, 'The page is readable: ' + a.width); } else check(r.y >= l.y + l.height - 1, 'One above the other'); check(a.x >= r.x && a.x + a.width <= r.x + r.width + 1, 'The page fits'); }
            // Sent by e-mail: the address, the language and the message first; then once.
            await page.locator('#of-b-mail').click(); await page.waitForSelector('#of-mail-ok'); equal(await focus(), 'of-mail-ok', 'Ready to leave');
            check(/achats@agc\.test[\s\S]*Néerlandais[\s\S]*Offerte 202[\s\S]*Dag SA AGC/.test(await page.locator('.of-mail').innerText()), 'What leaves, and to whom'); equal(await page.evaluate(() => window.writes.length), 0, 'Nothing has left yet');
            await wide('e-mail'); await shot('email');
            await page.evaluate(() => { window.noMail = true; }); await page.locator('#of-mail-ok').click(); await page.waitForSelector('.of-tir .db-err'); check(await page.locator('#of-mail-ok').isEnabled(), 'Refused: it can be tried again');
            await page.evaluate(() => { window.noMail = false; window.writes = []; }); await page.locator('#of-mail-ok').click(); await page.waitForSelector('.of-tir .of-ok');
            equal(await page.evaluate(() => window.writes), [{ action: 'envoyer', id: 202 }], 'Sent once'); check(/achats@agc\.test/.test(await page.locator('.of-tir .of-ok').innerText()), 'To whom');
            await page.locator('#of-pas-1').click(); equal(await card.getAttribute('href'), '/panel/clients/b2c?client=12', 'The record of a private client');
            await page.locator('#of-b-conv').click(); equal(await focus(), 'of-conv-quand', 'Converting starts with the date'); await shot('convertir');
            for (let i = 0; i < 25; i++) await page.keyboard.press('Tab');
            check(await page.evaluate(() => document.querySelector('.of-tir').contains(document.activeElement)), 'Tab stays in the drawer');
            await page.keyboard.press('Escape'); check(await page.locator('.of-tir').count() === 0, 'Escape closes'); equal(await focus(), 'of-l-203', 'The focus is back on the line');
            await page.keyboard.press('Enter'); await page.locator('#of-b-arch').click(); await page.waitForSelector('.of-tir .of-ok');
            check(await page.locator('#of-b-arch').innerText() === 'Remettre en cours', 'Archived from the drawer');

            // 5. The form prepared from the record of a client: only the name is known, the record says the rest.
            await open({ vue: 'offres', id: { offre: { client: { id: 10, nom: 'SA AGC GLASS EUROPE', b2b: true, ville: '' }, note: 'Offre pour …' } } });
            await page.waitForFunction(() => /BE0413638187/.test((document.querySelector('.of-avant') || {}).textContent));
            check(!/manque/.test(await page.locator('.of-avant').innerText()), 'The VAT number is not said to be missing');
            equal(await page.locator('.of-cli-choisi [data-offiche]').getAttribute('href'), '/panel/b2b/clients?client=10', 'The record from the form');
            await wide('form'); await shot('formulaire');
            // Completed in the other tab, then back: read again, and the draft is still there.
            await page.locator('#of-f-nom').fill('Petit-déjeuner');
            await page.evaluate(() => { CLIENTS[10].tva = 'BE0000000097'; document.querySelector('.of-tir [data-offiche]').addEventListener('click', e => e.preventDefault()); });
            await page.locator('.of-tir [data-offiche]').click(); await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
            await page.waitForFunction(() => /BE0000000097/.test(document.querySelector('.of-avant').textContent));
            equal(await page.locator('#of-f-nom').inputValue(), 'Petit-déjeuner', 'The draft is kept');
            // The A4 page follows each key, without redrawing the field.
            const sheet = () => page.locator('.of-edit .doc-a4').innerText();
            check(/BE0000000097/.test(await sheet()), 'The client on the page'); equal(await page.locator('.of-edit .doc__logo').evaluate(e => [e.getAttribute('src'), e.alt]), ['https://img.test/shop.svg', 'Gosselies'], 'The logo of the shop');
            await page.locator('#of-f-cond').evaluate(e => { e.mine = true; }); await page.locator('#of-f-cond').pressSequentially('Acompte'); check(/Acompte/.test(await sheet()) && await page.locator('#of-f-cond').evaluate(e => e.mine && e === document.activeElement), 'As it is typed');
            await page.locator('#of-f-jour').fill('2027-01-15'); check(/15\/01\/2027/.test(await sheet()), 'The day'); await page.locator('#of-f-desc').fill('<i>Buffet</i>'); check(/<i>Buffet<\/i>/.test(await sheet()), 'Escaped');
            check(await page.locator('#of-env').innerText() === 'Créer et envoyer', 'A client with an address: created and sent in one click');
            // Another client: chosen, then the date.
            await page.locator('#of-clix').click(); await page.locator('[data-ofcli="11"]').click(); equal(await focus(), 'of-f-jour', 'Then the date');
            await page.waitForFunction(() => /il manque la TVA/.test(document.querySelector('.of-avant').textContent)); checks++;
            await page.locator('#of-r-0').click(); equal(await focus(), 'of-l-rue', 'Delivery: then the address'); await page.locator('#of-r-1').click();
            // A product, then its quantity; the click that ends the typing still counts.
            await page.locator('#of-ajout').click(); await page.locator('[data-ofc=nom]').fill('Sandwich garni'); await page.locator('[data-ofc=nom]').press('Tab');
            await page.waitForFunction(() => document.activeElement.dataset.ofc === 'qte'); checks++;
            await page.waitForSelector('.of-lignes .of-ph'); check(await page.locator('.of-lignes .of-ph').count() === 1 && await page.evaluate(() => document.activeElement.dataset.ofc === 'qte'), 'The photo of the chosen product, without losing the field');
            await page.locator('[data-ofc=qte]').fill('12'); check(/54,00/.test(await sheet()) && /54,00/.test(await page.locator('#of-total').innerText()), 'The total before leaving the field'); check(/54,00/.test(await page.locator('.of-l-t').innerText()) && /31,/.test(await page.locator('.of-l-m').innerText()) && /31,/.test(await page.locator('.of-bas').innerText()), 'The line and the margin too');
            await page.waitForFunction(() => document.querySelector('.of-edit .doc-a4 .of-ph')); checks++; equal(await page.locator('.of-edit .doc-a4 .of-ph').getAttribute('src'), 'https://img.test/2.svg', 'The photo of the webshop');
            equal(await page.locator('#of-env').count(), 0, 'Without an address, nothing to send');
            { const { l, r } = await halves(); if (width > 1100) check(Math.abs(l.width - r.width) <= 2, 'The form and the page side by side'); }
            check(await page.locator('.of-form .table-scroll').evaluate(e => innerWidth < 701 || e.scrollWidth <= e.clientWidth + 1), 'The lines fit');
            const named = async () => (await page.locator('.of-nom').boundingBox()).width; check(await named() > 230, 'The product is readable');
            if (width > 1100) { await page.setViewportSize({ width: 1366, height: 768 }); await wide('1366'); check(await beside(), 'The menu does not cover the drawer on a laptop'); check(await named() > 230 && await page.locator('.of-form .table-scroll').evaluate(e => e.scrollWidth <= e.clientWidth + 1), 'And on a laptop'); await shot('portable'); await page.setViewportSize({ width, height }); } await wide('form with a line'); await shot('ligne');
            await page.keyboard.press('Escape'); check(await page.locator('.dash-fen').isVisible(), 'A draft is not lost without asking');
            await page.keyboard.press('Escape'); equal(await page.locator('.dash-fen').count(), 0, 'Escape there keeps the draft'); check(await page.locator('.of-form').isVisible(), 'The form is still open');
            await page.waitForTimeout(50); await page.locator('[data-ofc=qte]').focus(); await page.keyboard.press('Control+A'); await page.keyboard.type('14');
            const b = await page.locator('#of-enr').boundingBox(); await page.mouse.click(b.x + 8, b.y + 8);
            await page.waitForSelector('.of-vue');
            equal(await page.evaluate(() => [window.writes[0].action, window.writes[0].offre.clientId, window.writes[0].offre.lignes[0].qte]), ['creer', 11, 14], 'Saved in one click, with the last quantity');
            // Created and sent; or created, and the e-mail refused.
            for (const refused of [false, true]) {
                await open({ vue: 'offres', id: { offre: { client: { id: 10, nom: 'AGC', b2b: true }, lignes: [{ idProduit: 1, nom: 'Mini viennoiseries', qte: 3, pu: 1.5 }] } } });
                await page.evaluate(r => { window.noMail = r; }, refused); await page.locator('#of-env').waitFor(); await page.locator('#of-f-nom').fill('Café'); await page.locator('#of-env').click(); await page.waitForSelector('.of-vue');
                equal(await page.evaluate(() => window.writes.map(w => [w.action, w.id || 0])), [['creer', 0], ['envoyer', 300]], 'Created, then sent');
                check((refused ? /Offre créée, mais pas envoyée/ : /Offre créée et envoyée à achats@agc\.test/).test(await page.locator('.of-tir :is(.of-ok,.db-err)').innerText()), 'Each one says how it ended');
            }
            // By category: in the list of products, in the form and on the page, in the order it is saved.
            await open(); await page.locator('#of-nouvelle').click(); await page.waitForSelector('#of-produits option', { state: 'attached' });
            equal(await page.locator('#of-produits option').evaluateAll(o => o.map(x => [x.label, x.value.replace(/\s/g, ' ')])), [['Boissons', 'Café'], ['Dessert', 'Brownies · Dessert'], ['Sandwichs · Café malin', 'Sandwich garni'], ['Tartes – Ø 28 cm · Café malin', 'Brownies · Tartes – Ø 28 cm'], ['Tartocake', 'Tartocake · Tartocake · 12,50 €'], ['Tartocake', 'Tartocake · Tartocake · 0,00 € · n° 23'], ['Tartocake', 'Tartocake · Tartocake · 0,00 € · n° 24'], ['Viennoiseries · Matin', 'Mini viennoiseries'], ['', 'Bougie']], 'The list says the category and the promotion, and tells apart the products of one name');
            const add = async nom => { await page.locator('#of-ajout').click(); await page.locator('[data-ofc=nom]').last().fill(nom); await page.locator('.of-lignes').evaluate(e => { e.old = true; }); await page.keyboard.press('Tab'); await page.waitForFunction(n => { const a = document.activeElement; return !document.querySelector('.of-lignes').old && a.dataset.ofc === 'qte' && a.closest('tr').querySelector('.of-nom').textContent === n; }, nom); checks++; };
            const names = () => page.locator('.of-nom').allInnerTexts(), cats = s => page.locator(s + ' .of-cat').allInnerTexts();
            // Two products of one name: the one that was chosen, with its price and its photo.
            await add('Brownies · Tartes – Ø 28 cm'); equal([await page.locator('[data-ofc=pu]').inputValue(), await page.locator('.of-lignes .of-ph').getAttribute('src'), await page.locator('.doc-a4 tbody b').first().innerText()], ['22,5', 'https://img.test/21.svg', 'Brownies'], 'The tart, not the slice');
            await page.locator('[data-oflx]').click(); await page.locator('#of-ajout').click(); await page.locator('[data-ofc=nom]').fill('Brownies'); await page.keyboard.press('Tab'); await page.waitForSelector('.of-ko'); checks++; await page.locator('[data-oflx]').click();
            for (const nom of ['Bougie', 'Mini viennoiseries', 'Sandwich garni']) await add(nom);
            equal(await names(), ['Sandwich garni', 'Mini viennoiseries', 'Bougie'], 'By category, without one last'); equal([await cats('.of-lignes'), await cats('.doc-a4')], [['Sandwichs', 'Viennoiseries', 'Autres'], ['Sandwichs', 'Viennoiseries', 'Autres']], 'Each one named'); check(await page.locator('.of-lignes .of-cat td').first().evaluate(e => getComputedStyle(e).paddingTop === '6px' && ['left', 'start'].includes(getComputedStyle(e).textAlign) && e.getBoundingClientRect().width > 200), 'On the left, above its products');
            // A menu: only those that hold the product, that are sold here and cheaper than their products.
            const deal = nom => page.locator('.of-lignes tr', { has: page.locator('.of-nom', { hasText: nom }) }).locator('[data-offormule]'), total = () => page.locator('#of-total').innerText(), values = c => page.locator(`[data-ofc=${c}]`).evaluateAll(n => n.map(x => x.value));
            equal(await deal('Sandwich garni').locator('option').evaluateAll(o => o.map(x => x.value)), ['', 'ox1', 'm8', 'cab'], 'The menus of the sandwich'); equal(await deal('Mini viennoiseries').locator('option').evaluateAll(o => o.map(x => x.value)), ['', 'p5', 'oq1'], 'The promotion of the category, not the one that ended'); equal(await deal('Bougie').locator('option').evaluateAll(o => o.map(x => x.value)), ['', 'm12'], 'Six of the same product');
            const inMenu = () => page.locator('.of-lignes .of-menu li').allInnerTexts(), lots = () => page.locator('[data-ofc=lot]').evaluateAll(n => n.map(x => x.value));
            await deal('Sandwich garni').selectOption('m8');
            equal([await names(), await cats('.of-lignes'), await inMenu()], [['Menu midi', 'Mini viennoiseries', 'Bougie'], ['Menus', 'Viennoiseries', 'Autres'], ['Sandwich garni', 'Café']], 'The menu is one block, first');
            check(/8,50/.test(await total()), 'The price of the menu, to the cent: ' + await total()); check(await page.locator('[data-ofc=lot]').evaluate(e => e === document.activeElement), 'Then how many');
            check(/Menu midi au lieu de 7,10 € 1 6,00 € 6 % 6,00 €/.test((await page.locator('.doc-a4 .of-menu').innerText()).replace(/\s+/g, ' ')), 'So on the page of the client: ' + (await page.locator('.doc-a4 .of-menu').innerText()).replace(/\s+/g, ' ')); equal((await page.locator('.doc-a4 .of-menu-l').allInnerTexts()).map(x => x.trim()), ['Sandwich garni', 'Café'], 'Its products without price');
            await page.locator('[data-ofc=lot]').fill('10'); check(/62,50/.test(await total()), 'As it is typed'); await page.keyboard.press('Tab'); await page.waitForFunction(() => /62,50/.test(document.querySelector('#of-total').textContent)); equal([await lots(), await values('qte')], [['10'], ['1', '1']], 'Ten menus');
            await page.locator('[data-ofc=lot]').fill('0'); await page.keyboard.press('Tab'); await page.waitForFunction(() => document.querySelector('[data-ofc=lot]').value === '10'); checks++;
            await deal('Mini viennoiseries').selectOption('p5'); check(/62,20/.test(await total()), 'Twenty per cent: ' + await total()); await wide('menu'); await shot('menu');
            if (width > 1100) { await page.setViewportSize({ width: 1366, height: 768 }); await wide('menu 1366'); await shot('menu-portable'); await page.setViewportSize({ width, height }); }
            await page.locator('#of-f-nom').fill('Midi'); await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue');
            equal(await page.evaluate(() => window.writes[0].offre.lignes.map(l => [l.menu || '', l.idProduit, l.qte])), [['Menu midi', 2, 10], ['Menu midi', 3, 10], ['', 1, 1], ['', 4, 1]], 'Saved with the name of the menu');
            await open(); await page.locator('#of-nouvelle').click(); await add('Bougie'); await page.locator('#of-offres').selectOption('m8'); await page.locator('#of-offres').selectOption('m8'); equal(await names(), ['Menu midi', 'Menu midi 2', 'Bougie'], 'Two of them, told apart');
            await page.locator('[data-oflx]').first().click(); equal(await names(), ['Menu midi 2', 'Bougie'], 'Taken off whole');
            // Opened again: TF Buddy only keeps products, the names put the menu back together.
            await open(); await page.locator('#of-l-203').click(); await page.waitForSelector('.of-vue .doc-a4 .of-menu'); equal([await page.locator('.of-vue .doc-a4 .of-menu b').innerText(), (await page.locator('.of-vue .doc-a4 .of-menu-l').allInnerTexts()).map(x => x.trim())], ['Menu midi', ['Sandwich garni', 'Café']], 'Together again');
            await page.locator('#of-b-modif').click(); await page.waitForSelector('.of-lignes .of-menu'); equal([await names(), await lots(), await inMenu()], [['Menu midi', 'Mini viennoiseries'], ['3'], ['Sandwich garni', 'Café']], 'The form too'); check(/21,00/.test(await total()), 'Its total: ' + await total());
            await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue'); check(await page.evaluate(() => !('lignes' in window.writes[0].offre)), 'Opened and saved: nothing rewritten');
            // An offer opened again: put in order on the screen, its lines not written for that alone.
            // TF Buddy gives the products back without the name of their menu: it is found by what it holds and its price.
            await page.evaluate(() => sessionStorage.setItem('nus', '1')); await open(); await page.locator('#of-l-203').click(); await page.waitForSelector('.of-vue .doc-a4 .of-menu');
            const page4 = async () => (await page.locator('.doc-a4').innerText()).replace(/\s+/g, ' ');
            check(/Menu midi au lieu de 7,10 € 3 6,00 € 6 % 18,00 € Sandwich garni Café/.test(await page4()) && !/remise/.test(await page4()), 'Found again: ' + await page4());
            check(/Atelier by Test - Ville Test SRL Rue Basse 2, 6041 Ville/.test(await page4()) && /Test SRL · IBAN BE00/.test(await page4()) && !/TF Buddy|Aperçu/.test(await page4()), 'The shop on its page: ' + await page4());
            // The PDF is this page: its order, its menus, its photos.
            const pdf = async (lang, refused) => { await page.evaluate(n => { window.noPdf = n; }, !!refused); const [tab] = await Promise.all([context.waitForEvent('page'), page.locator(`[data-ofpdf=${lang}]`).click()]); await tab.waitForURL(/\/pdf\?/); const u = new URL(tab.url()); await tab.close(); return u; };
            const made = await pdf('nl'), sent = await page.evaluate(() => window.writes.at(-1));
            equal([made.searchParams.get('id'), made.searchParams.get('lang'), made.searchParams.get('cle')], ['203', 'nl', 'k'.repeat(32)], 'The PDF just written');
            equal([sent.id, sent.lang, sent.blocs], [203, 'nl', [{ menu: 'Menu midi', n: 3, lignes: [0, 2] }, { menu: '', n: 0, lignes: [1] }]], 'The lines in the order of the screen');
            equal([Object.keys(sent.photos), Object.values(sent.photos).every(p => p.startsWith('data:image/jpeg;base64,') && p.length < 90000)], [['1', '2', '3'], true], 'Its photos, small');
            const kept = await pdf('fr', true); equal([kept.searchParams.get('lang'), kept.searchParams.get('cle')], ['fr', null], 'TF Buddy’s own when it cannot be written');
            await page.locator('#of-b-modif').click(); await page.waitForSelector('.of-lignes .of-menu'); equal([await names(), await lots(), await inMenu()], [['Menu midi', 'Mini viennoiseries'], ['3'], ['Sandwich garni', 'Café']], 'And in the form');
            await page.locator('[data-ofc=lot]').fill('5'); await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue'); equal(await page.evaluate(() => window.writes.at(-1).offre.lignes.map(l => [l.menu || '', l.idProduit, l.qte])), [['Menu midi', 2, 5], ['Menu midi', 3, 5], ['', 1, 2]], 'Saved as a menu again');
            await page.evaluate(() => sessionStorage.removeItem('nus'));
            await open(); await page.locator('#of-l-202').click(); await page.waitForSelector('.of-vue .doc-a4 .of-cat'); equal(await cats('.of-vue .doc-a4'), ['Sandwichs', 'Viennoiseries'], 'The offer by category');
            await page.locator('#of-b-modif').click(); await page.waitForSelector('.of-lignes .of-cat'); equal(await names(), ['Sandwich garni', 'Mini viennoiseries'], 'The form too'); await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue');
            check(await page.evaluate(() => !('lignes' in window.writes[0].offre)), 'The order alone is not written');
            // An account that may not read them: the form works without.
            await page.goto('https://panel.test/'); await page.evaluate(() => { window.noDeals = true; }); await page.waitForSelector('.of-gr'); await page.locator('#of-nouvelle').click(); await add('Sandwich garni'); equal(await page.locator('[data-offormule],.db-err').count(), 0, 'No menu, no error');

            check(/votre compte ne les lit pas/.test(await page.locator('#of-offres').innerText()), 'Said, not hidden');
            // The menus and the promotions can be seen and added before any product.
            await open(); await page.locator('#of-nouvelle').click(); await page.waitForSelector('#of-offres');
            const all = page.locator('#of-offres'), price = () => page.locator('.of-compo-b').innerText(), pick = (i, v) => page.locator('#of-c-' + i).selectOption(v);
            equal(await all.locator('option:not([disabled])').evaluateAll(o => o.map(x => x.value)), ['', 'cab', 'm8', 'm12', 'p5', 'oq1', 'ox1'], 'All that can be used');
            equal(await all.locator('option[disabled]').evaluateAll(o => o.map(x => x.textContent)), ['Quart offert · sur des portions', 'Janvier · à partir du 15/01/2027', 'Pas ici · aucun produit vendu ici'], 'The others say why; one that ended is gone'); check(/^Mini viennoiseries · Matin/.test(await all.locator('option[value=p5]').innerText()), 'It names its product');
            await all.selectOption('cab'); equal(await focus(), 'of-c-0', 'First the dish'); check(await page.locator('#of-c-ok').isDisabled(), 'Not yet');
            await pick(0, '2'); equal(await focus(), 'of-c-1', 'Then the drink'); await pick(1, '3'); equal(await focus(), 'of-c-2', 'Then the dessert');
            equal(await page.locator('#of-c-2 option').evaluateAll(o => o.map(x => x.value)), ['', '20', '1'], 'What the shop does not sell is left out');
            check(/7,10 €/.test(await price()) && /8,40 €/.test(await price()), 'Dearer than its products, it says so: ' + await price());
            await pick(2, '20'); equal(await focus(), 'of-c-ok', 'Then it is added'); check(/10,30 € au lieu de 11,00 €/.test((await price()).replace(/\s+/g, ' ')), 'The price of the webshop: ' + await price()); await wide('compo'); await shot('compo');
            await page.locator('#of-c-ok').click(); equal([await names(), await inMenu()], [['Menu Lunch'], ['Sandwich garni', 'Café', 'Brownies']], 'Its three products'); check(/10,30/.test(await total()), 'At its price: ' + await total()); equal(await page.locator('.of-compo').count(), 0, 'Closed');
            check(await page.locator('[data-ofc=lot]').evaluate(e => e === document.activeElement), 'Then how many');
            await page.keyboard.press('Control+A'); await page.keyboard.type('5'); await page.keyboard.press('Tab'); await page.waitForFunction(() => /51,50/.test(document.querySelector('#of-total').textContent)); checks++; await wide('groupe'); await shot('groupe');
            await page.locator('[data-oflx]').first().click(); equal(await names(), [], 'Taken off whole');
            // From its line, the product is the dish; a menu dearer than its products leaves them at their price.
            await add('Sandwich garni'); await deal('Sandwich garni').selectOption('cab'); equal([await page.locator('#of-c-0').inputValue(), await focus()], ['2', 'of-c-1'], 'The dish is known'); await pick(1, '3'); await page.locator('#of-c-ok').click();
            equal(await names(), ['Café', 'Sandwich garni'], 'No supplement'); check(/7,10/.test(await total()), 'At their price: ' + await total());
            await all.selectOption('p5'); check(/8,30/.test(await total()), 'With its discount: ' + await total());
            await all.selectOption('m8'); check(/14,30/.test(await total()), 'A bundle at once: ' + await total());
            await all.selectOption('cab'); await page.locator('[data-ofcompox]').click(); equal([await page.locator('.of-compo').count(), await focus()], [0, 'of-offres'], 'Closed without adding');

            // Buy X, get Y: the given product is a line of its own, and follows the quantity.
            await open(); await page.locator('#of-nouvelle').click(); await page.waitForSelector('#of-offres'); await all.selectOption('ox1'); await pick(0, '2'); await pick(1, '3'); await wide('cadeau'); await shot('cadeau'); await page.locator('[data-ofcompox]').click();
            await all.selectOption('oq1'); equal(await page.locator('.of-compo').count(), 0, 'Tied to one product, it goes straight in'); equal([await names(), await values('qte'), await values('remiseValeur')], [['Mini viennoiseries', 'Mini viennoiseries'], ['2', '1'], ['', '100']], 'Two bought, one given'); equal(await page.locator('.doc-a4 .sub').allInnerTexts(), ['offert'], 'The client reads what is given'); check(/3,00/.test(await total()), 'Total: ' + await total());
            const qty = async (i, v) => { await page.locator('.of-lignes').evaluate(e => { e.old = true; }); await page.locator('[data-ofc=qte]').nth(i).fill(v); await page.keyboard.press('Tab'); await page.waitForFunction(() => !document.querySelector('.of-lignes').old); };
            await qty(0, '5'); equal(await values('qte'), ['5', '2'], 'Five bought, two given'); await qty(1, '4'); equal(await values('qte'), ['8', '4'], 'Four given, eight bought'); await wide('cadeau 2'); await shot('cadeau-lignes');
            await qty(0, '1'); equal([await names(), await values('qte')], [['Mini viennoiseries'], ['1']], 'Not enough: nothing given');
            await deal('Mini viennoiseries').selectOption('oq1'); await page.locator('#of-c-ok').click(); equal(await values('qte'), ['2', '1'], 'From its line'); await deal('Mini viennoiseries').first().selectOption(''); equal(await values('qte'), ['2'], 'Taken off with its gift');
            await deal('Mini viennoiseries').selectOption('oq1'); await page.locator('#of-c-ok').click(); await page.locator('[data-oflx]').first().click(); equal(await names(), [], 'The bought line takes its gift along');
            await all.selectOption('ox1'); await pick(0, '2'); equal(await page.locator('#of-c-1').inputValue(), '', 'Two could be given: to choose'); await pick(1, '3'); await page.locator('#of-c-ok').click(); check(/5,80/.test(await total()), 'Half price: ' + await total());
            await qty((await names()).indexOf('Sandwich garni'), '3'); equal((await values('qte')).sort(), ['1', '3'], 'Once only');
            await page.locator('#of-f-nom').fill('Cadeau'); await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue'); equal(await page.evaluate(() => window.writes.at(-1).offre.lignes.map(l => [l.idProduit, l.qte, l.remiseMontant]).sort()), [[2, 3, 0], [3, 1, 1.3]], 'Saved with the discount');
            // A lot of one product, to the cent.
            await open(); await page.locator('#of-nouvelle').click(); await page.waitForSelector('#of-offres'); await all.selectOption('m12'); equal(await values('qte'), ['6'], 'Six at once'); check(/5,20/.test(await total()), 'The price of the lot: ' + await total()); await qty(0, '12'); check(/10,40/.test(await total()), 'Two lots: ' + await total());
            await page.locator('#of-f-nom').fill('Lot'); await page.locator('#of-enr').click(); await page.waitForSelector('.of-vue'); equal(await page.evaluate(() => window.writes.at(-1).offre.lignes.map(l => [l.qte, l.remiseMontant])), [[12, 1.6]], 'Saved so');
            // The name of a chosen product is not typed again.
            await open(); await page.locator('#of-nouvelle').click(); await add('Café'); equal([await page.locator('[data-ofc=nom]').count(), await names()], [0, ['Café']], 'A name, not a field'); equal(await page.evaluate(() => document.activeElement.dataset.ofc), 'qte', 'Then how many');

            // An empty form closes at once; without a name it says so.
            await open(); await page.locator('#of-nouvelle').click(); equal(await focus(), 'of-f-nom', 'The name first');
            await page.locator('#of-enr').click(); check(/nom/.test(await page.locator('.of-tir .db-err').innerText()), 'The reason stands by the button');
            await page.locator('#of-ann').click(); equal(await page.locator('.of-tir').count(), 0, 'Closed'); equal(await focus(), 'of-nouvelle', 'Back on the button');

            // The link opens the record on the page of the clients.
            const record = async (query, passage) => { await page.goto('https://panel.test/'); if (passage) await page.evaluate(p => sessionStorage.setItem('sd-passage', JSON.stringify(p)), passage); await page.goto('https://panel.test/?screen=clients&' + query); return page.evaluate(() => window.asked); };
            equal(await record('page=b2b&client=10'), { id: '10', entreprise: true }, 'A company'); equal(await record('page=b2c&client=12'), '12', 'A private client');
            equal(await record('page=b2b&client=x'), null, 'Not a number: the list'); equal(await record('page=b2b', { vue: 'clients', id: { client: { id: 10, entreprise: true, completer: true } } }), { id: 10, entreprise: true, completer: true }, 'From an invoice');
            await open();

            // No round mark anywhere.
            await page.locator('#of-l-202').click(); await page.waitForSelector('.of-marge-k');
            equal(await page.evaluate(() => [...document.querySelectorAll('.of-racine *')].filter(e => parseFloat(getComputedStyle(e).borderTopLeftRadius) > 12 || /%/.test(getComputedStyle(e).borderTopLeftRadius)).length), 0, 'Rectangles only');
            equal(errors, [], `${name}: no script error`);
            await context.close();
        }));
        console.log(`${checks} PASS`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });
