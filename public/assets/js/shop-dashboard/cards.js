/* Marketing › Cartes de visite: 85 × 55 mm, ten on an A4 sheet or a PDF for a printer.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/cartes.js); the shop record comes from TF Buddy.
   The choices, the logo and the drawing of the shop stay in this browser. */
(function () {
  'use strict';

  const { esc } = window.DashTfb;
  const CARTE = { w: 85, h: 55 }, FP = 3, TRAITS = 7, A4 = { w: 210, h: 297 }, GRILLE = { c: 2, l: 5 };
  const PL_G = (A4.w - CARTE.w * GRILLE.c) / 2, PL_H = (A4.h - CARTE.h * GRILLE.l) / 2;
  const FILET = '#F2C9A0';
  const IMG_MAX = 5 * 1024 * 1024;

  const DEFAUT = { couleur: 'primary', police: 'vank', illu: null, place: 'recto', nom: true, tel: true, tel2: true, email: true, horaires: true, web: true };

  const st = { shop: null, api: '', assets: '', reseau: '', aide: '', el: null, d: null, err: null, o: Object.assign({ recto: 'couleur', qr: 'webshop', lang: 'fr' }, DEFAUT), logo: null, deborde: false, note: null, garde: null };

  function charger() {
    st.d = null; st.err = null; rendre();
    window.DashTfb.fetch(st.api + '/dashboard/marketing/carte', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => ({})).then(j => r.ok ? j : Promise.reject(new Error(j.error || 'HTTP ' + r.status))))
      .then(d => { st.d = d; reprendre(); }).catch(e => { st.err = e.message; }).finally(rendre);
  }
  const cle = () => 'sd-cartes-' + st.shop;
  const image = v => typeof v === 'string' && v.startsWith('data:image/png;base64,') ? v : null;
  function reprendre() {
    let g = null;
    try { g = JSON.parse(localStorage.getItem(cle())); } catch (e) { /* storage refused: the default card */ }
    if (g && typeof g === 'object') {
      Object.keys(DEFAUT).forEach(k => { if (k !== 'illu' && typeof g[k] === typeof DEFAUT[k]) { st.o[k] = g[k]; } });
      st.o.illu = g.illu && image(g.illu.url) ? { name: String(g.illu.name || ''), url: g.illu.url } : null; st.logo = image(g.logo);
    }
    st.d.shop.logoUrl = st.logo || st.reseau;
  }
  /** The choices of the shop, kept in this browser. */
  function garder() {
    const g = { logo: st.logo }; Object.keys(DEFAUT).forEach(k => { g[k] = st.o[k]; });
    try { localStorage.setItem(cle(), JSON.stringify(g)); st.garde = { ko: false, t: 'Choix gardés sur cet ordinateur.' }; }
    catch (e) { st.garde = { ko: true, t: 'Le navigateur n’a pas pu garder vos choix : ils valent pour cette impression.' }; }
  }

  /* --- le QR : la bibliothèque du cockpit, chargée à la demande (comme qrcodes.js) ------------------------------------ */
  let qrCharge = null;
  function qrPret() {
    if (typeof window.qrcode === 'function') { return Promise.resolve(true); }
    if (!qrCharge) {
      qrCharge = new Promise(res => {
        const sc = document.createElement('script');
        sc.src = st.assets + 'vendors/qrcode/qrcode.js';
        sc.onload = () => res(typeof window.qrcode === 'function'); sc.onerror = () => res(false);
        document.head.appendChild(sc);
      });
    }
    return qrCharge;
  }
  function qrSvg(texte) {
    try { const q = window.qrcode(0, 'M'); q.addData(texte, 'Byte'); q.make(); return q.createSvgTag({ cellSize: 4, margin: 0, scalable: true, alt: 'QR code' }); }
    catch (e) { return ''; }
  }

  /* --- la carte -------------------------------------------------- */
  /** Les polices des imprimés : Gotham (300, 400, 500) pour le texte, Vank, Gotham ou Playwrite (« Manuscrite ») pour le
   *  nom ; adresses absolues (la fenêtre
   *  d'impression n'a pas d'adresse à elle). */
  function polices() {
    const f = new URL(st.assets + 'fonts/franchise-ui/', location.href).href;
    const face = (fam, fic, g) => `@font-face{font-family:'${fam}';src:url('${f}${fic}');font-weight:${g};font-display:block}`;
    return [face('CvGotham', 'Gotham_Light.otf', 300), face('CvGotham', 'Gotham_Book.otf', 400), face('CvGotham', 'Gotham_Medium.otf', 500), face('CvVank', 'GC_Vank.ttf', 400), face('CvScript', 'PlaywriteDEVA-Regular.ttf', 400)].join('\n');
  }
  const CSS_CARTE = `
.cvc-face{position:relative;overflow:hidden;text-align:left;background:var(--s);color:var(--i);font-family:'CvGotham',system-ui,sans-serif;font-weight:400;line-height:1.3;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.cvc-face *,.cvc-face *::before,.cvc-face *::after{box-sizing:border-box}
.cvc-face p{margin:0}.cvc-face img{display:block}
.cvc-trim{position:absolute;inset:var(--b)}
.cvc-face--couleur{background:var(--p);color:var(--s)}
.cvc-recto{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3mm;padding:5mm}
.cvc-logo{width:62mm;height:19mm;object-fit:contain}
.cvc-recto--seul .cvc-logo{height:27mm}
.cvc-logo--blanc{filter:brightness(0) invert(1)}
.cvc-logo-manque{display:flex;align-items:center;justify-content:center;width:62mm;height:19mm;border:0.35mm dashed currentColor;opacity:.55;font-weight:500;font-size:2.6mm;letter-spacing:.12em;text-transform:uppercase}
.cvc-recto--seul .cvc-logo-manque{height:27mm}
.cvc-recto__filet{width:9mm;height:0.35mm;background:var(--ab)}
.cvc-recto__nom{max-width:100%;font-weight:500;font-size:2.5mm;line-height:1.2;letter-spacing:.24em;text-align:center;text-transform:uppercase;overflow-wrap:anywhere}
.cvc-face--papier .cvc-recto__nom{color:var(--p)}
.cvc-verso{position:absolute;inset:0;display:flex;gap:3.5mm;padding:4.5mm 4.5mm 4.5mm 5mm}
.cvc-verso__texte{flex:1 1 0;min-width:0;display:flex;flex-direction:column;gap:0.8mm;overflow:hidden}
.cvc-verso__qui{flex:0 0 auto;padding-top:0.6mm;font-family:'CvVank','CvGotham',serif;font-size:3.9mm;line-height:1.08;letter-spacing:.02em;text-transform:uppercase;color:var(--p);overflow-wrap:anywhere}
.cvc-verso__filet{flex:0 0 auto;width:8mm;height:0.35mm;margin:1mm 0 1.2mm;background:var(--ab)}
.cvc-ligne{flex:0 0 auto;font-size:2.45mm;line-height:1.32;white-space:pre-line;overflow-wrap:anywhere}
.cvc-ligne--horaires{font-weight:300}
.cvc-ligne--web{margin-top:auto;padding-top:0.6mm;font-weight:500;color:var(--p)}
.cvc-verso__qr{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:1.2mm;width:20mm}
.cvc-qr{display:block;width:20mm;height:20mm;background:#fff}
.cvc-qr svg{display:block;width:100%;height:100%}
.cvc-verso__qrlib{font-weight:500;font-size:1.95mm;line-height:1.2;letter-spacing:.06em;text-align:center;text-transform:uppercase;color:var(--p)}
.cvc-feuille{position:relative;overflow:hidden;background:#fff}
.cvc-feuille__face{position:absolute}
.cvc-case{position:absolute;overflow:hidden}
.cvc-case>.cvc-face{position:absolute;left:-${FP}mm;top:-${FP}mm}
.cvc-fond{position:absolute;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.cvc-traits{position:absolute;left:0;top:0;pointer-events:none}
.cvc-police--gotham .cvc-verso__qui{font-family:'CvGotham',system-ui,sans-serif;font-weight:500;font-size:3.4mm;letter-spacing:.04em}
.cvc-police--playwrite .cvc-verso__qui{font-family:'CvScript',cursive;text-transform:none;letter-spacing:0;font-size:3.3mm;line-height:1.55;padding-top:0}
.cvc-police--playwrite .cvc-recto__nom{font-family:'CvScript',cursive;text-transform:none;letter-spacing:0;font-size:3mm;font-weight:400}
.cvc-police--vank .cvc-recto__nom{font-family:'CvVank','CvGotham',serif;font-size:3.2mm;letter-spacing:.08em;font-weight:400}
.cvc-illu{position:absolute;background:var(--p);-webkit-mask:var(--illu) center/contain no-repeat;mask:var(--illu) center/contain no-repeat;pointer-events:none}
.cvc-illu--recto{right:-5mm;bottom:-6mm;width:34mm;height:34mm;opacity:.28}
.cvc-face--couleur .cvc-illu--recto{background:var(--s);opacity:.22}
.cvc-illu--verso{right:4.5mm;top:4mm;width:15mm;height:15mm}
.cvc-pre{display:none}`;
  function feuilleEcran() {
    if (document.getElementById('cvc-feuille')) { return; }
    const s = document.createElement('style'); s.id = 'cvc-feuille';
    // Inside #sd, whose reset is stronger than a class alone.
    s.textContent = polices() + CSS_CARTE.replace(/(^|[},])(?=\.cvc-)/gm, '$1#sd ');
    document.head.appendChild(s);
  }

  /** Les horaires : ceux saisis pour la boutique tels quels, sinon la plage de l'ERP précédée d'« Ouvert ». */
  function horairesDe(m, nl) { return nl ? (m.openingHoursNl || m.openingHoursFr || m.hoursNl || m.hours || '') : (m.openingHoursFr || m.hours || ''); }
  function ligneHoraires(m, nl) {
    const propre = nl ? (m.openingHoursNl || m.openingHoursFr) : m.openingHoursFr;
    if (propre) { return propre; }
    const erp = horairesDe(m, nl);
    return erp ? (nl ? 'Open ' : 'Ouvert ') + erp : '';
  }
  /** L'adresse du webshop telle qu'elle s'imprime : sans « https:// », sans paramètre, sans « / » final. */
  function web(u) {
    if (!u) { return ''; }
    try { const p = new URL(u); return p.host + p.pathname.replace(/\/+$/, ''); }
    catch (e) { return String(u).replace(/^https?:\/\//, '').replace(/[?#].*$/, '').replace(/\/+$/, ''); }
  }
  function qrDe(m, o) {
    const nl = o.lang === 'nl';
    if (o.qr === 'webshop' && m.qrUrl) { return { url: m.qrUrl, lib: nl ? 'Bestel online' : 'Commander en ligne' }; }
    if (o.qr === 'maps' && m.mapsUrl) { return { url: m.mapsUrl, lib: nl ? 'Kom langs' : 'Venir au magasin' }; }
    return null;
  }
  function lignes(m, o) {
    return [
      ['adresse', m.address],
      ['tel', [o.tel ? m.phone : '', o.tel2 ? m.phone2 : ''].filter(Boolean).join(' · ')],
      ['email', o.email ? m.email : ''],
      ['horaires', o.horaires ? ligneHoraires(m, o.lang === 'nl') : ''],
      ['web', o.web ? web(m.qrUrl) : ''],
    ].filter(l => String(l[1] || '').trim() !== '');
  }
  /** Ce qui manque à la carte, hors logo (un vide n'imprime rien). */
  function manques(m, o) {
    const out = [];
    if (!m.address) { out.push('adresse'); }
    if (o.tel && !m.phone) { out.push('téléphone'); }
    if (o.email && !m.email) { out.push('e-mail'); }
    if (o.horaires && !horairesDe(m, o.lang === 'nl')) { out.push('horaires'); }
    if (o.qr === 'webshop' && !m.qrUrl) { out.push('QR (adresse du webshop)'); }
    if (o.qr === 'maps' && !m.mapsUrl) { out.push('QR (Google Maps)'); }
    return out;
  }
  /** La couleur choisie de la charte publiée (principale, accent ou encre) ; sans elle, la principale. */
  function principale() {
    const c = (st.d && st.d.colors) || {};
    return { primary: c.primary, accent: c.accent, ink: c.ink }[st.o.couleur] || c.primary;
  }
  function styleCouleurs() {
    const c = (st.d && st.d.colors) || {};
    const v = (x, defaut) => /^#[0-9a-f]{3,8}$/i.test(String(x || '')) ? x : defaut;
    return `width:${CARTE.w + FP * 2}mm;height:${CARTE.h + FP * 2}mm;--b:${FP}mm;--p:${v(principale(), 'var(--accent)')};--s:${v(c.secondary, 'var(--color-creme, #fff)')};--i:${v(c.ink, 'var(--ink)')};--ab:${v(c.rule, FILET)}`;
  }
  /** L'illustration de la médiathèque, en masque : elle prend la couleur de la carte (un dessin au trait, PNG transparent). */
  function illuFace(place) {
    const u = String(st.o.illu.url).replace(/['"()\\]/g, c => '\\' + c);
    return `<div class="cvc-illu cvc-illu--${place}" style="--illu:url('${esc(u)}')"></div>`;
  }
  /** Une face, fond perdu compris (91 × 61 mm) : le format fini est à 3 mm du bord. */
  function face(cote) {
    const m = st.d.shop, o = st.o, nl = o.lang === 'nl';
    let h;
    if (cote === 'recto') {
      const surCouleur = o.recto === 'couleur';
      h = `<div class="cvc-recto${o.nom ? '' : ' cvc-recto--seul'}">`
        + (m.logoUrl ? `<img class="cvc-logo${surCouleur ? ' cvc-logo--blanc' : ''}" src="${esc(m.logoUrl)}" alt="">` : '<div class="cvc-logo-manque">Logo du magasin à choisir</div>')
        + (o.nom ? `<div class="cvc-recto__filet"></div><div class="cvc-recto__nom">${esc(m.name)}</div>` : '') + '</div>'
        + (o.illu && o.place === 'recto' ? illuFace('recto') : '');
    } else {
      const q = qrDe(m, o);
      h = (o.illu && o.place === 'verso' ? illuFace('verso') : '') + `<div class="cvc-verso"><div class="cvc-verso__texte"><div class="cvc-verso__qui">L’Atelier By ${esc(m.name)}</div><div class="cvc-verso__filet"></div>`
        + lignes(m, o).map(l => `<p class="cvc-ligne cvc-ligne--${l[0]}">${esc(l[1])}</p>`).join('') + '</div>'
        + (q ? `<div class="cvc-verso__qr"><div class="cvc-qr">${qrSvg(q.url)}</div><div class="cvc-verso__qrlib">${esc(q.lib)}</div></div>` : '') + '</div>';
    }
    return `<div class="cvc-face cvc-face--${cote}${cote === 'recto' ? ' cvc-face--' + o.recto : ''} cvc-police--${o.police}" style="${styleCouleurs()}" lang="${nl ? 'nl' : 'fr'}"><div class="cvc-trim">${h}</div></div>`;
  }

  /* --- l'impression ----------------------------------------------------------------------------------------------- */
  /** Les traits de coupe aux abscisses `xs` et ordonnées `ys`, hors de la zone `z`, à `ecart` mm d'elle. */
  function traits(total, xs, ys, z, ecart) {
    const haut = z.y - ecart, bas = z.y + z.h + ecart, gauche = z.x - ecart, droite = z.x + z.w + ecart, L = 5;
    let g = '';
    xs.forEach(x => { g += `<line x1="${x}" y1="${Math.max(0, haut - L)}" x2="${x}" y2="${haut}"/><line x1="${x}" y1="${bas}" x2="${x}" y2="${Math.min(total.h, bas + L)}"/>`; });
    ys.forEach(y => { g += `<line x1="${Math.max(0, gauche - L)}" y1="${y}" x2="${gauche}" y2="${y}"/><line x1="${droite}" y1="${y}" x2="${Math.min(total.w, droite + L)}" y2="${y}"/>`; });
    return `<svg class="cvc-traits" viewBox="0 0 ${total.w} ${total.h}" width="${total.w}mm" height="${total.h}mm"><g stroke="#000" stroke-width="0.25" fill="none">${g}</g></svg>`;
  }
  function plancheA4(cote) {
    const c = (st.d && st.d.colors) || {};
    const fond = cote === 'recto' && st.o.recto === 'couleur' ? principale() : c.secondary;
    const f = face(cote);
    let h = `<div class="cvc-fond" style="left:${PL_G}mm;top:${PL_H}mm;width:${CARTE.w * GRILLE.c}mm;height:${CARTE.h * GRILLE.l}mm;background:${esc(fond || 'transparent')}"></div>`;
    for (let i = 0; i < GRILLE.c * GRILLE.l; i++) {
      h += `<div class="cvc-case" style="left:${PL_G + (i % GRILLE.c) * CARTE.w}mm;top:${PL_H + Math.floor(i / GRILLE.c) * CARTE.h}mm;width:${CARTE.w}mm;height:${CARTE.h}mm">${f}</div>`;
    }
    const xs = [0, 1, 2].map(k => PL_G + k * CARTE.w), ys = [0, 1, 2, 3, 4, 5].map(k => PL_H + k * CARTE.h);
    h += traits(A4, xs, ys, { x: PL_G, y: PL_H, w: CARTE.w * GRILLE.c, h: CARTE.h * GRILLE.l }, 1);
    return `<div class="cvc-feuille cvc-page" style="width:${A4.w}mm;height:${A4.h}mm">${h}</div>`;
  }
  function feuilleImprimeur(cote) {
    const d = FP + TRAITS, T = { w: CARTE.w + d * 2, h: CARTE.h + d * 2 };
    return `<div class="cvc-feuille cvc-page" style="width:${T.w}mm;height:${T.h}mm"><div class="cvc-feuille__face" style="left:${d - FP}mm;top:${d - FP}mm">${face(cote)}</div>`
      + traits(T, [d, d + CARTE.w], [d, d + CARTE.h], { x: d, y: d, w: CARTE.w, h: CARTE.h }, FP) + '</div>';
  }
  function nomDuMagasin() { return (st.d && st.d.shop && st.d.shop.name) || ('magasin ' + st.shop); }
  function imprimer(sorte) {
    st.note = null;
    const m = st.d && st.d.shop;
    if (!m) { return; }
    const imprimeur = sorte === 'imprimeur';
    if (imprimeur && st.deborde) { st.note = { ko: true, t: 'Le texte du verso dépasse de la carte : elle n’entre pas dans le PDF de l’imprimeur (la planche A4 la garde). Retirez les horaires ou le QR.' }; rendre(); return; }
    const w = window.open('', '_blank');
    if (!w) { st.note = { ko: true, t: 'Le navigateur a bloqué la fenêtre d’impression : autorisez les fenêtres pour ce site, puis recommencez.' }; rendre(); return; }
    const taille = imprimeur ? { w: CARTE.w + (FP + TRAITS) * 2, h: CARTE.h + (FP + TRAITS) * 2 } : A4;
    const pages = (imprimeur ? feuilleImprimeur('recto') + feuilleImprimeur('verso') : plancheA4('recto') + plancheA4('verso'))
      + (st.o.illu ? `<img class="cvc-pre" src="${esc(st.o.illu.url)}" alt="">` : '');
    const titre = ['Cartes de visite', nomDuMagasin(), st.o.lang.toUpperCase(), imprimeur ? 'imprimeur' : 'planche A4'].join(' – ').replace(/[<>&"]/g, '');
    w.document.open();
    w.document.write(`<!doctype html><html lang="${st.o.lang}"><head><meta charset="utf-8"><title>${titre}</title><style>${polices()}${CSS_CARTE}`
      + `@page{size:${taille.w}mm ${taille.h}mm;margin:0}html,body{margin:0;padding:0;background:#fff}.cvc-page{break-after:page}.cvc-page:last-child{break-after:auto}`
      + `@media screen{body{background:#8a857e;display:flex;flex-direction:column;align-items:center;gap:8mm;padding:8mm 0}}</style></head><body>${pages}</body></html>`);
    w.document.close();
    const charge = img => img.complete ? Promise.resolve() : new Promise(r => { img.addEventListener('load', r); img.addEventListener('error', r); });
    w.document.fonts.ready.then(() => Promise.all(Array.from(w.document.images).map(charge))).then(() => { w.focus(); w.print(); });
    st.note = { ko: false, t: imprimeur ? 'PDF de l’imprimeur : le recto puis le verso, 85 × 55 mm, 3 mm de fond perdu et les traits de coupe. Choisissez « Enregistrer au format PDF ».'
      : 'Planche A4 : la feuille des rectos puis celle des versos. Imprimez en recto verso (bord long), à 100 %, puis coupez aux traits.' };
    rendre();
  }

  /* --- the logo and the drawing: a picture of this computer ------------------------------------------------------- */
  /** The picture as a PNG of 900 pixels at most, transparent where it was. */
  function lirePhoto(f) {
    if (!/^image\//.test(f.type)) { return Promise.reject(new Error('Une image est attendue (PNG, JPEG, WebP…).')); }
    if (f.size > IMG_MAX) { return Promise.reject(new Error('Image trop lourde : 5 Mo au plus.')); }
    return new Promise((res, rej) => {
      const url = URL.createObjectURL(f), img = new Image();
      img.onload = () => {
        const w = img.naturalWidth || 900, h = img.naturalHeight || 900, k = Math.min(1, 900 / Math.max(w, h)), c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(w * k)); c.height = Math.max(1, Math.round(h * k)); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url); res(c.toDataURL('image/png'));
      };
      img.onerror = () => { URL.revokeObjectURL(url); rej(new Error('Cette image ne se lit pas.')); };
      img.src = url;
    });
  }
  function importer(quoi, f) {
    st.note = null;
    lirePhoto(f).then(u => {
      if (quoi === 'logo') { st.logo = u; st.d.shop.logoUrl = u; } else { st.o.illu = { name: f.name.replace(/\.[^.]+$/, '').slice(0, 60), url: u }; }
      garder();
    }).catch(e => { st.note = { ko: true, t: e.message }; }).finally(rendre);
  }
  const choisir = (quoi, t, cls) => `<label class="${cls || 'btn btn--sm'} cv-fichier">${t}<input type="file" accept="image/*" data-cv-import="${quoi}"></label>`;

  /* --- la page ---------------------------------------------------------------------------------------------------- */
  function seg(cle, titre, choix) {
    return `<div class="cv-opt"><b>${titre}</b><div class="cv-seg" role="group" aria-label="${esc(titre)}">`
      + choix.map(c => `<button type="button" class="${st.o[cle] === c[0] ? 'on' : ''}" aria-pressed="${st.o[cle] === c[0]}" data-cv-o="${cle}" data-v="${c[0]}">${c[1]}</button>`).join('') + '</div></div>';
  }
  /** La couleur de la carte : une couleur de la charte publiée (la pastille la montre). */
  function couleursHtml() {
    const c = st.d.colors || {};
    const ch = [['primary', 'Principale'], ['accent', 'Accent'], ['ink', 'Encre']].filter(x => /^#[0-9a-f]{3,8}$/i.test(String(c[x[0]] || '')));
    return `<div class="cv-opt"><b>Couleur</b><div class="cv-seg" role="group" aria-label="Couleur">` + ch.map(x => `<button type="button" class="${st.o.couleur === x[0] ? 'on' : ''}" aria-pressed="${st.o.couleur === x[0]}" data-cv-g="couleur" data-v="${x[0]}">`
      + `<i class="cv-pastille" style="background:${esc(c[x[0]])}"></i>${x[1]}</button>`).join('') + '</div></div>';
  }
  /** La police du nom (recto) et du titre (verso), chaque bouton écrit dans la sienne. */
  function policeHtml() {
    const ch = [['vank', 'Vank', "'CvVank'"], ['gotham', 'Gotham', "'CvGotham'"], ['playwrite', 'Manuscrite', "'CvScript'"]];
    return `<div class="cv-opt"><b>Police du nom</b><div class="cv-seg" role="group" aria-label="Police du nom">` + ch.map(x => `<button type="button" class="${st.o.police === x[0] ? 'on' : ''}" aria-pressed="${st.o.police === x[0]}" data-cv-g="police" data-v="${x[0]}" style="font-family:${x[2]},sans-serif">${x[1]}</button>`).join('') + '</div></div>';
  }
  function illuHtml() {
    const i = st.o.illu;
    return '<div class="cv-opt"><b>Illustration</b>' + (i
      ? `<div class="cv-illu-l"><img src="${esc(i.url)}" alt=""><span>${esc(i.name)}</span>${choisir('illu', 'Changer', 'cv-lien')}<button type="button" class="cv-lien" data-cv-act="sansillu">Retirer</button></div>`
        + `<div class="cv-seg" role="group" aria-label="Place de l’illustration">${[['recto', 'Au recto'], ['verso', 'Au verso']].map(x => `<button type="button" class="${st.o.place === x[0] ? 'on' : ''}" aria-pressed="${st.o.place === x[0]}" data-cv-g="place" data-v="${x[0]}">${x[1]}</button>`).join('')}</div>`
      : `<div>${choisir('illu', 'Choisir une image')}<div class="cv-aide">Un dessin au trait sur fond transparent (PNG) : il prend la couleur de la carte.</div></div>`) + '</div>';
  }
  /** Les lignes de la carte : le nom et l'adresse toujours, les autres à l'interrupteur du design system. Une ligne vide
   *  dans la fiche n'a pas d'interrupteur : elle ne s'imprime pas. */
  function lignesHtml() {
    const m = st.d.shop, o = st.o, nl = o.lang === 'nl';
    const L = [
      ['', 'Nom', 'L’Atelier By ' + m.name],
      ['', 'Adresse', m.address],
      ['nom', 'Nom sous le logo', m.name],
      ['tel', 'Téléphone', m.phone],
      ['tel2', 'Téléphone 2', m.phone2],
      ['email', 'E-mail', m.email],
      ['horaires', 'Horaires', ligneHoraires(m, nl)],
      ['web', 'Webshop', web(m.qrUrl)],
    ].filter(x => x[0] === '' || x[0] === 'nom' || String(x[2] || '').trim() !== '');
    return '<div class="cv-opt"><b>Lignes de la carte</b><div class="cv-lg">' + L.map(x => `<div class="cv-lg-l${x[0] && !o[x[0]] ? ' off' : ''}"><span class="cv-lg-n">${x[1]}</span><span class="cv-lg-v">${esc(x[2] || '')}</span>`
      + (x[0] ? `<button type="button" class="switch cv-sw${o[x[0]] ? ' is-on' : ''}" role="switch" aria-checked="${!!o[x[0]]}" aria-label="${esc(x[1])}" data-cv-t="${x[0]}"><span class="switch__track" aria-hidden="true"></span></button>`
        : '<span class="cv-lg-t">toujours</span>') + '</div>').join('') + '</div></div>';
  }
  function rendre() {
    const el = st.el; if (!el) { return; }
    let h;
    if (!st.d && !st.err) { h = '<div class="cv-attente">Lecture de la fiche du magasin…</div>'; }
    else if (!st.d) { h = `<div class="cv-ko" role="alert">${esc(st.err)}</div><button type="button" class="btn" data-cv-act="relire">Relire</button>`; }
    else {
      feuilleEcran();
      const m = st.d.shop, man = manques(m, st.o), qrOk = typeof window.qrcode === 'function';
      h = (st.err ? `<div class="cv-ko">${esc(st.err)}</div>` : '')
        + `<div class="cv-bloc"><div class="cv-gauche"><div class="cv-faces">
            <div class="cv-face"><span>Recto</span><div class="cv-carte"><div class="cv-fini">${face('recto')}</div></div></div>
            <div class="cv-face"><span>Verso</span><div class="cv-carte"><div class="cv-fini">${qrOk || st.o.qr === 'aucun' ? face('verso') : ''}</div></div></div></div>
            <div class="cv-etat">
              ${st.deborde ? '<div class="cv-ko">Le texte du verso dépasse de la carte : elle n’entre pas dans le PDF de l’imprimeur (la planche A4 la garde).</div>' : ''}
              ${man.length ? `<div class="cv-or">Inconnu, donc non imprimé : ${esc(man.join(', '))}.</div>` : (!st.deborde ? '<div class="cv-ok">Prête à imprimer.</div>' : '')}
            </div>
            <div class="cv-logo-bt">${choisir('logo', st.logo ? 'Changer le logo du magasin' : 'Mettre le logo du magasin')}${st.logo ? '<button type="button" class="cv-lien" data-cv-act="reseau">Reprendre le logo du réseau</button>' : ''}</div>
            <div class="cv-aide">${st.logo ? '' : 'Le logo du réseau s’imprime tant que vous n’en choisissez pas un autre. '}Sur la carte couleur, il passe en blanc : un logo détouré (PNG transparent) s’y lit le mieux.</div></div>
          <div class="cv-opts">
            ${seg('recto', 'Recto', [['couleur', 'Couleur'], ['papier', 'Papier']])}
            ${seg('qr', 'QR au verso', [['webshop', 'Webshop'], ['maps', 'Google Maps'], ['aucun', 'Aucun']])}
            ${seg('lang', 'Langue', [['fr', 'Français'], ['nl', 'Néerlandais']])}
            ${couleursHtml()}
            ${policeHtml()}
            ${illuHtml()}
            ${lignesHtml()}
            ${st.garde ? `<div class="${st.garde.ko ? 'cv-ko' : 'cv-gris'}">${esc(st.garde.t)}</div>` : ''}
            <div class="cv-acts"><button type="button" class="btn btn--primary" data-cv-print="planche">Planche A4 · 10 cartes</button><button type="button" class="btn" data-cv-print="imprimeur"${st.deborde ? ' disabled' : ''}>PDF pour l’imprimeur</button></div>
            ${st.note ? `<div class="${st.note.ko ? 'cv-ko' : 'cv-gris'}">${esc(st.note.t)}</div>` : ''}
          </div></div>
        <div class="cv-pied">Planche A4 : à imprimer en recto verso (bord long), à 100 %. PDF imprimeur : 3 mm de fond perdu, traits de coupe. Les coordonnées sont celles de la fiche du magasin ; une erreur : <a class="cv-lien cv-lien--a" href="${esc(st.aide)}">la signaler au siège</a>.</div>`;
      if (!qrOk && st.o.qr !== 'aucun') { qrPret().then(ok => { if (ok) { rendre(); } else { if (!st.err) { st.err = 'Le générateur de QR n’a pas été chargé.'; rendre(); } } }); }
    }
    const tenu = document.activeElement, sel = tenu && el.contains(tenu) && [...tenu.attributes].filter(a => a.name.startsWith('data-')).map(a => `[${a.name}="${CSS.escape(a.value)}"]`).join('');
    el.innerHTML = h;
    if (sel) { el.querySelector(sel)?.focus({ preventScroll: true }); }
    mesurer();
  }
  /** Le texte du verso tient-il dans la carte ? Mesuré une fois les polices là (une police de repli est plus étroite). */
  function mesurer() {
    const verif = () => {
      const t = st.el && st.el.querySelector('.cv-carte .cvc-verso__texte');
      if (!t) { return; }
      const d = t.scrollHeight > t.clientHeight + 1;
      if (d !== st.deborde) { st.deborde = d; rendre(); }
    };
    verif();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(verif); }
  }
  function brancher(el) {
    el.addEventListener('click', ev => {
      const o = ev.target.closest('[data-cv-o]');
      if (o) { st.o[o.dataset.cvO] = o.dataset.v; st.note = null; rendre(); return; }
      const g = ev.target.closest('[data-cv-g]');
      if (g) { if (st.o[g.dataset.cvG] !== g.dataset.v) { st.o[g.dataset.cvG] = g.dataset.v; st.note = null; garder(); } rendre(); return; }
      const t = ev.target.closest('[data-cv-t]');
      if (t) { st.o[t.dataset.cvT] = !st.o[t.dataset.cvT]; st.note = null; garder(); rendre(); return; }
      const p = ev.target.closest('[data-cv-print]'); if (p) { if (!p.disabled) { imprimer(p.dataset.cvPrint); } return; }
      const a = ev.target.closest('[data-cv-act]'); if (!a) { return; }
      st.note = null;
      if (a.dataset.cvAct === 'relire') { charger(); return; }
      if (a.dataset.cvAct === 'sansillu') { st.o.illu = null; } else { st.logo = null; st.d.shop.logoUrl = st.reseau; }
      garder(); rendre();
    });
    el.addEventListener('change', ev => {
      const f = ev.target.closest('[data-cv-import]'); if (f && f.files[0]) { importer(f.dataset.cvImport, f.files[0]); }
    });
  }

  window.DashCartes = {
    racine(shop, o) {
      Object.assign(st, { shop: String(shop), api: o.apiBase, assets: o.assets, reseau: new URL(o.logo, location.href).href, aide: o.aide });
      st.el = document.createElement('div'); st.el.className = 'cv'; brancher(st.el);
      charger();
      return st.el;
    },
  };
})();
