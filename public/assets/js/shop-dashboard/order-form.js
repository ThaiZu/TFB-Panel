/* Marketing › Bon de commande: the products of the webshop on an A4 sheet a client fills in by hand.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/bon.js, marketing/app/src/views/catalogue/OrderForm.tsx).
   The products and prices are read in TF Buddy; the choices of the form stay in this browser. */
(function () {
  'use strict';

  const { esc } = window.DashTfb;
  const JOURS = { fr: ['dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam'], nl: ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'] };
  const SLOTS_MAX = 10, DATES_MAX = 10;
  const norm = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const st = { shop: null, api: '', assets: '', logo: '', el: null, d: null, err: null, f: null, rech: '', ouverts: new Set(), ap: 'fr', msg: null, minuteur: null };

  /* --- the choices of the form, kept in this browser ------------------------------------------------------------ */
  const cle = () => 'sd-bon-' + st.shop;
  function brouillon() {
    const s = st.d.shop;
    const f = { title: '', langs: ['fr'], products: [], desc: true, slots: [], lv: '', lu: 'hours', dl: [], dp: '', pk: true, dv: false, rk: '', fee: '', phone: s.phone, email: s.email, web: s.qrUrl, nfr: '', nnl: '' };
    let g = null;
    try { g = JSON.parse(localStorage.getItem(cle())); } catch (e) { /* storage refused: an empty form */ }
    if (g && typeof g === 'object') { Object.keys(f).forEach(k => { if (typeof g[k] === typeof f[k] && Array.isArray(g[k]) === Array.isArray(f[k])) { f[k] = g[k]; } }); }
    f.langs = f.langs.filter(l => l === 'fr' || l === 'nl'); if (!f.langs.length) { f.langs = ['fr']; }
    const la = new Set(st.d.products.map(p => p.id));
    f.products = f.products.filter(id => la.has(id));
    return f;
  }
  function garder() {
    try { localStorage.setItem(cle(), JSON.stringify(st.f)); st.modifie = false; return true; } catch (e) { return false; }
  }

  function charger() {
    Object.assign(st, { d: null, err: null, msg: null }); rendre();
    window.DashTfb.fetch(st.api + '/dashboard/marketing/bon', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => ({})).then(j => r.ok ? j : Promise.reject(new Error(j.error || 'HTTP ' + r.status))))
      .then(d => {
        d.products.sort((a, b) => a.name.localeCompare(b.name, 'fr')); d.categories.sort((a, b) => a.name.localeCompare(b.name, 'fr'));
        st.d = d; st.f = brouillon(); st.modifie = false; st.ap = st.f.langs[0];
        d.products.forEach(p => { if (st.f.products.includes(p.id)) { st.ouverts.add(p.categoryId); } });
      })
      .catch(e => { st.err = e.message; }).finally(rendre);
  }

  const groupes = () => st.d.categories.map(c => ({ c, items: st.d.products.filter(p => p.categoryId === c.id) })).filter(g => g.items.length);
  const periode = (o, nl) => o.from && o.to ? (nl ? 'van ' : 'du ') + o.from + (nl ? ' tot ' : ' au ') + o.to : o.to ? (nl ? 'tot ' : 'jusqu’au ') + o.to : '';
  const promoDe = (p, nl) => (st.d.offers || []).filter(o => !o.excludedIds.includes(p.id) && (o.productIds.includes(p.id) || o.categoryIds.some(c => String(c) === p.categoryId)))
    .map(o => [o.name, periode(o, nl)].filter(Boolean).join(' · ')).join(' ; ');
  const prix = (cents, nl) => (cents / 100).toLocaleString(nl ? 'nl-BE' : 'fr-BE', { style: 'currency', currency: 'EUR' });

  /* --- what is written on the form ------------------------------------------------------------------------------ */
  const entier = v => /^\d+$/.test(String(v).trim()) ? parseInt(v, 10) : null;
  const frais = v => /^\d+([.,]\d{1,2})?$/.test(String(v).trim()) ? Math.round(parseFloat(String(v).replace(',', '.')) * 100) : null;
  const jm = d => (+d.slice(8, 10)) + '/' + (+d.slice(5, 7));
  const heure = h => h.replace(/^0(?=\d:)/, '');
  const slotsBons = f => f.slots.filter(x => x.date && x.from && x.to && x.to > x.from).sort((a, b) => a.date.localeCompare(b.date));
  const datesBonnes = f => f.dl.filter(x => x.for && x.until && x.until <= x.for);
  const webBon = u => /^https?:\/\/[^\s/]+\.[^\s]+$/i.test(u.trim());

  /** What must be put right before printing. The preview prints what is already readable. */
  function erreurs() {
    const f = st.f, e = [];
    if (!f.products.length) { e.push('Produits : cochez au moins un produit.'); }
    if (f.lv.trim() && !entier(f.lv)) { e.push('Délai : un nombre entier.'); }
    if (f.dp.trim() && (entier(f.dp) === null || entier(f.dp) > 100)) { e.push('Acompte : de 0 à 100 %.'); }
    if (f.dv && f.rk.trim() && !entier(f.rk)) { e.push('Rayon de livraison : un nombre de km.'); }
    if (f.dv && f.fee.trim() && frais(f.fee) === null) { e.push('Frais de livraison : un montant en euros (ex. 3,50).'); }
    if (slotsBons(f).length < f.slots.filter(x => x.date || x.from || x.to).length) { e.push('Jours de retrait : chaque jour a sa date, et une fin après son début.'); }
    if (datesBonnes(f).length < f.dl.filter(x => x.for || x.until).length) { e.push('Dates limites : chaque ligne a sa date et un dernier jour de commande qui la précède.'); }
    if (!f.pk && !f.dv) { e.push('Retrait · livraison : gardez au moins l’un des deux.'); }
    if (!webBon(f.web)) { e.push('Webshop (QR) : obligatoire, l’adresse du webshop du magasin.'); }
    return e;
  }

  function conditions(nl) {
    const f = st.f, L = [], n = entier(f.lv), dates = datesBonnes(f), dp = entier(f.dp);
    const lim = dates.map(d => nl ? `voor ${jm(d.for)}: tot ${jm(d.until)}` : `pour le ${jm(d.for)} : jusqu’au ${jm(d.until)}`).join(' · ');
    if (n) {
      const q = f.lu === 'days' ? n + ' ' + (nl ? (n > 1 ? 'dagen' : 'dag') : (n > 1 ? 'jours' : 'jour')) : n + (nl ? ' u' : ' h');
      L.push((nl ? `Bestellen ten laatste ${q} vóór het afhalen` : `Commande au plus tard ${q} avant le retrait`) + (lim ? (nl ? '; ' : ' ; ') + lim : '') + '.');
    } else if (lim) { L.push((nl ? 'Laatste besteldag: ' : 'Dernier jour de commande : ') + lim + '.'); }
    if (dp !== null && dp > 0 && dp <= 100) { L.push(nl ? `Voorschot van ${dp} % bij de bestelling, saldo bij het afhalen.` : `Acompte de ${dp} % à la commande, solde au retrait.`); }
    else if (dp === 0) { L.push(nl ? 'Geen voorschot: betaling bij het afhalen.' : 'Pas d’acompte : paiement au retrait.'); }
    let liv = '';
    if (f.dv) {
      const km = entier(f.rk), fee = frais(f.fee);
      liv = (nl ? 'levering mogelijk' : 'livraison possible') + (km ? (nl ? ` binnen een straal van ${km} km` : ` dans un rayon de ${km} km`) : '')
        + (fee === null ? '' : fee === 0 ? (nl ? ', gratis' : ', gratuite') : (nl ? ': ' : ' : ') + prix(fee, nl));
    }
    if (f.pk && liv) { L.push((nl ? 'Afhalen in de winkel · ' : 'Retrait en boutique · ') + liv + '.'); }
    else if (f.pk) { L.push(nl ? 'Afhalen in de winkel (geen levering).' : 'Retrait en boutique (pas de livraison).'); }
    else if (liv) { L.push(liv.charAt(0).toUpperCase() + liv.slice(1) + (nl ? ' (niet af te halen).' : ' (pas de retrait).')); }
    const slots = (f.pk ? slotsBons(f) : []).map(s => ({ label: JOURS[nl ? 'nl' : 'fr'][new Date(s.date + 'T12:00:00').getDay()] + ' ' + jm(s.date), hours: nl ? `van ${heure(s.from)} tot ${heure(s.to)}` : `de ${heure(s.from)} à ${heure(s.to)}` }));
    if (slots.length) { L.push((nl ? 'Afhalen: ' : 'Retrait : ') + slots.map(s => s.label + ' ' + s.hours).join(' · ') + '.'); }
    const contact = [f.phone.trim(), f.email.trim()].filter(Boolean).join(' · ');
    if (contact) { L.push((nl ? 'Bestellen: ' : 'Pour commander : ') + contact + '.'); }
    const note = (nl ? f.nnl.trim() : '') || f.nfr.trim();
    if (note) { L.push(note); }
    return { lines: L, slots, deposit: dp > 0 && dp <= 100 ? dp : null };
  }

  function libelles(nl, c) {
    const d = st.d.date.split('-').reverse().join('/'), titre = st.f.title.trim(), ac = c.deposit;
    return nl ? { title: 'Bestelbon', subtitle: titre || 'Webshop · ' + st.d.shop.name, name: 'Naam en voornaam', phone: 'Telefoon', email: 'E-mail', pickup: 'Afhalen', delivery: 'Levering', date: 'Datum', time: 'Uur', address: 'Leveradres',
      remark: 'Opmerking (boodschap op de taart, allergie…)', product: 'Product', format: 'Formaat', price: 'Prijs', qty: 'Aantal', total: 'Totaal', other: 'Andere vraag:', continued: '(vervolg)',
      deposit: 'Betaald voorschot' + (ac ? ` (${ac} %)` : ''), rest: 'Te betalen bij het afhalen', prices: `Prijzen incl. btw van de webshop van de winkel op ${d}.`, reserved: 'Voorbehouden aan de winkel', number: 'Nr.',
      receivedBy: 'Ontvangen door', on: 'op', ready: 'Klaar', collected: 'Afgehaald', cond: 'Voorwaarden van de winkel', by: 'Ingesteld door ', sheet: 'Blad', tel: 'Tel. ', open: 'Open ' }
      : { title: 'Bon de commande', subtitle: titre || 'Webshop · ' + st.d.shop.name, name: 'Nom et prénom', phone: 'Téléphone', email: 'E-mail', pickup: 'Retrait', delivery: 'Livraison', date: 'Date', time: 'Heure', address: 'Adresse livraison',
        remark: 'Remarque (message sur le gâteau, allergie…)', product: 'Produit', format: 'Format', price: 'Prix', qty: 'Qté', total: 'Total', other: 'Autre demande :', continued: '(suite)',
        deposit: 'Acompte versé' + (ac ? ` (${ac} %)` : ''), rest: 'Reste à payer au retrait', prices: `Prix TVAC du webshop de la boutique au ${d}.`, reserved: 'Réservé à la boutique', number: 'N°',
        receivedBy: 'Reçu par', on: 'le', ready: 'Prêt', collected: 'Retiré', cond: 'Conditions de la boutique', by: 'Réglées par ', sheet: 'Feuille', tel: 'Tél. ', open: 'Ouvert ' };
  }

  /* --- the sheet: heights fixed in millimetres, so the preview and the printer cut the pages at the same line --- */
  const A4 = { w: 210, h: 297 }, PAD = { top: 10, side: 12, bottom: 8 }, BODY = A4.h - PAD.top - PAD.bottom, TOP_FIRST = 79, TOP_NEXT = 19, FOOT_NEXT = 6, ROW_PAD = 2.4, LINE = 3.6, CAT_ROW = 7.4;
  const mm = v => Math.round(v * 100) / 100 + 'mm';
  const nbLignes = (chars, width, font) => Math.max(1, Math.ceil(chars / Math.floor(width / (font * 0.56))));
  const marque = () => 'L’Atelier By ' + st.d.shop.name;

  function lignes(nl) {
    const out = [], choisis = new Set(st.f.products);
    groupes().forEach(g => {
      const items = g.items.filter(p => choisis.has(p.id)); if (!items.length) { return; }
      out.push({ k: 'cat', t: nl ? g.c.nameNl : g.c.name, h: CAT_ROW });
      items.forEach(p => {
        const nom = nl ? p.nameNl : p.name, promo = promoDe(p, nl), desc = st.f.desc ? (nl ? p.descriptionNl : p.description) : null;
        const n = nbLignes(nom.length + (promo ? promo.length * 0.8 + 4 : 0), 100, 2.6), d = desc ? nbLignes(desc.length, 93, 2.1) : 0;
        out.push({ k: 'item', nom, promo, desc, format: p.format, prix: prix(p.priceCents, nl), h: ROW_PAD + n * LINE + (d ? 0.4 + d * 2.9 : 0) });
      });
    });
    out.push({ k: 'other', h: ROW_PAD + LINE });
    return out;
  }
  /** Over A4 sheets: no line is cut, and a category is never alone at the bottom. */
  function feuilles(nl, c) {
    const all = lignes(nl), sheets = [[]], text = c.lines.reduce((s, l) => s + nbLignes(l.length, 112, 2.25), 0) * 3.3, bas = Math.max(10.3 + text, 31) + 10;
    let room = BODY - TOP_FIRST - FOOT_NEXT, cat = null;
    all.forEach((r, i) => {
      const need = r.k === 'cat' ? r.h + (all[i + 1] ? all[i + 1].h : 0) : r.h;
      if (need > room && sheets.at(-1).length) {
        sheets.push([]); room = BODY - TOP_NEXT - FOOT_NEXT;
        if (cat && r.k === 'item') { sheets.at(-1).push(Object.assign({}, cat, { suite: true })); room -= CAT_ROW; }
      }
      if (r.k === 'cat') { cat = r; }
      sheets.at(-1).push(r); room -= r.h;
    });
    if (room < bas) { sheets.push([]); }
    return sheets;
  }

  function qr(url) {
    try {
      const q = window.qrcode(0, 'M'); q.addData(url, 'Byte'); q.make();
      return q.createSvgTag({ cellSize: 4, margin: 0, scalable: true, alt: 'QR code' });
    } catch (e) { return ''; }
  }
  const CASES = '<td class="bdc-q"><span class="bdc-box"></span></td><td class="bdc-t"><span class="bdc-line"></span></td>';
  const COLS = '<colgroup><col><col style="width:24mm"><col style="width:30mm"><col style="width:15mm"><col style="width:21mm"></colgroup>';
  const champ = (l, cls) => `<div class="bdc-f${cls || ''}"><span class="bdc-lb">${esc(l)}</span><span class="bdc-ln"></span></div>`;
  const coche = t => `<span class="bdc-ck"><i></i>${esc(t)}</span>`;
  function ligne(r, L) {
    if (r.k === 'cat') { return `<tr class="bdc-cat" style="height:${mm(r.h)}"><td colspan="5"><span class="bdc-vank">${esc(r.t)}</span>${r.suite ? `<span class="bdc-pp">${L.continued}</span>` : ''}</td></tr>`; }
    if (r.k === 'other') { return `<tr class="bdc-other" style="height:${mm(r.h)}"><td colspan="3">${L.other} <span class="bdc-dots"></span></td>${CASES}</tr>`; }
    return `<tr class="bdc-item" style="height:${mm(r.h)}"><td class="bdc-name">${esc(r.nom)}${r.promo ? `<span class="bdc-pr">${esc(r.promo)}</span>` : ''}${r.desc ? `<span class="bdc-ds">${esc(r.desc)}</span>` : ''}</td><td class="bdc-fmt">${esc(r.format || '')}</td><td class="bdc-px">${esc(r.prix)}</td>${CASES}</tr>`;
  }
  function feuille(rows, i, total, nl, c, L) {
    const s = st.d.shop, f = st.f, logo = `<img class="bdc-logo" src="${esc(st.logo)}" alt="">`, premiere = i === 0, derniere = i === total - 1;
    const thead = `<table class="bdc-table bdc-thead">${COLS}<thead><tr><th>${L.product}</th><th>${L.format}</th><th class="r">${L.price}</th><th class="c">${L.qty}</th><th class="r">${L.total}</th></tr></thead></table>`;
    let tete;
    if (!premiere) {
      tete = `<div class="bdc-hd2" style="height:${mm(TOP_NEXT)}"><div class="bdc-hd2__top"><img src="${esc(st.logo)}" alt=""><span class="bdc-vank bdc-hd2__t">${L.title}</span><span class="bdc-hd2__s">${esc(L.subtitle)} · ${L.sheet} ${i + 1}/${total}</span></div>${thead}</div>`;
    } else {
      const memes = c.slots.length && c.slots.every(x => x.hours === c.slots[0].hours) ? c.slots[0].hours : null, large = c.slots.length > 2 && !f.dv;
      tete = `<div class="bdc-top" style="height:${mm(TOP_FIRST)}"><div class="bdc-hd"><div>${logo}<div class="bdc-vank bdc-title">${L.title}</div><div class="bdc-sub">${esc(L.subtitle)}</div></div>
        ${webBon(f.web) ? `<div class="bdc-qrbox"><div class="bdc-qr">${qr(f.web.trim())}</div><div class="bdc-qrl">${nl ? 'Bestel online' : 'Commander en ligne'}</div><div class="bdc-qrh">${esc(f.web.trim().replace(/^https?:\/\//, '').replace(/[/?].*$/, ''))}</div></div>` : ''}</div>
        <div class="bdc-shop"><span><b>${esc(marque())}</b></span>${s.address ? `<span>${esc(s.address)}</span>` : ''}${s.phone ? `<span>${L.tel}${esc(s.phone)}</span>` : ''}${s.hours ? `<span>${L.open}${esc(s.hours)}</span>` : ''}</div>
        <div class="bdc-cli">${champ(L.name, ' bdc-span2')}${champ(L.phone)}${champ(L.email, ' bdc-span2')}<div class="bdc-f bdc-cks">${f.pk ? coche(L.pickup) : ''}${f.dv ? coche(L.delivery) : ''}</div>
        ${c.slots.length ? `<div class="bdc-f bdc-cks${large ? ' bdc-span2' : ''}"><span class="bdc-lb">${L.date}</span>${c.slots.map(x => coche(x.label)).join('')}</div>` : champ(L.date)}${champ(memes ? `${L.time} (${memes})` : L.time)}${f.dv ? champ(L.address) : large ? '' : '<span></span>'}
        ${champ(L.remark, ' bdc-span3')}</div>${thead}</div>`;
    }
    const pied = !derniere ? '' : `<div class="bdc-bottom"><div class="bdc-bas"><div class="bdc-cond"><div class="bdc-ch"><b>${L.cond}</b><span>${esc(L.by + marque())}</span></div>${c.lines.map(l => `<div>· ${esc(l)}</div>`).join('')}<div class="bdc-note">${L.prices}</div></div>
      <div class="bdc-sum"><div>${L.total} <span class="bdc-line"></span></div><div>${L.deposit} <span class="bdc-line"></span></div><div>${L.rest} <span class="bdc-line"></span></div></div></div>
      <div class="bdc-res"><span>${L.reserved}</span>${[L.number, L.receivedBy, L.on].map(x => `<span>${x} <span class="bdc-lnw"></span></span>`).join('')}${coche(L.ready)}${coche(L.collected)}</div></div>`;
    return `<div class="bdc-sheet"><div class="bdc-a4" style="--p:${st.d.colors.primary};--i:${st.d.colors.ink}" lang="${nl ? 'nl' : 'fr'}">${tete}<table class="bdc-table">${COLS}<tbody>${rows.map(r => ligne(r, L)).join('')}</tbody></table>${pied}
      <div class="bdc-foot"><span>${esc(marque())} · ${nl ? 'NL' : 'FR'}${total > 1 ? ` · ${L.sheet} ${i + 1}/${total}` : ''}</span><span>L’Atelier By</span></div></div></div>`;
  }
  /** The sheets of the form in one language. */
  function bon(lang) {
    const nl = lang === 'nl', c = conditions(nl), L = libelles(nl, c), F = feuilles(nl, c);
    return F.map((rows, i) => feuille(rows, i, F.length, nl, c, L));
  }

  const police = (nom, fichier, poids) => `@font-face{font-family:'${nom}';src:url('${new URL(st.assets + 'fonts/franchise-ui/' + fichier, location.href).href}');font-weight:${poids};font-display:block}`;
  const css = () => [police('BonGotham', 'Gotham_Book.otf', 400), police('BonGotham', 'Gotham_Medium.otf', 500), police('BonVank', 'GC_Vank.ttf', 400)].join('') + `@page{size:${A4.w}mm ${A4.h}mm;margin:0}html,body{margin:0;padding:0;background:#fff}
.bdc-sheet{position:relative;overflow:hidden;background:#fff;width:${A4.w}mm;height:${A4.h}mm;break-after:page;-webkit-print-color-adjust:exact;print-color-adjust:exact}.bdc-sheet:last-child{break-after:auto}
.bdc-a4{position:absolute;inset:0;box-sizing:border-box;padding:${PAD.top}mm ${PAD.side}mm ${PAD.bottom}mm;display:flex;flex-direction:column;font-family:'BonGotham',sans-serif;color:var(--i);background:#fff;overflow:hidden}
.bdc-a4 *{box-sizing:border-box}.bdc-vank{font-family:'BonVank','BonGotham',serif;text-transform:uppercase;color:var(--p);font-weight:400;letter-spacing:.01em}
.bdc-top{flex:0 0 auto;display:flex;flex-direction:column;overflow:hidden}.bdc-hd{display:grid;grid-template-columns:1fr 34mm;gap:6mm;align-items:start;height:34mm}
.bdc-logo{height:7mm;display:block}.bdc-title{font-size:11.5mm;line-height:1;margin-top:4mm}
.bdc-sub{font-size:2.9mm;letter-spacing:.16em;text-transform:uppercase;margin-top:2mm;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:146mm}
.bdc-qrbox{border:.3mm solid var(--p);border-radius:2.5mm;padding:2mm;text-align:center;display:flex;flex-direction:column;align-items:center}.bdc-qr,.bdc-qr svg{display:block;width:21mm;height:21mm}
.bdc-qrl{font-size:2.5mm;font-weight:500;color:var(--p);margin-top:1mm;line-height:1.2}.bdc-qrh{font-size:2.05mm;color:#6b625a;margin-top:.4mm;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:30mm}
.bdc-shop{height:10.5mm;display:flex;gap:.4mm 4mm;flex-wrap:wrap;align-content:center;font-size:2.45mm;line-height:1.3;color:#4a423b;border-top:.25mm solid #e4dccf;border-bottom:.25mm solid #e4dccf;overflow:hidden}.bdc-shop b{font-weight:500;color:var(--p)}
.bdc-cli{margin-top:2.2mm;display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.6mm 5mm;font-size:2.5mm;height:23mm}.bdc-f{display:flex;align-items:flex-end;gap:2mm;min-width:0}
.bdc-lb{color:#6b625a;white-space:nowrap;letter-spacing:.06em;text-transform:uppercase;font-size:2.05mm}.bdc-ln{flex:1;border-bottom:.25mm solid #b9ada0;height:4.4mm}.bdc-span2{grid-column:span 2}.bdc-span3{grid-column:span 3}
.bdc-cks{align-items:center;flex-wrap:wrap}.bdc-ck{display:inline-flex;align-items:center;gap:1.3mm;margin-right:3.5mm;font-size:2.5mm;white-space:nowrap}.bdc-ck i{width:3mm;height:3mm;border:.3mm solid #8a7f74;border-radius:.6mm;display:inline-block}
.bdc-table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:2.6mm;line-height:1.3846}.bdc-thead{margin-top:2.4mm}
.bdc-table th{font-size:2mm;letter-spacing:.1em;text-transform:uppercase;color:#6b625a;text-align:left;padding:0 1.5mm 1mm;border-bottom:.35mm solid var(--p);font-weight:400}.bdc-table th.r,.bdc-px,.bdc-t{text-align:right}.bdc-table th.c,.bdc-q{text-align:center}
.bdc-table td{padding:0 1.5mm;border-bottom:.2mm solid #eee6da;vertical-align:middle;overflow:hidden}.bdc-cat td{border-bottom:none;vertical-align:bottom;padding-bottom:.6mm}.bdc-cat .bdc-vank{font-size:3.9mm;line-height:1}
.bdc-pp{font-size:1.9mm;color:#9a8f84;margin-left:2mm;letter-spacing:.04em}.bdc-fmt{color:#6b625a;font-size:2.3mm;white-space:nowrap}.bdc-px{white-space:nowrap;font-weight:500}
.bdc-pr{display:inline-block;margin-left:1.6mm;font-size:2.05mm;line-height:1.35;color:var(--p)}.bdc-box{width:9mm;height:4.2mm;border:.3mm solid #8a7f74;border-radius:.8mm;display:inline-block;vertical-align:middle}
.bdc-line{width:15mm;border-bottom:.25mm solid #b9ada0;height:3.8mm;display:inline-block}.bdc-ds{display:block;margin-top:.4mm;font-size:2.1mm;line-height:1.381;color:#6b625a}.bdc-other td{color:#9a8f84}.bdc-dots{display:inline-block;width:70mm;border-bottom:.25mm dotted #9a8f84;height:2.6mm}
.bdc-bottom{margin-top:auto;flex:0 0 auto}.bdc-bas{display:grid;grid-template-columns:1fr 62mm;gap:5mm;align-items:end}.bdc-cond{border:.3mm solid #e4dccf;border-radius:2mm;padding:2mm 3mm;font-size:2.25mm;line-height:1.45;color:#4a423b}
.bdc-ch{display:flex;justify-content:space-between;align-items:baseline;gap:3mm;margin-bottom:.6mm}.bdc-ch b{font-weight:500;color:var(--i);font-size:2.5mm;white-space:nowrap}.bdc-ch span{font-size:1.85mm;letter-spacing:.08em;text-transform:uppercase;color:var(--p);text-align:right}.bdc-note{margin-top:.8mm;font-size:1.95mm;color:#9a8f84}
.bdc-sum{border:.3mm solid var(--i);border-radius:2mm;overflow:hidden;font-size:2.7mm}.bdc-sum div{white-space:nowrap;gap:2mm;display:flex;justify-content:space-between;align-items:flex-end;padding:1.7mm 3mm;border-bottom:.2mm solid #e4dccf}
.bdc-sum div:last-child{border:none;background:var(--p);color:#fff;font-weight:500}.bdc-sum div:last-child .bdc-line{border-color:rgba(255,255,255,.7)}.bdc-sum .bdc-line{width:16mm}
.bdc-res{margin-top:2.4mm;border-top:.25mm dashed #b9ada0;padding-top:1.8mm;font-size:2.1mm;color:#6b625a;display:flex;gap:5mm;align-items:center}.bdc-res .bdc-ck{font-size:2.1mm;margin-right:0}.bdc-lnw{display:inline-block;width:20mm;border-bottom:.25mm solid #b9ada0;height:3.3mm}
.bdc-foot{font-size:1.85mm;color:#9a8f84;margin-top:1.4mm;display:flex;justify-content:space-between;gap:4mm;height:${FOOT_NEXT - 1.4}mm;align-items:flex-end;flex:0 0 auto}.bdc-a4>table+.bdc-foot{margin-top:auto}
.bdc-hd2{flex:0 0 auto;overflow:hidden}.bdc-hd2__top{display:flex;align-items:center;gap:4mm;height:9mm}.bdc-hd2__top img{height:5.5mm}.bdc-hd2__t{font-size:5.5mm}.bdc-hd2__s{font-size:2.3mm;letter-spacing:.12em;text-transform:uppercase;color:#6b625a;margin-left:auto;white-space:nowrap}
@media screen{body.impr{background:#8a857e;display:flex;flex-direction:column;align-items:center;gap:8mm;padding:8mm 0}body.apercu{display:grid;gap:4mm;background:#e9e3d8;width:${A4.w}mm}}`;

  let qrCharge = null;
  function qrPret() {
    if (typeof window.qrcode === 'function') { return Promise.resolve(); }
    if (!qrCharge) { qrCharge = new Promise(res => { const s = document.createElement('script'); s.src = st.assets + 'vendors/qrcode/qrcode.js'; s.onload = s.onerror = res; document.head.append(s); }); }
    return qrCharge;
  }

  function imprimer() {
    const e = erreurs();
    if (e.length) { st.msg = { ko: true, liste: e }; rendre(); return; }
    const w = window.open('', '_blank');
    if (!w) { st.msg = { ko: true, liste: ['Le navigateur a bloqué la fenêtre d’impression : autorisez les fenêtres pour ce site, puis recommencez.'] }; rendre(); return; }
    const garde = garder(), titre = ['Bon de commande', st.f.title.trim() || st.d.shop.name, st.f.langs.map(l => l.toUpperCase()).join('+')].join(' – ');
    w.document.open();
    w.document.write(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>${esc(titre)}</title><style>${css()}</style></head><body class="impr">${st.f.langs.map(l => bon(l).join('')).join('')}</body></html>`);
    w.document.close();
    const charge = img => img.complete ? null : new Promise(r => { img.onload = img.onerror = r; });
    w.document.fonts.ready.then(() => Promise.all([...w.document.images].map(charge))).then(() => { w.focus(); w.print(); });
    st.msg = { t: 'Le bon s’ouvre dans un nouvel onglet : imprimez-le, ou choisissez « Enregistrer au format PDF ».' + (garde ? '' : ' Vos choix n’ont pas pu être gardés sur cet ordinateur.') };
    rendre();
  }

  /* --- the gestures --------------------------------------------------------------------------------------------- */
  function geste(ev) {
    const b = ev.target.closest('[data-b]');
    if (!b || b.disabled) { return; }
    const a = b.dataset.b, v = b.dataset.v, f = st.f;
    if (a === 'relire') { if (f) { garder(); } charger(); return; }
    st.msg = null;
    const cles = { langs: () => { f.langs = v === 'fr+nl' ? ['fr', 'nl'] : [v]; if (!f.langs.includes(st.ap)) { st.ap = f.langs[0]; } }, unite: () => { f.lu = v; }, pk: () => { f.pk = !f.pk; }, dv: () => { f.dv = !f.dv; }, desc: () => { f.desc = !f.desc; }, aucun: () => { f.products = []; },
      prod: () => { const id = +v; f.products = f.products.includes(id) ? f.products.filter(x => x !== id) : f.products.concat(id); },
      catTout: () => { const ids = groupes().find(g => g.c.id === v).items.map(p => p.id), tous = ids.every(id => f.products.includes(id)); f.products = f.products.filter(id => !ids.includes(id)).concat(tous ? [] : ids); if (!tous) { st.ouverts.add(v); } },
      slotAjout: () => { const d = f.slots.at(-1); f.slots.push({ date: '', from: d ? d.from : '07:00', to: d ? d.to : '16:00' }); }, slotSuppr: () => { f.slots.splice(+v, 1); }, dlAjout: () => { f.dl.push({ for: '', until: '' }); }, dlSuppr: () => { f.dl.splice(+v, 1); } };
    if (cles[a]) { cles[a](); st.modifie = true; }
    else if (a === 'cat') { if (!st.ouverts.delete(v)) { st.ouverts.add(v); } }
    else if (a === 'ap') { st.ap = v; }
    else if (a === 'garder') { st.msg = garder() ? { t: 'Gardé sur cet ordinateur : le bon se rouvre tel quel.' } : { ko: true, liste: ['Le navigateur refuse de garder ces choix.'] }; }
    else if (a === 'imprimer') { imprimer(); return; }
    rendre(`[data-b="${a}"]${v == null ? '' : `[data-v="${CSS.escape(v)}"]`}`);
  }
  function saisie(ev) {
    const t = ev.target, k = t.dataset.k, i = +t.dataset.i;
    if (!k || !st.f) { return; }
    if (k === 'rech') { st.rech = t.value; st.el.querySelector('.bdcp-prod tbody').innerHTML = tableau(); return; }
    if (k === 'slot' || k === 'dl') { st.f[k === 'slot' ? 'slots' : 'dl'][i][t.dataset.c] = t.value; } else { st.f[k] = t.value; }
    st.modifie = true; st.el.querySelector('.bdcp-modif').hidden = false;
    clearTimeout(st.minuteur); st.minuteur = setTimeout(apercu, 250);
  }

  /* --- the page ------------------------------------------------------------------------------------------------- */
  function tableau() {
    const q = norm(st.rech.trim()), on = new Set(st.f.products);
    const h = groupes().map(g => {
      const vis = q ? g.items.filter(p => norm(p.name).includes(q)) : g.items; if (!vis.length) { return ''; }
      const n = g.items.filter(p => on.has(p.id)).length, tous = n === g.items.length, ouvert = q !== '' || st.ouverts.has(g.c.id);
      return `<tr class="cat"><td><button type="button" class="cb${tous ? ' on' : n ? ' mi' : ''}" role="checkbox" aria-checked="${tous ? 'true' : n ? 'mixed' : 'false'}" data-b="catTout" data-v="${esc(g.c.id)}" aria-label="Tout cocher : ${esc(g.c.name)}"></button></td>
        <td colspan="3"><button type="button" class="bdcp-cat" data-b="cat" data-v="${esc(g.c.id)}" aria-expanded="${ouvert}">${ouvert ? '▾' : '▸'} ${esc(g.c.name)} <span>${n} / ${g.items.length}</span></button></td></tr>`
        + (!ouvert ? '' : vis.map(p => `<tr class="${on.has(p.id) ? '' : 'off'}"><td><button type="button" class="cb${on.has(p.id) ? ' on' : ''}" data-b="prod" data-v="${p.id}" role="checkbox" aria-checked="${on.has(p.id)}" aria-label="${esc(p.name)}"></button></td><td>${esc(p.name)}</td><td class="n">${esc(prix(p.priceCents))}</td><td class="promo">${esc(promoDe(p))}</td></tr>`).join(''));
    }).join('');
    return h || `<tr><td colspan="4" class="bdcp-vide">${q ? `Aucun produit ne répond à « ${esc(st.rech)} ».` : 'Aucun produit au webshop du magasin.'}</td></tr>`;
  }
  const seg = (a, opts, on) => `<div class="seg">${opts.map(([v, t]) => `<button type="button" data-b="${a}" data-v="${v}" class="${on === v ? 'is-on' : ''}" aria-pressed="${on === v}">${t}</button>`).join('')}</div>`;
  const sw = (a, on, oui, non) => `<button type="button" class="switch bdcp-sw${on ? ' is-on' : ''}" role="switch" aria-checked="${on}" data-b="${a}"><span class="switch__track" aria-hidden="true"></span><span class="switch__label">${on ? oui : non}</span></button>`;
  const inp = (k, nom, attrs, cls) => `<input class="bdcp-in${cls ? ' ' + cls : ''}" data-k="${k}" aria-label="${esc(nom)}" value="${esc(st.f[k])}"${attrs || ''}>`;
  const jour = (k, i, c, type, nom, v) => `<input type="${type}" class="bdcp-in" data-k="${k}" data-i="${i}" data-c="${c}" aria-label="${nom}" value="${esc(v)}">`;

  function gauche() {
    const f = st.f, nb = f.products.length;
    const slots = f.slots.map((x, i) => `<div class="bdcp-l">${jour('slot', i, 'date', 'date', 'Jour de retrait', x.date)}${jour('slot', i, 'from', 'time', 'De', x.from)} – ${jour('slot', i, 'to', 'time', 'À', x.to)}<button type="button" class="linklike" data-b="slotSuppr" data-v="${i}" aria-label="Retirer ce jour">×</button></div>`).join('');
    const dls = f.dl.map((x, i) => `<div class="bdcp-l"><span>pour le</span>${jour('dl', i, 'for', 'date', 'Pour le', x.for)}<span>jusqu’au</span>${jour('dl', i, 'until', 'date', 'Jusqu’au', x.until)}<button type="button" class="linklike" data-b="dlSuppr" data-v="${i}" aria-label="Retirer cette date">×</button></div>`).join('');
    return `<section class="bdcp-card"><div class="bdcp-h"><span class="k">Produits sur le bon</span><span class="sp"></span><input type="search" class="bdcp-in bdcp-rech" data-k="rech" aria-label="Chercher un produit" placeholder="Chercher un produit" value="${esc(st.rech)}">${seg('langs', [['fr', 'FR'], ['nl', 'NL'], ['fr+nl', 'FR + NL']], f.langs.join('+'))}</div>
        <div class="bdcp-titre"><span>Titre</span>${inp('title', 'Titre', ' maxlength="80" placeholder="Ex. : Fêtes de fin d’année"', 'w')}</div>
        <div class="bdcp-titre"><span>Description</span>${sw('desc', f.desc, 'Avec la description du webshop', 'Sans la description')}</div>
        <div class="bdcp-defile"><table class="bdcp-t bdcp-prod"><thead><tr><th style="width:24px"></th><th>Produit</th><th class="n">Mon prix</th><th>Promotion</th></tr></thead><tbody>${tableau()}</tbody></table></div>
        <div class="bdcp-foot"><span>${nb} sur ${st.d.products.length}${nb ? ' · <button type="button" class="linklike" data-b="aucun">Tout décocher</button>' : ''}</span><span class="sp"></span><span>produits, prix et promotions lus dans TF Buddy · <button type="button" class="linklike" data-b="relire">relire</button></span></div>
        ${st.d.offers ? '' : '<p class="cal-alerte">TF Buddy ne rend pas les promotions : le bon s’imprime sans elles.</p>'}</section>
      <section class="bdcp-card"><div class="bdcp-h"><span class="k">Retrait et commande</span></div><table class="bdcp-t bdcp-d"><tbody>
        <tr><td>Jours de retrait</td><td>${slots}${f.slots.length < SLOTS_MAX ? '<button type="button" class="linklike" data-b="slotAjout">＋ un jour</button>' : ''}</td></tr>
        <tr><td>Commander au plus tard</td><td><div class="bdcp-l">${inp('lv', 'Délai', ' inputmode="numeric" size="3"')}${seg('unite', [['hours', 'heures'], ['days', 'jours']], f.lu)}<span>avant</span></div>${dls}${f.dl.length < DATES_MAX ? '<button type="button" class="linklike" data-b="dlAjout">＋ une date limite</button>' : ''}</td></tr>
        <tr><td>Acompte</td><td><div class="bdcp-l">${inp('dp', 'Acompte en %', ' inputmode="numeric" size="3"')}<span>%</span></div></td></tr>
        <tr><td>Retrait · livraison</td><td><div class="bdcp-l">${sw('pk', f.pk, 'Retrait', 'Pas de retrait')}${sw('dv', f.dv, 'Livraison', 'Pas de livraison')}${f.dv ? inp('rk', 'Rayon en km', ' inputmode="numeric" size="3"') + '<span>km · frais</span>' + inp('fee', 'Frais de livraison', ' inputmode="decimal" size="5" placeholder="0,00"') + '<span>€</span>' : ''}</div></td></tr>
        <tr><td>Pour commander</td><td><div class="bdcp-l">${inp('phone', 'Téléphone', ' size="16" maxlength="40" placeholder="Téléphone"')}${inp('email', 'E-mail', ' size="28" maxlength="80" placeholder="E-mail"')}</div></td></tr>
        <tr><td>Webshop (QR)</td><td>${inp('web', 'Webshop', ' type="url" placeholder="https://… le webshop du magasin"', 'w')}</td></tr>
        <tr><td>Mention FR · NL</td><td>${inp('nfr', 'Mention en français', ' maxlength="160" placeholder="FR : bûches glacées au congélateur dans l’heure"', 'w')}${inp('nnl', 'Mention en néerlandais', ' maxlength="160" placeholder="NL (vide : le français)"', 'w bdcp-nl')}</td></tr></tbody></table>
        ${st.msg ? `<div class="${st.msg.ko ? 'cv-ko' : 'cv-ok'}" role="${st.msg.ko ? 'alert' : 'status'}">${st.msg.liste ? st.msg.liste.map(esc).join('<br>') : esc(st.msg.t)}</div>` : ''}
        <div class="bdcp-pied"><button type="button" class="btn btn--primary" data-b="imprimer">Imprimer ou PDF</button><button type="button" class="btn" data-b="garder">Garder ces choix</button><span class="bdcp-modif"${st.modifie ? '' : ' hidden'}>modifications pas encore gardées</span><span class="sp"></span><span class="bdcp-nbf"></span></div>
        <p class="cal-src">Vos choix sont gardés sur cet ordinateur, pas dans TF Buddy.</p></section>`;
  }

  function apercu() {
    const cadre = st.el && st.el.querySelector('iframe'); if (!cadre || !st.f) { return; }
    const doc = cadre.contentDocument;
    if (!doc.getElementById('bon')) {
      doc.open(); doc.write(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><style id="bon">${css()}</style></head><body class="apercu"></body></html>`); doc.close();
    }
    const F = bon(st.ap), echelle = cadre.parentElement.clientWidth / (A4.w * 96 / 25.4), nl = st.f.langs.includes('nl');
    doc.body.innerHTML = F.join(''); doc.body.style.zoom = echelle;
    cadre.style.height = Math.ceil((F.length * A4.h + (F.length - 1) * 4) * 96 / 25.4 * echelle) + 'px';
    const n = st.f.langs.reduce((s, l) => s + (l === st.ap ? F.length : bon(l).length), 0);
    st.el.querySelector('.bdcp-nbf').textContent = st.f.langs.map(l => l.toUpperCase()).join(' + ') + ' · ' + n + (n > 1 ? ' feuilles A4' : ' feuille A4');
    st.el.querySelector('[data-ap="notes"]').innerHTML = nl && !st.d.dutch ? '<p class="cal-alerte">TF Buddy ne rend pas les noms néerlandais : le bon NL garde les noms français.</p>' : '';
  }

  function rendre(tenu) {
    const el = st.el; if (!el) { return; }
    if (!st.d) {
      el.innerHTML = st.err ? `<section class="bdcp-card"><p class="cal-alerte" role="alert">${esc(st.err)}</p><button type="button" class="btn" data-b="relire">Relire</button></section>` : '<section class="bdcp-card"><p class="bdcp-vide" role="status">Lecture des produits du webshop dans TF Buddy…</p></section>';
      return;
    }
    if (!el.querySelector('iframe')) { el.innerHTML = '<div class="bdcp-grid"><div class="bdcp-gauche"></div><aside class="bdcp-ap"><div class="bdcp-h" data-ap="tete"></div><div class="bdcp-frame"><iframe title="Aperçu du bon de commande" tabindex="-1"></iframe></div><div data-ap="notes"></div></aside></div>'; }
    const defile = el.querySelector('.bdcp-defile'), haut = defile ? defile.scrollTop : 0;
    el.querySelector('.bdcp-gauche').innerHTML = gauche();
    el.querySelector('.bdcp-defile').scrollTop = haut;
    if (typeof tenu === 'string') { el.querySelector(tenu)?.focus({ preventScroll: true }); }
    el.querySelector('[data-ap="tete"]').innerHTML = `<span class="k">Aperçu</span><span class="sp"></span>${st.f.langs.length > 1 ? seg('ap', [['fr', 'FR'], ['nl', 'NL']], st.ap) : ''}`;
    qrPret().then(apercu);
  }

  window.DashBon = {
    racine(shop, o) {
      Object.assign(st, { shop: String(shop), api: o.apiBase, assets: o.assets, logo: new URL(o.logo, location.href).href });
      st.el = document.createElement('div'); st.el.className = 'bdcp';
      st.el.addEventListener('click', geste);
      st.el.addEventListener('input', saisie);
      window.addEventListener('resize', () => { clearTimeout(st.minuteur); st.minuteur = setTimeout(apercu, 150); });
      charger();
      return st.el;
    },
  };
})();
