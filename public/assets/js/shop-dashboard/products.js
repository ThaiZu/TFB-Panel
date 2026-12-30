/* Products: prices, on sale at the till, sale periods, stock and waste.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/produits.js); panel.js gives it its connection. */
(function () {
  'use strict';
  const esc = window.DashTfb.esc;
  const nf = (n, d) => (Number(n) || 0).toLocaleString('fr-BE', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }).replace(/\s/g, ' ');
  const fE = n => n == null ? '—' : nf(n, 2) + ' €';
  const fQ = n => n == null ? '—' : nf(n, Number.isInteger(+n) ? 0 : 2);
  const fP = n => n == null ? '—' : nf(n, 1) + ' %';
  const fD = s => s ? String(s).slice(8, 10) + '/' + String(s).slice(5, 7) : '—';
  const fMd = s => s ? String(s).slice(3, 5) + '/' + String(s).slice(0, 2) : '—';
  const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const AUJ = () => ymd(new Date());
  const pl = (n, un, plusieurs) => n > 1 ? plusieurs : un;
  const norm = s => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
  const SVG = d => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  const ICO_X = 'M18 6L6 18M6 6l12 12';
  const ONGLETS = [['tarifs', 'Tarifs'], ['caisse', 'En caisse'], ['periodes', 'Périodes'], ['stock', 'Stock'], ['pertes', 'Pertes']];
  const MIENS = ONGLETS.slice(1).map(x => x[0]);
  const LECTURE = ['tarifs', 'caisse'];
  const miens = () => st.lecture ? LECTURE : MIENS;
  const LANGUES = [['fr', 'FR'], ['nl', 'NL'], ['en', 'EN'], ['it', 'IT'], ['pl', 'PL']];
  /** Le nombre compté (StockService : jusqu'à quatre décimales) et une quantité jetée (au-dessus de 0). */
  const QTE = /^\d{1,8}(?:[.,]\d{1,4})?$/;
  const cleUnique = () => (window.crypto && crypto.randomUUID ? crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2))).replace(/[^a-zA-Z0-9_-]/g, '');
  const premierDuMois = j => j.slice(0, 8) + '01';
  const moisAvant = j => { const d = new Date(j.slice(0, 7) + '-15T12:00:00'); d.setMonth(d.getMonth() - 1); const a = ymd(d).slice(0, 7); const f = new Date(+a.slice(0, 4), +a.slice(5, 7), 0); return [a + '-01', ymd(f)]; };
  const joursAvant = (j, n) => { const d = new Date(j + 'T12:00:00'); d.setDate(d.getDate() - n); return ymd(d); };

  const st = { shop: null, api: '', el: null, onglet: 'tarifs', onOnglet: null, lecture: false, D: {}, err: {}, lit: {}, msg: null, busy: false, mo: null, lang: 'fr',
    t: { q: '', cat: '', filtre: '', sel: null, vu: null, haut: false, edit: null, date: null, recalc: false }, c: { q: '', filtre: 'non', ouvert: null }, p: { filtre: 'encours', coches: [], q: '', rec: 'toutes' },
    s: { vue: 'stock', q: '', filtre: 'tous', edit: null, du: null, au: null, sens: 'all', type: '', mq: '', raison: '', produit: null, produitNom: '', pile: [], curseur: '', ouvert: null },
    w: { du: null, au: null, filtre: 'tous', decl: null, q: '', tri: 'valeur', sens: -1 } };

  /* ── Les appels ─────────────────────────────────────────────────────────────────────────────────────────────── */
  const C = window.DashTfb.client(st, { prefixePost: '/dashboard/produits/' });
  const { get, post } = C;
  const tfb = C.entetes;
  function lire(cle, chemin, prm, force) {
    if (!force && (st.D[cle] || st.lit[cle])) { return Promise.resolve(st.D[cle]); }
    st.lit[cle] = true; delete st.err[cle];
    return get(chemin, prm).then(d => { st.D[cle] = d; return d; })
      .catch(e => { st.err[cle] = e.message; delete st.D[cle]; })
      .finally(() => { delete st.lit[cle]; rendre(); });
  }
  const R = {
    tarifs: f => lire('tarifs', '/dashboard/produits/tarifs', st.t.date ? { date: st.t.date } : null, f),
    cout: (id, f) => lire('cout|' + id, '/dashboard/produits/cout', { id }, f),
    fiche: (id, f) => lire('fiche|' + id, '/dashboard/produits/fiche', { id }, f),
    caisse: f => lire('caisse', '/dashboard/produits/caisse', null, f),
    detail: (id, f) => lire('dg|' + id, '/dashboard/produits/caisse-detail', { id }, f),
    periodes: f => lire('periodes', '/dashboard/produits/periodes', null, f),
    stock: f => lire('stock', '/dashboard/produits/stock', null, f),
    mouvements: f => lire(cleMv(), '/dashboard/produits/mouvements', Object.assign(filtresMv(), st.s.curseur ? { curseur: st.s.curseur } : {}), f),
    pertes: f => lire('pertes|' + st.w.du + '|' + st.w.au, '/dashboard/produits/pertes', { du: st.w.du, au: st.w.au }, f),
    perteProduits: f => lire('perteProduits', '/dashboard/produits/perte-produits', null, f),
  };
  // Les filtres des mouvements (movements.twig : q, type, raison, sens, produit) : les mêmes pour l'écran et le CSV.
  function filtresMv() {
    const F = { du: st.s.du, au: st.s.au, sens: st.s.sens };
    if (st.s.type) { F.type = st.s.type; }
    if (st.s.raison) { F.raison = st.s.raison; }
    if (st.s.mq) { F.q = st.s.mq; }
    if (st.s.produit) { F.produit = st.s.produit; }
    return F;
  }
  const cleMv = () => 'mv|' + JSON.stringify(filtresMv()) + '|' + st.s.curseur;
  function charger(force) {
    const o = st.onglet;
    if (o === 'tarifs') { return R.tarifs(force); }
    if (o === 'caisse') { return Promise.all([R.caisse(force), st.c.ouvert ? R.detail(st.c.ouvert, force) : null]); }
    if (o === 'periodes') { return R.periodes(force); }
    if (o === 'stock') { return st.s.vue === 'mouvements' ? R.mouvements(force) : R.stock(force); }
    if (o === 'pertes') { return Promise.all([R.pertes(force), st.w.decl ? R.perteProduits(force) : null]); }
    return Promise.resolve();
  }
  function ecrire(action, corps, texte, apres) {
    st.busy = true; st.msg = null; rendre();
    return post(action, corps).then(d => { st.msg = { texte: typeof texte === 'function' ? texte(d) : texte }; if (apres) { apres(d); } })
      // Sans réponse de TF Buddy : l'issue est incertaine, rien n'est renvoyé ; le formulaire se ferme et la page se relit.
      .catch(e => { st.msg = { err: e.message, corps: e.corps || null }; if (e.corps && e.corps.incertain) { st.s.edit = null; st.w.decl = null; st.t.edit = null; st.t.recalc = false; } if (e.corps && e.corps.relire) { st.D = {}; charger(true); } })
      .finally(() => { st.busy = false; rendre(); });
  }
  // Les documents s'ouvrent dans l'aperçu commun (doc.js) : composés au gabarit des documents, l'original TF Buddy à côté ;
  // les mouvements de stock se téléchargent en CSV.
  // The waste detail is TF Buddy's own file: its reasons, employees and times are nowhere else.
  const doc = prm => window.DashDoc.ouvrir({ url: st.api + '/dashboard/produits/document?' + new URLSearchParams(Object.assign({ shop: st.shop }, prm, prm.type === 'pertes-detail' ? { original: 1 } : {})).toString(), entetes: tfb,
    titre: { tarifs: 'Liste des prix', periode: 'Période de vente', periodes: 'Périodes de vente', mouvements: 'Mouvements de stock', pertes: 'Pertes', 'pertes-detail': 'Pertes, le détail',
      allergenes: 'Allergènes', fiche: 'Fiche technique', 'sous-recette': 'Fiche technique de la sous-recette' }[prm.type] || 'Document',
    err: m => { st.msg = { err: m }; rendre(); } });

  /* ── Les morceaux de page ───────────────────────────────────────────────────────────────────────────────────── */
  const carte = h => `<section class="card table-card cai-carte"><div class="table-scroll">${h}</div></section>`;
  const resume = h => `<p class="cai-res">${h}</p>`;
  const attente = t => C.attente(t);
  const seg = (act, L, on) => `<div class="seg cai-seg" role="group">${L.map(([k, l]) => `<button type="button" class="${String(k) === String(on) ? 'is-on' : ''}" data-act="${act}" data-v="${esc(k)}">${l}</button>`).join('')}</div>`;
  const magasinConnecte = C.connecte;
  const sansMagasin = quoi => magasinConnecte() ? '' : `<p class="cai-aide cai-att">Pour ${quoi}, reconnectez-vous : TF Buddy l’inscrit au nom de la personne connectée. <button type="button" class="linklike" data-act="tfb-connecter">se connecter</button></p>`;
  function message() {
    const m = st.msg;
    if (!m) { return ''; }
    return `<div class="cai-msg ${m.err ? 'cai-ko' : 'cai-ok'}">${esc(m.err || m.texte)}${m.corps && m.corps.refus ? C.LIEN : ''}</div>`;
  }
  function refus(D, err, quoi) {
    const texte = err || (D && (D.texte || D.motif)) || ('TF Buddy ne donne pas ' + quoi + '.');
    return C.refus(texte, false);
  }
  function pret(cle, quoi) {
    const D = st.D[cle];
    if (!D && !st.err[cle]) { return [null, attente('Lecture ' + quoi + ' dans TF Buddy…')]; }
    if (!D || !D.ok) { return [null, refus(D, st.err[cle], quoi)]; }
    return [D, null];
  }
  function tete(outils) {
    return `<div class="cai-tete"><nav class="page-tabs cai-tabs" aria-label="Produits">${st.lecture ? '' : `<a class="page-tabs__tab" href="${esc(window.DashTfb.adresses.produits)}">Liste</a><a class="page-tabs__tab" href="${esc(window.DashTfb.adresses.developpement)}">Développement</a>`}${ONGLETS.filter(([k]) => !st.lecture || LECTURE.includes(k)).map(([k, l]) => `<button type="button" class="page-tabs__tab${k === st.onglet ? ' is-on' : ''}" data-act="onglet" data-v="${k}">${l}</button>`).join('')}</nav>${outils ? `<div class="cai-outils">${outils}</div>` : ''}</div>`;
  }
  const recherche = (id, v, ph) => `<input class="input cai-q" type="search" id="${id}" placeholder="${esc(ph)}" value="${esc(v)}" aria-label="${esc(ph)}">`;
  const langues = () => `<span class="pdt-lang" role="group" aria-label="Langue du PDF">${LANGUES.map(([k, l]) => `<button type="button" class="linklike${k === st.lang ? ' pdt-on' : ''}" data-act="lang" data-v="${k}">${l}</button>`).join(' ')}</span>`;
  const coefTxt = (k, e, cible) => k == null ? '<span class="cai-faible">—</span>' : `<span class="${e === 'ok' ? 'cai-ok' : e === 'att' ? 'cai-att' : 'cai-ko'}" title="coefficient de la catégorie : ${nf(cible, 2)}">${nf(k, 2)}</span>`;
  /** Les prix des concurrents : la fourchette ; les relevés au survol. En ocre si le prix du magasin est au-dessus du plus cher. */
  const concTxt = p => {
    const c = p.concurrents;
    if (!c) { return '<span class="cai-faible">—</span>'; }
    const titre = c.releves.map(r => `${r.nom} ${fE(r.prix)}${r.vu ? ' (vu le ' + fD(r.vu) + ')' : ''}`).join(' · ') + (c.n > c.releves.length ? ` · et ${c.n - c.releves.length} autres` : '');
    return `<span class="${p.prix > 0 && p.prix > c.max + 0.005 ? 'cai-att' : ''}" title="${esc(titre)}">${c.min === c.max ? fE(c.min) : nf(c.min, 2) + ' – ' + fE(c.max)}</span>`;
  };

  /* ── Tarifs ─────────────────────────────────────────────────────────────────────────────────────────────────── */
  /* The four states of a product, one tile each; a second click lifts the filter. */
  const T_ETATS = [['ko', 'À corriger'], ['att', 'Proche de la cible'], ['ok', 'À la cible'], ['nc', 'À compléter']];
  const T_ORDRE = ['ko', 'att', 'nc', 'ok'];
  const T_COEF = { ok: 'cai-ok', att: 'cai-att', ko: 'cai-ko', nc: 'cai-faible' };
  const cts = v => Math.round(v * 100) / 100;
  /** The five cents above and below: a price advised at 3,96 € is written 4,00 €, never 3,95 € under the target. */
  const haut5 = v => cts(Math.ceil(v * 20 - 1e-6) / 20), bas5 = v => cts(Math.floor(v * 20 + 1e-6) / 20);
  const prixLu = v => { const s = String(v == null ? '' : v).trim().replace(',', '.'); return /^\d{1,5}(\.\d{1,2})?$/.test(s) && +s > 0 ? +s : null; };
  const prixSaisi = v => v > 0 ? Number(v).toFixed(2).replace('.', ',') : '';
  const borne = v => Math.max(0, Math.min(100, v));
  /** What has a price of its own: the product (unless only its portions are sold), then each portion. */
  const tArticles = p => (p.prix > 0 || !p.portions.length ? [{ type: 'prix', id: p.id, p, o: p }] : []).concat(p.portions.map(o => ({ type: 'portion', id: o.id, p, o })));
  /** The gauge at a price: the rule of the server (pdtCoefEtat), the target of the category being 1 − 1 ÷ coefficient. */
  function tCalcul(a, x) {
    const o = a.o, cible = a.p.coefCible, sur = o.coutEtat === 'complet' && o.cout > 0;
    const conseil = sur ? haut5(o.cout * cible) : null, r = { cible: borne((1 - 1 / cible) * 100), conseil, k: null, marge: null, plein: 0, e: 'nc' };
    if (!sur || !(x > 0)) { return r; }
    r.k = cts(x / o.cout); r.e = r.k >= cible ? 'ok' : r.k >= 0.7 * cible ? 'att' : 'ko'; r.plein = borne((1 - o.cout / x) * 100);
    // The margin read in TF Buddy at the price of today; at another price, the same cost.
    r.marge = o.marge == null || !(o.prix > 0) ? (1 - o.cout / x) * 100 : x === o.prix ? o.marge : (1 - (1 - o.marge / 100) * o.prix / x) * 100;
    return r;
  }
  const tEtat = a => a.o.horsMax != null || a.o.coefEtat === 'ko' || (a.o.marge != null && a.o.marge < 0) || (a.type === 'prix' && a.p.margeEcart != null && a.p.margeEcart < 0) ? 'ko' : a.o.coefEtat || 'nc';
  const tEtatProduit = p => { const E = tArticles(p).map(tEtat); return T_ORDRE.find(e => E.includes(e)); };
  const tJauge = (c, e) => `<span class="pdt-j pdt-j--${e}" aria-hidden="true"><i style="width:${c.plein.toFixed(1)}%"></i><b style="left:${c.cible.toFixed(1)}%"></b></span>`;
  const tPct = (v, d = 0) => nf(v, d).replace('-', '−') + ' %';
  const tManque = o => { const c = o.coutEtat === 'partiel' ? 'coût partiel' : o.coutEtat !== 'complet' ? 'coût à compléter' : ''; return o.prix > 0 ? c : c ? 'prix à fixer, ' + c : 'prix à fixer'; };
  function tLigne(a) {
    const o = a.o, p = a.p, c = tCalcul(a, o.prix), on = st.t.vu && st.t.vu.type === a.type && st.t.vu.id === a.id;
    const dit = [o.horsMax != null ? 'au-dessus du maximum' : '', a.type === 'prix' && p.margeEcart != null && p.margeEcart < 0 ? 'marge attendue ' + fP(p.margeAttendue) : '', a.type === 'prix' && p.caisse === false ? 'pas en caisse' : '',
      a.type === 'portion' && !o.pret ? 'pas prête à la vente' : '', a.type === 'portion' && !o.aSonPrix ? 'prix à fixer' : ''].filter(Boolean).join(' · ');
    return `<tr class="pdt-l${on ? ' is-on' : ''}${a.type === 'portion' ? ' pdt-l--portion' : ''}" data-act="choisir" data-type="${a.type}" data-id="${a.id}"><td><button type="button" class="pdt-l-nom" id="pdt-l-${a.type}-${a.id}" data-act="choisir" data-type="${a.type}" data-id="${a.id}" aria-pressed="${on}">${esc(o.nom)}</button>${dit ? `<span class="sub cai-ko">${esc(dit)}</span>` : ''}</td>
      <td>${c.k != null ? tJauge(c, c.e) : `<span class="pdt-l-vide">${tManque(o)}</span>`}</td><td class="num pdt-l-m ${T_COEF[c.e]}">${c.marge != null ? tPct(c.marge) : '—'}</td>
      <td class="num">${o.prix > 0 ? fE(o.prix) : '<span class="cai-ko">sans prix</span>'}</td><td class="num pdt-l-c">${c.conseil != null && c.e !== 'ok' ? fE(c.conseil) : ''}</td></tr>`;
  }
  /** The price of the panel: what is typed or slid, else the price of today. */
  const tEdit = a => st.t.edit && st.t.edit.type === a.type && st.t.edit.id === a.id ? st.t.edit : null;
  const tPrix = a => { const e = tEdit(a); return e ? prixLu(e.val) : a.o.prix > 0 ? a.o.prix : null; };
  const tPret = a => { const x = tPrix(a); return !!tEdit(a) && x != null && !(a.o.max && x > a.o.max + 0.005) && !(a.o.prix > 0 && Math.abs(x - a.o.prix) < 0.005) && !st.busy && !st.lit.tarifs; };
  /** The slider: from the cost (the server refuses less than half the price of today) to the maximum of the network. */
  function tBornes(a) {
    const o = a.o, cout = o.coutEtat === 'complet' && o.cout > 0 ? o.cout : null, conseil = tCalcul(a, null).conseil;
    const L = [cout, o.prix > 0 ? o.prix : null].filter(v => v != null), bas = Math.max(0.05, L.length ? bas5(Math.min(...L)) : 0.05, o.prix > 0 ? haut5(o.prix / 2) : 0);
    const haut = Math.max(o.max ? bas5(o.max) : haut5(Math.max(o.prix || 0, conseil || 0) * 1.5), o.prix > 0 ? haut5(o.prix) : 0);
    return haut > bas ? { bas, haut, basTexte: cout != null && bas === bas5(cout) ? 'coût ' + fE(cout) : fE(bas), hautTexte: (o.max && haut === bas5(o.max) ? 'maximum ' : '') + fE(o.max && haut === bas5(o.max) ? o.max : haut) } : null;
  }
  function tReglageEtat(a) {
    const x = tPrix(a), c = tCalcul(a, x), L = { ko: 'À corriger', att: 'Proche de la cible', ok: 'À la cible', nc: tManque(a.o) || 'prix à fixer' };
    return `<div class="pdt-r-h ${c.e === 'nc' ? '' : T_COEF[c.e]}"><span class="pdt-r-m">${c.marge != null ? tPct(c.marge) : '—'}</span><span>${L[c.e]}</span></div>
      <div class="pdt-r-cible"><span style="left:${Math.max(10, Math.min(88, c.cible)).toFixed(1)}%">cible ${tPct(c.cible)}</span></div>${tJauge(c, c.e)}`;
  }
  function tReglageActions(a) {
    const o = a.o, x = tPrix(a), c = tCalcul(a, x), e = tEdit(a), A = e && e.apercu, trop = c.conseil != null && o.max && c.conseil > o.max + 0.005;
    const dit = x != null && o.max && x > o.max + 0.005 ? (e ? `Au-dessus du maximum du réseau : ${fE(o.max)}.` : o.horsMax || '') : trop && c.e !== 'ok' ? `La cible demande ${fE(c.conseil)}, au-dessus du maximum.` : '';
    const note = dit ? `<p class="pdt-r-dit cai-ko">${esc(dit)}</p>` : '';
    if (A) {
      const pret = A.ok && A.magasin, perte = A.ok && A.perte > 0, quoi = a.type === 'portion' ? 'cette portion' : 'ce produit';
      return `<p class="pdt-r-dit${A.ok ? '' : ' cai-ko'}">${esc(A.texte || A.erreur || A.error || '')}</p>${A.ok && !A.magasin ? `<p class="pdt-r-dit cai-att">${esc(A.compte || '')}</p>` : ''}
        ${perte ? `<p class="pdt-r-dit cai-ko">${esc(A.perteTexte || 'marge négative')}</p>${pret ? `<label class="cai-case"><input type="checkbox" id="pdt-tperte" data-champ="tperte"${e.aPerte ? ' checked' : ''}> Je vends ${quoi} à perte</label>` : ''}` : ''}
        <div class="pdt-r-b"><button type="button" class="btn" data-act="prix-annuler">Annuler</button>${pret ? `<button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="prix-confirmer"${st.busy || (perte && !e.aPerte) ? ' disabled' : ''}>Confirmer</button>` : A.ok ? '<button type="button" class="btn" data-act="tfb-connecter">Se connecter</button>' : ''}</div>`;
    }
    return `${note}<div class="pdt-r-b">${c.conseil != null && !trop && c.e !== 'ok' ? `<button type="button" class="btn" data-act="prix-conseille"${st.busy ? ' disabled' : ''}>Mettre à ${fE(c.conseil)}</button>` : ''}<button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="prix-ok"${tPret(a) ? '' : ' disabled'}>Enregistrer</button></div>`;
  }
  const tCurseurTexte = a => { const x = tPrix(a), c = tCalcul(a, x); return (x != null ? fE(x) : 'sans prix') + (c.marge != null ? ', marge ' + tPct(c.marge) : ''); };
  function tReglage(a, conc) {
    const o = a.o, p = a.p, e = tEdit(a), B = tBornes(a), x = tPrix(a), k = tCalcul(a, x).k, dd = (t, v) => `<div><dt>${t}</dt><dd>${v}</dd></div>`, off = st.busy ? ' disabled' : '';
    const caisse = p.caisse === true ? '<span class="cai-ok">vendable</span>' : p.caisse === false ? `<button type="button" class="linklike cai-ko" data-act="pourquoi" data-id="${p.id}">pas en caisse</button>` : '—';
    return `<section class="card pdt-r" aria-label="Prix du produit"><div><p class="pdt-r-cat">${esc([p.categorie].concat(p.periodes).join(' · '))}</p><h2>${esc(p.nom)}${a.type === 'portion' ? ' · ' + esc(o.nom) : ''}</h2></div>
      <div id="pdt-r-etat">${tReglageEtat(a)}</div>
      <div><div class="pdt-r-p"><button type="button" class="btn" id="pdt-moins" data-act="prix-moins" aria-label="Baisser de 5 centimes"${off}>${SVG('M5 12h14')}</button><span class="pdt-r-c"><input class="input" id="pdt-prix" inputmode="decimal" autocomplete="off" value="${esc(e ? e.val : prixSaisi(o.prix))}" aria-label="Prix TTC"${st.busy ? ' readonly' : ''}><span aria-hidden="true">€</span></span><button type="button" class="btn" id="pdt-plus" data-act="prix-plus" aria-label="Monter de 5 centimes"${off}>${SVG('M5 12h14M12 5v14')}</button></div>
        ${B ? `<input type="range" class="pdt-r-s" id="pdt-curseur" min="${B.bas}" max="${B.haut}" step="0.05" value="${x != null ? x : B.bas}" aria-label="Prix TTC" aria-valuetext="${esc(tCurseurTexte(a))}"${off}><div class="pdt-r-e"><span>${B.basTexte}</span><span>${B.hautTexte}</span></div>` : ''}</div>
      <div id="pdt-r-act" class="pdt-r-a" aria-live="polite">${tReglageActions(a)}</div>
      <dl>${dd('Coût de la recette', `<button type="button" class="linklike" data-act="cout" data-id="${p.id}">${o.cout != null ? fE(o.cout) + (o.coutEtat === 'partiel' ? ' partiel' : '') : 'à compléter'}</button>`)}${dd('Coefficient / catégorie', `<span id="pdt-r-k">${k != null ? nf(k, 2) : '—'}</span> / ${nf(p.coefCible, 2)}`)}${p.margeAttendue != null && a.type === 'prix' ? dd('Marge attendue', fP(p.margeAttendue)) : ''}${conc && a.type === 'prix' ? dd('Concurrents', concTxt(p)) : ''}${dd('Caisse', caisse)}${dd('TVA', p.tva + ' %')}</dl></section>`;
  }
  /** A new price in the panel. Sliding or typing redraws only what follows the price: the field and the slider stay in the hand. */
  function tBouge(val, de) {
    const a = st.t.vu; if (!a || st.busy) { return; }
    const e = st.t.edit = tEdit(a) || { type: a.type, id: a.id, produit: a.p.id }; e.val = val; delete e.apercu; delete e.aPerte;
    if (!de) { rendre(); return; }
    const q = s => st.el.querySelector(s), x = prixLu(val), c = q('#pdt-curseur');
    q('#pdt-r-etat').innerHTML = tReglageEtat(a); q('#pdt-r-act').innerHTML = tReglageActions(a);
    const k = tCalcul(a, x).k; q('#pdt-r-k').textContent = k != null ? nf(k, 2) : '—';
    if (de === 'curseur') { q('#pdt-prix').value = val; } else if (c && x != null) { c.value = x; }
    if (c) { c.setAttribute('aria-valuetext', tCurseurTexte(a)); }
  }
  /** Tarifs au téléphone : le produit et son coût, le prix TTC, le coefficient ; l'état par la couleur du texte. */
  function pageTarifsLecture() {
    const outils = recherche('pdt-tq', st.t.q, 'Produit ou catégorie');
    const [D, vide] = pret('tarifs', 'les tarifs');
    if (!D) { return tete(outils) + vide; }
    const q = norm(st.t.q);
    const sous = (o, max) => o.horsMax != null ? `<span class="sub cai-ko">maximum du réseau ${fE(max)}</span>` : `<span class="sub">coût ${o.cout != null ? fE(o.cout) + (o.coutEtat === 'partiel' ? ' <span class="cai-att">partiel</span>' : '') : '<span class="cai-att">à compléter</span>'}</span>`;
    const prix = (o, portions) => o.prix > 0 ? `<span class="${o.horsMax != null ? 'cai-ko' : ''}">${fE(o.prix)}</span>` : portions ? '<span class="cai-faible">par portion</span>' : '<span class="cai-ko">sans prix</span>';
    let h = '', cat = null;
    D.produits.filter(p => !q || norm(p.nom).includes(q) || norm(p.categorie).includes(q)).forEach(p => {
      if (p.categorie !== cat) { cat = p.categorie; h += `<tr class="pdt-cat"><td colspan="3">${esc(cat)}<span class="cai-faible"> · coefficient ${nf(p.coefCible, 2)}</span></td></tr>`; }
      h += `<tr><td>${esc(p.nom)}${sous(p, p.max)}</td><td class="num">${prix(p, p.portions.length)}</td><td class="num">${coefTxt(p.coef, p.coefEtat, p.coefCible)}</td></tr>`;
      p.portions.forEach(o => { h += `<tr class="pdt-portion"><td>${esc(o.nom)}${sous(o, o.max)}</td><td class="num">${prix(o, false)}</td><td class="num">${coefTxt(o.coef, o.coefEtat, p.coefCible)}</td></tr>`; });
    });
    return tete(outils) + carte(`<table class="pdt-t pdt-lec"><thead><tr><th>Produit</th><th class="num">Prix TTC</th><th class="num">Coef.</th></tr></thead><tbody>${h || '<tr><td colspan="3" class="cai-plus">Aucun produit ne correspond.</td></tr>'}</tbody></table>`)
      + '<p class="cai-aide">Lecture seule au téléphone. Le prix se change à l’ordinateur (Vendre › Produits › Tarifs), le coût élément par élément aussi.</p>';
  }
  function pageTarifs() {
    if (st.lecture) { return pageTarifsLecture(); }
    const [D, vide] = pret('tarifs', 'les tarifs');
    const outils = `<input type="date" class="cai-date" data-champ="tdate" value="${esc(st.t.date || AUJ())}" aria-label="Prix au">`;
    if (!D) { st.t.vu = null; return tete(outils) + vide; }
    const outils2 = `${outils}<button type="button" class="btn btn--sm" data-act="tarifs-pdf">Liste des prix…</button><button type="button" class="btn btn--sm" data-act="allergenes-pdf">Allergènes</button><button type="button" class="btn btn--sm" data-act="recalc">Recalculer les coûts</button><button type="button" class="btn btn--sm btn--primary" data-act="indexer">Indexer les prix…</button>`;
    // Recalculer les coûts (lot 4) : une confirmation, le compte du magasin ; les coûts et les marges sont relus après.
    const recalc = st.t.recalc ? `<div class="cai-msg pdt-confirme"><span>Recalculer dans TF Buddy le coût de toutes les recettes du magasin, aux tarifs des matières d’aujourd’hui ? Les coûts, coefficients et marges ci-dessous suivent.</span>
      <span class="cai-btns"><button type="button" class="btn btn--sm btn--primary${st.busy ? ' is-busy' : ''}" data-act="recalc-ok"${st.busy || !magasinConnecte() ? ' disabled' : ''}>Recalculer</button><button type="button" class="btn btn--sm btn--ghost" data-act="recalc-annuler">Annuler</button></span></div>${sansMagasin('recalculer les coûts')}` : '';
    const q = norm(st.t.q), t = st.t, etat = new Map(D.produits.map(p => [p.id, tEtatProduit(p)]));
    const compte = L => T_ETATS.map(([e]) => L.filter(p => etat.get(p.id) === e).length);
    const C0 = new Map(); D.produits.forEach(p => { if (!C0.has(p.categorie)) { C0.set(p.categorie, []); } C0.get(p.categorie).push(p); });
    const garde = p => !q || norm(p.nom).includes(q) || norm(p.categorie).includes(q);
    const cat = (nom, L, i) => { const N = compte(L), on = t.cat === nom;
      return `<button type="button" class="pdt-c${on ? ' is-on' : ''}" id="pdt-c-${i}" data-act="tcat" data-v="${esc(nom)}" aria-pressed="${on}"><span><span>${esc(nom || 'Toutes')}</span>${N[0] ? `<span class="cai-ko" aria-label="${N[0]} à corriger">${N[0]}</span>` : ''}</span><span class="pdt-c-b" aria-hidden="true">${T_ETATS.map(([e], j) => N[j] ? `<i class="pdt-f--${e}" style="flex-grow:${N[j]}"></i>` : '').join('')}</span></button>`; };
    const cats = cat('', D.produits, 0) + [...C0].map(([nom, L], i) => q && !L.some(garde) ? '' : cat(nom, L, i + 1)).join('');
    const S = D.produits.filter(p => (!t.cat || p.categorie === t.cat) && garde(p)), N = compte(S);
    const tuiles = T_ETATS.map(([e, l], i) => `<button type="button" id="pdt-e-${e}" class="${t.filtre === e ? 'is-on' : ''}" data-act="tfiltre" data-v="${e}" aria-pressed="${t.filtre === e}"><b class="${e === 'nc' ? '' : T_COEF[e]}">${N[i]}</b>${l}</button>`).join('');
    // In the whole list, what has no margin yet waits behind its tile; a category or a search shows everything it finds.
    const V = S.filter(p => t.filtre ? etat.get(p.id) === t.filtre : t.cat || q || etat.get(p.id) !== 'nc');
    const G = new Map(), rang = p => { const M = tArticles(p).map(a => tCalcul(a, a.o.prix).marge).filter(m => m != null); return M.length ? Math.min(...M) : Infinity; };
    V.forEach(p => { if (!G.has(p.categorie)) { G.set(p.categorie, []); } G.get(p.categorie).push([rang(p), p]); });
    G.forEach(L => L.sort((a, b) => a[0] === b[0] ? 0 : a[0] - b[0]));
    const A = [...G.values()].flatMap(L => L.flatMap(x => tArticles(x[1])));
    t.vu = (t.sel && A.find(a => a.type === t.sel.type && a.id === t.sel.id)) || A[0] || null;
    if (t.edit && (!t.vu || !tEdit(t.vu))) { t.edit = null; }
    let h = '';
    G.forEach((L, nom) => {
      const p0 = L[0][1], c = tCalcul({ p: p0, o: p0 }, null).cible;
      h += `<tr class="pdt-cat"><td>${esc(nom)}<span class="pdt-l-vide"> coefficient ${nf(p0.coefCible, 2)}</span></td><td><span class="pdt-cible"><span style="left:${c.toFixed(1)}%">cible ${tPct(c)}</span></span></td><td></td><td></td><td></td></tr>`;
      L.forEach(([, p]) => { h += (p.portions.length && !(p.prix > 0) ? `<tr class="pdt-l-titre"><td>${esc(p.nom)}${p.caisse === false ? '<span class="sub cai-ko">pas en caisse</span>' : ''}</td><td></td><td class="num pdt-l-vide" colspan="2">par portion</td><td></td></tr>` : '') + tArticles(p).map(tLigne).join(''); });
    });
    const liste = h ? `<table class="pdt-t"><thead><tr><th>Produit</th><th aria-label="Jauge de marge"></th><th class="num">Marge</th><th class="num">Prix TTC</th><th class="num">Conseillé</th></tr></thead><tbody>${h}</tbody></table>` : '<p class="cai-vide">Aucun produit ne correspond.</p>';
    return tete(outils2) + recalc + `<div class="pdt-z"><div class="pdt-g"><div class="pdt-g-c">${recherche('pdt-tq', t.q, 'Catégorie ou produit')}<div class="pdt-cs" role="group" aria-label="Catégories" data-defile="cats">${cats}</div></div>
      <div class="pdt-g-l"><div class="pdt-es" role="group" aria-label="État de la marge">${tuiles}</div><section class="card table-card cai-carte"><div class="table-scroll pdt-ls" data-defile="liste">${liste}</div></section></div>
      ${t.vu ? tReglage(t.vu, !!D.concurrents) : ''}</div></div>${sansMagasin('changer un prix')}`;
  }

  /* ── Indexer les prix ───────────────────────────────────────────────────────────────────────────────────────── */
  /* Monter les prix d'un coup, sur tout le tarif ou sur une catégorie : un taux, un arrondi, un plafond face aux
     concurrents. Chaque ligne garde sa main (prix tapé, ligne décochée) et chaque prix passe par le contrôle du
     serveur, comme dans le panneau : ce qui demande une confirmation (perte, prix bougé entre-temps) est laissé. */
  const IDX_ARRONDIS = [['', 'Aucun'], ['h50', 'Au supérieur — 0,50 €'], ['h10', 'Au supérieur — 0,10 €'], ['h05', 'Au supérieur — 0,05 €'], ['b50', 'À l’inférieur — 0,50 €'], ['b10', 'À l’inférieur — 0,10 €']];
  const IDX_PLAFONDS = [['', 'Aucun'], ['med', 'La médiane des concurrents'], ['max', 'Le prix le plus cher relevé']];
  const idxCle = a => a.type + '|' + a.id;
  const idxArrondir = (v, mode) => {
    if (!mode) { return cts(v); }
    const pas = mode.slice(1) === '50' ? 0.5 : mode.slice(1) === '10' ? 0.1 : 0.05;
    return cts((mode[0] === 'h' ? Math.ceil(v / pas - 1e-6) : Math.floor(v / pas + 1e-6)) * pas);
  };
  /**
   * La médiane des relevés du produit. Le serveur la donne sur tous les relevés ; les relevés rendus
   * s'arrêtent aux 8 moins chers, donc les prendre à sa place tirerait la médiane vers le bas.
   */
  function idxMediane(c) {
    if (c && c.med != null) { return cts(c.med); }
    const L = (c && c.releves || []).map(r => r.prix).filter(v => v != null).sort((x, y) => x - y);
    if (!L.length) { return null; }
    const m = L.length >> 1;
    return L.length % 2 ? L[m] : cts((L[m - 1] + L[m]) / 2);
  }
  /**
   * Les articles que la fenêtre peut monter : ceux qui ont un prix à eux, dans la portée choisie,
   * groupés par catégorie — le tableau en met l'en-tête, qui coche la catégorie entière.
   */
  const idxArticles = m => {
    const P = st.D.tarifs && st.D.tarifs.produits || [], ordre = new Map();
    P.forEach(p => { if (!ordre.has(p.categorie)) { ordre.set(p.categorie, ordre.size); } });
    return P.filter(p => !m.cat || p.categorie === m.cat).flatMap(tArticles).filter(a => a.o.prix > 0)
      .sort((x, y) => (ordre.get(x.p.categorie) || 0) - (ordre.get(y.p.categorie) || 0));
  };
  const idxChoisis = m => idxArticles(m).filter(a => !m.off[idxCle(a)] && idxBouge(a, m));
  /** Un article bouge si son nouveau prix diffère de celui d'aujourd'hui : au plafond, le taux ne peut rien. */
  const idxBouge = (a, m) => { const x = idxCalcul(a, m).x; return x > 0 && Math.abs(x - a.o.prix) >= 0.005; };
  /** Le nouveau prix : le taux, l'arrondi, puis les deux plafonds — le marché choisi, et le maximum du réseau. */
  function idxCalcul(a, m) {
    const o = a.o, tape = prixLu(m.prix[idxCle(a)]);
    if (tape != null) { return { x: tape, dit: 'prix tapé' }; }
    let x = idxArrondir(o.prix * (1 + (+m.taux || 0) / 100), m.arr), dit = '';
    const c = a.type === 'prix' ? a.p.concurrents : null;
    if (m.plaf && c) {
      const p = m.plaf === 'med' ? idxMediane(c) : c.max;
      if (p != null && x > p + 0.005) { x = cts(p); dit = m.plaf === 'med' ? 'ramené à la médiane' : 'ramené au plus cher relevé'; }
    }
    if (o.max && x > o.max + 0.005) { x = cts(o.max); dit = 'ramené au maximum du réseau'; }
    return { x, dit };
  }
  /** La place du nouveau prix dans la fourchette des concurrents, et la barre qui la montre. */
  function idxMarche(a, x) {
    const c = a.type === 'prix' ? a.p.concurrents : null;
    if (!c || c.min == null || c.max == null) { return { barre: '<span class="pdt-ix-vide">pas de relevé</span>', mot: 'pas de concurrent', css: 'cai-faible', dessus: false }; }
    const med = idxMediane(c), bas = Math.min(c.min, x, a.o.prix), haut = Math.max(c.max, x, a.o.prix);
    const large = haut - bas || 1, pc = v => ((v - bas) / large * 100).toFixed(1);
    const mot = x < c.min - 0.005 ? 'sous le marché' : x > c.max + 0.005 ? 'au-dessus du marché' : 'dans le marché';
    const css = x > c.max + 0.005 ? 'cai-ko' : x < c.min - 0.005 ? 'cai-ok' : '';
    const titre = c.releves.map(r => `${r.nom} ${fE(r.prix)}${r.vu ? ' (vu le ' + fD(r.vu) + ')' : ''}`).join(' · ') + (c.n > c.releves.length ? ` · et ${c.n - c.releves.length} autres` : '');
    const barre = `<span class="pdt-ix-n"><em class="${css}" style="left:${Math.max(12, Math.min(88, +pc(x)))}%">${fE(x)}</em></span>
      <span class="pdt-ix-g" title="${esc(titre)}"><i style="left:${pc(c.min)}%;width:${(pc(c.max) - pc(c.min)).toFixed(1)}%"></i>${med != null ? `<b style="left:${pc(med)}%"></b>` : ''}<s style="left:${pc(a.o.prix)}%"></s><u class="${css}" style="left:${pc(x)}%"></u></span>
      <span class="pdt-ix-e"><span>${fE(c.min)}</span><span>${fE(c.max)}</span></span>`;
    return { barre, mot, css, releves: c.releves, n: c.n, dessus: x > c.max + 0.005 };
  }
  function fenIndex() {
    const m = st.mo, A = idxArticles(m), cats = [...new Set((st.D.tarifs && st.D.tarifs.produits || []).map(p => p.categorie))];
    const E = m.etat, choisis = idxChoisis(m), total1 = A.length;
    let somme = 0, mAvant = 0, mApres = 0, nM = 0, kAvant = 0, kApres = 0, nK = 0, sur = 0, bloques = 0, sansChange = 0, vue = null;
    const lignes = A.map(a => {
      const cle = idxCle(a), r = idxCalcul(a, m), c0 = tCalcul(a, a.o.prix), c1 = tCalcul(a, r.x), mar = idxMarche(a, r.x);
      const rien = !(r.x > 0 && Math.abs(r.x - a.o.prix) >= 0.005), on = !m.off[cle] && !rien;
      if (rien) { sansChange++; if (r.dit === 'ramené au maximum du réseau') { bloques++; } }
      if (on) {
        somme += (r.x - a.o.prix) / a.o.prix * 100;
        if (c1.marge != null && c0.marge != null) { mAvant += c0.marge; mApres += c1.marge; nM++; }
        if (c1.k != null && c0.k != null) { kAvant += c0.k; kApres += c1.k; nK++; }
        if (mar.dessus) { sur++; }
      }
      const fini = E && E.lignes[cle];
      let tete = '';
      if (!m.cat && a.p.categorie !== vue) {
        vue = a.p.categorie;
        const dans = A.filter(y => y.p.categorie === vue), tous = dans.every(y => !m.off[idxCle(y)]);
        tete = `<tr class="pdt-ix-c"><td><input type="checkbox" data-champ="ix-cat-on" data-cat="${esc(vue)}"${tous ? ' checked' : ''}${E && !E.fini ? ' disabled' : ''} aria-label="Indexer toute la catégorie ${esc(vue)}"></td>
          <td colspan="8">${esc(vue)} <span class="sub">${dans.length} ${pl(dans.length, 'prix', 'prix')}</span></td></tr>`;
      }
      return tete + `<tr class="${on ? '' : 'pdt-ix-off'}"><td><input type="checkbox" data-champ="ix-on" data-cle="${esc(cle)}"${on ? ' checked' : ''}${rien || (E && !E.fini) ? ' disabled' : ''} aria-label="Indexer ${esc(a.o.nom)}"></td>
        <td>${esc(a.o.nom)}${a.type === 'portion' ? `<span class="sub">portion de ${esc(a.p.nom)}</span>` : m.cat ? `<span class="sub">${esc(a.p.categorie)}</span>` : ''}</td>
        <td class="num">${a.o.cout != null ? fE(a.o.cout) : '—'}</td><td class="num pdt-ix-av">${fE(a.o.prix)}</td>
        <td class="num"><input class="input pdt-ix-p" id="ix-p-${a.type}-${a.id}" inputmode="decimal" autocomplete="off" data-champ="ix-prix" data-cle="${esc(cle)}" value="${esc(m.prix[cle] != null ? m.prix[cle] : prixSaisi(r.x))}" aria-label="Nouveau prix de ${esc(a.o.nom)}"${E && !E.fini ? ' readonly' : ''}></td>
        <td class="num pdt-ix-dv">${c0.marge != null ? `<s>${tPct(c0.marge)}</s> ` : ''}<b class="${T_COEF[c1.e]}">${c1.marge != null ? tPct(c1.marge) : '—'}</b></td>
        <td class="num pdt-ix-dv">${c0.k != null ? `<s>${nf(c0.k, 2)}</s> ` : ''}<b class="${T_COEF[c1.e]}">${c1.k != null ? nf(c1.k, 2) : '—'}</b></td>
        <td class="pdt-ix-m">${mar.barre}</td>
        <td class="${fini ? (fini.ok ? 'cai-ok' : 'cai-ko') : rien && r.dit === 'ramené au maximum du réseau' ? 'cai-ko' : mar.css}">${fini ? esc(fini.texte) : mar.releves && mar.releves.length
          ? `<button type="button" class="linklike pdt-ix-q" data-act="ix-voir" data-cle="${esc(cle)}" aria-expanded="${m.ouvert === cle}">${esc(r.dit || mar.mot)} ${m.ouvert === cle ? '▴' : '▾'}</button>`
          : esc(rien && !r.dit ? 'rien à changer' : r.dit || mar.mot)}</td></tr>`
        + (m.ouvert === cle && mar.releves && mar.releves.length ? `<tr class="pdt-ix-d"><td></td><td colspan="8"><div class="pdt-ix-l">${mar.releves.slice().sort((u, v) => u.prix - v.prix).map(rv => {
            const ec = rv.prix - r.x;
            return `<div><span>${esc(rv.nom)}</span><span class="pdt-ix-vu">${rv.vu ? 'vu le ' + fD(rv.vu) : ''}</span><span class="num">${fE(rv.prix)}</span><span class="num ${Math.abs(ec) < 0.005 ? '' : ec > 0 ? 'cai-ok' : 'cai-ko'}">${Math.abs(ec) < 0.005 ? '=' : (ec > 0 ? '+' : '−') + fE(Math.abs(ec))}</span></div>`;
          }).join('')}${mar.n > mar.releves.length ? `<p class="cai-aide">et ${mar.n - mar.releves.length} ${pl(mar.n - mar.releves.length, 'autre relevé', 'autres relevés')}.</p>` : ''}</div></td></tr>` : '');
    }).join('') || '<tr><td colspan="9" class="cai-plus">Aucun produit avec un prix dans cette portée.</td></tr>';
    const res = !choisis.length && sansChange ? `<p class="cai-res"><b class="cai-ko">Aucun prix à indexer ici</b> : ${sansChange} ${pl(sansChange, 'prix ne bouge pas', 'prix ne bougent pas')}${bloques ? `, dont ${bloques} au maximum du réseau` : ''}.</p>` : choisis.length ? `<p class="cai-res"><b>${choisis.length}</b> ${pl(choisis.length, 'prix', 'prix')} · hausse moyenne <b>${tPct(somme / choisis.length, 1)}</b>${nM ? ` · marge moyenne <b>${tPct(mAvant / nM, 1)} → ${tPct(mApres / nM, 1)}</b>` : ''}${nK ? ` · coefficient moyen <b>${nf(kAvant / nK, 2)} → ${nf(kApres / nK, 2)}</b>` : ''} · au-dessus du marché <b class="${sur ? 'cai-ko' : ''}">${sur}</b>${sansChange ? ` · <b class="cai-ko">${sansChange}</b> sans changement${bloques ? `, dont ${bloques} au maximum du réseau` : ''}` : ''}</p>` : '';
    const fait = E ? `<p class="cai-res">${E.fini ? `${E.ok} ${pl(E.ok, 'prix écrit', 'prix écrits')}${E.reste ? `, ${E.reste} à reprendre à la main` : ''}.` : `Écriture ${E.n} sur ${E.total}…`}</p>` : '';
    return `<div class="confirm cai-fen pdt-ix-fen" data-act="fermer-fond"><div class="confirm__box card" role="dialog" aria-modal="true" aria-label="Indexer les prix"><div class="cai-fen-tete"><h3>Indexer les prix</h3><button type="button" class="btn btn--sm btn--icon" data-act="fermer" aria-label="Fermer">${SVG(ICO_X)}</button></div>
      <div class="pdt-ix-r">
        <label>Portée<select class="input" data-champ="ix-cat"><option value="">Tout le tarif</option>${cats.map(c => `<option value="${esc(c)}"${c === m.cat ? ' selected' : ''}>${esc(c)}</option>`).join('')}</select></label>
        <label>Indexation<span class="pdt-ix-t"><button type="button" class="btn" data-act="ix-moins" aria-label="Baisser d’un demi-point">${SVG('M5 12h14')}</button><input class="input" id="ix-taux" inputmode="decimal" autocomplete="off" data-champ="ix-taux" value="${esc(String(m.taux).replace('.', ','))}" aria-label="Taux en pour cent"><span aria-hidden="true">%</span><button type="button" class="btn" data-act="ix-plus" aria-label="Monter d’un demi-point">${SVG('M5 12h14M12 5v14')}</button></span></label>
        <label>Arrondi<select class="input" data-champ="ix-arr">${IDX_ARRONDIS.map(([k, l]) => `<option value="${k}"${k === m.arr ? ' selected' : ''}>${l}</option>`).join('')}</select></label>
        <label>Plafond concurrence<select class="input" data-champ="ix-plaf">${IDX_PLAFONDS.map(([k, l]) => `<option value="${k}"${k === m.plaf ? ' selected' : ''}>${l}</option>`).join('')}</select></label>
      </div>${res}${fait}
      ${bloques ? `<div class="cai-msg cai-ko pdt-ix-avis">${bloques === total1 ? `Aucun prix ne peut monter ici : ${bloques === 1 ? 'il est' : 'tous sont'} au maximum du réseau.` : `<b>${bloques}</b> ${pl(bloques, 'prix est déjà au maximum du réseau', 'prix sont déjà au maximum du réseau')} : le taux ne ${pl(bloques, 'le', 'les')} bouge pas, et ${pl(bloques, 'il est laissé', 'ils sont laissés')} de côté.`} TF Buddy refuse un prix au-dessus de ce maximum.</div>` : ''}
      <div class="pdt-ix-b"><button type="button" class="linklike" data-act="ix-tous">Tout sélectionner</button><button type="button" class="linklike" data-act="ix-aucun">Tout désélectionner</button></div>
      <div class="table-scroll pdt-ix-s" data-defile="ix"><table class="pdt-t pdt-ix"><thead><tr><th></th><th>Produit</th><th class="num">Coût</th><th class="num">Prix</th><th class="num">Nouveau prix</th><th class="num">Marge</th><th class="num">Coefficient</th><th>Concurrents</th><th>Position</th></tr></thead><tbody>${lignes}</tbody></table></div>
      <div class="confirm__actions"><button type="button" class="btn btn--ghost" data-act="fermer">${E && E.fini ? 'Fermer' : 'Annuler'}</button>
        <button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="ix-ecrire"${!choisis.length || st.busy || (E && !E.fini) ? ' disabled' : ''}>Indexer ${choisis.length} ${pl(choisis.length, 'prix', 'prix')}</button></div>
      ${sansMagasin('indexer les prix')}</div></div>`;
  }
  /** L'écriture, un article après l'autre, par le même chemin que le panneau : l'aperçu du serveur, puis le prix.
   *  Une perte, un prix bougé entre-temps ou un refus : la ligne est laissée telle quelle et dite dans le tableau. */
  function indexerTout() {
    const m = st.mo; if (!m || m.type !== 'index' || st.busy) { return; }
    const L = idxChoisis(m).map(a => ({ a, x: idxCalcul(a, m).x })).filter(e => e.x > 0 && Math.abs(e.x - e.a.o.prix) >= 0.005);
    if (!L.length) { st.msg = { err: 'Aucun prix à changer : les nouveaux prix sont ceux d’aujourd’hui.' }; rendre(); return; }
    m.etat = { total: L.length, n: 0, ok: 0, reste: 0, fini: false, lignes: {} };
    st.busy = true; st.msg = null; rendre();
    const corps = e => e.a.type === 'portion' ? { id: e.a.id, produit: e.a.p.id, prix: prixSaisi(e.x) } : { id: e.a.id, prix: prixSaisi(e.x) };
    const chemin = e => e.a.type === 'portion' ? 'portion' : 'prix';
    const laisse = (e, texte) => { m.etat.lignes[idxCle(e.a)] = { ok: false, texte }; m.etat.reste++; };
    const suite = L.reduce((ch, e) => ch.then(() => {
      m.etat.n++; rendre();
      return post(chemin(e), Object.assign(corps(e), { apercu: 1 }))
        .then(d => {
          if (!d || !d.ok) { laisse(e, d && (d.texte || d.erreur) || 'refusé'); return null; }
          if (!d.magasin) { laisse(e, 'magasin non connecté'); return null; }
          if (d.perte > 0) { laisse(e, 'marge négative, à confirmer une par une'); return null; }
          if (d.avant != null && e.a.o.prix > 0 && Math.abs(d.avant - e.a.o.prix) > 0.005) { laisse(e, 'le prix a bougé entre-temps'); return null; }
          return post(chemin(e), corps(e)).then(w => { m.etat.ok++; m.etat.lignes[idxCle(e.a)] = { ok: true, texte: 'écrit ' + fE(w && w.prix != null ? w.prix : e.x) }; });
        })
        .catch(err => { laisse(e, err && err.message ? err.message : 'refusé'); });
    }), Promise.resolve());
    suite.finally(() => {
      m.etat.fini = true; st.busy = false;
      st.msg = { texte: `${m.etat.ok} ${pl(m.etat.ok, 'prix écrit', 'prix écrits')}${m.etat.reste ? `, ${m.etat.reste} à reprendre à la main` : ''}.` };
      delete st.D.caisse; m.prix = {};
      R.tarifs(true).then(rendre); rendre();
    });
  }

  /* ── En caisse ──────────────────────────────────────────────────────────────────────────────────────────────── */
  function pageCaisse() {
    const outils = recherche('pdt-cq', st.c.q, 'Produit ou catégorie');
    const [D, vide] = pret('caisse', 'ce que la caisse peut vendre');
    if (!D) { return tete(outils) + vide; }
    const S = D.resume;
    const filtres = `<div class="pdt-filtres">${seg('cfiltre', [['non', 'Pas en caisse ' + S.non], ['oui', 'Vendables ' + S.vendables], ['tous', 'Tous ' + S.n]], st.c.filtre)}</div>`;
    const q = norm(st.c.q);
    const V = D.produits.filter(p => (st.c.filtre === 'tous' || (st.c.filtre === 'oui') === p.dispo) && (!q || norm(p.nom).includes(q) || norm(p.categorie).includes(q)));
    if (st.lecture) {
      const L = V.map(p => `<tr><td>${esc(p.nom)}<span class="sub">${esc(p.categorie)}</span></td><td>${p.dispo ? '<span class="cai-ok">vendable</span>' : `<span class="cai-ko">${p.raisons.length ? esc(p.raisons.map(manque).join(' · ')) : 'pas en caisse'}</span>`}</td></tr>`).join('')
        || '<tr><td colspan="2" class="cai-plus">Aucun produit ne correspond.</td></tr>';
      return tete(outils) + filtres + carte(`<table class="pdt-lec"><thead><tr><th>Produit</th><th>Ce qui manque</th></tr></thead><tbody>${L}</tbody></table>`)
        + '<p class="cai-aide">Lecture seule. TF Buddy refait ce contrôle à chaque vente ; le prix, la période ou le stock se règlent à l’ordinateur.</p>';
    }
    const lignes = V.map(p => {
      const o = st.c.ouvert === p.id;
      return `<tr class="${o ? 'cai-ouv' : ''}"><td>${esc(p.nom)}</td><td>${esc(p.categorie)}</td><td>${p.dispo ? '<span class="cai-ok">vendable</span>' : '<span class="cai-ko">pas en caisse</span>'}</td>
        <td>${p.raisons.length ? esc(p.raisons.map(manque).join(' · ')) : '<span class="cai-faible">—</span>'}</td><td class="cai-act"><button type="button" class="linklike" data-act="cdet" data-id="${p.id}">${o ? 'fermer' : 'détail'}</button></td></tr>`
        + (o ? `<tr class="cai-det"><td colspan="5">${detailCaisse(p.id)}</td></tr>` : '');
    }).join('') || `<tr><td colspan="5" class="cai-plus">Aucun produit ne correspond.</td></tr>`;
    return tete(outils) + filtres + carte(`<table><thead><tr><th>Produit</th><th>Catégorie</th><th>Caisse</th><th>Ce qui manque</th><th></th></tr></thead><tbody>${lignes}</tbody></table>`)
      + `<p class="cai-aide">Ouvrir un produit à la vente se règle au réseau ; le magasin règle le prix (Tarifs) et le stock (Stock).</p>`;
  }
  /** Un contrôle raté, dit par ce qui manque. */
  const manque = t => ({ 'il a un prix': 'pas de prix', 'une de ses périodes de vente couvre aujourd’hui': 'pas de période en cours', 'il en reste en stock': 'plus de stock',
    'son stock a été compté une première fois': 'stock jamais compté', 'le réseau l’ouvre à la vente dans ce magasin': 'pas ouvert à la vente par le réseau', 'le produit est actif au réseau': 'inactif au réseau' }[t] || t);
  function detailCaisse(id) {
    const [D, vide] = pret('dg|' + id, 'les contrôles du produit');
    if (!D) { return vide; }
    const ctl = D.controles.map(c => `<tr><td class="${c.ok ? 'cai-ok' : 'cai-ko'}">${c.ok ? 'oui' : 'non'}</td><td>${esc(c.texte)}</td><td class="cai-faible">${c.qui}</td></tr>`).join('');
    const por = D.portions.map(v => `${esc(v.nom)} ${v.prix != null ? fE(v.prix) : '—'}${v.pret ? '' : ' (pas prête)'}`).join(' · ');
    const per = D.periodes.map(x => `<span class="${x.aujourdhui ? 'cai-ok' : 'cai-faible'}">${esc(x.nom)}${x.quand ? ` (${esc(x.quand)})` : ''}</span>`).join(' · ');
    const p = (st.D.caisse && st.D.caisse.produits || []).find(x => x.id === id) || { nom: D.nom };
    return `<table class="cai-mini"><thead><tr><th></th><th>Contrôle</th><th>Qui le règle</th></tr></thead><tbody>${ctl}</tbody></table>
      <div class="cai-fin cai-sous"><span class="cai-aide">Prix : ${por || '—'} · Stock : ${D.stock.compte ? fQ(D.stock.q) : 'jamais compté'} · Périodes : ${per || 'aucune'}</span>
      <span class="cai-btns"><button type="button" class="btn btn--sm btn--ghost" data-act="vers-tarifs" data-q="${esc(p.nom)}">Changer le prix</button><button type="button" class="btn btn--sm btn--ghost" data-act="vers-stock" data-q="${esc(p.nom)}">Compter le stock</button></span></div>`;
  }

  /* ── Périodes ───────────────────────────────────────────────────────────────────────────────────────────────── */
  const quand = p => p.toujours ? 'toute l’année' : p.recurrente ? `chaque année, du ${fMd(p.du)} au ${fMd(p.au)}` : `du ${fD(p.du)}/${String(p.du || '').slice(0, 4)} au ${fD(p.au)}/${String(p.au || '').slice(0, 4)}`;
  function pagePeriodes() {
    const outils = recherche('pdt-pq', st.p.q, 'Période ou description');
    const [D, vide] = pret('periodes', 'les périodes de vente');
    if (!D) { return tete(outils) + vide; }
    const S = D.resume, q = norm(st.p.q);
    // Lot 4 : la recherche (nom et description, comme le panel) et le filtre récurrentes / une fois.
    const V = D.periodes.filter(p => (st.p.filtre === 'toutes' || p.enCours) && (st.p.rec === 'toutes' || (st.p.rec === 'rec') === p.recurrente)
      && (!q || norm(p.nom).includes(q) || norm(p.description).includes(q)));
    const nRec = D.periodes.filter(p => p.recurrente).length;
    const n = st.p.coches.length;
    const filtres = `<div class="pdt-filtres">${seg('pfiltre', [['encours', 'En cours ' + S.enCours], ['toutes', 'Toutes ' + S.n]], st.p.filtre)}${seg('prec', [['toutes', 'Tous les types'], ['rec', 'Chaque année ' + nRec], ['une', 'Une fois ' + (S.n - nRec)]], st.p.rec)}<span class="cai-sp"></span><button type="button" class="btn btn--sm" data-act="periodes-pdf"${n ? '' : ' disabled'}>PDF des périodes cochées${n ? ' (' + n + ')' : ''}</button></div>`;
    const lignes = V.map(p => `<tr><td><label class="cai-case"><input type="checkbox" data-champ="pcoche" data-id="${p.id}"${st.p.coches.includes(p.id) ? ' checked' : ''} aria-label="Cocher ${esc(p.nom)}"></label> ${esc(p.nom)}${p.description ? `<span class="sub">${esc(p.description)}</span>` : ''}</td><td>${quand(p)}</td>
      <td>${!p.active ? '<span class="cai-faible">inactive</span>' : p.enCours ? '<span class="cai-ok">en cours</span>' : '<span class="cai-faible">pas aujourd’hui</span>'}</td>
      <td class="num">${p.produits == null ? '—' : p.produits}</td><td>${p.webshop ? (p.photo ? 'oui' : 'oui<span class="sub cai-att pdt-nw">sans image</span>') : '<span class="cai-faible">—</span>'}</td>
      <td class="cai-act"><button type="button" class="linklike" data-act="periode-pdf" data-id="${p.id}">PDF</button></td></tr>`).join('') || `<tr><td colspan="6" class="cai-plus">${D.periodes.length ? 'Aucune période ne correspond.' : 'Aucune période.'}</td></tr>`;
    return tete(outils) + filtres + carte(`<table><thead><tr><th>Période</th><th>Quand</th><th>Aujourd’hui</th><th class="num">Produits du magasin</th><th>Webshop</th><th></th></tr></thead><tbody>${lignes}</tbody></table>`);
  }

  /* ── Stock ──────────────────────────────────────────────────────────────────────────────────────────────────── */
  const COMPTE_FOIS = 10, COMPTE_SANS_REPERE = 100;
  const nfi = n => Number(n).toLocaleString('fr-BE', { maximumFractionDigits: 4 }).replace(/\s/g, '\u00a0');
  const compteDit = (s, val) => {
    const v = String(val).trim(); if (!s || !QTE.test(v)) { return ''; }
    const n = +v.replace(',', '.');
    if (s.initialise === null || s.stock == null) { return n >= COMPTE_SANS_REPERE ? nfi(n) + ', pour un produit<br>jamais compté' : ''; }
    if (+s.stock <= 0) { return n >= COMPTE_SANS_REPERE ? nfi(n) + ', pour un stock<br>attendu de\u00a0' + nfi(s.stock) : ''; }
    return n > COMPTE_FOIS * s.stock ? nfi(n) + ', soit plus de dix fois<br>le stock attendu\u00a0(' + nfi(s.stock) + ')' : '';
  };
  /** Plus en caisse : compté au moins une fois, et plus rien à vendre. */
  const plusEnCaisse = s => s.initialise !== null && (s.dispo || 0) <= 0;
  const compteLu = v => QTE.test(String(v).trim()) ? +String(v).trim().replace(',', '.') : null;
  /** « Enregistrer » : un nombre lisible, différent du stock ; un nombre anormal attend sa case. */
  const comptePret = (s, e) => { const n = compteLu(e.val); return n !== null && !(s.initialise !== null && n === +s.stock) && (!compteDit(s, e.val) || e.conf) && !st.busy && magasinConnecte(); };
  /** La saisie du comptage : la case d'un nombre anormal suit ce nombre ; s'il change, elle se décoche. Le champ garde la main. */
  function saisieCompte(val) {
    const e = st.s.edit, s = ((st.D.stock || {}).produits || []).find(x => x.id === e.id); if (!s) { return; }
    const dit = compteDit(s, e.val), pret = comptePret(s, e);
    e.val = val;
    if (dit !== compteDit(s, val)) { e.conf = false; rendre(); } else if (pret !== comptePret(s, e)) { rendre(); }
  }
  function pageStock() {
    const vue = seg('svue', [['stock', 'Stock'], ['mouvements', 'Mouvements']], st.s.vue);
    if (st.s.vue === 'mouvements') { return pageMouvements(vue); }
    const outils = vue + recherche('pdt-sq', st.s.q, 'Produit ou #numéro');
    const [D, vide] = pret('stock', 'le stock des produits');
    if (!D) { return tete(outils) + vide; }
    const S = D.resume;
    const nonSuivis = D.produits.filter(s => !s.suivi).length;
    const filtres = `<div class="pdt-filtres">${seg('sfiltre', [['tous', 'Tous ' + S.n], ['vides', 'Plus en caisse ' + S.vides], ['jamais', 'Jamais comptés ' + S.jamais], ['nonsuivis', 'Non suivis ' + nonSuivis]]
      .filter(([k]) => k === 'tous' || k === st.s.filtre || (k === 'jamais' ? S.jamais : k === 'vides' ? S.vides : nonSuivis) > 0), st.s.filtre)}</div>`;
    // La recherche du panel (editor.twig) : un nom, ou « #123 » pour un produit précis.
    const q = norm(st.s.q), num = /^#\d+$/.test(q) ? +q.slice(1) : null;
    // Ce qui n'est plus en caisse d'abord ; un produit qu'on corrige, ou qui vient de l'être, garde sa place.
    const haut = s => s.suivi && (plusEnCaisse(s) || st.s.fait === s.id && st.s.faitHaut);
    const V = D.produits.filter(s => (st.s.filtre === 'nonsuivis' ? !s.suivi : s.suivi && (st.s.filtre === 'tous' || (st.s.filtre === 'jamais' ? s.initialise === null : haut(s))))
      && (!q || (num !== null ? s.id === num : norm(s.nom).includes(q)))).sort((x, y) => haut(y) - haut(x));
    const lignes = V.map(s => {
      const e = st.s.edit && st.s.edit.id === s.id ? st.s.edit : null, dit = e ? compteDit(s, e.val) : '', n = e ? compteLu(e.val) : null, fait = st.s.fait === s.id;
      const action = e ? `<div class="pdt-corr"><span class="pdt-pas"><button type="button" data-act="compte-moins" aria-label="Un de moins"${n === null || n > 0 ? '' : ' disabled'}>−</button><input class="input" id="pdt-compte" inputmode="decimal" autocomplete="off" value="${esc(e.val)}" aria-label="${esc('Stock de ' + s.nom)}"><button type="button" data-act="compte-plus" aria-label="Un de plus">+</button></span>
          <button type="button" class="btn" data-act="compte-annuler">Annuler</button><button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="compte-ok"${comptePret(s, e) ? '' : ' disabled'}>Enregistrer</button>
          ${dit ? `<label class="cai-case cai-att"><input type="checkbox" data-champ="sconf"${e.conf ? ' checked' : ''}> <span>Oui, ${dit}</span></label>` : ''}</div>`
        : s.piece && s.suivi ? `<button type="button" class="btn" data-act="compter" data-id="${s.id}" aria-label="${esc('Corriger le stock de ' + s.nom)}"${magasinConnecte() ? '' : ' disabled'}>Corriger</button>` : `<span class="cai-faible">${s.suivi ? 'au poids' : 'non suivi'}</span>`;
      const etat = fait ? '<span class="sub cai-ok">Stock corrigé</span>' : !s.suivi ? '' : s.initialise === null ? '<span class="sub cai-att">Jamais compté</span>' : plusEnCaisse(s) ? '<span class="sub cai-ko">Plus en caisse</span>' : '';
      const nombre = s.initialise === null ? '–' : fQ(s.stock), reserve = s.reserve > 0 ? fQ(s.reserve) : '';
      return `<tr${e ? ' class="is-corr"' : ''}><td><button type="button" class="linklike pdt-nom" data-act="vers-mv" data-id="${s.id}" title="Voir ses mouvements">${esc(s.nom)}</button>${etat}${s.initialise === null || (s.suivi && plusEnCaisse(s) && !reserve) ? '' : `<span class="sub pdt-tel">En stock : ${nombre}${reserve ? ', réservé : ' + reserve : ''}</span>`}</td><td class="num">${nombre}</td><td class="num">${reserve || '<span class="cai-faible">–</span>'}</td><td class="cai-act">${action}</td></tr>`;
    }).join('') || `<tr><td colspan="4" class="cai-plus">Aucun produit ne correspond.</td></tr>`;
    return tete(outils) + filtres + carte(`<table class="pdt-stock"><thead><tr><th>Produit</th><th class="num">En stock</th><th class="num">Réservé</th><th></th></tr></thead><tbody>${lignes}</tbody></table>`) + sansMagasin('corriger le stock');
  }
  const MV_TYPES = [['', 'Tous les types'], ['PRODUCTION', 'Production'], ['SALE', 'Ventes'], ['WASTE', 'Pertes'], ['RETURN', 'Retours'], ['ADJUSTMENT', 'Comptages']];
  function pageMouvements(vue) {
    const outils = vue + `<input type="date" class="cai-date" data-champ="sdu" value="${esc(st.s.du)}" max="${AUJ()}" aria-label="Du"><input type="date" class="cai-date" data-champ="sau" value="${esc(st.s.au)}" max="${AUJ()}" aria-label="Au">`
      + `<input class="input cai-q" type="search" id="pdt-mq" placeholder="Produit ou #numéro, Entrée" value="${esc(st.s.mqTape != null ? st.s.mqTape : st.s.mq)}" aria-label="Chercher un produit">`;
    const [D, vide] = pret(cleMv(), 'les mouvements de stock');
    if (!D) { return tete(outils) + vide; }
    const raisons = Object.entries(D.raisons || {});
    const filtres = `<div class="pdt-filtres">${seg('ssens', [['all', 'Tous'], ['in', 'Entrées'], ['out', 'Sorties']], st.s.sens)}<select class="input cai-sel" data-champ="stype" aria-label="Type">${MV_TYPES.map(([k, l]) => `<option value="${k}"${k === st.s.type ? ' selected' : ''}>${l}</option>`).join('')}</select>`
      + `<select class="input cai-sel" data-champ="sraison" aria-label="Raison"><option value="">Toutes les raisons</option>${raisons.map(([k, l]) => `<option value="${esc(k)}"${k === st.s.raison ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select>`
      + (st.s.produit ? `<span class="cai-aide">${esc(st.s.produitNom || '#' + st.s.produit)} <button type="button" class="linklike" data-act="mv-tous">tous les produits</button></span>` : '')
      + `<span class="cai-sp"></span><button type="button" class="btn btn--sm" data-act="mv-csv">Exporter (CSV)</button></div>`;
    const lignes = D.mouvements.map(m => {
      const o = st.s.ouvert === m.id;
      const det = o ? `<tr class="cai-det"><td colspan="7"><span class="cai-aide">${[m.code ? 'Produit #' + esc(m.code) : '', 'Origine : ' + esc(m.source || '—'), 'Document : ' + esc(m.document || '—'), 'Par : ' + esc(m.qui || 'automatique'), 'Commentaire : ' + esc(m.commentaire || '—')].filter(Boolean).join(' · ')}</span></td></tr>` : '';
      return `<tr class="${o ? 'cai-ouv' : ''}"><td>${fD(m.quand)} ${esc(String(m.quand).slice(11, 16))}</td><td>${esc(m.produit)}</td><td>${esc(m.raison || m.type || '—')}${m.raison && m.type && m.type !== m.raison ? `<span class="sub">${esc(m.type)}</span>` : ''}</td>
        <td class="num ${m.sens === 'out' ? 'cai-ko' : m.sens === 'in' ? 'cai-ok' : ''}">${m.sens === 'in' ? '+' : m.sens === 'out' ? '−' : ''}${fQ(Math.abs(m.q))}${m.historique ? '<span class="sub cai-faible">entrée historique</span>' : ''}</td>
        <td class="num cai-faible">${m.avant != null ? fQ(m.avant) + ' → ' + fQ(m.apres) : '—'}</td><td>${m.qui ? esc(m.qui) : '<span class="cai-faible">—</span>'}</td>
        <td class="cai-act"><button type="button" class="linklike" data-act="mv-det" data-v="${esc(m.id)}">${o ? 'fermer' : 'détail'}</button></td></tr>${det}`;
    }).join('') || `<tr><td colspan="7" class="cai-plus">Aucun mouvement ne correspond.</td></tr>`;
    const pages = st.s.pile.length || D.suite ? `<div class="cai-fin">${st.s.pile.length ? '<button type="button" class="btn btn--sm btn--ghost" data-act="mv-prec">‹ Précédents</button>' : ''}<span class="cai-sp"></span>${D.suite ? `<button type="button" class="btn btn--sm" data-act="mv-suiv" data-v="${esc(D.suite)}">Suivants ›</button>` : ''}</div>` : '';
    return tete(outils) + filtres + carte(`<table><thead><tr><th>Quand</th><th>Produit</th><th>Mouvement</th><th class="num">Quantité</th><th class="num">Stock</th><th>Qui</th><th></th></tr></thead><tbody>${lignes}</tbody></table>`) + pages;
  }
  /** Relire les mouvements depuis la première page (un filtre a changé). */
  function mvDuDebut() { st.s.pile = []; st.s.curseur = ''; st.s.ouvert = null; rendre(); R.mouvements(); }

  /* ── Pertes ─────────────────────────────────────────────────────────────────────────────────────────────────── */
  const pctCls = p => p > 5 ? 'cai-ko' : p > 2 ? 'cai-att' : '';
  /** « Déclarer une perte » : la ligne du rebut du registre de production de TF Buddy, pour aujourd'hui. */
  function declaration() {
    const d = st.w.decl;
    if (!d) { return ''; }
    const [P, vide] = pret('perteProduits', 'les produits du jour');
    if (!P) { return `<section class="card cai-carte pdt-decl">${vide}</section>`; }
    if (!P.possible) { return `<section class="card cai-carte pdt-decl"><p class="cai-aide">Pas de perte à déclarer : ${esc(P.pourquoi || 'TF Buddy ne l’ouvre pas')}. <button type="button" class="linklike" data-act="decl-annuler">fermer</button></p></section>`; }
    const p = P.produits.find(x => x.id === +d.id);
    const trop = p && p.stock != null && QTE.test(String(d.q).trim()) && +String(d.q).replace(',', '.') > p.stock + 0.00005;
    const pret2 = p && QTE.test(String(d.q).trim()) && +String(d.q).replace(',', '.') > 0 && !trop && d.raison && (d.raison !== 'other_waste' || String(d.com).trim()) && magasinConnecte() && !st.busy;
    return `<section class="card cai-carte pdt-decl"><div class="pdt-filtres"><b>Déclarer une perte</b><span class="cai-faible">aujourd’hui, ${fD(P.date)}</span></div><div class="pdt-filtres">
      <select class="input cai-sel" data-champ="dprod" aria-label="Produit"><option value="">Produit…</option>${P.produits.map(x => `<option value="${x.id}"${x.id === +d.id ? ' selected' : ''}>${esc(x.nom)} · en stock ${fQ(x.stock)}</option>`).join('')}</select>
      <input class="input pdt-prix" id="pdt-dq" inputmode="decimal" value="${esc(d.q)}" placeholder="Quantité" aria-label="Quantité jetée">
      <select class="input cai-sel" data-champ="draison" aria-label="Raison"><option value="">Raison…</option>${Object.entries(P.raisons).map(([k, l]) => `<option value="${k}"${k === d.raison ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select>
      <input class="input cai-q" id="pdt-dcom" value="${esc(d.com)}" placeholder="${d.raison === 'other_waste' ? 'Pourquoi (obligatoire)' : 'Commentaire (facultatif)'}" aria-label="Commentaire">
      <button type="button" class="btn btn--sm btn--primary${st.busy ? ' is-busy' : ''}" data-act="decl-ok"${pret2 ? '' : ' disabled'}>Enregistrer</button><button type="button" class="linklike" data-act="decl-annuler">annuler</button></div>
      <p class="cai-aide">La perte sort du stock dans TF Buddy, au nom de la personne connectée ; le stock lu à l’instant fait foi.${p && p.stock != null ? (trop ? ` <span class="cai-ko">Au plus ${fQ(Math.max(0, p.stock))} : le stock lu.</span>` : ` En stock : ${fQ(p.stock)}.`) : ''}</p>${sansMagasin('déclarer une perte')}</section>`;
  }
  function pagePertes() {
    const outils = `${seg('wper', [['jour', 'Aujourd’hui'], ['7', '7 jours'], ['mois', 'Ce mois'], ['avant', 'Mois dernier']], wPer())}<input type="date" class="cai-date" data-champ="wdu" value="${esc(st.w.du)}" max="${AUJ()}" aria-label="Du"><input type="date" class="cai-date" data-champ="wau" value="${esc(st.w.au)}" max="${AUJ()}" aria-label="Au">`
      + (st.w.decl ? '' : '<button type="button" class="btn btn--sm btn--primary" data-act="declarer">Déclarer une perte</button>');
    const [D, vide] = pret('pertes|' + st.w.du + '|' + st.w.au, 'les pertes');
    if (!D) { return tete(outils) + declaration() + vide; }
    if (!D.categories.length) { return tete(outils) + declaration() + resume(`Aucune perte déclarée du ${fD(D.du)} au ${fD(D.au)}.`); }
    // Lot 4 : le total vendu de la période et la part de TF Buddy (le coût des recettes jetées sur le chiffre d'affaires net).
    const filtres = `<div class="pdt-filtres">${seg('wfiltre', [['tous', 'Tous'], ['5', 'Plus de 5 % jetés'], ['2', '2 à 5 %'], ['0', '0 à 2 %']], st.w.filtre)}${recherche('pdt-wq', st.w.q, 'Produit')}<span class="cai-sp"></span><button type="button" class="btn btn--sm" data-act="pertes-pdf" data-v="pertes">Synthèse PDF</button><button type="button" class="btn btn--sm" data-act="pertes-pdf" data-v="pertes-detail">Détail PDF</button></div>`;
    const q = norm(st.w.q);
    const garde = p => (st.w.filtre === '5' ? p.pct > 5 : st.w.filtre === '2' ? p.pct > 2 && p.pct <= 5 : st.w.filtre === '0' ? p.pct != null && p.pct <= 2 : true) && (!q || norm(p.nom).includes(q));
    // Le tri (lot 4) : un clic sur l'en-tête trie les produits de chaque catégorie, un second clic inverse ; les catégories suivent
    // leur total quand la colonne en a un.
    const k = st.w.tri, sens = st.w.sens, cmp = (a, b) => (k === 'nom' ? String(a.nom).localeCompare(String(b.nom), 'fr') : (a[k] || 0) - (b[k] || 0)) * sens;
    const cats = ['jetes', 'valeur', 'cout'].includes(k) ? D.categories.slice().sort(cmp) : D.categories;
    let h = '';
    cats.forEach(c => {
      const P = c.produits.filter(garde).sort(cmp);
      if (!P.length) { return; }
      h += `<tr class="pdt-cat"><td>${esc(c.nom)}</td><td class="num">${fQ(c.jetes)}</td><td></td><td></td><td class="num">${fE(c.valeur)}</td><td class="num">${fE(c.cout)}</td><td></td></tr>`;
      h += P.map(p => `<tr><td>${esc(p.nom)}</td><td class="num">${fQ(p.jetes)}</td><td class="num">${fQ(p.vendus)}</td><td class="num ${pctCls(p.pct)}">${fP(p.pct)}</td><td class="num">${fE(p.valeur)}</td><td class="num">${p.cout ? fE(p.cout) : '<span class="cai-faible">—</span>'}</td><td>${p.raison ? esc(p.raison) : '—'}</td></tr>`).join('');
    });
    const th = (cle, lib, num) => `<th class="${num ? 'num' : ''}"><button type="button" class="linklike pdt-tri${k === cle ? ' pdt-on' : ''}" data-act="wtri" data-v="${cle}" aria-label="Trier par ${esc(lib.toLowerCase())}">${lib}${k === cle ? (sens < 0 ? ' ↓' : ' ↑') : ''}</button></th>`;
    return tete(outils) + declaration() + filtres + carte(`<table><thead><tr>${th('nom', 'Produit')}${th('jetes', 'Jetés', 1)}${th('vendus', 'Vendus', 1)}${th('pct', 'Jetés / vendus', 1)}${th('valeur', 'Ventes perdues HT', 1)}${th('cout', 'Coût recette', 1)}<th>Raison principale</th></tr></thead><tbody>${h || '<tr><td colspan="7" class="cai-plus">Aucun produit ne correspond.</td></tr>'}</tbody></table>`)
      + '<p class="cai-aide">Une perte se déclare ici, ou le soir à la Clôture de la Production ; les retours physiques et la caisse en déclarent aussi.</p>';
  }
  function wPer() {
    const a = AUJ(), [md, mf] = moisAvant(a);
    if (st.w.du === a && st.w.au === a) { return 'jour'; }
    if (st.w.du === premierDuMois(a) && st.w.au === a) { return 'mois'; }
    if (st.w.du === md && st.w.au === mf) { return 'avant'; }
    if (st.w.du === joursAvant(a, 6) && st.w.au === a) { return '7'; }
    return '';
  }

  /* ── La fenêtre du coût ─────────────────────────────────────────────────────────────────────────────────────── */
  /** La liste des prix (manage.twig, priceListCategoryForm) : magasin ou entreprises, la langue, le jour ou la liste
   *  générale, les catégories. FR, NL, EN au jour : composée au gabarit (l'original à côté) ; IT, PL ou sans date : l'original. */
  /** Les catégories de la fenêtre, comme le panel : celles qui ont des produits (`/product-categories/used`), plus celles
   *  des produits du jour qui n'y seraient pas. [[id, nom]]. */
  function catsPdf(D) {
    const M = new Map((D && D.categories || []).map(c => [c.id, c.nom]));
    (D ? D.produits : []).forEach(p => { if (p.idCat > 0 && !M.has(p.idCat)) { M.set(p.idCat, p.categorie); } });
    return [...M.entries()];
  }
  function fenPdf() {
    const m = st.mo, D = st.D.tarifs;
    const cats = catsPdf(D);
    const coche = id => !m.cats || m.cats.includes(id);
    return `<div class="confirm cai-fen" data-act="fermer-fond"><div class="confirm__box card" role="dialog" aria-modal="true" aria-label="Liste des prix"><div class="cai-fen-tete"><h3>Liste des prix</h3><button type="button" class="btn btn--sm btn--icon" data-act="fermer" aria-label="Fermer">${SVG(ICO_X)}</button></div>
      <div class="pdt-filtres">${seg('pdf-public', [['b2b', 'Entreprises (HT et TTC)'], ['shop', 'Magasin (TTC)']], m.public)}</div>
      <div class="pdt-filtres">${langues()}<span class="cai-sp"></span><label class="cai-case"><input type="checkbox" data-champ="pdf-sansdate"${m.sansdate ? ' checked' : ''}> liste générale, sans date</label></div>
      <p class="cai-aide">${m.sansdate ? 'Tous les produits, quelle que soit leur période.' : `Les produits en vente le ${fD((D && D.date) || AUJ())}.`}${m.sansdate || ['it', 'pl'].includes(st.lang) ? ' Le PDF est celui de TF Buddy.' : ''}</p>
      <div class="pdt-cats">${cats.map(([id, nom]) => `<label class="cai-case"><input type="checkbox" data-champ="pdf-cat" data-id="${id}"${coche(id) ? ' checked' : ''}> ${esc(nom)}</label>`).join('')}</div>
      <div class="confirm__actions"><button type="button" class="btn btn--ghost" data-act="fermer">Annuler</button><button type="button" class="btn btn--primary" data-act="pdf-ouvrir"${m.cats && !m.cats.length ? ' disabled' : ''}>Ouvrir</button></div></div></div>`;
  }
  /** Le haut de la fiche d'un produit (lot 4) : photos, coût HT et TTC (produit, portions, état, source), attributs,
   *  compétences, allergènes, fiches techniques des sous-recettes ; puis le coût élément par élément (fenCourante). */
  function ficheHaut(F, err) {
    if (!F) { return err ? `<p class="cai-aide cai-att">La fiche : ${esc(err)}</p>` : '<p class="cai-aide">Lecture de la fiche dans TF Buddy…</p>'; }
    if (!F.ok) { return `<p class="cai-aide cai-att">${esc(F.motif || F.texte || 'TF Buddy ne rend pas la fiche de ce produit.')}</p>`; }
    const nb = c => c ? `<td class="num">${c.ht != null ? fE(c.ht) : '—'}</td><td class="num">${c.ttc != null ? fE(c.ttc) : '—'}</td>` : '<td class="num">—</td><td class="num">—</td>';
    const K = F.cout, L = [['Recette', K.recette], ['Emballage', K.emballage]].filter(x => x[1]);
    const cout = K.total || L.length ? `<table class="cai-mini"><thead><tr><th>Coût de fabrication</th><th class="num">HT</th><th class="num">TTC</th></tr></thead><tbody>${L.map(([l, c]) => `<tr><td>${l}</td>${nb(c)}</tr>`).join('')}
      ${K.total ? `<tr class="pdt-total"><td>Produit</td>${nb(K.total)}</tr>` : ''}${K.portions.map(o => `<tr><td>${esc(o.nom)}</td>${nb(o.cout)}</tr>`).join('')}</tbody></table>` : '';
    const etat = K.etat === 'complet' ? `coût complet${K.source ? ', ' + esc(K.source) : ''}` : K.etat === 'partiel' || K.etat === 'manquant' ? `<span class="cai-ko">coût ${K.etat === 'partiel' ? 'partiel' : 'incomplet'}${K.manquants.length ? ' : sans prix pour ' + esc(K.manquants.join(', ')) : ''}</span>${K.source ? ' · ' + esc(K.source) : ''}` : '';
    const attr = F.attributs.length ? `<dl class="pdt-attr">${F.attributs.map(([l, v]) => `<div><dt>${esc(l)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>` : '';
    const lignes = [
      F.competences.length ? `Compétences demandées : ${esc(F.competences.join(', '))}` : '',
      F.allergenesLus ? (F.allergenes.length ? `Allergènes : <b>${esc(F.allergenes.join(', '))}</b>` : 'Aucun allergène déclaré dans la recette.') : '<span class="cai-att">TF Buddy ne rend pas les allergènes de la recette.</span>',
      F.sousRecettes.length ? `Sous-recettes : ${F.sousRecettes.map(s => `${esc(s.nom)} <button type="button" class="linklike" data-act="srec-pdf" data-id="${s.id}">fiche technique</button>`).join(' · ')}` : '',
    ].filter(Boolean).map(x => `<p class="cai-aide">${x}</p>`).join('');
    const photos = F.photos.length ? `<div class="pdt-photos">${F.photos.map((u, i) => `<img src="${esc(u)}" alt="${esc(F.nom)}, photo ${i + 1}" loading="lazy" referrerpolicy="no-referrer">`).join('')}</div>` : '';
    return `${photos}<div class="pdt-fiche-haut"><div>${cout}${etat ? `<p class="cai-aide">${etat}</p>` : ''}</div><div>${attr}</div></div>${lignes}`;
  }
  function fenCourante() {
    const m = st.mo;
    if (m && m.type === 'pdf') { return fenPdf(); }
    if (m && m.type === 'index') { return fenIndex(); }
    if (!m || m.type !== 'cout') { return ''; }
    const D = st.D['cout|' + m.id], F = st.D['fiche|' + m.id];
    const ligne = e => `<tr><td style="padding-left:${12 + e.niveau * 16}px">${esc(e.nom)}</td><td class="num">${e.q != null ? fQ(e.q) + (e.unite ? ' ' + esc(e.unite) : '') : '—'}</td><td class="num">${e.cout != null ? fE(e.cout) : '—'}</td><td class="${e.prix === 'manquant' ? 'cai-ko' : 'cai-faible'}">${e.prix || ''}</td></tr>`;
    const corps = !D ? '<p class="cai-aide">Lecture du coût dans TF Buddy…</p>' : !D.ok ? `<p class="cai-ko">${esc(D.motif || D.texte || 'TF Buddy ne rend pas ce coût.')}</p>`
      : `<table class="cai-mini"><thead><tr><th>Recette</th><th class="num">Quantité</th><th class="num">Coût TTC</th><th>Prix</th></tr></thead><tbody>${D.recette.map(ligne).join('') || '<tr><td colspan="4">—</td></tr>'}</tbody></table>
        ${D.emballage.length ? `<table class="cai-mini"><thead><tr><th>Emballage</th><th class="num">Quantité</th><th class="num">Coût TTC</th><th>Prix</th></tr></thead><tbody>${D.emballage.map(ligne).join('')}</tbody></table>` : ''}
        <p class="cai-aide">Un prix « manquant » compte à zéro : le coût est alors trop bas. Les tarifs des matières se règlent dans Achats › Matières.</p>`;
    return `<div class="confirm cai-fen" data-act="fermer-fond"><div class="confirm__box card pdt-fiche" role="dialog" aria-modal="true" aria-label="Fiche du produit"><div class="cai-fen-tete"><h3>${esc(m.nom)}</h3><button type="button" class="btn btn--sm btn--icon" data-act="fermer" aria-label="Fermer">${SVG(ICO_X)}</button></div>${ficheHaut(F, st.err['fiche|' + m.id])}${corps}
      <div class="confirm__actions"><button type="button" class="btn btn--ghost" data-act="fiche-pdf" data-id="${m.id}">Fiche technique</button><button type="button" class="btn btn--ghost" data-act="fermer">Fermer</button></div></div></div>`;
  }

  /* ── Le rendu ───────────────────────────────────────────────────────────────────────────────────────────────── */
  let enRendu = false;
  function rendre() {
    if (!st.el || enRendu) { return; }
    enRendu = true;
    try { rendre1(); } finally { enRendu = false; }
  }
  function rendre1() {
    const actif = document.activeElement, id = actif && st.el.contains(actif) && actif.id ? actif.id : null, pos = id && actif.selectionStart != null ? actif.selectionStart : null;
    const H = {}; st.el.querySelectorAll('[data-defile]').forEach(n => { H[n.dataset.defile] = n.scrollTop; }); if (st.t.haut) { delete H.liste; st.t.haut = false; }
    const corps = st.onglet === 'caisse' ? pageCaisse() : st.onglet === 'periodes' ? pagePeriodes() : st.onglet === 'stock' ? pageStock() : st.onglet === 'pertes' ? pagePertes() : pageTarifs();
    const lecture = Object.keys(st.lit).length > 0;
    st.el.innerHTML = `<div class="cai pdt">${lecture ? '<div class="cai-fil" aria-hidden="true"></div>' : ''}${message()}${corps}</div>${fenCourante()}`;
    const re = id ? st.el.querySelector('#' + id) : null;
    if (re) { re.focus(); if (pos != null && re.setSelectionRange) { try { re.setSelectionRange(pos, pos); } catch (e) { /* champ sans curseur */ } } }
    st.el.querySelectorAll('[data-defile]').forEach(n => { n.scrollTop = H[n.dataset.defile] || 0; });
  }
  function allerOnglet(o) {
    if (!miens().includes(o)) { return; }
    st.onglet = o; st.msg = null; st.mo = null; st.t.edit = null; st.s.edit = null; st.w.decl = null;
    if (st.onOnglet) { st.onOnglet(o); }
    rendre(); charger(false);
  }
  const corpsPrix = e => e.type === 'portion' ? { id: e.id, produit: e.produit, prix: e.val } : { id: e.id, prix: e.val };
  /** « Enregistrer » : the server checks first (rounding, maximum, account, loss). What it says is what the panel shows: the
   *  price is written. A loss, a rounding or a price that moved meanwhile: said, and confirmed by hand. */
  function apercuPrix() {
    const e = st.t.edit, a = st.t.vu; if (!e || !a || !tPret(a)) { return; }
    const avant = a.o.prix > 0 ? a.o.prix : 0, x = tPrix(a);
    st.busy = true; st.msg = null; rendre();
    post(e.type === 'portion' ? 'portion' : 'prix', Object.assign(corpsPrix(e), { apercu: 1 }))
      .then(d => { if (st.t.edit === e) { e.apercu = d; e.aPerte = false; } })   // la case confirme CET aperçu
      .catch(m => { if (st.t.edit === e) { e.apercu = { ok: false, texte: m.message }; } })
      .finally(() => { st.busy = false; const d = st.t.edit === e && e.apercu;
        if (d && d.ok && d.magasin && !(d.perte > 0) && Math.abs(d.ecrit - x) < 0.005 && Math.abs((d.avant || 0) - avant) < 0.005) { enregistrerPrix(); } else { rendre(); } });
  }
  /** L'écriture, le message du serveur (le même que dans la fiche produit) ; la liste reste là pendant la relecture. */
  function enregistrerPrix() {
    const e = st.t.edit; if (!e || !e.apercu || !e.apercu.ok || (e.apercu.perte > 0 && !e.aPerte)) { return; }
    const corps = Object.assign(corpsPrix(e), e.aPerte ? { aPerte: true } : {});
    st.t.sel = { type: e.type, id: e.id }; delete e.apercu;
    ecrire(e.type === 'portion' ? 'portion' : 'prix', corps, d => d.message || `Prix de ${d.nom} : ${fE(d.prix)}.`,
      () => { delete st.D.caisse; R.tarifs(true).then(() => { if (st.t.edit === e) { st.t.edit = null; } rendre(); }); });
  }
  function enregistrerCompte() {
    const e = st.s.edit, D = st.D.stock; if (!e || !D) { return; }
    const s = D.produits.find(x => x.id === e.id); if (!s || !comptePret(s, e)) { return; }
    ecrire('stock', { id: s.id, compte: String(e.val).trim().replace(',', '.'), confirme: 1, cle: e.cle, attendu: s.stock == null ? 0 : s.stock, attenduInit: s.initialise, attenduMouvement: s.mouvement },
      d => `Stock de ${d.nom} : ${fQ(d.stock)} (avant ${d.avant == null ? 'jamais compté' : fQ(d.avant)}).`, () => { st.s.fait = s.id; st.s.faitHaut = plusEnCaisse(s); st.s.edit = null; delete st.D.caisse; R.stock(true); });
  }

  /** Déclarer une perte : le produit, la quantité, la raison ; une clé d'opération (jamais renvoyée en aveugle). */
  function enregistrerPerte() {
    const d = st.w.decl; if (!d) { return; }
    ecrire('perte', { id: +d.id, quantite: String(d.q).trim().replace(',', '.'), raison: d.raison, commentaire: String(d.com || '').trim(), cle: d.cle },
      x => `Perte enregistrée dans TF Buddy : ${fQ(x.quantite)} × ${x.nom} (${x.raison}).`,
      () => { st.w.decl = null; Object.keys(st.D).filter(k => k.startsWith('pertes|') || k === 'perteProduits' || k === 'stock' || k.startsWith('mv|')).forEach(k => delete st.D[k]); R.pertes(true); });
  }

  /* ── Les gestes ─────────────────────────────────────────────────────────────────────────────────────────────── */
  function geste(ev) {
    const a = ev.target.closest('[data-act]');
    if (!a || !st.el.contains(a)) { return; }
    const act = a.dataset.act, id = a.dataset.id != null ? +a.dataset.id : null, v = a.dataset.v;
    if (act === 'fermer-fond') { if (ev.target === a) { st.mo = null; rendre(); } return; }
    if (a.tagName === 'LABEL' || a.tagName === 'INPUT') { return; }
    ev.preventDefault();
    // En lecture (le téléphone) : changer d'onglet, filtrer, relire, se connecter ; rien d'autre.
    if (st.lecture && !['onglet', 'relire', 'tfb-connecter', 'cfiltre'].includes(act)) { return; }
    switch (act) {
      case 'fermer': st.mo = null; rendre(); break;
      case 'relire': st.D = {}; st.err = {}; rendre(); charger(true); break;
      case 'tfb-connecter': C.connecter(() => { st.D = {}; st.err = {}; st.msg = null; rendre(); charger(true); }); break;
      case 'onglet': allerOnglet(v); break;
      case 'lang': st.lang = v; rendre(); break;
      // Tarifs.
      case 'tfiltre': st.t.filtre = st.t.filtre === v ? '' : v; st.t.haut = true; rendre(); break;
      case 'tcat': st.t.cat = v; st.t.haut = true; rendre(); break;
      case 'choisir': { st.t.sel = { type: a.dataset.type, id }; if (st.t.edit && !(st.t.edit.type === a.dataset.type && st.t.edit.id === id)) { st.t.edit = null; } st.msg = null; rendre();
        // Under the list on a narrow screen: the panel comes into view.
        const r = st.el.querySelector('.pdt-r'), b = r && r.getBoundingClientRect(); if (b && b.top > window.innerHeight - 200) { r.scrollIntoView({ block: 'start' }); } break; }
      case 'prix-moins': case 'prix-plus': { const A = st.t.vu; if (!A) { break; } const x = tPrix(A), depart = tCalcul(A, null).conseil || A.o.max || 1, sens = act === 'prix-plus' ? 1 : -1;
        tBouge(prixSaisi(x == null ? depart : Math.max(0.05, sens > 0 ? Math.min(bas5(x) + 0.05, Math.max(x, A.o.max || Infinity)) : haut5(x) - 0.05))); break; }
      case 'prix-conseille': { const A = st.t.vu; if (A) { tBouge(prixSaisi(tCalcul(A, null).conseil)); } break; }
      case 'prix-annuler': st.t.edit = null; rendre(); break;
      case 'prix-ok': apercuPrix(); break;
      case 'prix-confirmer': enregistrerPrix(); break;
      case 'cout': { const p = (st.D.tarifs.produits || []).find(x => x.id === id); st.mo = { type: 'cout', id, nom: p ? p.nom : '' }; rendre(); R.fiche(id); R.cout(id); break; }
      case 'srec-pdf': doc({ type: 'sous-recette', id }); break;
      // Recalculer les coûts (lot 4) : la confirmation, puis l'écriture ; les tarifs sont relus.
      case 'recalc': st.t.recalc = true; st.msg = null; rendre(); break;
      case 'recalc-annuler': st.t.recalc = false; rendre(); break;
      case 'recalc-ok': ecrire('recalculer', { confirme: 1 }, d => `Coûts des recettes recalculés dans TF Buddy${d.n != null ? ' (' + d.n + ' ' + pl(d.n, 'recette', 'recettes') + ')' : ''} ; les tarifs sont relus.`,
        () => { st.t.recalc = false; Object.keys(st.D).filter(x => x === 'tarifs' || x.startsWith('cout|') || x.startsWith('fiche|')).forEach(x => delete st.D[x]); R.tarifs(true); }); break;
      case 'tarifs-pdf': { const p = st.t.cat && st.D.tarifs ? (st.D.tarifs.produits.find(x => x.categorie === st.t.cat) || {}).idCat : null; st.mo = { type: 'pdf', public: 'b2b', sansdate: false, cats: p ? [p] : null }; rendre(); break; }
      case 'pdf-public': st.mo.public = v; rendre(); break;
      // Les numéros cochés partent toujours, toutes cochées comprises (le défaut), comme au panel : TF Buddy rend 404 à une
      case 'pdf-ouvrir': { const m = st.mo, D = st.D.tarifs; const ids = m.cats || catsPdf(D).map(c => c[0]);
        st.mo = null; rendre();
        doc(Object.assign({ type: 'tarifs', lang: st.lang, public: m.public, categories: ids.join(',') }, m.sansdate ? { sansdate: 1 } : { date: (D && D.date) || AUJ() })); break; }
      case 'allergenes-pdf': doc({ type: 'allergenes' }); break;
      // Indexer les prix : la portée part de la catégorie ouverte.
      case 'indexer': st.mo = { type: 'index', cat: st.t.cat || '', taux: 3, arr: 'h10', plaf: '', off: {}, prix: {}, etat: null }; st.msg = null; rendre(); break;
      case 'ix-moins': case 'ix-plus': { const m = st.mo; if (!m || m.etat && !m.etat.fini) { break; }
        m.taux = cts(Math.max(-50, Math.min(100, (+m.taux || 0) + (act === 'ix-plus' ? 0.5 : -0.5)))); m.etat = null; rendre(); break; }
      case 'ix-ecrire': indexerTout(); break;
      case 'ix-tous': { const m = st.mo; if (m) { m.off = {}; m.etat = null; rendre(); } break; }
      case 'ix-aucun': { const m = st.mo; if (m) { m.off = {}; idxArticles(m).forEach(x => { m.off[idxCle(x)] = true; }); m.etat = null; rendre(); } break; }
      case 'ix-voir': { const m = st.mo, k = a.dataset.cle; if (m) { m.ouvert = m.ouvert === k ? null : k; rendre(); } break; }
      case 'fiche-pdf': doc({ type: 'fiche', id }); break;
      case 'pourquoi': st.c.filtre = 'tous'; st.c.ouvert = id; st.c.q = ''; allerOnglet('caisse'); R.detail(id); break;
      // En caisse.
      case 'cfiltre': st.c.filtre = v; rendre(); break;
      case 'cdet': st.c.ouvert = st.c.ouvert === id ? null : id; rendre(); if (st.c.ouvert) { R.detail(id); } break;
      case 'vers-tarifs': st.t.q = a.dataset.q || ''; st.t.filtre = ''; st.t.cat = ''; st.t.sel = null; allerOnglet('tarifs'); break;
      case 'vers-stock': st.s.q = a.dataset.q || ''; st.s.filtre = 'tous'; st.s.vue = 'stock'; allerOnglet('stock'); break;
      // Périodes.
      case 'pfiltre': st.p.filtre = v; rendre(); break;
      case 'prec': st.p.rec = v; rendre(); break;
      case 'periode-pdf': doc({ type: 'periode', id }); break;
      case 'periodes-pdf': if (st.p.coches.length) { doc({ type: 'periodes', ids: st.p.coches.join(',') }); } break;
      // Stock.
      case 'svue': st.s.vue = v; st.s.edit = null; rendre(); charger(false); break;
      case 'sfiltre': st.s.filtre = v; rendre(); break;
      case 'compter': { const s = (st.D.stock.produits || []).find(x => x.id === id); st.s.edit = { id, val: s && s.stock != null ? String(Math.max(0, +s.stock)).replace('.', ',') : '', conf: false, cle: cleUnique() }; st.msg = null; rendre();
        const i = st.el.querySelector('#pdt-compte'); if (i) { i.focus(); i.select(); } break; }
      case 'compte-annuler': st.s.edit = null; rendre(); break;
      case 'compte-moins': case 'compte-plus': { const e = st.s.edit; if (!e) { break; } const n = Math.max(0, Math.round(((compteLu(e.val) || 0) + (act === 'compte-plus' ? 1 : -1)) * 1e4) / 1e4);
        e.val = String(n).replace('.', ','); e.conf = false; rendre(); break; }
      case 'compte-ok': enregistrerCompte(); break;
      case 'ssens': st.s.sens = v; mvDuDebut(); break;
      case 'mv-csv': doc(Object.assign({ type: 'mouvements' }, filtresMv())); break;
      case 'mv-det': st.s.ouvert = st.s.ouvert === v ? null : v; rendre(); break;
      case 'mv-suiv': st.s.pile.push(st.s.curseur); st.s.curseur = v; st.s.ouvert = null; rendre(); R.mouvements(); break;
      case 'mv-prec': st.s.curseur = st.s.pile.pop() || ''; st.s.ouvert = null; rendre(); R.mouvements(); break;
      case 'mv-tous': st.s.produit = null; st.s.produitNom = ''; mvDuDebut(); break;
      case 'vers-mv': { const s = (st.D.stock.produits || []).find(x => x.id === id); st.s.vue = 'mouvements'; st.s.produit = id; st.s.produitNom = s ? s.nom : ''; st.s.edit = null; mvDuDebut(); break; }
      // Pertes.
      case 'wper': { const j = AUJ(); if (v === 'jour') { st.w.du = j; st.w.au = j; } else if (v === 'mois') { st.w.du = premierDuMois(j); st.w.au = j; } else if (v === 'avant') { [st.w.du, st.w.au] = moisAvant(j); } else { st.w.du = joursAvant(j, 6); st.w.au = j; } rendre(); R.pertes(); break; }
      case 'wfiltre': st.w.filtre = v; rendre(); break;
      case 'wtri': if (st.w.tri === v) { st.w.sens = -st.w.sens; } else { st.w.tri = v; st.w.sens = v === 'nom' ? 1 : -1; } rendre(); break;
      case 'pertes-pdf': doc({ type: v, du: st.w.du, au: st.w.au }); break;
      case 'declarer': st.w.decl = { id: '', q: '', raison: '', com: '', cle: cleUnique() }; st.msg = null; rendre(); R.perteProduits(true); break;
      case 'decl-annuler': st.w.decl = null; rendre(); break;
      case 'decl-ok': enregistrerPerte(); break;
    }
  }
  function saisie(ev) {
    const t = ev.target, c = t.dataset && t.dataset.champ, change = ev.type === 'change', val = t.value;
    // Un champ de texte retiré par le rendu reçoit encore son « change » : seul « input » le lit.
    if (change && t.id && (/^pdt-(tq|cq|sq|pq|wq|prix|curseur|compte|dq|dcom)$/.test(t.id) || /^ix-(taux|p-)/.test(t.id))) { return; }
    if (t.id === 'pdt-pq') { st.p.q = val; rendre(); return; }
    if (t.id === 'pdt-wq') { st.w.q = val; rendre(); return; }
    if (t.id === 'pdt-mq') { if (change) { st.s.mq = val.trim(); st.s.mqTape = null; mvDuDebut(); } else { st.s.mqTape = val; } return; }
    if (t.id === 'pdt-dq' && st.w.decl) { st.w.decl.q = val; rendreSansPerdre(); return; }
    if (t.id === 'pdt-dcom' && st.w.decl) { st.w.decl.com = val; rendreSansPerdre(); return; }
    if (t.id === 'pdt-tq') { st.t.q = val; st.t.cat = ''; st.t.haut = true; rendre(); return; }
    if (t.id === 'pdt-cq') { st.c.q = val; rendre(); return; }
    if (t.id === 'pdt-sq') { st.s.q = val; rendre(); return; }
    if (t.id === 'pdt-prix') { tBouge(val, 'champ'); return; }
    if (t.id === 'pdt-curseur') { tBouge(prixSaisi(+val), 'curseur'); return; }
    if (t.id === 'pdt-compte' && st.s.edit) { saisieCompte(val); return; }
    if (!c) { return; }
    switch (c) {
      case 'tdate': if (change && /^\d{4}-\d{2}-\d{2}$/.test(val)) { st.t.date = val === AUJ() ? null : val; st.t.edit = null; delete st.D.tarifs; rendre(); R.tarifs(true); } break;
      case 'pdf-sansdate': if (st.mo) { st.mo.sansdate = t.checked; rendre(); } break;
      case 'pdf-cat': if (st.mo) { const tous = catsPdf(st.D.tarifs).map(c => c[0]), id = +t.dataset.id; let L = st.mo.cats || tous.slice();
        L = t.checked ? [...new Set(L.concat(id))] : L.filter(x => x !== id); st.mo.cats = L; rendre(); } break;
      case 'ix-cat': if (st.mo) { st.mo.cat = val; st.mo.off = {}; st.mo.prix = {}; st.mo.etat = null; rendre(); } break;
      case 'ix-arr': if (st.mo) { st.mo.arr = val; st.mo.etat = null; rendre(); } break;
      case 'ix-plaf': if (st.mo) { st.mo.plaf = val; st.mo.etat = null; rendre(); } break;
      case 'ix-taux': if (st.mo) { const x = String(val).trim().replace(',', '.'); if (/^-?\d{0,3}(\.\d{0,2})?$/.test(x)) { st.mo.taux = x === '' || x === '-' ? 0 : +x; st.mo.etat = null; rendreFen(); } } break;
      case 'ix-cat-on': if (st.mo) { const m = st.mo, cat = t.dataset.cat;
        idxArticles(m).filter(x => x.p.categorie === cat).forEach(x => { const k = idxCle(x); if (t.checked) { delete m.off[k]; } else { m.off[k] = true; } });
        m.etat = null; rendre(); } break;
      case 'ix-on': if (st.mo) { const k = t.dataset.cle; if (t.checked) { delete st.mo.off[k]; } else { st.mo.off[k] = true; } rendre(); } break;
      case 'ix-prix': if (st.mo) { const k = t.dataset.cle; st.mo.prix[k] = val; rendreFen(); } break;
      case 'pcoche': { const id = +t.dataset.id; st.p.coches = t.checked ? [...new Set(st.p.coches.concat(id))] : st.p.coches.filter(x => x !== id); rendre(); break; }
      case 'sraison': st.s.raison = val; mvDuDebut(); break;
      case 'dprod': if (st.w.decl) { st.w.decl.id = val; rendre(); } break;
      case 'draison': if (st.w.decl) { st.w.decl.raison = val; rendre(); } break;
      case 'tperte': if (st.t.edit) { st.t.edit.aPerte = t.checked; rendre(); } break;
      case 'sconf': if (st.s.edit) { st.s.edit.conf = t.checked; rendre(); } break;
      case 'sdu': case 'sau': if (change && /^\d{4}-\d{2}-\d{2}$/.test(val)) { st.s[c === 'sdu' ? 'du' : 'au'] = val; if (st.s.du > st.s.au) { [st.s.du, st.s.au] = [st.s.au, st.s.du]; } mvDuDebut(); } break;
      case 'stype': st.s.type = val; mvDuDebut(); break;
      case 'wdu': case 'wau': if (change && /^\d{4}-\d{2}-\d{2}$/.test(val)) { st.w[c === 'wdu' ? 'du' : 'au'] = val; if (st.w.du > st.w.au) { [st.w.du, st.w.au] = [st.w.au, st.w.du]; } rendre(); R.pertes(); } break;
    }
  }
  /** Le bouton « Enregistrer » d'une déclaration suit la saisie sans re-rendre à chaque lettre (le champ garde la main). */
  function rendreSansPerdre() { rendre(); }
  /** Redessiner la fenêtre seule : avec un gros tarif, redessiner la page entière coûte le double pour rien. */
  function rendreFen() {
    const n = st.el.querySelector('.cai-fen');
    if (!n || st.lit && Object.keys(st.lit).length) { rendre(); return; }
    const actif = document.activeElement, id = actif && n.contains(actif) && actif.id ? actif.id : null;
    const pos = id && actif.selectionStart != null ? actif.selectionStart : null;
    const H = {}; n.querySelectorAll('[data-defile]').forEach(x => { H[x.dataset.defile] = x.scrollTop; });
    n.outerHTML = fenCourante();
    const f = st.el.querySelector('.cai-fen');
    if (!f) { return; }
    f.querySelectorAll('[data-defile]').forEach(x => { x.scrollTop = H[x.dataset.defile] || 0; });
    const re = id ? f.querySelector('#' + id) : null;
    if (re) { re.focus(); if (pos != null && re.setSelectionRange) { try { re.setSelectionRange(pos, pos); } catch (e) { /* champ sans curseur */ } } }
  }
  function touche(ev) {
    if (ev.key === 'Enter' && ev.target.id === 'pdt-mq') { ev.preventDefault(); st.s.mq = ev.target.value.trim(); st.s.mqTape = null; mvDuDebut(); return; }
    if (ev.key === 'Enter' && ev.target.id === 'pdt-compte') { ev.preventDefault(); enregistrerCompte(); return; }
    if (ev.key === 'Enter' && ev.target.id === 'pdt-prix') { ev.preventDefault(); apercuPrix(); }
    if (ev.key === 'Escape' && (st.t.edit || st.s.edit || st.mo || st.w.decl || st.t.recalc)) { st.t.edit = null; st.s.edit = null; st.mo = null; st.w.decl = null; st.t.recalc = false; rendre(); }
  }

  window.DashProduits = {
    racine(shop, o) {
      o = o || {};
      st.api = o.apiBase || st.api; st.onOnglet = o.onOnglet || st.onOnglet;
      const lecture = !!o.lecture;
      if (lecture !== st.lecture) { st.lecture = lecture; st.mo = null; st.t.edit = null; st.s.edit = null; st.w.decl = null; st.t.recalc = false; st.c.ouvert = null; }
      if (!st.el || st.shop !== String(shop)) {
        const j = AUJ();
        Object.assign(st, { shop: String(shop), D: {}, err: {}, lit: {}, msg: null, mo: null, t: { q: '', cat: '', filtre: '', sel: null, vu: null, haut: false, edit: null, date: null, recalc: false }, c: { q: '', filtre: 'non', ouvert: null }, p: { filtre: 'encours', coches: [], q: '', rec: 'toutes' },
          s: { vue: 'stock', q: '', filtre: 'tous', edit: null, du: joursAvant(j, 6), au: j, sens: 'all', type: '', mq: '', mqTape: null, raison: '', produit: null, produitNom: '', pile: [], curseur: '', ouvert: null },
          w: { du: premierDuMois(j), au: j, filtre: 'tous', decl: null, q: '', tri: 'valeur', sens: -1 } });
        if (st.w.du === st.w.au) { [st.w.du, st.w.au] = moisAvant(j); }
        st.el = document.createElement('div'); st.el.className = 'pdt-module';
        st.el.addEventListener('click', geste); st.el.addEventListener('input', saisie); st.el.addEventListener('change', saisie); st.el.addEventListener('keydown', touche);
        // Échap ferme la fiche d'un produit ou la Liste des prix, ou rend le prix du jour, même quand le focus a quitté le module au rendu
        document.addEventListener('keydown', ev => {
          if (ev.key !== 'Escape' || !(st.mo || st.t.edit) || !st.el || !st.el.isConnected || st.el.contains(ev.target) || document.querySelector('.doc-modale')) { return; }
          touche(ev);
        });
      }
      const M = miens();
      const onglet = o.intention && M.includes(o.intention.onglet) ? o.intention.onglet : M.includes(o.onglet) ? o.onglet : (M.includes(st.onglet) ? st.onglet : 'tarifs');
      if (onglet !== st.onglet) { st.msg = null; st.mo = null; st.t.edit = null; st.s.edit = null; st.w.decl = null; }
      st.onglet = onglet;
      // From the product list: why this product is not at the till, or its line in the stock.
      const produit = o.intention ? +(o.intention.product || o.intention.product_id) || 0 : 0;
      if (produit && onglet === 'caisse') { st.c.filtre = 'tous'; st.c.ouvert = produit; }
      rendre();
      charger(false).then(() => {
        const p = produit && ((st.D[onglet] || {}).produits || []).find(x => x.id === produit);
        if (p && onglet === 'caisse') { st.c.q = p.nom; rendre(); }
        if (p && onglet === 'stock') { st.s.q = p.nom; rendre(); }
      });
      return st.el;
    },
    relire() { if (st.el) { st.D = {}; st.err = {}; rendre(); charger(true); } },
    onglets: () => ONGLETS.slice(),
  };
})();
