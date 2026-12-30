/* Purchases: materials, supplier orders, deliveries, stock, stocktaking and complaints without product.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/achats.js); panel.js gives it its connection. */
(function () {
  'use strict';
  const esc = window.DashTfb.esc;
  const nf = (n, d) => (Number(n) || 0).toLocaleString('fr-BE', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }).replace(/\s/g, ' ');
  const fE = (n, d) => n == null ? '—' : nf(n, d == null ? 2 : d) + ' €';
  const fQ = n => n == null ? '—' : (Math.abs(n - Math.round(n)) < 0.005 ? nf(Math.round(n)) : nf(n, 2));
  const fD = s => s ? s.slice(8, 10) + '/' + s.slice(5, 7) : '';
  const fDA = s => s ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : '—';
  /** Le jour et l'heure, « 12/12 - 12:20 » ; l'année seulement quand ce n'est pas celle-ci. */
  const fDH = s => !s ? '—' : (s.slice(0, 4) === String(new Date().getFullYear()) ? fD(s) : fDA(s)) + (s.length >= 16 ? ' - ' + s.slice(11, 16) : '');
  const fH = s => s && s.length >= 16 ? s.slice(11, 16).replace(':', ' h ') : '';
  const pl = (n, un, plusieurs) => n > 1 ? plusieurs : un;
  const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const AUJ = () => ymd(new Date());
  const maintenant = () => { const d = new Date(); return ymd(d) + 'T' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
  const JC = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  const JISO = ['', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
  const court = s => { if (!/^\d{4}-\d{2}-\d{2}/.test(String(s || ''))) { return '—'; } const d = new Date(s.slice(0, 10) + 'T12:00:00'); return JC[d.getDay()] + ' ' + fD(s); };
  const norm = s => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
  const SVG = d => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  const ICO = { x: 'M18 6L6 18M6 6l12 12', plus: 'M12 5v14M5 12h14', ok: 'M20 6L9 17l-5-5', va: 'M9 6l6 6-6 6', retour: 'M15 6l-6 6 6 6', liste: 'M4 6h16M4 12h16M4 18h16', image: 'M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zM4 16l5-5 4 4 3-3 4 4M15 8.5h.01', cam: 'M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z' };
  const ONGLETS = {
    matieres: [['matieres', 'Matières'], ['tarifs', 'Tarifs'], ['fournisseurs', 'Fournisseurs']],
    cmdfour: [['cours', 'En cours'], ['nouvelle', 'Nouvelle commande'], ['recues', 'Reçues'], ['demandes', 'Demandes d’achat']],
    stock: [['stock', 'Stock'], ['inventaire', 'Inventaire'], ['historique', 'Historique']],
    hors: [['hors', 'Hors produit']],
  };
  const PAGES = Object.keys(ONGLETS);
  const VENTES = [50, 300], RESERVE_MAX = 14, MINI_FAUX = 500, MINI_LOT = 10, NV_AVANCE = 3;
  const PAS = 40;
  const PREP = { NEW: 'Nouvelle', ACCEPTED: 'Acceptée', CONFIRMED: 'Confirmée', IN_PREPARATION: 'En préparation', PREPARING: 'En préparation', PREPARED: 'Prête', SHIPPED: 'Expédiée', FINALIZED: 'Finalisée', REJECTED: 'Refusée', CANCELLED: 'Annulée', PENDING: 'Pas encore vue' };
  const ZX = window.DashTfb.lecteur;

  const st = { shop: null, api: '', el: null, page: 'matieres', onglet: 'matieres', aller: null, onCompte: null, onOnglet: null, tel: false,
    D: {}, err: {}, lit: {}, avance: {}, msg: null, busy: false, mo: null,
    q: '', four: '', ouv: {}, plus: {}, recettes: null, tarF: 0, tarVue: null, evo: null,
    rec: null, detail: null, nv: null, stF: 'sous', inv: null, hist: null, hp: null, matF: 0, nR: 50, suivi: null, tous: false, pris: {}, src: '', lot: 0, lotF: 0, iq: '' };

  /* ── Les appels ─────────────────────────────────────────────────────────────────────────────────────────────── */
  const C = window.DashTfb.client(st, { prefixePost: '/dashboard/achats/' });
  const { get, post } = C;
  /** Les réclamations ne passent pas par /dashboard/achats/. */
  const CR = window.DashTfb.client(st);
  const tfb = C.entetes;

  /** Lit une ressource (une fois ; `force` : relire). La clé range la réponse dans st.D. */
  function lire(cle, chemin, prm, force) {
    if (!force && (st.D[cle] || st.lit[cle])) { return Promise.resolve(st.D[cle] || st.lit[cle]); }
    delete st.err[cle];
    return st.lit[cle] = ((!force && st.avance[cle]) || get(chemin, prm)).then(d => { st.D[cle] = d; compter(); return d; })
      .catch(e => { st.err[cle] = e.message; delete st.D[cle]; })
      .finally(() => { delete st.lit[cle]; rendre(); });
  }
  const R = {
    matieres: f => lire('matieres', '/dashboard/achats/matieres', null, f),
    fournisseurs: f => lire('fournisseurs', '/dashboard/achats/fournisseurs', null, f),
    tarifs: (fid, f) => lire('tarifs|' + fid, '/dashboard/achats/tarifs', { fournisseur: fid }, f),
    lot: (id, f) => lire('lot|' + id, '/dashboard/achats/lot', { id }, f),
    commandes: f => lire('commandes', '/dashboard/achats/commandes', st.matF ? { matiere: st.matF } : null, f),
    execution: (id, f) => lire('execution|' + id, '/dashboard/achats/execution', { id }, f),
    unites: f => lire('unites', '/dashboard/achats/unites', null, f),
    commande: (id, f) => lire('commande|' + id, '/dashboard/achats/commande', { id }, f),
    livree: (id, f) => lire('livree|' + id, '/dashboard/achats/livree', { id }, f),
    stock: f => lire('stock', '/dashboard/achats/stock', null, f),
    inventaires: f => lire('inventaires', '/dashboard/achats/inventaires', null, f),
    inventaire: (id, f) => lire('inventaire|' + id, '/dashboard/achats/inventaires', { id }, f),
    hors: f => Promise.all([lire('hors', '/dashboard/achats/hors-produit', null, f), R.rc(f)]),
    rc: f => lire('rc', '/dashboard/reclamations', null, f),
    motifs: f => lire('motifs', '/dashboard/reclamations/refs', null, f),
    photos: f => nvVue() === 'cards' ? lire('photos', '/dashboard/achats/photos', null, f).then(suitePhotos) : Promise.resolve(),   // celles du webshop
    // Le besoin, et à côté les 6 dernières semaines du fournisseur (lues une fois : elles ne changent pas avec les dates).
    besoin: f => { const n = st.nv; if (!n || !n.f) { return Promise.resolve(); } nvOublie(); nvChrono(); return Promise.all([R.conso(f), lire(cleBesoin(), '/dashboard/achats/besoin', prmBesoin(n.date, n.tenir), f)]).then(() => { nvAvance(); }); },
    conso: f => lire(cleConso(), '/dashboard/achats/consommation', { fournisseur: st.nv.f }, f),
  };
  /** Les photos trouvées par l'ingrédient principal des recettes : un lot après l'autre, tant que l'écran les montre. */
  async function suitePhotos() {
    const D = st.D, ici = () => st.D === D && st.onglet === 'nouvelle' && nvVue() === 'cards';
    if (st.suitePhotos === D) { return; }
    st.suitePhotos = D;
    try {
      for (let avant = Infinity; ici() && D.photos && D.photos.reste > 0 && D.photos.reste < avant;) {
        avant = D.photos.reste;
        await (st.nv && st.lit[cleBesoin()]);   // le calcul demandé passe avant les photos
        D.photos = await get('/dashboard/achats/photos', { recettes: 1 });
        if (ici()) { rendreEnPlace(); }
      }
    } catch (e) { /* les photos déjà trouvées restent */ }
    if (st.suitePhotos === D) { st.suitePhotos = null; }
  }
  const cleBesoinDe = (date, tenir) => { const n = st.nv; return 'besoin|' + [n.f, date, tenir, n.ventes, n.demande || 0].join('|'); };
  const cleBesoin = () => cleBesoinDe(st.nv.date, st.nv.tenir);
  const prmBesoin = (date, tenir) => { const n = st.nv; return Object.assign({ fournisseur: n.f, ventes: n.ventes }, date ? { livraison: date } : {}, tenir ? { tenir } : {}, n.demande ? { demande: n.demande } : {}); };
  /** Les livraisons suivantes, calculées d'avance, une à la fois : TF Buddy est lent, et changer de date ne doit pas faire attendre. Un échec ne se dit pas : la date se lira si on la choisit. */
  async function nvAvance() {
    if (st.enAvance) { return; }
    st.enAvance = true;
    try {
      for (;;) {
        const n = st.nv, D = n && st.onglet === 'nouvelle' && !n.demande ? st.D[cleBesoin()] : null;
        if (!D || !D.ok || !st.el || !st.el.isConnected) { break; }
        // La livraison proposée d'office est aussi celle de son jour : y revenir ne relit rien.
        if (!n.date && !n.tenir) { st.D[cleBesoinDe(D.parametres.livraison, '')] = D; }
        const date = (D.calendrier || []).slice(0, NV_AVANCE + 1).find(d => { const k = cleBesoinDe(d, ''); return !st.D[k] && !st.lit[k] && !st.err[k]; });
        if (!date) { break; }
        const cle = cleBesoinDe(date, ''), avant = st.D, p = st.avance[cle] = get('/dashboard/achats/besoin', prmBesoin(date, ''));
        try {
          const d = await p;
          if (!d.ok) { break; }
          // Une commande passée ou une relecture entre-temps : ce calcul ne vaut plus.
          if (st.avance[cle] === p && st.D === avant) { st.D[cle] = d; }
        } finally { if (st.avance[cle] === p) { delete st.avance[cle]; } }
      }
    } catch (e) { /* la date se lira si on la choisit */ }
    st.enAvance = false;
  }
  /** Efface les besoins lus, et ceux en cours de calcul. */
  const nvPurge = () => { st.avance = {}; Object.keys(st.D).filter(k => k.startsWith('besoin|')).forEach(k => delete st.D[k]); };
  /** Les secondes passées à calculer, dites dès la troisième. */
  const nvSecondes = () => { const s = st.chrono ? Math.floor((Date.now() - st.chrono) / 1000) : 0; return s >= 3 ? ' ' + s + ' s' : ''; };
  function nvChrono() {
    st.chrono = Date.now(); clearInterval(st.tic);
    st.tic = setInterval(() => {
      if (!st.nv || !st.lit[cleBesoin()]) { clearInterval(st.tic); return; }
      const e = st.el && st.el.querySelector('[data-chrono]'); if (e) { e.textContent = nvSecondes(); }
    }, 1000);
  }
  const cleConso = () => 'conso|' + st.nv.f;

  /** Ce que l'onglet ouvert doit lire. */
  function charger(force) {
    const o = st.onglet;
    if (st.page === 'hors') { return R.hors(force); }
    if (o === 'matieres') { return R.matieres(force); }
    if (o === 'tarifs') {
      // Un changement de prix ouvert depuis sa notification : les tarifs de son fournisseur, une fois.
      return Promise.all([R.matieres(force), st.lot ? R.lot(st.lot, force) : null]).then(() => {
        const Lt = st.lot ? st.D['lot|' + st.lot] : null;
        if (Lt && Lt.ok && Lt.lot.idFournisseur && st.lotF !== st.lot) { st.lotF = st.lot; st.tarF = Lt.lot.idFournisseur; st.tarVue = null; }
        choisirTarF(); if (st.tarF) { return R.tarifs(st.tarF, force); }
      });
    }
    if (o === 'fournisseurs') { return R.fournisseurs(force); }
    if (o === 'cours') { return Promise.all([R.commandes(force).then(() => lireSuivi(force)), st.rec ? R.commande(st.rec.id, force) : null]); }
    if (o === 'recues' || o === 'demandes') { return Promise.all([R.commandes(force), st.detail && o === 'recues' ? lireRecue(force) : null]); }
    if (o === 'nouvelle') { nvInit(); R.photos(force); return R.matieres(force).then(() => { nvFournisseurParDefaut(); return R.besoin(force); }); }
    if (o === 'stock' || o === 'inventaire') { return R.stock(force); }
    if (o === 'historique') { return Promise.all([R.inventaires(force), st.hist ? R.inventaire(st.hist, force) : null]); }
    return Promise.resolve();
  }
  /** Ce que lit le panneau d'une commande en cours : ses articles, et le suivi d'un fournisseur intégré. Une complémentaire a tout dans la liste. */
  function lireSuivi(force) {
    const o = st.suivi ? enCours().find(x => x.ref === st.suivi) : null;
    return !o || o.k ? null : Promise.all([o.x.integre ? R.execution(o.x.id, force) : null, st.rec && st.rec.id === o.x.id ? null : R.commande(o.x.id, force)]);
  }
  const lireRecue = force => Promise.all([R.livree(st.detail, force), R.rc(force)]);
  /** Le rail : les commandes attendues aujourd'hui ou avant (à réceptionner), les minimums à corriger. */
  function compter() {
    if (!st.onCompte) { return; }
    const C = st.D.commandes, S = st.D.stock, n = {};
    if (C && C.ok) { n.cmdfour = C.enCours.filter(o => o.attendue && o.attendue <= AUJ()).length; }
    if (S && S.ok) { n.stock = S.compte.faux; }
    if (Object.keys(n).length) { st.onCompte(n); }
  }
  /** Une écriture : le message, puis ce qu'il faut relire. `apres` : ce qu'il faut faire si TF Buddy accepte. */
  function ecrire(action, corps, texte, apres) {
    st.busy = true; st.msg = null; if (st.mo) { st.mo.busy = true; st.mo.err = null; } rendre();
    return post(action, corps).then(d => {
      // Le message après ce qu'il faut faire : changer d'onglet efface le message d'avant.
      st.mo = null;
      if (apres) { apres(d); }
      const t = typeof texte === 'function' ? texte(d) : texte;
      st.msg = t && typeof t === 'object' ? t : { texte: t };
    }).catch(e => {
      // Sans réponse  : l'écriture a pu passer. Rien ne se renvoie d'ici ; l'écran relit.
      if (!e.corps || e.corps.incertain) {
        st.mo = null; st.rec = null; st.nv = null; st.hp = null;
        st.msg = { err: e.corps && e.corps.error ? e.corps.error : 'Pas de réponse : issue incertaine, relisez avant de recommencer.', incertain: true };
        st.D = {}; charger(true); return;
      }
      if (st.mo) { st.mo.busy = false; st.mo.err = e.message; st.mo.corps = e.corps || null; } else { st.msg = { err: e.message, corps: e.corps || null }; }
      if (e.corps && e.corps.relire) { st.D = {}; charger(true); }
    }).finally(() => { st.busy = false; rendre(); });
  }
  // Les documents s'ouvrent dans l'aperçu commun (doc.js) : composés au gabarit des documents, l'original TF Buddy à côté.
  const pdf = (type, id, doc) => window.DashDoc.ouvrir({ url: st.api + '/dashboard/achats/document?' + new URLSearchParams(Object.assign({ shop: st.shop, type, id }, doc ? { doc } : {})).toString(), entetes: tfb,
    titre: { commande: 'Bon de commande', demande: 'Demande d’achat', inventaire: 'Inventaire', tarif: 'Tarif fournisseur', complement: 'Commande complémentaire', fournisseur: 'Document du fournisseur' }[type] || 'Document', err: m => { st.msg = { err: m }; rendre(); } });

  /* ── Les morceaux de page ───────────────────────────────────────────────────────────────────────────────────── */
  const carte = (h, cls) => `<section class="card table-card ach-carte${cls ? ' ' + cls : ''}"><div class="table-scroll">${h}</div></section>`;
  const resume = h => `<p class="ach-res">${h}</p>`;
  const attente = t => C.attente(t, 'ach-vide');
  const stepper = (act, id, n, max, min) => `<span class="ach-qte"><button type="button" data-act="${act}" data-id="${esc(id)}" data-v="-1" aria-label="Un de moins"${n <= (min || 0) ? ' disabled' : ''}>−</button><input type="number" min="0"${max != null ? ' max="' + max + '"' : ''} step="1" value="${n}" data-champ="${act}" data-id="${esc(id)}" aria-label="Quantité"><button type="button" data-act="${act}" data-id="${esc(id)}" data-v="1" aria-label="Un de plus"${max != null && n >= max ? ' disabled' : ''}>+</button></span>`;
  /** Une variation en texte : la hausse en bordeaux, la baisse en vert. */
  // Une variation de prix en %, comptée au serveur au prix à l'unité (achVariation : un colis qui change de taille n'est
  const varPct = v => { if (v == null) { return ''; } const z = Math.abs(v) < 0.05; return `<span class="${z ? 'ach-faible' : v > 0 ? 'ach-ko' : 'ach-ok'}">${z ? '' : v > 0 ? '+' : '−'} ${nf(z ? 0 : Math.abs(v), 1)} %</span>`; };
  const ecartTxt = (e, zero) => e === 0 ? `<span class="ach-ok ach-coche" role="img" aria-label="sans écart">${SVG(ICO.ok)}</span>` : `<span class="${e < 0 ? (zero ? 'ach-ko' : 'ach-att') : 'ach-bleu'}">${e > 0 ? '+' : '−'} ${fQ(Math.abs(e))}</span>`;
  const magasinConnecte = C.connecte;
  function message() {
    if (!st.msg) { return ''; }
    return `<div class="ach-msg ${st.msg.err ? 'ach-ko' : st.msg.att ? 'ach-att' : 'ach-ok'}">${esc(st.msg.err || st.msg.texte)}${st.msg.corps && st.msg.corps.refus ? C.LIEN : ''}${st.msg.ecarts ? `<button type="button" class="btn btn--primary btn--sm" data-act="ecarts" data-id="${st.msg.livree}">${st.msg.ecarts > 1 ? 'Voir les ' + st.msg.ecarts + ' écarts' : 'Voir l’écart'}</button>` : ''}</div>`;
  }
  /** TF Buddy ne donne pas ce qu'il faut : pourquoi, et la connexion du compte du magasin si c'est elle qui manque. */
  function refus(D, err, quoi) {
    const texte = err || (D && (D.texte || D.motif)) || ('TF Buddy ne donne pas ' + quoi + '.');
    return C.refus(texte, false, '', 'ach');
  }
  /** La donnée d'une clé, ou ce qu'il faut montrer à sa place (lecture, refus). */
  function pret(cle, quoi) {
    const D = st.D[cle];
    if (!D && !st.err[cle]) { return [null, attente('Lecture ' + quoi + ' dans TF Buddy…')]; }
    if (!D || !D.ok) { return [null, refus(D, st.err[cle], quoi)]; }
    return [D, null];
  }
  const sansMagasin = quoi => magasinConnecte() ? '' : `<p class="ach-aide ach-att">Pour ${quoi}, reconnectez-vous : TF Buddy l’inscrit au nom de la personne connectée. <button type="button" class="linklike" data-act="tfb-connecter">se connecter</button></p>`;
  function tete(outils) {
    const L = ONGLETS[st.page];
    const tabs = st.page === 'hors' || (st.tel && st.page === 'stock') ? '' : `<nav class="page-tabs ach-tabs" aria-label="Onglets">${L.filter(([k]) => k !== 'nouvelle' || st.onglet === k).map(([k, l]) => `<button type="button" class="page-tabs__tab${k === st.onglet ? ' is-on' : ''}" data-act="onglet" data-v="${k}">${l}</button>`).join('')}${st.page === 'matieres' ? '<button type="button" class="page-tabs__tab sd-soon" disabled>Appels d’offres <small>en construction</small></button>' : ''}</nav>`;
    return tabs || outils ? `<div class="ach-tete">${tabs || '<span class="ach-sp"></span>'}${outils ? `<div class="ach-outils">${outils}</div>` : ''}</div>` : '';
  }
  const recherche = ph => `<input class="input ach-q" type="search" id="ach-q" placeholder="${esc(ph)}" value="${esc(st.q)}" aria-label="${esc(ph)}">`;
  const trouve = (...v) => { const q = norm(st.q); return !q || v.some(x => norm(x).includes(q)); };
  /** Des lignes rangées par catégorie : les catégories se plient ; une recherche les ouvre toutes. */
  function parCategorie(L, cols, ligne, ouvertes) {
    const par = {}; L.forEach(x => { (par[x.cat] = par[x.cat] || []).push(x); });
    const cats = Object.keys(par).sort((a, b) => (a === 'Sans catégorie') - (b === 'Sans catégorie') || par[b].length - par[a].length || a.localeCompare(b));
    const ouv = c => st.q ? true : Object.prototype.hasOwnProperty.call(st.ouv, st.onglet + '|' + c) ? st.ouv[st.onglet + '|' + c] : cats.indexOf(c) < ouvertes;
    return cats.map(c => {
      const o = ouv(c), n = st.plus[st.onglet + '|' + c] || PAS, vus = par[c].slice(0, n);
      return `<tr class="ach-gr${o ? '' : ' ferme'}" data-act="cat" data-v="${esc(c)}"><td colspan="${cols}">${o ? '▾' : '▸'} ${esc(c)} <span>${par[c].length}</span></td></tr>`
        + (o ? vus.map(ligne).join('') + (par[c].length > n ? `<tr><td colspan="${cols}" class="ach-plus"><button type="button" class="linklike" data-act="plus" data-v="${esc(c)}">${par[c].length - n} de plus</button></td></tr>` : '') : '');
    }).join('');
  }

  /* ── Matières ───────────────────────────────────────────────────────────────────────────────────────────────── */
  const etatTxt = { ok: 'ach-ok', sous: 'ach-att', zero: 'ach-ko', negatif: 'ach-ko', faux: 'ach-ko' };
  const ETAT_MOT = { sous: 'sous le minimum', zero: 'à zéro', negatif: 'négatif', faux: 'minimum à corriger' };
  function pageMatieres() {
    const [D, x] = pret('matieres', 'des matières');
    const selSrc = `<select class="input ach-sel" data-champ="src" aria-label="Source"><option value="">Toutes les sources</option>${[['centrale', 'Centrale'], ['libre', 'Libre']].map(([k, l]) => `<option value="${k}"${st.src === k ? ' selected' : ''}>${l}</option>`).join('')}</select>`;
    const outils = recherche('Matière, n° ou SKU') + selFour(D ? D.fournisseurs : [], 'four', st.four, 'Tous les fournisseurs') + selSrc;
    if (!D) { return tete(outils) + x; }
    const L = D.matieres.filter(m => (!st.four || String(m.idFournisseur) === st.four) && (!st.src || m.source === st.src) && trouve(m.nom, m.sku, m.fournisseur, String(m.id)));
    const ligne = m => {
      const r = m.recettes || [], ouvre = st.recettes === m.id, A = m.allergenes || [];
      return `<tr><td>${esc(m.nom)}<span class="sub">n° ${m.id}${m.sku ? ' · SKU ' + esc(m.sku) : ''}</span>${A.length ? `<span class="sub">allergènes : ${A.map(esc).join(', ')}</span>` : ''}</td><td>${esc(m.fournisseur || '—')}</td><td>${m.source}</td><td>${esc(m.unite)}</td>
        <td class="num">${m.prix == null ? '—' : fE(m.prix, 4)}</td><td class="num">${m.stock == null ? '<span class="ach-faible">—</span>' : fQ(m.stock) + (ETAT_MOT[m.etat] ? `<span class="sub ${etatTxt[m.etat]}">${ETAT_MOT[m.etat]}</span>` : '')}</td>
        <td>${r.length ? `<button type="button" class="linklike" data-act="recettes" data-id="${m.id}">${r.length} ${pl(r.length, 'recette', 'recettes')}</button>` : '<span class="ach-faible">aucune recette</span>'}</td></tr>`
        + (ouvre ? `<tr class="ach-det"><td colspan="7">${r.map(esc).join(' · ')}</td></tr>` : '');
    };
    return tete(outils) + (D.stockLu ? '' : resume('<span class="ach-att">Le stock ne se lit pas.</span>'))
      + (L.length ? carte(`<table><thead><tr><th>Matière</th><th>Fournisseur</th><th>Source</th><th>Unité</th><th class="num">Prix unitaire HT</th><th class="num">En stock</th><th></th></tr></thead><tbody>${parCategorie(L, 7, ligne, 2)}</tbody></table>`) : attente('Aucune matière ne correspond.'));
  }
  function selFour(F, champ, val, tous) {
    return `<select class="input ach-sel" data-champ="${champ}" aria-label="Fournisseur">${tous ? `<option value="">${esc(tous)}</option>` : ''}${(F || []).map(f => `<option value="${f.id}"${String(f.id) === String(val) ? ' selected' : ''}>${esc(f.nom)}</option>`).join('')}</select>`;
  }
  /** Le fournisseur des tarifs : celui qui livre le plus de matières du magasin. */
  function choisirTarF() {
    const D = st.D.matieres;
    if (st.tarF || !D || !D.ok) { return; }
    const n = {}; D.matieres.forEach(m => { if (m.idFournisseur) { n[m.idFournisseur] = (n[m.idFournisseur] || 0) + 1; } });
    const f = Object.keys(n).sort((a, b) => n[b] - n[a])[0] || (D.fournisseurs[0] && D.fournisseurs[0].id);
    st.tarF = f ? +f : 0;
  }
  function pageTarifs() {
    const M = st.D.matieres;
    const outils = recherche('Rechercher une matière ou un SKU') + selFour(M && M.ok ? M.fournisseurs : [], 'tarF', st.tarF, '');
    if (!st.tarF) { const [, x] = pret('matieres', 'des fournisseurs'); return tete(outils) + blocLot() + (x || attente('Aucun fournisseur.')); }
    const [D, x] = pret('tarifs|' + st.tarF, 'des tarifs');
    if (!D) { return tete(outils) + blocLot() + x; }
    const vue = st.tarVue || (D.avenir ? 'avenir' : 'tout');
    const L = D.produits.filter(p => (vue === 'tout' || p.avenir.length) && trouve(p.nom, p.sku));
    const ligne = p => {
      const a = p.avenir[0], o = st.evo === p.id, un = esc(p.unite || 'unité');
      // Le prix à l'unité (l'emballage divisé par sa taille, celle du prix en vigueur) et la variation d'avant, à l'unité, sous le prix.
      const u = p.actuel && p.actuel.unitaire != null ? fE(p.actuel.unitaire, 4) + ' / ' + un : '';
      const sous = [u, p.precedent && p.actuel ? varPct(p.variation) : ''].filter(Boolean).join(' · ');
      return `<tr><td>${esc(p.nom)}<span class="sub">SKU ${esc(p.sku)}</span></td><td>${p.colis ? fQ(p.colis) + ' ' + esc(p.unite) : '—'}${p.tva != null ? `<span class="sub">TVA ${nf(p.tva, p.tva % 1 ? 1 : 0)} %</span>` : ''}</td>
        <td class="num">${p.actuel ? fE(p.actuel.prix, 2) : '<span class="ach-faible">pas encore de prix</span>'}${sous ? `<span class="sub">${sous}</span>` : ''}</td><td>${p.actuel ? fDA(p.actuel.le) : '—'}</td>
        <td>${a ? `${varPct(p.variationAvenir)} le ${fDA(a.le)} : ${fE(a.prix, 2)}${a.colis != null && a.colis !== p.colis ? `<span class="sub">colis de ${fQ(a.colis)} ${un}</span>` : ''}${p.avenir.length > 1 ? `<span class="sub">puis ${p.avenir.length - 1} autre${p.avenir.length > 2 ? 's' : ''}</span>` : ''}` : '<span class="ach-faible">—</span>'}</td>
        <td>${p.histoire.length > 1 ? `<button type="button" class="linklike" data-act="evo" data-id="${esc(p.id)}">${o ? 'replier' : 'évolution'}</button>` : ''}</td></tr>`
        // L'historique : chaque prix avec la taille de son colis et son prix à l'unité, la variation comptée à l'unité.
        + (o ? `<tr class="ach-det"><td colspan="6"><table class="ach-mini"><thead><tr><th>Depuis le</th><th class="num">Emballage</th><th class="num">Prix HT de l’emballage</th><th class="num">Prix à l’unité</th><th class="num">Variation</th></tr></thead><tbody>${p.histoire.map((e, i) => `<tr><td>${fDA(e.le)}${e.le > AUJ() ? ' <span class="ach-att">à venir</span>' : ''}</td><td class="num">${e.colis != null ? fQ(e.colis) + ' ' + un : '—'}</td><td class="num">${fE(e.prix, 2)}</td><td class="num">${e.unitaire != null ? fE(e.unitaire, 4) + ' / ' + un : '—'}</td><td class="num">${i ? varPct(e.variation) : ''}</td></tr>`).join('')}</tbody></table></td></tr>` : '');
    };
    const seg = `<div class="seg ach-seg"><button type="button" class="${vue === 'avenir' ? 'is-on' : ''}" data-act="tarVue" data-v="avenir">À venir ${D.avenir}</button><button type="button" class="${vue === 'tout' ? 'is-on' : ''}" data-act="tarVue" data-v="tout">Tout ${D.produits.length}</button></div>`;
    return tete(seg + outils) + blocLot() + resume(`<button type="button" class="linklike" data-act="pdf" data-type="tarif" data-id="${st.tarF}">tarif PDF</button>`)
      + (L.length ? carte(`<table><thead><tr><th>Produit</th><th>Emballage</th><th class="num">Prix HT</th><th>Depuis</th><th>À venir</th><th></th></tr></thead><tbody>${L.map(ligne).join('')}</tbody></table>`) : attente(vue === 'avenir' ? 'Aucun changement à venir chez ce fournisseur.' : 'Aucun produit ne correspond.'));
  }
  /** Le changement de prix annoncé par une notification (le lot de TF Buddy) : chaque produit, l'ancien et le nouveau prix. */
  function blocLot() {
    if (!st.lot) { return ''; }
    const [D, x] = pret('lot|' + st.lot, 'du changement de prix');
    const fermer = '<button type="button" class="linklike" data-act="lot-fermer">fermer</button>';
    if (!D) { return `<section class="card ach-lot"><div class="ach-lot-tete"><div class="ach-lab">Changement de prix</div><span class="ach-sp"></span>${fermer}</div>${x}</section>`; }
    const L = D.lot, n = L.lignes.length;
    const pct = v => v == null ? '<span class="ach-faible">—</span>' : `<span class="${v > 0 ? 'ach-ko' : v < 0 ? 'ach-ok' : 'ach-faible'}">${v > 0 ? '+' : v < 0 ? '−' : ''} ${nf(Math.abs(v), 1)} %</span>`;
    const periode = L.du && L.au && L.du !== L.au ? `annoncés du ${fDA(L.du)} au ${fDA(L.au)}` : L.du ? `annoncés le ${fDA(L.du)}` : 'annoncés';
    return `<section class="card ach-lot"><div class="ach-lot-tete"><div class="ach-lab">Changement de prix · ${esc(nomFour(L.idFournisseur))}</div><span class="ach-sp"></span>${fermer}</div>
      <p class="ach-aide">${n} ${pl(n, 'produit', 'produits')}${L.hausses ? `, dont <span class="ach-ko">${L.hausses} ${pl(L.hausses, 'hausse', 'hausses')}</span>` : ''}${L.baisses ? `${L.hausses ? ' et' : ', dont'} <span class="ach-ok">${L.baisses} ${pl(L.baisses, 'baisse', 'baisses')}</span>` : ''}, ${periode}. Les prix sont ceux de l’emballage, hors TVA.</p>
      ${n ? `<div class="table-scroll"><table class="ach-mini"><thead><tr><th>Produit</th><th>Matière</th><th>Emballage</th><th class="num">Ancien HT</th><th class="num">Nouveau HT</th><th class="num">Variation</th><th>Dès le</th></tr></thead><tbody>${L.lignes.map(l => `<tr><td>${esc(l.produit || '—')}${l.sku ? `<span class="sub">SKU ${esc(l.sku)}</span>` : ''}</td><td>${l.matiere ? esc(l.matiere) : '<span class="ach-faible">aucune matière</span>'}</td><td>${l.colis ? fQ(l.colis) + ' ' + esc(l.unite) : '—'}</td>
        <td class="num">${l.ancien == null ? '<span class="ach-faible">nouveau</span>' : fE(l.ancien)}</td><td class="num">${fE(l.nouveau)}</td><td class="num">${pct(l.variation)}</td><td>${fDA(l.des)}</td></tr>`).join('')}</tbody></table></div>` : ''}
      <div class="ach-acts">${L.statut === 'read' ? `<span class="ach-faible">Pris connaissance${L.luLe ? ' le ' + fDA(L.luLe) + (fH(L.luLe) ? ' à ' + fH(L.luLe) : '') : ''}.</span>` : `<button type="button" class="btn btn--primary btn--sm${st.busy ? ' is-busy' : ''}" data-act="lot-lu"${st.busy ? ' disabled' : ''}>J’ai pris connaissance</button>${sansMagasin('prendre connaissance d’un changement de prix')}`}</div></section>`;
  }
  const joursTxt = J => J && J.length ? J.map(j => JISO[j]).join(' · ') : 'tous les jours';
  /** Les frais de port, tranche par tranche (`delivery-terms` : de, jusqu'à, frais) ; au-delà de la dernière : offerts. */
  const fraisTxt = c => {
    if (!c || !c.paliers || !c.paliers.length) { return '—'; }
    const T = c.paliers.map(p => (p.des && p.jusque != null ? fE(p.des, 0) + ' à ' + fE(p.jusque, 0) : p.jusque != null ? 'moins de ' + fE(p.jusque, 0) : p.des ? 'dès ' + fE(p.des, 0) : 'toujours') + ' : ' + (p.frais ? fE(p.frais, 2) : 'offerts'));
    const der = c.paliers[c.paliers.length - 1];
    return T.join(' · ') + (der.jusque != null ? ' · dès ' + fE(der.jusque, 0) + ' : offerts' : '');
  };
  function pageFournisseurs() {
    const [D, x] = pret('fournisseurs', 'des fournisseurs');
    if (!D) { return tete('') + x; }
    const ligne = f => {
      const c = f.conditions;
      return `<tr><td>${esc(f.nom)}${f.adresse ? `<span class="sub">${esc(f.adresse)}</span>` : ''}</td><td>${f.source}</td><td class="num">${f.matieres}</td>
        <td>${c ? esc(joursTxt(c.jours)) + (c.delai ? `<span class="sub">commande ${c.delai} h avant</span>` : '') : '<span class="ach-faible">—</span>'}</td>
        <td class="num">${c && c.minimum ? fE(c.minimum, 0) : '—'}</td><td>${esc(fraisTxt(c))}</td>
        <td>${f.contacts.length ? f.contacts.map(k => esc(k.nom || k.email)).join(', ') : f.source === 'libre' && !f.email ? '<span class="ach-ko">aucun contact</span>' : esc(f.email || '—')}<span class="sub"><button type="button" class="linklike" data-act="contacts" data-id="${f.id}">${f.contacts.length ? 'gérer les contacts' : '+ ajouter un contact'}</button></span></td>
        <td class="ach-act"><button type="button" class="linklike" data-act="pdf" data-type="tarif" data-id="${f.id}">tarif PDF</button></td></tr>`;
    };
    return tete('') + resume(`Les fournisseurs du magasin, leurs jours de livraison et leurs conditions. Un fournisseur libre reçoit la commande par e-mail : il lui faut un contact (nom, téléphone, e-mail).${D.conditionsLues ? '' : ' <span class="ach-att">Les conditions ne se lisent qu’avec le compte du magasin.</span>'}`)
      + carte(`<table><thead><tr><th>Fournisseur</th><th>Source</th><th class="num">Matières</th><th>Livraison</th><th class="num">Minimum</th><th>Frais de port</th><th>Contacts</th><th></th></tr></thead><tbody>${D.fournisseurs.map(ligne).join('')}</tbody></table>`);
  }

  /* ── Commandes fournisseurs ─────────────────────────────────────────────────────────────────────────────────── */
  /** Ce qu'en dit le fournisseur : averti ou non, accepté, modifié, en route. */
  function chezFour(o) {
    if (o.statut === 'IN_TRANSIT') { return ['En route', 'ach-ok']; }
    if (!o.integre && !o.email) { return ['Pas encore averti', 'ach-ko']; }
    const p = PREP[o.prep] || (o.prep ? o.prep.toLowerCase().replace(/_/g, ' ') : (o.integre ? 'Transmise' : 'Envoyée par e-mail le ' + fD(o.email)));
    return [p + (o.change ? ', lignes modifiées' : ''), o.change || o.prep === 'REJECTED' ? 'ach-att' : 'ach-ok'];
  }
  /** Les jours entre la date attendue et aujourd'hui : positif, en retard. */
  const retard = s => s ? Math.round((new Date(AUJ() + 'T12:00:00') - new Date(s.slice(0, 10) + 'T12:00:00')) / 864e5) : null;
  const delai = n => n == null ? 'Sans date' : n > 0 ? 'En retard de ' + n + pl(n, ' jour', ' jours') : n === 0 ? 'Aujourd’hui' : n === -1 ? 'Demain' : 'Dans ' + -n + ' jours';
  /** Une longue référence de fournisseur (SUPP-…-20261228-876313) se reconnaît à sa fin ; le panneau la donne entière. */
  const courte = c => c && c.length > 20 ? c.slice(c.lastIndexOf('-') + 1) || c : c || '';
  /** Les commandes en cours et les complémentaires du fournisseur (`k`), dans une même liste. */
  function enCours() {
    const D = st.D.commandes;
    return !D || !D.ok ? [] : D.enCours.map(x => ({ ref: 'o' + x.id, x, j: retard(x.attendue), n: x.lignes }))
      .concat((D.complements || []).map(x => ({ ref: 'k' + x.id, k: true, x, j: retard(x.attendue), n: x.lignes.length })));
  }
  /** Les lignes que le fournisseur a changées, une fois son suivi lu. Sans quantité finale, il n'a pas encore répondu : rien n'est changé. */
  const changements = E => E ? E.changements.filter(c => (c.final != null && c.ecart) || c.raison) : [];
  /** La colonne « Suivi » : ce qui demande une action d'abord, sinon où en est la commande. */
  function etatCours(o) {
    if (o.k) { return [delai(o.j), o.j > 0 ? 'ach-ko' : '']; }
    const [t, c] = chezFour(o.x), X = st.D['execution|' + o.x.id], n = X && X.ok ? changements(X.execution).length : 0;
    if (!o.x.integre && !o.x.email) { return [t, c, o.j > 0 ? delai(o.j) : '']; }
    if (o.j > 0) { return [delai(o.j), 'ach-ko', t]; }
    return o.x.change && o.x.prep !== 'REJECTED' ? [n ? n + pl(n, ' article modifié', ' articles modifiés') : 'Articles modifiés', 'ach-att'] : [t, o.x.prep === 'REJECTED' ? 'ach-ko' : ''];
  }
  /** Une liste de commandes : toute la ligne ouvre le panneau, un second clic le ferme. `large` : panneau fermé. */
  function listeCmd(titre, cls, colDate, L, large, nb) {
    return `<section class="ach-grp"><h2${cls ? ` class="${cls}"` : ''}>${titre}</h2>` + carte(`<table class="ach-cmds"><thead><tr><th>Commande</th>${large ? '<th class="ach-c-le">Commandée le</th>' : ''}<th class="ach-c-date">${colDate}</th><th class="ach-c-suivi">Suivi</th>${large && nb ? '<th class="num ach-c-n">Articles</th>' : ''}<th class="num ach-c-val">Valeur HT</th><th class="ach-va"></th></tr></thead><tbody>${L.map(o => `<tr class="ach-clic${o.ouv ? ' is-on' : ''}" data-act="${o.act}" data-id="${o.ref}"><td><button type="button" class="ach-go" id="ach-l-${o.ref}" data-act="${o.act}" data-id="${o.ref}" aria-expanded="${o.ouv}"${o.ouv ? ' aria-controls="ach-pan"' : ''}>${esc(o.x.fournisseur || '—')}<span class="sub">${esc(courte(o.x.cle) || 'n° ' + o.x.id)}${o.k ? ' · complémentaire' : ''}</span></button></td>${large ? `<td class="ach-c-le">${fD(o.x.le)}</td>` : ''}<td>${o.date}</td><td class="${o.etat[1]}">${esc(o.etat[0])}${o.etat[2] ? `<span class="sub">${esc(o.etat[2])}</span>` : ''}</td>${large && nb ? `<td class="num ach-c-n">${o.n == null ? '—' : o.n}</td>` : ''}<td class="num">${o.valeur}</td><td class="ach-va">${SVG(ICO.va)}</td></tr>`).join('')}</tbody></table>`) + '</section>';
  }
  const duo = (liste, panneau) => `<div class="ach-duo"><div class="ach-duo-g${panneau ? ' is-ouvert' : ''}"><div class="ach-duo-l">${liste}</div>${panneau}</div></div>`;
  function pageCours() {
    if (st.rec) { return pageReception(); }
    const [D, x] = pret('commandes', 'des commandes');
    const outils = `<button type="button" class="btn btn--sm" data-act="libre">Livraison sans commande</button><button type="button" class="btn btn--primary btn--sm" data-act="onglet" data-v="nouvelle">Nouvelle commande</button>`;
    if (!D) { return tete(outils) + x; }
    const L = enCours(), o = L.find(l => l.ref === st.suivi), jour = l => l.x.attendue || '9999';
    L.forEach(l => Object.assign(l, { act: 'suivi', ouv: l === o, date: court(l.x.attendue), etat: etatCours(l), valeur: l.k && !l.x.valeur ? '—' : fE(l.x.valeur) }));
    const venir = L.filter(l => !(l.j > 0)).sort((a, b) => jour(a).localeCompare(jour(b))), tard = L.filter(l => l.j > 0).sort((a, b) => a.j - b.j), nb = L.some(l => l.n != null);
    return tete(outils)
      + (L.length ? duo((venir.length ? listeCmd('À venir · ' + venir.length, '', 'Livraison', venir, !o, nb) : '') + (tard.length ? listeCmd('En retard · ' + tard.length, 'ach-ko', 'Livraison', tard, !o, nb) : ''), o ? (o.k ? panneauComplement(o) : panneauCommande(o)) : '') : resume('Aucune commande en cours.'))
      + (D.complementsLus === false ? '<p class="ach-pied ach-faible">Les commandes complémentaires du fournisseur ne se lisent qu’avec le compte du magasin.</p>' : '');
  }

  /* ── Le panneau d'une commande, à côté de la liste ──────────────────────────────────────────────────────────── */
  /** `etapes` : [nom, quand, classe] ; classe : ach-fait, ach-la (en cours), ach-tard, ou rien (à venir). */
  function panneau(x, valeur, sousValeur, etapes, corps, actes) {
    return `<aside class="card ach-pan" id="ach-pan" tabindex="-1" aria-label="Suivi de la commande ${esc(courte(x.cle))}">
      <div class="ach-pan-t"><div><h2>${esc(x.fournisseur || '—')}</h2><span class="sub">${esc(x.cle || 'n° ' + x.id)}</span></div><div class="ach-pan-v">${valeur}<span class="sub">${sousValeur}</span></div><button type="button" class="btn btn--sm btn--icon" data-act="pan-fermer" aria-label="Fermer le suivi">${SVG(ICO.x)}</button></div>
      <ol class="ach-etapes">${etapes.map(e => `<li class="${e[2] || ''}">${e[0]}<span class="sub">${e[1] || '—'}</span></li>`).join('')}</ol>
      <div class="ach-pan-c">${corps}</div><div class="ach-pan-a">${actes}</div></aside>`;
  }
  /** Comme `pret`, à la taille du panneau. */
  function pretPan(cle, quoi) {
    const D = st.D[cle];
    if (D && D.ok) { return [D, '']; }
    if (!D && !st.err[cle]) { return [null, `<p class="ach-aide">Lecture ${quoi}…</p>`]; }
    return [null, `<p class="ach-aide ach-ko">${esc(st.err[cle] || D.texte || D.motif || 'TF Buddy ne donne pas ' + quoi + '.')} <button type="button" class="linklike" data-act="relire">relire</button></p>`];
  }
  const bloc = (titre, h, cls) => `<section class="ach-bloc"><h3${cls ? ` class="${cls}"` : ''}>${titre}</h3>${h}</section>`;
  const articles = L => L.map(l => `<div class="ach-art"><span>${esc(l.nom || (l.sku ? 'SKU ' + l.sku : 'Article sans nom'))}</span><span class="ach-gris">${l.qte == null ? '' : '× ' + fQ(l.qte)}</span></div>`).join('');
  const nbArticles = n => n + pl(n, ' article', ' articles');
  const bPdf = (type, id) => `<button type="button" class="btn" data-act="pdf" data-type="${type}" data-id="${id}">PDF</button>`;
  function panneauComplement(o) {
    const x = o.x, tard = o.j > 0;
    return panneau(x, o.valeur, 'HT', [['Commandée', fD(x.le), 'ach-fait'], [tard ? 'Livraison en retard' : 'Livraison attendue', court(x.attendue) + (o.j == null ? '' : ' · ' + delai(o.j).replace('En retard de ', '').toLowerCase()), tard ? 'ach-tard' : '']],
      x.lignes.length ? bloc(nbArticles(x.lignes.length), articles(x.lignes)) : '', bPdf('complement', x.id) + `<button type="button" class="btn" data-act="k-archiver" data-id="${x.id}">Archiver</button>`);
  }
  /** Où en est une commande, de la commande à la livraison. Un fournisseur sans suivi : l'e-mail seulement. */
  function etapesDe(o, E) {
    const x = o.x, S = (E && E.statut) || x.prep, liv = (E && E.livraison) || x.attendue, j = retard(liv);
    const cmd = ['Commandée', fD(x.le), 'ach-fait'], fin = [j > 0 ? 'En retard' : 'Livraison', court(liv), j > 0 ? 'ach-tard' : ''];
    if (!x.integre) { return [cmd, x.email ? ['E-mail envoyé', fD(x.email), 'ach-fait'] : ['E-mail', 'à envoyer', 'ach-tard'], fin]; }
    if (S === 'CANCELLED' || (E && E.annulee)) { return [cmd, ['Annulée', E ? fD(E.annulee) : '', 'ach-tard']]; }
    if (S === 'REJECTED' || (E && E.refusee)) { return [cmd, ['Refusée', E ? fD(E.refusee) : '', 'ach-tard']]; }
    const route = x.statut === 'IN_TRANSIT' || S === 'SHIPPED', prete = route || S === 'PREPARED' || S === 'FINALIZED', prep = S === 'IN_PREPARATION' || S === 'PREPARING';
    const ok = prete || prep || S === 'ACCEPTED' || S === 'CONFIRMED' || !!(E && E.acceptee);
    return [cmd, ['Acceptée', ok ? (E && fD(E.acceptee)) || 'oui' : 'en attente', ok ? 'ach-fait' : ''], ['Préparation', prete ? (E && fD(E.finalisee)) || 'prête' : prep ? 'en cours' : '', prete ? 'ach-fait' : prep ? 'ach-la' : ''],
      ['En route', route ? 'en cours' : '', route ? 'ach-la' : ''], fin];
  }
  function panneauCommande(o) {
    const x = o.x, [X, lecture] = x.integre ? pretPan('execution|' + x.id, 'du suivi chez le fournisseur') : [null, ''], E = X ? X.execution : null;
    const T = E ? E.totaux : {}, autre = T.final != null && T.commande != null && Math.abs(T.final - T.commande) > 0.004, ch = changements(E), tr = E && E.transport;
    const [D, attend] = pretPan('commande|' + x.id, 'des articles');
    const docs = !E ? [] : E.documents.map(d => `<button type="button" class="linklike" data-act="pdf" data-type="fournisseur" data-id="${x.id}" data-doc="${d.id}">${esc(d.nom || 'Document')}${d.numero ? ' ' + esc(d.numero) : ''}</button>`)
      .concat(E.cmr ? [`<button type="button" class="linklike" data-act="pdf" data-type="fournisseur" data-id="${x.id}" data-doc="cmr">CMR</button>${E.cmr.manque.length ? `<span class="ach-aide">il manque : ${E.cmr.manque.map(esc).join(', ')}</span>` : ''}`] : []);
    const quand = tr ? [tr.enlevement ? 'Enlèvement ' + court(tr.enlevement) : '', tr.livraison ? 'livraison ' + court(tr.livraison) : ''].filter(Boolean).join(' · ') : '', qui = tr ? [tr.transporteur, tr.chauffeur, tr.plaque].filter(Boolean).map(esc).join(' · ') : '';
    const corps = lecture + (E && E.motif ? `<p class="ach-ko">Motif : ${esc(E.motif)}</p>` : '')
      + (ch.length ? bloc('Modifié par le fournisseur', ch.map(c => `<div class="ach-art"><span>${esc(c.nom || (c.sku ? 'SKU ' + c.sku : 'Article sans nom'))}${c.raison ? `<span class="sub">${esc(c.raison)}</span>` : ''}</span><span class="${c.final === 0 ? 'ach-ko' : ''}">${fQ(c.final)}${c.ecart && c.final != null ? ' au lieu de ' + fQ(c.final - c.ecart) : ''}</span></div>`).join(''), 'ach-att') : '')
      + (quand || qui || docs.length || (tr && tr.consignes) ? bloc('Transport', `<div class="ach-art"><span>${quand || qui || 'Documents'}${quand && qui ? `<span class="sub">${qui}</span>` : ''}${tr && tr.consignes ? `<span class="sub">${esc(tr.consignes)}</span>` : ''}</span><span class="ach-docs">${docs.join('')}</span></div>`) : '')
      + (D ? bloc(nbArticles(D.lignes.length), articles(D.lignes.map(l => ({ nom: l.nom, sku: l.sku, qte: l.commande })))) : attend);
    const averti = x.integre || x.email;
    return panneau(x, fE(autre ? T.final : x.valeur), autre ? 'au lieu de ' + fE(T.commande) + ' HT' : 'HT', etapesDe(o, E), corps,
      bPdf('commande', x.id) + (x.integre ? `<button type="button" class="btn" data-act="archiver" data-id="${x.id}">Archiver</button>` : x.email ? `<button type="button" class="btn" data-act="email" data-id="${x.id}">Renvoyer l’e-mail</button>` : '')
      + (averti ? `<button type="button" class="btn btn--primary" data-act="receptionner" data-id="${x.id}">Réceptionner</button>` : `<button type="button" class="btn btn--primary" data-act="email" data-id="${x.id}">Envoyer l’e-mail</button>`));
  }
  function pageReception() {
    const r = st.rec, [D, x] = pret('commande|' + r.id, 'de la commande');
    const retour = `<button type="button" class="linklike ach-retour" data-act="rec-fermer">‹ En cours</button>`;
    if (!D) { return tete('') + `<div class="ach-barre">${retour}</div>` + x; }
    const o = D.commande;
    let tot = 0;
    const lignes = D.lignes.map(l => {
      const k = l.cle || 'm' + l.id, n = r.livres[k] != null ? r.livres[k] : Math.round(l.enRoute), e = n - Math.round(l.commande);
      const px = l.prixModifiable && r.prix[k] != null ? r.prix[k] : l.prixColis, v = n * (px || 0); tot += v;
      const prix = l.prixModifiable ? `<input class="ach-saisie" type="number" min="0" step="0.01" data-champ="prix" data-id="${esc(k)}" value="${px == null ? '' : px}" aria-label="Prix du colis : ${esc(l.nom)}">`
        : fE(px) + (l.prixGere != null ? '<span class="sub">prix du réseau</span>' : '');
      return `<tr><td>${esc(l.nom)}<span class="sub">SKU ${esc(l.sku)}${l.colis !== 1 ? ' · par ' + fQ(l.colis) + ' ' + esc(l.unite) : ''}</span></td><td class="num">${fQ(l.commande)}${l.enRoute !== l.commande ? `<span class="sub">${fQ(l.enRoute)} en route</span>` : ''}</td>
        <td class="num">${stepper('livre', k, n)}</td><td class="num">${ecartTxt(e, n === 0)}</td><td class="num">${prix}</td><td class="num">${fE(v)}</td></tr>`;
    }).join('');
    const nr = st.msg && st.msg.corps && st.msg.corps.nonRelies;
    return tete('') + `<div class="ach-barre">${retour}<b class="ach-titre2">Réception · ${esc(o.fournisseur)} · ${esc(o.cle)}</b><span class="ach-aide">commandée le ${fD(o.le)} · attendue le ${fD(o.attendue)}${o.integre && D.preparation && D.preparation.statut ? ' · chez le fournisseur : ' + esc(PREP[D.preparation.statut] || D.preparation.statut.toLowerCase()) : ''}</span><span class="ach-sp"></span>
        <label class="field">Livrée le <input type="datetime-local" data-champ="quand" value="${esc(r.quand)}" max="${maintenant()}"></label></div>`
      + (D.lignes.length ? carte(`<table><thead><tr><th>Matière</th><th class="num">Commandé</th><th class="num">Livré</th><th class="num">Écart</th><th class="num">Prix colis HT</th><th class="num">Total HT</th></tr></thead><tbody>${lignes}<tr class="ach-tot"><td colspan="5"><b>Valeur reçue</b></td><td class="num"><b>${fE(tot)}</b></td></tr></tbody></table>`) : attente('Rien n’est en route pour cette commande.'))
      + (nr ? `<div class="ach-msg ach-att">Produits de l’envoi sans matière au magasin : ${nr.map(esc).join(', ')}. Ils seront laissés de côté.</div>` : '')
      + sansMagasin('réceptionner')
      + `<div class="ach-fin"><span class="ach-aide">Les quantités livrées partent de ce que le fournisseur a expédié${D.lignes.some(l => l.prixModifiable) ? ' ; le prix du colis se corrige tant que le fournisseur n’a pas révisé l’envoi' : ''}. Les écarts se réclament juste après.</span><span class="ach-sp"></span><button type="button" class="btn btn--ghost" data-act="rec-fermer">Retour</button>
        <button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="rec-valider"${st.busy || !D.lignes.length ? ' disabled' : ''}>${nr ? 'Réceptionner sans ces produits' : 'Réceptionner la commande'}</button></div>`;
  }
  function pageRecues() {
    const [D, x] = pret('commandes', 'des commandes');
    const M = D && D.matieres ? D.matieres : [];
    const outils = (M.length ? `<select class="input ach-sel" data-champ="matF" aria-label="Matière"><option value="">Toutes les matières</option>${M.map(m => `<option value="${m.id}"${m.id === st.matF ? ' selected' : ''}>${esc(m.nom)}</option>`).join('')}</select>` : '') + recherche('Rechercher un fournisseur ou une commande');
    if (!D) { return tete(outils) + x; }
    const T = D.recues.filter(o => trouve(o.fournisseur, o.cle)), L = T.slice(0, st.nR), vu = T.find(o => o.id === st.detail);
    if (!L.length) { return tete(outils) + attente(st.q || st.matF ? 'Aucune commande ne correspond.' : 'Aucune commande reçue.'); }
    const mois = [];
    L.forEach(x => {
      const Dt = st.D['livree|' + x.id], lue = Dt && Dt.ok, n = lue ? Dt.lignes.filter(l => l.ecart).length : 0, m = (x.livree || x.le).slice(0, 7);
      if (!mois.length || mois[mois.length - 1].m !== m) { mois.push({ m, L: [] }); }
      // La liste de TF Buddy ne porte que la valeur estimée à la commande : la valeur reçue et les écarts viennent avec le détail.
      mois[mois.length - 1].L.push({ ref: x.id, x, act: 'detail', ouv: x === vu, n: lue ? Dt.lignes.length : x.lignes, date: fD(x.livree), etat: n ? [n + pl(n, ' écart', ' écarts'), 'ach-att'] : [lue ? 'Aucun écart' : 'Reçue', lue ? 'ach-ok' : ''],
        valeur: `${fE(lue ? Dt.valeur : x.valeur)}<span class="sub">${lue ? 'reçue' : 'estimée'}</span>` });
    });
    const nomMois = m => m ? window.DashTfb.maj(new Date(m + '-15T12:00:00').toLocaleDateString('fr-BE', { month: 'long', year: 'numeric' })) : 'Sans date';
    const suite = T.length > L.length ? `<p class="ach-pied"><button type="button" class="linklike" data-act="recues-plus">${nf(Math.min(100, T.length - L.length))} de plus (${nf(T.length - L.length)} restantes)</button></p>` : '';
    return tete(outils) + duo(mois.map(g => listeCmd(nomMois(g.m), '', 'Livrée le', g.L, !vu, mois.some(k => k.L.some(l => l.n != null)))).join('') + suite, vu ? panneauRecue(vu) : '');
  }
  /** Une ligne déjà réclamée pour cette livraison : elle n'est pas proposée une seconde fois. */
  const dejaReclamee = (o, l) => { const RC = st.D.rc; return !!(RC && RC.lignes && RC.lignes.some(r => r.commande === o.cle && r.idMatiere === l.id)); };
  /** Les lignes cochées : d'office ce qui manque et n'est pas encore réclamé ; le reste se coche à la main. */
  const lignePrise = (o, l, i) => st.pris[i] != null ? st.pris[i] : l.ecart < 0 && !dejaReclamee(o, l);
  function panneauRecue(o) {
    const [D, attend] = pretPan('livree|' + o.id, 'de la livraison'), etapes = [['Commandée', fD(o.le), 'ach-fait'], ['Livrée', fD(o.livree), 'ach-fait']];
    if (!D) { return panneau(o, fE(o.valeur), 'HT, estimée', etapes, attend, bPdf('commande', o.id)); }
    const n = D.lignes.filter(l => l.ecart).length, tous = st.tous || !n, pris = D.lignes.filter((l, i) => lignePrise(o, l, i)).length;
    const bascule = n && n < D.lignes.length ? `<button type="button" class="linklike" data-act="tous">${tous ? 'Voir les écarts' : 'Voir les ' + nbArticles(D.lignes.length)}</button>` : '';
    const lignes = D.lignes.map((l, i) => !tous && !l.ecart ? '' : `<label class="ach-art"><input type="checkbox" data-champ="pris" data-id="${i}"${lignePrise(o, l, i) ? ' checked' : ''}><span>${esc(l.nom || 'SKU ' + l.sku)}${dejaReclamee(o, l) ? '<span class="sub">déjà réclamé</span>' : ''}</span><span class="ach-gris">${fQ(l.livre)} sur ${fQ(l.commande)}</span><span class="ach-ec">${ecartTxt(l.ecart, l.livre === 0)}</span></label>`).join('');
    return panneau(o, fE(D.valeur), 'HT, reçue', etapes, bloc((tous ? nbArticles(D.lignes.length) + (n ? '' : ', aucun écart') : n + pl(n, ' écart', ' écarts')) + bascule, lignes),
      bPdf('commande', o.id) + `<button type="button" class="btn btn--primary" data-act="reclamer" data-id="${o.id}"${pris ? '' : ' disabled'}>${pris ? 'Réclamer ' + pris + pl(pris, ' ligne', ' lignes') : 'Réclamer'}</button>`);
  }
  function pageDemandes() {
    const [D, x] = pret('commandes', 'des demandes d’achat');
    const nV = D ? D.vieilles : 0;
    const outils = `<button type="button" class="btn btn--sm" data-act="cloturer-vieilles"${nV ? '' : ' disabled title="Aucune demande de plus d’un mois"'}>Clôturer celles de plus d’un mois${nV ? ' (' + nV + ')' : ''}</button>`;
    if (!D) { return tete(outils) + x; }
    if (!D.demandesLues) { return tete(outils) + refus({ refus: true, texte: 'Les demandes d’achat ne se lisent pas avec ce compte TF Buddy.' }, null, 'les demandes d’achat'); }
    const L = D.demandes;
    const ligne = d => `<tr><td>${fDA(d.le)}<span class="sub">${fH(d.le)}</span></td><td>${esc(d.par || '—')}</td><td>${d.jours} jours dès le ${fD(d.debut)}</td><td class="num">${d.ventes} %</td><td class="num">${d.lignes == null ? '—' : d.lignes}</td><td class="num">${fE(d.valeur, 0)}</td>
      <td class="ach-att">en attente</td><td class="ach-act"><button type="button" class="linklike" data-act="dem-commander" data-id="${d.id}">commander</button><button type="button" class="linklike" data-act="pdf" data-type="demande" data-id="${d.id}">PDF</button><button type="button" class="linklike" data-act="dem-cloturer" data-id="${d.id}">clôturer</button></td></tr>`;
    return tete(outils) + (L.length ? '' : resume('Aucune demande d’achat en attente.'))
      + (L.length ? carte(`<table><thead><tr><th>Faite le</th><th>Par</th><th>Période</th><th class="num">Ventes prévues</th><th class="num">Lignes</th><th class="num">Valeur</th><th>Statut</th><th></th></tr></thead><tbody>${L.map(ligne).join('')}</tbody></table>`) : '');
  }

  /* Nouvelle commande, sur une page (décision 1) : les réglages en haut, le besoin modifiable, le total et les boutons. */
  function nvInit() { if (!st.nv) { st.nv = { etape: 1, f: 0, ventes: 100, date: '', tenir: '', mode: 'calcul', reserve: 1, colis: {}, tout: false, saufCat: new Set(), demande: 0, cat: '', per: '', dis: '', ajout: false, cherche: '', vu: null }; } }
  function nvFournisseurParDefaut() {
    const n = st.nv, M = st.D.matieres;
    if (n.f || !M || !M.ok) { return; }
    choisirTarF(); n.f = st.tarF || 0;
  }
  /** Les pièces se comptent entières ; le reste (kg, l) au centième. */
  const enPieces = u => /^(pcs?|pi[eè]ces?|szt|st)\.?$/i.test(String(u || '').trim());
  const r2 = x => Math.round(x * 100) / 100, r1 = x => Math.round(x * 10) / 10;
  /**
   * Le calcul de chaque ligne, dans l'ordre des colonnes : ce qu'il faut (les ventes prévues et une réserve, ou le minimum
   * fixé dans Stock), les commandes clients, moins le stock et ce qui est en route. Chaque terme est arrondi avant la somme :
   * ce qui se lit s'additionne. Un stock négatif compte pour 0. Les quantités d'une demande d'achat restent les siennes.
   */
  function nvCalculer(D) {
    const n = st.nv, S = st.D[cleConso()], six = {};
    if (S && S.ok) { S.lignes.forEach(x => { six[x.id] = x; }); }
    D.lignes.forEach(l => {
      const p = enPieces(l.unite), min = n.mode === 'minimum', s = six[l.id];
      const parJour = s ? s.vendu / S.jours : (l.conso || 0) / D.parametres.jours, res = parJour * n.reserve;
      l.ecarte = min && l.faux;
      l.base = min ? (l.ecarte ? 0 : p ? r1(l.mini) : r2(l.mini)) : p ? r1(l.conso || 0) : r2(l.conso || 0);
      l.reserve = min ? 0 : p ? Math.ceil(res - 1e-6) : r2(res);
      l.total = r2(l.base + r2(l.clients) + l.reserve);
      l.manque = l.ecarte ? 0 : r2(Math.max(0, l.total - Math.max(0, r2(l.stock)) - r2(l.enRoute || 0)));
      if (!D.demande) { const k = Math.ceil(Math.round(l.manque / l.colis * 1e6) / 1e6); l.propose = l.plafond != null ? Math.min(l.plafond, k) : k; }
    });
  }
  /** Les colis d'une ligne : ce qu'on a choisi, sinon ce que TF Buddy propose. */
  const nvColis = l => st.nv.colis[l.id] != null ? st.nv.colis[l.id] : l.propose;
  /** Les lignes que montrent les filtres : catégorie, période de vente, disponibilité chez le fournisseur. */
  const nvVues = L => { const n = st.nv; return L.filter(l => (!n.cat || l.cat === n.cat) && (!n.per || (l.periodes || []).some(p => String(p.id) === n.per)) && (!n.dis || (l.dispos || []).some(p => cleDispo(p) === n.dis))); };
  /** Toutes les matières de la catégorie, ou seulement celles proposées : le réglage général, sauf pour les catégories changées à part. */
  const nvTout = k => st.nv.tout !== st.nv.saufCat.has(k);
  const nvBasculer = k => { const s = st.nv.saufCat; if (!s.delete(k)) { s.add(k); } };
  /* La liste ou les photos : le choix reste sur l'appareil, sous la clé de l'ancien écran (views/order/new_by_supplier.twig). */
  const CLE_VUE = 'tfbuddy.material-order.product-presentation';
  const photosMortes = new Set();   // les photos qui ne se chargent pas : l'icône à la place
  function nvVue() {
    if (!st.nvVue) { try { st.nvVue = localStorage.getItem(CLE_VUE) === 'cards' ? 'cards' : 'table'; } catch (e) { st.nvVue = 'table'; } }
    return st.nvVue;
  }
  const choixVue = () => `<div class="seg ach-vues" role="group" aria-label="Présentation">${[['table', 'Liste', ICO.liste], ['cards', 'Photos', ICO.image]]
    .map(([k, l, i]) => `<button type="button" class="${nvVue() === k ? 'is-on' : ''}" data-act="nv-vue" data-v="${k}" aria-pressed="${nvVue() === k}">${SVG(i)}${l}</button>`).join('')}</div>`;
  /** La photo du webshop, sinon celle de la matière. */
  const photoDe = l => [st.D.photos && st.D.photos.photos[l.id], l.photo].find(u => u && !photosMortes.has(u));
  /** Une matière en tuile : les mêmes chiffres et le même compteur que sa ligne. */
  function tuile(l) {
    const k = nvColis(l), u = l.unite ? ' ' + esc(l.unite) : '', ph = photoDe(l);
    return `<article class="ach-tuile${k ? '' : ' ach-tuile--zero'}" data-id="${l.id}"><div class="ach-tuile__photo">${ph ? `<img src="${esc(ph)}" alt="" loading="lazy" referrerpolicy="no-referrer">` : SVG(ICO.image)}</div>
      <div class="ach-tuile__txt"><h3>${esc(l.nom)}</h3><p>Stock <span class="${l.stock <= 0 ? 'ach-ko' : ''}">${fQ(l.stock)}${u}</span>${l.enRoute > 0 ? ` · en route ${fQ(l.enRoute)}` : ''} · ${l.ecarte ? '<span class="ach-ko">minimum à corriger</span>' : `Besoin ${fQ(l.total)}`}</p>
        ${l.clients > 0 ? `<p>Commandes clients ${fQ(l.clients)}${u}</p>` : ''}<p>${l.sansColis ? 'à l’unité' : 'par ' + fQ(l.colis)} · ${fE(l.prixColis)}</p>${l.plafond != null ? `<p>${l.plafond} ${pl(l.plafond, 'colis disponible', 'colis disponibles')}</p>` : ''}${l.actif === false ? '<p class="ach-att">le fournisseur ne le propose plus</p>' : ''}</div>
      <div class="ach-tuile__pied">${stepper('colis', l.id, k, l.plafond)}<span class="${k ? '' : 'ach-faible'}">${k ? fE(k * (l.prixColis || 0)) : '—'}</span></div></article>`;
  }
  /** Un titre de colonne avec son signe : le tableau se lit comme une addition. */
  const signe = (s, t, fort) => `<th class="num${fort ? ' ach-res-col' : ''}"><i>${s}</i>${t}</th>`;
  /* ── Nouvelle commande : quatre étapes ─────────────────────────────────────────────────────────────────────────
     Besoin, livraison, commande, validation. `st.nv.etape` dit laquelle se dessine ; seule la dernière envoie. */
  const NV_ETAPES = ['Besoin', 'Livraison', 'Commande', 'Valider'];
  const optJours = (L, v) => L.map(d => `<option value="${d}"${d === v ? ' selected' : ''}>${court(d)}</option>`).join('');
  /** Des quantités d'unités différentes ne s'additionnent pas : « 453 pièces · 12 kg ». */
  function nvQuantites(L) {
    const par = {};
    L.forEach(l => { const u = enPieces(l.unite) ? '' : l.unite || ''; par[u] = (par[u] || 0) + nvColis(l) * l.colis; });
    return Object.keys(par).sort().map(u => fQ(par[u]) + ' ' + (u ? esc(u) : pl(par[u], 'pièce', 'pièces'))).join(' · ');
  }
  /** Ce que comptent toutes les étapes : toutes les lignes choisies, même celles qu'un filtre cache. */
  function nvCompte(D) {
    const L = D.lignes.filter(l => nvColis(l) > 0), c = D.conditions, tot = L.reduce((t, l) => t + nvColis(l) * (l.prixColis || 0), 0), port = fraisPort(c, tot);
    return { L, tot, port, total: tot + (port || 0), colis: L.reduce((t, l) => t + nvColis(l), 0), manque: c.minimum && tot > 0 && tot < c.minimum ? c.minimum - tot : 0 };
  }
  /** Les quatre étapes en tuiles : la courante, celles qui sont faites (on y revient), les suivantes, fermées. */
  function nvEtapes(D, V) {
    const e = st.nv.etape, P = D && D.parametres;
    const sous = !V ? ['', '', '', ''] : [P.jours + pl(P.jours, ' jour', ' jours') + ' dès le ' + fD(P.debut), court(st.nv.date || P.livraison),
      V.colis + ' colis · ' + V.L.length + pl(V.L.length, ' référence', ' références'), fE(V.total) + ' HT'];
    return `<nav class="ach-nv-etapes" aria-label="Étapes">${NV_ETAPES.map((t, i) => `<button type="button" class="${i + 1 === e ? 'is-on' : i + 1 < e ? 'is-fait' : ''}" data-act="nv-etape" data-id="${i + 1}"${i + 1 === e ? ' aria-current="step"' : ''}${i + 1 > e || st.busy ? ' disabled' : ''}><span>${i + 1}. ${t}${i + 1 < e ? SVG(ICO.ok) : ''}</span><small>${sous[i] || '&nbsp;'}</small></button>`).join('')}</nav>`;
  }
  /** Le bas de chaque étape : revenir, ce que compte la commande, ce qui bloque, avancer. */
  function nvPied(V, lit, rate) {
    const attend = lit || rate;
    const e = st.nv.etape, c = V && V.colis;
    const bloc = attend || !V ? '' : !c ? 'Aucun colis choisi' : e > 2 && V.manque ? 'Minimum de commande non atteint : il manque ' + fE(V.manque) : '';
    const suite = e < 4 ? `<button type="button" class="btn btn--primary${lit ? ' is-busy' : ''}" data-act="nv-etape" data-id="${e + 1}"${c && !attend ? '' : ' disabled'}>${NV_ETAPES[e]}${SVG(ICO.va)}</button>`
      : `<button type="button" class="btn" data-act="nv-demande"${c && !attend && !st.busy ? '' : ' disabled'}>Enregistrer comme demande d’achat</button>
        <button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="nv-commander"${c && !attend && !st.busy && !V.manque ? '' : ' disabled'}>Passer la commande · ${V ? fE(V.total) : ''}</button>`;
    return `<div class="ach-nv-pied">${e > 1 ? `<button type="button" class="btn" data-act="nv-etape" data-id="${e - 1}"${st.busy ? ' disabled' : ''}>${SVG(ICO.retour)}${NV_ETAPES[e - 2]}</button>` : ''}
      <p class="ach-nv-somme" aria-live="polite">${rate ? '<span class="ach-ko">Quantités non calculées</span>' : lit ? '<span class="ach-faible">Calcul des quantités…<span data-chrono aria-hidden="true">' + nvSecondes() + '</span></span>' : V ? `<span>${c} colis</span>${c ? `<span>${nvQuantites(V.L)}</span>` : ''}<span>${fE(V.tot)} HT</span>` : ''}${bloc ? `<span class="ach-ko">${bloc}</span>` : ''}</p><div class="ach-nv-suite">${suite}</div></div>`;
  }
  /** Une période est-elle en cours ? `chaque` : elle revient tous les ans, seuls le jour et le mois comptent. */
  function enCoursLe(p, auj) {
    if (!p.chaque) { return (!p.du || p.du <= auj) && (!p.au || p.au >= auj) && !!(p.du || p.au); }
    if (!p.du || !p.au) { return false; }
    const [a, b, j] = [p.du, p.au, auj].map(x => x.slice(5));
    return a <= b ? j >= a && j <= b : j >= a || j <= b;
  }
  const duAu = p => (p.du && p.au ? fD(p.du) + ' au ' + fD(p.au) : p.du ? 'dès le ' + fD(p.du) : p.au ? 'jusqu’au ' + fD(p.au) : '') + (enCoursLe(p, AUJ()) ? ' · en cours' : '');
  const cleDispo = p => (p.du || '') + '_' + (p.au || '');
  /** Les filtres des étapes 1 et 3 : chacun ne se montre que s'il y a un choix à faire. */
  function nvFiltres(D) {
    const n = st.nv, per = {}, dis = {}, cats = [...new Set(D.lignes.map(l => l.cat))];
    D.lignes.forEach(l => { (l.periodes || []).forEach(p => { per[p.id] = p; }); (l.dispos || []).forEach(p => { dis[cleDispo(p)] = p; }); });
    if (!cats.includes(n.cat)) { n.cat = ''; }
    if (!per[n.per]) { n.per = ''; }
    if (!dis[n.dis]) { n.dis = ''; }
    const sel = (champ, val, titre, tous, O) => `<select class="input ach-sel" data-champ="${champ}" aria-label="${titre}"><option value="">${tous}</option>${O.map(([v, t]) => `<option value="${esc(v)}"${String(v) === String(val) ? ' selected' : ''}>${esc(t)}</option>`).join('')}</select>`;
    const nom = p => p.nom.replace(/^\p{Extended_Pictographic}\uFE0F?\s*/u, '');
    return (cats.length > 1 ? sel('nvCat', n.cat, 'Catégorie', 'Toutes les catégories', cats.map(k => [k, k])) : '')
      + (Object.keys(per).length ? sel('nvPer', n.per, 'Période de vente', 'Toutes les périodes', Object.values(per).sort((a, b) => nom(a).localeCompare(nom(b))).map(p => [p.id, [nom(p), duAu(p)].filter(Boolean).join(' · ')])) : '')
      + (Object.keys(dis).length ? sel('nvDis', n.dis, 'Disponibilité chez le fournisseur', 'Toutes les disponibilités', Object.keys(dis).sort().map(k => [k, duAu(dis[k])])) : '');
  }
  const nvFiltre = () => !!(st.nv.cat || st.nv.per || st.nv.dis);
  /** Le nom d'une matière, son SKU, et ce qu'il faut savoir : stock limité chez le fournisseur, produit qu'il ne propose plus. */
  const nvNom = l => { const s = [l.sku ? esc(l.sku) : '', l.plafond != null ? l.plafond + ' ' + pl(l.plafond, 'colis disponible', 'colis disponibles') : ''].filter(Boolean).join(' · ');
    return esc(l.nom) + (s ? `<span class="sub">${s}</span>` : '') + (l.actif === false ? '<span class="sub ach-att">le fournisseur ne le propose plus</span>' : ''); };
  /** Le prix du colis, et dessous celui de l'unité. */
  const nvPrix = l => { const u = l.prixColis != null && !l.sansColis && l.colis > 1 ? l.prixColis / l.colis : null;
    return fE(l.prixColis) + (u == null ? '' : `<span class="sub">${fE(u, u < 0.1 ? 4 : 2)} / ${enPieces(l.unite) ? 'pce' : esc(l.unite || 'unité')}</span>`); };
  const nvPieces = l => { const k = nvColis(l) * l.colis; return k ? fQ(k) + (enPieces(l.unite) ? '' : ` <span class="ach-u">${esc(l.unite)}</span>`) : '<span class="ach-faible">0</span>'; };
  const nvPliee = k => !st.nv.cat && Object.prototype.hasOwnProperty.call(st.ouv, st.onglet + '|' + k) && !st.ouv[st.onglet + '|' + k];
  /** Les lignes rangées par catégorie (elles arrivent dans cet ordre) ; une catégorie choisie n'a pas besoin de son titre. */
  const nvCorps = (G, cols, ligne, compte) => G.map(([k, M]) => (st.nv.cat ? '' : `<tr class="ach-gr${nvPliee(k) ? ' ferme' : ''}" data-act="cat" data-v="${esc(k)}"><td colspan="${cols}">${nvPliee(k) ? '▸' : '▾'} ${esc(k)} ${compte(k, M)}</td></tr>`) + (nvPliee(k) ? '' : M.map(ligne).join(''))).join('');
  const parCat = L => [...new Set(L.map(l => l.cat))].map(k => [k, L.filter(l => l.cat === k)]);
  const nvCases = (C, cls) => `<div class="ach-nv-cases">${C.map(([t, v, on]) => `<div class="ach-nv-case${on ? ' is-on' : ''}${cls ? ' ' + cls : ''}"><small>${t}${on ? `<span>${SVG(ICO.ok)}votre commande</span>` : ''}</small><b>${v}</b></div>`).join('')}</div>`;
  const nvTotaux = (D, V) => `<section class="ach-nv-total"><p><span>Livraison ${court(D.parametres.livraison)}</span><span>${V.colis} colis</span></p>
      <dl><dt>Sous-total HT</dt><dd>${fE(V.tot)}</dd>${V.port != null ? `<dt>Frais de port</dt><dd>${V.port ? fE(V.port) : 'offerts'}</dd>` : ''}<dt>Total HT</dt><dd>${fE(V.total)}</dd></dl>
      ${V.manque ? `<p class="ach-ko">Minimum de commande ${fE(D.conditions.minimum, 0)} : il manque ${fE(V.manque)}.</p>` : ''}</section>`;

  function pageNouvelle() {
    nvInit();
    const n = st.nv, M = st.D.matieres;
    if (!M || !M.ok) { const [, x] = pret('matieres', 'des fournisseurs'); return tete('') + x; }
    let [D, x] = n.f ? pret(cleBesoin(), 'du besoin') : [null, attente('Choisissez un fournisseur.')];
    // Une autre date choisie au calendrier : il reste à l'écran pendant que le besoin se relit.
    // TF Buddy n'a pas répondu, ou refuse : le calendrier reste aussi, avec la raison ; on relit, ou on choisit un autre jour.
    const reste = !D && n.etape === 2 && n.vu && n.vu.f === n.f, rate = reste && nvRate(), attend = reste && !rate;
    if (reste) { D = n.vu.D; }
    // La réserve vient des 6 dernières semaines : sans elles (illisibles), elle vient des ventes prévues.
    if (D && st.lit[cleConso()]) { D = null; x = attente('Lecture des 6 dernières semaines dans TF Buddy…'); }
    const dem = n.demande ? `<div class="ach-msg ach-att">Depuis la demande d’achat n° ${n.demande} : ses quantités pour ce fournisseur. <button type="button" class="linklike" data-act="nv-sans-demande">repartir du besoin</button></div>` : '';
    const haut = tete(n.etape === 1 ? choixVue() : '');
    if (!D) { return haut + nvEtapes(null, null) + (n.etape === 1 ? nvBarre(M.fournisseurs, null) + dem : '') + x + (n.etape > 1 ? nvPied(null, false) : ''); }
    nvCalculer(D);
    if (!reste) { n.vu = { f: n.f, D, date: n.date, tenir: n.tenir }; }
    const V = nvCompte(D);
    return haut + nvEtapes(D, V)
      + (n.etape === 1 ? nvBarre(M.fournisseurs, D) + dem + nvBesoin(D) : n.etape === 2 ? nvLivraison(D, V, reste) + (rate ? x : '') : n.etape === 3 ? nvCommande(D, V) : nvValider(D, V))
      + (n.etape === 4 ? sansMagasin('commander') : '') + nvPied(V, attend, rate);
  }
  /** Étape 1, ce qui décide du calcul : le fournisseur, ses livraisons, la réserve, les ventes. */
  function nvBarre(four, D) {
    const n = st.nv, P = D ? D.parametres : null;
    // Rien que les jours où le fournisseur livre ; les jours à couvrir s'en déduisent (d'aujourd'hui à la veille de la livraison suivante).
    return `<div class="ach-barre"><label class="field">Fournisseur ${selFour(four, 'nvF', n.f, four.length ? '' : 'Aucun fournisseur')}</label>
      <label class="field">Livraison <select class="input ach-sel" data-champ="nvDate"${D ? '' : ' disabled'}>${D ? optJours(D.dates, P.livraison) : ''}</select></label>
      ${D && D.demande ? `<span class="ach-aide">pour ${P.jours} ${pl(P.jours, 'jour', 'jours')} dès le ${fD(P.debut)}</span>` : `<label class="field">Tenir jusqu’à celle du <select class="input ach-sel" data-champ="nvTenir"${D ? '' : ' disabled'}>${D ? optJours(D.suites, P.tenir) : ''}</select></label>${D ? `<span class="ach-aide ach-jours">${P.jours} ${pl(P.jours, 'jour', 'jours')}</span>` : ''}`}
      ${n.mode === 'minimum' ? '' : `<label class="field">Réserve <input type="number" min="0" max="${RESERVE_MAX}" value="${n.reserve}" data-champ="nvReserve" class="ach-court"> ${pl(n.reserve, 'jour', 'jours')}</label>
      <label class="field">Ventes prévues <input type="number" min="${VENTES[0]}" max="${VENTES[1]}" step="5" value="${n.ventes}" data-champ="nvVentes" class="ach-court"> %</label>`}</div>`;
  }
  /** Étape 1 : le besoin, matière par matière, et les colis proposés. */
  function nvBesoin(D) {
    const n = st.nv, L = D.lignes, min = n.mode === 'minimum', filtres = nvFiltres(D);
    // Une ligne proposée ou touchée reste à sa place, même à 0 colis.
    const vues = nvVues(L), gardee = l => nvColis(l) > 0 || l.propose > 0 || n.colis[l.id] != null, cachables = vues.filter(l => !gardee(l)).length;
    const change = l => n.colis[l.id] != null && n.colis[l.id] !== l.propose, toutVu = n.cat ? nvTout(n.cat) : n.tout;
    const S6 = st.D[cleConso()], avis = [D.enRouteLu ? '' : '<span class="ach-att">Les commandes en route n’ont pas pu être lues : elles ne sont pas déduites.</span>',
      min || (S6 && S6.ok) ? '' : '<span class="ach-att">Les 6 dernières semaines n’ont pas pu être lues : la réserve vient des ventes prévues.</span>',
      min && D.faux ? ` <span class="ach-ko">${D.faux} ${pl(D.faux, 'référence a', 'références ont')} un minimum par jour de remplissage (500 et plus)</span> : ${pl(D.faux, 'écartée', 'écartées')} du calcul, à corriger dans <button type="button" class="linklike" data-act="aller-stock-faux">Stock</button>.` : ''].filter(Boolean);
    const choix = `<div class="ach-outils ach-choix"><span class="ach-aide">Commander selon</span><div class="seg ach-vues" role="group" aria-label="Commander selon">${[['calcul', 'Calcul'], ['minimum', 'Stock minimum']].map(([k, l]) => `<button type="button" class="${n.mode === k ? 'is-on' : ''}" data-act="nv-mode" data-v="${k}" aria-pressed="${n.mode === k}">${l}</button>`).join('')}</div>
      <button type="button" class="btn btn--sm" data-act="minimums"${L.length ? '' : ' disabled'}>Calculer les minimums</button></div>`;
    const outils = L.length ? `<div class="ach-outils">${filtres}<button type="button" class="pcl-sw" role="switch" aria-checked="${toutVu}" data-act="nv-tout"${cachables || toutVu ? '' : ' disabled'}><i aria-hidden="true"></i>Tout montrer</button>
      <button type="button" class="btn btn--sm" data-act="nv-propose"${vues.some(change) ? '' : ' disabled'}>Reprendre la proposition</button>
      <button type="button" class="btn btn--sm" data-act="nv-zero"${vues.some(l => nvColis(l) > 0) ? '' : ' disabled'}>${nvFiltre() ? 'Mettre ces matières à 0' : 'Tout mettre à 0'}</button></div>` : '';
    const route = L.some(l => l.enRoute > 0), cols = 12 + (min ? 0 : 1) + (route ? 1 : 0);
    const q = v => v ? fQ(v) : '<span class="ach-faible">0</span>';
    const ligne = l => {
      const k = nvColis(l);
      // Le fournisseur au stock limité : pas plus de colis qu'il n'en a.
      return `<tr${l.ecarte ? ' class="ach-faux"' : ''}><td>${nvNom(l)}</td>
        <td class="num">${l.ecarte ? '<span class="ach-ko">à corriger</span>' : q(l.base)}</td><td class="num">${q(l.clients)}</td>${min ? '' : `<td class="num">${q(l.reserve)}</td>`}<td class="num ach-res-col">${q(l.total)}</td>
        <td class="num${l.stock <= 0 ? ' ach-ko' : ''}">${fQ(l.stock)} <span class="ach-u">${esc(l.unite)}</span></td><td class="num ach-maj">${fDH(l.modif)}</td>${route ? `<td class="num">${q(l.enRoute)}</td>` : ''}<td class="num ach-res-col">${l.ecarte ? '<span class="ach-faible">écarté</span>' : q(l.manque)}</td>
        <td class="num ach-nv-large${change(l) ? ' ach-att' : ''}">${q(l.propose)}</td><td class="num"><span class="ach-colis">${stepper('colis', l.id, k, l.plafond)}<span class="ach-u">${l.sansColis ? 'à l’unité' : 'de ' + fQ(l.colis)}</span></span></td>
        <td class="num ach-nv-large">${nvPieces(l)}</td><td class="num">${nvPrix(l)}</td><td class="num">${k ? fE(k * (l.prixColis || 0)) : '<span class="ach-faible">—</span>'}</td></tr>`;
    };
    const groupes = parCat(vues).map(([k, M]) => [k, M.filter(l => nvTout(k) || gardee(l))]).filter(g => g[1].length);
    // Le titre dit combien de matières sont montrées sur combien, et montre les autres ; sans rien de proposé, « réduire » ferait disparaître la catégorie.
    const compte = (k, M) => {
      const T = vues.filter(l => l.cat === k), tout = nvTout(k);
      return `<span>${M.length < T.length ? M.length + ' sur ' + T.length : T.length}</span>${T.some(gardee) && T.some(l => !gardee(l)) ? ` <button type="button" class="linklike" data-act="nv-tout-cat" data-v="${esc(k)}" aria-pressed="${tout}" aria-label="Tout montrer : ${esc(k)}">${tout ? 'réduire' : 'tout montrer'}</button>` : ''}`;
    };
    const section = ([k, M]) => `<section class="ach-rayon" data-id="${esc(k)}"><h2>${esc(k)} ${compte(k, M)}</h2><div class="ach-tuiles">${M.map(tuile).join('')}</div></section>`;
    return `<div class="ach-nv-tete">${choix}${outils}</div>` + (avis.length ? resume(avis.join(' ')) : '')
      + (groupes.length ? nvVue() === 'cards' ? groupes.map(section).join('') : carte(`<table><thead><tr><th>Matière</th><th class="num">${min ? 'Stock minimum' : 'Ventes prévues'}</th>${signe('+', 'Commandes clients')}${min ? '' : signe('+', 'Stock min. calculé')}${signe('=', 'Besoin total', 1)}${signe('−', 'En stock')}<th class="num ach-maj">Mis à jour</th>${route ? signe('−', 'En route') : ''}${signe('=', 'À commander', 1)}<th class="num ach-nv-large">Proposé</th><th class="num">Colis</th><th class="num ach-nv-large">Pièces</th><th class="num">Prix colis HT</th><th class="num">Valeur HT</th></tr></thead><tbody>${nvCorps(groupes, cols, ligne, compte)}</tbody></table>`)
        : attente(nvFiltre() ? 'Rien de proposé dans ce filtre.' : min ? 'Rien à commander : aucun stock sous son minimum. Un minimum se fixe avec « Calculer les minimums ».' : 'Rien à commander chez ce fournisseur pour cette période.'));
  }
  /** Étape 2 : le jour de livraison, parmi ceux du fournisseur, et ce que coûte le port. */
  function nvLivraison(D, V, attend) {
    const c = D.conditions, choisi = attend ? st.nv.date : D.parametres.livraison, P = c.paliers || [];
    const J = D.calendrier && D.calendrier.length ? D.calendrier : D.dates, d0 = new Date((J[0] || AUJ()) + 'T12:00:00');
    d0.setDate(d0.getDate() - (d0.getDay() + 6) % 7);
    const jour = i => {
      const d = new Date(d0); d.setDate(d.getDate() + i);
      const t = ymd(d), on = t === choisi, m1 = d.getDate() === 1 || !i;
      return `<button type="button" id="ach-j-${t}" class="${on ? 'is-on' : ''}" data-act="nv-jour" data-v="${t}" aria-pressed="${on}" aria-label="${d.toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long' })}"${J.includes(t) ? '' : ' disabled'}>${d.getDate()}${m1 ? ' <small>' + d.toLocaleDateString('fr-BE', { month: 'short' }) + '</small>' : ''}</button>`;
    };
    const infos = [[esc(nomFour(st.nv.f)) + ' livre', esc(joursTxt(c.jours))]].concat(c.delai ? [['Commande à passer', c.delai + ' h avant']] : [], c.minimum ? [['Minimum de commande', fE(c.minimum, 0) + ' HT']] : []);
    const ici = p => !attend && V.tot > 0 && V.tot >= (p.des || 0) && (p.jusque == null || V.tot < p.jusque), der = P[P.length - 1];
    const tranches = P.concat(der && der.jusque != null ? [{ des: der.jusque, jusque: null, frais: 0 }] : []);
    return `<div><div class="seg ach-vues" role="group" aria-label="Nombre de livraisons"><button type="button" class="is-on" aria-pressed="true">1 livraison</button><button type="button" disabled title="Pas encore disponible">2 livraisons</button></div></div>`
      + nvCases(infos)
      + `<section class="card ach-nv-cal"><h2>Date de livraison <span>${court(choisi)}</span></h2><div>${JISO.slice(1).map(j => `<small aria-hidden="true">${j}</small>`).join('')}${Array.from({ length: 35 }, (_, i) => jour(i)).join('')}</div></section>`
      + (P.length ? `<h2 class="ach-nv-h">Frais de port</h2>` + nvCases(tranches.map(p => [p.des && p.jusque != null ? fE(p.des, 0) + ' à ' + fE(p.jusque, 0) : p.jusque != null ? 'Moins de ' + fE(p.jusque, 0) : p.des ? 'Dès ' + fE(p.des, 0) : 'Toujours', p.frais ? fE(p.frais) : 'Offerts', ici(p)])) : '');
  }
  /** Étape 3 : ce qui est commandé ; changer, retirer, ajouter. */
  function nvCommande(D, V) {
    const n = st.nv, filtres = nvFiltres(D), vues = nvVues(V.L), J = D.parametres.jours;
    const ligne = l => { const k = nvColis(l);
      return `<tr><td>${nvNom(l)}</td><td class="num${l.stock <= 0 ? ' ach-ko' : ''}">${fQ(l.stock)} <span class="ach-u">${esc(l.unite)}</span></td><td class="num">${fQ(l.total)}</td><td class="num">${nvPieces(l)}</td>
        <td class="num"><span class="ach-colis">${stepper('colis', l.id, k, l.plafond, 1)}<span class="ach-u">${l.sansColis ? 'à l’unité' : 'de ' + fQ(l.colis)}</span></span></td><td class="num">${nvPrix(l)}</td><td class="num">${fE(k * (l.prixColis || 0))}</td>
        <td class="ach-act"><button type="button" class="ach-nv-x" data-act="nv-retirer" data-id="${l.id}" aria-label="Retirer ${esc(l.nom)}">${SVG(ICO.x)}</button></td></tr>`; };
    return `<div class="ach-nv-tete"><div class="ach-outils">${filtres}</div><button type="button" class="btn" id="ach-nv-plus" data-act="nv-ajout" aria-expanded="${!!n.ajout}">${SVG(ICO.plus)}Ajouter une matière</button></div>`
      + (n.ajout ? nvAjout(D) : '')
      + (vues.length ? carte(`<table><thead><tr><th>Matière</th><th class="num">En stock</th><th class="num">Besoin ${J} j</th><th class="num">Pièces</th><th class="num">Colis</th><th class="num">Prix colis HT</th><th class="num">Valeur HT</th><th></th></tr></thead><tbody>${nvCorps(parCat(vues), 8, ligne, (k, M) => `<span>${M.length}</span>`)}</tbody></table>`, 'ach-nv-lignes') : attente(V.L.length ? 'Rien de choisi dans ce filtre.' : 'Aucun colis choisi.'))
      + nvTotaux(D, V);
  }
  const AJOUT_MAX = 30;
  function nvAjout(D) {
    const q = norm(st.nv.cherche), L = D.lignes.filter(l => !(nvColis(l) > 0) && (!q || norm(l.nom + ' ' + l.sku).includes(q)));
    return `<section class="card ach-nv-ajout"><div><input class="input" type="search" id="ach-nv-q" placeholder="Nom ou SKU" value="${esc(st.nv.cherche || '')}" aria-label="Chercher une matière"><button type="button" class="ach-nv-x" data-act="nv-ajout" aria-label="Fermer">${SVG(ICO.x)}</button></div>
      <ul>${L.slice(0, AJOUT_MAX).map(l => `<li data-id="${l.id}"><span>${nvNom(l)}</span><small>stock ${fQ(l.stock)} ${esc(l.unite)}</small><span>${fE(l.prixColis)}</span><button type="button" class="btn btn--sm" data-act="nv-ajouter" data-id="${l.id}" aria-label="Ajouter ${esc(l.nom)}"${l.plafond === 0 ? ' disabled' : ''}>Ajouter</button></li>`).join('')}</ul>
      ${L.length ? L.length > AJOUT_MAX ? `<p class="ach-aide">${L.length - AJOUT_MAX} de plus : précisez le nom.</p>` : '' : `<p class="ach-aide">Aucune autre matière.</p>`}</section>`;
  }
  /** Étape 4 : le récapitulatif et le bon de commande, tel qu'il part. */
  function nvValider(D, V) {
    const ligne = l => `<tr><td>${esc(l.nom)}</td><td>${esc(l.sku || '—')}</td><td class="num">${nvPieces(l)}</td><td class="num">${nvColis(l)}</td><td class="num">${fE(l.prixColis)}</td><td class="num">${fE(nvColis(l) * (l.prixColis || 0))}</td></tr>`;
    return nvCases([['Fournisseur', esc(nomFour(st.nv.f))], ['Livraison', court(D.parametres.livraison)], ['Références', V.L.length], ['Quantité', V.colis + ' colis · ' + nvQuantites(V.L)], ['Total HT', fE(V.total)]])
      + `<div class="ach-nv-tete"><h2 class="ach-nv-h">Bon de commande</h2><button type="button" class="btn btn--sm" data-act="nv-etape" data-id="3"${st.busy ? ' disabled' : ''}>Modifier</button></div>`
      + carte(`<table><thead><tr><th>Matière</th><th>SKU</th><th class="num">Pièces</th><th class="num">Colis</th><th class="num">Prix colis HT</th><th class="num">Total HT</th></tr></thead><tbody>${parCat(V.L).map(([k, M]) => `<tr class="ach-nv-cat"><td colspan="6">${esc(k)}</td></tr>` + M.map(ligne).join('')).join('')}</tbody></table>`, 'ach-nv-bon')
      + nvTotaux(D, V);
  }
  /** Le besoin demandé n'a pas pu être lu : TF Buddy ne répond pas, ou refuse. */
  const nvRate = () => { const k = cleBesoin(), D = st.D[k]; return !st.lit[k] && !!(st.err[k] || (D && !D.ok)); };
  /** Une lecture manquée ne se garde pas : elle se redemande. */
  const nvOublie = () => { if (nvRate()) { delete st.D[cleBesoin()]; delete st.err[cleBesoin()]; } };
  /** Change d'étape : la page reprend en haut, le focus sur le titre de l'étape. */
  function nvAller(e) {
    // Un jour que TF Buddy n'a pas pu calculer ne suit pas : on revient à la dernière livraison lue.
    if (nvRate() && st.nv.vu && st.nv.vu.f === st.nv.f) { Object.assign(st.nv, { date: st.nv.vu.date, tenir: st.nv.vu.tenir }); }
    Object.assign(st.nv, { etape: Math.min(4, Math.max(1, e)), ajout: false, cherche: '' });
    st.msg = null; rendre(); window.scrollTo(0, 0);
    const b = st.el.querySelector('.ach-nv-etapes .is-on'); if (b) { b.focus({ preventScroll: true }); }
  }
  function nomFour(id) {
    const M = st.D.matieres, f = M && M.ok ? M.fournisseurs.find(x => String(x.id) === String(id)) : null;
    return f ? f.nom : 'le fournisseur';
  }
  /** Les frais de port : la tranche où tombe le sous-total (de ≤ total < jusqu'à) ; au-delà de toutes : 0 ; null si rien n'est dit (achFraisPort). */
  function fraisPort(c, tot) {
    if (!c || !c.paliers || !c.paliers.length || tot <= 0) { return null; }
    const p = c.paliers.find(x => tot >= (x.des || 0) && (x.jusque == null || tot < x.jusque));
    return p ? p.frais || 0 : 0;
  }

  /* ── Stock et inventaires ───────────────────────────────────────────────────────────────────────────────────── */
  function pageStock() {
    const [D, x] = pret('stock', 'du stock');
    if (!D) { return tete(recherche('Rechercher')) + x; }
    const C = D.compte, f = st.stF === 'faux' && !C.faux ? 'sous' : st.stF;
    const filtre = { sous: l => ['sous', 'zero', 'negatif'].includes(l.etat), zero: l => l.etat === 'zero' || l.etat === 'negatif', faux: l => l.etat === 'faux', tout: () => true }[f];
    const L = D.lignes.filter(l => filtre(l) && trouve(l.nom, l.cat));
    const seg = `<div class="seg ach-seg">${[['sous', 'Sous le minimum', C.sous], ['zero', 'À zéro', C.zero]].concat(C.faux ? [['faux', 'À corriger', C.faux]] : []).concat([['tout', 'Tout', C.tout]])
      .map(([k, l, n]) => `<button type="button" class="${f === k ? 'is-on' : ''}${k === 'faux' ? ' ach-ko' : ''}" data-act="stF" data-v="${k}">${l} ${nf(n)}</button>`).join('')}</div>`;
    const ligne = l => `<tr><td>${esc(l.nom)}</td><td class="num ${etatTxt[l.etat] === 'ach-ko' && l.etat !== 'faux' ? 'ach-ko' : ''}">${fQ(l.stock)} <span class="ach-u">${esc(l.unite)}</span></td>
      <td class="num">${l.etat === 'faux' ? `<span class="ach-ko">${fQ(l.mini)} · à corriger</span>` : fQ(l.mini)}</td><td class="num">${l.etat === 'faux' ? '<span class="ach-faible">—</span>' : fQ(l.mini * 7)}</td><td>${fDA(l.modif)}</td>
      <td class="ach-act"><button type="button" class="linklike" data-act="minimum" data-id="${l.id}">minimum</button></td></tr>`;
    return tete(seg + recherche('Rechercher'))
      + (L.length ? carte(`<table><thead><tr><th>Matière</th><th class="num">En stock</th><th class="num">Minimum / jour</th><th class="num">Minimum 7 jours</th><th>Modifié le</th><th></th></tr></thead><tbody>${parCategorie(L, 6, ligne, 3)}</tbody></table>`) : attente('Aucune référence dans ce filtre.'));
  }

  /* L'inventaire : catégorie par catégorie ; ce qui est compté reste sur l'appareil (localStorage) jusqu'à la validation. */
  const cleInv = () => 'ach.inv.' + st.shop;
  function invInit() {
    if (st.inv) { return st.inv; }
    let g = {}; try { g = JSON.parse(localStorage.getItem(cleInv()) || '{}') || {}; } catch (e) { g = {}; }
    st.inv = { mode: (st.mode || g.mode) === 'scanner' ? 'scanner' : 'saisir', cat: g.cat || '', comptes: g.comptes && typeof g.comptes === 'object' ? g.comptes : {}, codes: Array.isArray(g.codes) ? g.codes : [], lus: null, inconnus: [], resume: false, lecture: false, modifier: +g.modifier || 0 };
    return st.inv;
  }
  function invGarder() { try { const v = st.inv; localStorage.setItem(cleInv(), JSON.stringify({ mode: v.mode, cat: v.cat, comptes: v.comptes, codes: v.codes, modifier: v.modifier || 0 })); } catch (e) { /* stockage refusé */ } }
  /** Les matières qui se comptent : celles du stock, puis celles que le magasin ne tient pas encore (« Hors stock », manual.twig). */
  const invLignes = D => D.lignes.concat(D.horsStock || []);
  function invCats(D) {
    const n = {}; invLignes(D).forEach(l => { n[l.cat] = (n[l.cat] || 0) + 1; });
    return Object.keys(n).sort((a, b) => (a === 'Hors stock') - (b === 'Hors stock') || (a === 'Sans catégorie') - (b === 'Sans catégorie') || a.localeCompare(b));
  }
  function pageInventaire() {
    const [D, x] = pret('stock', 'du stock');
    if (!D) { return tete('') + x; }
    const v = invInit(), cats = invCats(D);
    if (!cats.includes(v.cat)) { v.cat = cats[0] || ''; }
    // Une recherche (lot 4) : la matière dans toutes les catégories, sa catégorie dessous.
    const q = norm(st.iq), i = cats.indexOf(v.cat), L = invLignes(D).filter(l => q ? norm(l.nom).includes(q) : l.cat === v.cat), nL = invLignes(D).length;
    const compte = id => v.comptes[id] != null && v.comptes[id] !== '' ? +v.comptes[id] : null;
    const nCat = L.filter(l => compte(l.id) != null).length, nTout = Object.keys(v.comptes).filter(k => v.comptes[k] !== '' && v.comptes[k] != null).length;
    const barre = `<div class="ach-barre"><div class="seg"><button type="button" class="${v.mode === 'saisir' ? 'is-on' : ''}" data-act="invMode" data-v="saisir">Saisir</button><button type="button" class="${v.mode === 'scanner' ? 'is-on' : ''}" data-act="invMode" data-v="scanner">Scanner</button></div>
      ${v.mode === 'saisir' ? `<input class="input ach-q" type="search" id="ach-iq" placeholder="Chercher une matière" value="${esc(st.iq)}" aria-label="Chercher une matière dans toutes les catégories">${q ? `<span class="ach-aide">${L.length} ${pl(L.length, 'matière trouvée', 'matières trouvées')} · ${nTout} sur ${nf(nL)} comptées en tout</span><span class="ach-sp"></span>` : `<label class="field">Catégorie <select class="input ach-sel" data-champ="invCat">${cats.map(c => `<option${c === v.cat ? ' selected' : ''}>${esc(c)}</option>`).join('')}</select></label>
      <span class="ach-aide ach-souple">Catégorie ${i + 1} sur ${cats.length} · ${nCat} ${pl(nCat, 'comptée', 'comptées')} sur ${L.length} · ${nTout} sur ${nf(nL)} en tout</span>
      <span class="ach-nav"><button type="button" class="btn btn--sm" data-act="invCat" data-v="-1"${i > 0 ? '' : ' disabled'}>‹ Précédente</button><button type="button" class="btn btn--sm" data-act="invCat" data-v="1"${i < cats.length - 1 ? '' : ' disabled'}>Suivante ›</button></span>`}`
        : `<span class="ach-aide">${v.codes.length} ${pl(v.codes.length, 'colis scanné', 'colis scannés')}${v.lus ? ' · ' + v.lus.length + ' ' + pl(v.lus.length, 'matière reconnue', 'matières reconnues') + ' sur ' + nf(nL) : ''}</span>`}</div>`;
    let corps;
    if (v.mode === 'saisir') {
      corps = carte(`<table><thead><tr><th>Matière</th><th class="num">${st.tel ? 'Système' : 'Dans le système'}</th><th class="num">Compté</th><th class="num">Écart</th></tr></thead><tbody>${L.map(l => {
        const c = compte(l.id), e = c == null ? null : Math.round((c - l.stock) * 1000) / 1000;
        const k = D.colis && D.colis[l.id];
        return `<tr><td>${esc(l.nom)}${q ? `<span class="sub">${esc(l.cat)}</span>` : ''}</td><td class="num">${fQ(l.stock)} <span class="ach-u">${esc(l.unite)}</span></td><td class="num"><input class="ach-saisie" type="number" min="0" step="any" inputmode="decimal" data-champ="compte" data-id="${l.id}" value="${c == null ? '' : c}" aria-label="Compté : ${esc(l.nom)}">${k ? `<span class="sub"><button type="button" class="linklike" data-act="invColis" data-id="${l.id}">+ 1 colis de ${fQ(k.taille)} ${esc(l.unite)}</button></span>` : ''}</td>
          <td class="num">${e == null ? `<span class="ach-faible">${st.tel ? '—' : 'pas compté'}</span>` : ecartTxt(e, c === 0)}</td></tr>`;
      }).join('')}</tbody></table>`);
    } else { corps = scanner(D); }
    const pret_ = v.mode === 'scanner' ? !!(v.lus && v.lus.length) : nTout > 0;
    return tete('') + barre + corps + sansMagasin('valider un inventaire')
      + `<div class="ach-fin"><span class="ach-aide">${v.mode === 'scanner' ? 'Au scanner, seuls les codes comptent : une ligne par colis.' : 'Comme dans TF Buddy, une matière pas comptée passe à 0.'} Le résumé montre tous les écarts avant de valider.</span><span class="ach-sp"></span>
        ${v.mode === 'saisir' && !q ? `<button type="button" class="btn btn--ghost" data-act="invRaz"${nCat ? '' : ' disabled'}>Recommencer la catégorie</button>` : ''}<button type="button" class="btn btn--ghost" data-act="invToutRaz"${nTout || v.codes.length ? '' : ' disabled'}>Tout effacer</button>
        <button type="button" class="btn btn--primary" data-act="invResume"${pret_ ? '' : ' disabled'}>Résumé et validation</button></div>`;
  }
  /** Le mode Scanner : un lecteur de codes-barres (il tape le code puis Entrée), ou la photo du code ; TF Buddy reconnaît les codes. */
  function scanner(D) {
    const v = st.inv, nom = id => { const l = invLignes(D).find(x => x.id === +id); return l ? l.nom : 'Matière ' + id; };
    const H = v.modifier ? ((st.D.inventaires && st.D.inventaires.inventaires) || []).find(x => x.id === v.modifier) : null;
    return `${v.modifier ? `<div class="ach-msg ach-att">Modification du dernier inventaire${H ? ' (' + fDA(H.le) + ')' : ''} : ses codes, à compléter ou retirer. <button type="button" class="linklike" data-act="invSansModif">abandonner la modification</button></div>` : ''}<section class="card ach-scan"><div class="ach-ligne"><input class="input" id="ach-code" placeholder="Scannez un colis ou tapez son code, puis Entrée" autocomplete="off" inputmode="numeric">
        <label class="btn btn--sm ach-photo">${SVG(ICO.cam)}Photo du code<input type="file" accept="image/*" capture="environment" data-champ="photoCode" hidden></label></div>
      <p class="ach-aide">${v.codes.length ? `<b>${v.codes.length} ${pl(v.codes.length, 'colis scanné', 'colis scannés')}</b> (un code par colis). ` : 'Un code par colis : scannez chaque colis, même deux fois le même produit. '}TF Buddy reconnaît les codes et compte les quantités.</p>
      ${v.codes.length ? `<div class="ach-codes">${v.codes.map((c, i) => `<span class="ach-code">${esc(c)}<button type="button" data-act="codeX" data-v="${i}" aria-label="Retirer ce code">${SVG(ICO.x)}</button></span>`).join('')}</div>` : ''}
      <div class="ach-acts"><button type="button" class="btn btn--primary btn--sm${v.lecture ? ' is-busy' : ''}" data-act="codes"${v.codes.length && !v.lecture ? '' : ' disabled'}>Reconnaître les codes</button>${v.codes.length ? '<button type="button" class="btn btn--ghost btn--sm" data-act="codesRaz">Effacer les codes</button>' : ''}</div>
      ${v.lus ? `<table class="ach-mini"><thead><tr><th>Matière</th><th class="num">Colis</th><th class="num">Compté</th></tr></thead><tbody>${v.lus.map(m => `<tr><td>${esc(m.nom || nom(m.id))}</td><td class="num">${fQ(m.colis)}</td><td class="num">${fQ(m.quantite)}</td></tr>`).join('')}</tbody></table>` : ''}
      ${v.inconnus.length ? `<p class="ach-aide ach-ko">Codes inconnus de TF Buddy : ${v.inconnus.map(esc).join(', ')}. Comptez ces produits en mode Saisir.</p>` : ''}</section>`;
  }
  function invResumeFen() {
    const D = st.D.stock, v = st.inv, tout = invLignes(D);
    // Ce qui part : au scanner, ce que TF Buddy a reconnu ; à la saisie, les quantités comptées.
    const comptes = {};
    if (v.mode === 'scanner') { (v.lus || []).forEach(m => { comptes[m.id] = (comptes[m.id] || 0) + (+m.quantite || 0); }); } else { Object.keys(v.comptes).forEach(k => { if (v.comptes[k] !== '' && v.comptes[k] != null) { comptes[k] = +v.comptes[k]; } }); }
    const L = tout.filter(l => comptes[l.id] != null).map(l => ({ l, c: comptes[l.id], e: Math.round((comptes[l.id] - l.stock) * 1000) / 1000 }));
    const ec = L.filter(x => x.e !== 0).sort((a, b) => Math.abs(b.e) - Math.abs(a.e));
    // Comme le panel : une matière du stock pas comptée passe à 0 ; une matière hors stock pas comptée reste hors du stock.
    // Modifier le dernier (scanné) : « mettre aussi le stock à jour », coché par défaut (override_inventory du panel) ;
    // décoché, le stock de TF Buddy ne bouge pas.
    const stock = !v.modifier || st.mo.stock !== false;
    const aZero = stock ? D.lignes.filter(l => comptes[l.id] == null && l.stock !== 0).length : 0;
    const choix = v.modifier ? `<label class="field ach-case"><input type="checkbox" data-champ="invStock"${stock ? ' checked' : ''}> Mettre aussi le stock à jour</label>${stock ? '' : '<p class="ach-aide">Le stock de TF Buddy ne change pas : seules les lignes de l’inventaire sont corrigées.</p>'}` : '';
    return fen(v.modifier ? 'Modifier le dernier inventaire' : 'Résumé de l’inventaire', `${choix}<p class="ach-aide">${L.length} ${pl(L.length, 'matière comptée', 'matières comptées')} · ${ec.length} ${pl(ec.length, 'écart', 'écarts')}${aZero ? ` · <span class="ach-ko">${nf(aZero)} ${pl(aZero, 'matière non comptée passe', 'matières non comptées passent')} à 0</span>` : ''}.</p>
      ${ec.length ? `<div class="table-scroll ach-fen-table"><table class="ach-mini"><thead><tr><th>Matière</th><th class="num">Système</th><th class="num">Compté</th><th class="num">Écart</th></tr></thead><tbody>${ec.map(x => `<tr><td>${esc(x.l.nom)}<span class="sub">${esc(x.l.cat)}</span></td><td class="num">${fQ(x.l.stock)}</td><td class="num">${fQ(x.c)}</td><td class="num">${ecartTxt(x.e, x.c === 0)}</td></tr>`).join('')}</tbody></table></div>` : '<p>Aucun écart : le stock compté est celui du système.</p>'}`,
      pied(v.modifier ? 'Enregistrer la modification' : 'Valider l’inventaire', 'invValider'), true);
  }
  function pageHistorique() {
    const [D, x] = pret('inventaires', 'des inventaires');
    if (!D) { return tete('') + x; }
    const L = D.inventaires;
    const ligne = (s, i) => {
      const o = st.hist === s.id;
      return `<tr${o ? ' class="ach-ouv"' : ''}><td>${fDA(s.le)}<span class="sub">${fH(s.le)}</span></td><td>${esc(s.par || '—')}</td><td>${s.type === 'SCANNER' ? 'scanné' : 'saisi'}</td><td class="num">${fE(s.valeur)}</td>
        <td class="ach-act"><button type="button" class="linklike" data-act="hist" data-id="${s.id}">${o ? 'replier' : 'détail'}</button><button type="button" class="linklike" data-act="pdf" data-type="inventaire" data-id="${s.id}">PDF</button>${i === 0 && s.type === 'SCANNER' ? `<button type="button" class="linklike" data-act="invModifier" data-id="${s.id}">modifier</button>` : ''}${i === 0 ? '<button type="button" class="btn btn--danger btn--sm" data-act="invAnnuler">Annuler cet inventaire</button>' : ''}</td></tr>`
        + (o ? `<tr class="ach-det"><td colspan="5">${detailInventaire(s.id)}</td></tr>` : '');
    };
    return tete('') + resume('Chaque inventaire validé, le plus récent en haut. Seul le dernier s’annule (le stock d’avant revient) ; scanné, il se modifie aussi.')
      + (L.length ? carte(`<table><thead><tr><th>Le</th><th>Par</th><th>Mode</th><th class="num">Valeur estimée HT</th><th></th></tr></thead><tbody>${L.map(ligne).join('')}</tbody></table>`) : attente('Aucun inventaire validé.'));
  }
  function detailInventaire(id) {
    const [D, x] = pret('inventaire|' + id, 'de l’inventaire');
    if (!D) { return x; }
    // TF Buddy ne rend pas toujours le stock d'avant : sans lui, les quantités comptées seules, sans écart inventé.
    const avant = D.lignes.some(l => l.avant != null);
    if (!D.lignes.length) { return '<p class="ach-aide">Aucune ligne.</p>'; }
    const L = avant ? D.lignes.filter(l => l.ecart) : D.lignes;
    const codes = D.codes && D.codes.length ? `<p class="ach-aide">${D.codes.length} ${pl(D.codes.length, 'code scanné', 'codes scannés')}.</p>` : '';
    if (avant && !L.length) { return `<p class="ach-aide">${D.lignes.length} ${pl(D.lignes.length, 'ligne', 'lignes')}, aucun écart.</p>` + codes; }
    return `<table class="ach-mini"><thead><tr><th>Matière</th>${avant ? '<th class="num">Avant</th>' : ''}<th class="num">Compté</th>${avant ? '<th class="num">Écart</th>' : ''}</tr></thead><tbody>${L.map(l => `<tr><td>${esc(l.nom)}<span class="sub">${esc(l.cat)}</span></td>${avant ? `<td class="num">${fQ(l.avant)}</td>` : ''}<td class="num">${fQ(l.compte)} <span class="ach-u">${esc(l.unite || '')}</span></td>${avant ? `<td class="num">${l.ecart == null ? '—' : ecartTxt(l.ecart, l.compte === 0)}</td>` : ''}</tr>`).join('')}</tbody></table>`
      + (avant ? '' : '<p class="ach-aide ach-faible">TF Buddy ne rend pas le stock d’avant cet inventaire : pas d’écart ici.</p>') + codes;
  }

  /* ── Réclamations › Hors produit ────────────────────────────────────────────────────────────────────────────── */
  /** Les réclamations hors produit du magasin : sans matière, ou au motif brut « delivery_issue » (mêlées jusqu'ici aux produits). */
  const estHors = l => l.type ? l.type === 'hors' : !l.idMatiere || l.motifCode === 'delivery_issue';
  const photosHtml = (L, max) => `<div class="ach-photos">${L.map((p, i) => `<span class="ach-ph"><img src="${p}" alt=""><button type="button" data-act="hpPhotoX" data-v="${i}" aria-label="Retirer la photo">${SVG(ICO.x)}</button></span>`).join('')}${L.length < max ? `<label class="ach-ph-plus">${SVG(ICO.plus)} photo<input type="file" accept="image/*" capture="environment" data-champ="hpPhoto" hidden></label><label class="ach-ph-plus">Importer une image<input type="file" accept="image/*" multiple data-champ="hpPhoto" hidden></label>` : ''}</div>`;
  function pageHors() {
    const [D, x] = pret('hors', 'des motifs hors produit');
    if (!D) { return x; }
    const h = st.hp || (st.hp = { f: '', cmd: '', motif: '', texte: '', photos: [], err: null, relance: 0 });
    const RC = st.D.rc, liste = RC && RC.lignes ? RC.lignes.filter(estHors) : null;
    const cmd = h.f ? D.commandes.filter(o => String(o.idFournisseur) === String(h.f)) : [];
    const photos = photosHtml(h.photos, 2);
    if (h.relance) {
      // Les photos ne sont pas passées : la réclamation reste ouverte dans TF Buddy, on les renvoie puis elle se finalise.
      const formR = `<section class="card ach-form"><h3 class="ach-h3">Réclamation n° ${h.relance} : les photos</h3>
        <p class="ach-aide ach-ko">TF Buddy n’a pas pris les photos : la réclamation reste ouverte. Reprenez-les, puis renvoyez-les.</p>
        <div class="ach-f"><span class="field-label">Photos <em>deux au plus</em></span>${photos}</div>${h.err ? `<div class="ach-msg ach-ko">${esc(h.err)}</div>` : ''}
        <div class="ach-fin"><button type="button" class="linklike" data-act="hpNouvelle">nouvelle réclamation</button><span class="ach-sp"></span><button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="hpRelancer"${h.photos.length && !st.busy ? '' : ' disabled'}>Renvoyer les photos</button></div></section>`;
      return `<div class="ach-2col">${formR}${listeHors(liste, RC)}</div>`;
    }
    const form = `<section class="card ach-form"><h3 class="ach-h3">Signaler un problème hors produit</h3>
      <div class="ach-f"><span class="field-label">Fournisseur</span>${selFour(D.fournisseurs, 'hpF', h.f, 'Choisir')}</div>
      <div class="ach-f"><span class="field-label">Livraison concernée <em>facultatif</em></span><select class="input ach-sel" data-champ="hpCmd"${h.f ? '' : ' disabled'}><option value="">${h.f ? (cmd.length ? 'Aucune' : 'Aucune livraison reçue de ce fournisseur') : 'Choisissez d’abord le fournisseur'}</option>${cmd.map(o => `<option value="${o.id}"${String(o.id) === String(h.cmd) ? ' selected' : ''}>${esc(o.cle)} · livrée le ${fD(o.le)}</option>`).join('')}</select></div>
      <div class="ach-f"><span class="field-label">Le problème</span>${D.motifs.length ? `<div class="ach-motifs">${D.motifs.map(m => `<button type="button" class="btn btn--sm${h.motif === m.code ? ' ach-on' : ''}" data-act="hpMotif" data-v="${esc(m.code)}">${esc(m.nom)}</button>`).join('')}</div>` : '<p class="ach-aide ach-ko">TF Buddy ne donne pas les motifs hors produit à ce compte.</p>'}</div>
      <div class="ach-f"><span class="field-label">Ce qui s’est passé <em>facultatif</em></span><textarea class="input ach-txt" data-champ="hpTexte" rows="3" placeholder="Livrée à 11 h 20 au lieu de 7 h : la vitrine du matin était vide.">${esc(h.texte)}</textarea></div>
      <div class="ach-f"><span class="field-label">Photos <em>facultatif, deux au plus</em></span>${photos}</div>
      ${h.err ? `<div class="ach-msg ach-ko">${esc(h.err)}</div>` : ''}
      <div class="ach-fin"><span class="ach-sp"></span><button type="button" class="btn btn--primary${st.busy ? ' is-busy' : ''}" data-act="hpEnvoyer"${h.f && h.motif && !st.busy ? '' : ' disabled'}>Envoyer la réclamation</button></div></section>`;
    return `<div class="ach-2col">${form}${listeHors(liste, RC)}</div>`;
  }
  function listeHors(liste, RC) {
    const statut = s => s === 'ACCEPTED' ? ['acceptée', 'ach-ok'] : s === 'REJECTED' ? ['refusée', 'ach-ko'] : s === 'NEW' || s === 'PENDING' || !s ? ['en attente', 'ach-att'] : [String(s).toLowerCase(), 'ach-faible'];
    // Le libellé du motif quand TF Buddy ne rend que son code (« delivery_issue ») : celui de la liste des motifs
    const H = st.D.hors, motifNom = r => { const c = r.motifCode || r.motif, x = H && H.motifs ? H.motifs.find(m => m.code === c) : null; return r.motif && r.motif !== c ? r.motif : x ? x.nom : r.motif || r.motifCode; };
    const carteRc = r => { const s = statut(r.statut); return `<article class="ach-rc"><div class="ach-rc-t"><span>${esc(r.fournisseur || '—')}${r.commande ? ' · ' + esc(r.commande) : ''}</span><span class="ach-faible">${fDA(r.le)} · n° ${esc(r.id)}</span></div>
      <div class="ach-rc-m">${esc(motifNom(r) || 'Hors produit')} · <span class="${s[1]}">${s[0]}</span></div>
      ${r.texte ? `<p class="ach-rc-x">${esc(String(r.texte).replace(/\s+/g, ' ').slice(0, 230))}${String(r.texte).length > 230 ? '…' : ''}</p>` : ''}${r.pieces && r.pieces.length ? `<p class="ach-faible">${r.pieces.map((p, i) => p.uuid ? `<button type="button" class="rc-lien" data-rcpiece="${esc(p.uuid)}">${esc(p.nom || 'photo ' + (i + 1))}</button>` : esc(p.nom || 'photo ' + (i + 1))).join(' · ')}</p>` : ''}${r.reponse ? `<p class="ach-rc-r">${esc(r.fournisseur || '')}${r.reponseLe ? ' · ' + fD(r.reponseLe) : ''} : ${esc(r.reponse)}</p>` : ''}</article>`; };
    const rcErr = st.err.rc || (RC && !RC.lignes ? (RC.motif || 'TF Buddy ne rend pas les réclamations.') : null);
    return `<section class="ach-liste"><div class="ach-lab">Hors produit · 12 derniers mois</div>${liste == null ? (rcErr ? `<p class="ach-res ach-ko">${esc(rcErr)}</p>` : '<p class="ach-res">Lecture…</p>') : liste.length ? liste.map(carteRc).join('') : '<p class="ach-res">Aucune réclamation hors produit.</p>'}</section>`;
  }

  /* ── Les fenêtres ───────────────────────────────────────────────────────────────────────────────────────────── */
  function fen(titre, corps, actions, large) {
    const m = st.mo;
    return `<div class="confirm ach-fen" data-act="fermer-fond"><div class="confirm__box card${large ? ' ach-fen-l' : ''}" role="dialog" aria-modal="true" aria-label="${esc(titre)}">
      <div class="ach-fen-tete"><h3>${esc(titre)}</h3><button type="button" class="btn btn--sm btn--icon" data-act="fermer" aria-label="Fermer">${SVG(ICO.x)}</button></div>${corps}
      ${m && m.err ? `<div class="ach-msg ach-ko">${esc(m.err)}</div>` : ''}<div class="confirm__actions">${actions}</div></div></div>`;
  }
  const pied = (lib, act, danger) => `<button type="button" class="btn btn--ghost" data-act="fermer">Annuler</button><button type="button" class="btn ${danger ? 'btn--danger' : 'btn--primary'}${st.mo && st.mo.busy ? ' is-busy' : ''}" data-act="${act}"${st.mo && st.mo.busy ? ' disabled' : ''}>${lib}</button>`;
  function fenCourante() {
    const m = st.mo;
    if (!m) { return ''; }
    if (m.type === 'resume') { return invResumeFen(); }
    if (m.type === 'confirmer') { return fen(m.titre, `<p>${m.texte}</p>`, pied(m.bouton, 'confirmer', m.danger)); }
    if (m.type === 'minimum') {
      const l = (st.D.stock.lignes || []).find(x => x.id === m.id) || {};
      return fen('Minimum par jour', `<p class="ach-aide">${esc(l.nom || '')} · en stock : ${fQ(l.stock)} ${esc(l.unite || '')}</p><label class="field">Minimum par jour <input type="number" min="0" step="any" data-champ="moMini" value="${esc(m.v)}" class="ach-court"> ${esc(l.unite || '')}</label>
        <p class="ach-aide">0 : pas de minimum. « Nouvelle commande » le multiplie par la période.${l.etat === 'faux' ? ' <span class="ach-ko">' + fQ(l.mini) + ' par jour est un chiffre de remplissage : donnez le vrai minimum.</span>' : ''}</p>`,
        pied('Enregistrer', 'minimum-ok').replace('data-act="minimum-ok"', `data-act="minimum-ok"${String(m.v).trim() === '' && !m.busy ? ' disabled' : ''}`));   // vide : pas d'enregistrement (B11, 05/12/2026)
    }
    if (m.type === 'minimums') { return fenMinimums(m); }
    if (m.type === 'email') {
      const F = st.D.fournisseurs, o = (st.D.commandes.enCours || []).find(x => x.id === m.id) || {};
      const f = F && F.ok ? F.fournisseurs.find(x => x.id === o.idFournisseur) : null;
      const K = f ? f.contacts : [];
      const ajouter = lib => `<button type="button" class="linklike" data-act="email-contact" data-id="${o.idFournisseur || 0}">${lib}</button>`;
      const corps = !F ? '<p class="ach-aide">Lecture des contacts du fournisseur…</p>' : !K.length ? `<p class="ach-ko">${esc(o.fournisseur || 'Ce fournisseur')} n’a aucun contact dans TF Buddy.</p><p>${ajouter('+ ajouter un contact')}</p>`
        : `<p class="ach-aide">La commande ${esc(o.cle || '')} part par e-mail, en PDF, à :</p><div class="ach-motifs">${K.map(k => `<button type="button" class="btn btn--sm${m.contact === k.id ? ' ach-on' : ''}" data-act="moContact" data-v="${k.id}">${esc(k.nom || k.email)}${k.email && k.nom ? ' · ' + esc(k.email) : ''}${k.tel ? ' · ' + esc(k.tel) : ''}</button>`).join('')}</div><p class="ach-aide">${ajouter('+ un autre contact')}</p>`;
      return fen('Envoyer la commande au fournisseur', corps, `<button type="button" class="btn btn--ghost" data-act="fermer">Annuler</button><button type="button" class="btn btn--primary${m.busy ? ' is-busy' : ''}" data-act="email-ok"${m.contact && !m.busy ? '' : ' disabled'}>Envoyer</button>`);
    }
    if (m.type === 'reclamer') { return fenReclamer(m); }
    if (m.type === 'libre') { return fenLibre(m); }
    if (m.type === 'contacts') { return fenContacts(m); }
    return '';
  }
  /* Les minimums par jour d'après les 6 dernières semaines : l'ancien à côté du nouveau, à valider par ligne, par catégorie ou d'un coup. */
  const GROS = 50, MOYEN = 20;   // l'écart, en %, qui passe en rouge, puis en ocre
  /** Une ligne de la fenêtre : le nouveau minimum (corrigé à la main ou calculé), son écart, et si elle est cochée. */
  function minLigne(m, l) {
    const v = m.val[l.id] != null ? m.val[l.id] : l.propose, meme = Math.abs(v - l.actuel) < 0.005;
    const pct = l.actuel > 0 ? (v - l.actuel) / l.actuel * 100 : null, gros = pct != null && Math.abs(pct) >= GROS;
    // D'office : ce qui change sans surprise. Un gros écart, ou une matière sans vente, se coche à la main.
    const trop = v >= MINI_FAUX, pris = !meme && !trop && (m.pris[l.id] != null ? m.pris[l.id] : !gros && l.vendu > 0);
    return { v, meme, trop, pct, gros, pris };
  }
  const minChoisis = m => { const S = st.D[cleConso()]; return S && S.ok ? S.lignes.map(l => [l, minLigne(m, l)]).filter(x => x[1].pris) : []; };
  function fenMinimums(m) {
    const titre = 'Minimums par jour, d’après les 6 dernières semaines', [S, x] = pret(cleConso(), 'des 6 dernières semaines');
    const fermer = '<button type="button" class="btn btn--ghost" data-act="fermer">Fermer</button>';
    if (!S) { return fen(titre, x, fermer, true); }
    if (!S.lignes.length) { return fen(titre, '<p>TF Buddy ne rend pas la consommation de ce fournisseur.</p>', fermer, true); }
    const ecart = (l, e) => e.meme ? '<span class="ach-faible">identique</span>' : e.trop ? `<span class="ach-ko">moins de ${MINI_FAUX}</span>` : e.pct == null ? 'nouveau' : `<span class="${e.gros ? 'ach-ko' : Math.abs(e.pct) >= MOYEN ? 'ach-att' : ''}">${e.pct > 0 ? '+' : '−'} ${nf(Math.abs(e.pct))} %</span>`;
    const caseA = (k, L, lib) => { const E = L.map(l => minLigne(m, l)).filter(e => !e.meme && !e.trop), n = E.filter(e => e.pris).length;
      return `<label class="ach-case"><input type="checkbox" data-champ="minTous" data-id="${esc(k)}"${E.length && n === E.length ? ' checked' : ''}${E.length && !m.busy ? '' : ' disabled'}> ${esc(lib)}</label> <span>${n} sur ${L.length}</span>`; };
    const ligne = l => { const e = minLigne(m, l);
      return `<tr><td><label class="ach-case"><input type="checkbox" data-champ="minPris" data-id="${l.id}"${e.pris ? ' checked' : ''}${e.meme || e.trop || m.busy ? ' disabled' : ''}> ${esc(l.nom)}</label></td><td class="num">${fQ(l.vendu)} <span class="ach-u">${esc(l.unite)}</span></td>
        <td class="num">${l.actuel >= MINI_FAUX ? `<span class="ach-ko">${fQ(l.actuel)}</span>` : fQ(l.actuel)}</td><td class="num"><input type="number" min="0" max="${MINI_FAUX - 1}" step="any" value="${e.v}" data-champ="minVal" data-id="${l.id}" class="ach-court" aria-label="Nouveau minimum par jour : ${esc(l.nom)}"${m.busy ? ' disabled' : ''}></td><td class="num">${ecart(l, e)}</td></tr>`; };
    const cats = [...new Set(S.lignes.map(l => l.cat))], n = minChoisis(m).length;
    return fen(titre, `<div class="ach-min-tete">${caseA('', S.lignes, 'Tout')}<span class="ach-sp"></span><span class="ach-aide">Écart : <span class="ach-att">dès ${MOYEN} %</span>, <span class="ach-ko">dès ${GROS} %, à cocher vous-même</span></span></div>
      <div class="ach-fen-table"><table class="ach-mini ach-min"><thead><tr><th>Matière</th><th class="num">Consommé en 6 sem.</th><th class="num">Actuel / jour</th><th class="num">Nouveau / jour</th><th class="num">Écart</th></tr></thead><tbody>${cats.map(k => { const L = S.lignes.filter(l => l.cat === k); return `<tr class="ach-min-cat"><td colspan="5">${caseA(k, L, k)}</td></tr>` + L.map(ligne).join(''); }).join('')}</tbody></table></div>`,
      pied(m.busy ? `Enregistrement… ${m.fait} sur ${m.sur}` : n ? `Enregistrer ${n} ${pl(n, 'minimum', 'minimums')}` : 'Enregistrer', 'minimums-ok').replace('data-act="minimums-ok"', `data-act="minimums-ok"${n || m.busy ? '' : ' disabled'}`), true);
  }
  /** L'envoi, lot après lot ; ce qui est passé reste passé, et ce que TF Buddy refuse est dit par son nom. */
  async function envoyerMinimums(m) {
    const C = minChoisis(m), rates = []; let faits = 0, err = null;
    Object.assign(m, { busy: true, err: null, fait: 0, sur: C.length }); rendreEnPlace();
    for (let i = 0; i < C.length && !err; i += MINI_LOT) {
      const lot = C.slice(i, i + MINI_LOT);
      try {
        const d = await post('minimums', { lignes: lot.map(([l, e]) => ({ matiere: l.id, minimum: e.v })) });
        faits += d.faits.length; lot.forEach(([l]) => { if (d.refuses.includes(l.id)) { rates.push(l.nom); } });
      } catch (e) { err = e.message; }
      m.fait = faits; rendreEnPlace();
    }
    // Relire : le minimum actuel, le besoin et la page Stock en dépendent.
    if (faits || err) { delete st.D.stock; nvPurge(); Object.keys(st.D).filter(k => k.startsWith('conso|')).forEach(k => delete st.D[k]); }
    if (err && !faits) { Object.assign(m, { busy: false, err }); rendre(); R.besoin(); return; }
    st.mo = null;
    const dit = faits + ' ' + pl(faits, 'minimum enregistré', 'minimums enregistrés') + ' sur ' + C.length + '.';
    st.msg = rates.length || err ? { err: dit + (rates.length ? ' Refusés par TF Buddy : ' + rates.join(', ') + '.' : '') + (err ? ' ' + err : '') } : { texte: faits + ' ' + pl(faits, 'minimum enregistré.', 'minimums enregistrés.') };
    rendre(); R.besoin();
  }
  /** Les motifs de TF Buddy, dits comme dans Réclamations (complaints.js). */
  const MOTIFS = { size_or_weight_issue: 'Taille ou poids', broken_packaging: 'Emballage abîmé', incorrect_information: 'Informations incorrectes', lack_of_conformity: 'Non conforme à la commande',
    incorrect_quantity_of_products_in_package: 'Quantité dans l’emballage', product_quality: 'Qualité du produit', other: 'Autre raison' };
  const qteJuste = l => l.q > 0 && l.q <= l.max + 1e-9;
  /** Plusieurs lignes d'une livraison réclamées d'un coup : un motif et des photos pour toutes. TF Buddy reçoit une réclamation par ligne. */
  function fenReclamer(m) {
    const D = st.D.motifs, L = D && D.motifs && D.motifs.length ? D.motifs : Object.keys(MOTIFS).map(code => ({ code })), n = m.lignes.length;
    const manque = !m.photos.length ? 'Ajoutez une photo' : !m.motif ? 'Choisissez le problème' : m.lignes.every(qteJuste) ? '' : 'Corrigez les quantités';
    const corps = `<div class="ach-f"><span class="field-label">Photo <em>du bon de livraison ou des colis</em></span>${photosHtml(m.photos, 4)}</div>
      <div class="ach-f"><span class="field-label">Le problème</span><div class="ach-motifs">${L.map(x => `<button type="button" class="btn btn--sm${m.motif === x.code ? ' ach-on' : ''}" data-act="rcMotif" data-v="${esc(x.code)}" aria-pressed="${m.motif === x.code}">${esc(MOTIFS[x.code] || x.nom)}</button>`).join('')}</div></div>
      <div class="ach-f"><span class="field-label">Colis réclamés</span><div class="ach-fen-table ach-rcl">${m.lignes.map((l, i) => `<div class="ach-art"><span>${esc(l.nom)}<span class="sub${l.err ? ' ach-ko' : ''}">${l.err ? esc(l.err) : (l.taille !== 1 ? 'colis de ' + fQ(l.taille) + ' ' + esc(l.unite) + ' · ' : '') + 'au plus ' + fQ(l.max)}</span></span><input class="ach-saisie" type="number" min="0" max="${l.max}" step="any" data-champ="rcQ" data-id="${i}" value="${l.q}" aria-label="Colis réclamés : ${esc(l.nom)}"></div>`).join('')}</div></div>
      <div class="ach-f"><span class="field-label">Précision <em>facultatif</em></span><textarea class="input ach-txt" data-champ="rcNote" rows="2">${esc(m.note)}</textarea></div>`;
    return fen('Réclamer ' + n + pl(n, ' ligne', ' lignes') + ' à ' + m.fournisseur, corps, `<button type="button" class="btn btn--ghost" data-act="fermer"${m.busy ? ' disabled' : ''}>Annuler</button><button type="button" class="btn btn--primary${m.busy ? ' is-busy' : ''}" data-act="rcEnvoyer"${manque || m.busy ? ' disabled' : ''}>${m.busy ? 'Envoi ' + m.rang + ' sur ' + m.total + '…' : manque || 'Envoyer'}</button>`, true);
  }
  /** Une ligne après l'autre. Sans réponse, l'envoi s'arrête : rien ne part deux fois. Une ligne refusée reste à l'écran avec sa raison. */
  async function envoyerReclamations(m) {
    const A = m.lignes, restes = [], sansPhoto = []; let faites = 0;
    Object.assign(m, { busy: true, err: null, total: A.length });
    const dites = () => faites + pl(faites, ' réclamation envoyée', ' réclamations envoyées') + ' à ' + m.fournisseur;
    for (const l of A) {
      m.rang = A.indexOf(l) + 1; rendreEnPlace();
      try {
        const d = await CR.post('/dashboard/reclamations', { idMatiere: l.id, sku: l.sku, idFournisseur: m.idFournisseur, idUnite: l.idUnite, quantite: Math.round(l.q * l.taille * 100) / 100, idLivraison: m.id, motif: m.motif, texte: m.note.trim(), photos: m.photos });
        faites++;
        if (d.id && d.annexes && !d.annexes.ok) {
          const p = await CR.post('/dashboard/reclamations/photos', { id: d.id, photos: m.photos }).catch(() => null);
          if (!p || !(p.deja || (p.annexes && p.annexes.ok))) { sansPhoto.push(d.id); }
        }
      } catch (e) {
        if (!e.corps || e.corps.incertain) {
          st.mo = null; st.pris = {}; st.msg = { err: (faites ? dites() + '. ' : '') + 'Pas de réponse pour « ' + l.nom + ' » : vérifiez dans Réclamations avant de recommencer.' };
          R.rc(true); rendre(); return;
        }
        l.err = e.message; restes.push(l);
      }
    }
    R.rc(true);
    const photos = sansPhoto.length ? ' TF Buddy n’a pas gardé les photos de ' + sansPhoto.map(i => 'n° ' + i).join(', ') + '.' : '';
    if (restes.length) { Object.assign(m, { busy: false, lignes: restes, err: (faites ? dites() + ', ' : '') + restes.length + pl(restes.length, ' ligne refusée.', ' lignes refusées.') + photos }); }
    else { st.mo = null; st.pris = {}; st.msg = { texte: dites() + '.' + photos, att: !!photos }; }
    rendre();
  }
  /** Les contacts d'un fournisseur (lot 4) : ajouter, modifier, retirer ; le nom, le téléphone et l'e-mail sont demandés. */
  const LANGUES = [['fr', 'Français'], ['nl', 'Néerlandais'], ['en', 'Anglais'], ['pl', 'Polonais']];
  function fenContacts(m) {
    const F = st.D.fournisseurs, f = F && F.ok ? F.fournisseurs.find(x => x.id === m.f) : null;
    const K = f ? f.contacts : [], e = m.edit;
    const champ = (lib, k, cle, type) => `<label class="field">${lib} <input class="input" ${type ? 'type="' + type + '" ' : ''}data-champ="${k}" value="${esc(e[cle] || '')}"></label>`;
    const liste = !F ? '<p class="ach-aide">Lecture des contacts du fournisseur…</p>' : !f ? `<p class="ach-ko">${F.ok ? 'Ce fournisseur n’est pas un fournisseur du magasin.' : esc(F.motif || F.texte || 'Les contacts ne se lisent pas.')}</p>`
      : !K.length ? '<p class="ach-aide">Aucun contact pour l’instant. Une commande à un fournisseur libre part par e-mail au contact choisi.</p>'
      : `<div class="table-scroll"><table class="ach-mini"><thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Langue</th><th></th></tr></thead><tbody>${K.map(k => `<tr><td>${esc(k.nom || '—')}${k.note ? `<span class="sub">${esc(k.note)}</span>` : ''}</td><td>${esc(k.tel || '—')}</td><td>${esc(k.email || '—')}</td><td>${esc((LANGUES.find(x => x[0] === k.langue) || [0, k.langue || '—'])[1])}</td>
        <td class="ach-act">${m.retirer === k.id ? `<span class="ach-ko">Retirer ce contact ?</span><button type="button" class="linklike" data-act="ct-retirer-non">non</button><button type="button" class="btn btn--sm btn--danger${m.busy ? ' is-busy' : ''}" data-act="ct-retirer-ok" data-id="${k.id}"${m.busy ? ' disabled' : ''}>Retirer</button>` : `<button type="button" class="linklike" data-act="ct-modifier" data-id="${k.id}">modifier</button><button type="button" class="linklike" data-act="ct-retirer" data-id="${k.id}">retirer</button>`}</td></tr>`).join('')}</tbody></table></div>`;
    const form = !e ? (f ? '<button type="button" class="linklike" data-act="ct-ajouter">+ ajouter un contact</button>' : '')
      : `<div class="ach-nf"><div class="ach-lab">${e.id ? 'Modifier le contact' : 'Nouveau contact'}</div>
        <div class="ach-ligne">${champ('Nom', 'ctNom', 'nom')}${champ('Téléphone', 'ctTel', 'tel', 'tel')}${champ('E-mail', 'ctEmail', 'email', 'email')}</div>
        <div class="ach-ligne"><label class="field">Langue <select class="input ach-sel" data-champ="ctLangue">${LANGUES.map(([k, l]) => `<option value="${k}"${(e.langue || 'fr') === k ? ' selected' : ''}>${l}</option>`).join('')}</select></label>${champ('Note', 'ctNote', 'note')}<span class="ach-sp"></span>
        <button type="button" class="linklike" data-act="ct-annuler">annuler</button><button type="button" class="btn btn--sm btn--primary${m.busy ? ' is-busy' : ''}" data-act="ct-enregistrer"${m.busy || m.incertain ? ' disabled' : ''}>Enregistrer</button></div></div>`;
    return fen('Contacts · ' + (f ? f.nom : 'fournisseur'), liste + form + (m.info ? `<p class="ach-aide ach-ok">${esc(m.info)}</p>` : '') + sansMagasin('changer les contacts d’un fournisseur'),
      `<button type="button" class="btn btn--ghost" data-act="${m.retour ? 'ct-retour' : 'fermer'}">${m.retour ? 'Revenir à l’envoi' : 'Fermer'}</button>`, true);
  }
  /** Une écriture de contact : la liste relue par TF Buddy revient ; sans réponse, l'issue est incertaine et la liste se relit. */
  function ctAppel(corps, texte) {
    const m = st.mo; if (!m || m.type !== 'contacts') { return; }
    m.busy = true; m.err = null; m.info = null; rendre();
    post('contact', Object.assign({ fournisseur: m.f }, corps)).then(d => {
      const F = st.D.fournisseurs, f = F && F.ok ? F.fournisseurs.find(x => x.id === m.f) : null;
      if (f && d.contacts) { f.contacts = d.contacts; } else { delete st.D.fournisseurs; R.fournisseurs(true); }
      m.edit = null; m.retirer = 0; m.info = texte;
      // Depuis la fenêtre d'envoi : on y revient, le nouveau contact choisi.
      if (m.retour && !corps.supprimer && d.contacts && d.contacts.length) { const n = d.contacts.reduce((a, b) => (b.id > a.id ? b : a)); st.mo = { type: 'email', id: m.retour, contact: n.id }; }
    }).catch(e => {
      m.err = e.message;
      if (!e.corps || e.corps.incertain) { m.incertain = true; m.edit = null; m.err = 'Pas de réponse de TF Buddy : issue incertaine. La liste des contacts se relit : vérifiez-la avant de recommencer.'; delete st.D.fournisseurs; R.fournisseurs(true); }
    }).finally(() => { m.busy = false; rendre(); });
  }
  const MILLE = ['kg', 'l', 'lt'];
  /** Les unités de la famille de celle de la matière (masse, volume, pièce), lues dans TF Buddy (`/units`). */
  function unitesDe(x) {
    const U = st.D.unites && st.D.unites.ok ? st.D.unites.unites : [];
    const sienne = U.find(u => u.id === x.idUnite), fam = sienne ? sienne.famille : null;
    const L = fam ? U.filter(u => u.famille === fam) : [];
    return L.length ? L : [{ id: x.idUnite, nom: x.unite }];
  }
  /** Le prix géré par le réseau d'une matière libre (prix conseillé × quantité du colis ; × 1000 en kg ou l) : imposé. */
  function prixGere(x, l) {
    if (!x || x.prixConseille == null || !(+l.taille > 0)) { return null; }
    const u = unitesDe(x).find(u => String(u.id) === String(l.unite || x.idUnite)) || { nom: x.unite };
    return Math.round(x.prixConseille * +l.taille * (MILLE.includes(String(u.nom).toLowerCase()) ? 1000 : 1) * 100) / 100;
  }
  const ligneLibre = m => ({ matiere: '', fournisseur: m ? m.f : '', date: m ? m.date : AUJ(), unite: '', colis: 1, taille: '', prix: '', commentaire: '' });
  const matLibres = () => { const M = st.D.matieres; return M && M.ok ? M.matieres.filter(x => x.source === 'libre').sort((a, b) => a.nom.localeCompare(b.nom)) : []; };
  /** Au moins une ligne complète : matière, fournisseur, colis, quantité, et le prix (saisi, ou géré par le réseau). */
  function libreOk(m) {
    const parId = {}; matLibres().forEach(x => { parId[x.id] = x; });
    return m.lignes.some(l => l.matiere && l.fournisseur && +l.colis > 0 && +l.taille > 0 && (l.prix !== '' || prixGere(parId[l.matiere], l) != null));
  }
  /** À la frappe (colis, quantité, prix) : le bouton et le prix géré changent sans redessiner la fenêtre. Redessiner au
   * « change » remplaçait le champ qu'on venait de cliquer : le premier clic sur « Enregistrer » se perdait (confort 1). */
  function nfBoutons(nf_) {
    const c = st.el.querySelector('[data-act="nfChercher"]'), a = st.el.querySelector('[data-act="nfCreer"]');
    if (c) { c.disabled = !(nf_.tva && !nf_.busy); }
    if (a) { a.disabled = !(nf_.nom && nf_.tva && !nf_.busy && !nf_.incertain); }
  }
  function libreEtat(m, i) {
    const b = st.el.querySelector('.ach-fen [data-act="libre-ok"]'); if (b) { b.disabled = !libreOk(m) || !!m.busy; }
    const g = st.el.querySelector(`.ach-fen [data-gere="${i}"] b`), l = m.lignes[i];
    if (g && l) { const v = prixGere(matLibres().find(x => String(x.id) === String(l.matiere)), l); g.textContent = v != null ? fE(v) : '—'; }
  }
  /** La confirmation (confort 4, comme manual_open_delivery du panel) : les lignes, et les commandes que TF Buddy crée, une
   * par fournisseur et par date. */
  function libreResume(m) {
    const F = st.D.matieres && st.D.matieres.ok ? st.D.matieres.fournisseurs : [], parId = {}; matLibres().forEach(x => { parId[x.id] = x; });
    const L = m.lignes.filter(l => l.matiere), cmd = new Set(L.map(l => (l.fournisseur || m.f) + '|' + (l.date || m.date)));
    return `<p class="ach-aide">${L.length} ${pl(L.length, 'ligne', 'lignes')} · ${cmd.size} ${pl(cmd.size, 'commande créée', 'commandes créées')} dans TF Buddy, une par fournisseur et par date. Le stock et le prix d’achat se mettent à jour.</p>
      <div class="table-scroll ach-fen-table"><table class="ach-mini"><thead><tr><th>Matière</th><th>Fournisseur</th><th class="num">Quantité</th><th class="num">Prix HT du colis</th><th>Livrée le</th></tr></thead><tbody>${L.map(l => {
        const x = parId[l.matiere] || {}, f = F.find(y => String(y.id) === String(l.fournisseur || m.f)), u = x.id ? (unitesDe(x).find(y => String(y.id) === String(l.unite || x.idUnite)) || {}).nom : '';
        const g = prixGere(x.id ? x : null, l), prix = g != null ? g : l.prix === '' ? null : +l.prix;
        return `<tr><td>${esc(x.nom || '—')}</td><td>${esc(f ? f.nom : '—')}</td><td class="num">${fQ(+l.colis)} × ${fQ(+l.taille)} ${esc(u || '')}</td><td class="num">${fE(prix)}</td><td>${fDA(l.date || m.date)}</td></tr>`;
      }).join('')}</tbody></table></div>`;
  }
  function fenLibre(m) {
    const M = st.D.matieres, F = M && M.ok ? M.fournisseurs.filter(f => f.source === 'libre') : [];
    const mat = matLibres();
    const parId = {}; mat.forEach(x => { parId[x.id] = x; });
    if (m.confirmer) {
      return fen('Confirmer la livraison libre', libreResume(m) + sansMagasin('enregistrer une livraison libre'), `<button type="button" class="btn btn--ghost" data-act="libre-retour"${m.busy ? ' disabled' : ''}>Revenir</button><button type="button" class="btn btn--primary${m.busy ? ' is-busy' : ''}" data-act="libre-confirmer"${m.busy ? ' disabled' : ''}>Enregistrer la livraison</button>`, true);
    }
    const ligne = (l, i) => {
      const x = parId[l.matiere], g = prixGere(x, l);
      return `<tr><td><select class="input ach-sel" data-champ="liMat" data-id="${i}"><option value="">Choisir</option>${mat.map(y => `<option value="${y.id}"${String(y.id) === String(l.matiere) ? ' selected' : ''}>${esc(y.nom)}</option>`).join('')}</select></td>
          <td>${selFour(F, 'liFl', l.fournisseur, 'Choisir').replace('data-champ="liFl"', `data-champ="liFl" data-id="${i}"`)}</td>
          <td><input type="date" data-champ="liDl" data-id="${i}" value="${esc(l.date)}" max="${AUJ()}"></td>
          <td class="num"><input type="number" min="1" step="1" class="ach-court" data-champ="liColis" data-id="${i}" value="${esc(l.colis)}"></td>
          <td class="num"><input type="number" min="0" step="any" class="ach-court" data-champ="liTaille" data-id="${i}" value="${esc(l.taille)}">${x ? `<select class="input ach-sel ach-u-sel" data-champ="liU" data-id="${i}" aria-label="Unité">${unitesDe(x).map(u => `<option value="${u.id}"${String(u.id) === String(l.unite || x.idUnite) ? ' selected' : ''}>${esc(u.nom)}</option>`).join('')}</select>` : ''}</td>
          <td class="num">${x && x.prixConseille != null ? `<span data-gere="${i}"><b>${g != null ? fE(g) : '—'}</b><span class="sub">prix du réseau</span></span>` : `<input type="number" min="0" step="0.01" class="ach-court" data-champ="liPrix" data-id="${i}" value="${esc(l.prix)}">`}</td>
          <td>${m.lignes.length > 1 ? `<button type="button" class="btn btn--sm btn--icon" data-act="liRetirer" data-v="${i}" aria-label="Retirer la ligne">${SVG(ICO.x)}</button>` : ''}</td></tr>
        <tr class="ach-sous"><td colspan="7"><input class="input" data-champ="liCom" data-id="${i}" maxlength="250" value="${esc(l.commentaire)}" placeholder="Commentaire (facultatif)" aria-label="Commentaire de la ligne ${i + 1}"></td></tr>`;
    };
    const nf_ = m.nf;
    const nouveau = !nf_ ? `<button type="button" class="linklike" data-act="liNouveauF">+ nouveau fournisseur</button>` : `<div class="ach-nf"><div class="ach-lab">Nouveau fournisseur libre</div>
        <div class="ach-ligne"><label class="field">N° de TVA <input class="input" data-champ="nfTva" value="${esc(nf_.tva)}" placeholder="BE0123456789"></label><button type="button" class="btn btn--sm${nf_.busy === 'tva' ? ' is-busy' : ''}" data-act="nfChercher"${nf_.tva && !nf_.busy ? '' : ' disabled'}>Chercher</button>
        <label class="field">Nom <input class="input" data-champ="nfNom" value="${esc(nf_.nom)}"></label></div>
        <div class="ach-ligne"><label class="field">Rue <input class="input" data-champ="nfRue" value="${esc(nf_.rue)}"></label><label class="field">N° <input class="input ach-court" data-champ="nfNumero" value="${esc(nf_.numero)}"></label>
        <label class="field">Code postal <input class="input ach-court" data-champ="nfCp" value="${esc(nf_.cp)}"></label><label class="field">Ville <input class="input" data-champ="nfVille" value="${esc(nf_.ville)}"></label></div>
        <div class="ach-ligne"><label class="field">E-mail <input class="input" type="email" data-champ="nfEmail" value="${esc(nf_.email)}"></label><label class="field">Téléphone <input class="input" data-champ="nfTel" value="${esc(nf_.tel)}"></label><label class="field">Site <input class="input" data-champ="nfSite" value="${esc(nf_.site)}" placeholder="www…"></label></div>
        <div class="ach-ligne"><label class="field">IBAN <input class="input" data-champ="nfIban" value="${esc(nf_.iban)}" autocomplete="off"></label><label class="field">Main-d’œuvre par défaut <input class="input ach-court" type="number" min="0" step="0.01" data-champ="nfMoTemps" value="${esc(nf_.moTemps)}" aria-label="Temps de main-d’œuvre par défaut, en heures"> h à <input class="input ach-court" type="number" min="0" step="0.01" data-champ="nfMoTaux" value="${esc(nf_.moTaux)}" aria-label="Taux de main-d’œuvre par défaut, en euros de l’heure"> €/h</label></div>
        <div class="ach-ligne"><label class="field">Note <input class="input" data-champ="nfNote" value="${esc(nf_.note)}" maxlength="500"></label><span class="ach-sp"></span>
        <button type="button" class="linklike" data-act="nfAnnuler">annuler</button><button type="button" class="btn btn--sm btn--primary${nf_.busy === 'creer' ? ' is-busy' : ''}" data-act="nfCreer"${nf_.nom && nf_.tva && !nf_.busy && !nf_.incertain ? '' : ' disabled'}>Ajouter le fournisseur</button></div>
        ${nf_.err ? `<p class="${nf_.incertain ? 'ach-ko' : 'ach-ko'}">${esc(nf_.err)}</p>` : nf_.info ? `<p class="ach-aide">${esc(nf_.info)}</p>` : ''}</div>`;
    const corps = !M ? '<p class="ach-aide">Lecture des matières…</p>'
      : `<p class="ach-aide">Un achat sans commande : des matières libres, chacune avec son fournisseur libre et sa date. Le stock et le prix d’achat se mettent à jour à l’enregistrement ; le prix d’une matière gérée par le réseau est imposé.</p>
        ${F.length ? '' : '<p class="ach-ko">Le magasin n’a aucun fournisseur libre dans TF Buddy : ajoutez-en un.</p>'}
        <div class="ach-ligne"><label class="field">Fournisseur par défaut ${selFour(F, 'liF', m.f, 'Choisir')}</label><label class="field">Livrée le <input type="date" data-champ="liDate" value="${esc(m.date)}" max="${AUJ()}"></label>${nouveau}</div>
        <div class="table-scroll"><table class="ach-mini ach-libre"><thead><tr><th>Matière</th><th>Fournisseur</th><th>Livrée le</th><th class="num">Colis</th><th class="num">Quantité par colis</th><th class="num">Prix HT du colis</th><th></th></tr></thead><tbody>${m.lignes.map(ligne).join('')}</tbody></table></div>
        <button type="button" class="linklike" data-act="liAjouter">+ une ligne</button>${sansMagasin('enregistrer une livraison libre')}`;
    const ok = libreOk(m);
    return fen('Livraison libre', corps, `<button type="button" class="btn btn--ghost" data-act="fermer">Annuler</button><button type="button" class="btn btn--primary${m.busy ? ' is-busy' : ''}" data-act="libre-ok"${ok && !m.busy ? '' : ' disabled'}>Enregistrer la livraison</button>`, true);
  }
  /** Le nouveau fournisseur libre : la TVA cherchée dans VIES (par TF Buddy), puis créé dans TF Buddy et choisi. */
  function nfAppel(action, corps, quoi) {
    const m = st.mo, n = m && m.nf; if (!n) { return; }
    n.busy = quoi; n.err = null; n.info = null; rendre();
    post(action, corps).then(d => {
      if (action === 'fournisseur-tva') {
        if (d.valide && d.societe) { Object.keys(d.societe).forEach(k => { if (d.societe[k]) { n[k] = d.societe[k]; } }); n.tva = d.tva; n.info = 'Société trouvée dans VIES.'; } else { n.err = 'VIES ne connaît pas ce numéro de TVA.'; }
        return;
      }
      const f = d.fournisseur;
      if (f && st.D.matieres && st.D.matieres.ok) { st.D.matieres.fournisseurs.push(f); }
      if (f) { m.f = String(f.id); m.lignes.forEach(l => { if (!l.fournisseur) { l.fournisseur = m.f; } }); }
      m.nf = null; delete st.D.fournisseurs;
    }).catch(e => {
      n.err = e.message;
      if (!e.corps || e.corps.incertain) { n.incertain = true; n.err = 'Pas de réponse de TF Buddy : issue incertaine. Relisez la liste des fournisseurs avant de recommencer.'; R.matieres(true); }
    }).finally(() => { if (m.nf) { m.nf.busy = null; } rendre(); });
  }

  /* ── Le rendu ───────────────────────────────────────────────────────────────────────────────────────────────── */
  function vueHtml() {
    const o = st.onglet;
    const corps = st.page === 'hors' ? pageHors() : o === 'tarifs' ? pageTarifs() : o === 'fournisseurs' ? pageFournisseurs() : o === 'cours' ? pageCours() : o === 'nouvelle' ? pageNouvelle()
      : o === 'recues' ? pageRecues() : o === 'demandes' ? pageDemandes() : o === 'stock' ? pageStock() : o === 'inventaire' ? pageInventaire() : o === 'historique' ? pageHistorique() : pageMatieres();
    const lecture = Object.keys(st.lit).length > 0;
    return `<div class="ach${st.tel ? ' ach-tel' : ''}">${lecture ? '<div class="ach-fil" aria-hidden="true"></div>' : ''}${message()}${corps}</div>${fenCourante()}`;
  }
  const cleNoeud = n => n.nodeType !== 1 ? '#' + n.nodeType : [n.nodeName, n.id, n.getAttribute('data-champ'), n.getAttribute('data-id'), n.getAttribute('data-act')].join('|');
  function reprendre(a, b) {
    if (a.nodeType !== 1) { if (a.nodeValue !== b.nodeValue) { a.nodeValue = b.nodeValue; } return; }
    for (const x of Array.from(a.attributes)) { if (!b.hasAttribute(x.name)) { a.removeAttribute(x.name); } }
    for (const x of Array.from(b.attributes)) { if (a.getAttribute(x.name) !== x.value) { a.setAttribute(x.name, x.value); } }
    if (a.nodeName === 'INPUT' && a.type !== 'file') {
      if (a.type === 'checkbox' || a.type === 'radio') { if (a.checked !== b.checked) { a.checked = b.checked; } } else if (a.value !== b.value) { a.value = b.value; }
    }
    if (a.nodeName === 'TEXTAREA') { if (a.value !== b.value) { a.value = b.value; } return; }
    reprendreEnfants(a, b);
    if (a.nodeName === 'SELECT' && a.value !== b.value) { a.value = b.value; }
  }
  function reprendreEnfants(a, b) {
    const A = Array.from(a.childNodes), B = Array.from(b.childNodes);
    let i = 0;
    for (let j = 0; j < B.length; j++) {
      const n = B[j], k = cleNoeud(n), v = A[i];
      if (v && cleNoeud(v) === k) { reprendre(v, n); i++; }
      else if (A[i + 1] && cleNoeud(A[i + 1]) === k) { v.remove(); reprendre(A[i + 1], n); i += 2; }   // un nœud en moins
      else if (v && B[j + 1] && cleNoeud(B[j + 1]) === cleNoeud(v)) { a.insertBefore(n, v); }   // un nœud en plus
      else if (v) { a.replaceChild(n, v); i++; }
      else { a.appendChild(n); }
    }
    while (i < A.length) { A[i].remove(); i++; }
  }
  function rendreEnPlace() {
    if (!st.el || !st.el.firstElementChild) { rendre(); return; }
    const t = document.createElement('div');
    t.innerHTML = vueHtml();
    reprendreEnfants(st.el, t);
  }
  function rendre() {
    if (!st.el) { return; }
    const actif = document.activeElement, id = actif && st.el.contains(actif) && actif.id ? actif.id : null, pos = id && actif.selectionStart != null ? actif.selectionStart : null;
    const champ = actif && st.el.contains(actif) && actif.dataset && actif.dataset.champ ? [actif.dataset.champ, actif.dataset.id || ''] : null;
    st.el.innerHTML = vueHtml();
    const re = id ? st.el.querySelector('#' + id) : champ ? st.el.querySelector(`[data-champ="${champ[0]}"]${champ[1] ? `[data-id="${champ[1]}"]` : ''}`) : null;
    if (re) { re.focus(); if (pos != null && re.setSelectionRange) { try { re.setSelectionRange(pos, pos); } catch (e) { /* champ sans curseur */ } } }
  }
  /** Sous la liste (écran étroit), le panneau ouvert vient à l'écran ; à côté, il y est déjà et le focus reste sur la ligne. */
  function montrerPanneau(lecture) {
    vuePanneau();
    // Les articles lus, le panneau a grandi : il revient en haut de l'écran, tant qu'on ne l'a pas quitté.
    Promise.resolve(lecture).then(() => { if (document.activeElement && document.activeElement.id === 'ach-pan') { vuePanneau(); } });
  }
  function vuePanneau() {
    const p = st.el.querySelector('#ach-pan'), l = st.el.querySelector('.ach-duo-l');
    if (p && p.getBoundingClientRect().top >= l.getBoundingClientRect().bottom) { p.scrollIntoView({ block: 'start' }); p.focus({ preventScroll: true }); }
  }
  const ouvrirRecue = id => Object.assign(st, { detail: id, tous: false, pris: {} });
  function allerOnglet(o) {
    if (!ONGLETS[st.page].some(x => x[0] === o)) { return; }
    st.onglet = o; st.msg = null; st.mo = null; st.q = '';
    if (st.onOnglet) { st.onOnglet(o); }
    rendre(); charger(false);
  }

  /* ── Les gestes ─────────────────────────────────────────────────────────────────────────────────────────────── */
  function geste(ev) {
    const a = ev.target.closest('[data-act]');
    if (!a || !st.el.contains(a)) { return; }
    const act = a.dataset.act, id = a.dataset.id != null ? a.dataset.id : null, v = a.dataset.v, m = st.mo;
    if (act === 'fermer-fond') { if (ev.target === a && !(m && m.busy)) { st.mo = null; rendre(); } return; }
    if (a.tagName === 'TR' && ev.target.closest('select, button, a, input')) { return; }
    if (a.tagName === 'LABEL') { return; }
    ev.preventDefault();
    switch (act) {
      case 'fermer': if (!(m && m.busy)) { st.mo = null; rendre(); } break;
      case 'relire': if (st.onglet === 'nouvelle' && st.nv && st.nv.etape === 2 && st.nv.vu) { nvOublie(); rendre(); R.besoin(); break; }
        st.D = {}; st.err = {}; rendre(); charger(true); break;
      case 'tfb-connecter': C.connecter(() => { st.D = {}; st.err = {}; st.msg = null; rendre(); charger(true); }); break;
      case 'onglet': allerOnglet(v); break;
      case 'cat': { const k = st.onglet + '|' + v, ouv = a.classList.contains('ferme'); st.ouv[k] = ouv; rendre(); break; }
      case 'plus': { const k = st.onglet + '|' + v; st.plus[k] = (st.plus[k] || PAS) + PAS * 3; rendre(); break; }
      case 'recettes': st.recettes = st.recettes === +id ? null : +id; rendre(); break;
      case 'evo': st.evo = st.evo === id ? null : id; rendre(); break;
      case 'tarVue': st.tarVue = v; rendre(); break;
      case 'pdf': pdf(a.dataset.type, id, a.dataset.doc); break;
      // En cours, la réception.
      case 'receptionner': st.rec = { id: +id, livres: {}, prix: {}, quand: maintenant() }; st.msg = null; rendre(); R.commande(+id, true); window.scrollTo(0, 0); break;
      case 'rec-fermer': st.rec = null; st.msg = null; rendre(); break;
      case 'livre': { const r = st.rec, D = st.D['commande|' + r.id], l = D && D.lignes.find(x => (x.cle || 'm' + x.id) === id); if (!l) { break; } const n = r.livres[id] != null ? r.livres[id] : Math.round(l.enRoute); r.livres[id] = Math.max(0, n + (+v)); rendre(); break; }
      case 'rec-valider': {
        const r = st.rec, nr = !!(st.msg && st.msg.corps && st.msg.corps.nonRelies);
        ecrire('receptionner', { id: r.id, livres: r.livres, prix: r.prix, quand: r.quand, confirmer: nr }, d => {
          // Ce que TF Buddy dit de la réception : le prix de revient recalculé ou non, les produits laissés de côté.
          const ex = d.exclus || [], att = d.recalcul === false || ex.length > 0;
          return { att, livree: r.id, ecarts: d.ecarts, texte: 'Commande réceptionnée.'
            + (d.recalcul === false ? ' TF Buddy n’a pas recalculé le prix de revient des recettes.' : '')
            + (ex.length ? ' Laissés de côté (sans matière au magasin) : ' + ex.join(', ') + '.' : '') };
        },
          () => { st.rec = null; st.suivi = null; st.matF = 0; delete st.D.commandes; delete st.D.stock; R.commandes(true); });
        break;
      }
      case 'email': st.mo = { type: 'email', id: +id, contact: 0 }; rendre(); R.fournisseurs().then(() => { const F = st.D.fournisseurs, o = st.D.commandes.enCours.find(x => x.id === +id), f = F && F.ok && o ? F.fournisseurs.find(x => x.id === o.idFournisseur) : null; if (st.mo && st.mo.type === 'email' && f && f.contacts.length === 1) { st.mo.contact = f.contacts[0].id; rendre(); } }); break;
      case 'moContact': m.contact = +v; rendre(); break;
      case 'email-contact': st.mo = { type: 'contacts', f: +id, edit: { nom: '', tel: '', email: '', langue: 'fr', note: '' }, retour: m ? m.id : 0 }; rendre(); R.fournisseurs(); break;
      case 'contacts': st.mo = { type: 'contacts', f: +id, edit: null }; rendre(); R.fournisseurs(); break;
      case 'ct-ajouter': m.edit = { nom: '', tel: '', email: '', langue: 'fr', note: '' }; m.info = null; m.err = null; rendre(); break;
      case 'ct-modifier': { const F = st.D.fournisseurs, f = F && F.ok ? F.fournisseurs.find(x => x.id === m.f) : null, k = f ? f.contacts.find(x => x.id === +id) : null; if (k) { m.edit = Object.assign({}, k); m.info = null; m.err = null; m.retirer = 0; rendre(); } break; }
      case 'ct-annuler': m.edit = null; m.err = null; rendre(); break;
      case 'ct-enregistrer': {
        const e = m.edit; if (!e) { break; }
        if (!String(e.nom || '').trim() || !String(e.tel || '').trim() || !String(e.email || '').trim()) { m.err = 'Il faut le nom, le téléphone et l’e-mail du contact.'; rendre(); break; }
        ctAppel({ id: e.id || 0, nom: e.nom, tel: e.tel, email: e.email, langue: e.langue || 'fr', note: e.note || '' }, e.id ? 'Contact modifié.' : 'Contact ajouté.'); break;
      }
      case 'ct-retirer': m.retirer = +id; m.edit = null; rendre(); break;
      case 'ct-retirer-non': m.retirer = 0; rendre(); break;
      case 'ct-retirer-ok': ctAppel({ id: +id, supprimer: true }, 'Contact retiré.'); break;
      case 'ct-retour': st.mo = { type: 'email', id: m.retour, contact: 0 }; rendre(); break;
      case 'lot-fermer': st.lot = 0; rendre(); break;
      case 'lot-lu': { const id_ = st.lot; st.mo = { type: 'confirmer', titre: 'Prendre connaissance du changement de prix', texte: 'TF Buddy note, à votre nom, que vous avez vu ces nouveaux prix. Les prix eux-mêmes ne changent pas.', bouton: 'J’ai pris connaissance', faire: () => ecrire('lot-lu', { id: id_ }, 'Changement de prix : pris connaissance.', () => R.lot(id_, true)) }; rendre(); break; }
      case 'email-ok': ecrire('email', { id: m.id, contact: m.contact }, 'La commande est partie par e-mail.', () => R.commandes(true)); break;
      case 'suivi': st.suivi = st.suivi === id ? null : id; rendre(); if (st.suivi) { montrerPanneau(lireSuivi()); } break;
      case 'pan-fermer': { const k = st.onglet === 'recues' ? 'detail' : 'suivi', l = '#ach-l-' + st[k]; st[k] = null; rendre(); const b = st.el.querySelector(l); if (b) { b.focus(); } break; }
      case 'tous': st.tous = !st.tous; rendre(); break;
      case 'ecarts': ouvrirRecue(+id); allerOnglet('recues'); window.scrollTo(0, 0); Promise.all([R.commandes(), lireRecue()]).then(vuePanneau); break;
      case 'k-archiver': { const k = (st.D.commandes.complements || []).find(x => x.id === +id) || {}; st.mo = { type: 'confirmer', titre: 'Archiver la commande complémentaire', texte: `La commande complémentaire ${esc(k.cle || '')} de ${esc(k.fournisseur || 'votre fournisseur')} sort de la liste.`, bouton: 'Archiver', danger: true, faire: () => ecrire('complement-archiver', { id: +id }, 'Commande complémentaire archivée.', () => R.commandes(true)) }; rendre(); break; }
      case 'recues-plus': st.nR += 100; rendre(); break;
      case 'archiver': { const o = st.D.commandes.enCours.find(x => x.id === +id) || {}; st.mo = { type: 'confirmer', titre: 'Archiver la commande', texte: `La commande ${esc(o.cle || '')} à ${esc(o.fournisseur || '')} sort des commandes en cours, sans être réceptionnée. Le fournisseur n’en est pas averti.`, bouton: 'Archiver', danger: true, faire: () => ecrire('archiver', { id: +id }, 'Commande archivée.', () => R.commandes(true)) }; rendre(); break; }
      case 'confirmer': if (m && m.faire) { m.faire(); } break;
      case 'libre': st.mo = { type: 'libre', f: '', date: AUJ(), lignes: [ligneLibre(null)], nf: null }; rendre(); R.matieres(); R.unites(); break;
      case 'liAjouter': m.lignes.push(ligneLibre(m)); rendre(); break;
      case 'liRetirer': m.lignes.splice(+v, 1); rendre(); break;
      case 'liNouveauF': m.nf = { tva: '', nom: '', rue: '', numero: '', cp: '', ville: '', email: '', tel: '', site: '', iban: '', moTemps: '', moTaux: '', note: '', busy: null, err: null, info: null, incertain: false }; rendre(); break;
      case 'nfAnnuler': m.nf = null; rendre(); break;
      case 'nfChercher': nfAppel('fournisseur-tva', { tva: m.nf.tva }, 'tva'); break;
      case 'nfCreer': { const n = m.nf; nfAppel('fournisseur-libre', { tva: n.tva, nom: n.nom, rue: n.rue, numero: n.numero, cp: n.cp, ville: n.ville, email: n.email, tel: n.tel, site: n.site, iban: n.iban, moTemps: n.moTemps, moTaux: n.moTaux, note: n.note }, 'creer'); break; }
      case 'libre-ok': m.confirmer = true; m.err = null; rendre(); break;
      case 'libre-retour': m.confirmer = false; rendre(); break;
      case 'libre-confirmer': ecrire('livraison-libre', { fournisseur: +m.f || 0, date: m.date, lignes: m.lignes.filter(l => l.matiere).map(l => ({ matiere: +l.matiere, fournisseur: +l.fournisseur || 0, date: l.date, unite: +l.unite || 0, colis: +l.colis, taille: +l.taille, prix: l.prix === '' ? null : +l.prix, commentaire: l.commentaire })) },
        d => 'Livraison libre enregistrée : ' + d.lignes + ' ' + pl(d.lignes, 'ligne', 'lignes') + (d.fournisseurs ? ' chez ' + d.fournisseurs + ' ' + pl(d.fournisseurs, 'fournisseur', 'fournisseurs') : '') + ' ; le stock est à jour.', () => { delete st.D.stock; }); break;
      // Reçues.
      case 'detail': ouvrirRecue(st.detail === +id ? null : +id); rendre(); if (st.detail) { montrerPanneau(lireRecue()); } break;
      case 'reclamer': {
        const D = st.D['livree|' + id], o = st.D.commandes.recues.find(x => x.id === +id); if (!D || !o) { break; }
        // Au plus ce qui est livré ; rien de livré : ce qui est commandé (la règle de rcLigneLivree).
        const L = D.lignes.filter((l, i) => lignePrise(o, l, i)).map(l => { const max = l.livre > 0 ? l.livre : l.commande; return { id: l.id, nom: l.nom || 'SKU ' + l.sku, sku: l.sku, idUnite: l.idUnite, unite: l.unite, taille: l.colis > 0 ? l.colis : 1, ecart: l.ecart, max, q: Math.min(max, Math.abs(l.ecart) || 1) }; });
        st.mo = { type: 'reclamer', id: +id, idFournisseur: o.idFournisseur, fournisseur: o.fournisseur, lignes: L, motif: L.every(l => l.ecart < 0) ? 'lack_of_conformity' : '', photos: [], note: '' };
        rendre(); R.motifs(); break;
      }
      case 'rcMotif': m.motif = v; rendre(); break;
      case 'rcEnvoyer': envoyerReclamations(m); break;
      // Demandes d'achat.
      case 'dem-commander': { nvInit(); const C = st.D.commandes, d = C && (C.demandes || []).find(x => x.id === +id) || {}; Object.assign(st.nv, { etape: 1, demande: +id, colis: {}, tout: false, saufCat: new Set(), cat: '', per: '', dis: '', date: '', tenir: '', ventes: d.ventes > 0 ? Math.min(VENTES[1], Math.max(VENTES[0], d.ventes)) : st.nv.ventes }); allerOnglet('nouvelle'); break; }
      case 'dem-cloturer': st.mo = { type: 'confirmer', titre: 'Clôturer la demande d’achat', texte: 'La demande passe « réalisée » dans TF Buddy et sort de la liste. Rien n’est commandé.', bouton: 'Clôturer', faire: () => ecrire('demande-cloturer', { id: +id }, 'Demande d’achat clôturée.', () => R.commandes(true)) }; rendre(); break;
      case 'cloturer-vieilles': { const n = st.D.commandes ? st.D.commandes.vieilles : 0; st.mo = { type: 'confirmer', titre: 'Clôturer les demandes de plus d’un mois', texte: `${n} ${pl(n, 'demande d’achat en attente depuis plus de 30 jours passe', 'demandes d’achat en attente depuis plus de 30 jours passent')} « réalisée${n > 1 ? 's' : ''} » dans TF Buddy. Rien n’est commandé.`, bouton: 'Clôturer ' + n, faire: () => ecrire('demandes-cloturer', {}, d => d.cloturees + ' ' + pl(d.cloturees, 'demande clôturée', 'demandes clôturées') + (d.restantes ? ', ' + d.restantes + ' refusée(s) par TF Buddy' : '') + '.', () => R.commandes(true)) }; rendre(); break; }
      // Nouvelle commande.
      case 'colis': { const D = st.D[cleBesoin()], l = D && D.lignes.find(x => x.id === +id); if (!l) { break; } st.nv.colis[l.id] = Math.min(l.plafond != null ? l.plafond : Infinity, Math.max(0, nvColis(l) + (+v))); rendreEnPlace(); break; }   // en place : les photos ne se rechargent pas
      case 'nv-vue': st.nvVue = v; try { localStorage.setItem(CLE_VUE, v); } catch (e) { /* stockage refusé */ } rendreEnPlace(); R.photos(); break;
      case 'nv-etape': nvAller(+id); break;
      // Une autre livraison : le besoin se relit ; ce qui a été changé à la main reste.
      case 'nv-jour': { const D = st.D[cleBesoin()]; if (D && D.ok && D.parametres.livraison === v) { break; } Object.assign(st.nv, { date: v, tenir: '' }); nvOublie(); rendre(); R.besoin(); break; }
      case 'nv-ajout': st.nv.ajout = !st.nv.ajout; st.nv.cherche = ''; rendre(); { const c = st.el.querySelector(st.nv.ajout ? '#ach-nv-q' : '#ach-nv-plus'); if (c) { c.focus(); } } break;
      case 'nv-ajouter': {
        const D = st.D[cleBesoin()], l = D && D.lignes.find(x => x.id === +id); if (!l) { break; }
        // La matière ajoutée se voit toujours : un filtre qui la cacherait s'efface, sa catégorie s'ouvre.
        st.nv.colis[l.id] = Math.min(l.plafond != null ? l.plafond : Infinity, l.propose || 1);
        if (!nvVues([l]).length) { Object.assign(st.nv, { cat: '', per: '', dis: '' }); }
        st.ouv[st.onglet + '|' + l.cat] = true; rendreEnPlace();
        const c = st.el.querySelector('#ach-nv-q'); if (c) { c.focus(); } break;
      }
      case 'nv-retirer': {
        const X = [...st.el.querySelectorAll('[data-act="nv-retirer"]')], i = X.indexOf(a), voisin = X[i + 1] || X[i - 1], suite = voisin ? voisin.dataset.id : null;
        st.nv.colis[+id] = 0; rendreEnPlace();
        const c = st.el.querySelector(suite ? `[data-act="nv-retirer"][data-id="${suite}"]` : '#ach-nv-plus'); if (c) { c.focus(); } break;
      }
      // À 0, puis retour à ce que TF Buddy propose : ce que montrent les filtres, ou toute la commande.
      case 'nv-zero': case 'nv-propose': { const D = st.D[cleBesoin()]; if (!D) { break; } nvVues(D.lignes).forEach(l => { if (act === 'nv-propose') { delete st.nv.colis[l.id]; } else if (nvColis(l) > 0) { st.nv.colis[l.id] = 0; } }); rendreEnPlace(); break; }
      case 'nv-tout': if (st.nv.cat) { nvBasculer(st.nv.cat); } else { st.nv.tout = !st.nv.tout; st.nv.saufCat.clear(); } rendreEnPlace(); break;
      case 'nv-tout-cat': nvBasculer(v); st.ouv[st.onglet + '|' + v] = true; rendreEnPlace(); break;   // une catégorie pliée s'ouvre
      case 'nv-sans-demande': Object.assign(st.nv, { demande: 0, date: '', tenir: '', colis: {} }); rendre(); R.besoin(); break;
      case 'nv-mode': if (v !== st.nv.mode) { Object.assign(st.nv, { mode: v, colis: {} }); rendreEnPlace(); } break;
      case 'nv-commander': case 'nv-demande': {
        const n = st.nv, D = st.D[cleBesoin()];
        const lignes = D.lignes.filter(l => nvColis(l) > 0).map(l => ({ matiere: l.id, colis: nvColis(l) }));
        const P = D.parametres, corps = { fournisseur: n.f, jours: P.jours, debut: P.debut, ventes: P.ventes, livraison: P.livraison, lignes, demande: act === 'nv-commander' ? n.demande || 0 : 0 };
        ecrire(act === 'nv-commander' ? 'commander' : 'demande', corps, act === 'nv-commander' ? 'Commande passée à ' + nomFour(n.f) + ' pour le ' + fDA(P.livraison) + '.' : 'Demande d’achat enregistrée.',
          () => { st.nv = null; delete st.D.commandes; nvPurge(); allerOnglet(act === 'nv-commander' ? 'cours' : 'demandes'); })
          .then(() => window.scrollTo(0, 0));   // le résultat, ou le refus, se lit en haut de la page
        break;
      }
      case 'aller-stock-faux': st.stF = 'faux'; if (st.aller) { st.aller('stock', { onglet: 'stock', filtre: 'faux' }); } break;
      // Stock et inventaires.
      case 'stF': st.stF = v; rendre(); break;
      case 'minimum': { const l = st.D.stock.lignes.find(x => x.id === +id); st.mo = { type: 'minimum', id: +id, v: l && l.etat !== 'faux' ? l.mini : '' }; rendre(); break; }
      case 'minimum-ok': if (String(m.v).trim() === '') { m.err = 'Indiquez le minimum par jour (0 : pas de minimum).'; rendre(); break; } ecrire('minimum', { matiere: m.id, minimum: +m.v }, 'Minimum enregistré.', () => R.stock(true)); break;
      case 'minimums': st.mo = { type: 'minimums', pris: {}, val: {} }; rendre(); R.conso(); break;
      case 'minimums-ok': envoyerMinimums(m); break;
      case 'invMode': st.inv.mode = v; invGarder(); rendre(); break;
      case 'invColis': { const k = st.D.stock && st.D.stock.colis && st.D.stock.colis[id]; if (!k) { break; } const c = st.inv.comptes[id]; st.inv.comptes[id] = Math.round(((c != null && c !== '' ? +c : 0) + k.taille) * 1000) / 1000; invGarder(); rendre(); break; }
      case 'invCat': { const c = invCats(st.D.stock), i = c.indexOf(st.inv.cat) + (+v); if (c[i]) { st.inv.cat = c[i]; invGarder(); rendre(); window.scrollTo(0, 0); } break; }
      case 'invRaz': invLignes(st.D.stock).filter(l => l.cat === st.inv.cat).forEach(l => { delete st.inv.comptes[l.id]; }); invGarder(); rendre(); break;
      case 'invToutRaz': st.mo = { type: 'confirmer', titre: 'Tout effacer', texte: 'Les quantités comptées et les codes scannés sur cet appareil s’effacent. Rien n’est envoyé à TF Buddy.', bouton: 'Tout effacer', danger: true, faire: () => { Object.assign(st.inv, { comptes: {}, codes: [], lus: null, inconnus: [] }); invGarder(); st.mo = null; rendre(); } }; rendre(); break;
      case 'invResume': st.mo = { type: 'resume' }; rendre(); break;
      case 'invValider': {
        // Au scanner, seuls les codes partent (TF Buddy les relit, une ligne par code) ; à la saisie, les quantités comptées.
        const v_ = st.inv, sc = v_.mode === 'scanner', modif = sc && v_.modifier;
        // Le message reprend le compte du résumé (les matières qui passent à 0 : celles qui changent, confort 2) ; le PDF de
        // l'inventaire s'ouvre ensuite, comme au panel (confort 3).
        ecrire(modif ? 'inventaire-modifier' : 'inventaire', sc ? { type: 'SCANNER', codes: v_.codes, id: v_.modifier || 0, stock: !modif || m.stock !== false } : { type: 'MANUAL', comptes: v_.comptes },
          d => (modif ? 'Dernier inventaire modifié : ' : 'Inventaire validé : ') + d.comptees + ' ' + pl(d.comptees, 'matière comptée', 'matières comptées') + (d.aZero ? ', ' + d.aZero + ' ' + pl(d.aZero, 'passe', 'passent') + ' à 0' : '') + (d.stock === false ? ', stock inchangé' : '') + '.',
          d => { Object.assign(st.inv, { comptes: {}, codes: [], lus: null, inconnus: [], modifier: 0 }); invGarder(); delete st.D.inventaires; R.stock(true); if (d.id) { pdf('inventaire', d.id); } });
        break;
      }
      case 'invModifier': R.inventaire(+id).then(() => {
        const D = st.D['inventaire|' + id]; if (!D || !D.ok) { return; }
        invInit();
        const codes = []; (D.codes || []).forEach(c => { for (let k = 0; k < Math.max(1, Math.round(c.colis || 1)); k++) { codes.push(c.code); } });
        Object.assign(st.inv, { mode: 'scanner', codes, lus: null, inconnus: [], modifier: +id }); invGarder();
        allerOnglet('inventaire');
      }); break;
      case 'invSansModif': Object.assign(st.inv, { codes: [], lus: null, inconnus: [], modifier: 0 }); invGarder(); rendre(); break;
      case 'codeX': st.inv.codes.splice(+v, 1); st.inv.lus = null; st.inv.inconnus = []; invGarder(); rendre(); break;
      case 'codes': codesReconnaitre(); break;
      case 'codesRaz': Object.assign(st.inv, { codes: [], lus: null, inconnus: [] }); invGarder(); rendre(); break;
      case 'hpNouvelle': st.hp = null; rendre(); break;
      case 'hpRelancer': {
        const h = st.hp; h.err = null;
        ecrire('hors-produit', { relance: h.relance, photos: h.photos }, d => d.annexes && d.annexes.finalisee ? 'Photos envoyées : la réclamation n° ' + d.id + ' est finalisée.' : { att: true, texte: 'TF Buddy n’a toujours pas pris les photos.' },
          d => { st.hp = d.annexes && d.annexes.finalisee ? null : Object.assign(h, { photos: [] }); R.hors(true); });
        break;
      }
      case 'hist': st.hist = st.hist === +id ? null : +id; rendre(); if (st.hist) { R.inventaire(st.hist); } break;
      case 'invAnnuler': st.mo = { type: 'confirmer', titre: 'Annuler le dernier inventaire', texte: 'Le stock revient à ce qu’il était avant cet inventaire, dans TF Buddy.', bouton: 'Annuler l’inventaire', danger: true, faire: () => ecrire('inventaire-annuler', {}, 'Dernier inventaire annulé : le stock d’avant est revenu.', () => { R.inventaires(true); delete st.D.stock; }) }; rendre(); break;
      // Hors produit.
      case 'hpMotif': st.hp.motif = v; rendre(); break;
      case 'hpPhotoX': (m && m.photos ? m : st.hp).photos.splice(+v, 1); rendre(); break;
      case 'hpEnvoyer': {
        const h = st.hp; h.err = null;
        ecrire('hors-produit', { fournisseur: +h.f, commande: +h.cmd || 0, motif: h.motif, texte: h.texte.trim(), photos: h.photos },
          d => d.annexes && !d.annexes.finalisee ? { att: true, texte: 'Réclamation n° ' + d.id + ' enregistrée, mais TF Buddy n’a pas pris les photos : renvoyez-les.' } : 'Réclamation envoyée' + (d.id ? ' (n° ' + d.id + ')' : '') + '.',
          d => { st.hp = d.annexes && !d.annexes.finalisee && d.id ? { f: '', cmd: '', motif: '', texte: '', photos: [], err: null, relance: d.id } : null; R.hors(true); });
        break;
      }
    }
  }
  /** Les champs dont un geste rend « input » et « change » à la fois : seul le « change » compte. */
  const unGeste = t => !!t && (t.tagName === 'SELECT' || ['file', 'checkbox', 'radio'].includes(t.type));
  function saisie(ev) {
    const t = ev.target, c = t.dataset && t.dataset.champ;
    // Les recherches se rendent à la frappe ; leur « change » (au remplacement du champ par le rendu, sous Chromium) ne
    // rend pas une seconde fois : il cassait le rendu en cours, la recherche ne gardait que la 1re lettre et perdait le
    if (t.id === 'ach-q') { if (ev.type === 'input') { st.q = t.value; rendre(); } return; }
    if (t.id === 'ach-nv-q') { if (ev.type === 'input') { st.nv.cherche = t.value; rendreEnPlace(); } return; }
    if (t.id === 'ach-iq') { if (ev.type === 'input') { st.iq = t.value; rendre(); } return; }
    if (!c) { return; }
    const val = t.value, m = st.mo, change = ev.type === 'change';
    switch (c) {
      case 'four': st.four = val; rendre(); break;
      case 'src': st.src = val; rendre(); break;
      case 'ctNom': case 'ctTel': case 'ctEmail': case 'ctLangue': case 'ctNote': if (m && m.edit) { m.edit[{ ctNom: 'nom', ctTel: 'tel', ctEmail: 'email', ctLangue: 'langue', ctNote: 'note' }[c]] = val; } break;
      case 'tarF': if (change) { st.tarF = +val; st.tarVue = null; st.evo = null; rendre(); R.tarifs(st.tarF); } break;
      case 'quand': if (st.rec) { st.rec.quand = val; } break;
      case 'livre': if (change && st.rec && val !== '') { st.rec.livres[t.dataset.id] = Math.max(0, Math.round(+val)); rendreEnPlace(); } break;
      case 'prix': if (change && st.rec && val !== '' && +val >= 0) { st.rec.prix[t.dataset.id] = Math.round(+val * 100) / 100; rendreEnPlace(); } break;
      case 'matF': if (change) { st.matF = +val || 0; st.nR = 50; st.detail = null; rendre(); R.commandes(true); } break;
      case 'colis': if (change && val !== '') { const D = st.D[cleBesoin()], l = D && D.lignes.find(x => x.id === +t.dataset.id); st.nv.colis[+t.dataset.id] = Math.min(l && l.plafond != null ? l.plafond : Infinity, Math.max(0, Math.round(+val))); rendreEnPlace(); } break;
      case 'nvF': if (change) { Object.assign(st.nv, { f: +val, colis: {}, date: '', tenir: '', tout: false, saufCat: new Set(), cat: '', per: '', dis: '' }); rendre(); R.besoin(); } break;
      case 'nvCat': case 'nvPer': case 'nvDis': if (change) { st.nv[{ nvCat: 'cat', nvPer: 'per', nvDis: 'dis' }[c]] = val; rendre(); } break;
      // Une autre livraison : il faut tenir jusqu'à la suivante, sauf autre choix ; ce qui a été changé à la main reste.
      case 'nvDate': if (change) { Object.assign(st.nv, { date: val, tenir: '' }); rendre(); R.besoin(); } break;
      case 'nvTenir': if (change) { Object.assign(st.nv, { date: st.D[cleBesoin()].parametres.livraison, tenir: val, colis: {} }); rendre(); R.besoin(); } break;
      // Ramenés dans leurs bornes à chaque changement ; vide : la valeur d'avant.
      case 'nvReserve': if (change) { const j = val.trim() === '' || !isFinite(+val) ? st.nv.reserve : Math.min(RESERVE_MAX, Math.max(0, Math.round(+val))); if (j === st.nv.reserve) { t.value = j; } else { Object.assign(st.nv, { reserve: j, colis: {} }); rendreEnPlace(); } } break;
      case 'nvVentes': if (change) { const v = val.trim() === '' || !isFinite(+val) ? st.nv.ventes : Math.min(VENTES[1], Math.max(VENTES[0], Math.round(+val / 5) * 5)); if (v === st.nv.ventes) { t.value = v; } else { Object.assign(st.nv, { ventes: v, colis: {} }); rendreEnPlace(); R.besoin(); } } break;
      case 'invCat': st.inv.cat = val; invGarder(); rendre(); break;
      case 'compte': { if (val === '') { delete st.inv.comptes[t.dataset.id]; } else if (+val >= 0) { st.inv.comptes[t.dataset.id] = +val; } invGarder(); if (change) { rendreEnPlace(); } break; }
      case 'photoCode': if (t.files && t.files[0]) { codeDePhoto(t.files[0]); } break;
      case 'moMini': { m.v = val; const b = st.el.querySelector('[data-act="minimum-ok"]'); if (b) { b.disabled = !String(val).trim() || !!m.busy; } break; }
      case 'minPris': if (m) { m.pris[t.dataset.id] = t.checked; rendreEnPlace(); } break;
      case 'minTous': if (m) { st.D[cleConso()].lignes.forEach(l => { if (!t.dataset.id || l.cat === t.dataset.id) { m.pris[l.id] = t.checked; } }); rendreEnPlace(); } break;
      // Un minimum corrigé à la main est voulu : sa ligne se coche.
      case 'minVal': if (change && m) { if (val === '' || !(+val >= 0) || +val >= MINI_FAUX) { delete m.val[t.dataset.id]; t.value = st.D[cleConso()].lignes.find(l => l.id === +t.dataset.id).propose; } else { m.val[t.dataset.id] = r2(+val); m.pris[t.dataset.id] = true; } rendreEnPlace(); } break;
      case 'invStock': if (m) { m.stock = t.checked; rendre(); } break;
      case 'pris': st.pris[t.dataset.id] = t.checked; rendreEnPlace(); break;
      case 'rcQ': m.lignes[+t.dataset.id].q = Math.max(0, +val || 0); if (change) { rendreEnPlace(); } break;
      case 'rcNote': m.note = val; break;
      case 'liF': m.lignes.forEach(l => { if (!l.fournisseur || l.fournisseur === m.f) { l.fournisseur = val; } }); m.f = val; rendre(); break;
      case 'liDate': m.lignes.forEach(l => { if (!l.date || l.date === m.date) { l.date = val; } }); m.date = val; if (change) { rendre(); } break;
      case 'liMat': Object.assign(m.lignes[+t.dataset.id], { matiere: val, unite: '' }); rendre(); break;
      case 'liFl': m.lignes[+t.dataset.id].fournisseur = val; rendre(); break;
      case 'liDl': m.lignes[+t.dataset.id].date = val; break;
      case 'liU': m.lignes[+t.dataset.id].unite = val; rendre(); break;
      case 'liCom': m.lignes[+t.dataset.id].commentaire = val; break;
      case 'nfTva': case 'nfNom': case 'nfRue': case 'nfNumero': case 'nfCp': case 'nfVille': case 'nfEmail': case 'nfTel': case 'nfSite': case 'nfIban': case 'nfMoTemps': case 'nfMoTaux': case 'nfNote': {
        const k = { nfTva: 'tva', nfNom: 'nom', nfRue: 'rue', nfNumero: 'numero', nfCp: 'cp', nfVille: 'ville', nfEmail: 'email', nfTel: 'tel', nfSite: 'site', nfIban: 'iban', nfMoTemps: 'moTemps', nfMoTaux: 'moTaux', nfNote: 'note' }[c], avant = !!m.nf[k];
        // « Chercher » et « Ajouter le fournisseur » s'activent en place : redessiner à la première lettre du n° de TVA ou du nom
        m.nf[k] = val; if (avant !== !!val && (k === 'tva' || k === 'nom')) { nfBoutons(m.nf); } break;
      }
      case 'liColis': m.lignes[+t.dataset.id].colis = val; libreEtat(m, +t.dataset.id); break;
      case 'liTaille': m.lignes[+t.dataset.id].taille = val; libreEtat(m, +t.dataset.id); break;
      case 'liPrix': m.lignes[+t.dataset.id].prix = val; libreEtat(m, +t.dataset.id); break;
      case 'hpF': st.hp.f = val; st.hp.cmd = ''; rendre(); break;
      case 'hpCmd': st.hp.cmd = val; break;
      case 'hpTexte': st.hp.texte = val; break;
      case 'hpPhoto': {
        const h = m && m.photos ? m : st.hp, max = h === m ? 4 : 2, trop = (t.files || []).length > max - h.photos.length;
        h.err = trop ? (max === 4 ? 'Quatre' : 'Deux') + ' photos au plus : les suivantes n’ont pas été ajoutées.' : null;
        Promise.all(Array.from(t.files || []).slice(0, max - h.photos.length).map(f => photoReduite(f).then(u => { if (h.photos.length < max) { h.photos.push(u); } }).catch(e => { h.err = e.message; }))).then(rendre);
        break;
      }
    }
  }
  // Échap ferme la fenêtre ouverte, où que soit le focus, sauf pendant un envoi (comme commandes.js ; écouté une fois, sur le
  document.addEventListener('keydown', ev => {
    if (ev.key === 'Escape' && st.mo && !st.mo.busy && st.el && document.body.contains(st.el)) { st.mo = null; rendre(); }
  });
  /** Le lecteur de codes-barres tape le code puis Entrée : chaque Entrée ajoute un colis. */
  function touche(ev) {
    if (ev.key !== 'Enter' || !ev.target || ev.target.id !== 'ach-code') { return; }
    ev.preventDefault();
    const c = ev.target.value.trim();
    if (c.length >= 3) { st.inv.codes.push(c); st.inv.lus = null; invGarder(); }
    ev.target.value = ''; rendre();
    const i = st.el.querySelector('#ach-code'); if (i) { i.focus(); }
  }
  function codesReconnaitre() {
    const v = st.inv; v.lecture = true; rendre();
    post('codes', { codes: v.codes }).then(d => {
      v.lus = d.matieres; v.inconnus = d.inconnus || [];
      invGarder(); st.msg = { texte: d.matieres.length + ' ' + pl(d.matieres.length, 'matière reconnue', 'matières reconnues') + ' : le résumé les montre avant de valider.' };
    }).catch(e => { st.msg = { err: e.message, corps: e.corps || null }; }).finally(() => { v.lecture = false; rendre(); });
  }
  /* La photo d'un code-barres, lue sur l'appareil par zxing (le lecteur des réclamations, chargé au premier usage). */
  let zx = null;
  function lecteur() {
    if (!zx) {
      zx = new Promise((ok, ko) => {
        if (window.ZXingWASM) { ok(window.ZXingWASM); return; }
        const s = document.createElement('script'); s.src = ZX + 'zxing-reader.js';
        s.onload = () => { try { const Z = window.ZXingWASM; Z.prepareZXingModule({ overrides: { locateFile: (p, pre) => p.endsWith('.wasm') ? new URL(ZX + p, location.href).href : pre + p } }); ok(Z); } catch (e) { ko(e); } };
        s.onerror = () => ko(new Error('Le lecteur de code-barres ne s’est pas chargé.'));
        document.head.appendChild(s);
      });
      zx.catch(() => { zx = null; });
    }
    return zx;
  }
  function pixels(f) {
    return new Promise((ok, ko) => {
      const u = URL.createObjectURL(f), img = new Image();
      img.onload = () => { const k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight)), cv = document.createElement('canvas'); cv.width = Math.max(1, Math.round(img.naturalWidth * k)); cv.height = Math.max(1, Math.round(img.naturalHeight * k)); const x = cv.getContext('2d'); x.drawImage(img, 0, 0, cv.width, cv.height); URL.revokeObjectURL(u); ok(x.getImageData(0, 0, cv.width, cv.height)); };
      img.onerror = () => { URL.revokeObjectURL(u); ko(new Error('photo illisible')); };
      img.src = u;
    });
  }
  function codeDePhoto(f) {
    Promise.all([lecteur(), pixels(f)]).then(([Z, px]) => Z.readBarcodes(px, { tryHarder: true, tryRotate: true, tryDownscale: true, maxNumberOfSymbols: 1 }))
      .then(res => { const r = (res || []).find(x => x && x.text && x.isValid !== false); if (!r) { st.msg = { err: 'Aucun code-barres lu sur la photo : reprenez-la de plus près, bien à plat.' }; } else { st.inv.codes.push(r.text.trim()); st.inv.lus = null; invGarder(); st.msg = { texte: 'Code ' + r.text.trim() + ' ajouté.' }; } rendre(); })
      .catch(e => { st.msg = { err: e.message }; rendre(); });
  }
  /** Une photo réduite (1 600 px, JPEG) en data-URL, pour la réclamation. */
  function photoReduite(f) {
    return new Promise((ok, ko) => {
      const u = URL.createObjectURL(f), img = new Image();
      img.onload = () => { const k = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight)), cv = document.createElement('canvas'); cv.width = Math.round(img.naturalWidth * k); cv.height = Math.round(img.naturalHeight * k); cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height); URL.revokeObjectURL(u); ok(cv.toDataURL('image/jpeg', 0.85)); };
      img.onerror = () => { URL.revokeObjectURL(u); ko(new Error('Cette image n’a pas pu être lue : choisissez un fichier JPEG, PNG ou WebP.')); };
      img.src = u;
    });
  }

  window.DashAchats = {
    racine(shop, o) {
      o = o || {};
      st.api = o.apiBase || st.api; st.aller = o.aller || st.aller; st.onCompte = o.onCompte || st.onCompte; st.onOnglet = o.onOnglet || st.onOnglet;
      const page = PAGES.includes(o.page) ? o.page : 'matieres', neuf = !st.el || st.shop !== String(shop);
      if (neuf) {
        Object.assign(st, { shop: String(shop), D: {}, err: {}, lit: {}, msg: null, mo: null, q: '', four: '', ouv: {}, plus: {}, tarF: 0, rec: null, detail: null, nv: null, inv: null, hist: null, hp: null, matF: 0, nR: 50, suivi: null, tous: false, pris: {}, src: '', lot: 0, lotF: 0, iq: '' });
        st.el = document.createElement('div'); st.el.className = 'ach-module';
        st.el.addEventListener('click', geste); st.el.addEventListener('keydown', touche);
        st.el.addEventListener('error', ev => { const i = ev.target; if (i.nodeName === 'IMG' && i.closest('.ach-tuile')) { photosMortes.add(i.getAttribute('src')); rendreEnPlace(); } }, true);
        // Une liste, une case ou un fichier rendent « input » puis « change » pour un même geste : seul le « change » est lu
        st.el.addEventListener('input', ev => { if (!unGeste(ev.target)) { saisie(ev); } }); st.el.addEventListener('change', saisie);
      }
      st.tel = !!o.telephone;
      const L = ONGLETS[page].map(x => x[0]);
      let onglet = st.tel && page === 'stock' ? 'inventaire' : L.includes(o.onglet) ? o.onglet : (page === st.page && L.includes(st.onglet) ? st.onglet : L[0]);
      if (o.intention && o.intention.mode) { st.mode = o.intention.mode; }
      // Depuis l'Opérationnel ou Nouvelle commande : le filtre du stock à ouvrir.
      if (o.intention && o.intention.filtre) { st.stF = o.intention.filtre; }
      if (o.intention && o.intention.onglet && L.includes(o.intention.onglet)) { onglet = o.intention.onglet; }
      // Depuis la notification « nouveaux prix » (barre du haut) : le changement de prix, dans Tarifs.
      if (o.intention && +o.intention.lot > 0) { st.lot = +o.intention.lot; st.lotF = 0; }
      if (page !== st.page || onglet !== st.onglet) { st.msg = null; st.mo = null; st.q = ''; }
      st.page = page; st.onglet = onglet;
      if (st.onOnglet) { st.onOnglet(onglet); }
      rendre(); charger(false);
      return st.el;
    },
    relire() { if (st.el) { st.D = {}; st.err = {}; rendre(); charger(true); } },
    onglets: page => (ONGLETS[page] || []).map(x => x[0]),
  };
})();
