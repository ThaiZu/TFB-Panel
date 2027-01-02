/* The figures of the shop: the day, the week, the month, the year, idle times and Products › Développement.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js, the same views); panel.js gives it its connection. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const $ = document.createElement('div');
  /** Today in Brussels, as the server counts it. */
  const AUJ = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Brussels', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
  const garde = (cle, permis, defaut) => { try { const v = localStorage.getItem(cle); return permis.includes(v) ? v : defaut; } catch (e) { return defaut; } };
  const retenir = (cle, v) => { try { localStorage.setItem(cle, v); } catch (e) { /* storage refused: the choice lasts until the page is left */ } };
  const S = { shop: null, nom: '', api: '', aller: null, vue: 'ops', date: AUJ, lu: null,
    res: {}, st: {}, aux: {}, enCours: {}, err: {}, relances: {},
    heure: null, jourH: null, mode: 'moy', perCol: 'ca', perOuvert: false, cOuv: {}, cVue: garde('db.cVue', ['treemap', 'promo'], 'liste'),
    calVal: garde('db.calVal', ['att', 'cli'], 'ca'), opPro: garde('db.opPro', ['combi'], 'sep'), tmSeuil: +garde('db.tmSeuil', ['5', '15'], '10'),
    s12m: undefined, anm: undefined,
    stockOuvert: false, invOuvert: false, proOuvert: false, coCanal: null, anQ: null, anPli: {},
    opVitTout: false, opVie: 'S', opOuv: {}, eqOuvert: false, eqSel: null, eqDeplie: null,
    /** On a phone (phone.js): what draws the page, and what follows its date. */
    tel: null };
  const nomShop = () => S.nom;
  const annonce = (titre, texte) => `<section class="card sd-soon-card" aria-disabled="true"><h2>${titre} <small>en construction</small></h2><p>${texte}</p></section>`;

  const nf = (n, d) => Number(n).toLocaleString('fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d });
  const fE = n => n == null ? '—' : nf(Math.round(n) || 0, 0) + ' €';
  const fK = n => n == null ? '—' : (Math.abs(n) >= 10000 ? Number(n / 1000).toLocaleString('fr-BE', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) + ' k€' : fE(n));
  const fU = n => n == null ? '—' : nf(n, 2) + ' €';
  const fP = n => n == null ? '—' : nf(n, 1) + ' %';
  const fP0 = n => n == null ? '—' : nf(Math.round(n), 0) + ' %';
  const fS = n => n == null ? '—' : (n >= 0 ? '+ ' : '− ') + fE(Math.abs(n));
  const fSK = n => n == null ? '—' : (n >= 0 ? '+ ' : '− ') + fK(Math.abs(n));
  const fN = n => n == null ? '—' : nf(Math.round(n), 0);
  const coul = n => n == null ? 'mu' : (n >= 0 ? 'ok' : 'ko');
  const fD = d => d ? d.slice(8, 10) + '/' + d.slice(5, 7) : '';
  const fDL = d => { if (!d) { return ''; } const t = new Date(d + 'T12:00:00'); return t.toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); };
  const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  const MOIS_C = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  function cleRes() { return S.vue + '|' + S.date; }
  function dateH() { return S.vue === 'jour' && S.jourH ? S.jourH : S.date; }
  function cleSt() { return S.shop + '|' + (S.vue === 'ops' ? 'jour' : S.vue) + '|' + dateH(); }
  function annee() { return +S.date.slice(0, 4); }
  function trimestre() { return Math.floor((+S.date.slice(5, 7) - 1) / 3) + 1; }
  function bornes() {
    const t = new Date(S.date + 'T12:00:00');
    if (S.vue === 'semaine') { const j = (t.getDay() + 6) % 7; const du = new Date(t); du.setDate(t.getDate() - j); const au = new Date(du); au.setDate(du.getDate() + 6); return [du.toISOString().slice(0, 10), au.toISOString().slice(0, 10)]; }
    const du = S.date.slice(0, 8) + '01'; const fin = new Date(t.getFullYear(), t.getMonth() + 1, 0, 12); return [du, fin.toISOString().slice(0, 10)];
  }
  function clePerf() { return 'perf|' + annee() + '|' + S.shop; }
  function cheminPerf() { return '/stores/perf?granularite=mois&annees=' + (annee() - 1) + ',' + annee() + '&pro=' + encodeURIComponent(S.shop); }
  function magasin(d) {
    if (!d || !Array.isArray(d.magasins)) { return null; }
    return d.magasins.find(m => String(m.shopId) === String(S.shop)) || null;
  }
  function libPeriode() {
    if (S.vue === 'jour') { return fDL(S.date); }
    if (S.vue === 'ops') { return (S.date === AUJ ? 'la journée en cours · ' : 'la journée · ') + fDL(S.date); }
    if (S.vue === 'production') { return 'production · ' + fDL(S.date); }
    if (S.vue === 'annee') { return 'année ' + annee(); }
    const d = S.res[cleRes()];
    if (S.vue === 'semaine') { return d && d.du ? 'semaine du ' + fD(d.du) + ' au ' + fD(d.au) : 'semaine'; }
    const t = new Date(S.date + 'T12:00:00');
    return MOIS[t.getMonth()] + ' ' + t.getFullYear();
  }
  const fPc = p => nf(p, Math.abs(p - Math.round(p)) < 0.05 ? 0 : 1) + ' %';
  const iso = d => d.toISOString().slice(0, 10);
  function rendStock(o) {
    const E = stockEtat();
    if (E && !E.indispo && !E.n) { return ''; }        // pas d'inventaire : on se tait
    const al = E && !E.indispo ? E.alertes : 0;
    const vieux = E && !E.indispo && E.vieux;
    const neutre = !!(o && o.neutre && (al || vieux));
    const cls = neutre ? ' neutre' : (al ? ' ko' : (vieux ? ' wa' : (E && !E.indispo ? ' ok' : ' mu')));
    const titre = neutre ? 'Stock du magasin' : al ? al + ' référence' + (al > 1 ? 's' : '') + ' sous le minimum'
      : (vieux ? 'Inventaire non recompté depuis ' + E.jours + ' jours'
        : (E && !E.indispo ? 'Stock au complet' : 'Stock'));
    return `<div class="db-stbar${cls}${S.stockOuvert ? ' ouv' : ''}">
      ${neutre ? '' : `<span class="ic" data-stdrop="1">${al ? '!' : (vieux ? '…' : (E && !E.indispo ? '✓' : '·'))}</span>`}
      <span class="t" data-stdrop="1">${titre}<small>${stockSous(E)}</small></span>
      ${al && !neutre ? `<span class="chips" data-stdrop="1">${E.ruptures ? `<span class="ch ko">${E.ruptures} à zéro</span>` : ''}${E.negatifs ? `<span class="ch ko">${E.negatifs} négatif${E.negatifs > 1 ? 's' : ''}</span>` : ''}</span>` : ''}
      <span class="sp"></span>
      ${E && !E.indispo ? `<span class="dr" data-stdrop="1">${S.stockOuvert ? 'replier ▴' : 'la liste ▾'}</span>` : ''}
    </div>${S.stockOuvert && E && !E.indispo ? `<div class="db-stdl">${stockTiroir(E)}</div>` : ''}`;
  }
  const STOCK_VIEUX = 7;
  function stockEtat() {
    const d = S.aux['stock|' + S.shop];
    if (!d) { return null; }
    if (d.indispo) { return { indispo: true, motif: d.motif || 'TF Buddy ne répond pas' }; }
    const L = Array.isArray(d.lignes) ? d.lignes : [];
    // « Zéro alerte » sur un inventaire non recompté depuis trois semaines
    // n'est pas une bonne nouvelle, c'est une inconnue : on compte les jours
    // et l'écran ne dit « au complet » que si le comptage est frais.
    const der = d.dernierComptage || '';
    const jours = der ? Math.floor((Date.now() - new Date(der.replace(' ', 'T')).getTime()) / 86400000) : null;
    return { n: d.references || L.length, alertes: d.alertes || 0, ruptures: d.ruptures || 0,
      negatifs: d.negatifs || 0, dernier: der, jours: jours, vieux: jours != null && jours > STOCK_VIEUX,
      quand: d.quand || '', lignes: L };
  }
  const fQ = (v, u) => (Math.abs(v) >= 100 ? nf(v, 0) : nf(v, v % 1 ? 2 : 0)) + (u ? ' ' + u : '');
  function stockTiroir(E) {
    const L = E.lignes.slice();
    const A = L.filter(x => x.alerte).sort((a, b) => (a.stock < 0 ? 0 : 1) - (b.stock < 0 ? 0 : 1) || String(a.categorie || '').localeCompare(String(b.categorie || '')) || String(a.ref || '').localeCompare(String(b.ref || '')));
    const R = L.filter(x => !x.alerte).sort((a, b) => String(a.categorie || '').localeCompare(String(b.categorie || '')) || String(a.ref || '').localeCompare(String(b.ref || '')));
    if (!L.length) { return '<div class="db-stvide">L’inventaire ne rend aucune référence.</div>'; }
    const ligne = x => `<div class="tr${x.stock < 0 ? ' neg' : ''}">
        <span class="r">${esc(x.ref)}</span><span class="c">${esc(x.categorie)}</span>
        <span class="v ${x.alerte ? (x.stock <= 0 ? 'ko' : 'wa') : ''}">${fQ(x.stock, x.unite)}</span>
        <span class="v mu">${x.mini ? fQ(x.mini, x.unite) : '—'}</span>
        <span class="v">${x.manque ? '− ' + fQ(x.manque, x.unite) : '—'}</span>
        <span class="c mu">${esc(x.modif ? fD(x.modif.slice(0, 10)) : '—')}</span></div>`;
    let cat = null, corps = '';
    if (A.length) { corps += `<div class="grp ko">En alerte · ${fN(A.length)}</div>` + A.map(ligne).join(''); }
    R.forEach(x => { if (x.categorie !== cat) { cat = x.categorie; corps += `<div class="grp">${esc(cat || 'Sans catégorie')} · ${fN(R.filter(y => y.categorie === cat).length)}</div>`; } corps += ligne(x); });
    return `<div class="db-stt"><div class="db-stdef"><div class="th"><span>Référence</span><span>Catégorie</span><span>Stock</span><span>Minimum</span><span>Manque</span><span>Compté le</span></div>
      ${corps}</div></div>
      <div class="db-stvide">${fN(L.length)} référence${L.length > 1 ? 's' : ''} · ${A.length ? fN(A.length) + ' en alerte' : 'aucune sous son minimum'}${E.dernier ? ' · dernier comptage le ' + esc(fD(E.dernier.slice(0, 10))) + ' à ' + esc(E.dernier.slice(11, 16)) : ''}</div>`;
  }
  function stockSous(E) {
    if (!E) { return 'lecture de l’inventaire…'; }
    if (E.indispo) { return esc(E.motif); }
    return E.n + ' référence' + (E.n > 1 ? 's' : '') + ' à l’inventaire'
      + (E.dernier ? ' · dernier comptage le ' + fD(E.dernier.slice(0, 10))
          + (E.jours != null ? ', il y a ' + (E.jours === 0 ? 'moins d’un jour' : E.jours + ' jour' + (E.jours > 1 ? 's' : '')) : '') : '');
  }
  function panDe(m) {
    if (!m) { return { v: null, base: null }; }
    return m.panierBase ? { v: m.panierRetenu, base: m.panierBase } : { v: m.panier, base: null };
  }
  const panSous = base => base === 'comptoir' ? 'hors clients pro' : (base === 'total' ? 'tickets pro pas encore lus' : '');
  const panTxt = (P, mot) => P.v == null ? '' : (mot === false ? '' : 'panier ') + fU(P.v) + (P.base === 'comptoir' ? ' hors pro' : (P.base === 'total' ? ' (pro compris)' : ''));
  const PAN_TH = 'hors clients pro quand leurs tickets sont lus ; en gris, clients pro compris (tickets pro pas encore lus)';
  const panTd = P => `<td${P.base === 'total' ? ' class="mu" title="tickets pro pas encore lus : clients pro compris"' : (P.base === 'comptoir' ? ' title="hors clients pro"' : '')}>${P.v == null ? '—' : fU(P.v)}</td>`;
  function panReseau(R, base) {
    if (!R) { return null; }
    return base === 'comptoir' ? (R.panierComptoir != null ? R.panierComptoir : null) : (R.panier || null);
  }
  function panPaire(a, b) {
    const lu = x => !!x && x.caC != null && x.tkC != null;
    const comptoir = lu(a) && lu(b);
    const p = x => !x ? null : (comptoir ? (x.tkC > 0 ? x.caC / x.tkC : null) : (x.tk > 0 ? x.ca / x.tk : null));
    return { a: p(a), b: p(b), base: a && b ? (comptoir ? 'comptoir' : 'total') : null };
  }
  const coPer = () => S.vue === 'semaine' || S.vue === 'mois';
  const perLib = () => S.vue === 'jour' ? 'la journée' : (S.vue === 'semaine' ? 'la semaine' : 'le mois');
  function cleCanaux() { return 'canaux|' + S.shop + '|' + (coPer() ? bornes().join('|') : S.date); }
  function cheminCanaux() { if (!coPer()) { return '/exploitation/canaux?shop=' + encodeURIComponent(S.shop) + '&date=' + S.date; } const [du, au] = bornes(); return '/exploitation/canaux?shop=' + encodeURIComponent(S.shop) + '&du=' + du + '&au=' + au; }
  function canauxData() { const C = S.aux[cleCanaux()]; return C && !C.error && (coPer() ? C.periode : C.jour) ? C : null; }
  const CANAL = { compt: ['Comptoir', 'c'], comptoir: ['Comptoir', 'c'], cc: ['Click & collect', 'w'], liv: ['Livraison', 'l'], webshop: ['Webshop', 'w'] };
  const canalTag = k => { const c = CANAL[k] || [k, 'c']; return `<span class="co-mode ${c[1]}">${esc(c[0])}</span>`; };
  const STATUT_CO = { 'remise': 'ok', 'livrée': 'ok', 'en route': 'enc', 'prête': 'enc', 'en préparation': 'att', 'à préparer': 'att' };
  const JOURS_CO = ['di', 'lu', 'ma', 'me', 'je', 've', 'sa'];
  const ceJour = () => S.date === AUJ ? 'aujourd’hui' : 'ce jour';
  function canauxCorps(C) {
    const per = coPer(), mois = S.vue === 'mois', J = per ? C.periode : C.jour;
    const serie = C.serie || [], max = Math.max(1, ...serie.map(s => (s.comptoir || 0) + s.cc + s.liv));
    const Q = per ? J : (C.quatorze || {});
    const piles = `<div class="co-pile">${serie.map(s => { const d = new Date(s.j + 'T12:00:00').getDay(), we = d === 0 || d === 6; const h = v => (100 * (v || 0) / max).toFixed(1) + '%'; const t = (s.comptoir || 0) + s.cc + s.liv; return `<span class="${we ? 'we' : ''}${s.lu ? '' : ' na'}" title="${fD(s.j)} · ${s.lu ? fE(t) + ' dont webshop ' + fE(s.cc + s.liv) : (s.j > AUJ ? 'à venir' : 'caisse non lue') + (s.cc + s.liv ? ' · webshop ' + fE(s.cc + s.liv) : '')}"><i class="c" style="height:${h(s.comptoir)}"></i><i class="w" style="height:${h(s.cc)}"></i><i class="l" style="height:${h(s.liv)}"></i></span>`; }).join('')}</div>
      <div class="co-axe${serie.length > 20 ? ' dense' : ''}">${serie.map(s => { const d = new Date(s.j + 'T12:00:00'); const we = d.getDay() === 0 || d.getDay() === 6; return `<span class="${we ? 'we' : ''}">${mois ? d.getDate() : JOURS_CO[d.getDay()] + ' ' + d.getDate()}</span>`; }).join('')}</div>
      <div class="db-leg" style="padding:8px 0 0"><span><i style="background:var(--faint)"></i>comptoir</span><span><i style="background:var(--canal-web)"></i>click &amp; collect</span><span><i style="background:#0f3b5c"></i>livraison</span><span style="margin-left:auto">${per ? perLib() : '14 jours'} : <b>${fE(Q.webshop || 0)}</b> de webshop sur ${fE(Q.total || 0)}</span></div>`;
    const L = C.liste || [];
    let table, titre;
    if (!per) {
      titre = `Les commandes ${S.date === AUJ ? 'du jour' : 'de ce jour'} — comptoir et webshop`;
      table = L.length ? `<table class="db-pro-tab co-tab" style="margin:6px 0 0;width:100%"><thead><tr><th>Retrait</th><th>Canal</th><th class="n">Articles</th><th class="n">Montant</th><th></th></tr></thead><tbody>${L.map(c => `<tr><td class="mu">${esc(c.heure)}</td><td>${canalTag(c.canal)}</td><td class="n">${c.articles == null ? '—' : nf(c.articles, 0)}</td><td class="n">${fU(c.montant)}</td><td><span class="co-st ${STATUT_CO[c.statut] || ''}">${esc(c.statut)}</span></td></tr>`).join('')}</tbody></table>` : `<div class="db-mini" style="margin-top:8px">Aucune commande ${ceJour()} : ni précommande au comptoir, ni webshop.</div>`;
    } else if (!mois) {
      // La semaine : une ligne par jour, les jours à venir avec ce qui est déjà pris.
      titre = 'Les commandes de la semaine — jour par jour';
      const PJ = C.parJour || [];
      table = `<table class="db-pro-tab co-tab" style="margin:6px 0 0;width:100%"><thead><tr><th>Jour</th><th class="n">Commandes</th><th class="n">Click &amp; collect</th><th class="n">Livraison</th><th class="n">À préparer</th></tr></thead><tbody>${PJ.map(p => { const d = new Date(p.j + 'T12:00:00'); const av = p.j > AUJ; return `<tr${av ? ' style="opacity:.65"' : ''}><td class="${av ? 'mu' : ''}">${JOURS_C[d.getDay()]} ${fD(p.j)}${av ? ' <span class="mu">· à venir</span>' : ''}</td><td class="n">${p.n ? '<b>' + p.n + '</b>' + (p.compt ? ' <span class="mu">dont ' + p.compt + ' comptoir</span>' : '') : '<span class="mu">—</span>'}</td><td class="n">${p.ccN ? p.ccN + ' · ' + fE(p.cc) : '<span class="mu">—</span>'}</td><td class="n">${p.livN ? p.livN + ' · ' + fE(p.liv) : '<span class="mu">—</span>'}</td><td class="n">${p.aPreparer ? '<b class="att">' + p.aPreparer + '</b>' : '<span class="mu">—</span>'}</td></tr>`; }).join('')}</tbody></table>`;
    } else {
      // Le mois : une ligne par semaine.
      titre = 'Les commandes du mois — semaine par semaine';
      const PS = C.parSemaine || [];
      table = PS.length ? `<table class="db-pro-tab co-tab" style="margin:6px 0 0;width:100%"><thead><tr><th>Semaine du</th><th class="n">Comptoir</th><th class="n">Click &amp; collect</th><th class="n">Livraison</th><th class="n">Webshop</th></tr></thead><tbody>${PS.map(w => { const av = w.du > AUJ; return `<tr${av ? ' style="opacity:.65"' : ''}><td>${fD(w.du)}${av ? ' <span class="mu">· à venir</span>' : (w.joursLus < 7 && w.au >= AUJ ? ' <span class="mu">· en cours</span>' : '')}</td><td class="n">${w.joursLus ? fE(w.comptoir) : '<span class="mu">—</span>'}</td><td class="n">${w.ccN ? w.ccN + ' · ' + fE(w.cc) : '<span class="mu">—</span>'}</td><td class="n">${w.livN ? w.livN + ' · ' + fE(w.liv) : '<span class="mu">—</span>'}</td><td class="n">${w.part != null && w.joursLus ? fP(w.part) : '<span class="mu">—</span>'}</td></tr>`; }).join('')}</tbody></table>` : '';
    }
    const nW = J.cc.n + J.liv.n, nTot = per ? (C.nCommandes || 0) : L.length, nC = nTot - (C.nWebshop || 0);
    const AV = per ? C.aVenir : C.demain, avLib = per ? 'à venir : ' : 'demain : ';
    const pied = [nTot ? nTot + ' commande' + (nTot > 1 ? 's' : '') + (per ? ' sur ' + perLib() : '') + (nC ? ' dont ' + nC + ' au comptoir' : '') : (per ? 'aucune commande sur ' + perLib() : ''), nW ? 'webshop ' + fE(J.webshop) : '', C.aPreparer ? `<b>${C.aPreparer} à préparer</b>` : '', AV && AV.n ? avLib + AV.n + ' commande' + (AV.n > 1 ? 's' : '') + ' déjà prise' + (AV.n > 1 ? 's' : '') + ' (' + fE(AV.ca) + ')' : ''].filter(Boolean).join(' · ');
    // En vue Jour, rien que le jour : pas de série sur 14 jours.
    const gauche = per ? `<div><span class="db-lab">${(mois ? 'Le mois' : 'La semaine') + ' — jour par jour, par canal'}</span>${piles}</div>` : '';
    return `<div class="co-corps${per ? '' : ' un'}">${gauche}<div><span class="db-lab">${titre}</span>${per ? '' : `<span class="db-cdr db-cdr-inl" data-cmdliste="1">${S.cmdListeOuvert ? 'replier ▴' : 'voir les commandes ▾'}</span>`}${per || S.cmdListeOuvert ? table : ''}${pied ? `<div class="db-mini" style="margin-top:8px">${pied}</div>` : ''}</div></div>`;
  }
  function canauxCarte(m, C) {
    if (S.vue === 'mois') { return canauxMoisCarte(m, C); }
    const per = coPer(), J = per ? C.periode : C.jour, P = per ? null : proData(), PJ = P ? P.jour : null;
    const ouvert = !per && !!S.proOuvert, lue = J.joursLus > 0;
    const comptoir = lue ? J.comptoir : null, cc = J.cc, liv = J.liv, total = (comptoir || 0) + J.webshop;
    const pct = v => total > 0 ? 100 * v / total : 0;
    const caPro = m && m.caPro != null ? m.caPro : (PJ ? PJ.caPro : null), tkPro = m && m.ticketsPro != null ? m.ticketsPro : (PJ ? PJ.ticketsPro : null);
    const pro = !!(PJ && PJ.ticketsPro) || !!(m && m.ticketsPro > 0);
    // La part du pro dans le CA total : celle du Résultat quand il l'a comptée, sinon sur le total des canaux.
    const partPro = m && m.partPro != null ? m.partPro : (caPro != null && total > 0 ? Math.round(1000 * caPro / total) / 10 : null);
    const L = C.liste || [], nSt = (canal, st) => L.filter(c => c.canal === canal && c.statut === st).length;
    const bascule = per ? '' : `<span class="db-cdr" style="padding:0;margin-left:auto;white-space:nowrap">${ouvert ? 'replier ▴' : 'détail des clients pro ▾'}</span>`;
    const deplie = ouvert ? `<div class="db-split-det">${proCarte('detail')}</div>` : '';
    const X = per ? splitDe(m) : null;
    const mini = 'comptoir = tickets caisse (dont clients pro) · click & collect = commande webshop retirée en boutique · livraison = commande webshop livrée'
      + (per && J.joursEcoules && J.joursLus < J.joursEcoules ? ' · caisse lue sur ' + J.joursLus + ' jour' + (J.joursLus > 1 ? 's' : '') + ' sur ' + J.joursEcoules : '');
    const bar = lue && total > 0 ? `<div class="db-split-bar" title="comptoir ${fP(pct(comptoir))} · click & collect ${fP(pct(cc.ca))} · livraison ${fP(pct(liv.ca))}"><i class="c" style="width:${pct(comptoir).toFixed(1)}%"></i><i class="w" style="width:${pct(cc.ca).toFixed(1)}%"></i><i class="l" style="width:${pct(liv.ca).toFixed(1)}%"></i></div>` : '';
    const proLu = caPro != null && tkPro != null && (!per || !!(m && m.proComplet)), tkHP = proLu ? J.tickets - tkPro : null;
    const panC = proLu ? (tkHP > 0 ? 'panier ' + fU(Math.max(0, comptoir - caPro) / tkHP) + ' hors pro' : '') : (J.tickets ? 'panier ' + fU(comptoir / J.tickets) : '');
    const sC = lue ? [fP(pct(comptoir)) + ' du CA', fN(J.tickets) + ' ticket' + (J.tickets > 1 ? 's' : ''), panC].filter(Boolean).join(' · ')
      + (caPro != null && tkPro ? `<br>dont clients pro <b>${fE(caPro)}</b> (${fN(tkPro)} ticket${tkPro > 1 ? 's' : ''}${PJ && PJ.aFacturer ? ', à facturer ' + fE(PJ.aFacturer) : ''})${partPro != null ? ' · ' + proPart(partPro, per) : ''}` : (X && X.manque ? '<br>' + esc(X.manque) : '')) : 'caisse pas encore lue';
    const sW = cc.n ? [fP(pct(cc.ca)) + ' du CA', cc.n + ' commande' + (cc.n > 1 ? 's' : ''), 'panier ' + fU(cc.ca / cc.n)].join(' · ') + (per ? '' : '<br>' + [nSt('cc', 'remise') ? `<b>${nSt('cc', 'remise')} remise${nSt('cc', 'remise') > 1 ? 's' : ''}</b>` : '', nSt('cc', 'prête') ? nSt('cc', 'prête') + ' prête' + (nSt('cc', 'prête') > 1 ? 's' : '') : '', nSt('cc', 'à préparer') + nSt('cc', 'en préparation') ? (nSt('cc', 'à préparer') + nSt('cc', 'en préparation')) + ' à préparer' : ''].filter(Boolean).join(' · ')) : 'aucune commande ' + (per ? 'sur ' + perLib() : ceJour());
    const sL = liv.n ? [fP(pct(liv.ca)) + ' du CA', liv.n + ' commande' + (liv.n > 1 ? 's' : ''), 'panier ' + fU(liv.ca / liv.n)].join(' · ') + (per ? '' : '<br>' + [nSt('liv', 'livrée') ? `<b>${nSt('liv', 'livrée')} livrée${nSt('liv', 'livrée') > 1 ? 's' : ''}</b>` : '', nSt('liv', 'en route') ? nSt('liv', 'en route') + ' en route' : ''].filter(Boolean).join(' · ')) : 'aucune livraison ' + (per ? 'sur ' + perLib() : ceJour());
    return `<div class="db-card db-split co${pro ? ' on' : ''}"><div class="ct"${per ? '' : ' data-prodrop="1" style="cursor:pointer"'}><span class="db-lab">Commandes et canaux — ${perLib()}</span><span class="db-mini">${esc(mini)}</span>${bascule}</div>${bar}
      <div class="db-split-g co3"><div class="c"><div class="k">Comptoir</div><div class="v">${comptoir != null ? fK(comptoir) : '—'}</div><div class="s">${sC}</div></div>
      <div class="w"><div class="k">Click &amp; collect</div><div class="v">${fK(cc.ca)}</div><div class="s">${sW}</div></div>
      <div class="l"><div class="k">Livraison</div><div class="v">${fK(liv.ca)}</div><div class="s">${sL}</div></div></div>${canauxCorps(C)}${deplie}</div>`;
  }
  function cleCanM() { return 'canM|' + S.shop + '|' + S.date.slice(0, 7); }
  function cheminCanM() { return '/exploitation/canaux-mois?shop=' + encodeURIComponent(S.shop) + '&mois=' + S.date.slice(0, 7) + '&n=6'; }
  function canMData() { const H = S.aux[cleCanM()]; return H && !H.error && Array.isArray(H.historique) ? H : null; }
  const CANAUX_M = [['c', 'Comptoir', '#B8B2A8', 'c'], ['p', 'Clients pro — B2B', '#3f7a52', 'b'], ['w', 'Click &amp; collect', '#1B6FA8', 'w'], ['l', 'Livraison', '#0f3b5c', 'l']];
  const MOIS_FR = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  const moisNom = ym => MOIS_FR[+ym.slice(5, 7) - 1];
  const moisCourt = ym => { const n = moisNom(ym); return n.length > 5 ? n.slice(0, 4) + '.' : n; };
  function valMois(k, h) {
    if (k === 'c') { return h.comptoir == null || h.pro == null ? null : h.comptoir - h.pro; }
    return k === 'p' ? h.pro : (k === 'w' ? h.cc : h.liv);
  }
  function valJour(k, x) {
    if (k === 'c') { return x.comptoir == null ? null : x.comptoir - (x.pro || 0); }
    return k === 'p' ? x.pro : (k === 'w' ? x.cc : x.liv);
  }
  function cumulCanal(k, L) {
    const out = []; let t = 0;
    (L || []).forEach(x => {
      const v = valJour(k, x);
      if (v == null || x.j > AUJ) { return; }
      t += v; out.push([+x.j.slice(8, 10), t]);
    });
    return out;
  }
  function ecartCanal(k, H) {
    const c = cumulCanal(k, H.jours.courant), p = cumulCanal(k, H.jours.precedent);
    if (!c.length || !p.length) { return null; }
    const d = c[c.length - 1][0], cour = c[c.length - 1][1];
    const enCours = (H.historique[H.historique.length - 1] || {}).enCours;
    const avant = enCours ? (p.filter(x => x[0] <= d).pop() || [0, 0])[1] : p[p.length - 1][1];
    return { jour: d, cour, avant, pct: avant > 0 ? 100 * (cour / avant - 1) : null, enCours };
  }
  function sparkCanal(k, H, coul) {
    const P = H.historique.map(h => {
      let v = valMois(k, h);
      const lus = k === 'w' || k === 'l' ? h.joursEcoules : h.joursLus;
      if (v != null && h.enCours && lus > 0) { v = v / lus * h.jours; }
      return { m: h.m, v, proj: h.enCours };
    });
    const vals = P.filter(x => x.v != null).map(x => x.v);
    if (vals.length < 2) { return ''; }
    const mx = Math.max(...vals), mn = Math.min(...vals), et = mx - mn || 1;
    const X = i => 4 + i * 88 / (P.length - 1), Y = v => 30 - 24 * (v - mn) / et;
    const pts = P.map((x, i) => x.v == null ? null : [X(i), Y(x.v), x]);
    const pleins = pts.filter(x => x && !x[2].proj).map(x => x[0].toFixed(1) + ',' + x[1].toFixed(1)).join(' ');
    const der = pts[pts.length - 1], avd = pts.slice(0, -1).filter(Boolean).pop();
    const titre = P.map(x => moisNom(x.m) + ' ' + (x.v == null ? '—' : fK(x.v)) + (x.proj ? ' (projeté)' : '')).join(' · ');
    return `<svg class="co-spk" width="96" height="34" viewBox="0 0 96 34" role="img" aria-label="${esc(titre)}"><title>${esc(titre)}</title>
      <polyline fill="none" stroke="${coul}" stroke-width="2" stroke-linejoin="round" points="${pleins}"/>
      ${der && der[2].proj && avd ? `<line x1="${avd[0].toFixed(1)}" y1="${avd[1].toFixed(1)}" x2="${der[0].toFixed(1)}" y2="${der[1].toFixed(1)}" stroke="${coul}" stroke-width="2" stroke-dasharray="3 3"/>` : ''}
      ${pts.filter(Boolean).map(x => `<circle cx="${x[0].toFixed(1)}" cy="${x[1].toFixed(1)}" r="${x === der ? 3 : 1.6}" fill="${x === der && x[2].proj ? '#fff' : coul}"${x === der && x[2].proj ? ` stroke="${coul}" stroke-width="1.6"` : ''}/>`).join('')}</svg>`;
  }
  function grapheCanal(k, H, coul, nom) {
    const c = cumulCanal(k, H.jours.courant), p = cumulCanal(k, H.jours.precedent);
    const hC = H.historique[H.historique.length - 1], hP = H.historique[H.historique.length - 2];
    if (!c.length) { return `<div class="co-graphe" style="--cc:${coul}"><span class="db-lab" style="color:${coul}">${nom} — le cumul du mois</span><div class="db-mini" style="margin-top:8px">${k === 'p' || k === 'c' ? 'Les tickets pro de ce mois ne sont pas encore lus.' : 'Rien sur ce mois.'}</div></div>`; }
    const nM = hC.jours, nP = hP.jours, nX = Math.max(nM, nP);
    const dern = c[c.length - 1], proj = hC.enCours ? dern[1] / dern[0] * nM : null;
    const mx = Math.max(1, dern[1], proj || 0, p.length ? p[p.length - 1][1] : 0) * 1.08;
    const W = 1340, Hh = 180, g = { l: 52, r: 14, t: 24, b: 24 }, iw = W - g.l - g.r, ih = Hh - g.t - g.b;
    const X = d => g.l + (d - 1) * iw / (nX - 1), Y = v => g.t + ih - ih * v / mx;
    const pas = [1, 2, 2.5, 5].map(f => f * Math.pow(10, Math.floor(Math.log10(mx / 3)))).find(s => mx / s <= 4.5) || mx / 3;
    let axes = ''; for (let v = 0; v <= mx; v += pas) { axes += `<line x1="${g.l}" x2="${W - g.r}" y1="${Y(v).toFixed(1)}" y2="${Y(v).toFixed(1)}" stroke="#ebe5dd"/><text x="${g.l - 6}" y="${(Y(v) + 4).toFixed(1)}" text-anchor="end">${fK(v)}</text>`; }
    const jx = [1, 5, 10, 15, 20, 25, nX].filter((d, i, a) => a.indexOf(d) === i && d <= nX);
    if (hC.enCours && !jx.includes(dern[0])) { jx.push(dern[0]); }
    const xs = jx.map(d => `<text x="${X(d).toFixed(1)}" y="${Hh - 6}" text-anchor="middle"${d === dern[0] && hC.enCours ? ' class="fort"' : ''}>${d}</text>`).join('');
    const ligne = L => L.map(x => X(x[0]).toFixed(1) + ',' + Y(x[1]).toFixed(1)).join(' ');
    const E = ecartCanal(k, H);
    const avantMeme = E ? E.avant : null;
    const yA = avantMeme != null ? Y(avantMeme) : null, xD = X(dern[0]);
    const ecart = E && E.pct != null ? `<line x1="${xD.toFixed(1)}" x2="${xD.toFixed(1)}" y1="${Y(dern[1]).toFixed(1)}" y2="${yA.toFixed(1)}" stroke="${E.cour >= E.avant ? '#3f7a52' : '#A61E1E'}" stroke-width="2"/>
      <circle cx="${xD.toFixed(1)}" cy="${yA.toFixed(1)}" r="3.5" fill="#fff" stroke="#B8B2A8" stroke-width="2"/>
      <text x="${(xD + 8).toFixed(1)}" y="${((Y(dern[1]) + yA) / 2 + 4).toFixed(1)}" class="ecart ${E.cour >= E.avant ? 'ok' : 'ko'}">${E.cour >= E.avant ? '+' : '−'}${fE(Math.abs(E.cour - E.avant))}${E.enCours ? ' au ' + E.jour : ''}</text>` : '';
    const projL = proj != null && dern[0] < nM ? `<line x1="${xD.toFixed(1)}" y1="${Y(dern[1]).toFixed(1)}" x2="${X(nM).toFixed(1)}" y2="${Y(proj).toFixed(1)}" stroke="${coul}" stroke-width="2" stroke-dasharray="2 4" opacity=".75"/>
      <text x="${X(nM).toFixed(1)}" y="${(Y(proj) - 8).toFixed(1)}" text-anchor="end" class="proj" style="fill:${coul}">fin ${moisNom(hC.m)} au rythme : ${fE(proj)}</text>` : '';
    let yP = p.length ? Y(p[p.length - 1][1]) + (proj != null && Y(proj) < Y(p[p.length - 1][1]) ? 17 : -8) : 0;
    if (p.length && proj != null && dern[0] < nM && Math.abs(yP - (Y(proj) - 8)) < 14) { yP = Math.min(Hh - 22, Math.max(Y(proj) - 8 + 15, Y(p[p.length - 1][1]) + 17)); }
    const finP = p.length ? `<text x="${(X(p[p.length - 1][0]) - 4).toFixed(1)}" y="${yP.toFixed(1)}" text-anchor="end" class="mu">${moisNom(hP.m)} ${fE(p[p.length - 1][1])}</text>` : '';
    const svg = `<svg class="co-cumul" viewBox="0 0 ${W} ${Hh}" width="100%" role="img" aria-label="${esc(nom + ' : cumul de ' + moisNom(hC.m) + ' face à ' + moisNom(hP.m))}">${axes}
      ${p.length ? `<polyline fill="none" stroke="#B8B2A8" stroke-width="2" stroke-dasharray="5 4" points="${ligne(p)}"/>` : ''}
      <polyline fill="none" stroke="${coul}" stroke-width="3" stroke-linejoin="round" points="${ligne(c)}"/>${projL}
      <circle cx="${xD.toFixed(1)}" cy="${Y(dern[1]).toFixed(1)}" r="5" fill="${coul}"/>${ecart}${finP}${xs}</svg>`;
    // La ligne de pied : à date, le nombre, le panier, la part du CA face au mois d'avant.
    const part = h => { const v = valMois(k, h), t = h.total; return v != null && t ? 100 * v / t : null; };
    const nb = { c: h => h.tickets != null && h.ticketsPro != null ? h.tickets - h.ticketsPro : null, p: h => h.ticketsPro, w: h => h.ccN, l: h => h.livN }[k];
    const unite = { c: ['ticket', 'tickets'], p: ['ticket pro', 'tickets pro'], w: ['commande', 'commandes'], l: ['commande', 'commandes'] }[k];
    const nC = nb(hC), vC = valMois(k, hC);
    const pied = [E ? `${E.enCours ? 'Au ' + E.jour : 'Sur le mois'} : <b>${fE(E.cour)}</b> contre ${fE(E.avant)} ${E.enCours ? 'au ' + E.jour + ' ' + moisNom(hP.m) : 'en ' + moisNom(hP.m)}${E.pct != null ? ` (<b class="${E.pct >= 0 ? 'ok' : 'ko'}">${E.pct >= 0 ? '+' : '−'}${nf(Math.abs(E.pct), 0)} %</b>)` : ''}` : '',
      nC ? fN(nC) + ' ' + unite[nC > 1 ? 1 : 0] + (vC != null ? ' · panier ' + fU(vC / nC) : '') : '',
      part(hC) != null ? fP(part(hC)) + ' du CA' + (part(hP) != null ? ' (' + moisNom(hP.m) + ' ' + fP(part(hP)) + ')' : '') : ''].filter(Boolean).join(' · ');
    const leg = `trait plein : ${moisNom(hC.m)} jour après jour · pointillé gris : ${moisNom(hP.m)} aux mêmes dates${proj != null ? ' · pointillé : la fin du mois au rythme actuel' : ''}${k === 'c' || k === 'p' ? ' · le pro se lit depuis le ' + fD(H.proDepuis || '') : ''}`;
    return `<div class="co-graphe" style="--cc:${coul}"><div class="hd"><span class="db-lab" style="color:${coul}">${nom} — le cumul du mois face à ${moisNom(hP.m)}</span><span class="db-mini">${esc(leg)}</span></div>${svg}
      <div class="db-mini pied">${pied}</div></div>`;
  }
  function canauxMoisCarte(m, C) {
    const J = C.periode, H = canMData(), lue = J.joursLus > 0;
    const hC = H ? H.historique[H.historique.length - 1] : null;
    const caPro = m && m.caPro != null ? m.caPro : (hC ? hC.pro : null), tkPro = m && m.ticketsPro != null ? m.ticketsPro : (hC ? hC.ticketsPro : null);
    const comptoir = lue ? J.comptoir - (caPro || 0) : null, tkC = lue && J.tickets != null ? J.tickets - (tkPro || 0) : null;
    const total = (lue ? J.comptoir : 0) + J.webshop;
    const pct = v => total > 0 && v != null ? 100 * v / total : 0;
    const V = { c: comptoir, p: caPro, w: J.cc.ca, l: J.liv.ca };
    const sous = {
      c: lue ? [fP(pct(comptoir)) + ' du CA', fN(tkC) + ' ticket' + (tkC > 1 ? 's' : ''), tkC ? 'panier ' + fU(comptoir / tkC) : ''].filter(Boolean).join(' · ') : 'caisse pas encore lue',
      p: caPro != null ? [fP(pct(caPro)) + ' du CA', fN(tkPro) + ' ticket' + (tkPro > 1 ? 's' : ''), tkPro ? 'panier ' + fU(caPro / tkPro) : ''].filter(Boolean).join(' · ') : 'tickets pro pas encore lus',
      w: J.cc.n ? [fP(pct(J.cc.ca)) + ' du CA', J.cc.n + ' commande' + (J.cc.n > 1 ? 's' : ''), 'panier ' + fU(J.cc.ca / J.cc.n)].join(' · ') : 'aucune commande sur le mois',
      l: J.liv.n ? [fP(pct(J.liv.ca)) + ' du CA', J.liv.n + ' commande' + (J.liv.n > 1 ? 's' : ''), 'panier ' + fU(J.liv.ca / J.liv.n)].join(' · ') : 'aucune livraison sur le mois',
    };
    const prec = H ? moisCourt(H.precedent) : '';
    const tuiles = CANAUX_M.map(([k, nom, coul, cls]) => {
      const on = S.coCanal === k, E = H ? ecartCanal(k, H) : null;
      const badge = E && E.pct != null ? `<span class="co-delta ${E.pct >= 0 ? 'ok' : 'ko'}" title="${esc((E.enCours ? 'au ' + E.jour + ', ' : 'sur le mois, ') + fE(E.cour) + ' contre ' + fE(E.avant))}">${E.pct >= 0 ? '+' : '−'}${nf(Math.abs(E.pct), 0)} % vs ${esc(prec)}</span>` : '';
      return `<div class="${cls} co-tuile${on ? ' on' : ''}" style="--cc:${coul}" data-coc="${k}" role="button" tabindex="0" aria-expanded="${on}">
        <div class="hd"><div style="flex:1;min-width:0"><div class="k">${nom}</div><div class="v">${V[k] != null ? (k === 'c' ? fK(V[k]) : fE(V[k])) : '—'}${badge}</div></div>${H ? sparkCanal(k, H, coul) : ''}</div>
        <div class="s">${sous[k]}</div><div class="co-voir">${on ? 'graphique ouvert ▴' : 'voir l’évolution ▾'}</div></div>`;
    }).join('');
    const bar = lue && total > 0 ? `<div class="db-split-bar" title="comptoir ${fP(pct(comptoir))} · clients pro ${fP(pct(caPro))} · click & collect ${fP(pct(J.cc.ca))} · livraison ${fP(pct(J.liv.ca))}">${CANAUX_M.map(([k, , coul]) => `<i style="background:${coul};width:${pct(V[k]).toFixed(1)}%"></i>`).join('')}</div>` : '';
    const ouvert = CANAUX_M.find(x => x[0] === S.coCanal);
    const err = S.err[cleCanM()] || (S.aux[cleCanM()] || {}).error;
    const graphe = !ouvert ? '' : (H ? grapheCanal(ouvert[0], H, ouvert[2], ouvert[1])
      : `<div class="co-graphe" style="--cc:${ouvert[2]}"><div class="db-mini">${err ? 'Lecture de l’historique impossible : ' + esc(err) : 'Lecture des six derniers mois…'}</div></div>`);
    const mini = 'comptoir = tickets caisse hors clients pro · clients pro = tickets des sociétés (TVA valide) · click & collect = webshop retiré en boutique · livraison = webshop livré · un clic sur un canal ouvre son évolution'
      + (J.joursEcoules && J.joursLus < J.joursEcoules ? ' · caisse lue sur ' + J.joursLus + ' jour' + (J.joursLus > 1 ? 's' : '') + ' sur ' + J.joursEcoules : '');
    return `<div class="db-card db-split co${caPro ? ' on' : ''}"><div class="ct"><span class="db-lab">Commandes et canaux — le mois</span><span class="db-mini">${esc(mini)}</span></div>${bar}
      <div class="db-split-g co4">${tuiles}</div>${graphe}${canauxCorps(C)}</div>`;
  }
  function cleInv() { return 'inv|' + S.shop + '|' + (coPer() ? bornes().join('|') : S.date); }
  function cheminInv() { const b = '/exploitation/invendus?shop=' + encodeURIComponent(S.shop); if (!coPer()) { return b + '&date=' + S.date; } const [du, au] = bornes(); return b + '&du=' + du + '&au=' + au; }
  function invData() { const I = S.aux[cleInv()]; return I && !I.error ? I : null; }
  const INV_TAG = { expiration: 'fdj', damage: 'casse', tasting: 'degu', quality: 'qual', carryover: 'rep' };
  function invTag(p) { return `<span class="db-inv-tag ${INV_TAG[p.motif] || ''}" title="${esc(p.motifPieces ? p.motifPieces + ' pièce' + (p.motifPieces > 1 ? 's' : '') + ' pour ce motif' : '')}">${esc(p.motifLib || p.motif || 'sans motif')}</span>`; }
  function invCarte(mobile) {
    const cle = cleInv(), I = invData(), err = S.err[cle], per = coPer();
    const quand = per ? perLib() : (S.date === AUJ ? 'la journée' : 'ce jour'), lib = 'Invendus et poubelle — ' + (per ? perLib() : 'la journée');
    const sous = 'pièces jetées déclarées en caisse · leur coût de production se retranche du résultat';
    const carte = (corps, mini) => mobile ? `<div class="db-inv mob"><div class="db-notej-t" style="padding:4px 4px 0">Invendus et poubelle<small>${esc(mini || sous)}</small></div>${corps}</div>`
      : `<div class="db-card db-inv"><div class="ct"><span class="db-lab">${lib}</span><span class="db-mini${err ? ' ko' : ''}">${esc(mini || sous)}</span></div>${corps}</div>`;
    if (!I) { return carte('', err || 'lecture de la poubelle…'); }
    const note = I.report && I.report.motif ? `<div class="db-mini db-inv-note">${esc(I.report.motif)}</div>` : '';
    if (!I.lu) { return carte(`<div class="db-mini" style="padding:${mobile ? '4px 4px 8px' : '12px 16px'}">TF Buddy ne répond pas : rien n’est retranché du résultat.</div>${note}`); }
    if (!I.declare) { return carte(`<div class="db-mini" style="padding:${mobile ? '4px 4px 8px' : '12px 16px'}">Rien déclaré dans TF Buddy ${per ? 'sur ' + perLib() : ceJour()} : aucune pièce jetée encodée en caisse, rien n’est retranché du résultat.</div>${note}`); }
    const M = I.parMotif || [], P = I.produits || [], jour = !per && P.some(p => p.vendus != null);
    const kpi = `<div class="db-obj-t4 db-pro-kpi db-inv-kpi">
      <div><div class="k">Jetées</div><div class="v">${fN(I.pieces)}</div><div class="s">pièce${I.pieces > 1 ? 's' : ''} · ${I.references} référence${I.references > 1 ? 's' : ''} ${per ? 'sur ' + perLib() : ceJour()}</div></div>
      <div><div class="k">Coût de production</div><div class="v ko">${fE(I.cout)}</div><div class="s">${['retranché du résultat', I.coutBrut > 0 ? fE(I.coutBrut) + ' TTC dans TF Buddy' : '', I.auCatalogue ? I.auCatalogue + ' réf. au coût de recette actuel' : '', I.sansCout ? '<b>' + I.sansCout + ' réf. sans coût connu</b>' : ''].filter(Boolean).join(' · ')}</div></div>
      <div><div class="k">${mobile ? 'Vente perdue' : 'Valeur de vente perdue'}</div><div class="v">${fE(I.caPerdu)}</div><div class="s">${I.perduCatalogue ? (I.perduCatalogue === I.references ? 'au prix de vente du catalogue' : 'au prix de vente de TF Buddy, ' + I.perduCatalogue + ' réf. au catalogue') : 'au prix de vente de TF Buddy'}</div></div>
      <div><div class="k">Motifs</div><div class="v">${M.length ? esc(M[0].lib) : '—'}</div><div class="s">${M.map(x => esc(x.lib) + ' ' + fN(x.pieces)).join(' · ')}</div></div>
    </div>`;
    const nMax = mobile ? 8 : 12;
    // Sur ordinateur, six colonnes ; au téléphone, quatre : les vendues et la valeur perdue passent sous le nom.
    const vd = p => p.vendus != null ? fN(p.vendus) + ' vendue' + (p.vendus > 1 ? 's' : '') + (p.taux != null ? ' · ' + fP(p.taux) + ' jeté' : '') : '';
    const table = mobile
      ? `<table class="db-pro-tab db-inv-tab"><thead><tr><th>Produit</th><th>Motif</th><th class="n">Jetées</th><th class="n">Coût</th></tr></thead><tbody>${P.slice(0, nMax).map(p => `<tr><td class="nom">${esc(p.nom)}<small>${esc([p.categorie, jour ? vd(p) : '', p.caPerdu ? fE(p.caPerdu) + ' de vente perdue' : ''].filter(Boolean).join(' · '))}</small></td><td>${invTag(p)}</td><td class="n">${fN(p.pieces)}</td><td class="n">${fE(p.cout)}</td></tr>`).join('')}${P.length > nMax ? `<tr><td colspan="4" class="mu">… et ${P.length - nMax} ${P.length - nMax > 1 ? 'autres références' : 'autre référence'}</td></tr>` : ''}</tbody></table>`
      : `<table class="db-pro-tab db-inv-tab"><thead><tr><th>Produit</th><th>Motif</th><th class="n">Jetées</th>${jour ? '<th class="n">Vendues</th>' : ''}<th class="n">Coût</th><th class="n">Valeur perdue</th></tr></thead><tbody>${P.slice(0, nMax).map(p => `<tr><td class="nom">${esc(p.nom)}${p.categorie ? `<small>${esc(p.categorie)}</small>` : ''}</td><td>${invTag(p)}</td><td class="n">${fN(p.pieces)}</td>${jour ? `<td class="n mu">${p.vendus != null ? fN(p.vendus) + (p.taux != null ? ' <small>(' + fP(p.taux) + ' jeté)</small>' : '') : '—'}</td>` : ''}<td class="n">${fE(p.cout)}</td><td class="n mu">${fE(p.caPerdu)}</td></tr>`).join('')}${P.length > nMax ? `<tr><td colspan="${jour ? 6 : 5}" class="mu">… et ${P.length - nMax} ${P.length - nMax > 1 ? 'autres références' : 'autre référence'}</td></tr>` : ''}</tbody></table>`;
    // Le détail des saisies (heure, opérateur, quantité) s'ouvre dans une modale, comme depuis la ligne du P&L.
    const lien = `<div class="db-inv-lien"><button type="button" data-invmodale="1">Les saisies une par une — heure, opérateur, quantité ▸</button></div>`;
    if (mobile) { return carte(`${kpi}${lien}<div class="db-pro-corps un"><div><span class="db-lab">Par produit</span>${table}</div></div>${note}`); }
    // Sur ordinateur, le détail par produit se déplie sous les chiffres de tête.
    const ouvert = !!S.invOuvert;
    return `<div class="db-card db-inv"><div class="ct" data-invdrop="1" style="cursor:pointer"><span class="db-lab">${lib}</span><span class="db-mini">${esc(sous)}</span><span class="db-cdr" style="padding:0;margin-left:auto;white-space:nowrap">${ouvert ? 'replier ▴' : 'voir le détail ▾'}</span></div>${kpi}${lien}${ouvert ? `<div class="db-pro-corps un"><div><span class="db-lab">Par produit — du plus coûteux au moins coûteux</span>${table}</div></div>` : ''}${note}</div>`;
  }
  function clePro() { return 'pro|' + S.shop + '|' + S.date; }
  function proData() { const P = S.aux[clePro()]; return P && !P.error ? P : null; }
  function proCarte(mobile) {
    const cle = clePro(), P = proData(), err = S.err[cle];
    const auj = S.date === AUJ;
    if (!P) {
      if (err) { return `<div class="db-card db-pro"><div class="ct"><span class="db-lab">Clients pro — B2B</span><span class="db-mini ko">${esc(err)}</span></div></div>`; }
      return mobile ? '<div class="db-mini">lecture des tickets pro…</div>' : `<div class="db-card db-pro"><div class="ct"><span class="db-lab">Clients pro — B2B</span><span class="db-mini">lecture des tickets…</span></div></div>`;
    }
    const J = P.jour, M = P.mois || {};
    const detail = mobile === 'detail';
    const rienJour = !J || !J.ticketsPro, rienMois = !(M.ticketsPro > 0);
    const sous = 'tickets portés par un client dont la fiche est professionnelle, avec un numéro de TVA valide';
    const ST = J && J.sansTva && J.sansTva.tickets > 0 ? J.sansTva : null;
    const nonTva = ST ? `<div class="db-mini db-pro-st">${fN(ST.tickets)} ticket${ST.tickets > 1 ? 's' : ''} marqué${ST.tickets > 1 ? 's' : ''} pro sans TVA valide sur la fiche du client (${fU(ST.ca)}), compté${ST.tickets > 1 ? 's' : ''} au comptoir · à compléter dans TF Buddy</div>` : '';
    if (rienJour) {
      const t = `<div class="db-mini" style="padding:${mobile && !detail ? '4px 4px 8px' : '12px 16px'}">Aucun ticket pro ${auj ? 'aujourd’hui' : 'ce jour'}.${J && !J.tickets ? ' Aucun ticket lu ce jour.' : ''}</div>${nonTva}`;
      if (detail) { return t; }
      return mobile ? `<div class="db-pro mob"><div class="db-notej-t" style="padding:4px 4px 0">Clients pro — B2B<small>${esc(sous)}</small></div>${t}</div>` : `<div class="db-card db-pro"><div class="ct"><span class="db-lab">Clients pro — B2B</span><span class="db-mini">${esc(sous)}</span></div>${t}</div>`;
    }
    // Dans le bloc fusionné, le CA pro et le comptoir sont déjà en tête : le détail ne les répète pas.
    const kpi = detail ? (J ? `<div class="db-obj-t4 db-pro-kpi">
        <div><div class="k">Tickets pro</div><div class="v">${fN(J.ticketsPro)}</div><div class="s">sur ${fN(J.tickets)} ticket${J.tickets > 1 ? 's' : ''} ${auj ? 'aujourd’hui' : 'ce jour'}</div></div>
        <div><div class="k">Panier pro</div><div class="v">${J.panierPro != null ? fU(J.panierPro) : '—'}</div><div class="s">${J.panierComptoir != null ? 'contre ' + fU(J.panierComptoir) + ' au comptoir' : ''}</div></div>
        <div><div class="k">À facturer</div><div class="v">${fE(J.aFacturer)}</div><div class="s">${J.differes} en paiement différé · ${J.ticketsPro - J.differes} réglé${J.ticketsPro - J.differes > 1 ? 's' : ''} au comptoir</div></div>
        <div><div class="k">Sociétés</div><div class="v">${fN(J.societes)}</div><div class="s">servie${J.societes > 1 ? 's' : ''} ${auj ? 'aujourd’hui' : 'ce jour'}</div></div>
      </div>` : `<div class="db-mini" style="padding:10px 16px 0">Les tickets de ce jour ne sont pas lus.</div>`) : J ? `<div class="db-obj-t4 db-pro-kpi">
        <div><div class="k">CA pro ${auj ? 'du jour' : 'ce jour'}</div><div class="v pro">${fE(proR(J))}</div><div class="s">${J.part != null ? fP(J.part) + ' du jour · ' : ''}comptoir ${fE(J.ca - J.caPro)}</div></div>
        <div><div class="k">Tickets pro</div><div class="v">${fN(J.ticketsPro)}</div><div class="s">sur ${fN(J.tickets)} · ${J.societes} société${J.societes > 1 ? 's' : ''}</div></div>
        <div><div class="k">Panier pro</div><div class="v">${J.panierPro != null ? fU(J.panierPro) : '—'}</div><div class="s">${J.panierComptoir != null ? 'contre ' + fU(J.panierComptoir) + ' au comptoir' : ''}</div></div>
        <div><div class="k">À facturer</div><div class="v">${fE(J.aFacturer)}</div><div class="s">${J.differes} en paiement différé · ${J.ticketsPro - J.differes} réglé${J.ticketsPro - J.differes > 1 ? 's' : ''} au comptoir</div></div>
      </div>` : `<div class="db-mini" style="padding:10px 16px 0">Les tickets de ce jour ne sont pas lus.</div>`;
    const tickets = J && Array.isArray(J.liste) ? J.liste : [];
    const gauche = `<div><span class="db-lab">Les tickets pro ${auj ? 'du jour' : 'de ce jour'}</span>
      ${tickets.length ? `<table class="db-pro-tab"><thead><tr><th>Heure</th><th class="n">Montant</th><th class="r"></th></tr></thead><tbody>${tickets.slice(0, mobile ? 8 : 14).map(t => `<tr><td class="mu">${esc(t.heure)}</td><td class="n">${fU(t.montantApresRemise != null ? t.montantApresRemise : t.montant)}</td><td class="r">${t.differe ? '<span class="db-pro-tag d">différé</span>' : (t.facture ? '<span class="db-pro-tag f">facturé</span>' : '<span class="db-pro-tag">comptoir</span>')}</td></tr>`).join('')}${tickets.length > (mobile ? 8 : 14) ? `<tr><td colspan="3" class="mu">… et ${tickets.length - (mobile ? 8 : 14)} ${tickets.length - (mobile ? 8 : 14) > 1 ? 'autres' : 'autre'}</td></tr>` : ''}</tbody></table>` : `<div class="db-mini" style="margin-top:6px">Aucun ticket pro ${auj ? 'aujourd’hui' : 'ce jour'}.</div>`}</div>`;
    // Le détail ne répète pas la définition ni la part sur 30 jours (en tête du bloc) : seulement les jours non lus.
    if (detail) { return `${kpi}<div class="db-pro-corps un">${gauche}</div>${nonTva}`; }
    if (mobile) { return `<div class="db-pro mob"><div class="db-notej-t" style="padding:4px 4px 0">Clients pro — B2B<small>${esc(sous)}</small></div>${kpi}<div class="db-pro-corps un">${gauche}</div>${nonTva}</div>`; }
    // Sur ordinateur, la carte se replie : l'en-tête garde le jour en une
    // ligne (CA pro, sa part, clients, à facturer) ; le clic déplie les
    // chiffres et les tickets du jour.
    const ouvert = !!S.proOuvert;
    const resume = J ? (J.ticketsPro
      ? `<b class="pro">${fE(proR(J))}</b> ${auj ? 'aujourd’hui' : 'ce jour'}${J.part != null ? ' · ' + fP(J.part) + ' du CA' : ''} · ${fN(J.ticketsPro)} client${J.ticketsPro > 1 ? 's' : ''} pro · comptoir ${fE(J.ca - J.caPro)}${J.aFacturer ? ' · à facturer ' + fE(J.aFacturer) : ''}`
      : `aucun ticket pro ${auj ? 'aujourd’hui' : 'ce jour'} · comptoir ${fE(J.ca)}`) : 'tickets du jour non lus';
    const mois = '';
    return `<div class="db-card db-pro${J && J.ticketsPro ? ' on' : ''}${ouvert ? ' ouv' : ''}"><div class="ct" data-prodrop="1" style="cursor:pointer" title="${esc(sous)}"><span class="db-lab">Clients pro — B2B</span><span class="db-mini">${resume}${esc(mois)}</span>
      <span class="db-cdr" style="padding:0;margin-left:auto">${ouvert ? 'replier ▴' : 'voir le détail ▾'}</span></div>
      ${ouvert ? `<div class="db-mini db-pro-def">${esc(sous)}</div>${kpi}<div class="db-pro-corps un">${gauche}</div>${nonTva}` : ''}</div>`;
  }
  function splitDe(m) {
    if (!m || m.caPro === undefined) { return null; }
    const per = S.vue !== 'jour', lu = m.caPro != null, complet = lu && m.caComptoir != null;
    const partC = complet && m.partPro != null ? Math.round((100 - m.partPro) * 10) / 10 : null;
    const cli = n => n == null ? '' : fN(n) + ' client' + (n > 1 ? 's' : '');
    return { per, lu, complet, partC,
      manque: !lu ? (per && m.proJours ? 'aucun des ' + m.proJours + ' jours ouverts n’est encore lu' : 'tickets pas encore lus dans TF Buddy')
        : (!complet ? 'pro lu sur ' + m.proJoursLus + ' jour' + (m.proJoursLus > 1 ? 's' : '') + ' sur ' + m.proJours + ' — le comptoir s’affiche quand tous les jours sont lus' : ''),
      sC: [partC != null ? fP(partC) + ' du CA' : '', cli(m.ticketsComptoir), m.panierComptoir != null ? 'panier ' + fU(m.panierComptoir) : ''].filter(Boolean).join(' · '),
      sP: [m.partPro != null ? proPart(m.partPro, per) : '', cli(m.ticketsPro), m.panierPro != null ? 'panier ' + fU(m.panierPro) : ''].filter(Boolean).join(' · ') };
  }
  const PRO_MAX = 40, PRO_ALERTE = 35;
  function proPart(part, periode) {
    const niv = !periode ? '' : (part > PRO_MAX ? 'ko' : (part > PRO_ALERTE ? 'att' : 'ok'));
    const regle = 'Règle : le pro ne dépasse pas ' + PRO_MAX + ' % du CA de la semaine ou du mois' + (!periode ? ' — sur une journée, la part est indicative.' : (part > PRO_MAX ? ' — dépassée.' : (part > PRO_ALERTE ? ' — on s’en approche.' : '.')));
    return `<span class="db-pro-part ${niv}" title="${esc(regle)}">${fP(part)} du CA</span>`;
  }
  function splitCarte(m) {
    const X = splitDe(m);
    const jour = S.vue === 'jour';
    const C = (jour || coPer()) ? canauxData() : null;
    if (C && !C.indispo && m) { return canauxCarte(m, C); }
    if (!X) { return jour ? proCarte(false) : ''; }
    const lib = 'Comptoir et clients pro — ' + (jour ? 'la journée' : (S.vue === 'semaine' ? 'la semaine' : 'le mois'));
    const P = jour ? proData() : null, J = P ? P.jour : null, M = P ? (P.mois || {}) : {};
    const ouvert = jour && !!S.proOuvert;
    // Le déclencheur est sur l'en-tête seul : le même attribut sur le lien ferait basculer deux fois.
    const bascule = jour ? `<span class="db-cdr" style="padding:0;margin-left:auto;white-space:nowrap">${ouvert ? 'replier ▴' : 'détail des clients pro ▾'}</span>` : '';
    const ct = jour ? ' data-prodrop="1" style="cursor:pointer"' : '';
    const deplie = ouvert ? `<div class="db-split-det">${proCarte('detail')}</div>` : '';
    const pro = !!(J && J.ticketsPro) || (m.ticketsPro > 0);
    if (!X.lu) { return `<div class="db-card db-split${pro ? ' on' : ''}"><div class="ct"${ct}><span class="db-lab">${lib}</span><span class="db-mini">${esc(X.manque)}</span>${bascule}</div>${deplie}</div>`; }
    const bar = X.complet && m.partPro != null ? `<div class="db-split-bar" title="comptoir ${fP(X.partC)} · pro ${fP(m.partPro)}${X.per ? ' · limite : ' + PRO_MAX + ' % de pro' : ''}"><i class="c" style="width:${X.partC}%"></i><i class="p" style="width:${m.partPro}%"></i>${X.per ? `<b class="lim" style="left:${100 - PRO_MAX}%" title="limite : ${PRO_MAX} % de pro"></b>` : ''}</div>` : '';
    const plusP = jour && P ? [J && J.aFacturer ? 'à facturer ' + fE(J.aFacturer) : ''].filter(Boolean).join(' · ') : '';
    return `<div class="db-card db-split${pro ? ' on' : ''}"><div class="ct"${ct}><span class="db-lab">${lib}</span><span class="db-mini">${esc(X.manque || 'pro = tickets d’un client dont la fiche TF Buddy est professionnelle, avec une TVA valide · comptoir = le reste des ventes')}</span>${bascule}</div>${bar}
      <div class="db-split-g"><div class="c"><div class="k">Comptoir</div><div class="v">${m.caComptoir != null ? fK(m.caComptoir) : '—'}</div><div class="s">${X.sC}</div></div>
      <div class="p"><div class="k">Clients pro B2B</div><div class="v">${fK(m.caPro)}</div><div class="s">${X.sP}${plusP ? '<br>' + esc(plusP) : ''}</div></div></div>${deplie}</div>`;
  }
  const JOURS_C = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  const cleOpSuivi = () => 'opSuivi|' + S.shop + '|' + S.date;
  const opMin = h => { const p = String(h || '').split(':'); return (+p[0] || 0) * 60 + (+p[1] || 0); };
  const opHM = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
  function opMaintenant() {
    if (S.date !== AUJ) { return null; }
    // L'heure du magasin, pas celle de l'ordinateur qui regarde : le réseau est en Belgique.
    try { return opMin(new Date().toLocaleTimeString('fr-BE', { timeZone: 'Europe/Brussels', hour: '2-digit', minute: '2-digit', hour12: false })); }
    catch (e) { const t = new Date(); return t.getHours() * 60 + t.getMinutes(); }
  }
  function opVide(p) {
    const c = Array.isArray(p.cases) ? p.cases : [];
    const i = c.findIndex((z, k) => z.q < 0 || (z.q <= 0 && c.slice(k).some(y => y.q < 0)));
    if (i < 0) { return null; }
    const j = c.findIndex((z, k) => k > i && z.q > 0);
    return { de: c[i].h, a: j < 0 ? null : c[j].h };
  }
  function opEtat(p) {
    if (p.verdict === 'trop') { return opVieDe(p) === 'M' ? 'se garde demain' : 'jeté ce soir'; }
    if (p.verdict === 'ok') { return 'en ordre'; }
    if (p.verdict === 'rupture' && !p.sorti) { return 'pas produite'; }
    const v = opVide(p);
    if (!v) { return p.verdict === 'manque' ? 'va manquer' : 'vide'; }
    return v.a ? 'vide de ' + v.de + ' h à ' + v.a + ' h' : (p.verdict === 'manque' ? 'vide vers ' : 'vide dès ') + v.de + ' h';
  }
  const opFaire = p => p.verdict === 'rupture' || p.verdict === 'manque' ? (p.conseil && p.conseil.pieces ? 'recuire ' + fN(p.conseil.pieces) : 'à recuire') : (p.verdict === 'trop' ? 'ne pas recuire' : '');
  const OP_RANG = { rupture: 0, manque: 1, trop: 2, ok: 3 };
  const opSk = () => '<div class="db-sk" style="width:70%;margin:6px 0"></div><div class="db-sk" style="width:50%"></div>';
  const OP_VIES = ['S', 'M', 'L'];
  const OP_H_FIN = 20;
  const OP_VIE_NOM = { S: 'Short life', M: 'Medium life', L: 'Long life' };
  const OP_VIE_SOUS = { S: 'vendu le jour même', M: 'se garde 2 à 3 jours', L: 'se garde une semaine et plus' };
  const OP_VIE_JOURS = 3;
  const opVieDe = p => OP_VIES.includes(p.vie) ? p.vie : 'S';
  const opSous = p => Math.round(p.stock) <= (p.stockMin || 0);
  const opParJour = p => p.moyJ || p.prevJ || 0;
  const opReste = p => (Array.isArray(p.cases) ? p.cases : []).reduce((a, c) => a + (c.reel ? 0 : (+c.prev || 0)), 0);
  function opNiveau(L) {
    const pos = p => Math.max(0, +p.stock || 0);
    return { n: L.length, st: L.reduce((a, p) => a + pos(p), 0), val: L.reduce((a, p) => a + pos(p) * (+p.prix || 0), 0), reste: L.reduce((a, p) => a + opReste(p), 0),
      parJ: L.reduce((a, p) => a + opParJour(p), 0), fin: L.reduce((a, p) => a + Math.max(0, +p.finJour || 0), 0),
      rupt: L.filter(p => p.verdict === 'rupture').length, manq: L.filter(p => p.verdict === 'manque').length, sous: L.filter(opSous).length };
  }
  function opProchaine(U, p, now) {
    if (now == null) { return null; }
    for (const c of (U && U.cuissons) || []) { const de = opMin(c.de); if (c.valide || de == null || de <= now) { continue; } const l = (c.lignes || []).find(x => x.pid === p.pid); if (l && l.sortie > 0) { return { de: c.de, q: l.sortie }; } }
    return null;
  }
  function opRecuireLong(U, p, now) {
    if (!opSous(p) || opProchaine(U, p, now)) { return 0; }
    return Math.max(1, (p.conseil && p.conseil.pieces) || 0, Math.ceil(opParJour(p) * OP_VIE_JOURS - Math.max(0, +p.stock || 0) - 1e-6));
  }
  function opFaireLong(U, p, now) {
    const pr = opProchaine(U, p, now);
    if (pr) { return 'cuisson de ' + pr.de + ' : ' + fN(pr.q); }
    const n = opRecuireLong(U, p, now);
    return n ? 'recuire ' + fN(n) : '';
  }
  function opVentesH(p, H) {
    const o = {};
    (H || []).forEach(h => { const c = (Array.isArray(p.cases) ? p.cases : []).find(y => y.h === h); if (!c) { o[h] = null; return; }
      const t = c.reel ? 'r' : (c.v != null ? 'n' : 'p');
      const fc = p.prevH && p.prevH[h] != null ? +p.prevH[h] : (t === 'p' ? +c.prev || 0 : null);
      o[h] = { fc, v: t === 'p' ? null : +c.v || 0, t, st: +c.q }; });
    return o;
  }
  function opCaseH(x, h, nowH) {
    if (!x) { return { cls: 'vd', txt: '', sub: '', tt: '' }; }
    const proj = x.t !== 'r', fc = x.fc == null ? 0 : x.fc;
    const bas = x.st < -0.5 ? ' ko' : (x.st < Math.max(1, fc * 0.25) ? ' att' : '');
    const ecart = x.t === 'r' && x.v != null && fc >= 2 ? (x.v >= fc * 1.25 ? 'plus' : (x.v <= fc * 0.75 ? 'moins' : '')) : '';
    const tt = `${h} h : prévu ${x.fc == null ? '—' : nf(x.fc, 1)}` + (x.v != null ? (x.t === 'n' ? ` · vendu jusqu’ici ${fN(x.v)}` : ` · vendu ${fN(x.v)}`) : '') + (proj && x.st < 1e8 ? ` · vitrine projetée en fin d’heure ${nf(x.st, 0)}` : '');
    return { cls: 'v' + x.t + (proj ? bas : '') + (h === nowH ? ' now' : ''), txt: x.fc == null ? '' : (Math.round(x.fc) ? fN(x.fc) : '·'), sub: x.v == null ? '' : `<small class="${ecart}">${fN(x.v)}</small>`, tt };
  }
  function opTotH(L, h, nowH) {
    const X = L.map(p => opVentesH(p, [h])[h]).filter(Boolean);
    const t = nowH != null && h > nowH ? 'p' : (h === nowH ? 'n' : 'r');
    return { fc: X.reduce((a, x) => a + (x.fc || 0), 0), v: t === 'p' ? null : X.reduce((a, x) => a + (x.v || 0), 0), t, st: 1e9 };
  }
  function opBandeDe(V, H, nowH, lib) {
    const j = H.reduce((a, h) => a + (V[h] && V[h].fc ? V[h].fc : 0), 0), jv = H.reduce((a, h) => a + (V[h] && V[h].v ? V[h].v : 0), 0);
    return `<div class="op-hb">${lib ? `<span class="lb">${lib}</span>` : ''}<div class="c">${H.map(h => { const c = opCaseH(V[h], h, nowH); return `<span class="${c.cls}" title="${esc(c.tt)}"><i>${h}</i>${c.txt}${c.sub}</span>`; }).join('')}<span class="j" title="prévu du jour · vendu jusqu’ici"><i>jour</i>${fN(j)}<small>${fN(jv)}</small></span></div></div>`;
  }
  const opBande = (p, U, now) => { const H = Array.isArray(U.heures) ? U.heures : []; return opBandeDe(opVentesH(p, H), H, now == null ? null : Math.floor(now / 60)); };
  function opArbre(D, L, mob, k) {
    const { now, U } = D;
    const long = k === 'L';
    const H = Array.isArray(U.heures) ? U.heures : [], nowH = now == null ? null : Math.floor(now / 60);
    const prevJ = p => H.reduce((a, h) => a + (+((p.prevH || {})[h]) || 0), 0);
    const pos = p => Math.max(0, +p.stock || 0);
    const jours = (st, pj) => pj > 0 ? st / pj : null;
    const somme = P => {
      const x = { P, n: P.length, sorti: P.reduce((a, p) => a + (+p.sorti || 0), 0), vendu: P.reduce((a, p) => a + (+p.vendu || 0), 0), st: P.reduce((a, p) => a + pos(p), 0) };
      if (long) { return Object.assign(x, { pj: P.reduce((a, p) => a + opParJour(p), 0), sous: P.filter(opSous).length, recuire: P.reduce((a, p) => a + opRecuireLong(U, p, now), 0) }); }
      const V = {}; H.forEach(h => { V[h] = opTotH(P, h, nowH); });
      return Object.assign(x, { V, jour: P.reduce((a, p) => a + prevJ(p), 0), rupt: P.filter(p => p.verdict === 'rupture').length, manq: P.filter(p => p.verdict === 'manque').length,
        recuire: P.reduce((a, p) => a + ((p.verdict === 'rupture' || p.verdict === 'manque') && p.conseil ? +p.conseil.pieces || 0 : 0), 0) });
    };
    const triP = long ? (a, b) => (opSous(b) - opSous(a)) || ((jours(pos(a), opParJour(a)) ?? 1e9) - (jours(pos(b), opParJour(b)) ?? 1e9)) || a.nom.localeCompare(b.nom)
      : (a, b) => (OP_RANG[a.verdict] ?? 4) - (OP_RANG[b.verdict] ?? 4) || prevJ(b) - prevJ(a);
    const poids = x => long ? x.pj : x.jour;
    const G = {}; L.forEach(p => { const g = p.groupe || 'Sans section', c = p.cat || 'Sans catégorie'; ((G[g] = G[g] || {})[c] = G[g][c] || []).push(p); });
    const arbre = Object.entries(G).map(([g, cs]) => { const sc = Object.entries(cs).map(([c, P]) => Object.assign(somme(P.slice().sort(triP)), { nom: c, cle: k + ':c:' + g + '|' + c })).sort((a, b) => poids(b) - poids(a));
      return Object.assign(somme(sc.flatMap(x => x.P)), { nom: g, cle: k + ':g:' + g, sc }); }).sort((a, b) => poids(b) - poids(a));
    const ouv = c => !!S.opOuv[c];
    const etatN = x => long ? (x.sous ? `<span class="op-vd rupture">${x.sous} sous le stock</span>` : '<span class="op-vd ok">en stock</span>')
      : ((x.rupt ? `<span class="op-vd rupture">${x.rupt} vide${x.rupt > 1 ? 's' : ''}</span> ` : '') + (x.manq ? `<span class="op-vd manque">${x.manq} va manquer</span>` : '') || '<span class="op-vd ok">en ordre</span>');
    const faireN = x => x.recuire ? 'recuire ' + fN(x.recuire) : '';
    const etatL = p => opSous(p) ? '<span class="op-vd rupture">sous le stock</span>' : '<span class="op-vd ok">en stock</span>';
    const jg = (st, pj) => { const pc = pj > 0 ? Math.min(100, 100 * st / (pj * OP_VIE_JOURS)) : (st > 0 ? 100 : 0); return `<span class="op-jg"><i class="${pc < 34 ? 'ko' : (pc < 67 ? 'att' : 'ok')}" style="width:${pc.toFixed(0)}%"></i></span>`; };
    const cases = V => H.map(h => { const c = opCaseH(V[h], h, nowH); return `<td class="h ${c.cls}" title="${esc(c.tt)}">${c.txt}${c.sub}</td>`; }).join('');
    const descend = (ligneN, ligneP) => arbre.map(g => ligneN(g, 1) + (ouv(g.cle) ? g.sc.map(c => ligneN(c, 2) + (ouv(c.cle) ? c.P.map(ligneP).join('') : '')).join('') : '')).join('');
    if (mob) {
      const resume = x => long ? `${fN(x.n)} réf. · ${fN(x.st)} en stock · ${x.pj ? nf(x.pj, 1) + ' par jour · ' + nf(jours(x.st, x.pj), 1) + ' j' : 'pas de vente lue'}` : `${fN(x.n)} réf. · ${fN(x.st)} en vitrine`;
      const bande = x => long || !ouv(x.cle) ? '' : opBandeDe(x.V, H, nowH);
      const ligneN = (x, nv) => `<div class="r nv${nv}${bande(x) ? ' hs' : ''}${ouv(x.cle) ? ' on' : ''}" data-opouv="${esc(x.cle)}"><span class="n"><b><span class="fl">▸</span>${esc(x.nom)}</b><small>${resume(x)}</small></span><span class="e">${faireN(x) ? `<b>${esc(faireN(x))}</b>` : ''}${etatN(x)}</span>${bande(x)}</div>`;
      const ligneP = long
        ? p => `<div class="r nv3"><span class="n"><b>${esc(p.nom)}</b><small><b class="${opSous(p) ? 'ko' : ''}">${fN(p.stock)}</b> en stock · ${opParJour(p) ? nf(opParJour(p), 1) + ' par jour · ' + nf(jours(pos(p), opParJour(p)), 1) + ' j' : 'pas de vente lue'}</small></span><span class="e">${etatL(p)}<b>${esc(opFaireLong(U, p, now))}</b></span></div>`
        : p => `<div class="r nv3 hs"><span class="n"><b>${esc(p.nom)}</b><small>${fN(p.sorti)} sortie${Math.round(p.sorti) >= 2 ? 's' : ''} · ${fN(p.vendu)} vendue${Math.round(p.vendu) >= 2 ? 's' : ''} · <b class="${p.stock <= 0 ? 'ko' : ''}">${fN(p.stock)}</b> en vitrine</small></span><span class="e"><span class="op-vd ${esc(p.verdict)}">${esc(opEtat(p))}</span><b>${esc(opFaire(p))}</b></span>${opBande(p, U, now)}</div>`;
      return `<div class="op-vl op-arbre">${descend(ligneN, ligneP)}</div>`;
    }
    const sousTitre = (x, nv) => `${fN(x.n)} réf.${nv === 1 ? ' · ' + fN(x.sc.length) + ' sous-catégorie' + (x.sc.length > 1 ? 's' : '') : ''}`;
    const aide = '';
    if (long) {
      const ligneN = (x, nv) => `<tr class="nv${nv}${ouv(x.cle) ? ' on' : ''}" data-opouv="${esc(x.cle)}"><td><span class="fl">▸</span><b>${esc(x.nom)}</b><small>${sousTitre(x, nv)}</small></td><td class="n">${fN(x.sorti)}</td><td class="n">${fN(x.vendu)}</td><td class="n">${fN(x.st)}</td><td class="n">${x.pj ? nf(x.pj, 1) : '—'}</td><td>${jg(x.st, x.pj)}</td><td class="n">${x.pj ? nf(jours(x.st, x.pj), 1) : '—'}</td><td>${etatN(x)}</td><td class="n"><b>${esc(faireN(x))}</b></td></tr>`;
      const ligneP = p => { const pj = opParJour(p);
        return `<tr class="nv3"><td><b>${esc(p.nom)}</b></td><td class="n">${fN(p.sorti)}</td><td class="n">${fN(p.vendu)}</td><td class="n${opSous(p) ? ' ko' : ''}"><b>${fN(p.stock)}</b></td><td class="n">${pj ? nf(pj, 1) : '—'}</td><td>${jg(pos(p), pj)}</td><td class="n">${pj ? nf(jours(pos(p), pj), 1) : '—'}</td><td>${etatL(p)}</td><td class="n"><b>${esc(opFaireLong(U, p, now))}</b></td></tr>`; };
      return `<div class="op-defile"><table class="db-t op-tbla op-arbre"><thead><tr><th>Catégorie › sous-catégorie › produit</th><th class="n">Sorties</th><th class="n">Vendues</th><th class="n">En stock</th><th class="n">Vendu par jour</th><th>Stock face à ${OP_VIE_JOURS} jours de vente</th><th class="n">Jours de stock</th><th>État</th><th class="n">À faire</th></tr></thead><tbody>${descend(ligneN, ligneP)}</tbody></table></div>
        <div class="op-hleg"><span><b>Vendu par jour</b> : la moyenne au comptoir des derniers mêmes jours</span><span><b>Jours de stock</b> : le stock divisé par la vente d’un jour</span><span><b>À faire</b> : la cuisson déjà prévue aujourd’hui, sinon de quoi tenir ${OP_VIE_JOURS} jours</span>${aide}</div>`;
    }
    const tete = H.map(h => `<th class="h${h === nowH ? ' now' : ''}">${h} h</th>`).join('');
    const ligneN = (x, nv) => `<tr class="nv${nv}${ouv(x.cle) ? ' on' : ''}" data-opouv="${esc(x.cle)}"><td><span class="fl">▸</span><b>${esc(x.nom)}</b><small>${sousTitre(x, nv)}</small></td><td class="n">${fN(x.sorti)}</td><td class="n">${fN(x.vendu)}</td><td class="n">${fN(x.st)}</td>${cases(x.V)}<td class="n"><b>${fN(x.jour)}</b></td><td>${etatN(x)}</td><td class="n"><b>${esc(faireN(x))}</b></td></tr>`;
    const ligneP = p => { const V = opVentesH(p, H);
      return `<tr class="nv3"><td><b>${esc(p.nom)}</b></td><td class="n">${fN(p.sorti)}</td><td class="n">${fN(p.vendu)}</td><td class="n${p.stock <= 0 ? ' ko' : ''}"><b>${fN(p.stock)}</b></td>${cases(V)}<td class="n"><b>${fN(prevJ(p))}</b></td><td><span class="op-vd ${esc(p.verdict)}">${esc(opEtat(p))}</span></td><td class="n"><b>${esc(opFaire(p))}</b></td></tr>`; };
    return `<div class="op-defile"><table class="db-t op-tbh op-arbre"><thead><tr><th>Catégorie › sous-catégorie › produit</th><th class="n">Sorties</th><th class="n">Vendues</th><th class="n">En vitrine</th>${tete}<th class="n">Prévu du jour</th><th>État</th><th class="n">À faire</th></tr></thead><tbody>${descend(ligneN, ligneP)}</tbody></table></div>
      <div class="op-hleg"><span><b>12</b> le prévu de l’heure, la prévision des ${U.base && U.base.lus ? U.base.lus : 6} derniers ${esc(U.jourNom || '')}${/s$/.test(U.jourNom || '') ? '' : 's'}</span><span><small>9</small> en petit, le vendu (<b class="plus">vert</b> : bien au-dessus du prévu, <b class="moins">orange</b> : bien en dessous)</span><span><i class="r"></i>heure passée</span><span><i class="now"></i>l’heure en cours</span><span><i class="p"></i>à venir</span><span><i class="att"></i>la vitrine sera basse</span><span><i class="ko"></i>la vitrine sera vide : vente perdue</span>${aide}</div>`;
  }
  const VIT_F = [['ko', 'Vide maintenant'], ['att', 'Va manquer'], ['ok', 'En ordre']];
  function vitLire(D, p) {
    const { U, now } = D, H = Array.isArray(U.heures) ? U.heures : [], nowH = now == null ? 99 : Math.floor(now / 60);
    const prevH = h => +((p.prevH || {})[h]) || 0, caseH = h => (Array.isArray(p.cases) ? p.cases : []).find(c => c.h === h);
    if (opVieDe(p) === 'L') {
      const pj = opParJour(p), st = Math.max(0, +p.stock || 0), n = Math.max((p.conseil && +p.conseil.pieces) || 0, Math.ceil(pj * OP_VIE_JOURS - st - 1e-6));
      if (pj <= 0.3) { return { c: 'ok', st, pj }; }
      if (Math.round(+p.stock || 0) <= 0) { return { c: 'ko', st, pj, n, txt: 'plus en stock' }; }
      if (st < pj * OP_VIE_JOURS || opSous(p)) { return { c: 'att', st, pj, n, txt: 'stock pour ' + nf(st / pj, 1) + ' jour' + (st / pj >= 2 ? 's' : '') }; }
      return { c: 'ok', st, pj };
    }
    // Une heure vide compte quand des clients le demandent encore ensuite (la prévision de l'heure suivante, et au
    // moins une demi-pièce d'ici la fermeture) : la dernière pièce vendue en fin de journée n'est pas un manque.
    const vide = h => { const c = caseH(h); return !!c && +c.q <= 0.05; };
    const demande = h => prevH(h + 1) >= 0.3 && H.filter(k => k > h).reduce((a, k) => a + prevH(k), 0) >= 0.5;
    if (now == null) {
      // Journée terminée : la première heure vide alors que des clients le demandaient.
      const hv = H.find(h => vide(h) && demande(h));
      if (hv == null) { return { c: 'ok' }; }
      const q = p.manque && +p.manque.q >= 0.5 ? +p.manque.q : Math.max(1, Math.ceil(H.filter(h => h >= hv).reduce((a, h) => a + prevH(h), 0)));
      return { c: 'ko', h: hv, q, n: Math.ceil(q), txt: 'vide à ' + hv + ' h' };
    }
    // En cours de journée, d'après la fiche de stock : vide maintenant (la vitrine à zéro, et encore à vendre),
    // sinon la première heure à venir où elle sera vide. Une rupture du matin réapprovisionnée depuis ne compte plus.
    const K = vitStock(D, p), pv = !K.rec && K.futur.length ? K.futur[0] : null;
    let c = null, hv = null;
    if (K.st <= 0.05 && K.reste >= 0.5) { c = 'ko'; hv = nowH; while (H.includes(hv - 1) && vide(hv - 1)) { hv--; } }
    else { hv = H.find(h => h >= nowH && vide(h) && demande(h)); if (hv != null) { c = 'att'; } }
    if (c == null) { return { c: 'ok' }; }
    const perte = K.reste - K.st - K.prevu, q = perte >= 0.5 ? perte : (p.manque && +p.manque.q >= 0.5 ? +p.manque.q : 1);
    return { c, h: hv, q, n: K.rec, pv, txt: (c === 'ko' ? 'vide depuis ' : 'vide vers ') + hv + ' h' };
  }
  function vitBande(D, p) {
    const { U, now } = D, H = Array.isArray(U.heures) ? U.heures : [], nowH = now == null ? 99 : Math.floor(now / 60);
    const prevH = h => +((p.prevH || {})[h]) || 0;
    return `<span class="vt-bd">${H.map(h => { const c = (Array.isArray(p.cases) ? p.cases : []).find(x => x.h === h);
      if (!c) { return '<i class="vd"></i>'; }
      const st = +c.q, fut = h > nowH, d = h < nowH ? (+c.v || 0) : prevH(h) + prevH(h + 1);
      const cls = st <= 0.05 ? (prevH(h + 1) >= 0.3 || (h === H[H.length - 1] && d >= 0.3) ? 'ko' : 'vd') : (fut && st < prevH(h + 1) ? 'att' : 'ok');
      return `<i class="${cls}${fut ? ' fut' : ''}${h === nowH ? ' now' : ''}" title="${h} h · ${fN(Math.max(0, st))} en vitrine${fut ? ' (prévu)' : ''} · ${h < nowH ? 'vendu ' + fN(+c.v || 0) : 'prévu ' + nf(prevH(h), 1)}"></i>`; }).join('')}</span>`;
  }
  function opVitrineManque(D) {
    const L = (D.prods || []).map(p => ({ p, e: vitLire(D, p) })), M = L.filter(x => x.e.c !== 'ok');
    return { L, n: M.length, eur: M.filter(x => opVieDe(x.p) !== 'L').reduce((a, x) => a + (x.e.q || 0) * (+x.p.prix || 0), 0), vies: [...new Set(M.map(x => opVieDe(x.p)))] };
  }
  function opVitrineE(D) {
    const { now, U, prods } = D;
    const H = Array.isArray(U.heures) ? U.heures : [], fin = now == null;
    const suite = fin ? null : (Array.isArray(U.cuissons) ? U.cuissons : []).filter(c => !c.valide && opMin(c.de) > now).sort((a, b) => opMin(a.de) - opMin(b.de))[0] || null;
    const FB = S.vitFb || (S.vitFb = {}), filtre = k => FB[k] || (FB[k] = { ko: true, att: true, ok: false });
    const VM = opVitrineManque(D), L = VM.L;
    const ordre = { ko: 0, att: 1, ok: 2 };
    const geste = (x, k) => {
      if (x.e.c === 'ok') { const fj = Math.max(0, +x.p.finJour || 0); return k === 'L' ? `<span class="g ok">en stock<small>${x.e.pj ? nf(x.e.st / x.e.pj, 1) + ' jours de vente' : ''}</small></span>` : `<span class="g ok">${fj >= 0.5 ? fN(fj) : '—'}<small>${fj >= 0.5 ? 'restera ce soir' : 'juste assez'}</small></span>`; }
      if (k === 'L') { const pr = opProchaine(U, x.p, now); return pr ? `<span class="g">${fN(pr.q)}<small>cuisson de ${esc(pr.de)}</small></span>` : `<span class="g">+${fN(x.e.n)}<small>pour tenir ${OP_VIE_JOURS} jours</small></span>`; }
      if (fin) { return `<span class="g">${fN(x.e.q)}<small>ventes perdues</small></span>`; }
      if (!x.e.n) { return x.e.pv ? `<span class="g">${fN(x.e.pv.q)}<small>déjà prévu à ${esc(x.e.pv.de)}</small></span>` : '<span class="g ok">—<small>juste assez</small></span>'; }
      return `<span class="g">+${fN(x.e.n)}<small>${suite ? 'dans la cuisson de ' + esc(suite.de) : 'à recuire'}</small></span>`;
    };
    const attrs = p => `data-vstk="${esc(p.pid)}" role="button" tabindex="0"`;
    const ligne = (x, k) => {
      const p = x.p, e = x.e;
      const w = k === 'L' ? `stock <b>${fN(e.st || 0)}</b> · ${e.pj ? nf(e.pj, 1) + ' vendus par jour' : 'pas de vente lue'}${e.txt ? ' · <b>' + esc(e.txt) + '</b>' : ''}`
        : (e.c === 'ok' ? `sorti ${fN(p.sorti)} · vendu ${fN(p.vendu)} · en vitrine ${fN(Math.max(0, +p.stock || 0))}` : `<b>${esc(e.txt)}</b> · sorti ${fN(p.sorti)} · vendu ${fN(p.vendu)}`);
      const vis = k === 'L' ? `<span class="vt-jl"><i class="${e.c}" style="width:${e.pj > 0 ? Math.min(100, 100 * (e.st || 0) / (e.pj * OP_VIE_JOURS)).toFixed(0) : 0}%"></i></span>` : vitBande(D, p);
      const mq = e.c === 'ok' ? '' : (k === 'L' ? `<b>${fN(e.n)}</b>pour ${OP_VIE_JOURS} jours de vente` : `<b>${fN(e.q)} pièce${Math.round(e.q) >= 2 ? 's' : ''}</b>${fE((e.q || 0) * (+p.prix || 0))} de ventes`);
      const tl = e.c === 'ok' ? '' : (k === 'L' ? fN(e.st || 0) : (e.h != null ? e.h + 'h' : ''));
      const info = w.replace(/<[^>]+>/g, '');
      return `<div class="vt-l ${e.c} clic" ${attrs(p)} title="${esc(info)} · un clic : le stock du produit"><span class="n"><i class="tl">${tl}</i><b>${esc(p.nom)}</b><small>${esc(p.cat || '')}</small></span><span class="v">${vis}</span><span class="mq">${mq}</span>${geste(x, k)}</div>`;
    };
    const blocs = OP_VIES.map(k => {
      const B = L.filter(x => opVieDe(x.p) === k);
      if (!B.length) { return ''; }
      const F = filtre(k);
      const V = B.filter(x => F[x.e.c]).sort((a, b) => (ordre[a.e.c] - ordre[b.e.c]) || ((a.e.h ?? 99) - (b.e.h ?? 99)) || ((b.e.q || 0) - (a.e.q || 0)) || a.p.nom.localeCompare(b.p.nom));
      const tout = !!(S.vitTout || {})[k], MAX = 12, vus = tout ? V : V.slice(0, MAX);
      const cpt = VIT_F.map(([c, nom]) => { const n = B.filter(x => x.e.c === c).length;
        return `<button type="button" class="vt-q ${c}${F[c] ? ' on' : ''}" data-vitq="${k}:${c}" aria-pressed="${F[c] ? 'true' : 'false'}" title="${fin && c === 'ko' ? 'A manqué' : nom} : ${fN(n)} · un clic filtre la liste"><i></i>${fN(n)}</button>`; }).join('');
      const ouvert = !!(S.vitOuv || {})[k];
      const M = B.filter(x => x.e.c !== 'ok'), aCuire = M.reduce((a, x) => a + (x.e.n || 0), 0), eurB = k === 'L' ? 0 : M.reduce((a, x) => a + (x.e.q || 0) * (+x.p.prix || 0), 0);
      const resB = !M.length ? '<span class="rs ok">✓ rien ne va manquer</span>'
        : `<span class="rs">${fN(M.length)} ${fin ? (M.length > 1 ? 'ont manqué' : 'a manqué') : (M.length > 1 ? 'vont manquer' : 'va manquer')}${aCuire && !fin ? ' · <b>+' + fN(aCuire) + '</b> ' + (k === 'L' ? 'à refaire' : 'à cuire') : ''}${eurB >= 1 ? ' · ' + fE(eurB) + (fin ? ' perdus' : ' à sauver') : ''}</span>`;
      const axe = k === 'L' ? '<div class="vt-ax l"><span>stock face à ' + OP_VIE_JOURS + ' jours de vente</span></div>' : `<div class="vt-ax">${H.map(h => `<span>${h} h</span>`).join('')}</div>`;
      const vide = !V.length ? `<div class="vt-vide">${F.ko || F.att ? (B.some(x => x.e.c !== 'ok') ? 'rien dans les filtres choisis' : '✓ rien ne va manquer d’ici la fermeture') : 'aucun produit dans les filtres choisis'}</div>` : '';
      return `<div class="vt-b${ouvert ? ' on' : ''}"><div class="vt-h"><button type="button" class="vt-ht" data-vitb="${k}" aria-expanded="${ouvert ? 'true' : 'false'}"><span class="fl">${ouvert ? '▾' : '▸'}</span><span class="op-vie ${k}">${k}</span><b>${OP_VIE_NOM[k]}</b><span class="r">${fN(B.length)} réf.</span>${resB}</button><span class="cpt">${cpt}</span></div>
        ${ouvert ? `${V.length ? `<div class="vt-t"><span></span>${axe}<span></span><span></span></div>` : ''}${vus.map(x => ligne(x, k)).join('')}${vide}
        ${V.length > MAX ? `<button type="button" class="vt-plus" data-vitall="${k}">${tout ? '▴ replier' : (V.length - MAX === 1 ? '▸ voir le dernier' : '▸ voir les ' + fN(V.length - MAX) + ' autres')}</button>` : ''}` : ''}</div>`;
    }).join('');
    const tete = `<span class="db-mini" style="margin-left:auto">${suite ? `prochaine cuisson : <b>${esc(suite.nom)}</b> à ${esc(suite.de)}${suite.four ? ' (four ' + esc(suite.four) + ')' : ''}` : (fin ? '' : 'plus de cuisson prévue aujourd’hui')}</span>`;
    const ouverte = !!S.vitCarte;
    const bilan = VM.n ? `${fN(VM.n)} ${fin ? (VM.n > 1 ? 'produits ont manqué' : 'produit a manqué') : (VM.n > 1 ? 'produits vont manquer' : 'produit va manquer')}${VM.eur >= 1 ? ' · ' + fE(VM.eur) + (fin ? ' perdus' : ' à sauver') : ''}` : '✓ rien ne va manquer';
    return `<div class="db-card op-bloc vt${ouverte ? '' : ' vt-replie'}" id="op-vit"><div class="ct"><button type="button" class="vt-tog" data-vitcarte aria-expanded="${ouverte ? 'true' : 'false'}"><span class="fl">${ouverte ? '▾' : '▸'}</span><span class="op-h2">La vitrine</span>${ouverte ? '' : `<span class="vt-tog-r${VM.n ? '' : ' ok'}">${bilan}</span>`}</button>${tete}</div>${ouverte ? `${blocs}
      <div class="vt-leg"><span><i class="ok"></i>en vitrine</span><span><i class="att"></i>vitrine basse</span><span><i class="ko"></i>vide alors que des clients le demandent</span></div>` : ''}</div>`;
  }
  function vitStock(D, p) {
    const { U, now } = D, H = Array.isArray(U.heures) ? U.heures : [], t = now == null ? null : now / 60;
    const prevH = h => +((p.prevH || {})[h]) || 0;
    const reste = t == null ? 0 : H.reduce((a, h) => a + prevH(h) * Math.max(0, Math.min(1, h + 1 - t)), 0);
    const st = Math.max(0, +p.stock || 0);
    const futur = t == null ? [] : (Array.isArray(U.cuissons) ? U.cuissons : []).filter(c => !c.valide && opMin(c.de) > now)
      .map(c => ({ nom: c.nom, de: c.de, q: +(((c.lignes || []).find(l => l.pid === p.pid) || {}).sortie) || 0 })).filter(c => c.q > 0);
    const prevu = futur.reduce((a, c) => a + c.q, 0);
    const suite = t == null ? null : (Array.isArray(U.cuissons) ? U.cuissons : []).filter(c => !c.valide && opMin(c.de) > now).sort((a, b) => opMin(a.de) - opMin(b.de))[0] || null;
    const long = opVieDe(p) === 'L';
    const rec = t == null ? 0 : (long ? opRecuireLong(U, p, now) : Math.max(0, Math.ceil(reste - st - prevu - 0.25)));
    return { reste, st, futur, prevu, suite, rec, long, sans: st + prevu - reste, avec: st + prevu + rec - reste, plaque: p.conseil && p.conseil.plaque ? +p.conseil.plaque : null };
  }
  function stkCourbe(D, p, K) {
    const { U, now } = D, H = Array.isArray(U.heures) ? U.heures : [], n = H.length;
    if (!n) { return ''; }
    const W = 580, HH = 240, m = { l: 30, r: 14, t: 30, b: 26 }, bw = (W - m.l - m.r) / n, t = now == null ? null : now / 60;
    const g = (o, h) => +((o || {})[h]) || 0, cas = h => (Array.isArray(p.cases) ? p.cases : []).find(c => c.h === h);
    const moy = H.map(h => g(p.moy, h)), vc = H.map(h => (p.vc || {})[h] == null ? null : +p.vc[h]);
    const c0 = cas(H[0]), dep = c0 ? Math.max(0, +c0.q + (+c0.v || 0)) : 0;
    const passe = [[H[0], dep]].concat(H.filter(h => { const c = cas(h); return c && c.reel && (t == null || h + 1 <= t); }).map(h => [h + 1, Math.max(0, +cas(h).q)]));
    if (t != null) { passe.push([t, K.st]); }
    // La vitrine à venir : les cuissons prévues, la recuisson proposée (à la prochaine cuisson, sinon tout de suite), la prévision au prorata.
    const proj = [];
    if (t != null && t < H[n - 1] + 1) {
      let cur = K.st + (K.suite ? 0 : K.rec); proj.push([t, cur]);
      const tS = K.suite ? opMin(K.suite.de) / 60 : null;
      H.forEach(h => { if (h + 1 <= t) { return; }
        K.futur.forEach(f => { const x = opMin(f.de) / 60; if (x >= h && x < h + 1) { cur += f.q; } });
        if (K.rec && tS != null && tS >= h && tS < h + 1) { cur += K.rec; }
        cur -= g(p.prevH, h) * (h + 1 - Math.max(h, t)); proj.push([h + 1, Math.max(0, cur)]); });
    }
    const mx = Math.max(1, dep, ...moy, ...vc.map(v => v || 0), ...passe.map(x => x[1]), ...proj.map(x => x[1]));
    const pas = mx <= 6 ? 1 : mx <= 12 ? 2 : mx <= 30 ? 5 : mx <= 60 ? 10 : mx <= 150 ? 25 : 50, top = Math.ceil(mx / pas) * pas;
    const X = x => m.l + bw * (x - H[0]), Y = v => m.t + (HH - m.t - m.b) * (1 - v / top), y0 = Y(0);
    let s = '';
    for (let v = 0; v <= top + 1e-9; v += pas) { s += `<line x1="${m.l}" x2="${W - m.r}" y1="${Y(v).toFixed(1)}" y2="${Y(v).toFixed(1)}" class="gl"/><text class="ax" x="${m.l - 6}" y="${(Y(v) + 3.5).toFixed(1)}" text-anchor="end">${v}</text>`; }
    if (t != null) { s += `<rect x="${X(t).toFixed(1)}" y="${m.t}" width="${Math.max(0, X(H[n - 1] + 1) - X(t)).toFixed(1)}" height="${(y0 - m.t).toFixed(1)}" class="fu"/>`; }
    H.forEach((h, i) => { const x0 = X(h) + bw * 0.18, w = bw * 0.3;
      if (moy[i] > 0) { s += `<rect x="${x0.toFixed(1)}" y="${Y(moy[i]).toFixed(1)}" width="${w.toFixed(1)}" height="${(y0 - Y(moy[i])).toFixed(1)}" rx="3" class="my"><title>${h} h · moyenne ${nf(moy[i], 1)}</title></rect>`; }
      if (vc[i] != null && (t == null || h <= t)) { s += `<rect x="${(x0 + w + 2).toFixed(1)}" y="${Y(vc[i]).toFixed(1)}" width="${w.toFixed(1)}" height="${(y0 - Y(vc[i])).toFixed(1)}" rx="3" class="vc"><title>${h} h · vendu aujourd’hui ${fN(vc[i])}</title></rect>`; }
      const c = cas(h);
      if (c && c.reel && +c.q <= 0.05 && (g(p.prevH, h + 1) >= 0.3 || (i === n - 1 && g(p.prevH, h) >= 0.3))) { s += `<rect x="${(X(h) + 2).toFixed(1)}" y="${(y0 + 2).toFixed(1)}" width="${(bw - 4).toFixed(1)}" height="4" rx="2" class="vd"><title>${h} h · vide</title></rect>`; }
      s += `<text class="ax" x="${(X(h) + bw / 2).toFixed(1)}" y="${HH - 9}" text-anchor="middle">${h} h</text>`; });
    const repere = (x, lb, cls) => { const xx = X(x); return `<line x1="${xx.toFixed(1)}" x2="${xx.toFixed(1)}" y1="${m.t - 4}" y2="${y0.toFixed(1)}" class="cu ${cls}"/><text class="lb ${cls}" x="${xx.toFixed(1)}" y="${m.t - 9}" text-anchor="${xx < m.l + 50 ? 'start' : (xx > W - 60 ? 'end' : 'middle')}">${lb}</text>`; };
    (Array.isArray(U.cuissons) ? U.cuissons : []).forEach(c => { const l = (c.lignes || []).find(x => x.pid === p.pid); if (l && +l.sortie > 0 && opMin(c.de) / 60 >= H[0]) { s += repere(opMin(c.de) / 60, '+' + fN(l.sortie) + ' · ' + esc(c.de), t != null && opMin(c.de) > now ? 'av' : ''); } });
    if (K.rec && t != null) { s += repere(K.suite ? opMin(K.suite.de) / 60 : t, '+' + fN(K.rec) + ' proposé', 'pr'); }
    const pts = L => L.map(([x, v]) => X(x).toFixed(1) + ',' + Y(v).toFixed(1)).join(' ');
    s += `<polyline points="${pts(passe)}" class="vi"/>` + passe.slice(1).map(([x, v]) => `<circle cx="${X(x).toFixed(1)}" cy="${Y(v).toFixed(1)}" r="3.2" class="vi"/>`).join('');
    if (proj.length > 1) { const z = proj[proj.length - 1]; s += `<polyline points="${pts(proj)}" class="pj${K.rec ? ' pr' : ''}"/><text class="lb${K.rec ? ' pr' : ' gr'}" x="${(X(z[0]) - 2).toFixed(1)}" y="${(Y(z[1]) - 6).toFixed(1)}" text-anchor="end">ce soir ${fN(z[1])}</text>`; }
    if (t != null) { s += `<line x1="${X(t).toFixed(1)}" x2="${X(t).toFixed(1)}" y1="${m.t - 2}" y2="${y0.toFixed(1)}" class="nw"/>`; }
    return `<svg viewBox="0 0 ${W} ${HH}" class="sk-gr" role="img" aria-label="La journée de ${esc(p.nom)} heure par heure">${s}</svg>`;
  }
  function stkFermer() { const r = S.stk && S.stk.retour; S.stk = null; stkRendre(); if (r && r.focus) { try { r.focus(); } catch (e) { /* la ligne a été redessinée */ } } }
  function stkRendre() {
    let box = document.getElementById('db-stk');
    if (!S.stk) { if (box) { box.innerHTML = ''; } { document.documentElement.classList.remove('db-fiche-ouverte'); } return; }
    const D = opDonnees(), U = D.U, p = U && (D.prods || []).find(x => String(x.pid) === String(S.stk.pid));
    if (!p) { S.stk = null; if (box) { box.innerHTML = ''; } return; }
    if (!box) { box = document.createElement('div'); box.id = 'db-stk'; window.DashTfb.host.appendChild(box); }
    document.documentElement.classList.add('db-fiche-ouverte');
    const K = vitStock(D, p), fin = D.now == null, k = opVieDe(p), pl = (n, m) => fN(n) + ' ' + m + (Math.round(n) >= 2 ? 's' : '');
    const jour = esc(U.jourNom || '') + (/s$/.test(U.jourNom || '') ? '' : 's'), sem = U.base && U.base.semaines ? U.base.semaines : 6;
    const q = (v, lb) => `<div><b>${v}</b>${lb}</div>`;
    let rep;
    if (fin) {
      const lu = Math.max(0, +p.stock || 0);
      const e = vitLire(D, p);
      rep = `<div class="sk-rep no"><span class="big">${fN(lu)}</span><span class="t"><b>Journée terminée</b><span>sorti ${fN(p.sorti)} · vendu ${fN(p.vendu)} · ${pl(lu, 'pièce')} en vitrine à la fermeture${e.c !== 'ok' && !K.long ? ' · ' + esc(e.txt) + ', ' + pl(Math.round(e.q), 'vente') + ' perdue' + (Math.round(e.q) >= 2 ? 's' : '') : ''}</span></span></div>`;
    } else if (K.long) {
      const pj = opParJour(p), pr = opProchaine(U, p, D.now);
      rep = K.rec ? `<div class="sk-rep go"><span class="big">+${fN(K.rec)}</span><span class="t"><b>Refaire ${pl(K.rec, 'pièce')}</b><span>de quoi tenir ${OP_VIE_JOURS} jours de vente</span></span><span class="eq">${q(nf(pj * OP_VIE_JOURS, 1), 'vente de ' + OP_VIE_JOURS + ' jours')}<em>−</em>${q(fN(K.st), 'en stock')}<em>=</em>${q(fN(K.rec), 'à refaire')}</span></div>`
        : `<div class="sk-rep no"><span class="big">${pj > 0 ? nf(K.st / pj, 1) : '—'}</span><span class="t"><b>${pr ? 'Cuisson prévue à ' + esc(pr.de) + ' : ' + fN(pr.q) : 'Stock suffisant'}</b><span>${fN(K.st)} en stock · ${pj > 0 ? nf(pj, 1) + ' vendus par jour, soit ' + nf(K.st / pj, 1) + ' jours de vente' : 'pas de vente lue'}</span></span></div>`;
    } else if (K.rec) {
      const ou = K.suite ? ' dans la cuisson de ' + esc(K.suite.de) : ' maintenant';
      rep = `<div class="sk-rep go"><span class="big">+${fN(K.rec)}</span><span class="t"><b>Recuire ${pl(K.rec, 'pièce')}${ou}</b><span>pour finir la journée au plus juste : ${pl(Math.max(0, Math.round(K.avec)), 'pièce')} ce soir${K.plaque ? ' · plaque de ' + fN(K.plaque) : ''}</span></span>
        <span class="eq">${q(nf(K.reste, 1), 'à vendre d’ici la fermeture')}<em>−</em>${q(fN(K.st), 'en vitrine')}${K.prevu ? '<em>−</em>' + q(fN(K.prevu), 'déjà prévu') : ''}<em>=</em>${q(fN(K.rec), 'à recuire')}</span></div>`;
    } else {
      const reste = Math.max(0, Math.round(K.sans));
      rep = `<div class="sk-rep no"><span class="big">0</span><span class="t"><b>Pas de recuisson</b><span>${fN(K.st)} en vitrine${K.prevu ? ' et ' + fN(K.prevu) + ' prévu' + (K.prevu >= 2 ? 's' : '') : ''} pour ${nf(K.reste, 1)} à vendre : ${reste ? pl(reste, 'pièce') + ' en trop ce soir' : 'juste assez'}</span></span>
        <span class="eq">${q(fN(K.st + K.prevu), K.prevu ? 'en vitrine et prévu' : 'en vitrine')}<em>−</em>${q(nf(K.reste, 1), 'à vendre d’ici la fermeture')}<em>=</em>${q(fN(reste), 'en trop ce soir')}</span></div>`;
    }
    const cu = (Array.isArray(U.cuissons) ? U.cuissons : []).map(c => { const l = (c.lignes || []).find(x => x.pid === p.pid); return l && +l.sortie > 0 ? `<div><span>${esc(c.nom)} · ${esc(c.de)}${!fin && opMin(c.de) > D.now ? ' <small>à venir</small>' : ''}</span><b>+${fN(l.sortie)}</b></div>` : ''; }).join('')
      + (K.rec && !fin && !K.long ? `<div class="pr"><span>proposé · ${K.suite ? esc(K.suite.nom) + ' ' + esc(K.suite.de) : 'maintenant'}</span><b>+${fN(K.rec)}</b></div>` : '');
    const sc = K.rec && !fin && !K.long ? `<div class="sk-sc"><div class="a">Sans recuisson<b>${K.sans < -0.5 ? 'vide, ' + pl(Math.round(-K.sans), 'vente') + ' perdue' + (Math.round(-K.sans) >= 2 ? 's' : '') : fN(Math.max(0, K.sans)) + ' ce soir'}</b></div><div class="b">Avec +${fN(K.rec)}<b>${fN(Math.max(0, Math.round(K.avec)))} ce soir</b></div></div>` : '';
    const neg = +p.stock < -0.5 ? `<div class="sk-nt">TF Buddy compte ${fN(+p.stock)} : ${pl(-Math.round(+p.stock), 'vente')} au-delà des sorties déclarées. Le calcul part d’une vitrine vide.</div>` : '';
    const lg = `<div class="sk-lg"><span><i class="my"></i>moyenne des ${sem} derniers ${jour}</span><span><i class="vc"></i>vendu aujourd’hui</span><span><i class="l vi"></i>en vitrine</span>${!fin ? `<span><i class="l pj${K.rec ? ' pr' : ''}"></i>${K.rec ? 'avec la recuisson' : 'prévu'}</span>` : ''}</div>`;
    const lien = `<button type="button" class="sk-fi" data-fprod="${esc(p.pid)}" data-fnom="${esc(p.nom)}" data-fq="${p.vendu != null ? p.vendu : ''}" data-fv="${p.vendu != null && p.prix ? (+p.vendu * +p.prix).toFixed(2) : ''}" data-ft="" data-fc="" data-fcat="${esc(p.cat || '')}">la fiche du produit ›</button>`;
    box.innerHTML = `<div class="fi-voile" data-skfermer="1"></div><div class="fi-modale sk-modale" role="dialog" aria-modal="true" aria-label="Le stock de ${esc(p.nom)}">
      <div class="fi-hd"><span class="op-vie ${k}">${k}</span><div class="t"><h2>${esc(p.nom)}</h2><div class="s">${esc(p.cat || '')}${p.cat ? ' · ' : ''}${esc(nomShop())} · ${fin ? 'journée terminée' : 'à ' + esc(U.maintenant || opHM(D.now))}${p.prix ? ' · prix ' + fU(+p.prix) : ''} · ${lien}</div></div><button type="button" class="fi-x" data-skfermer="1" aria-label="Fermer">✕</button></div>
      <div class="fi-bd">${rep}<div class="sk-duo"><div>${lg}${stkCourbe(D, p, K)}${neg}</div><div class="sk-cu"><h4>Les cuissons du jour</h4>${cu || '<div><span>aucune cuisson prévue</span><b>—</b></div>'}${sc}</div></div></div></div>`;
    box.querySelectorAll('[data-skfermer]').forEach(b => b.addEventListener('click', stkFermer));
    box.querySelectorAll('[data-fprod]').forEach(b => b.addEventListener('click', () => { ouvrirProduit(b); }));
  }
  function opVitrine(D, mob) {
    if (!mob) { return opVitrineE(D); }
    const { now, U, prods } = D;
    const k = S.opVie;
    const N = {}; OP_VIES.forEach(x => { N[x] = opNiveau(prods.filter(p => opVieDe(p) === x)); });
    const onglet = x => { const n = N[x];
      const jauge = x === 'L' ? (n.parJ > 0 ? Math.min(100, 100 * n.st / (n.parJ * OP_VIE_JOURS)) : null) : (n.reste > 0.5 ? Math.min(100, 100 * n.st / n.reste) : null);
      const lib = x === 'L' ? (n.parJ > 0 ? `${nf(n.st / n.parJ, 1)} jour${n.st / n.parJ >= 2 ? 's' : ''} de vente` : 'pas de vente lue')
        : (now == null ? (x === 'S' ? `${fN(n.fin)} jeté${n.fin >= 2 ? 's' : ''} ce soir` : `${fN(n.fin)} pour demain`) : (n.reste > 0.5 ? `pour ${fN(n.reste)} à vendre d’ici la fermeture` : 'plus rien à vendre aujourd’hui'));
      const al = x === 'L' ? (n.sous ? `<span class="op-vd rupture">${n.sous} sous le stock</span>` : '') : (n.rupt ? `<span class="op-vd rupture">${n.rupt} vide${n.rupt > 1 ? 's' : ''}</span>` : '') + (n.manq ? `<span class="op-vd manque">${n.manq} va manquer</span>` : '');
      if (mob) { return `<button type="button" class="op-v3 ${x}${x === k ? ' on' : ''}" data-opvie="${x}" title="${esc(lib)}${n.val > 0 ? ' · ' + fE(n.val) : ''}"><span class="hd"><span class="op-vie ${x}">${x}</span><b>${OP_VIE_NOM[x]}</b></span>
        <span class="niv"><b>${fN(n.st)}</b> ${x === 'L' ? 'en stock' : 'en vitrine'}</span>${al ? `<span class="al">${al}</span>` : ''}</button>`; }
      return `<button type="button" class="op-v3 ${x}${x === k ? ' on' : ''}" data-opvie="${x}"><span class="hd"><span class="op-vie ${x}">${x}</span><b>${OP_VIE_NOM[x]}</b><small>${fN(n.n)} réf.${mob ? '' : ' · ' + OP_VIE_SOUS[x]}</small></span>
        <span class="niv"><b>${fN(n.st)}</b> pièce${n.st >= 2 ? 's' : ''} ${x === 'L' ? 'en stock' : 'en vitrine'}${n.val > 0 ? ` · ${fE(n.val)}` : ''}</span>
        ${jauge != null ? `<span class="jg"><i style="width:${jauge.toFixed(0)}%"></i></span>` : ''}<span class="lib">${lib}</span>${al ? `<span class="al">${al}</span>` : ''}</button>`; };
    const L = prods.filter(p => opVieDe(p) === k);
    const corps = L.length ? opArbre(D, L, mob, k) : `<div class="op-vvide">Aucune référence en ${OP_VIE_NOM[k].toLowerCase()} ce jour.</div>`;
    const tete = mob ? `<span class="db-mini" style="margin-left:auto">${fN(U.totaux && U.totaux.stock)} en vitrine</span>`
      : `<span class="db-mini" style="margin-left:auto">${fN(U.totaux && U.totaux.sorti)} sorties · ${fN(U.totaux && U.totaux.vendu)} vendues · ${fN(U.totaux && U.totaux.stock)} en vitrine</span>`;
    return `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">La vitrine</span>${tete}</div><div class="op-v3s">${OP_VIES.map(onglet).join('')}</div>${corps}</div>`;
  }
  function opDonnees() {
    const now = opMaintenant(), fin = now == null;
    const U = S.aux[cleOpSuivi()], ST = S.st[cleSt()], JD = S.aux['jourM|' + S.date], m = magasin(JD);
    const CM = S.aux['cmd|' + S.shop], SK = S.aux['stock|' + S.shop];
    const CA = S.aux[cleCanaux()], INV = S.aux[cleInv()];
    const prods = U && Array.isArray(U.produits) ? U.produits.slice().sort((a, b) => (OP_RANG[a.verdict] ?? 4) - (OP_RANG[b.verdict] ?? 4) || ((b.conseil && b.conseil.pieces) || 0) - ((a.conseil && a.conseil.pieces) || 0)) : [];
    const vides = prods.filter(p => p.verdict === 'rupture'), manques = prods.filter(p => p.verdict === 'manque'), trop = prods.filter(p => p.verdict === 'trop');
    const cuissons = U && Array.isArray(U.cuissons) ? U.cuissons : [];
    const prochaine = now == null ? null : cuissons.filter(c => opMin(c.four) > now).sort((a, b) => opMin(a.four) - opMin(b.four))[0] || null;
    const planTout = m && Array.isArray(m.planning) ? m.planning : [];
    const planning = planTout.filter(p => !p.absence), absents = planTout.filter(p => p.absence);
    const enPoste = now == null ? [] : planning.filter(p => opMin(p.debut) <= now && now < opMin(p.fin));
    const releve = now == null ? null : planning.filter(p => opMin(p.debut) > now).sort((a, b) => opMin(a.debut) - opMin(b.debut))[0] || null;
    const cmd = CM && CM.commandes ? CM.commandes : null;
    const nowStr = AUJ + ' ' + opHM(now == null ? 23 * 60 + 59 : now);
    const lignesC = cmd && Array.isArray(cmd.lignes) ? cmd.lignes : [];
    const retard = lignesC.filter(l => String(l.quand || '') < nowStr && String(l.quand || '').slice(0, 10) < AUJ + 'z');
    const retardN = cmd ? (cmd.retard != null ? cmd.retard : retard.length) : 0;
    const caZ = m && m.ca != null;
    const ca = caZ ? m.ca : (ST && ST.totaux ? ST.totaux.ca : null), tk = m && m.tickets != null ? m.tickets : (ST && ST.totaux ? ST.totaux.tickets : null);
    // Les heures du jour : celles de /ventes/stats, sinon de margin-heatmap, raccordées au CA du rapport de caisse (la
    // courbe finit sur le chiffre du jour). L'heure où le cockpit a lu TF Buddy (`cache.le`), dite une fois au résumé.
    const hBrut = ST && Array.isArray(ST.heures) && ST.heures.length ? ST.heures : (m && Array.isArray(m.heures) ? m.heures : []);
    const heures = caZ ? opRaccordHeures(hBrut, m.ca) : hBrut;
    const lu = caZ && JD && JD.estAujourdhui && JD.cache && JD.cache.le ? opLuA(JD.cache.le) : null;
    const sk = SK && !SK.indispo ? SK : null;

    const listeC = CA && Array.isArray(CA.liste) ? CA.liste : [];
    return { now, fin, U, ST, JD, m, CM, SK, CA, INV, prods, vides, manques, trop, cuissons, prochaine, planning, absents, enPoste, releve, cmd, lignesC, retard, retardN, ca, tk, heures, lu, sk, listeC };
  }
  function opRaccordHeures(H, ca) {
    if (!Array.isArray(H) || !H.length || ca == null || !(+ca > 0)) { return Array.isArray(H) ? H : []; }
    const somme = H.reduce((t, x) => t + (+x.ca || 0), 0);
    if (!(somme > 0)) { return H; }
    const k = +ca / somme, r2 = v => Math.round(v * 100) / 100;
    let der = -1;
    H.forEach((x, i) => { if ((+x.ca || 0) !== 0 && (der < 0 || +x.h >= +H[der].h)) { der = i; } });
    const out = H.map(x => Object.assign({}, x, { ca: r2((+x.ca || 0) * k) }));
    out[der].ca = r2(+ca - out.reduce((t, x, i) => i === der ? t : t + x.ca, 0));
    return out;
  }
  function opLuA(iso) {
    const t = new Date(iso);
    if (isNaN(t)) { return null; }
    try { return t.toLocaleTimeString('fr-BE', { timeZone: 'Europe/Brussels', hour: '2-digit', minute: '2-digit', hour12: false }).replace(':', ' h '); }
    catch (e) { return t.toTimeString().slice(0, 5).replace(':', ' h '); }
  }
  const fSP = n => n == null ? '—' : (n >= 0 ? '+ ' : '− ') + fP(Math.abs(n));
  const sensDe = (d, inv) => d == null ? 'eq' : (Math.abs(d) < 1 ? 'eq' : ((d > 0) !== !!inv ? 'ok' : 'ko'));
  function opDuelBase(D) {
    const { now, fin, m, ca, tk } = D;
    const j7 = m && m.j7 ? m.j7 : null;
    const obj = m && m.objectifJour ? m.objectifJour : null;
    const proj = m && !fin && m.projection != null && m.projectionPart != null && m.projectionPart < 100 ? m.projection : null;
    const dCa = j7 && j7.ca && ca != null ? 100 * (ca - j7.ca) / j7.ca : null;
    const dTk = j7 && j7.tickets && tk != null ? 100 * (tk - j7.tickets) / j7.tickets : null;
    const proA = m && m.caPro != null && m.ticketsPro != null && ca != null && tk != null;
    const PP = panPaire({ ca, tk, caC: proA ? Math.max(0, ca - m.caPro) : null, tkC: proA ? Math.max(0, tk - m.ticketsPro) : null },
      j7 ? { ca: j7.ca, tk: j7.tickets, caC: j7.caComptoir, tkC: j7.ticketsComptoir } : null);
    const panA = j7 ? PP.a : (tk ? (proA ? (tk - m.ticketsPro > 0 ? Math.max(0, ca - m.caPro) / (tk - m.ticketsPro) : null) : ca / tk) : null);
    const panBase = j7 ? PP.base : (proA ? 'comptoir' : 'total'), pan7 = j7 ? PP.b : null;
    const pan7J = j7 ? (panBase === 'comptoir' ? (j7.ticketsComptoirJour > 0 ? j7.caComptoirJour / j7.ticketsComptoirJour : null) : (j7.ticketsJour ? j7.caJour / j7.ticketsJour : null)) : null;
    const dPan = panA != null && pan7 ? 100 * (panA - pan7) / pan7 : null;
    const dProj = proj != null && j7 && j7.caJour ? 100 * (proj - j7.caJour) / j7.caJour : null;
    const mb7 = j7 && j7.mb != null && j7.ca ? j7.mb : null, mb7Pct = mb7 != null ? 100 * mb7 / j7.ca : null;
    const mbPct = m && m.margeBrutePct != null ? m.margeBrutePct : (m && m.ca && m.margeBrute != null ? 100 * m.margeBrute / m.ca : null);
    const dMb = mbPct != null && mb7Pct != null ? mbPct - mb7Pct : null;
    const jourNom = JOURS_L ? JOURS_L[new Date(S.date + 'T12:00:00').getDay()] : 'J−7';
    const lblB = j7 ? (j7.moment ? jourNom + ' dernier à ' + j7.moment : jourNom + ' dernier') : 'J−7';
    const caPro = m && m.caPro != null ? +m.caPro : null, part = m && m.partProHabituelle != null ? +m.partProHabituelle : null;
    const caProR = caPro == null ? null : proR(m);
    const objB = obj && part != null ? obj * part / 100 : null, objC = obj ? obj - (objB || 0) : null;
    return { j7, obj, proj, dCa, dTk, dPan, dProj, panA, pan7, pan7J, panBase, mb7, mb7Pct, mbPct, dMb, jourNom, lblB, moment: j7 && j7.moment ? j7.moment : null, caPro, caProR, part, objB, objC };
  }
  const JOURS_L = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  function opDuel(D, o) {
    const { now, fin, JD, m, ca, tk } = D;
    // o.comptoir : la jauge du comptoir seul (opDuelSplit) ; o.j7Total : J−7 sans son B2B lu, comptoir et pro ensemble.
    const cpt = !!(o && o.comptoir), mob = false, sous7 = cpt ? (o.j7Total ? 'comptoir + pro · ' : (mob ? '' : 'comptoir · ')) : '';
    const estAuj = !!(JD && JD.estAujourdhui);
    if (!m) { return `<div class="op-duel"><div class="dh"><span class="lab">Objectif du jour</span><span class="dr">${S.err['jourM|' + S.date] ? esc(S.err['jourM|' + S.date]) : 'lecture du Résultat du jour…'}</span></div>${opSk()}</div>`; }
    const B = opDuelBase(D), j7 = B.j7, obj = B.obj;
    const haut = Math.max(ca || 0, j7 ? Math.max(j7.ca || 0, j7.caJour || 0) : 0, B.proj || 0), depasse = !!obj && haut > obj;
    const echelle = obj ? (depasse ? haut * 1.06 : obj) : Math.max(haut, 1);
    const pct = v => Math.max(0, Math.min(100, 100 * (v || 0) / echelle)), pO = obj ? pct(obj) : null;
    const atteint = obj && ca != null && ca >= obj;
    const part = m.projectionPart != null ? Math.max(0, Math.min(100, m.projectionPart)) : null;
    // Les étiquettes : à droite de leur ancre quand la place le permet, sinon à l'intérieur du segment (à gauche de
    // l'ancre) ; deux étiquettes qui se chevaucheraient fusionnent. Au téléphone, la seconde passe sous la barre (css).
    const tel = innerWidth <= 700 || document.documentElement.classList.contains('mob');
    const barPx = Math.max(200, tel ? innerWidth - 60 - (0) : innerWidth - 250);
    const larg = t => (t.replace(/<[^>]+>/g, '').length * (tel ? 5.8 : 6.6) + 18) * 100 / barPx;
    const pill = (e, ded) => `<span class="val${e.cls ? ' ' + e.cls : ''}${ded ? ' dedans' : ''}${tel && e.cls && e.p < larg(e.txt) ? ' g' : ''}" style="left:${e.p.toFixed(1)}%"${e.titre ? ` title="${e.titre}"` : ''}>${e.txt}</span>`;
    const etiquettes = L => {
      if (!L.length) { return ''; }
      const a = L[0], wa = larg(a.txt);
      if (L.length === 1) { return pill(a, a.p + wa > 100 && a.p - wa >= 0); }
      const b = L[1], wb = larg(b.txt);
      if (tel) { return pill(a, a.p + wa > 100 && a.p - wa >= 0) + pill(b, false); }
      const bDed = b.p + wb > 100, limite = bDed ? b.p - wb : b.p;
      const aDed = a.p + wa > limite - 1 && a.p - wa >= 0;
      if (aDed && bDed && b.p - wb < a.p) { return pill({ p: b.p, txt: a.txt + ' → ' + b.txt, cls: b.cls, titre: b.titre }, true); }
      return pill(a, aDed) + pill(b, bDed);
    };
    const piste = (lb, sous, segs, L) => `<div class="op-piste${segs.includes('seg j7') ? ' p7' : ''}"><div class="pl"><b>${lb}</b><small>${sous}</small></div><div class="pb">${segs}${depasse ? `<i class="objm" style="left:${pO.toFixed(1)}%" title="objectif ${fE(obj)}"></i>` : ''}${part != null && !fin ? `<i class="temps" style="left:${(obj ? pct(obj * part / 100) : part).toFixed(1)}%" title="${fP0(part)} de la journée écoulée"></i>` : ''}${etiquettes(L)}</div></div>`;
    let h = `<div class="op-duel"><div class="dh"><span class="lab">Objectif ${cpt ? 'comptoir ' : ''}du ${esc(B.jourNom)}${obj ? `<b>${fE(obj)}</b>` : ''}</span>${atteint ? '<span class="chip ok">objectif atteint</span>' : ''}<span class="dr">${fin ? 'journée terminée' : opHM(now) + (part != null ? ' · ' + fP0(part) + ' de la journée écoulée' : '')}</span></div>`;
    const pA = pct(ca), pP = B.proj != null ? pct(B.proj) : null;
    const LA = [];
    if (ca != null) { LA.push({ p: pA, txt: fE(ca) + (obj ? ' · ' + fP0(100 * ca / obj) : ''), cls: '' }); }
    if (pP != null && pP > pA) { LA.push({ p: pP, txt: 'projection ' + fE(B.proj), cls: 'proj', titre: 'au rythme de la journée, ' + fE(B.proj) + ' ce soir' }); }
    h += piste(estAuj ? 'Aujourd’hui' : 'Cette journée', (cpt && !mob ? 'comptoir · ' : '') + (fin ? (estAuj ? 'journée terminée' : fD(S.date)) : 'à ' + opHM(now)),
      `<div class="seg ${atteint ? 'or' : 'fait'}" style="width:${pA.toFixed(1)}%"></div>${pP != null && pP > pA ? `<div class="seg proj" style="left:${pA.toFixed(1)}%;width:${(pP - pA).toFixed(1)}%" title="projection au rythme de la journée : ${fE(B.proj)}"></div>` : ''}`, LA);
    if (j7) {
      const p7 = pct(j7.ca), p7j = j7.moment ? pct(j7.caJour) : p7;
      const L7 = [{ p: p7, txt: fE(j7.ca) + (j7.moment ? ' à ' + esc(j7.moment) : (obj ? ' · ' + fP0(100 * j7.ca / obj) : '')), cls: '' }];
      if (j7.moment) { L7.push({ p: p7j, txt: 'journée ' + fE(j7.caJour) + (obj ? ' · ' + fP0(100 * j7.caJour / obj) : ''), cls: 'fin' }); }
      h += piste(B.jourNom.charAt(0).toUpperCase() + B.jourNom.slice(1) + ' dernier', sous7 + fD(j7.date),
        `<div class="seg j7" style="width:${p7.toFixed(1)}%"></div>${j7.moment && p7j > p7 ? `<div class="seg j7j" style="left:${p7.toFixed(1)}%;width:${(p7j - p7).toFixed(1)}%"></div>` : ''}`, L7);
    } else {
      h += `<div class="op-piste"><div class="pl"><b>${esc(B.jourNom.charAt(0).toUpperCase() + B.jourNom.slice(1))} dernier</b><small>pas de ventes lues</small></div><div class="pb"></div></div>`;
    }
    h += depasse ? `<div class="op-dax ab"><span>0 €</span><span class="o${pO > 80 ? ' d' : ''}" style="left:${pO.toFixed(1)}%">objectif ${cpt ? 'comptoir ' : ''}${fE(obj)}</span></div>`
      : `<div class="op-dax"><span>0 €</span><span>${fE(echelle / 2)}</span><span>${obj ? 'objectif ' + (cpt ? 'comptoir ' : '') + fE(obj) : fE(echelle)}</span></div>`;
    return h + opRuban(D, ca, j7, B.jourNom, cpt) + '</div>';
  }
  function opDuelSplit(D) {
    const { m, ca } = D;
    if (!m || ca == null) { return opDuel(D); }
    const B = opDuelBase(D), j7 = B.j7;
    if (B.caPro == null) { return opDuel(D); }
    const caC = Math.max(0, ca - B.caPro);
    // Le comptoir de J−7 : celui du serveur quand il le donne (le même que le panier comptoir), sinon CA − CA pro.
    const j7Lu = !!(j7 && (j7.caComptoir != null || j7.caPro != null));
    const j7C = j7 && j7Lu ? Object.assign({}, j7, { ca: j7.caComptoir != null ? +j7.caComptoir : Math.max(0, j7.ca - j7.caPro),
      caJour: j7.caComptoirJour != null ? +j7.caComptoirJour : Math.max(0, j7.caJour - (j7.caProJour || 0)) }) : j7;
    const mC = Object.assign({}, m, { objectifJour: B.objC, j7: j7C, caPro: null, partProHabituelle: null,
      projection: m.projection != null && ca > 0 ? m.projection * caC / ca : m.projection });
    return opDuel(Object.assign({}, D, { ca: caC, m: mC }), { comptoir: true, j7Total: !!j7 && !j7Lu }) + opDuelPro(D, B);
  }
  function opDuelPro(D, B) {
    const { JD, m } = D, j7 = B.j7, estAuj = !!(JD && JD.estAujourdhui);
    const ca = (B.caProR != null ? B.caProR : B.caPro) || 0, n = +m.ticketsPro || 0, objB = B.objB;
    const p7 = j7 && j7.caPro != null ? +proR(j7) : null, p7j = j7 && j7.caProJour != null ? +proR(j7, 'caProJour') : null;
    // Un magasin sans B2B (rien aujourd'hui, ni à J−7, ni d'habitude) : pas de seconde jauge.
    if (!ca && !p7j && !objB) { return ''; }
    const echelle = Math.max(objB || 0, ca, p7j || 0, 1) * 1.08, pct = v => Math.max(0, Math.min(100, 100 * (v || 0) / echelle)), pO = objB ? pct(objB) : null;
    const marque = pO != null ? `<i class="objm" style="left:${pO.toFixed(1)}%" title="part B2B habituelle ${fE(objB)}"></i>` : '';
    const val = (p, t, cls) => `<span class="val${cls ? ' ' + cls : ''}${p > 72 ? ' dedans' : ''}" style="left:${p.toFixed(1)}%">${t}</span>`;
    const piste = (lb, sous, segs, j) => `<div class="op-piste${segs.includes('seg j7') ? ' p7' : ''}"${j ? ` data-b2bj="${esc(j)}"` : ''}><div class="pl"><b>${lb}</b><small>${sous}</small></div><div class="pb">${segs}${marque}</div></div>`;
    const tks = k => fN(k) + ' ticket' + (k > 1 ? 's' : '') + ' pro', jn = B.jourNom.charAt(0).toUpperCase() + B.jourNom.slice(1);
    const jDef = n || !(j7 && j7.date) ? S.date : j7.date;
    let h = `<div class="op-duel b2b" data-b2b="${esc(jDef)}" role="button" tabindex="0" aria-label="Le détail des ventes B2B"><div class="dh"><span class="lab">${objB ? 'Objectif B2B du ' + esc(B.jourNom) + `<b>${fE(objB)}</b>` : 'B2B du ' + esc(B.jourNom)}</span><span class="dr">${tks(n)}${B.part != null ? ' · part habituelle ' + nf(B.part, 0) + ' %' : ' · part habituelle pas encore lue'}</span></div>`;
    const pA = pct(ca);
    h += piste(estAuj ? 'Aujourd’hui' : 'Cette journée', 'B2B · ' + tks(n), `<div class="seg fait" style="width:${pA.toFixed(1)}%"></div>${val(pA, fE(ca) + (objB ? ' · ' + fP0(100 * ca / objB) : ''))}`, S.date);
    if (p7 != null) {
      const q7 = pct(p7), q7j = pct(p7j);
      h += piste(jn + ' dernier', 'B2B · ' + fD(j7.date), `<div class="seg j7" style="width:${q7.toFixed(1)}%"></div>${p7j > p7 ? `<div class="seg j7j" style="left:${q7.toFixed(1)}%;width:${(q7j - q7).toFixed(1)}%"></div>` : ''}`
        + val(q7, fE(p7) + (j7.moment ? ' à ' + esc(j7.moment) : '')) + (p7j > p7 ? val(q7j, 'journée ' + fE(p7j), 'fin') : ''), j7.date);
    } else { h += `<div class="op-piste"><div class="pl"><b>${esc(jn)} dernier</b><small>B2B pas encore lu</small></div><div class="pb"></div></div>`; }
    h += `<div class="op-dax ab"><span>0 €</span>${pO != null ? `<span class="o${pO > 80 ? ' d' : ''}" style="left:${pO.toFixed(1)}%">part B2B habituelle ${fE(objB)}</span>` : ''}</div>`;
    return h + '<div class="op-tap"><span>le détail des tickets</span><span>›</span></div></div>';
  }
  const plu = (n, m) => fN(n) + ' ' + m + (Math.round(n) > 1 ? 's' : '');
  const proR = (o, k) => o && o[(k || 'caPro') + 'ApresRemise'] != null ? +o[(k || 'caPro') + 'ApresRemise'] : (o ? o[k || 'caPro'] : null);
  const bmRemise = c => c.statut === 'remise' || c.statut === 'livrée';
  function opCmdLigne(D) {
    const L = D && Array.isArray(D.listeC) ? D.listeC : [];
    if (!L.length) { return ''; }
    const C = L.filter(c => c.canal === 'compt'), W = L.length - C.length, tot = L.reduce((a, c) => a + (+c.montant || 0), 0);
    // À vérifier : une précommande remise sans ticket caisse, ou une commande pas remise dont l'heure est passée (opCmdVerif).
    const v = opCmdVerif(D).v;
    return `<div class="op-cmdl" data-cmdm="tous" role="button" tabindex="0"><div class="t"><b>Commandes du jour</b><small>comptoir ${C.length} · webshop ${W}${v ? ` · <em>${v} à vérifier</em>` : ''}</small></div><span class="v">${fU(tot)}</span><span class="ch">›</span></div>`;
  }
  function opRuban(D, T, j7, jourNom, cpt) {
    const CA = D && D.CA;
    if (!CA || CA.error || CA.indispo || !Array.isArray(CA.liste) || T == null) { return opCmdLigne(D); }
    const vendue = c => !c.pro && !c.differe && (c.encaissee || bmRemise(c));
    const somme = X => X.reduce((a, c) => a + (+c.montant || 0), 0);
    // h : l'heure de la jauge (null : la journée entière). X : les commandes payées dans la caisse du jour (null : pas lues).
    const avant = (x, h) => !h || String(x || '') <= h;
    const parts = (L, total, X, h) => { const C = L.filter(c => c.canal === 'compt'), W = L.filter(c => c.canal !== 'compt');
      const enc = Array.isArray(X) ? somme(X.filter(c => !c.pro && avant(c.heure, h))) : somme(L.filter(c => c.encaissee));
      return { C, W, direct: Math.max(0, total - enc), cmd: somme(C), web: somme(W) }; };
    const maint = D.now == null || S.date < AUJ ? null : opHM(D.now);
    const A = parts(CA.liste.filter(c => vendue(c) && avant(c.heure, maint)), T, CA.caisseCmd, maint);
    // À venir : les commandes du jour dont le retrait n'est pas encore passé (hors B2B et paiement différé).
    const aVenir = maint ? CA.liste.filter(c => !c.pro && !c.differe && !avant(c.heure, maint)) : [];
    const nAvC = aVenir.filter(c => c.canal === 'compt').length, nAvW = aVenir.length - nAvC;
    const J7 = j7 && CA.j7 && Array.isArray(CA.j7.liste) && CA.j7.date === j7.date ? CA.j7 : null;
    const L7 = J7 ? J7.liste.filter(c => vendue(c) && avant(c.heure, j7.moment)) : null;
    const P = L7 && j7.ca != null ? parts(L7, j7.ca, J7.caisseCmd, j7.moment) : null;
    if (!A.C.length && !A.W.length && !aVenir.length && !(P && (P.C.length || P.W.length))) { return opCmdLigne(D); }
    const tot = A.direct + A.cmd + A.web, pc = v => tot > 0 ? (100 * v / tot >= 10 ? fP0(100 * v / tot) : fP(100 * v / tot)) : '—';
    const jn = esc(String(jourNom || '').slice(0, 3)) + '. ' + (j7 ? fD(j7.date) : '');
    const ecart = (a, b) => b > 0 ? ` · <em class="${a >= b ? 'ok' : 'ko'}">${fSP(100 * (a - b) / b)}</em>` : '';
    const nCC = A.W.filter(c => c.canal === 'cc').length, nLiv = A.W.length - nCC;
    const col = (f, k, nom, v, s, j) => `<div${f ? ` data-cmdm="${f}" role="button" tabindex="0"` : ''}><div class="k"><i class="pt ${k}"></i>${nom}${f ? '<span class="ch">›</span>' : ''}</div><div class="v">${v}</div><div class="s">${s}</div>${P ? `<div class="j">${j}</div>` : ''}</div>`;
    const cols = col('', 'c', 'Comptoir', fE(A.direct), pc(A.direct) + (cpt ? ' · vente directe' : ' · pro compris'), `${jn}${j7 && j7.moment ? ' à ' + esc(j7.moment) : ''}<br>${P ? fE(P.direct) + ecart(A.direct, P.direct) : ''}`)
      + col('compt', 'k', 'Commandes', fU(A.cmd), [A.C.length ? plu(A.C.length, 'prise') + ' au comptoir' : (nAvC ? '' : 'aucune'), nAvC ? nAvC + ' à venir' : ''].filter(Boolean).join(' · '), `${jn}<br>${P ? fU(P.cmd) + ' · ' + P.C.length : ''}`)
      + col('web', 'w', 'Webshop', fU(A.web), [A.W.length ? [nCC ? nCC + ' click & collect' : '', nLiv ? plu(nLiv, 'livraison') : ''].filter(Boolean).join(' · ') : (nAvW ? '' : 'aucune commande'), nAvW ? nAvW + ' à venir' : ''].filter(Boolean).join(' · '), `${jn}<br>${P ? fU(P.web) + ' · ' + P.W.length : ''}`);
    const mix = [[A.direct, 'c'], [A.cmd, 'k'], [A.web, 'w']].filter(x => x[0] > 0).map(([v, k]) => `<i class="${k}" style="flex:${v.toFixed(2)} 0 0"></i>`).join('');
    const V = opCmdVerif(D);
    return `<div class="op-rb"><div class="t"><span>Par canal${maint ? ' · à ' + maint : ''}</span><span>la part de chaque canal</span></div>
      <div class="mix" title="comptoir ${pc(A.direct)} · commandes ${pc(A.cmd)} · webshop ${pc(A.web)}">${mix}</div><div class="col">${cols}</div>
      <div class="bas" data-cmdm="tous" role="button" tabindex="0"><span>toucher un canal : ses commandes${V.v ? ` · <em>${V.v} à vérifier</em>` : ''}</span><span class="ch">›</span></div></div>`;
  }
  function opCmdVerif(D) {
    const L = D && Array.isArray(D.listeC) ? D.listeC : [];
    const maint = S.date < AUJ ? '24:00' : (D.now == null ? '24:00' : opHM(D.now));
    return { L, v: L.filter(c => !c.differe && (bmRemise(c) ? c.canal === 'compt' && c.encaissee === false : String(c.heure || '') < maint)).length };
  }
  function opDuelHeures(D) {
    const { now, fin, ST, m } = D;
    const B = opDuelBase(D), j7 = B.j7;
    const hA = D.heures || [];   // raccordées au CA du rapport de caisse (opDonnees, décision 03)
    const h7 = j7 && Array.isArray(j7.heures) ? j7.heures : [];
    if (!hA.length || !h7.length) { return ''; }
    // Les clients ne se dessinent que si les deux journées ont leurs tickets heure par heure.
    const aTk = hA.some(x => x.tickets != null) && h7.some(x => x.tickets != null);
    const mode = aTk && (S.opCrb === 'tk' || S.opCrb === 'pan') ? S.opCrb : 'ca', champ = mode === 'tk' ? 'tickets' : 'ca';
    const proOk = !!(m && Array.isArray(m.heuresPro) && h7.some(x => x.pro != null))
      && (m.heuresPro.length > 0 || h7.some(x => +x.pro > 0) || +m.partProHabituelle > 0);   // un magasin sans B2B : pas de bascule
    const sep = proOk && S.opPro !== 'combi';
    const proA = new Map(((m && m.heuresPro) || []).map(x => [+x.h, x]));
    const vPro = (x, a, r) => {
      if (mode === 'tk') { return a ? (proA.get(+x.h) || {}).n || 0 : +x.proN || 0; }
      if (a) { const p = proA.get(+x.h) || {}; return r && p.caApresRemise != null ? +p.caApresRemise : +p.ca || 0; }
      return r && x.proApresRemise != null ? +x.proApresRemise : +x.pro || 0;
    };
    const hNow = now == null ? 24 : Math.floor(now / 60), frac = now == null ? 0 : (now % 60) / 60;
    const bascule = aTk ? `<span class="op-crbtog" role="tablist">${[['ca', 'CA'], ['tk', 'Clients'], ['pan', 'Panier']].map(([k, t]) => `<button type="button" class="${mode === k ? 'on' : ''}" data-opcrb="${k}">${t}</button>`).join('')}</span>` : '';
    const basculePro = proOk ? `<span class="op-crbtog" role="tablist"><button type="button" class="${sep ? 'on' : ''}" data-oppro="sep">Comptoir et pro séparés</button><button type="button" class="${sep ? '' : 'on'}" data-oppro="combi">Combinés</button></span>` : '';
    if (mode === 'pan') { return opPanierHeures(D, { B, hA, h7, sep, proA, hNow, frac, entete: basculePro + bascule }); }
    const fmtV = v => mode === 'tk' ? fN(Math.round(v)) + ' clients' : fE(v);
    const cible = mode === 'tk' ? (m && m.refTickets ? m.refTickets : null) : (sep ? B.objC : B.obj);
    const cibleLib = cible == null ? '' : (mode === 'tk' ? 'référence ' + fN(Math.round(cible)) + ' clients' : (sep ? 'objectif comptoir ' : 'objectif ') + fE(cible));
    const cibleB = sep && mode === 'ca' && B.objB ? B.objB : null;
    const cumul = (hs, limite, val) => { let c = 0; const out = []; hs.slice().sort((a, b) => a.h - b.h).forEach(x => { if (limite != null && x.h > limite) { return; } c += Math.max(0, val(x)); const h = Math.min(+x.h, OP_H_FIN - 1), der = out[out.length - 1]; if (der && der.h === h) { der.v = c; } else { out.push({ h, v: c }); } }); return out; };
    const lim = fin ? null : hNow, jn = esc(B.jourNom) + ' dernier', auj = fin ? 'cette journée' : 'aujourd’hui';
    // Les courbes : [points, classe de la ligne, classe du point, étiquette de fin (ou ''), classe de l'étiquette, en paliers].
    const L = sep
      ? [[cumul(h7, null, x => (+x[champ] || 0) - vPro(x, false)), 'l7', 'p7', jn, 't7', false],
         [cumul(h7, null, x => vPro(x, false, true)), 'l7p', 'p7p', '', '', true],
         [cumul(hA, lim, x => (+x[champ] || 0) - vPro(x, true)), 'la', 'pa', auj, 'ta', false],
         [cumul(hA, lim, x => vPro(x, true, true)), 'lap', 'pap', '', '', true]]
      : [[cumul(h7, null, x => +x[champ] || 0), 'l7', 'p7', jn, 't7', false], [cumul(hA, lim, x => +x[champ] || 0), 'la', 'pa', auj, 'ta', false]];
    if (L.some(c => !c[0].length)) { return ''; }
    const fins = L.map(c => c[0][c[0].length - 1].v);
    const h0 = Math.min(6, ...L.map(c => c[0][0].h)), h1 = Math.min(OP_H_FIN, Math.max(19, ...L.map(c => c[0][c[0].length - 1].h + 1)));
    const nowVu = !fin && now != null && hNow + frac < h1;   // passé 20 h, le trait « maintenant » sortirait du graphique
    const mx = Math.max(cible || 0, cibleB || 0, ...fins, 1) * (cible && cible >= Math.max(...fins) ? 1 : 1.08);
    const axe = v => mode === 'tk' ? fN(Math.round(v)) : fN(Math.round(v / 10) * 10);
    const dessine = (W, Hh, pas, cls) => {
      const tel = cls === 'tel';
      const X0 = 44, X1 = W - 16, Y0 = 14, Y1 = Hh - 26;
      const x = hh => X0 + (X1 - X0) * (hh - h0) / (h1 - h0), y = v => Y1 - (Y1 - Y0) * v / mx;
      // Le pro tombe par tickets : en paliers, la marche au milieu de l'heure ; le comptoir monte heure par heure.
      const chemin = (c, palier) => 'M' + x(h0).toFixed(1) + ' ' + y(0).toFixed(1) + ' ' + c.map((p, k) => palier
        ? 'L' + x(p.h + 0.5).toFixed(1) + ' ' + y(k ? c[k - 1].v : 0).toFixed(1) + ' L' + x(p.h + 0.5).toFixed(1) + ' ' + y(p.v).toFixed(1) + ' L' + x(p.h + 1).toFixed(1) + ' ' + y(p.v).toFixed(1)
        : 'L' + x(p.h + 1).toFixed(1) + ' ' + y(p.v).toFixed(1)).join(' ');
      let g = `<svg class="op-crb ${cls}" viewBox="0 0 ${W} ${Hh}">`;
      [0.25, 0.5, 0.75, 1].forEach(f => { g += `<line x1="${X0}" x2="${X1}" y1="${y(mx * f).toFixed(1)}" y2="${y(mx * f).toFixed(1)}" class="gr"/><text x="${X0 - 6}" y="${(y(mx * f) + 3).toFixed(1)}" text-anchor="end" class="ax">${axe(mx * f)}</text>`; });
      if (cible) { g += `<line x1="${X0}" x2="${X1}" y1="${y(cible).toFixed(1)}" y2="${y(cible).toFixed(1)}" class="cib"/><text x="${X0 + 4}" y="${(y(cible) - 4).toFixed(1)}" class="obj">${cibleLib}</text>`; }
      if (cibleB) { g += `<line x1="${X0}" x2="${X1}" y1="${y(cibleB).toFixed(1)}" y2="${y(cibleB).toFixed(1)}" class="cibp"/><text x="${X0 + 4}" y="${(y(cibleB) - 4).toFixed(1)}" class="objp">part B2B habituelle ${fE(cibleB)}</text>`; }
      for (let hh = h0; hh <= h1; hh += pas) { g += `<text x="${x(hh).toFixed(1)}" y="${Hh - 8}" text-anchor="middle" class="ax">${hh} h</text>`; }
      L.forEach(c => { g += `<path d="${chemin(c[0], c[5])}" class="${c[1]}"/>`; });
      const cA = L[sep ? 2 : 1][0], c7 = L[0][0], lastA = cA[cA.length - 1], last7 = c7[c7.length - 1];
      // L'heure qu'il est : en haut de son trait, sauf quand l'étiquette de fin de J−7 est à côté (fin de journée),
      // alors en bas ; au téléphone, toujours en bas et les valeurs de fin passent dans la légende.
      if (nowVu) { const v7now = (c7.find(q => q.h === hNow) || last7).v; const bas = tel || hNow + frac > h1 - 2.5 || lastA.v / mx > 0.8 || v7now / mx > 0.8; g += `<line x1="${x(hNow + frac).toFixed(1)}" x2="${x(hNow + frac).toFixed(1)}" y1="${Y0}" y2="${Y1}" class="now"/><text x="${(x(hNow + frac) + 5).toFixed(1)}" y="${bas ? Y1 - 6 : Y0 + 12}" class="nowt">${opHM(now)}</text>`; }
      L.forEach(c => { const p = c[0][c[0].length - 1]; g += `<circle cx="${x(p.h + 1).toFixed(1)}" cy="${y(p.v).toFixed(1)}" r="4" class="${c[2]}"/>`; });
      if (!tel) {
        // Les deux fins sont voisines depuis que l'axe s'arrête à 20 h : l'étiquette de la courbe la plus haute au-dessus
        // de son point, l'autre dessous — elles ne se chevauchent plus.
        const aDessus = lastA.v > last7.v;
        const dans = v => Math.max(12, Math.min(Hh - 22, v));
        g += `<text x="${(x(lastA.h + 1) - 8).toFixed(1)}" y="${dans(y(lastA.v) + (aDessus ? -10 : 18)).toFixed(1)}" text-anchor="end" class="ta">${L[sep ? 2 : 1][3]} ${fmtV(lastA.v)}</text>`;
        g += `<text x="${(x(last7.h + 1) - 8).toFixed(1)}" y="${dans(y(last7.v) + (aDessus ? 18 : -10)).toFixed(1)}" text-anchor="end" class="t7">${L[0][3]} ${fmtV(last7.v)}</text>`;
      }
      return g + '</svg>';
    };
    const leg = sep
      ? [['la', auj + ' · comptoir', fins[2]], ['lap', auj + ' · pro', fins[3]], ['l7', jn + ' · comptoir (' + fD(j7.date) + ')', fins[0]], ['l7p', jn + ' · pro', fins[1]]]
      : [['la', auj, fins[1]], ['l7', jn + ' (' + fD(j7.date) + ')', fins[0]]];
    return `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">Heure par heure</span>${basculePro}${bascule}</div>
      <div class="op-crb-w">${dessine(1100, 220, 1, '')}${dessine(380, 230, 2, 'tel')}</div>
      <div class="op-dleg">${leg.map(([c, t, v]) => `<span><i class="${c}"></i>${t}<b class="tv"> ${fmtV(v)}</b></span>`).join('')}${nowVu ? '<span><i class="now"></i>maintenant</span>' : ''}</div></div>`;
  }
  function opPanierHeures(D, o) {
    const { now, fin } = D;
    const { B, hA, h7, sep, proA, hNow, frac, entete } = o, j7 = B.j7;
    const par = (hs, auj, lim) => hs.slice().sort((p, q) => p.h - q.h).filter(x => lim == null || x.h <= lim).map(x => {
      const pr = auj ? proA.get(+x.h) || {} : { ca: +x.pro || 0, n: +x.proN || 0 };
      const ca = Math.max(0, (+x.ca || 0) - (sep ? +pr.ca || 0 : 0)), n = Math.max(0, (+x.tickets || 0) - (sep ? +pr.n || 0 : 0));
      return { h: +x.h, ca, n, v: n > 0 ? ca / n : null };
    });
    const PAt = par(hA, true, fin ? null : hNow), P7t = par(h7, false, null);
    const PA = PAt.filter(p => p.h < OP_H_FIN), P7 = P7t.filter(p => p.h < OP_H_FIN);
    const vA = PA.filter(p => p.v != null), v7 = P7.filter(p => p.v != null);
    if (!vA.length || !v7.length) { return ''; }
    const moyDe = L => { const n = L.reduce((s, p) => s + p.n, 0); return n ? L.reduce((s, p) => s + p.ca, 0) / n : null; };
    const panA = moyDe(PAt), pan7 = moyDe(P7t), de7 = new Map(P7.map(p => [p.h, p]));
    const SEUIL = 5, enCours = p => !fin && now != null && p.h === hNow, leger = p => p.n < SEUIL || enCours(p);
    const h0 = Math.min(6, PA[0].h, P7[0].h), h1 = Math.min(OP_H_FIN, Math.max(19, PA[PA.length - 1].h + 1, P7[P7.length - 1].h + 1));
    const nowVu = !fin && now != null && hNow + frac < h1;
    const haut = Math.max(...vA.map(p => p.v), ...v7.map(p => p.v), panA || 0, pan7 || 0);
    const pasE = haut > 40 ? 10 : 5, mx = Math.ceil(haut * 1.12 / pasE) * pasE, nMx = Math.max(1, ...PA.map(p => p.n));
    const auj = fin ? 'cette journée' : 'aujourd’hui', jn = esc(B.jourNom) + ' dernier', cpt = sep ? ' · comptoir' : '';
    const fV = v => v == null ? '—' : nf(v, 2) + ' €';
    const dessine = (W, Hh, pas, cls) => {
      const tel = cls === 'tel';
      const X0 = 44, X1 = W - 16, Y0 = 14, Y1 = Hh - 26;
      const x = hh => X0 + (X1 - X0) * (hh - h0) / (h1 - h0), y = v => Y1 - (Y1 - Y0) * v / mx;
      const yB = n => Y1 - (Y1 - Y0) * 0.22 * n / nMx;   // les clients : le pied du graphique, à leur échelle
      const chemin = L => { let d = '', suite = false; L.forEach(p => { if (p.v == null) { suite = false; return; } d += (suite ? 'L' : 'M') + x(p.h + 0.5).toFixed(1) + ' ' + y(p.v).toFixed(1) + ' '; suite = true; }); return d.trim(); };
      let g = `<svg class="op-crb ${cls}" viewBox="0 0 ${W} ${Hh}">`;
      for (let v = pasE; v <= mx; v += pasE) { g += `<line x1="${X0}" x2="${X1}" y1="${y(v).toFixed(1)}" y2="${y(v).toFixed(1)}" class="gr"/><text x="${X0 - 6}" y="${(y(v) + 3).toFixed(1)}" text-anchor="end" class="ax">${v} €</text>`; }
      PA.forEach(p => {
        if (!p.n) { return; }
        const bx = x(p.h + 0.2), bw = x(p.h + 0.8) - bx;
        g += `<rect x="${bx.toFixed(1)}" y="${yB(p.n).toFixed(1)}" width="${bw.toFixed(1)}" height="${(Y1 - yB(p.n)).toFixed(1)}" rx="2" class="cl"/>`
          + (tel ? '' : `<text x="${x(p.h + 0.5).toFixed(1)}" y="${(Y1 - 4).toFixed(1)}" text-anchor="middle" class="cln">${fN(p.n)}</text>`);   // au pied de la barre, loin des points
      });
      // Le panier du jour : la ligne pointillée, son étiquette là où elle ne touche ni un point ni une valeur (à droite, à
      // gauche, puis le long de la ligne) ; sans place libre, la légende seule la nomme.
      if (panA != null) {
        g += `<line x1="${X0}" x2="${X1}" y1="${y(panA).toFixed(1)}" y2="${y(panA).toFixed(1)}" class="pmj"/>`;
        const txt = `panier ${fin ? 'de la journée' : 'du jour'} ${fV(panA)}`, lw = txt.length * 5.8, yl = y(panA);
        const occupe = [...vA, ...v7].map(p => [x(p.h + 0.5), y(p.v)]).concat(tel ? [] : vA.map(p => { const q = de7.get(p.h); return [x(p.h + 0.5), y(p.v) + (!q || q.v == null || p.v >= q.v ? -13 : 13)]; }));
        const cands = [[X1 - 4 - lw, -5], [X0 + 4, -5], [X1 - 4 - lw, 13], [X0 + 4, 13]];
        for (let hh = h0 + 1; x(hh) + lw < X1; hh++) { cands.push([x(hh), -5], [x(hh), 13]); }
        const libre = cands.find(([xa, dy]) => !occupe.some(([px, py]) => px > xa - 8 && px < xa + lw + 8 && py > yl + dy - 16 && py < yl + dy + 6));
        if (libre) { g += `<text x="${libre[0].toFixed(1)}" y="${(yl + libre[1]).toFixed(1)}" class="objr">${txt}</text>`; }
      }
      for (let hh = h0; hh <= h1; hh += pas) { g += `<text x="${x(hh).toFixed(1)}" y="${Hh - 8}" text-anchor="middle" class="ax">${hh} h</text>`; }
      g += `<path d="${chemin(P7)}" class="l7"/><path d="${chemin(PA)}" class="la"/>`;
      if (nowVu) { g += `<line x1="${x(hNow + frac).toFixed(1)}" x2="${x(hNow + frac).toFixed(1)}" y1="${Y0}" y2="${Y1}" class="now"/><text x="${(x(hNow + frac) + 5).toFixed(1)}" y="${Y0 + 10}" class="nowt">${opHM(now)}</text>`; }
      v7.forEach(p => { g += `<circle cx="${x(p.h + 0.5).toFixed(1)}" cy="${y(p.v).toFixed(1)}" r="3" class="${p.n < SEUIL ? 'p7l' : 'p7'}"><title>${jn} · ${p.h} – ${p.h + 1} h · panier ${fV(p.v)} · ${fN(p.n)} client${p.n > 1 ? 's' : ''}</title></circle>`; });
      vA.forEach(p => {
        const q = de7.get(p.h), lg = leger(p);
        g += `<circle cx="${x(p.h + 0.5).toFixed(1)}" cy="${y(p.v).toFixed(1)}" r="4" class="${lg ? 'pal' : 'pa'}"><title>${auj} · ${p.h} – ${p.h + 1} h${enCours(p) ? ' (en cours)' : ''} · panier ${fV(p.v)} · ${fN(p.n)} client${p.n > 1 ? 's' : ''}${q && q.v != null ? ' · ' + jn + ' ' + fV(q.v) : ''}</title></circle>`;
        // La valeur du point : au-dessus quand J−7 est en dessous, sinon en dessous — la ligne pointillée ne la barre pas.
        if (!tel) { const dessus = !q || q.v == null || p.v >= q.v; g += `<text x="${x(p.h + 0.5).toFixed(1)}" y="${(y(p.v) + (dessus ? -9 : 17)).toFixed(1)}" text-anchor="middle" class="tpa${lg ? ' lg' : ''}">${nf(p.v, 2)}</text>`; }
      });
      return g + '</svg>';
    };
    // Le plus haut et le plus bas de la journée, sur les heures assez pleines pour compter.
    const pleins = vA.filter(p => !leger(p)).sort((a, b) => b.v - a.v);
    const pic = pleins.length > 1 ? `<span class="db-mini op-pk">le plus haut <b>${pleins[0].h} h · ${fV(pleins[0].v)}</b> · le plus bas <b>${pleins[pleins.length - 1].h} h · ${fV(pleins[pleins.length - 1].v)}</b></span>` : '';
    return `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">Heure par heure</span>${entete}${pic}</div>
      <div class="op-crb-w">${dessine(1100, 220, 1, '')}${dessine(380, 230, 2, 'tel')}</div>
      <div class="op-dleg"><span><i class="la"></i>${auj}${cpt}</span><span><i class="pmj"></i>panier ${fin ? 'de la journée' : 'du jour'} <b>${fV(panA)}</b></span><span><i class="l7"></i>${jn} (${fD(j7.date)})${cpt} · panier de la journée <b>${fV(pan7)}</b></span><span><i class="cl"></i>clients de l’heure</span>${vA.some(leger) || v7.some(p => p.n < SEUIL) ? `<span><i class="pal"></i>moins de ${SEUIL} clients${fin ? '' : ' ou heure en cours'}</span>` : ''}${nowVu ? '<span><i class="now"></i>maintenant</span>' : ''}</div></div>`;
  }
  function opDuelTable(D, opt) {
    const { now, fin, JD, m, ca, tk } = D;
    const sansCa = !!(opt && opt.sansCa);
    if (!m) { return ''; }
    const B = opDuelBase(D), j7 = B.j7;
    const lblA = fin ? 'cette journée' : 'aujourd’hui · ' + opHM(now);
    const lblJ = B.jourNom + ' dernier · journée';
    const eq = '<span class="eq">—</span>';
    const MOT = { ok: 'devant', ko: 'derrière', eq: 'à égalité' };
    const ecart = (d, inv, suf, fmt) => { if (d == null) { return eq; } const k = sensDe(d, inv); return `<span class="${k}">${(fmt || fSP)(d)}${suf || ''}</span>${MOT[k] ? `<em class="mot">${MOT[k]}</em>` : ''}`; };
    const cell = (cls, lab, v, sous) => `<div class="${cls}"><span class="lab">${lab}</span>${v}${sous ? `<small>${sous}</small>` : ''}</div>`;
    const ligne = (k, note, a, b, d, j, r) => `<div class="op-dl"><div class="k">${k}${note ? `<small>${note}</small>` : ''}</div>${cell('a', lblA, a[0], a[1])}${cell('b', esc(B.lblB), b[0], b[1])}<div class="d">${d}</div>${cell('j', lblJ, j[0], j[1])}${cell('r', 'référence', r[0], r[1])}</div>`;
    const ref = JD && JD.reference ? JD.reference : {};
    const sansJ = !j7 || !j7.moment;
    let h = `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">Le duel, chiffre par chiffre</span></div><div class="op-dt${sansJ ? ' sans-j' : ''}">`;
    if (!sansCa) h += ligne('Chiffre d’affaires', '', [fE(ca), m.objectifJour ? fP0(100 * (ca || 0) / m.objectifJour) + ' de l’objectif' : ''], [j7 ? fE(j7.ca) : eq, ''], ecart(B.dCa), [j7 && j7.moment ? fE(j7.caJour) : eq, j7 && j7.moment && m.objectifJour ? fP0(100 * j7.caJour / m.objectifJour) + ' de l’objectif' : ''], [m.refCa != null ? fE(m.refCa) : eq, esc(ref.libelle || '')]);
    h += ligne('Clients', '', [fN(tk), ''], [j7 ? fN(j7.tickets) : eq, ''], ecart(B.dTk), [j7 && j7.moment ? fN(j7.ticketsJour) : eq, ''], [m.refTickets != null ? fN(m.refTickets) : eq, m.ticketsDelta != null ? fSP(m.ticketsDelta) + ' face à la référence' : '']);
    const panR = JD ? panReseau(JD.reseau, B.panBase) : null;
    h += ligne('Panier moyen', panSous(B.panBase), [fU(B.panA), m.produitsParClient ? nf(m.produitsParClient, 2) + ' produits / client' : ''], [B.pan7 != null ? fU(B.pan7) : eq, ''], ecart(B.dPan), [j7 && j7.moment && B.pan7J != null ? fU(B.pan7J) : eq, ''], [panR ? fU(panR) : eq, 'réseau : en construction']);
    return h + '</div></div>';
  }
  function opHeures(D) {
    const { now, U, prods } = D;
    // Les heures : la moyenne des 6 derniers mêmes jours (pièces × prix, au comptoir) face au vendu au comptoir.
    const moy = {}, vend = {};
    prods.forEach(p => { const px = +p.prix || 0; Object.entries(p.moy || {}).forEach(([hh, v]) => { moy[hh] = (moy[hh] || 0) + (+v || 0) * px; }); Object.entries(p.vc || {}).forEach(([hh, v]) => { if (v != null) { vend[hh] = (vend[hh] || 0) + (+v || 0) * px; } }); });
    const HS = Object.keys(moy).map(Number).sort((a, b) => a - b);
    let heures = '';
    if (HS.length) {
      const W = 520, Ht = 110, bw = W / HS.length, mx = Math.max(1, ...HS.map(hh => Math.max(moy[hh] || 0, vend[hh] || 0))) * 1.15, y = v => Ht - Ht * v / mx;
      heures = `<div class="op-h4">Ventes au comptoir, heure par heure</div><svg width="100%" viewBox="0 0 ${W} ${Ht + 18}" class="op-svg">${HS.map((hh, i) => {
        const mo = moy[hh] || 0, v = vend[hh], X = i * bw, enCours = now != null && hh * 60 <= now && now < hh * 60 + 60;
        const c = enCours ? 'var(--chart-real)' : (v != null && v >= mo ? 'var(--green)' : 'var(--prize)');
        return `<rect x="${(X + bw * .12).toFixed(1)}" y="${y(mo).toFixed(1)}" width="${(bw * .36).toFixed(1)}" height="${(Ht - y(mo)).toFixed(1)}" rx="2" style="fill:var(--chip)"/><text x="${(X + bw * .3).toFixed(1)}" y="${(y(mo) - 3).toFixed(1)}" font-size="9" text-anchor="middle" style="fill:var(--muted-2)">${fN(mo)}</text>`
          + (v != null && (now == null || hh * 60 <= now) ? `<rect x="${(X + bw * .52).toFixed(1)}" y="${y(v).toFixed(1)}" width="${(bw * .36).toFixed(1)}" height="${(Ht - y(v)).toFixed(1)}" rx="2" style="fill:${c}"/><text x="${(X + bw * .7).toFixed(1)}" y="${(y(v) - 3).toFixed(1)}" font-size="9.5" text-anchor="middle" style="fill:var(--ink)">${fN(v)}</text>` : '')
          + `<text x="${(X + bw / 2).toFixed(1)}" y="${Ht + 13}" font-size="10" text-anchor="middle" style="fill:var(--muted-2)">${hh} h</text>`;
      }).join('')}</svg><div class="op-leg"><span><i style="background:var(--chip)"></i>moyenne</span><span><i style="background:var(--prize)"></i>vendu, sous la moyenne</span><span><i style="background:var(--green)"></i>au-dessus</span>${now != null ? '<span><i style="background:var(--chart-real)"></i>heure en cours</span>' : ''}</div>`;
    } else { heures = U ? '' : `<div style="padding:8px 0">${opSk()}</div>`; }
    return heures;
  }
  function opEquipeLignes(D) {
    const { now, m, planning, cuissons } = D;
    const fin = now == null ? 24 * 60 : now;
    const heureT = now == null ? 'la journée' : String(Math.floor(now / 60)).padStart(2, '0') + ':' + String(now % 60).padStart(2, '0');
    const ov = (a, b, c, d) => Math.max(0, Math.min(b, d) - Math.max(a, c));
    const hVend = new Set(((m && m.heures) || []).filter(x => (+x.ca || 0) > 0).map(x => +x.h));
    const PROD = /boulang|four|fournil|prod|cuis|p[aâ]tiss|labo/i;
    const V = m && Array.isArray(m.vendeurs) ? m.vendeurs : null;
    const cleNom = n => String(n || '').trim().toLowerCase();
    const venteDe = {}; (V || []).forEach(v => { const k = cleNom(v.nom); const o = venteDe[k] || (venteDe[k] = { ca: 0, tickets: 0, articles: 0, artLu: true, nom: v.nom });
      o.ca += +v.ca || 0; o.tickets += +v.tickets || 0; if (v.articles == null) { o.artLu = false; } else { o.articles += +v.articles; } });
    // Une ligne par personne : ses services du jour réunis.
    const P = {}, ordre = [];
    planning.forEach(p => { const k = cleNom(p.nom); if (!P[k]) { P[k] = { nom: p.nom || 'Sans nom', srv: [], postes: [], taux: p.tauxH, franchise: !!p.franchise }; ordre.push(k); }
      P[k].srv.push([opMin(p.debut), opMin(p.fin), p.debut, p.fin]); (p.postes || []).forEach(x => { if (!P[k].postes.includes(x)) { P[k].postes.push(x); } }); });
    const L = ordre.map(k => {
      const o = P[k], v = venteDe[k] || null;
      const prevu = o.srv.reduce((a, s2) => a + (s2[1] - s2[0]), 0) / 60;
      const fait = o.srv.reduce((a, s2) => a + ov(s2[0], s2[1], 0, fin), 0) / 60;
      let hV = 0; o.srv.forEach(s2 => { hVend.forEach(H => { hV += ov(s2[0], Math.min(s2[1], fin), H * 60, H * 60 + 60); }); });
      hV /= 60;
      const prodPoste = o.postes.some(x => PROD.test(x));
      const cs = prodPoste ? (cuissons || []).filter(c => o.srv.some(s2 => opMin(c.four) >= s2[0] && opMin(c.four) < s2[1]) && (now == null || opMin(c.four) <= now)) : [];
      const debut = Math.min(...o.srv.map(s2 => s2[0])), finS = Math.max(...o.srv.map(s2 => s2[1]));
      const etat = now == null ? 'journée close' : (now < debut ? 'arrive à ' + o.srv[0][2] : (o.srv.some(s2 => now >= s2[0] && now < s2[1]) ? 'en poste' : (now >= finS ? 'fini' : 'en pause')));
      const cout = o.franchise || o.taux == null ? null : o.taux * fait;
      return { k, nom: o.nom, srv: o.srv, prodPoste, horaires: o.srv.map(s2 => s2[2] + '–' + s2[3]).join(' · '), postes: o.postes, prevu, fait, hV, etat,
        ca: v ? v.ca : (V ? 0 : null), tickets: v ? v.tickets : null, articles: v && v.artLu && v.tickets ? v.articles / v.tickets : null,
        parH: v && hV >= 0.25 ? v.ca / hV : null, pieces: cs.reduce((a, c) => a + (+c.pieces || 0), 0), cuissons: cs.map(c => c.nom + ' ' + c.four),
        taux: o.taux, franchise: o.franchise, cout };
    });
    // Celles et ceux qui ont vendu sans être au planning du jour.
    const horsPl = V ? Object.keys(venteDe).filter(k => !P[k]).map(k => ({ k, nom: venteDe[k].nom || 'Sans vendeur', hors: true, ca: venteDe[k].ca, tickets: venteDe[k].tickets,
      articles: venteDe[k].artLu && venteDe[k].tickets ? venteDe[k].articles / venteDe[k].tickets : null })) : [];
    L.sort((a, b) => (b.parH == null ? -1 : b.parH) - (a.parH == null ? -1 : a.parH) || (b.ca || 0) - (a.ca || 0));
    return { L, horsPl, V, heureT, ov, cleNom };
  }
  const OP_ABS = { maladie: 'malade', cp: 'en congé payé', circ: 'en congé de circonstance', nonpaye: 'absent·e' };
  const opAbsents = D => (D.absents || []).length ? `<div class="db-note eq-abs" style="padding:8px 16px 0">Absences (Mon équipe) : ${D.absents.map(p => `<b>${esc(p.nom)}</b> ${esc(OP_ABS[p.absence] || 'absent·e')} (${esc(p.debut)}–${esc(p.fin)})`).join(' · ')}. Leurs heures restent payées ; elles ne comptent ni en poste ni dans le partage des ventes.</div>` : '';
  function opEquipe(D) {
    const { now, m, planning, cuissons } = D;
    const { L, horsPl, V, heureT, ov, cleNom } = opEquipeLignes(D);
    const hh = x => { const t = Math.round(x * 60); return Math.floor(t / 60) + ' h ' + String(t % 60).padStart(2, '0'); };
    const pct = (a, b) => b ? Math.round(100 * a / b) + ' %' : '—';
    const sel = S.eqSel ? cleNom(S.eqSel) : null, dep = S.eqDeplie ? cleNom(S.eqDeplie) : null;
    const cleEqh = 'eqh|' + S.shop + '|' + S.date;
    const magH = {}; ((m && m.heures) || []).forEach(x => { magH[+x.h] = +x.ca || 0; });
    // Les articles arrivent par lots (le serveur lit chaque ticket, vingt secondes par passage) : on relit tant que
    // ça avance, cinq fois au plus.
    const eqhRelance = n => {
      const R = S.eqhRel || (S.eqhRel = {});
      const r = R[cleEqh] || (R[cleEqh] = { n: 0, avant: null, prevu: false });
      if (r.prevu || S.enCours[cleEqh] || r.n >= 5 || r.avant === n) { return; }
      r.prevu = true; r.avant = n; r.n++;
      setTimeout(() => { r.prevu = false; if (S.eqOuvert && S.eqDeplie) { lireAux(cleEqh, '/exploitation/equipe-heures?shop=' + encodeURIComponent(S.shop) + '&date=' + S.date, true); } }, 1500);
    };
    const deplie = l => {
      if (l.hors || !l.srv) { return ''; }
      // A refusal stays on the screen until « Relire »: asking again at each drawing would never stop.
      if (!S.err[cleEqh]) lireAux(cleEqh, '/exploitation/equipe-heures?shop=' + encodeURIComponent(S.shop) + '&date=' + S.date);
      const HD = S.aux[cleEqh];
      const corps = (() => {
        if (!HD) { return `<div class="db-mini" style="padding:8px 0">${S.err[cleEqh] ? esc(S.err[cleEqh]) : 'lecture des tickets du jour…'}</div>`; }
        if (HD.indispo) { return `<div class="db-mini" style="padding:8px 0">${esc(HD.motif || 'tickets du jour indisponibles')}</div>`; }
        const P = HD.personnes || {}, cle = Object.keys(P).find(n => cleNom(n) === l.k), V2 = cle ? P[cle] : {};
        // [ca, tickets, articles, tickets aux articles lus] : les articles se lisent ticket par ticket, `aLire` attend encore.
        const vh = h => { const x = V2['h' + h]; return x ? { ca: +x[0] || 0, t: +x[1] || 0, a: +x[2] || 0, ta: +x[3] || 0 } : null; };
        if (HD.aLire > 0) { eqhRelance(HD.aLire); }
        const h0 = Math.floor(Math.min(...l.srv.map(s2 => s2[0])) / 60), h1 = Math.ceil(Math.max(...l.srv.map(s2 => s2[1])) / 60);
        const dansPoste = h => l.srv.some(s2 => ov(s2[0], s2[1], h * 60, h * 60 + 60) > 0);
        const HS = []; for (let h = h0; h < h1; h++) { if (dansPoste(h)) { HS.push(h); } }
        const mxV = Math.max(1, ...HS.map(h => (vh(h) || { ca: 0 }).ca));
        const fours = (cuissons || []).filter(c => l.prodPoste && l.srv.some(s2 => opMin(c.four) >= s2[0] && opMin(c.four) < s2[1]));
        const cases = HS.map(h => {
          const v = vh(h), futur = now != null && h * 60 >= now, enCours = now != null && h * 60 < now && now < h * 60 + 60, mg = magH[h] || 0;
          const fo = fours.filter(c => Math.floor(opMin(c.four) / 60) === h).map(c => `<span class="eq-four">four ${esc(c.four)} · ${fN(c.pieces)} p.</span>`).join('');
          let c2;
          if (v && v.ca > 0) {
            c2 = `<i class="eq-bar" style="height:${Math.max(4, Math.round(52 * v.ca / mxV))}px"></i><b>${fE(v.ca)}</b><small>${fN(v.t)} ticket${v.t > 1 ? 's' : ''} · ${fU(v.ca / Math.max(1, v.t))}</small><small>${v.ta ? nf(v.a / v.ta, 1) + ' art./ticket' : (HD.aLire ? 'articles : lecture…' : '')}</small><small>${mg > 0 ? Math.min(100, Math.round(100 * v.ca / mg)) + ' % du magasin' : ''}</small>`;
          } else if (futur) { c2 = `<span class="mu">à venir</span>`; }
          else if (enCours) { c2 = `<span class="mu">pas encore de vente</span>`; }
          else if (mg <= 0) { c2 = `${l.prodPoste ? '<span class="eq-prod">production</span>' : '<span class="mu">—</span>'}<small>magasin fermé</small>`; }
          else { c2 = `${l.prodPoste ? '<span class="eq-prod">production</span>' : ''}<small>aucune vente à son nom</small>`; }
          return `<div class="eq-c${futur ? ' fut' : ''}${enCours ? ' cur' : ''}${!(v && v.ca > 0) && !futur ? ' vide' : ''}"><div class="hh">${h} h – ${h + 1} h${enCours ? ' · en cours' : ''}</div>${fo}<div class="cz">${c2}</div></div>`;
        }).join('');
        // Le bandeau : la production avant les premières ventes du magasin, la vente ensuite, et qui était au comptoir avec elle.
        const venteH = HS.filter(h => (magH[h] || 0) > 0);
        const pills = [];
        if (l.prodPoste && HS.length && venteH.length && HS[0] < venteH[0]) { pills.push(`<span class="pill pr">production ${String(HS[0]).padStart(2, '0')}:00 → ${String(venteH[0]).padStart(2, '0')}:00</span>`); }
        if (venteH.length) { pills.push(`<span class="pill ve">vente ${String(venteH[0]).padStart(2, '0')}:00 → ${String(Math.min(h1, venteH[venteH.length - 1] + 1)).padStart(2, '0')}:00</span>`); }
        const avec = L.filter(o => o.k !== l.k && o.srv && o.srv.some(a => l.srv.some(b2 => venteH.some(h => ov(Math.max(a[0], b2[0]), Math.min(a[1], b2[1]), h * 60, h * 60 + 60) > 0)))).map(o => o.nom);
        return `<div class="eq-dt"><span class="k">${esc(l.nom)}, heure par heure</span>${pills.join('')}${avec.length ? `<span class="mu">au comptoir avec ${esc(avec.join(', '))}</span>` : ''}${HD.lu ? `<span class="mu" style="margin-left:auto">tickets lus à ${esc(HD.lu)}${HD.aLire ? ' · articles de ' + fN(HD.aLire) + ' ticket' + (HD.aLire > 1 ? 's' : '') + ' en lecture' : ''}</span>` : ''}</div><div class="eq-h">${cases || '<span class="db-mini">aucune heure de poste</span>'}</div>`;
      })();
      return `<tr class="eq-dep"><td colspan="9">${corps}</td></tr>`;
    };
    const ligne = l => `<tr data-eqsel="${esc(l.nom)}" class="${sel === l.k ? 'on' : ''}"><td class="l"><b>${esc(l.nom)}</b>${!l.hors ? `<span class="eq-hp">${dep === l.k ? '▾' : '▸'} heure par heure</span>` : ''}<small>${l.hors ? 'vend sans être au planning' : esc(l.postes.join(' · ') || '—')}</small></td>
      <td>${l.hors ? '—' : esc(l.horaires)}<small>${l.hors ? '' : nf(l.prevu, 1) + ' h'}</small></td>
      <td>${l.hors ? '—' : hh(l.fait)}<small>${l.hors ? '' : esc(l.etat)}</small></td>
      <td>${l.ca == null ? '<span class="mu">—</span>' : '<b>' + fE(l.ca) + '</b>'}<small>${l.tickets != null ? fN(l.tickets) + ' ticket' + (l.tickets > 1 ? 's' : '') : ''}</small></td>
      <td>${l.parH == null ? '<span class="mu">—</span>' : '<b>' + fE(l.parH) + '/h</b>'}<small>${l.hors || l.parH == null ? '' : 'sur ' + nf(l.hV, 1) + ' h de vente'}</small></td>
      <td>${l.tickets ? fU(l.ca / l.tickets) : '<span class="mu">—</span>'}<small>${l.articles != null ? nf(l.articles, 1) + ' art./client' : ''}</small></td>
      <td>${l.pieces ? fN(l.pieces) + ' p.' : '<span class="mu">—</span>'}<small>${l.pieces ? esc(l.cuissons.join(' · ')) : ''}</small></td>
      <td>${l.hors ? '—' : (l.franchise ? '<span class="mu">franchisé</span>' : (l.cout == null ? '<span class="mu">—</span>' : fE(l.cout)))}<small>${l.hors ? '' : (l.franchise ? 'hors P&amp;L' : (l.taux != null ? fU(l.taux) + '/h' : 'taux absent dans TF Buddy'))}</small></td>
      <td>${l.cout != null && l.ca ? '<b>' + pct(l.cout, l.ca) + '</b>' : '<span class="mu">—</span>'}<small>${l.cout && l.ca ? nf(l.ca / l.cout, 1) + ' ×' : ''}</small></td></tr>${dep === l.k ? deplie(l) : ''}`;
    const T = L.concat(horsPl);
    const tCa = T.reduce((a, l) => a + (l.ca || 0), 0), tTk = T.reduce((a, l) => a + (l.tickets || 0), 0);
    const tHV = L.reduce((a, l) => a + l.hV, 0), tCout = L.reduce((a, l) => a + (l.cout || 0), 0), tPcs = L.reduce((a, l) => a + l.pieces, 0);
    const pied = `<tr class="tot"><td class="l"><b>Magasin</b></td><td>${nf(L.reduce((a, l) => a + l.prevu, 0), 1)} h</td><td>${hh(L.reduce((a, l) => a + l.fait, 0))}</td>
      <td><b>${V ? fE(tCa) : '—'}</b><small>${V ? fN(tTk) + ' tickets' : ''}</small></td><td><b>${V && tHV ? fE(tCa / tHV) + '/h' : '—'}</b></td><td>${tTk ? fU(tCa / tTk) : '—'}</td>
      <td>${tPcs ? fN(tPcs) + ' p.' : '—'}</td><td>${tCout ? fE(tCout) : '—'}</td><td><b>${tCout && tCa ? pct(tCout, tCa) : '—'}</b></td></tr>`;
    const avert = V === null ? `<div class="db-note" style="padding:10px 16px 0">Les ventes par vendeuse ne sont pas encore lues pour cette journée : les heures et les coûts se lisent, pas les ventes.</div>` : '';
    return `<div class="db-card eq-carte"><div class="ct"><span class="op-h2">L’équipe du jour, ${now == null ? 'la journée' : 'à ' + heureT}</span><span class="db-mini">rangée par ventes à l’heure de vente · un clic sur une personne déplie son heure par heure</span><button type="button" class="eq-ferme" data-eqferme aria-label="Fermer l’équipe du jour">×</button></div>${avert}${opAbsents(D)}
      <div class="eq-defil"><table class="eq-tab"><thead><tr><th class="l">Personne</th><th>Planning</th><th>Faites</th><th>Vendu</th><th>Par heure</th><th>Panier</th><th>Produit</th><th>Coût</th><th>Coût / ventes</th></tr></thead>
      <tbody>${T.map(ligne).join('')}${pied}</tbody></table></div>
      <div class="db-note" style="padding:8px 16px 12px">Vendu : le vendeur sur chaque ticket. Par heure : ses ventes ÷ les heures de son poste où le magasin a vendu. Produit : les cuissons de son poste, si elle tient un poste de production. Coût : son taux horaire dans TF Buddy × ses heures faites (un franchisé ne pèse pas au P&amp;L).</div></div>`;
  }
  function acBloc(L, pret, cle) {
    const tete = cle ? `<div class="ac-cle"><span class="v">${cle.v}</span><span class="q">${esc(cle.q)}<small>${esc(cle.s || '')}</small></span></div>` : '';
    if (!L.length) { return pret || cle ? `<div class="ac${cle ? ' ac-av' : ''}">${tete}${pret ? '<p class="ac-ok">Rien à corriger pour l’instant.</p>' : ''}</div>` : ''; }
    return `<div class="ac${cle ? ' ac-av' : ''}" role="region" aria-label="À corriger">${tete}<span class="ac-t">À corriger</span><span class="ac-l">${L.map(x => `<button type="button" class="btn btn--sm ac-b" ${x.attr}><i class="ac-ic ac-${x.sig}" aria-hidden="true"></i>${x.txt}</button>`).join('')}</span></div>`;
  }
  function acMontrer(el) {
    if (!el) { return; }
    const doux = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    el.style.scrollMarginTop = '16px';
    el.scrollIntoView({ behavior: doux ? 'smooth' : 'auto', block: 'start' });
    el.classList.remove('ac-vu'); void el.offsetWidth; el.classList.add('ac-vu');
    clearTimeout(el._acT); el._acT = setTimeout(() => el.classList.remove('ac-vu'), 1800);
  }
  function opACorriger(D) {
    const L = [], pl = (n, s, p) => fN(n) + ' ' + (n > 1 ? p : s);
    const auj = S.date === AUJ, E = stockEtat();
    if (auj && D.U && D.now != null) {
      const V = opVitrineManque(D);
      if (V.n) { L.push({ sig: 'stop', txt: `${pl(V.n, 'produit va', 'produits vont')} manquer${V.eur >= 1 ? ' · ' + fE(V.eur) + ' à sauver' : ''}`, attr: `data-ac="op-vit" data-acg="vit:${V.vies.join(',')}"` }); }
    }
    if (E && !E.indispo && E.n) {
      if (E.alertes) { L.push({ sig: 'stop', txt: `${pl(E.alertes, 'référence', 'références')} sous le minimum${E.ruptures ? ' · ' + fN(E.ruptures) + ' à zéro' : ''}`, attr: 'data-ac="op-stock" data-acg="stock:sous"' }); }
      else if (E.vieux) { L.push({ sig: 'prize', txt: `Inventaire non recompté depuis ${fN(E.jours)} jours`, attr: 'data-ac="op-stock" data-acg="stock:inventaire"' }); }
    }
    const m = D.m, obj = m && m.objectifJour ? m.objectifJour : null, ca = D.ca;
    const proj = auj && m && !D.fin && m.projection != null && m.projectionPart != null && m.projectionPart < 100 ? m.projection : null;
    const pret = !!(D.U && S.aux['stock|' + S.shop]);
    if (ca == null) { return acBloc(L, pret, null); }
    const enCours = proj != null, attendu = obj && enCours ? obj * m.projectionPart / 100 : null;
    const repere = obj ? (attendu != null ? attendu : obj) : null, A = repere ? atteinte(100 * ca / repere) : null;
    const lev = !obj ? '' : (ca < obj
      ? `<span class="chr-lh">Reste ${fE(obj - ca)} pour l’objectif</span><span>${proj != null ? 'au rythme actuel : ' + fE(proj) + ' à la fermeture, ' + fP0(100 * proj / obj) + ' de l’objectif' : ''}</span>`
      : `<span class="chr-lh">Objectif atteint</span><span>dépassé de ${fE(ca - obj)}${proj != null ? ' · au rythme actuel : ' + fE(proj) + ' à la fermeture' : ''}</span>`);
    return chrResume({
      aria: 'Résumé du jour', v: fE(ca),
      et: A ? { sig: A.sig, mot: CHR_MOTS[enCours ? 'cours' : 'clos'][A.sig] } : null,
      q: 'de chiffre d’affaires' + (auj ? ' aujourd’hui' : ' le ' + fD(S.date)), qLu: auj && D.lu ? 'lu à ' + D.lu : '',
      q2: obj ? `${fP(100 * ca / obj)} de l’objectif de ${fE(obj)}` : 'pas d’objectif du jour',
      // Un jour passé sans rapport de caisse (09) : « provisoire » n'y côtoie pas celui du P&L, qui ne vaut qu'aujourd'hui (01).
      q3: chrSansZ(m && m.joursSansZ, true),
      jauge: obj ? chrJauge(ca, obj, repere, A, enCours ? 'attendu à cette heure' : 'objectif', proj) : '',
      meta: obj ? `${enCours ? 'attendu à ' + opHM(D.now) + ' : ' + fE(attendu) : 'objectif ' + fE(obj)} · <span class="${ca >= repere ? 'ok' : 'ko'}">${fS(ca - repere)}</span>` : '',
      lev, L, titre: 'À corriger', ok: pret ? 'Rien à corriger pour l’instant.' : ''
    });
  }
  function rendOps() {
    const D = opDonnees();
    const { now, fin, U, ST, JD, m, CM, SK, INV, prods, vides, manques, trop, prochaine, planning, enPoste, releve, cmd, lignesC, retard, retardN, ca, tk, sk } = D;
    let h = '';

    h += opACorriger(D);

    h += opDuelSplit(D);
    h += opDuelHeures(D);
    const PJ = m ? jourPieces(m, JD, ST) : null;
    const attente = t => `<div class="db-card"><div class="ct"><span class="db-lab">${t}</span><span class="db-mini">${S.err['jourM|' + S.date] ? esc(S.err['jourM|' + S.date]) : 'lecture du Résultat du jour…'}</span></div><div style="padding:12px 16px">${opSk()}${opSk()}</div></div>`;
    h += opDuelTable(D);
    h += PJ ? PJ.pnl : attente('Le P&amp;L court de la journée');

    h += `<div class="op-cats">${PJ ? PJ.categories : attente('Ventes par catégorie')}</div>`;

    /* La journée : la frise de 04:00 à 20:00 et les ventes de chaque heure face à la moyenne */
    const H0 = 4 * 60, H1 = 20 * 60, x = mm => (100 * (Math.max(H0, Math.min(H1, mm)) - H0) / (H1 - H0)).toFixed(2) + '%', w = (a, b) => (100 * (Math.min(H1, b) - Math.max(H0, a)) / (H1 - H0)).toFixed(2) + '%';
    const trait = now == null ? '' : `<span class="op-now" style="left:${x(now)}"></span>`;
    const ligneF = (lb, haut, contenu) => `<div class="op-fl" style="height:${haut + 8}px"><span class="lb">${lb}</span><div class="pis" style="height:${haut}px">${contenu}${trait}</div></div>`;
    let frise = '';
    frise += ligneF('Équipe' + (m && m.planningHeures ? `<small>${nf(m.planningHeures, 1)} h</small>` : ''), Math.max(22, 4 + 15 * planning.length), planning.length ? planning.map((p, i) => `<b class="eq${now != null && !(opMin(p.debut) <= now && now < opMin(p.fin)) ? ' hors' : ''}${S.eqOuvert && S.eqSel === (p.nom || '') ? ' choisi' : ''}" data-eqsel="${esc(p.nom || '')}" title="${esc(p.nom || '')} : ses ventes, ses heures, son coût" style="left:${x(opMin(p.debut))};width:${w(opMin(p.debut), opMin(p.fin))};top:${3 + 15 * i}px">${esc(p.debut)}–${esc(p.fin)} · ${esc(p.nom || (p.postes || []).join(', '))}</b>`).join('') : `<span class="vide">${m ? 'pas de planning lu' : 'lecture…'}</span>`);
    frise += `<div class="op-ax"><span></span><div class="ax">${[4, 6, 8, 10, 12, 14, 16, 18, 20].map(hh => `<span style="left:${x(hh * 60)}">${hh} h</span>`).join('')}</div></div>`;
    const heures = opHeures(D);
    h += `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">La journée</span>${planning.length ? `<button type="button" class="eq-ouvre${S.eqOuvert ? ' on' : ''}" data-eqouvre>L’équipe du jour ${S.eqOuvert ? '▴' : '›'}</button>` : ''}</div><div class="op-jr"><div class="op-frise">${frise}</div><div class="op-hr">${heures}</div></div></div>`;
    if (S.eqOuvert && planning.length) { h += opEquipe(D); }

    /* 3. La vitrine, selon la durée de vie */
    if (U) {
      h += opVitrine(D, false);
    } else if (S.err[cleOpSuivi()]) { h += `<div class="db-err">Suivi de production : ${esc(S.err[cleOpSuivi()])}</div>`; }
    else { h += `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">La vitrine</span><span class="db-mini">lecture du suivi de production…</span></div><div style="padding:12px 16px">${opSk()}${opSk()}</div></div>`; }

    h += `<div class="op-stock" id="op-stock">${S.aux['stock|' + S.shop] ? rendStock({ neutre: true }) : `<div class="db-stbar mu"><span class="t">Stock<small>lecture de l’inventaire…</small></span></div>`}</div>`;
    return `<div class="op-ds">${h}</div>`;
  }
  const TM_SEUILS = [5, 10, 15];
  const TM_RAMPE = [[10, '#F7EDEF', 'var(--color-text)', '< 10'], [25, '#EFD3D9', 'var(--color-text)', '10–25'], [40, '#E2AAB5', 'var(--color-text)', '25–40'],
    [55, '#CF7488', 'var(--color-text)', '40–55'], [70, '#B03048', '#fff', '55–70'], [101, '#7C1C30', '#fff', '≥ 70']];
  const tmTeinte = p => TM_RAMPE.find(r => p < r[0]) || TM_RAMPE[TM_RAMPE.length - 1];
  const tmStyle = p => { const t = tmTeinte(p); return `background:${t[1]};color:${t[2]}`; };
  const fMin = m => { if (m == null) { return '—'; } const r = Math.round(m); return r < 60 ? r + ' min' : Math.floor(r / 60) + ' h ' + String(r % 60).padStart(2, '0'); };
  const tmHm = s => String(Math.floor(s / 3600)).padStart(2, '0') + ':' + String(Math.floor(s % 3600 / 60)).padStart(2, '0');
  const JOUR_L = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  function cleTM() { return 'tm|' + S.shop + '|' + S.date + '|' + S.tmSeuil; }
  function cheminTM() { return '/exploitation/temps-morts?shop=' + encodeURIComponent(S.shop) + '&date=' + S.date + '&seuil=' + S.tmSeuil; }
  function clePD() { return 'pd|' + S.shop; }
  function cheminPD() { return '/analyse/developpement/magasin?shop=' + encodeURIComponent(S.shop); }
  const PD_CL = { monte: 'up', nouveau: 'up', baisse: 'dn' };
  const pdSigne = p => (Math.round(p) > 0 ? '+' : (Math.round(p) < 0 ? '−' : '')) + nf(Math.abs(Math.round(p)), 0) + ' %';
  const pdPrix = n => nf(n, 2) + ' €';
  const pdJour = s => { const d = new Date(s + 'T12:00:00'); return d.getDate() + ' ' + MOIS_C[d.getMonth()]; };
  function pdEvo(e) {
    if (e.verdict === 'monte') { return `<span class="pd-evo up">▲ ${pdSigne(e.pct)}</span>`; }
    if (e.verdict === 'baisse') { return `<span class="pd-evo dn">▼ ${pdSigne(e.pct)}</span>`; }
    if (e.verdict === 'stable') { return `<span class="pd-evo st">= stable <small>${pdSigne(e.pct)}</small></span>`; }
    if (e.verdict === 'nouveau') { return `<span class="pd-mot up">nouveau${e.depuis ? ' · ' + esc(e.depuis) : ''}</span>`; }
    if (e.verdict === 'arrete') { return `<span class="pd-mot">arrêté${e.depuis ? ' · ' + esc(e.depuis) : ''}</span>`; }
    return '<span class="pd-mot">trop peu vendu</span>';
  }
  function pdGros(e) {
    if (e.verdict === 'monte') { return '▲ ' + pdSigne(e.pct); }
    if (e.verdict === 'baisse') { return '▼ ' + pdSigne(e.pct); }
    if (e.verdict === 'stable') { return '= ' + pdSigne(e.pct); }
    return { nouveau: 'nouveau', arrete: 'arrêté' }[e.verdict] || 'peu vendu';
  }
  function pdBarres(D, vals, o) {
    const { w = 1000, h = 200, etiq = true, unite = '€' } = o || {};
    const n = vals.length, enC = n - 1, tr = D.semaines.tranches, bo = D.semaines.bornes;
    const max = Math.max(1, ...vals.slice(0, enC), vals[enC] || 0) * 1.06;
    const mt = etiq ? 20 : 2, mb = etiq ? 34 : 2, slot = w / n, bw = Math.min(60, slot * 0.62);
    const y = v => mt + (h - mt - mb) * (1 - Math.min(1, Math.max(0, v) / max));
    const fv = v => unite === '€' ? (v >= 1000 ? nf(v / 1000, 1) + ' k€' : fE(v)) : fN(v);
    const dC = s => s.slice(8, 10) + '/' + s.slice(5, 7);
    let g = '<defs><pattern id="pd-hach" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="6" height="6" fill="#EBD3D8"/><line x1="0" y1="0" x2="0" y2="6" stroke="#B03048" stroke-width="2.4"/></pattern></defs>';
    vals.forEach((v, i) => {
      const cx = slot * (i + 0.5), x = cx - bw / 2, top = y(v), hh = y(0) - top, r = Math.min(4, hh);
      const fill = i === enC ? 'url(#pd-hach)' : (i >= D.regle.apres[0] ? 'var(--pd-apres)' : 'var(--pd-avant)');
      const titre = tr[i] + ' (' + dC(bo[i][0]) + ' → ' + dC(bo[i][1]) + ') · ' + (unite === '€' ? fE(v) : fN(v) + ' pièces') + (i === enC ? ' · en cours, ' + D.semaines.jours[i] + ' j' : '');
      if (hh > 0.4) { g += `<path d="M${x.toFixed(1)},${y(0).toFixed(1)} v${(-hh + r).toFixed(1)} q0,${-r} ${r},${-r} h${(bw - 2 * r).toFixed(1)} q${r},0 ${r},${r} v${(hh - r).toFixed(1)} z" fill="${fill}"><title>${esc(titre)}</title></path>`; }
      if (etiq) { g += `<text x="${cx.toFixed(1)}" y="${(top - 6).toFixed(1)}" text-anchor="middle" class="v${i === enC ? ' ec' : ''}">${fv(v)}</text><text x="${cx.toFixed(1)}" y="${h - 18}" text-anchor="middle" class="s${i === enC ? ' ec' : ''}">${esc(tr[i])}</text><text x="${cx.toFixed(1)}" y="${h - 5}" text-anchor="middle" class="d">${i === enC ? 'en cours' : dC(bo[i][0])}</text>`; }
    });
    g += `<line x1="0" x2="${w}" y1="${y(0).toFixed(1)}" y2="${y(0).toFixed(1)}" stroke="var(--color-border-tertiary)"/>`;
    return `<svg class="pd-gr" viewBox="0 0 ${w} ${h}" role="img" aria-label="Chaque semaine : les 6 d’avant, les 6 dernières, la semaine en cours">${g}</svg>`;
  }
  function pdMini(D, vals, w, h) {
    const n = vals.length, enC = n - 1, max = Math.max(1, ...vals.slice(0, enC)), bw = (w - 2 * (n - 1)) / n;
    return `<svg class="pd-mini" viewBox="0 0 ${w} ${h}" aria-hidden="true">${vals.map((v, i) => { const hh = Math.max(v > 0 ? 1.5 : 0, (h - 1) * Math.min(1, v / max));
      return `<rect x="${(i * (bw + 2)).toFixed(1)}" y="${(h - hh).toFixed(1)}" width="${bw.toFixed(1)}" height="${hh.toFixed(1)}" rx="1.5" fill="${i === enC ? '#EBD3D8' : (i >= D.regle.apres[0] ? 'var(--pd-apres)' : 'var(--pd-avant)')}"/>`; }).join('')}</svg>`;
  }
  const pdLegende = D => `<div class="pd-leg"><span><i class="av"></i>les 6 semaines d’avant</span><span><i class="ap"></i>les 6 dernières semaines</span><span><i class="ec"></i>${esc(D.semaines.tranches[D.semaines.tranches.length - 1])}, en cours</span></div>`;
  function rendProduits() {
    const cle = clePD(), D = S.aux[cle];
    if (!D) { return S.err[cle] ? `<div class="db-err">Produits : ${esc(S.err[cle])}</div>` : '<div class="db-attente">Lecture des 12 dernières semaines…</div>'; }
    if (D.indispo || D.error) { return `<div class="db-alerte">Produits : ${esc(D.motif || D.error)}</div>`; }
    const T = D.total, e = T.evo, R = D.regle, bo = D.semaines.bornes, per = (a, b) => pdJour(bo[a][0]) + ' → ' + pdJour(bo[b][1]);
    const mot = { monte: 'se développe', baisse: 'recule', stable: 'est stable', nouveau: 'démarre', arrete: 'ne vend plus', peu: 'vend trop peu pour juger' }[e.verdict];
    const motG = v => ({ monte: 'se développe', baisse: 'recule', stable: 'stable', nouveau: 'démarre', arrete: 'ne vend plus' }[v] || 'trop peu vendu pour juger');
    const L = D.groupes.filter(g => g.evo.verdict === 'baisse' || g.evo.verdict === 'arrete')
      .map(g => ({ sig: g.evo.verdict === 'arrete' ? 'stop' : 'prize', txt: `${esc(g.nom)} ${g.evo.verdict === 'arrete' ? 'ne vend plus' : 'recule : ' + pdSigne(g.evo.pct)} · ${fE(g.evo.apres)} par semaine`, attr: `data-pdg="${esc(g.nom)}" title="ouvrir la catégorie : ses semaines, ses produits"` }));
    let h = acBloc(L, true, { v: pdGros(e), q: `de chiffre d’affaires par semaine : le magasin ${mot}`, s: `${fE(e.apres)} par semaine sur les 6 dernières semaines (${per(R.apres[0], R.apres[1])}), contre ${fE(e.avant)} sur les 6 d’avant (${per(R.avant[0], R.avant[1])})` });
    if (!D.semaines.complet) { h += `<div class="db-alerte">TF Buddy n’a pas rendu ${D.semaines.muettes.map(i => esc(D.semaines.tranches[i])).join(', ')} : les comparaisons sont partielles.</div>`; }
    h += `<div class="pd-c"><div class="pd-hd"><h2>Le magasin, semaine par semaine</h2><span class="pd-aide">le chiffre de chaque semaine</span></div><div class="pd-in">
      ${pdBarres(D, T.v, { w: 1350, h: 210 })}${pdLegende(D)}</div></div>`;
    h += `<div class="pd-c"><div class="pd-hd"><h2>Vos catégories</h2><span class="pd-aide">cliquez une catégorie pour voir ses produits</span></div><div class="pd-in"><div class="pd-tuiles">`
      + D.groupes.map(g => { const c = PD_CL[g.evo.verdict] || '';
        return `<button type="button" class="pd-ti ${c}" data-pdg="${esc(g.nom)}"><span class="pd-go" aria-hidden="true">›</span><span class="n">${esc(g.nom)}</span><span class="big ${c || 'st'}">${pdGros(g.evo)}</span><span class="s"><span class="pd-mt ${c || 'st'}">${motG(g.evo.verdict)}</span> · ${fE(g.evo.apres)} par semaine · ${g.n} produit${g.n > 1 ? 's' : ''}</span>${pdMini(D, g.v, 270, 34)}</button>`; }).join('')
      + '</div></div></div>';
    h += `<div class="pd-note">${esc(D.magasin || nomShop())} · ventes de TF Buddy, semaine par semaine. ▲ plus de ${nf(R.seuil, 0)} % de chiffre sur les 6 dernières semaines face aux 6 d’avant, ▼ ${nf(R.seuil, 0)} % de moins, = entre les deux.</div>`;
    return h;
  }
  function pdDeroule(D, p) {
    const e = p.evo, dq = e.qAvant > 0 ? 100 * (e.qApres / e.qAvant - 1) : null;
    const k = dq == null ? 'st' : (dq >= D.regle.seuil ? 'up' : (dq <= -D.regle.seuil ? 'dn' : 'st'));
    const prix = p.prix != null ? p.prix : p.prixEncaisse;
    const ecart = p.prix != null && p.prixEncaisse != null && Math.abs(p.prixEncaisse / p.prix - 1) >= 0.01;
    return `<tr class="pd-dd"><td colspan="5"><div class="pd-ddb">
      <div><div class="k">Prix de vente</div><div class="v">${prix != null ? pdPrix(prix) : '—'}</div><div class="s">${ecart ? 'encaissé en moyenne ' + pdPrix(p.prixEncaisse) : (p.prix != null ? 'la pièce, TTC' : 'prix moyen encaissé')}</div></div>
      <div><div class="k">Quantité</div><div class="v">${nf(e.qApres, 0)} <small>par semaine</small></div><div class="s">avant : ${nf(e.qAvant, 0)}${dq != null ? ` · <span class="pd-evo ${k}">${k === 'up' ? '▲' : (k === 'dn' ? '▼' : '=')} ${pdSigne(dq)}</span>` : ''}</div></div>
      <div><div class="k">Marge</div>${p.marge != null ? `<div class="v">${nf(p.marge, 0)} %</div><div class="s">${fE(p.margeSemaine)} par semaine</div>` : `<div class="v">—</div><div class="s">${esc(p.margeMotif || 'coût de la recette inconnu')}</div>`}</div>
      <div class="gr"><div class="k">Pièces vendues, chaque semaine</div>${pdBarres(D, p.q, { w: 420, h: 90, etiq: false, unite: 'p' })}</div>
      <div class="li"><button type="button" class="pd-fiche" data-fprod="${esc(p.id)}" data-fnom="${esc(p.nom)}" data-fq="" data-fv="" data-ft="" data-fc="" data-fp="${p.prixHt != null ? p.prixHt : ''}" data-fcat="${esc(p.cat || '')}">Fiche complète ↗</button></div>
    </div></td></tr>`;
  }
  function pdOuvrir(nom) { S.pd = { g: nom, ouvert: null, tous: false, retour: document.activeElement }; pdRendre(); }
  function pdFermer() { const r = S.pd && S.pd.retour; S.pd = null; pdRendre(); if (r && r.focus) { try { r.focus(); } catch (e) { /* la tuile a été redessinée */ } } }
  function pdRendre() {
    let box = document.getElementById('db-pd');
    const D = S.aux[clePD()], g = S.pd && D && S.vue === 'produits' ? (D.groupes || []).find(x => x.nom === S.pd.g) : null;
    if (!g) { S.pd = null; if (box) { box.innerHTML = ''; } if (!S.stk) { document.documentElement.classList.remove('db-fiche-ouverte'); } return; }
    if (!box) { box = document.createElement('div'); box.id = 'db-pd'; window.DashTfb.host.appendChild(box); }
    document.documentElement.classList.add('db-fiche-ouverte');
    const prods = (D.produits || []).filter(p => p.groupe === g.nom), vus = S.pd.tous ? prods : prods.slice(0, 12);
    const ligne = p => { const o = String(p.id) === String(S.pd.ouvert);
      return `<tr class="pd-pr${o ? ' ouv' : ''}" data-pdp="${esc(p.id)}" tabindex="0" role="button" aria-expanded="${o}"><td><span class="fl">${o ? '▾' : '▸'}</span>${esc(p.nom)}</td><td>${p.prix != null ? pdPrix(p.prix) : '—'}</td><td>${nf(p.evo.qApres, 0)} pièce${Math.round(p.evo.qApres) > 1 ? 's' : ''}</td><td>${pdEvo(p.evo)}</td><td>${pdMini(D, p.q, 150, 28)}</td></tr>${o ? pdDeroule(D, p) : ''}`; };
    box.innerHTML = `<div class="fi-voile" data-pdfermer="1"></div><div class="fi-modale pd-modale" role="dialog" aria-modal="true" aria-label="${esc(g.nom)}">
      <div class="fi-hd"><div class="t"><h2>${esc(g.nom)}</h2><div class="pd-mrep">${pdEvo(g.evo)}<span>${fE(g.evo.apres)} par semaine sur les 6 dernières semaines, contre ${fE(g.evo.avant)} avant.</span></div></div><button type="button" class="fi-x" data-pdfermer="1" aria-label="Fermer">✕</button></div>
      <div class="fi-bd">${pdBarres(D, g.v, { w: 940, h: 180 })}${pdLegende(D)}
        <div class="pd-msec">Ses produits <span>cliquez un produit : prix, quantité, marge</span></div>
        <table class="pd-prods"><thead><tr><th>Produit</th><th>Prix</th><th>Par semaine</th><th>Évolution</th><th>12 semaines</th></tr></thead><tbody>${vus.map(ligne).join('')}</tbody></table>
        ${prods.length > vus.length ? `<button type="button" class="pd-plus" data-pdtous="1">▾ les ${prods.length - vus.length} autres produits</button>` : ''}</div></div>`;
    box.querySelectorAll('[data-pdfermer]').forEach(b => b.addEventListener('click', pdFermer));
    box.querySelectorAll('[data-pdp]').forEach(b => {
      const basculer = () => { S.pd.ouvert = String(S.pd.ouvert) === b.dataset.pdp ? null : b.dataset.pdp; pdRendre(); const r = document.querySelector('#db-pd [data-pdp="' + b.dataset.pdp + '"]'); if (r) { r.focus(); } };
      b.addEventListener('click', basculer);
      b.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); basculer(); } });
    });
    box.querySelectorAll('[data-pdtous]').forEach(b => b.addEventListener('click', () => { S.pd.tous = true; pdRendre(); }));
    // La fiche complète du produit (12 semaines, prix face au réseau, recette) : la fenêtre de la catégorie se ferme.
    box.querySelectorAll('[data-fprod]').forEach(b => b.addEventListener('click', ev => { ev.stopPropagation(); ouvrirProduit(b); }));
  }
  function tmEcart(v, ref, lib, fmt) {
    if (v == null || ref == null) { return ''; }
    const d = v - ref, sens = Math.abs(d) < (fmt === 'pct' ? 1 : 0.5) ? 'eq' : (d < 0 ? 'up' : 'dn');
    if (sens === 'eq') { return `<span class="db-dl eq">comme ${lib.replace(/^vs /, 'l’').replace('l’sem.', 'la sem.')}</span>`; }
    const txt = fmt === 'pct' ? nf(Math.abs(d), 0) + ' pt' : (fmt === 'min' ? fMin(Math.abs(d)) : nf(Math.abs(d), 1));
    return `<span class="db-dl ${sens}">${d >= 0 ? '+ ' : '− '}${txt} ${lib}</span>`;
  }
  function tmFrise(J) {
    const t = J.ticks || [], tr = J.trous || [], deb = t[0], fin = t[t.length - 1];
    const h0 = Math.floor(deb / 3600), h1 = Math.floor(fin / 3600);
    const parMin = {}; t.forEach(s => { const m = Math.floor(s / 60); parMin[m] = (parMin[m] || 0) + 1; });
    // Le temps mort d'une minute : celui qui couvre son milieu.
    const trouDe = m => tr.find(([u, v]) => m * 60 + 30 > u && m * 60 + 30 < v);
    let h = '';
    for (let x = h0; x <= h1; x++) {
      const H = (J.heures || {})[x] || {};
      let c = '';
      for (let i = 0; i < 60; i++) {
        const m = x * 60 + i, s = m * 60, n = parMin[m] || 0;
        if (s + 59 < deb || s > fin) { c += `<i class="hors" title="${tmHm(s)} · avant le premier ou après le dernier ticket"></i>`; continue; }
        if (n) { c += `<i class="tk" title="${tmHm(s)} · ${n} ticket${n > 1 ? 's' : ''}">${n > 1 ? n : ''}</i>`; continue; }
        const tm = trouDe(m);
        c += tm ? `<i class="mort" title="${tmHm(s)} · temps mort de ${tmHm(tm[0])} à ${tmHm(tm[1])}, ${fMin((tm[1] - tm[0]) / 60)}"></i>` : `<i title="${tmHm(s)}"></i>`;
      }
      const p = H.pct;
      h += `<div class="tm-l"><span class="tm-hr">${x} h</span><div class="tm-min">${c}</div>
        <span class="tm-pct"${p == null ? '' : ` style="${tmStyle(p)}"`} title="${H.ouvert != null ? fN(H.mort) + ' min sans client sur ' + fN(H.ouvert) + ' min ouvertes · ' + (H.tk || 0) + ' ticket' + (H.tk > 1 ? 's' : '') : ''}">${p == null ? '—' : fN(p) + ' %'}</span>
        <span class="tm-n mu">${H.tk || 0} ticket${H.tk > 1 ? 's' : ''}${H.nb ? ' · ' + H.nb + ' tm' : ''}</span></div>`;
    }
    const ax = Array.from({ length: 60 }, (_, i) => `<span>${i % 15 === 0 ? String(i).padStart(2, '0') : ''}</span>`).join('');
    return `<div class="tm-frise"><div class="tm-l tm-ax"><span class="tm-hr"></span><div class="tm-min-ax">${ax}</div><span class="tm-pct mu">sans client</span><span class="tm-n mu">tickets · temps morts</span></div>${h}</div>`;
  }
  function tmLegende() {
    return `<div class="tm-leg"><span class="tm-leg-i"><i class="tm-ech tk"></i>un ticket dans la minute</span><span class="tm-leg-i"><i class="tm-ech tk">3</i>trois tickets dans la même minute</span>
      <span class="tm-leg-i"><i class="tm-ech mort"></i>minute dans un temps mort</span><span class="tm-leg-i"><i class="tm-ech"></i>minute calme, moins de ${S.tmSeuil} min sans ticket</span><span class="tm-leg-i"><i class="tm-ech hors"></i>avant le premier, après le dernier ticket</span>
      <span class="tm-leg-r">part de l’heure sans client <span class="tm-rampe">${TM_RAMPE.map(r => `<i style="background:${r[1]};color:${r[2]}">${r[3]}</i>`).join('')}</span> %</span></div>`;
  }
  function rendTempsMorts() {
    const cle = cleTM(), D = S.aux[cle];
    const dj = new Date(S.date + 'T12:00:00'), nomJ = JOUR_L[dj.getDay()];
    let h = `<div class="db-sous tm-sous"><span>${esc(fDL(S.date))} · un temps mort : ${S.tmSeuil} minutes ou plus sans un seul ticket, entre le premier et le dernier ticket de la journée</span>
      <span class="tm-seuil"><span class="db-lab">Temps mort dès</span><span class="db-ong">${TM_SEUILS.map(s => `<button type="button" data-tmseuil="${s}" class="${s === S.tmSeuil ? 'on' : ''}">${s} min</button>`).join('')}</span></span></div>`;
    if (S.err[cle]) { h += `<div class="db-err">Temps morts : ${esc(S.err[cle])} <button class="db-btn" data-recharger="1">↻ Relire</button></div>`; }
    if (!D) { return h + (S.err[cle] ? '' : squelette(6)); }
    if (D.manquants) { h += `<div class="db-alerte">${D.manquants} journée${D.manquants > 1 ? 's' : ''} pas encore lue${D.manquants > 1 ? 's' : ''} dans TF Buddy : les chiffres se complètent à la relecture. <button class="db-btn" data-recharger="1">↻ Relire</button></div>`; }

    // Le jour.
    const J = D.jour, Hb = D.habitude || {}, enCours = J && J.etat === 'encours';
    if (!J) { h += `<div class="db-card"><div class="db-mini" style="padding:16px">Les tickets de ce jour n’ont pas pu être lus dans TF Buddy. <button class="db-btn" data-recharger="1">↻ Relire</button></div></div>`; }
    else if (J.ferme) { h += `<div class="db-card"><div class="db-mini" style="padding:16px">${S.date === AUJ ? 'Pas encore assez de tickets aujourd’hui' : 'Magasin fermé ce jour-là'} : ${J.tickets ? J.tickets + ' ticket' + (J.tickets > 1 ? 's' : '') + ', pas de journée' : 'aucun ticket'}.</div></div>`; }
    else {
      const hab = Hb.jours ? `${nomJ}s d’avant` : '';
      const ec = (v, r, f) => enCours ? '' : tmEcart(v, r, 'vs habitude', f);
      h += `<section class="db-card tm-res" aria-label="Temps morts du jour"><div class="tm-r1">
          <div class="tm-v"><span class="tm-kv">${fMin(J.mort)}</span><span class="tm-kl">sans client${enCours ? ' · en cours' : ''}</span></div>
          <div class="tm-q"><span class="tm-q1">${fP0(J.pct)} de l’ouverture${Hb.jours ? ` <span class="tm-hab">habitude : ${fP0(Hb.pct)}</span>` : ''}</span><span class="tm-q2">sur ${fMin(J.ouvert)}, de ${esc(J.debut)} à ${esc(J.fin)}</span>${ec(J.mort, Hb.mort, 'min')}${ec(J.pct, Hb.pct, 'pct')}</div>
          <div class="tm-q tm-sep"><span class="tm-q1">${J.nb} temps mort${J.nb > 1 ? 's' : ''} de ${S.tmSeuil} min ou plus</span><span class="tm-q2">${Hb.jours ? 'habitude : ' + nf(Hb.nb, 1) + ' les ' + Hb.jours + ' ' + hab : 'pas d’habitude lue'}</span>${ec(J.nb, Hb.nb)}</div>
          <div class="tm-q tm-sep"><span class="tm-q1">le plus long : ${fMin(J.plusLong.min)}</span><span class="tm-q2">de ${esc(J.plusLong.de)} à ${esc(J.plusLong.a)}</span></div>
        </div>${J.isoles ? `<p class="tm-r2">${J.isoles} ticket${J.isoles > 1 ? 's' : ''} isolé${J.isoles > 1 ? 's' : ''} en bord de journée, écarté${J.isoles > 1 ? 's' : ''}${J.ecartes && J.ecartes.length ? ' (' + J.ecartes.map(tmHm).join(', ') + ')' : ''}</p>` : ''}</section>`;
      h += `<div class="db-card"><div class="ct"><span class="db-lab">La journée minute par minute</span><span class="db-mini">un carré = une minute · ${J.nb} temps mort${J.nb > 1 ? 's' : ''} de ${S.tmSeuil} min ou plus · survolez un carré pour son heure</span></div>${tmFrise(J)}${tmLegende()}</div>`;
    }

    // La semaine, du lundi au dimanche.
    const W = D.semaine, M = W.moyenne || {}, P = (D.semainePrecedente || {}).moyenne || {};
    const hs = [...new Set(W.jours.flatMap(j => Object.keys(j.heures || {}).map(Number)))].sort((a, b) => a - b);
    const fdC = s => { const d = new Date(s + 'T12:00:00'); return d.getDate() + ' ' + MOIS_C[d.getMonth()]; };
    const ligne = j => {
      const d = new Date(j.date + 'T12:00:00'), lib = JOUR_L[d.getDay()].slice(0, 3) + '. ' + fD(j.date), sel = j.date === S.date;
      const attr = j.etat === 'avenir' ? '' : ` class="hv${sel ? ' sel' : ''}" data-tmjour="${j.date}"`;
      if (j.etat === 'avenir' || j.etat === 'nonlu' || j.etat === 'ferme') {
        const t = { avenir: 'à venir', nonlu: 'pas encore lu dans TF Buddy', ferme: j.date === AUJ ? 'pas encore de ticket' : 'fermé' }[j.etat];
        return `<tr${attr}${j.etat === 'avenir' ? ' style="opacity:.55"' : ''}><td>${lib}</td><td colspan="${6 + (hs.length ? 1 : 0)}" class="mu" style="text-align:left">${t}</td></tr>`;
      }
      const cells = hs.map(x => { const H = (j.heures || {})[x]; return H && H.pct != null && H.ouvert > 0 ? `<i style="${tmStyle(H.pct)}" title="${x} h · ${fN(H.pct)} % sans client · ${H.tk} tickets"></i>` : '<i class="vide"></i>'; }).join('');
      return `<tr${attr}><td>${lib}${j.etat === 'encours' ? ' <span class="mu">· en cours</span>' : ''}</td><td><b>${j.nb}</b></td><td>${fMin(j.mort)}</td><td><span class="tm-pastille" style="${tmStyle(j.pct)}">${fP0(j.pct)}</span></td><td>${fMin(j.plusLong.min)} <span class="mu">${esc(j.plusLong.de)}</span></td><td>${fN(j.tickets)}</td><td class="mu">${esc(j.debut)} – ${esc(j.fin)}</td>${hs.length ? `<td><div class="tm-cases" style="grid-template-columns:repeat(${hs.length},1fr)">${cells}</div></td>` : ''}</tr>`;
    };
    const moy = (lib, X, cmp) => X.jours ? `<tr class="tot"><td>${lib} <span class="mu">· ${X.jours} jour${X.jours > 1 ? 's' : ''}</span></td><td><b>${nf(X.nb, 1)}</b>${cmp ? ' ' + tmEcart(X.nb, cmp.nb, 'vs sem. d’avant') : ''}</td><td>${fMin(X.mort)}</td><td><span class="tm-pastille" style="${tmStyle(X.pct)}">${fP0(X.pct)}</span></td><td>${fMin(X.plusLong)} <span class="mu">au plus</span></td><td>${fN(X.tickets)}</td><td class="mu">${fMin(X.ouvert)} ouvert</td>${hs.length ? '<td></td>' : ''}</tr>` : `<tr class="tot"><td>${lib}</td><td colspan="${6 + (hs.length ? 1 : 0)}" class="mu" style="text-align:left">aucune journée close lue</td></tr>`;
    const finSem = W.au >= AUJ;
    h += `<div class="db-card"><div class="ct"><span class="db-lab">La semaine du ${esc(fdC(W.du))} au ${esc(fdC(W.au))}</span>
        <span class="db-mini">par jour : nombre de temps morts, temps sans client, part de l’ouverture · cliquez un jour pour le lire ci-dessus</span>
        <span class="tm-fl"><button type="button" class="db-btn" data-frsem="-1">‹ semaine d’avant</button><button type="button" class="db-btn" data-frsem="1"${finSem ? ' disabled' : ''}>semaine d’après ›</button></span></div>
      <div class="tm-sem-w"><table class="db-t tm-sem"><thead><tr><th>Jour</th><th>Temps morts</th><th>Sans client</th><th>Part de l’ouverture</th><th>Plus long trou</th><th>Tickets</th><th>Premier – dernier</th>${hs.length ? `<th><div class="tm-cases-h" style="grid-template-columns:repeat(${hs.length},1fr)">${hs.map(x => `<span>${x} h</span>`).join('')}</div></th>` : ''}</tr></thead>
      <tbody>${W.jours.map(ligne).join('')}${moy('Moyenne par jour', M, P.jours ? P : null)}${moy('Semaine d’avant', P)}</tbody></table></div>
      <div class="db-mini" style="padding:10px 16px 12px">Mesuré sur l’heure de chaque ticket (liste des tickets de TF Buddy) : tous les tickets comptent, comptoir et pro. L’attente avant le premier client et ce qui suit le dernier ticket ne comptent pas ; un ticket isolé à ${D.isole || 45} min ou plus du suivant en début ou en fin de journée est écarté. Les moyennes ne prennent que les journées closes. Habitude : les ${(Hb.dates || []).length || 4} mêmes jours de semaine d’avant.</div></div>`;
    return h;
  }
  function squelette(n) {
    return `<div class="db-tuiles">${Array.from({ length: 5 }, () => `<div class="db-tui"><div class="db-sk" style="width:60%"></div><div class="db-sk" style="height:24px;margin:8px 0 6px"></div><div class="db-sk" style="width:80%"></div></div>`).join('')}</div>
      <div class="db-card"><div class="ct"><div class="db-sk" style="width:220px"></div></div><div style="padding:14px 16px">${Array.from({ length: n }, () => `<div class="db-sk" style="margin-bottom:10px"></div>`).join('')}</div></div>`;
  }
  function tuile(k, v, s, cls) { return `<div class="db-tui ${cls || ''}"><div class="k">${k}</div><div class="v">${v}</div><div class="s">${s || ''}</div></div>`; }
  function cascade(m, d) {
    const se = (d && d.seuils) || {};
    const ca = m.ca != null ? m.ca : m.realise;
    const ht = m.caHt != null;
    const base = ht ? m.caHt : ca;
    const feu = (v, s) => v == null || s == null ? 'var(--color-text-muted)' : (v <= s ? 'var(--green)' : (v <= s * 1.3 ? 'var(--prize)' : 'var(--stop)'));
    const feuRes = p => p == null ? 'var(--color-text-muted)' : palier(p).c;
    const mbPct = m.margeBrutePct != null ? m.margeBrutePct : (base ? 100 * m.margeBrute / base : null);
    const barre = p => Math.min(Math.abs(p || 0), 100).toFixed(1);
    const ligne = (lib, sous, v, pct, coul, w, fort, note, attr) => `<div class="db-cl${fort ? ' fort' : ''}${attr ? ' clic' : ''}"${attr || ''}><span><b>${lib}</b>${sous ? `<br><span class="mu">${sous}</span>` : ''}</span><span class="b"><i style="width:${w}%;background:${coul === 'var(--color-text)' ? 'var(--muted-2)' : coul}"></i></span><span class="v">${v}</span><span class="p" style="color:${coul}">${pct}</span><span class="n mu">${note || ''}</span></div>`;
    const fr = m.planningHeuresFranchise ? 'hors ' + nf(m.planningHeuresFranchise, 1) + ' h de franchisé (' + esc((m.planningFranchiseNoms || []).join(', ')) + ')' : '';
    const clients = m.tickets != null ? [fN(m.tickets) + ' clients', panTxt(panDe(m))].filter(Boolean).join(' · ') : '';
    const gris = 'var(--faint)', barreCa = v => base ? Math.min(100, 100 * v / base).toFixed(1) : '0';
    const tete = ht
      ? `${ligne('Chiffre d’affaires encaissé', [clients, 'TVA comprise'].filter(Boolean).join(' · '), fE(ca), '', gris, barreCa(ca), false, 'ce que la caisse a encaissé')}
      ${ligne('− TVA des tickets', fP(m.tvaPart) + ' du TTC · ' + esc(m.tvaSource || ''), fE(-m.tva), '', gris, barreCa(m.tva), false, 'reversée à l’État')}
      ${ligne('= Chiffre d’affaires hors TVA', '', fE(m.caHt), '100 %', 'var(--color-text)', 100, true, '')}`
      : ligne('Chiffre d’affaires', clients, fE(ca), '100 %', 'var(--color-text)', 100, true, '');
    // Avant la fermeture : ce que pèsent le personnel et les frais de la journée entière, à droite ; d'où vient le montant, dessous.
    const prov = !!m.provisoire, partJ = prov && m.provisoirePart != null ? fP0(m.provisoirePart) + ' de la journée' : '';
    const sousPers = [se.labour != null ? 'cible ' + fP(persPaliers(se).cible) : '', prov ? (m.labourProvisoire === 'heures faites' ? 'heures faites' : (m.labourProvisoire === 'prorata' ? partJ : '')) : ''].filter(Boolean).join(' · ');
    const notePers = [prov && m.labourJour != null ? fE(m.labourJour) + ' à la fermeture' : '', fr].filter(Boolean).join(' · ');
    const sousFrais = [se.overhead != null ? 'seuil ' + fP(se.overhead) : '', partJ].filter(Boolean).join(' · ');
    const lienFrais = `<span class="db-cl-lien" data-vue="frais" role="button" tabindex="0" title="${esc(m.fraisSource || '')}">Frais ▸</span>`;
    const noteFrais = prov && m.overheadJour != null ? `${fE(m.overheadJour)} à la fermeture ${ht ? lienFrais : ''}` : ht && m.overheadSaisi != null
      ? `${fE(m.overheadSaisi)} saisis, ${fE(m.overheadTva || 0)} de TVA retirée${m.fraisAIndiquer ? ' · ' + m.fraisAIndiquer + ' poste' + (m.fraisAIndiquer > 1 ? 's' : '') + ' à indiquer' : ''} ${lienFrais}` : '';
    return `<div class="db-cascade">
      ${tete}
      ${ligne('− Coût matière', se.food != null ? 'seuil ' + fP(se.food) : '', m.coutMatiere == null ? '—' : fE(-m.coutMatiere), fP(m.coutMatierePct), feu(m.coutMatierePct, se.food), barre(m.coutMatierePct), false)}
      ${ligne('= Marge brute', '', fE(m.margeBrute), fP(mbPct), 'var(--color-text)', barre(mbPct), true)}
      ${m.invendus === undefined ? '' : ligne('− Invendus et poubelle', m.invendus == null ? 'TF Buddy ne répond pas — rien retranché' : (m.invendusDeclare ? (m.invendusPieces ? fN(m.invendusPieces) + ' pièce' + (m.invendusPieces > 1 ? 's' : '') : '') : 'rien déclaré dans TF Buddy'), m.invendus == null ? '—' : fE(-m.invendus), m.invendus == null ? '' : fP(m.invendusPct), m.invendus ? (m.invendusPct > 5 ? 'var(--stop)' : 'var(--prize)') : 'var(--color-text-muted)', barre(m.invendusPct), false, 'les saisies ▸', ' data-invmodale="1" role="button" tabindex="0" title="Le détail des saisies : heure, opérateur, produit, quantité"')}
      ${ligne('− Personnel', sousPers, m.labour == null ? '—' : fE(-m.labour), fP(m.labourPct), persCoul(m.labourPct, se), barre(m.labourPct), false, notePers)}
      ${ligne(ht ? '− Frais généraux hors TVA' : '− Frais généraux', sousFrais, m.overhead == null ? '—' : fE(-m.overhead), fP(m.overheadPct), feu(m.overheadPct, se.overhead), barre(m.overheadPct), false, noteFrais)}
      ${ligne((ht ? '= Résultat hors TVA' : '= Résultat') + (prov ? ' <span class="mu" style="font-weight:400">provisoire</span>' : ''), m.net == null ? esc(m.motifNet || 'non calculable') : '', m.net == null ? '—' : fS(m.net), fP(m.netPct), feuRes(m.netPct), barre(m.netPct), true, m.net != null && m.motifNet ? esc(m.motifNet) : '')}
    </div>`;
  }
  function aCompleterCarte(st, m) {
    const A = st && st.aCompleter;
    if (!A) { return ''; }
    const somme = (st.categories || []).reduce((t, c) => t + (c.v || 0), 0);
    const ecart = m && m.ca != null ? m.ca - somme : null;
    const lignes = (A.lignes || []).filter(x => x.type === 'ligne'), tickets = (A.lignes || []).filter(x => x.type === 'ticket');
    const reste = ecart != null ? ecart - (A.caLignes || 0) - (A.caTickets || 0) : null;
    // Ce qui reste une fois les lignes sans produit et les remises sur ticket comptées, ce sont des tickets passés depuis
    const nonLus = A.detail && m && m.tickets != null && A.ticketsLus != null ? Math.max(0, m.tickets - A.ticketsLus) : null;
    const rien = !lignes.length && !tickets.length && !(A.sansCout || []).length && (ecart == null || Math.abs(ecart) < 0.5 || A.detail);
    if (rien) { return ''; }
    const hm = x => (x.mn || '') + (x.j && x.j !== S.date ? ' · ' + fD(x.j) : '');
    // Ouverte ou fermée, la liste le reste quand la page se relit (S.cOuv).
    const ouvre = (k, n) => (S.cOuv['acp:' + k] != null ? S.cOuv['acp:' + k] : n <= 8) ? ' open' : '';
    let v1 = '';
    if (ecart != null && Math.abs(ecart) >= 0.5 && !A.detail || lignes.length || tickets.length) {
      const det = !A.detail ? '<div class="acp-n">Le détail de ce jour se lit à la prochaine ouverture de la page.</div>'
        : `<details data-acpo="l"${ouvre('l', lignes.length + tickets.length)}><summary>${lignes.length} ligne${lignes.length > 1 ? 's' : ''} sans produit${tickets.length ? ' · ' + tickets.length + ' remise' + (tickets.length > 1 ? 's' : '') + ' sur ticket' : ''}</summary>
          <table class="db-pro-tab acp-t"><thead><tr><th>Heure</th><th>Libellé de caisse</th><th class="n">Qté</th><th class="n">Montant</th></tr></thead><tbody>
          ${lignes.concat(tickets).map(x => `<tr class="${x.type === 'ticket' ? 'tk' : ''}"><td>${esc(hm(x))}</td><td>${esc(x.nom)}</td><td class="n">${x.q ? nf(x.q, x.q % 1 ? 1 : 0) : ''}</td><td class="n">${fU(x.v)}</td></tr>`).join('')}
          </tbody></table></details>`;
      const lu = reste != null && A.detail && reste >= 0.5 ? ' · ' + fU(reste) + ' de ' + (nonLus ? nonLus + ' ticket' + (nonLus > 1 ? 's' : '') : 'tickets') + ' pas encore lu' + (nonLus > 1 || !nonLus ? 's' : '') + (A.luA ? ', dernière lecture à ' + A.luA : '') : '';
      v1 = `<div class="acp-v"><div class="k">Ventes sans produit</div><div class="b">${fU(A.detail || ecart == null ? (A.caLignes || 0) + (A.caTickets || 0) : ecart)}</div>
        ${A.caTickets || lu ? `<div class="s">${[A.caTickets ? 'dont ' + fU(A.caTickets) + ' de remises sur ticket' : '', lu.replace(/^ · /, '')].filter(Boolean).join(' · ')}</div>` : ''}${det}</div>`;
    }
    let v2 = '';
    if ((A.sansCout || []).length) {
      v2 = `<div class="acp-v"><div class="k">Produits sans coût</div><div class="b">${A.nSansCout} <small>produit${A.nSansCout > 1 ? 's' : ''} · ${fU(A.caSansCout)} de ventes</small></div>
        <details data-acpo="p"${ouvre('p', A.sansCout.length)}><summary>les ${A.sansCout.length} produit${A.sansCout.length > 1 ? 's' : ''}</summary><table class="db-pro-tab acp-t"><thead><tr><th>Produit</th><th>Catégorie</th><th class="n">Qté</th><th class="n">CA</th></tr></thead><tbody>
        ${A.sansCout.map(x => `<tr class="clic" data-fprod="${esc(x.id)}" data-fnom="${esc(x.nom)}" data-fq="${x.q}" data-fv="${x.v}" data-ft="" data-fc="" data-fcat="${esc(x.cat || '')}" role="button" tabindex="0"><td>${esc(x.nom)}</td><td class="mu">${esc(x.cat || '')}</td><td class="n">${nf(x.q, x.q % 1 ? 1 : 0)}</td><td class="n">${fU(x.v)}</td></tr>`).join('')}
        </tbody></table>${A.nSansCout > A.sansCout.length ? `<div class="acp-n">et ${A.nSansCout - A.sansCout.length} autres</div>` : ''}</details></div>`;
    }
    return `<div class="db-card acp"><div class="ct"><span class="db-lab">À compléter pour des chiffres justes</span></div><div class="acp-g">${v1}${v2}</div></div>`;
  }
  function jourPieces(m, d, st) {
    const P = {};
    let h = `<div class="db-card"><div class="ct"><span class="db-lab">Le P&amp;L court de la journée</span></div>${cascade(m, d)}</div>`;
    P.pnl = h; h = '';
    const cats = Array.isArray(m.categories) ? m.categories : [];
    // Les catégories lues dans les tickets portent la marge brute (CA − coût matière) :
    // c'est elle qui colore le treemap. Sans tickets lus, repli sur l'écart à la référence de TF Buddy.
    const catsM = st && Array.isArray(st.categories) ? st.categories.filter(c => c.v > 0).map(c => ({ categorie: c.nom, groupe: c.groupe, ca: c.v, part: c.part != null ? c.part / 100 : null, mat: c.c, m: c.m, taux: c.taux, refs: c.refs, q: c.q, vC: c.vChiffre, nSans: c.nSans || 0, vSans: c.vSans || 0, produits: Array.isArray(c.produits) ? c.produits : [],
      ht: c.vHt != null ? { ca: c.vHt, m: c.mHt, taux: c.tauxHt, vC: c.vChiffreHt, vSans: c.vSansHt || 0 } : null })) : [];
    const catsH = catsM.map(c => c.ht ? Object.assign({}, c, c.ht, { ttc: true }) : c);
    const enHt = catsH.some(c => c.ttc);
    const parMarge = catsM.length > 0;
    const lc = parMarge ? MARGES : ECARTS;
    // Les tickets ne sont pas encore lus : le squelette, plutôt qu'un premier
    // dessin par l'écart à la référence qui basculerait sur la marge vingt
    // secondes plus tard — une carte qui change sous les yeux se relit en entier.
    const catsAttend = !st && !S.err[cleSt()];
    const promo = S.cVue === 'promo' && parMarge, cVue = S.cVue === 'promo' && !parMarge ? 'liste' : S.cVue;
    h += catsAttend
      ? `<div class="db-card"><div class="ct"><span class="db-lab">Ventes par catégorie</span><span class="db-mini">lecture des tickets en cours…</span></div><div class="db-acc"><div class="db-sk" style="height:300px"></div></div></div>`
      : `<div class="db-card"><div class="ct"><span class="db-lab">Ventes par catégorie${promo ? ' · TVA comprise' : enHt && parMarge ? ' · hors TVA' : ''}</span><span class="db-ong db-cvue db-ong--seg">${[['liste', 'Liste'], ['treemap', 'Treemap'], ...(parMarge ? [['promo', 'Promotions']] : [])].map(([k, n]) => `<button data-cvue="${k}" class="${k === cVue ? 'on' : ''}" aria-pressed="${k === cVue}">${n}</button>`).join('')}</span></div>
      ${promo ? promoOnglet(st, catsM) : (parMarge ? catsM : cats).length ? (S.cVue === 'treemap' ? `<div class="db-tm">${treemap(parMarge ? catsH : cats)}</div>` : accordeon(parMarge ? catsH : cats, parMarge, m && m.ca != null && m.margeBrute != null ? (enHt && m.caHt != null ? { ca: m.caHt, m: m.margeBrute, A: st && st.aCompleter ? Object.assign({}, st.aCompleter, { caLignes: (st.aCompleter.caLignes || 0) * (1 - (m.tvaPart || 0) / 100), caTickets: (st.aCompleter.caTickets || 0) * (1 - (m.tvaPart || 0) / 100) }) : null } : { ca: m.ca, m: m.coutMatiere != null ? m.ca - m.coutMatiere : m.margeBrute, A: st && st.aCompleter }) : null)) + `<div class="db-leg">${lc.map(e => `<span><i class="${e.c === 'or' ? 'or' : ''}" style="${e.c === 'or' ? '' : 'background:' + e.c}"></i>${e.l}</span>`).join('')}<span><i style="background:#B9B2A8"></i>${parMarge ? 'coût matière inconnu' : 'sans référence'}</span></div>` : `<div class="db-note" style="padding-top:12px">Pas de ventilation par catégorie pour ce jour.</div>`}</div>`;
    P.categories = h + aCompleterCarte(st, m);
    return P;
  }
  const pl = (n, mot, motPl) => n + ' ' + (n > 1 ? (motPl || mot + 's') : mot);
  const PALIERS = [{ s: -Infinity, c: '#A32014', l: '< 0 % : perte' }, { s: 0, c: '#B0792A', l: '0 – 20 %' }, { s: 20, c: '#3f7a52', l: '≥ 20 %' }];
  const ECARTS = PALIERS;
  function persPaliers(se) {
    const p = se && se.personnel;
    if (p && p.cible != null) { return p; }
    const c = se && se.labour != null ? +se.labour : 17, r = c < 20 ? 20 : c + 3;
    return { cible: c, rouge: r, noir: Math.max(22, r + 2) };
  }
  function persNiveau(pct, se) { if (pct == null) { return null; } const p = persPaliers(se); return pct <= p.cible ? 'ok' : (pct <= p.rouge ? 'orange' : (pct <= p.noir ? 'rouge' : 'noir')); }
  const PERS_COUL = { ok: 'var(--green)', orange: 'var(--prize)', rouge: 'var(--stop)', noir: 'var(--ink)' };
  const persCoul = (pct, se) => { const n = persNiveau(pct, se); return n ? PERS_COUL[n] : 'var(--color-text-muted)'; };
  const MARGES = [{ s: -Infinity, c: '#A32014', l: '< 40 % : faible' }, { s: 40, c: '#B0792A', l: '40 – 60 %' }, { s: 60, c: '#3f7a52', l: '≥ 60 % : bonne' }];
  function palier(pct) { let r = PALIERS[0]; for (const p of PALIERS) { if (pct >= p.s) { r = p; } } return r; }
  const ATTEINTE = [{ s: -Infinity, sig: 'stop', c: '#A32014', t: '#A32014', f: '#F7E0DC', l: '< 90 % : en retard', m: 'en retard' },
    { s: 90, sig: 'prize', c: '#B0792A', t: '#7A5207', f: '#F6E7CE', l: '90 – 100 % : proche', m: 'proche' },
    { s: 100, sig: 'green', c: '#3f7a52', t: '#3f7a52', f: 'rgba(63, 122, 82, 0.14)', l: '≥ 100 % : atteint', m: 'atteint' }];
  function atteinte(p) { const q = Math.round(p); let r = ATTEINTE[0]; for (const x of ATTEINTE) { if (q >= x.s) { r = x; } } return r; }
  const legEchelle = (E, cls) => E.map(x => `<span><i${cls ? ` class="${cls}"` : ''} style="background:${x.c}"></i>${x.l}</span>`).join('');
  function treemap(cats) {
    const vals = cats.filter(c => (c.ca || 0) > 0).sort((a, b) => b.ca - a.ca);
    if (!vals.length) { return ''; }
    const W = 1000, H = 440;
    const tot = vals.reduce((t, c) => t + c.ca, 0), ech = (W * H) / tot;
    const items = vals.map(c => ({ c, a: c.ca * ech }));
    const out = []; let x = 0, y = 0, w = W, h = H, row = [];
    const pire = (rw, l) => { const sm = rw.reduce((t, r) => t + r.a, 0); if (sm <= 0 || l <= 0) { return Infinity; } const mx = Math.max(...rw.map(r => r.a)), mn = Math.min(...rw.map(r => r.a)); return Math.max((l * l * mx) / (sm * sm), (sm * sm) / (l * l * mn)); };
    const poser = (rw, horiz) => { const sm = rw.reduce((t, r) => t + r.a, 0); if (sm <= 0) { return; }
      if (horiz) { const rh = sm / w; let cx = x; rw.forEach(r => { const rl = r.a / rh; out.push({ c: r.c, x: cx, y, w: rl, h: rh }); cx += rl; }); y += rh; h -= rh; }
      else { const rl = sm / h; let cy = y; rw.forEach(r => { const rh = r.a / rl; out.push({ c: r.c, x, y: cy, w: rl, h: rh }); cy += rh; }); x += rl; w -= rl; } };
    let garde = 0;
    while (items.length && garde++ < 400) { const horiz = w <= h, l = horiz ? w : h, it = items[0]; if (!row.length || pire(row, l) >= pire(row.concat([it]), l)) { row.push(items.shift()); } else { poser(row, horiz); row = []; } }
    if (row.length) { poser(row, w <= h); }
    const coulE = (v, ech) => { if (v == null) { return '#B9B2A8'; } let r = ech[0]; for (const e of ech) { if (v >= e.s) { r = e; } } return r.c === 'or' ? '#B0792A' : r.c; };
    const coulD = c => 'taux' in c ? coulE(c.taux, MARGES) : coulE(c.delta, ECARTS);
    const CLAIRS = ['#F2D34B', '#7CC26A', '#B0792A', '#F08A2C'];
    const detail = (c, court) => 'taux' in c
      ? (c.taux == null ? (court ? 'matière ?' : 'coût matière inconnu') : (court ? 'marge ' + Math.round(c.taux) + ' %' : 'marge ' + fP(c.taux)))
      : (c.delta != null ? (c.delta >= 0 ? '+' : '') + (court ? Math.round(c.delta) + ' %' : fP(c.delta) + ' vs réf.') : (court ? '' : 'sans référence'));
    return out.map(t => { const c = t.c; const gros = t.w > 150 && t.h > 90, moyen = t.w > 90 && t.h > 40;
      return `<div title="${esc(c.categorie)} · ${fE(c.ca)} · ${c.part != null ? fP(100 * c.part) + ' du CA' : ''}${'taux' in c ? (c.mat != null ? ' · matière ' + fE(c.mat) + ' · marge ' + fE(c.m) + ' (' + fP(c.taux) + ')' : ' · coût matière inconnu') + (c.refs ? ' · ' + c.refs + ' réf.' : '') : (c.delta != null ? ' · ' + (c.delta >= 0 ? '+' : '') + fP(c.delta) + ' vs réf. ' + fE(c.ref) : ' · sans référence')}" style="position:absolute;left:${(t.x / W * 100).toFixed(3)}%;top:${(t.y / H * 100).toFixed(3)}%;width:${Math.max(t.w / W * 100 - 0.35, 0).toFixed(3)}%;height:${Math.max(t.h / H * 100 - 0.8, 0).toFixed(3)}%;background:${coulD(c)};color:${CLAIRS.includes(coulD(c)) ? '#1c1a17' : '#fff'};border-radius:5px;padding:${gros ? '8px 10px' : '4px 6px'};overflow:hidden;font-size:${gros ? 12 : 10.5}px;line-height:1.3">${moyen ? `<b>${esc(c.categorie)}</b>${gros ? `<br><span style="font-family:var(--font-display);font-size:16px">${fE(c.ca)}</span><br><span style="opacity:.95;font-size:10.5px;font-weight:400">${c.part != null ? fP(100 * c.part) + ' du CA' : ''}${detail(c, false) ? ' · ' + detail(c, false) : ''}</span>` : `<br><span style="font-size:10px;opacity:.95;font-weight:400">${c.part != null ? Math.round(100 * c.part) + ' %' : ''}${detail(c, true) ? ' · ' + detail(c, true) : ''}</span>`}` : ''}</div>`; }).join('');
  }
  function accordeon(cats, parMarge, ref) {
    const coulE = (v, ech) => { if (v == null) { return '#B9B2A8'; } let r = ech[0]; for (const e of ech) { if (v >= e.s) { r = e; } } return r.c === 'or' ? '#B0792A' : r.c; };
    const coul = x => parMarge ? coulE(x.taux, MARGES) : coulE(x.delta, ECARTS);
    const clM = t => !parMarge || t == null ? 'mu' : t < 40 ? 'ko' : t < 60 ? 'att' : 'ok';
    const somme = cats.reduce((t, c) => t + (c.ca || 0), 0);
    const R = parMarge && ref && ref.ca != null && ref.m != null ? ref : null;
    const tot = R ? R.ca : somme;
    const G = {};
    cats.forEach(c => {
      const g = (c.groupe || (parMarge ? 'Autres' : 'Catégories')).split(' · ')[0];
      const f = G[g] || (G[g] = { nom: g, ca: 0, caC: 0, mat: 0, m: 0, connu: false, cats: [] });
      f.ca += c.ca; f.cats.push(c);
      if (parMarge && c.mat != null) { f.connu = true; f.mat += c.mat; f.m += c.m; f.caC += c.vC != null ? c.vC : c.ca; }
    });
    const fams = Object.values(G).sort((a, b) => b.ca - a.ca); fams.forEach(f => f.cats.sort((a, b) => b.ca - a.ca));
    const max = Math.max(1, ...fams.map(f => f.ca));
    // Le coefficient : ce que le CA fait du coût matière. Sous 1, on vend sous
    // le coût ; sans coût matière, rien à calculer.
    const coef = (ca, m) => (m == null || ca == null || ca - m <= 0) ? null : ca / (ca - m);
    const coefTxt = v => v == null ? '<span class="mu">—</span>' : '<small>×</small>' + nf(v, 2);
    const ligne = (niv, cle, x, ref, sub, prod, cat) => `<div class="db-al ${niv}${prod ? ' clic' : ''}${x.bundle ? ' bun' : ''}" ${cle ? `data-cacc="${esc(cle)}"` : ''}${prod ? ` data-fprod="${esc(prod.id)}" data-fnom="${esc(x.nom)}" data-fq="${prod.q != null ? prod.q : ''}" data-fv="${prod.v != null ? prod.v : ''}" data-ft="${prod.taux != null ? prod.taux : ''}" data-fc="${prod.c != null ? prod.c : ''}" data-fcat="${esc(cat || '')}" role="button" tabindex="0" title="les ventes sur 12 semaines, le prix face au réseau, la recette et la marge"` : ''}>
        <span>${cle ? `<span class="db-tog ${S.cOuv[cle] ? 'on' : ''}">${S.cOuv[cle] ? '▾' : '▸'}</span>` : ''}</span>
        <span class="nom">${esc(x.nom)}${x.bundle ? '<em class="bdl">bundle</em>' : ''}${(niv === 'g' && x.nom !== 'Catégories') || niv === 'c' ? `<button type="button" class="db-c12" data-c12n="${niv === 'g' ? 'groupe' : 'categorie'}" data-c12="${esc(x.nom)}" title="les ventes des 12 dernières semaines face au réseau" aria-label="les ventes des 12 dernières semaines">i</button>` : ''}${sub ? `<span class="sub">${sub}</span>` : ''}</span>
        <span class="barre"><i style="width:${Math.max(1, Math.min(100, 100 * x.ca / Math.max(ref, 1)))}%;background:${coul(x)}"></i></span>
        <span class="n">${fE(x.ca)}</span>
        <span class="n mu">${x.part != null ? fP0(x.part) : ''}</span>
        <span class="n mg ${clM(x.taux)}">${parMarge ? (x.m == null ? '<span class="mu" title="coût matière inconnu">?</span>' : fE(x.m)) : (x.delta != null ? (x.delta >= 0 ? '+' : '') + fP(x.delta) : '<span class="mu">—</span>')}</span>
        <span class="n ${clM(x.taux)}">${parMarge ? (x.taux != null ? fP0(x.taux) : '') : ''}</span>
        <span class="n coef ${clM(x.taux)}">${parMarge ? (x.m == null ? '<span class="mu" title="coût matière inconnu">?</span>' : coefTxt(coef(x.ca, x.m))) : ''}</span></div>`;
    const entete = `<div class="db-ent"><span></span><span>Groupe › catégorie › produit</span><span>Poids dans le CA</span><span class="n">${cats.some(c => c.ttc) ? 'CA HT' : 'CA'}</span><span class="n">Part</span><span class="n">${parMarge ? 'Marge brute' : 'vs réf.'}</span><span class="n">${parMarge ? 'Taux' : ''}</span><span class="n">${parMarge ? 'Coef' : ''}</span></div>`;
    const produits = c => {
      const L = c.produits || [];
      if (!L.length) { return `<div class="db-autres">Le détail par produit se lit sur les tickets : pas encore disponible pour cette catégorie.</div>`; }
      const subP = p => p.bundle ? fN(p.bundle.n) + ' bundle' + (p.bundle.n > 1 ? 's' : '') + (p.bundle.prix != null ? ' à ' + fU(p.bundle.prix) : '') + (p.bundle.part < 100 ? ' · ' + p.bundle.part + ' % du bundle dans cette catégorie' : '')
        : (p.q != null ? p.q + ' vendu' + (p.q > 1 ? 's' : '') : '');
      // Hors TVA quand la catégorie l'est (catsH) ; la fiche produit garde le CA de caisse (data-fv, TTC).
      return L.map(p => ligne('p', null, c.ttc && p.vHt != null ? { nom: p.nom, ca: p.vHt, part: p.part, m: p.mHt, taux: p.tauxHt, bundle: !!p.bundle } : { nom: p.nom, ca: p.v, part: p.part, m: p.m, taux: p.taux, bundle: !!p.bundle }, c.ca, subP(p), /^\d+$/.test(String(p.id || '')) ? p : null, c.categorie)).join('');
    };
    const rows = fams.map(f => {
      const kg = 'g:' + f.nom;
      const fx = { nom: f.nom, ca: f.ca, part: tot > 0 ? 100 * f.ca / tot : null, m: f.connu ? f.m : null, taux: f.connu && f.caC > 0 ? 100 * f.m / f.caC : null, delta: null };
      let h = ligne('g', kg, fx, max, f.cats.length + ' catégorie' + (f.cats.length > 1 ? 's' : ''));
      if (S.cOuv[kg]) {
        h += f.cats.map(c => {
          const kc = 'c:' + c.categorie;
          const cx = { nom: c.categorie, ca: c.ca, part: c.part != null ? 100 * c.part : null, m: c.m, taux: c.taux, delta: c.delta };
          const sans = parMarge && c.nSans ? `<b class="sans">${c.nSans} produit${c.nSans > 1 ? 's' : ''} sans coût · ${fU(c.vSans)}</b>` + (c.mat != null && c.vC != null && c.ca > 0 ? ' · taux sur ' + fP0(100 * c.vC / c.ca) + ' du CA' : '') : '';
          const sub = parMarge ? (sans ? (c.refs != null ? c.refs + ' réf. · ' : '') + sans : (c.refs != null ? c.refs + ' réf.' : '') + (c.q != null ? ' · ' + fN(c.q) + ' pièces' : '')) : (c.ref != null ? 'référence ' + fE(c.ref) : '');
          return ligne('c', parMarge ? kc : null, cx, f.ca, sub) + (parMarge && S.cOuv[kc] ? produits(c) : '');
        }).join('');
      }
      return h;
    }).join('');
    const sommeM = parMarge ? cats.reduce((t, c) => t + (c.m == null ? 0 : c.m), 0) : null;
    const totM = R ? R.m : sommeM;
    const ecCa = R ? R.ca - somme : 0, ecM = R ? R.m - sommeM : 0;
    const ecart = R && (Math.abs(ecCa) >= 0.5 || Math.abs(ecM) >= 0.5) ? `<div class="db-al ec" title="CA et marge de la journée moins la somme des produits : lignes de caisse sans produit, remises sur ticket, tickets pas encore lus, arrondis"><span></span><span class="nom">Non ventilé<span class="sub">${(() => { const nS = cats.reduce((t, c) => t + (c.nSans || 0), 0), vS = cats.reduce((t, c) => t + (c.vSans || 0), 0);
      const A = R.A, cL = A && A.detail ? (A.caLignes || 0) + (A.caTickets || 0) : null;
      const quoi = Math.abs(ecCa) < 0.5 ? '' : cL == null ? 'lignes sans produit, remises, tickets pas encore lus'
        : [Math.abs(cL) >= 0.5 ? 'lignes sans produit, remises' : '', ecCa - cL >= 0.5 ? 'tickets pas encore lus' + (A.luA ? ' (lecture de ' + A.luA + ')' : '') : ''].filter(Boolean).join(', ');
      return [nS ? 'la marge des ' + nS + ' produit' + (nS > 1 ? 's' : '') + ' sans coût (' + fU(vS) + ' de ventes), estimée par le P&L' : '', quoi].filter(Boolean).join(' · ') || 'arrondis'; })()}</span></span><span></span><span class="n">${fE(ecCa)}</span><span class="n mu">${tot > 0 ? fP0(100 * ecCa / tot) : ''}</span><span class="n mg">${fE(ecM)}</span><span class="n"></span><span class="n coef"></span></div>` : '';
    const pied = ecart + `<div class="db-al tot"><span></span><span class="nom">Total<span class="sub">${fams.length} groupe${fams.length > 1 ? 's' : ''} · ${cats.length} catégorie${cats.length > 1 ? 's' : ''}</span></span><span></span><span class="n">${fE(tot)}</span><span class="n mu">100 %</span><span class="n mg">${parMarge ? fE(totM) : ''}</span><span class="n">${parMarge && tot > 0 ? (R ? fP(100 * totM / tot) : fP0(100 * totM / tot)) : ''}</span><span class="n coef">${parMarge && tot > 0 ? coefTxt(coef(tot, totM)) : ''}</span></div>`;
    return `<div class="db-acc">${entete}${rows}${pied}</div>`;
  }
  function chrResume(o) {
    const L = o.L || [];
    const l2 = L.length
      ? `<div class="chr-l2" role="region" aria-label="${esc(o.titre || 'À corriger')}"><span class="ac-t">${esc(o.titre || 'À corriger')}</span><span class="ac-l">${L.map(x => `<button type="button" class="btn btn--sm ac-b" ${x.attr}><i class="ac-ic ac-${x.sig}" aria-hidden="true"></i>${x.txt}</button>`).join('')}</span></div>`
      : (o.ok ? `<div class="chr-l2"><p class="ac-ok">${esc(o.ok)}</p></div>` : '');
    return `<section class="db-card chr" aria-label="${esc(o.aria)}"><div class="chr-l1">
        <div class="chr-v"><span class="chr-kv">${o.v}</span>${o.et ? `<span class="chr-et"><i class="ac-ic ac-${o.et.sig}" aria-hidden="true"></i>${esc(o.et.mot)}</span>` : ''}</div>
        <div class="chr-q">${esc(o.q)}${o.qLu ? `<i class="chr-lu"> · ${esc(o.qLu)}</i>` : ''}${o.q2 ? `<span>${o.q2}</span>` : ''}${o.q3 ? `<span>${esc(o.q3)}</span>` : ''}</div>
        <div class="chr-g">${o.jauge || ''}${o.meta ? `<p class="chr-meta">${o.meta}</p>` : ''}</div>
        ${o.lev ? `<div class="chr-lev">${o.lev}</div>` : ''}</div>${l2}</section>`;
  }
  const chrSansZ = (n, unJour) => !(n > 0) ? '' : (unJour ? 'sans rapport de caisse : chiffre provisoire' : `${n} jour${n > 1 ? 's' : ''} sans rapport de caisse : chiffre provisoire`);
  const CHR_MOTS = { cours: { stop: 'en retard sur l’attendu', prize: 'un peu sous l’attendu', green: 'en avance sur l’attendu' },
    clos: { stop: 'objectif manqué', prize: 'proche de l’objectif', green: 'objectif atteint' } };
  function chrJauge(real, obj, repere, A, titreRep, proj) {
    const base = Math.max(real || 0, obj || 0, proj || 0, 1), pR = Math.min(100, 100 * (real || 0) / base), pP = proj != null ? Math.min(100, 100 * proj / base) : null;
    return `<div class="qb-barre"><i style="width:${pR.toFixed(1)}%;background:${A ? A.c : '#B8B2A8'}"></i>${pP != null && pP > pR ? `<s style="left:${pR.toFixed(1)}%;width:${(pP - pR).toFixed(1)}%"></s>` : ''}${repere != null ? `<b style="left:${Math.min(100, 100 * repere / base).toFixed(1)}%" title="${esc(titreRep)}"></b>` : ''}</div>`;
  }
  function qbResume(m, d, st) {
    const sem = S.vue === 'semaine', se = (d && d.seuils) || {};
    const jours = Array.isArray(m.jours) ? m.jours : [];
    const restants = jours.filter(j => !j.passe && !j.ferme && !j.aujourdhui);
    const sansO = m.objectif == null, enCours = !sansO && m.attendu != null && m.attendu < m.objectif - 0.5;
    const passee = bornes()[1] < AUJ;
    const att = sansO || !m.attendu ? null : 100 * m.realise / m.attendu;
    const proj = sansO || !m.attendu ? null : m.realise / m.attendu * m.objectif;
    const repere = enCours ? m.attendu : m.objectif, A = att == null ? null : atteinte(att);
    const srcO = m.objectifSource === 'budget' ? 'objectif de TF Buddy' : (m.objectifSource === 'theorique' ? 'CA théorique de l’étude' : esc(m.objectifSource || ''));
    const per = sem ? 'semaine' : 'mois';
    const L = [], va = id => `data-ac="${id}"`;
    if (enCours && A && A.sig !== 'green') { L.push({ sig: A.sig, txt: `En retard de ${fE(m.attendu - m.realise)} sur l’attendu`, attr: va('qb-jours') + ' title="les jours face à leur objectif"' }); }
    const seuil = (lib, v, s) => { if (v != null && s != null && v > s) { L.push({ sig: v > s * 1.3 ? 'stop' : 'prize', txt: `${lib} ${fP(v)} · seuil ${fP(s)}`, attr: va('qb-res') + ' title="le résultat, ligne par ligne"' }); } };
    seuil('Coût matière', m.coutMatierePct, se.food);
    { const n = persNiveau(m.labourPct, se); if (n && n !== 'ok') { L.push({ sig: n === 'orange' ? 'prize' : 'stop', txt: `Personnel ${fP(m.labourPct)} · cible ${fP(persPaliers(se).cible)}`, attr: va('qb-res') + ' title="le résultat, ligne par ligne"' }); } }
    seuil('Frais généraux', m.overheadPct, se.overhead);
    if (m.invendus != null && m.invendusPct > 5) { L.push({ sig: 'stop', txt: `Invendus ${fP(m.invendusPct)} des ventes`, attr: va('qb-res') }); }
    if (m.net != null && m.net < 0) { L.push({ sig: 'stop', txt: `Résultat ${fSK(m.net)}`, attr: va('qb-res') }); }
    const H = st && Array.isArray(st.heures) ? st.heures.filter(l => l.ca > 0 && l.moy && l.moy.ca > 0) : [];
    const hs = T => T.map(l => l.h + ' h').join(', '), hT = T => T.map(l => l.h + '–' + (l.h + 1) + ' h').join(', ');
    const hP = H.filter(l => l.moy.res < 0), hB = H.filter(l => l.moy.res >= 0 && 100 * l.moy.res / l.moy.ca < 20);
    if (hP.length) { L.push({ sig: 'stop', txt: `${hs(hP)} : à perte`, attr: va('qb-heures') + ` title="${esc(hT(hP))} : la marge après personnel de l’heure est négative"` }); }
    if (hB.length) { L.push({ sig: 'prize', txt: `${hs(hB)} : marge après personnel sous 20 %`, attr: va('qb-heures') + ` title="${esc(hT(hB))}"` }); }
    const lev = sansO || !enCours ? '' : (m.reste > 0 && restants.length
      ? `<span class="chr-lh">Reste ${fE(m.reste)} en ${restants.length} jour${restants.length > 1 ? 's' : ''}</span><span>soit ${fE(m.reste / restants.length)} par jour pour l’objectif${proj != null ? ' · au rythme actuel : ' + fK(proj) + ' en fin de ' + per : ''}</span>`
      : `<span class="chr-lh">Objectif ${m.reste > 0 ? 'à finir aujourd’hui' : 'déjà atteint'}</span><span>${proj != null ? 'au rythme actuel : ' + fK(proj) + ' en fin de ' + per : ''}</span>`);
    return chrResume({
      aria: 'Résumé ' + (sem ? 'de la semaine' : 'du mois'), v: fE(m.realise),
      et: A ? { sig: A.sig, mot: CHR_MOTS[enCours ? 'cours' : 'clos'][A.sig] } : null,
      q: sem ? 'de chiffre d’affaires du ' + fD(bornes()[0]) + ' au ' + fD(bornes()[1]) : 'de chiffre d’affaires en ' + libPeriode(),
      q2: sansO ? 'pas de budget pour cette période : pas d’objectif' : `${fN(att)} % ${enCours ? 'de l’attendu à ce jour' : 'de l’objectif'} · objectif ${fE(m.objectif)} (${srcO})`,
      q3: chrSansZ(m.joursSansZ, false),
      jauge: sansO ? '' : chrJauge(m.realise, m.objectif, repere, A, enCours ? 'attendu à ce jour' : 'objectif'),
      meta: sansO ? '' : `${enCours ? 'attendu à ce jour ' + fE(m.attendu) : 'objectif ' + fE(m.objectif)} · <span class="${m.realise >= repere ? 'ok' : 'ko'}">${fS(m.realise - repere)}</span>`,
      lev, L: passee ? L.filter(x => !/^En retard/.test(x.txt)) : L, titre: passee ? (sem ? 'Cette semaine-là' : 'Ce mois-là') : 'À corriger',
      ok: passee || !st ? '' : (sem ? 'Rien à corriger cette semaine.' : 'Rien à corriger ce mois-ci.')
    });
  }
  function qbContexte(m, d) {
    const R = (d && d.reseau) || {}, J = Array.isArray(m.jours) ? m.jours : [], nJ = Math.max(1, J.filter(j => j.passe && j.ca).length);
    const res = [R.panier != null ? 'panier ' + fU(R.panier) : '', R.netPct != null ? 'résultat ' + fP(R.netPct) + ' des ventes' : ''].filter(Boolean);
    const L = [m.tickets != null ? fN(m.tickets / nJ) + ' clients par jour ouvert' : '', res.length ? 'réseau : ' + res.join(', ') : ''].filter(Boolean);
    return L.length ? `<p class="qb-note qb-ctx">${L.join(' · ')}</p>` : '';
  }
  function qbJours(m) {
    const J = Array.isArray(m.jours) ? m.jours : [];
    // Une première réponse rapide peut arriver sans le détail des jours : la place est gardée, le graphique suit.
    if (!J.length) { return `<div class="db-card qb-jours-c" id="qb-jours"><div class="ct"><span class="db-lab">Les jours — le CA face à l’objectif</span><span class="db-mini">lecture des jours…</span></div><div class="db-sk" style="height:200px;margin:14px 16px"></div></div>`; }
    const peu = J.length <= 7;
    const mx = Math.max(1, ...J.map(j => Math.max(j.ca || 0, j.objectif || 0))) * 1.1;
    const pj = j => j.objectif ? 100 * (j.ca || 0) / j.objectif : null;
    const jug = J.filter(j => j.passe && !j.aujourdhui && !j.ferme && j.ca != null && j.objectif);
    const fort = jug.length ? jug.reduce((a, b) => pj(b) > pj(a) ? b : a) : null, faible = jug.length ? jug.reduce((a, b) => pj(b) < pj(a) ? b : a) : null;
    const cols = `grid-template-columns:repeat(${J.length},minmax(0,1fr))`;
    const barres = J.map(j => {
      const ob = j.objectif ? `<b style="bottom:${(100 * j.objectif / mx).toFixed(1)}%"></b>` : '';
      if (j.ferme) { return `<div class="c ferme" title="${esc(j.court)} : ${j.nonLu ? 'non lu dans TF Buddy' : 'fermé'}"><span class="v">${j.nonLu ? 'non lu' : 'fermé'}</span></div>`; }
      if (!j.passe && !j.aujourdhui) { return `<div class="c fut" title="${esc(j.court)} : objectif ${fE(j.objectif)}">${j.objectif ? `<i class="obj" style="height:${(100 * j.objectif / mx).toFixed(1)}%"></i>` : ''}</div>`; }
      const p = pj(j), coul = j.aujourdhui ? 'repeating-linear-gradient(135deg,#c9c1b4 0 5px,#e8e1d6 5px 10px)' : (p == null ? '#c9c4bc' : atteinte(p).c);
      return `<div class="c" title="${esc(j.court)} : ${fE(j.ca)}${j.objectif ? ' · ' + fN(p) + ' % de ' + fE(j.objectif) : ''} · ${fN(j.tickets || 0)} clients">${peu ? `<span class="v">${fN(j.ca || 0)}</span>` : ''}<i style="height:${(100 * (j.ca || 0) / mx).toFixed(1)}%;background:${coul}"></i>${ob}</div>`;
    }).join('');
    const libs = J.map(j => `<span>${esc(peu ? j.court : String(+j.date.slice(8, 10)))}${peu ? `<small>${j.ferme ? '' : (j.passe || j.aujourdhui ? fN(j.tickets || 0) + ' clients' + (pj(j) != null && !j.aujourdhui ? ' · ' + fN(pj(j)) + ' %' : ' · en cours') : 'objectif ' + fK(j.objectif))}</small>` : ''}</span>`).join('');
    const mini = fort && faible && fort !== faible ? esc(fort.court) + ' au plus haut (' + fN(pj(fort)) + ' %) · ' + esc(faible.court) + ' au plus bas (' + fN(pj(faible)) + ' %)' : '';
    const leg = legEchelle(ATTEINTE);
    return `<div class="db-card qb-jours-c" id="qb-jours"><div class="ct"><span class="db-lab">Les jours — le CA face à l’objectif</span><span class="db-mini">${mini}</span></div>
      <div class="qb-jours" style="${cols}">${barres}</div><div class="qb-jl" style="${cols}">${libs}</div>
      <div class="qb-leg">${leg}<span><i class="tr"></i>objectif du jour</span>${J.some(j => j.aujourdhui) ? '<span><i class="hach"></i>en cours</span>' : ''}</div></div>`;
  }
  function qbHeures(st, ks) {
    const tete = `<div class="ct"><span class="db-lab">Les heures — une journée type</span>`;
    if (S.err[ks]) { return `<div class="db-card" id="qb-heures">${tete}</div><div class="db-err" style="margin:12px">Heures : ${esc(S.err[ks])}</div></div>`; }
    if (!st) { return `<div class="db-card" id="qb-heures">${tete}</div><div class="db-sk" style="height:110px;margin:14px"></div></div>`; }
    const L = (st.heures || []).filter(l => l.ca > 0 && l.moy.res != null);
    if (!L.length) { return `<div class="db-card" id="qb-heures">${tete}</div><p class="db-note" style="padding:14px 16px">Pas de marge par heure sur cette période.</p></div>`; }
    // La case d'une heure prend le fond teinté de son état, son texte à la couleur de l'état (§7.13, comme une case de
    const teinte = pct => pct == null ? 'background:var(--color-background-secondary);color:var(--ink)' : (pct < 0 ? 'background:var(--stop-soft);color:var(--stop)' : (pct < 20 ? 'background:var(--prize-soft);color:var(--prize-ink)' : 'background:rgba(63, 122, 82, 0.14);color:var(--green)'));
    const best = L.reduce((a, b) => b.moy.res > a.moy.res ? b : a), worst = L.reduce((a, b) => b.moy.res < a.moy.res ? b : a);
    const cols = `grid-template-columns:repeat(${L.length},minmax(0,1fr))`;
    return `<div class="db-card" id="qb-heures">${tete}<span class="db-mini">${best.h}–${best.h + 1} h rapporte le plus (${fS(best.moy.res)} par jour) · ${worst.h}–${worst.h + 1} h ${worst.moy.res < 0 ? 'perd' : 'rapporte le moins'} (${fS(worst.moy.res)})</span></div>
      <div class="qb-h" style="${cols}">${L.map(l => { const pct = l.moy.ca > 0 ? 100 * l.moy.res / l.moy.ca : null;
        return `<div style="${teinte(pct)}" title="${l.h} – ${l.h + 1} h · ventes ${fE(l.moy.ca)} · après personnel ${fS(l.moy.res)} par jour ouvert">${fN(l.moy.ca)} €<small>${fS(l.moy.res).replace(' €', '')}</small></div>`; }).join('')}</div>
      <div class="qb-hl" style="${cols}">${L.map(l => `<span>${l.h} h</span>`).join('')}</div>
      <p class="qb-note">ventes de l’heure en moyenne par jour ouvert · dessous : sa marge après personnel (ventes − matière − personnel) · <span class="ok">vert : 20 % et plus</span>, <span class="wa">or : 0 à 20 %</span>, <span class="ko">rouge : à perte</span></p></div>`;
  }
  const QB_PLUS_CLE = 'dbQbPlus';
  function qbOuverts() { try { const o = JSON.parse(localStorage.getItem(QB_PLUS_CLE) || '{}'); return o && typeof o === 'object' ? o : {}; } catch (e) { return {}; } }
  function qbPlus(m, d, st) {
    const sem = S.vue === 'semaine', O = qbOuverts();
    const L = [
      ['canaux', 'Canaux et commandes', () => splitCarte(m)],
      ['invendus', 'Invendus', () => invCarte(false), m.invendusPieces ? fN(m.invendusPieces) + ' pièces · ' + fE(m.invendus || 0) : ''],
      ['calendrier', sem ? 'Le calendrier de la semaine' : 'Le calendrier du mois', () => periodeCalendrier(m) + (sem ? '' : periodeProfil(m))],
      sem || S.date.slice(0, 7) !== AUJ.slice(0, 7) ? null : ['tendance', 'Le résultat jour par jour', () => rendRentab()],
      ['heures', 'Le détail heure par heure', () => st ? rendHeures(st) : squelette(2)],
    ].filter(Boolean);
    const puces = L.map(([k, t, , n]) => `<button type="button" class="qb-puce${O[k] ? ' on' : ''}" data-qbplus="${k}" aria-expanded="${O[k] ? 'true' : 'false'}">${esc(t)}${n ? `<small>${esc(n)}</small>` : ''}<span>${O[k] ? '▴' : '▾'}</span></button>`).join('');
    const ouvertes = L.filter(([k]) => O[k]).map(([k, t, f]) => `<div class="qb-sec" data-qbsec="${k}"><div class="db-sec">${esc(t)}</div>${f()}</div>`).join('');
    return `<div class="qb-plus">${puces}</div>${ouvertes}${annonce('Le reste de la période', 'Votre place dans le réseau, les tâches et les contrôles, les six leviers, les promotions et les notes. En attendant, le réseau se compare dans Rapports › Réseau.')}`;
  }
  function qbPage(m, d, st, ks) {
    return `${qbResume(m, d, st)}${qbJours(m)}
      <div class="qb-g2"><div class="db-card qb-res" id="qb-res"><div class="ct"><span class="db-lab">Le résultat — du chiffre d’affaires au résultat</span>${m.caHt != null ? `<span class="db-mini">hors TVA · TVA ${fP(m.tvaPart)} retirée ticket par ticket</span>` : ''}</div>${cascade(m, d)}${qbContexte(m, d)}</div>
        <div class="qb-pile">${qbHeures(st, ks)}</div></div>
      <div class="qb-douze">${rendSemaines()}</div>
      ${qbPlus(m, d, st)}`;
  }
  function periodeProfil(m) {
    const jours = Array.isArray(m.jours) ? m.jours : [];
    const passes = jours.filter(j => j.passe && j.ca);
    const pc = (a, b) => b ? 100 * a / b : 0;
    if (!passes.length) { return ''; }
    {
      const NOMJ = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
      const par = {}; passes.forEach(j => { (par[j.jour] = par[j.jour] || []).push(j); });
      const profil = Object.keys(par).map(Number).sort().map(w => { const l = par[w]; return { nom: NOMJ[w], ca: l.reduce((a, j) => a + j.ca, 0) / l.length, o: l.reduce((a, j) => a + (j.objectif || 0), 0) / l.length }; });
      const mx = Math.max(1, ...profil.map(p => Math.max(p.ca, p.o)));
      const pire = profil.filter(p => p.o).sort((a, b) => pc(a.ca, a.o) - pc(b.ca, b.o))[0];
      return `<div class="db-card"><div class="ct"><span class="db-lab">Le profil des jours</span><span class="db-mini">moyenne par jour de la semaine · le trait noir = objectif du jour${pire ? ' · le ' + pire.nom.toLowerCase() + ' est le point faible du mois' : ''}</span></div>
        <div style="padding:10px 16px 12px">${profil.map(p => `<div class="db-prof"><span class="l">${p.nom}</span><span class="b"><i style="width:${Math.round(p.ca / mx * 100)}%;background:${p.o ? atteinte(pc(p.ca, p.o)).c : '#B8B2A8'}"></i>${p.o ? `<em style="left:${Math.round(p.o / mx * 100)}%"></em>` : ''}</span><span class="v">${fE(p.ca)}</span><span class="c" style="color:${!p.o ? 'var(--color-text-muted)' : atteinte(pc(p.ca, p.o)).t}">${p.o ? Math.round(pc(p.ca, p.o)) + ' %' : ''}</span></div>`).join('')}</div><div class="qb-leg">${legEchelle(ATTEINTE)}</div></div>`;
    }
  }
  function periodeCalendrier(m) {
    const sem = S.vue === 'semaine';
    const jours = Array.isArray(m.jours) ? m.jours : [];
    const passes = jours.filter(j => j.passe && j.ca);
    const record = passes.length ? passes.reduce((a, b) => b.ca > a.ca ? b : a) : null;
    const pc = (a, b) => b ? 100 * a / b : 0;
    if (!jours.length) { return ''; }
    {
      const cv = ['ca', 'att', 'cli'].includes(S.calVal) ? S.calVal : 'ca';
      const pan = m.panier || null;
      const objCli = j => j.objectif && pan ? Math.round(j.objectif / pan) : null;
      const fini = j => j.passe && !j.aujourdhui && j.ca != null && !j.ferme;
      const enCours = j => !!j.aujourdhui && j.ca != null;
      const pCa = j => j.objectif ? 100 * (j.ca || 0) / j.objectif : null;
      const pCli = j => objCli(j) ? 100 * (j.tickets || 0) / objCli(j) : null;
      const sg = (v, u) => (v >= 0 ? '+' : '−') + fN(Math.abs(v)) + (u || '');
      const lus = jours.filter(j => fini(j) || enCours(j));
      const totCli = lus.reduce((a, j) => a + (j.tickets || 0), 0), totObjCli = lus.reduce((a, j) => a + (objCli(j) || 0), 0);
      const MODE = {
        ca: { t: sem ? 'Le CA de chaque jour' : 'Le CA de chaque jour du mois', s: 'En grand : le chiffre d’affaires du jour. Couleur et jauge : face à l’objectif CA du jour.', p: pCa,
          v: j => [fN(j.ca), '€'], l: j => j.objectif ? 'objectif ' + fE(j.objectif) + ' · ' + sg(j.ca - j.objectif, ' €') : 'pas d’objectif', f: j => j.objectif ? 'objectif ' + fE(j.objectif) : '', leg: 'le CA face à l’objectif du jour' },
        att: { t: sem ? 'L’atteinte de chaque jour' : 'L’atteinte de chaque jour du mois', s: 'En grand : le CA en % de l’objectif du jour.', p: pCa,
          v: j => j.objectif ? [fN(pCa(j)), '%'] : ['—', ''], l: j => j.objectif ? fE(j.ca) + ' sur ' + fE(j.objectif) : fE(j.ca) + ' · pas d’objectif', f: j => j.objectif ? 'objectif ' + fE(j.objectif) : '', leg: 'l’atteinte de l’objectif du jour' },
        cli: { t: sem ? 'Les clients de chaque jour' : 'Les clients de chaque jour du mois', s: 'En grand : les clients du jour. Couleur et jauge : face à l’objectif clients (objectif CA ÷ panier moyen ' + (pan ? fU(pan) : '—') + (panDe(m).base === 'comptoir' ? ', clients pro compris comme les clients du jour' : '') + ').', p: pCli,
          v: j => [fN(j.tickets), 'clients'], l: j => objCli(j) ? 'objectif ' + fN(objCli(j)) + ' · ' + sg(j.tickets - objCli(j)) : 'pas d’objectif', f: j => objCli(j) ? 'objectif ' + fN(objCli(j)) + ' clients' : '', leg: 'les clients face à l’objectif clients du jour' }
      };
      const X = MODE[cv];
      const jauge = p => `<span class="cal-jg"><i style="width:${Math.max(2, Math.min(100, p / 1.2)).toFixed(1)}%"></i><s></s></span>`;
      let cases = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'].map(n => `<div class="h">${n}</div>`).join('');
      const t0 = new Date(jours[0].date + 'T12:00:00');
      for (let i = 0; i < (t0.getDay() + 6) % 7; i++) { cases += '<div class="d vide"></div>'; }
      jours.forEach(j => {
        const rec = record && j.date === record.date ? ' · record' : '';
        if (j.ferme) { cases += `<div class="d fut"><span class="n">${esc(j.court)}</span><b>${j.nonLu ? 'non lu' : 'fermé'}</b></div>`; return; }
        if (enCours(j)) { const v = X.v(j), p = X.p(j); cases += `<div class="d enc"><span class="n">${esc(j.court)}<em>en cours</em></span><b>${v[0]}<u>${v[1]}</u></b>${p != null ? jauge(p) : ''}<small>${X.l(j)}</small></div>`; return; }
        if (!fini(j)) { cases += `<div class="d fut"><span class="n">${esc(j.court)}</span><b>—</b><small>${X.f(j)}</small></div>`; return; }
        const p = X.p(j), v = X.v(j);
        if (p == null) { cases += `<div class="d nul"><span class="n">${esc(j.court)}${rec}</span><b>${v[0]}<u>${v[1]}</u></b><small>${X.l(j)}</small></div>`; return; }
        const t = atteinte(p);
        cases += `<div class="d clair" style="background:${t.f};--jg:${t.c}" title="${esc(t.m)}"><span class="n">${esc(j.court)}${rec}</span><b>${v[0]}<u>${v[1]}</u></b>${jauge(p)}<small>${X.l(j)}</small></div>`;
      });
      const totA = m.attendu ? 100 * m.realise / m.attendu : null;
      const SEG = [['ca', 'CA', fE(m.realise), m.attendu ? 'sur ' + fE(m.attendu) + ' attendus' : 'pas d’objectif'], ['att', 'Atteinte', totA != null ? fN(totA) + ' %' : '—', 'de l’objectif à date'], ['cli', 'Clients', fN(m.tickets), totObjCli ? 'sur ' + fN(totObjCli) + ' attendus' : '']];
      const leg = legEchelle(ATTEINTE);
      return `<div class="db-card cal-a"><div class="cal-hd"><div class="cal-t">${X.t}<small>${X.s}</small></div>
        <div class="cal-seg" title="ce que montre le calendrier">${SEG.map(o => `<button data-calval="${o[0]}" class="${cv === o[0] ? 'on' : ''}"><span>${o[1]}</span><b>${o[2]}</b><small>${o[3]}</small></button>`).join('')}</div></div>
        <div class="db-cal cal-a-g">${cases}</div>
        <div class="db-perleg"><span class="cal-q">Couleur et jauge = ${X.leg}</span>${leg}<span><i class="cal-tr"></i>le trait : 100 % de l’objectif</span><span>hachuré : la journée en cours, pas encore jugée</span></div></div>`;
    }
  }
  function cleS12() { return (S.vue === 'mois' ? 'm12|' : 's12|') + S.shop + '|' + bornes()[0]; }
  function cheminS12() { return '/ventes/semaines?shop=' + encodeURIComponent(S.shop) + (S.vue === 'mois' ? '&vue=mois' : '') + '&date=' + S.date + '&n=13&articles=1&pro=1'; }
  function rendSemaines() {
    const pm = S.vue === 'mois';
    // Les mots de la carte : la semaine ou le mois.
    const PER = pm
      ? { titre: 'Les douze derniers mois', de: ' du mois', lect: 'Lecture des douze mois…', aucune: 'Aucun mois clos lu pour ce magasin.', ces: 'ces mois',
        n1: 'même mois en N-1 (pointillé)', cours: 'Mois en cours', douze: 'Douze mois', best: 'Meilleur mois', haut: 'Mois le plus haut' }
      : { titre: 'Les douze dernières semaines', de: ' de la semaine', lect: 'Lecture des douze semaines…', aucune: 'Aucune semaine close lue pour ce magasin.', ces: 'ces semaines',
        n1: 'même semaine en N-1 (pointillé)', cours: 'Semaine en cours', douze: 'Douze semaines', best: 'Meilleure semaine', haut: 'Semaine la plus haute' };
    // Le nom d'une période : « S46 », ou « nov. 2025 » (« nov. » sur l'axe, l'année au premier point et en janvier).
    const nom = w => pm ? w.lab + ' ' + w.du.slice(0, 4) : 'S' + w.iso;
    const axe = (w, i) => pm ? w.lab + (i === 0 || w.iso === 1 ? ' ' + w.du.slice(2, 4) : '') : 'S' + w.iso;
    let pCpt = false;
    const cle = cleS12();
    const D = S.aux[cle];
    const S12_MESURES = {
      clients: { nom: 'Clients', titre: 'clients', unite: 'clients' + PER.de,
        v: x => x && x.tickets > 0 ? x.tickets : null, cumul: L => ({ a: L.reduce((t, x) => t + x.tickets, 0), b: 1 }), f: v => fN(v) },
      panier: { nom: 'Panier moyen', titre: 'panier moyen', unite: 'panier moyen' + PER.de,
        v: x => !x ? null : (pCpt ? (x.caComptoir != null && x.ticketsComptoir > 0 ? x.caComptoir / x.ticketsComptoir : null) : (x.tickets > 0 ? x.ca / x.tickets : null)),
        cumul: L => pCpt ? { a: L.reduce((t, x) => t + x.caComptoir, 0), b: L.reduce((t, x) => t + x.ticketsComptoir, 0) } : { a: L.reduce((t, x) => t + x.ca, 0), b: L.reduce((t, x) => t + x.tickets, 0) }, f: v => fU(v) },
      articles: { nom: 'Articles par client', titre: 'articles par client', unite: 'articles par client' + PER.de,
        v: x => x && x.tickets > 0 && x.articles != null ? x.articles / x.tickets : null, cumul: L => ({ a: L.reduce((t, x) => t + x.articles, 0), b: L.reduce((t, x) => t + x.tickets, 0) }), f: v => nf(v, 2) }
    };
    // Le CA net par ETP : le CA hors TVA du mois divisé par les ETP planifiés (1 ETP = 168 h). La mesure ne vaut qu'au
    // mois, l'ETP se comptant au mois, et ne paraît que quand TF Buddy rend les heures du personnel : sans elles il n'y
    // a pas d'ETP à diviser, et on ne déduit pas des heures d'un coût.
    if (pm && D && (D.semaines || []).some(w => w.etp > 0)) {
      S12_MESURES.caEtp = { nom: 'CA net / ETP', titre: 'CA net par ETP', unite: 'CA net par ETP' + PER.de, minimum: D.etpMinimum || null,
        v: x => x && x.caNet != null && x.etp > 0 ? x.caNet / x.etp : null,
        cumul: L => ({ a: L.reduce((t, x) => t + (x.caNet || 0), 0), b: L.reduce((t, x) => t + (x.etp || 0), 0) }), f: v => fK(v) };
    }
    if (!S12_MESURES[S.s12m]) { let m = null; try { m = localStorage.getItem('db.s12m'); } catch (e) { /* navigation privée */ } S.s12m = S12_MESURES[m] ? m : 'clients'; }
    const mk = S.s12m, M = S12_MESURES[mk];
    const bascule = `<span class="db-ong db-ong-p db-ong--seg">${Object.entries(S12_MESURES).map(([k, x]) => `<button type="button" data-s12m="${k}" class="${k === mk ? 'on' : ''}" aria-pressed="${k === mk}">${x.nom}</button>`).join('')}</span>`;
    const carte = (corps, sous) => `<div class="db-card"><div class="ct" style="flex-wrap:wrap;gap:8px"><span class="db-lab">${PER.titre} — ${M.titre}, face au N-1</span>${bascule}${sous ? `<span class="db-mini" style="margin-left:auto">${esc(sous)}</span>` : ''}</div><div style="padding:12px 16px 14px">${corps}</div></div>`;
    if (!D) { return carte(`<div class="db-note">${S.err[cle] ? esc(S.err[cle]) : PER.lect}</div>`); }
    const pc = (a, b) => b ? 100 * a / b : 0;
    // Le signe se lit sur la valeur arrondie : −0,3 % s'écrit « 0 % », pas « −0 % ».
    const sg = v => { const r = Math.round(v); return (r > 0 ? '+' : r < 0 ? '−' : '') + Math.abs(r); };
    const HAUT = '#3f7a52', BAS = '#B0792A';
    const col = v => v >= 3 ? HAUT : (v <= -3 ? BAS : '#8b8177');
    const lues = (D.semaines || []).filter(w => w.source || (w.n1 && w.n1.source));
    const enCours = lues.length && lues[lues.length - 1].enCours ? lues[lues.length - 1] : null;
    const W = lues.filter(w => !w.enCours).slice(-12);
    if (!W.length) { return carte(`<div class="db-note">${PER.aucune}</div>`); }
    const pLu = mk === 'panier' && W.some(w => 'caComptoir' in w);   // une réponse d'avant le 21/10/2026 n'en dit rien
    pCpt = pLu && W.filter(w => w.source).every(w => w.caComptoir != null);
    const n1Motif = pCpt && W.some(w => w.n1 && w.n1.source) && !W.some(w => w.n1 && w.n1.caComptoir != null)
      ? 'N-1 sans ses tickets pro lus : pas de comparaison hors clients pro' : D.n1Motif;
    const unite = M.unite + (pCpt ? ' hors clients pro' : (pLu ? ' (pro compris : tickets pro pas encore lus)' : ''));
    const v = w => w.source ? M.v(w) : null, v1 = w => w.n1 ? M.v(w.n1) : null;
    if (!W.some(w => v(w) != null)) {
      return carte(`<div class="db-note">${mk === 'articles' ? 'TF Buddy ne rend pas les articles vendus pour ce magasin sur ' + PER.ces + '.' : PER.aucune}</div>`);
    }
    const avecN1 = W.some(w => v1(w) != null);
    const vals = [];
    W.forEach(w => { if (v(w) != null) { vals.push(v(w)); } if (v1(w) != null) { vals.push(v1(w)); } });
    if (M.minimum) { vals.push(M.minimum); }
    // L'échelle suit l'étendue des valeurs : un panier qui va de 7,10 € à 7,60 € ne doit pas se lire tout plat.
    const mn = Math.min(...vals), mx = Math.max(...vals), et = mx - mn;
    const lo = mn - Math.max(et * 0.5, mn * 0.02), hi = mx + Math.max(et * 0.18, mx * 0.01) || 1;
    const Wd = 1000, Hh = 190, ml = 30, mr = 30, mt = 26, mb = 30;
    const X = i => (ml + i * (Wd - ml - mr) / Math.max(1, W.length - 1)).toFixed(1);
    const Y = y => (mt + (hi - y) / (hi - lo || 1) * (Hh - mt - mb)).toFixed(1);
    const ft = 'font-family:var(--font-ui)';
    let svg = `<svg viewBox="0 0 ${Wd} ${Hh}" preserveAspectRatio="xMinYMin meet" class="db-s6c">`;
    [1, 2].forEach(k => { const y = Y(lo + (hi - lo) * k / 3); svg += `<line x1="${ml}" x2="${Wd - mr}" y1="${y}" y2="${y}" stroke="rgba(34,34,34,.10)"/>`; });
    // La bande entre les deux courbes, période par période.
    for (let i = 0; i < W.length - 1; i++) {
      const a = v(W[i]), b = v(W[i + 1]), a1 = v1(W[i]), b1 = v1(W[i + 1]);
      if (a == null || b == null || a1 == null || b1 == null) { continue; }
      svg += `<polygon points="${X(i)},${Y(a)} ${X(i + 1)},${Y(b)} ${X(i + 1)},${Y(b1)} ${X(i)},${Y(a1)}" fill="${a + b >= a1 + b1 ? HAUT : BAS}" fill-opacity="0.14"/>`;
    }
    const P = W.map((w, i) => v(w) != null ? X(i) + ',' + Y(v(w)) : null).filter(Boolean);
    const P1 = W.map((w, i) => v1(w) != null ? X(i) + ',' + Y(v1(w)) : null).filter(Boolean);
    if (M.minimum && M.minimum >= lo && M.minimum <= hi) {
      const yMin = Y(M.minimum);
      svg += `<line x1="${ml}" x2="${Wd - mr}" y1="${yMin}" y2="${yMin}" stroke="${HAUT}" stroke-width="1.5"/>`;
    }
    if (P1.length > 1) { svg += `<polyline points="${P1.join(' ')}" fill="none" stroke="#B8B2A8" stroke-width="2" stroke-dasharray="5 4"/>`; }
    if (P.length > 1) { svg += `<polyline points="${P.join(' ')}" fill="none" stroke="#B03048" stroke-width="2.5"/>`; }
    W.forEach((w, i) => {
      const n = v(w), n1 = v1(w), up = n1 == null || n == null || n >= n1;
      if (n1 != null) { svg += `<circle cx="${X(i)}" cy="${Y(n1)}" r="3.5" fill="#fff" stroke="#B8B2A8" stroke-width="2"/><text x="${X(i)}" y="${(+Y(n1) + (up ? 16 : -9)).toFixed(1)}" font-size="10" text-anchor="middle" fill="#7a736a" style="${ft}">${M.f(n1)}</text>`; }
      if (n != null) { svg += `<circle cx="${X(i)}" cy="${Y(n)}" r="4" fill="#B03048"/><text x="${X(i)}" y="${(+Y(n) + (up ? -9 : 16)).toFixed(1)}" font-size="11" text-anchor="middle" fill="#B03048" style="${ft}">${M.f(n)}</text>`; }
      svg += `<text x="${X(i)}" y="${Hh - 8}" font-size="10.5" text-anchor="middle" fill="#5c5852" style="${ft}">${esc(axe(w, i))}</text>`;
    });
    svg += '</svg>';
    const chips = W.map(w => {
      const n = v(w), n1 = v1(w), e = n != null && n1 ? pc(n - n1, n1) : null;
      const dates = pm ? w.du.slice(0, 4) : (w.du.slice(5, 7) === w.au.slice(5, 7) ? w.du.slice(8, 10) : fD(w.du)) + '→' + fD(w.au);
      const titre = (n != null ? M.f(n) + ' · ' + fN(w.tickets) + ' clients · ' + fK(w.ca) : 'pas de vente lue') + (n1 != null ? ' · N-1 : ' + M.f(n1) : ' · pas de N-1');
      return `<div class="ch" title="${esc(titre)}"><span><b>${esc(pm ? w.lab.charAt(0).toUpperCase() + w.lab.slice(1) : 'S' + w.iso)}</b><span>${dates}</span></span>${avecN1 ? `<em class="${e == null ? 'nul' : (e >= 3 ? 'haut' : (e <= -3 ? 'bas' : 'eq'))}">${e == null ? '—' : sg(e) + ' %'}</em>` : `<em class="sans">${n != null ? M.f(n) : '—'}</em>`}</div>`;
    }).join('');
    // Les douze périodes : la mesure cumulée (clients : la somme ; panier et articles : le rapport des sommes), face au
    // N-1 sur les seules périodes qui en ont un.
    const comp = W.filter(w => v(w) != null && v1(w) != null);
    const cN = M.cumul(comp), c1 = M.cumul(comp.map(w => w.n1));
    const gN = cN.b ? cN.a / cN.b : null, g1 = c1.b ? c1.a / c1.b : null;
    const eT = comp.length && g1 ? pc(gN - g1, g1) : null;
    const tous = W.filter(w => v(w) != null), cT = M.cumul(tous), gT = cT.b ? cT.a / cT.b : null;
    const der = W[W.length - 1], prev = W.length > 1 ? W[W.length - 2] : null;
    const meilleure = W.filter(w => v(w) != null).reduce((a, b) => !a || v(b) > v(a) ? b : a, null);
    let tCur;
    if (enCours) {
      const n = v(enCours), n1 = v1(enCours), eC = n != null && n1 ? pc(n - n1, n1) : null;
      const j = enCours.joursServis || 0;
      tCur = tuile(PER.cours, n != null ? M.f(n) : '—',
        (eC != null ? sg(eC) + ' % vs N-1 aux mêmes jours · ' : '') + j + ' jour' + (j > 1 ? 's' : '') + ' servi' + (j > 1 ? 's' : ''), eC == null ? '' : (eC >= 0 ? 'bon' : 'vif'));
    } else {
      const n = v(der), n1 = v1(der), eD = n != null && n1 ? pc(n - n1, n1) : null;
      tCur = tuile(pm ? nom(der) : 'Semaine S' + der.iso, n != null ? M.f(n) : '—', eD != null ? sg(eD) + ' % vs N-1' : (prev && v(prev) && n != null ? sg(pc(n - v(prev), v(prev))) + ' % vs ' + nom(prev) : ''),
        eD == null ? '' : (eD >= 0 ? 'bon' : 'vif'));
    }
    const lib12 = PER.douze;
    const tuiles = [
      eT != null ? tuile(lib12 + ' vs N-1', sg(eT) + ' %', M.f(gN) + ' contre ' + M.f(g1), eT >= 0 ? 'bon' : 'vif')
        : tuile(lib12, gT != null ? M.f(gT) : '—', esc(n1Motif || 'pas de N-1')),
      tCur,
      tuile(mk === 'clients' ? PER.best : PER.haut, meilleure ? M.f(v(meilleure)) : '—', meilleure ? (pm ? nom(meilleure) : 'S' + meilleure.iso + ' · ' + fD(meilleure.du) + ' → ' + fD(meilleure.au)) : '')
    ].join('');
    const corps = `<div class="db-s6"><div>${svg}
        <div class="db-axe" style="padding:4px 0 0;justify-content:flex-start;gap:14px;flex-wrap:wrap"><span><i class="c" style="background:var(--chart-real);border-radius:50%"></i>${esc(unite)}</span>${M.minimum ? `<span><i style="background:${HAUT}"></i>minimum décidé ${esc(fE(M.minimum))} par ETP</span>` : ''}${avecN1 ? `<span><i class="c" style="background:var(--faint);border-radius:50%"></i>${PER.n1}</span><span><i class="c" style="background:${HAUT};opacity:.45"></i>au-dessus du N-1</span><span><i class="c" style="background:${BAS};opacity:.45"></i>en dessous</span>` : `<span>${esc(n1Motif || '')}</span>`}</div>
        <div class="db-s6ch">${chips}</div></div>
      <div class="db-s6t">${tuiles}</div></div>`;
    return carte(corps, nom(W[0]) + ' → ' + nom(der) + ' · ' + (D.source || ''));
  }
  function cleAn12() { return 'an12|' + S.shop + '|' + annee(); }
  function cleAnN1() { return 'anN1|' + S.shop + '|' + annee(); }
  function cheminAnN1() { const Y = annee(), au = Y < +AUJ.slice(0, 4) ? Y + '-12' : AUJ.slice(0, 7);
    return '/dashboard/rapports/efficacite?shop=' + encodeURIComponent(S.shop) + '&du=' + Y + '-01&au=' + au; }
  function cheminAn12() { return '/ventes/semaines?shop=' + encodeURIComponent(S.shop) + '&vue=annee&date=' + annee() + '-12-31&articles=1'; }
  /** The year, month by month, compared with the year before. */
  function anneeFace(D, o) {
    const Y = o.annee;
    const AN_MESURES = {
      clients: { nom: 'Clients', titre: 'clients', unite: 'clients du mois', v: x => x && x.tickets > 0 ? x.tickets : null, f: v => fN(v),
        cumul: L => ({ a: L.reduce((t, x) => t + x.tickets, 0), b: 1 }) },
      panier: { nom: 'Panier moyen', titre: 'panier moyen', unite: 'panier moyen du mois', v: x => x && x.tickets > 0 ? x.ca / x.tickets : null, f: v => fU(v),
        cumul: L => ({ a: L.reduce((t, x) => t + x.ca, 0), b: L.reduce((t, x) => t + x.tickets, 0) }) },
      articles: { nom: 'Articles par client', titre: 'articles par client', unite: 'articles par client du mois',
        v: x => x && x.tickets > 0 && x.articles > 0 ? x.articles / x.tickets : null, f: v => nf(v, 2),
        cumul: L => ({ a: L.reduce((t, x) => t + x.articles, 0), b: L.reduce((t, x) => t + x.tickets, 0) }) }
    };
    const mk = AN_MESURES[o.mesure] ? o.mesure : 'clients', M = AN_MESURES[mk];
    const bascule = `<span class="db-ong db-ong-p db-ong--seg">${Object.entries(AN_MESURES).map(([k, x]) => `<button type="button" data-anm="${k}" class="${k === mk ? 'on' : ''}" aria-pressed="${k === mk}">${x.nom}</button>`).join('')}</span>`;
    const carte = (corps, sous) => `<div class="db-card"><div class="ct" style="flex-wrap:wrap;gap:8px"><span class="db-lab">${Y}, mois par mois — ${M.titre}, face à ${Y - 1}</span>${bascule}${sous ? `<span class="db-mini" style="margin-left:auto">${esc(sous)}</span>` : ''}</div><div style="padding:12px 16px 14px">${corps}</div></div>`;
    if (!D) { return carte(`<div class="db-note">${o.err ? esc(o.err) : 'Lecture des douze mois…'}</div>`); }
    const pc = (a, b) => b ? 100 * a / b : 0;
    // Le signe se lit sur la valeur arrondie : −0,3 % s'écrit « 0 % », pas « −0 % ».
    const sg = v => { const r = Math.round(v); return (r > 0 ? '+' : r < 0 ? '−' : '') + Math.abs(r); };
    const HAUT = '#3f7a52', BAS = '#B0792A';
    const col = v => v >= 3 ? HAUT : (v <= -3 ? BAS : '#8b8177');
    const MO = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    const T = Array.isArray(D.semaines) ? D.semaines.slice(0, 12) : [];
    if (!T.length) { return carte(`<div class="db-note">Aucun mois lu pour ce magasin.</div>`); }
    const jm = i => new Date(Y, i + 1, 0).getDate();
    // Un mois d'ouverture : le premier mois vendu de la série, partiel, sans vente avant lui dans l'année. En janvier, seul
    // un magasin sans aucune vente l'an passé est dit en ouverture (une fermeture d'un magasin installé reste comparée).
    const sansN1 = !T.some(w => w.n1 || w.n1Mois);
    const ouvDe = (get, y, janvier) => { const i = T.findIndex(w => get(w)); return i >= 0 && (i > 0 || janvier) && (get(T[i]).jours || 0) < new Date(y, i + 1, 0).getDate() - 2 ? i : -1; };
    const iOuv = ouvDe(w => w.source ? w : null, Y, sansN1), iOuv1 = ouvDe(w => w.n1Mois || w.n1, Y - 1, false);
    const n1m = w => w.n1Mois || (!w.enCours && !w.futur ? w.n1 : null);
    // Ce qu'on trace : N (le mois en cours prolongé pour les clients), N-1 sur le mois entier ; l'écart sur `n1`, à date.
    const vT = (w, i) => { if (w.futur || !w.source || i === iOuv) { return null; } const v = M.v(w); return v != null && mk === 'clients' && w.enCours && w.joursServis ? v / w.joursServis * jm(i) : v; };
    const v1T = (w, i) => i === iOuv1 ? null : M.v(n1m(w));
    const ecart = (w, i) => { if (w.futur || !w.source || !w.n1 || i === iOuv || i === iOuv1) { return null; } const n = M.v(w), n1 = M.v(w.n1); return n != null && n1 ? pc(n - n1, n1) : null; };
    if (!T.some((w, i) => vT(w, i) != null)) {
      return carte(`<div class="db-note">${mk === 'articles' ? 'TF Buddy ne rend pas les articles vendus pour ce magasin sur ces mois.' : 'Aucun mois lu pour ce magasin.'}</div>`);
    }
    const avecN1 = T.some((w, i) => v1T(w, i) != null);
    const vals = [];
    T.forEach((w, i) => { const a = vT(w, i), b = v1T(w, i); if (a != null) { vals.push(a); } if (b != null) { vals.push(b); } });
    const mn = Math.min(...vals), mx = Math.max(...vals), et = mx - mn;
    const lo = mn - Math.max(et * 0.5, mn * 0.02), hi = mx + Math.max(et * 0.18, mx * 0.01) || 1;
    const Wd = 1000, Hh = 200, ml = 30, mr = 30, mt = 26, mb = 30;
    const X = i => (ml + i * (Wd - ml - mr) / 11).toFixed(1);
    const Yp = y => (mt + (hi - y) / (hi - lo || 1) * (Hh - mt - mb)).toFixed(1);
    const ft = 'font-family:var(--font-ui)';
    const iEc = T.findIndex(w => w.enCours);
    let svg = `<svg viewBox="0 0 ${Wd} ${Hh}" preserveAspectRatio="xMinYMin meet" class="db-s6c">`;
    if (iEc >= 0) { const w = (Wd - ml - mr) / 11; svg += `<rect x="${(+X(iEc) - w / 2).toFixed(1)}" y="${mt - 12}" width="${w.toFixed(1)}" height="${Hh - mb - mt + 12}" fill="#B03048" fill-opacity="0.045" rx="4"/>`; }
    [1, 2].forEach(k => { const y = Yp(lo + (hi - lo) * k / 3); svg += `<line x1="${ml}" x2="${Wd - mr}" y1="${y}" y2="${y}" stroke="rgba(34,34,34,.10)"/>`; });
    // La bande entre les deux courbes, mois par mois (pas vers le mois en cours prolongé).
    for (let i = 0; i < 11; i++) {
      const a = vT(T[i], i), b = vT(T[i + 1], i + 1), a1 = v1T(T[i], i), b1 = v1T(T[i + 1], i + 1);
      if (a == null || b == null || a1 == null || b1 == null || (mk === 'clients' && T[i + 1].enCours)) { continue; }
      svg += `<polygon points="${X(i)},${Yp(a)} ${X(i + 1)},${Yp(b)} ${X(i + 1)},${Yp(b1)} ${X(i)},${Yp(a1)}" fill="${a + b >= a1 + b1 ? HAUT : BAS}" fill-opacity="0.14"/>`;
    }
    const seg = (get, garde) => { const out = []; let cur = []; T.forEach((w, i) => { const v = get(w, i); if (v != null && garde(w)) { cur.push(X(i) + ',' + Yp(v)); } else { if (cur.length) { out.push(cur); } cur = []; } }); if (cur.length) { out.push(cur); } return out; };
    seg(v1T, () => true).forEach(s => { if (s.length > 1) { svg += `<polyline points="${s.join(' ')}" fill="none" stroke="#B8B2A8" stroke-width="2" stroke-dasharray="5 4"/>`; } });
    const projete = mk === 'clients';
    seg(vT, w => !(projete && w.enCours)).forEach(s => { if (s.length > 1) { svg += `<polyline points="${s.join(' ')}" fill="none" stroke="#B03048" stroke-width="2.5"/>`; } });
    if (iEc > 0 && vT(T[iEc], iEc) != null && vT(T[iEc - 1], iEc - 1) != null) {
      svg += `<line x1="${X(iEc - 1)}" y1="${Yp(vT(T[iEc - 1], iEc - 1))}" x2="${X(iEc)}" y2="${Yp(vT(T[iEc], iEc))}" stroke="#B03048" stroke-width="2.2" ${projete ? 'stroke-dasharray="2 4"' : ''} stroke-linecap="round"/>`;
    }
    T.forEach((w, i) => {
      const n = vT(w, i), n1 = v1T(w, i), up = n1 == null || n == null || n >= n1;
      if (n1 != null) { svg += `<circle cx="${X(i)}" cy="${Yp(n1)}" r="3.5" fill="#fff" stroke="#B8B2A8" stroke-width="2"/><text x="${X(i)}" y="${(+Yp(n1) + (up ? 16 : -9)).toFixed(1)}" font-size="10" text-anchor="middle" fill="#7a736a" style="${ft}">${M.f(n1)}</text>`; }
      if (n != null) {
        svg += w.enCours ? `<circle cx="${X(i)}" cy="${Yp(n)}" r="4.4" fill="#fff" stroke="#B03048" stroke-width="2"/>` : `<circle cx="${X(i)}" cy="${Yp(n)}" r="4" fill="#B03048"/>`;
        svg += `<text x="${X(i)}" y="${(+Yp(n) + (up ? -9 : 16)).toFixed(1)}" font-size="11" font-weight="400" text-anchor="middle" fill="#B03048" style="${ft}">${M.f(n)}</text>`;
      }
      svg += `<text x="${X(i)}" y="${Hh - 8}" font-size="10.5" font-weight="400" text-anchor="middle" fill="${w.enCours ? '#B03048' : (w.futur ? '#a8a197' : '#1c1a17')}" style="${ft}">${MO[i]}${w.enCours ? ' · ' + w.joursServis + ' j' : ''}</text>`;
    });
    svg += '</svg>';
    const chips = T.map((w, i) => {
      const e = ecart(w, i), n = w.futur || !w.source ? null : M.v(w), n1 = w.n1 ? M.v(w.n1) : null, nm = M.v(n1m(w));
      const titre = w.futur ? (nm != null ? (Y - 1) + ' : ' + M.f(nm) + ' — le mois à battre' : 'à venir')
        : (n != null ? M.f(n) + ' · ' + fN(w.tickets) + ' clients · ' + fK(w.ca) + (w.enCours ? ' · en ' + w.joursServis + ' j' : '') : 'pas de vente lue')
          + (n1 != null ? ' · ' + (Y - 1) + (w.enCours ? ' aux mêmes jours' : '') + ' : ' + M.f(n1) : ' · pas de N-1')
          + (i === iOuv || i === iOuv1 ? ' · mois d’ouverture, pas d’écart' : '');
      const pas1 = w.futur ? '<em style="background:transparent;color:var(--color-text-muted)">à venir</em>'
        : (i === iOuv || i === iOuv1 ? '<em class="nul">ouv.</em>'
        : (avecN1 ? `<em class="${e == null ? 'nul' : (e >= 3 ? 'haut' : (e <= -3 ? 'bas' : 'eq'))}">${e == null ? '—' : sg(e) + ' %'}</em>` : `<em class="sans">${n != null ? M.f(n) : '—'}</em>`));
      // Sans N-1, la valeur du mois est dans la pastille : elle ne se répète pas sous le nom du mois.
      const sous = w.enCours ? 'en cours' : (w.futur ? (nm != null ? M.f(nm) : '') : (!avecN1 ? '' : (n != null ? M.f(n) : '—')));
      return `<div class="ch" title="${esc(titre)}"><span><b>${MO[i]}</b><span>${sous}</span></span>${pas1}</div>`;
    }).join('');
    // L'année à date : clients, la somme ; panier et articles, le rapport des sommes — sur les mois comparables.
    const comp = T.filter((w, i) => ecart(w, i) != null);
    const cN = M.cumul(comp), c1 = M.cumul(comp.map(w => w.n1));
    const gN = cN.b ? cN.a / cN.b : null, g1 = c1.b ? c1.a / c1.b : null;
    const eT = comp.length && g1 ? pc(gN - g1, g1) : null;
    const lus = T.filter((w, i) => !w.futur && w.source && M.v(w) != null), cT = M.cumul(lus), gT = cT.b ? cT.a / cT.b : null;
    const plage = comp.length ? MO[T.indexOf(comp[0])] + ' → ' + MO[T.indexOf(comp[comp.length - 1])] : '';
    const ec = iEc >= 0 ? T[iEc] : null, clos = T.filter((w, i) => !w.futur && !w.enCours && vT(w, i) != null);
    let tCur;
    if (ec && ec.source) {
      const n = M.v(ec), e = ecart(ec, iEc), j = ec.joursServis || 0;
      tCur = tuile(MO[iEc].replace(/\.$/, '') + ' en cours', n != null ? M.f(n) : '—', (e != null ? sg(e) + ' % vs ' + (Y - 1) + ' aux mêmes jours · ' : '') + j + ' jour' + (j > 1 ? 's' : '') + ' servi' + (j > 1 ? 's' : ''), e == null ? '' : (e >= 0 ? 'bon' : 'vif'));
    } else if (clos.length) {
      const w = clos[clos.length - 1], i = T.indexOf(w), e = ecart(w, i);
      tCur = tuile('Dernier mois · ' + MO[i], M.f(M.v(w)), e != null ? sg(e) + ' % vs ' + (Y - 1) : '', e == null ? '' : (e >= 0 ? 'bon' : 'vif'));
    } else { tCur = tuile('Mois en cours', '—', ''); }
    const meilleur = clos.reduce((a, w) => !a || M.v(w) > M.v(a) ? w : a, null);
    const tuiles = [
      eT != null ? tuile(Y + ' vs ' + (Y - 1), sg(eT) + ' %', M.f(gN) + ' contre ' + M.f(g1) + (plage ? ' · ' + plage : ''), eT >= 0 ? 'bon' : 'vif')
        : tuile(String(Y), gT != null ? M.f(gT) : '—', esc(D.n1Motif || 'pas de N-1')),
      tCur,
      tuile(mk === 'clients' ? 'Meilleur mois' : 'Mois le plus haut', meilleur ? M.f(M.v(meilleur)) : '—', meilleur ? MO[T.indexOf(meilleur)] + ' ' + Y : '')
    ].join('');
    const corps = `<div class="db-s6"><div>${svg}
        <div class="db-axe" style="padding:4px 0 0;justify-content:flex-start;gap:14px;flex-wrap:wrap"><span><i class="c" style="background:var(--chart-real);border-radius:50%"></i>${esc(M.unite)}${projete && ec ? ' (le mois en cours prolongé au rythme de ses jours)' : ''}</span>${avecN1 ? `<span><i class="c" style="background:var(--faint);border-radius:50%"></i>même mois en ${Y - 1} (pointillé, mois entier)</span><span><i class="c" style="background:${HAUT};opacity:.35"></i>au-dessus du N-1</span><span><i class="c" style="background:${BAS};opacity:.35"></i>en dessous</span>` : ''}</div>
        <div class="db-s6ch">${chips}</div></div>
      <div class="db-s6t">${tuiles}</div></div>`;
    return carte(corps, (D.source || '').replace(/ · N-1 = .*$/, '') + ' · écart du mois en cours aux mêmes jours de ' + (Y - 1));
  }
  function rendAnneeMesures() {
    const MES = ['clients', 'panier', 'articles'];
    if (!MES.includes(S.anm)) { let m = null; try { m = localStorage.getItem('db.anm'); } catch (e) { /* navigation privée */ } S.anm = MES.includes(m) ? m : 'clients'; }
    return anneeFace(S.aux[cleAn12()], { annee: annee(), mesure: S.anm, err: S.err[cleAn12()] });
  }
  function rendRentab() {
    if (S.date.slice(0, 7) !== AUJ.slice(0, 7)) { return `<div class="db-note" style="padding:0 0 12px">La heatmap de rentabilité ne se lit que sur le mois en cours (P&amp;L quotidien de TF Buddy).</div>`; }
    const r = S.aux['rentab'];
    const teinte = p => p == null ? 'background:var(--table-head);color:var(--muted-2)'
      : p < 0 ? 'background:var(--stop-soft);color:var(--stop)' : p < 20 ? 'background:var(--prize-soft);color:var(--prize-ink)'
      : 'background:rgba(63, 122, 82, 0.14);color:var(--green)';
    let h = `<div class="db-card"><div class="ct"><span class="db-lab">Rentabilité — le résultat net, jour par jour</span><span class="db-mini">${r && r.du ? 'mois en cours · ' + fD(r.du) + ' → ' + fD(r.au) : ''}</span></div>`;
    if (S.err['rentab']) { h += `<div class="db-note" style="padding-top:10px">Lecture impossible : ${esc(S.err['rentab'])}</div></div>`; return h; }
    if (!r) { h += `<div style="padding:14px 16px"><div class="db-sk"></div></div></div>`; return h; }
    const mg = (r.magasins || []).find(x => String(x.id) === String(S.shop));
    if (!mg || mg.indispo) { h += `<div class="db-note" style="padding-top:10px">${esc((mg && mg.motif) || r.motif || 'pas de résultat net jour par jour pour ce magasin')}</div></div>`; return h; }
    h += `<div style="display:flex;gap:4px;flex-wrap:wrap;padding:12px 16px 6px">${(mg.jours || []).map(j => `<div title="${esc(j.date)}${j.ouvert && j.net != null ? ' — net ' + fE(j.net) + ' · ' + fP(j.netPct) : ''}" style="${teinte(j.ouvert ? j.netPct : null)};border-radius:6px;min-width:44px;padding:5px 4px;text-align:center;font-size:10.5px;line-height:1.25">${+j.date.slice(8, 10)}<br>${j.ouvert ? (j.netPct == null ? '' : Math.round(j.netPct) + ' %') : '·'}</div>`).join('')}</div>
      <div class="qb-leg" style="padding:4px 16px 8px">${legEchelle(PALIERS)}</div>
      <div class="db-note">${mg.total && mg.total.netPct != null ? fP(mg.total.netPct) + ' · ' + fE(mg.total.net) + ' sur le mois · ' : ''}la case : la marge nette du jour, en % des ventes · ${esc(mg.sourceJour || '')}${mg.labourMois != null ? ' · personnel du mois ' + fE(mg.labourMois) + ', frais généraux ' + fE(mg.overheadMois) + ', répartis par jour ouvert' : ''}</div></div>`;
    return h;
  }
  const JOURS_FR = ['D', 'L', 'Ma', 'Me', 'J', 'V', 'S'];
  function friseSemaines() {
    const J = friseJours(), out = [];
    for (let k = 6; k >= 0; k--) { out.push(J.map(d => { const t = new Date(d + 'T12:00:00'); t.setDate(t.getDate() - 7 * k); return iso(t); })); }
    return out;
  }
  function semIso(s) {
    const d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + 3 - (d.getDay() + 6) % 7);
    const j4 = new Date(d.getFullYear(), 0, 4, 12);
    return 1 + Math.round(((d - j4) / 864e5 - 3 + (j4.getDay() + 6) % 7) / 7);
  }
  function finMois(ym) { const f = new Date(+ym.slice(0, 4), +ym.slice(5, 7), 0, 12); const d = iso(f); return d > AUJ ? AUJ : d; }
  function friseJours() { const t = new Date(S.date + 'T12:00:00'), out = []; t.setDate(t.getDate() - (t.getDay() + 6) % 7); for (let i = 0; i < 7; i++) { const d = new Date(t); d.setDate(t.getDate() + i); out.push(iso(d)); } return out; }
  function friseHtml() {
    if (!['ops', 'semaine', 'mois'].includes(S.vue)) { return ''; }
    const fdC = s => { const d = new Date(s + 'T12:00:00'); return d.getDate() + ' ' + MOIS_C[d.getMonth()]; };
    const col = p => p == null ? '#cfc6ba' : atteinte(p).c;
    const fl = n => S.vue === 'ops' || S.vue === 'semaine'
      ? `<button type="button" class="fr-fl" data-frsem="${n}" aria-label="${n < 0 ? 'semaine précédente' : 'semaine suivante'}"${n > 0 && friseJours()[6] >= AUJ ? ' disabled' : ''}>${n < 0 ? '‹' : '›'}</button>`
      : `<button type="button" class="fr-fl" data-pas="${n}" aria-label="${n < 0 ? 'période précédente' : 'période suivante'}">${n < 0 ? '‹' : '›'}</button>`;
    const sk = n => Array.from({ length: n }, () => '<div class="fr-c sk"><span class="db-sk" style="width:60%"></span><span class="db-sk" style="width:80%;height:14px"></span></div>').join('');
    let chips = '', tete = '';
    if (S.vue === 'semaine') {
      const W = friseSemaines(), J = W[W.length - 1], lus = {};
      let attente = false;
      [...new Set(W.flat().map(d => d.slice(0, 7)))].filter(ym => ym <= AUJ.slice(0, 7)).forEach(ym => {
        const P = S.aux['frJ|' + ym]; if (!P) { attente = attente || !S.err['frJ|' + ym]; return; }
        const mg = (P.magasins || []).find(x => String(x.shopId) === String(S.shop));
        ((mg && mg.jours) || []).forEach(j => { lus[j.date] = j; });
      });
      tete = 'semaine du ' + fdC(J[0]) + ' au ' + fdC(J[6]);
      chips = attente && !Object.keys(lus).length ? sk(7) : W.map(w => {
        const vus = w.filter(d => d <= AUJ && lus[d] && lus[d].ca != null), cours = w[0] <= AUJ && AUJ <= w[6], on = w[0] === J[0];
        const lib = 'S' + semIso(w[0]);
        if (!vus.length) { return `<div class="fr-c fut"><span class="n">${lib}</span><b>—</b><small>${esc(fdC(w[0]))} · ${w[0] > AUJ ? 'à venir' : 'pas de vente lue'}</small></div>`; }
        const ca = vus.reduce((t, d) => t + +lus[d].ca, 0), obj = vus.reduce((t, d) => t + (+lus[d].objectif || 0), 0);
        const p = obj ? 100 * ca / obj : null;
        return `<button type="button" class="fr-c${on ? ' on' : ''}" data-fdate="${w[6] > AUJ ? AUJ : w[6]}" title="semaine du ${esc(fdC(w[0]))} au ${esc(fdC(w[6]))}"><span class="n">${lib}${cours ? '<em>en cours</em>' : ''}<i class="dot" style="background:${cours ? '#1d1d1b' : col(p)}"></i></span><b>${fK(ca)}</b><small>${esc(fdC(w[0]))}${p != null ? ' · ' + fP0(p) + ' obj.' : ''}</small></button>`;
      }).join('');
    } else if (S.vue === 'ops') {
      // Les sept jours de la semaine choisie, en Opérationnel.
      const ops = S.vue === 'ops', J = friseJours(), lus = {};
      let attente = false;
      [...new Set(J.map(d => d.slice(0, 7)))].filter(ym => ym <= AUJ.slice(0, 7)).forEach(ym => {
        const P = S.aux['frJ|' + ym]; if (!P) { attente = attente || !S.err['frJ|' + ym]; return; }
        const mg = (P.magasins || []).find(x => String(x.shopId) === String(S.shop));
        ((mg && mg.jours) || []).forEach(j => { lus[j.date] = j; });
      });
      // Le jour regardé prend le chiffre en direct de la page (/exploitation/jour, relu toutes les 2 min) :
      // la période du mois, gardée 5 min par le serveur, retarderait la case d'aujourd'hui.
      const vif = ops ? magasin(S.aux['jourM|' + S.date]) : null, STv = ops ? S.st[cleSt()] : null;
      const caVif = vif && vif.ca != null ? vif.ca : (STv && STv.totaux && STv.totaux.ca != null ? STv.totaux.ca : null);
      if (caVif != null) { lus[S.date] = Object.assign({}, lus[S.date] || {}, { ca: caVif, objectif: vif && vif.objectifJour != null ? vif.objectifJour : (lus[S.date] || {}).objectif }); }
      const totS = J.reduce((t, d) => t + (lus[d] && lus[d].ca != null && d <= AUJ ? +lus[d].ca : 0), 0);
      tete = 'semaine du ' + fdC(J[0]) + ' au ' + fdC(J[6]) + (!ops && totS ? ' · ' + fE(totS) : '');
      chips = attente && !Object.keys(lus).length ? sk(7) : J.map(d => {
        const j = lus[d] || {}, t = new Date(d + 'T12:00:00'), lib = JOURS_FR[t.getDay()] + ' ' + t.getDate(), on = ops && d === S.date;
        if (d > AUJ) { return `<div class="fr-c fut"><span class="n">${lib}</span><b>—</b><small>${j.objectif ? '<i class="eu">obj. </i>' + nf(j.objectif / 1000, 1) + ' k€' : 'à venir'}</small></div>`; }
        if (j.ferme) { return `<div class="fr-c fut"><span class="n">${lib}</span><b>—</b><small>${j.nonLu ? 'non lu' : 'fermé'}</small></div>`; }
        const p = j.objectif && j.ca != null ? 100 * j.ca / j.objectif : null, auj = d === AUJ;
        return `<button type="button" class="fr-c${on ? ' on' : ''}" ${ops ? 'data-fdate' : 'data-fops'}="${d}" title="${esc(fDL(d))}${ops ? '' : ' · ouvrir en Opérationnel'}"><span class="n">${lib}<i class="dot" style="background:${auj ? 'var(--ink)' : col(p)}"></i></span><b>${j.ca != null ? fN(j.ca) + '<i class="eu"> €</i>' : '—'}</b><small>${auj ? 'en cours' : (p != null ? fN(p) + ' %<i class="eu"> obj.</i>' : (j.ca != null ? 'sans objectif' : 'pas de vente lue'))}</small></button>`;
      }).join('');
    } else {
      const Y = annee(), P = S.aux[clePerf()], L = Array.isArray(P) ? P.filter(x => String(x.storeId) === String(S.shop) && +x.annee === Y) : null;
      tete = `<button type="button" class="fr-an" data-fan="-1">‹</button>${Y}<button type="button" class="fr-an" data-fan="1"${Y >= +AUJ.slice(0, 4) ? ' disabled' : ''}>›</button>`;
      chips = !L ? (S.err[clePerf()] ? '' : sk(12)) : Array.from({ length: 12 }, (_, i) => {
        const x = L.find(r => +r.mois === i + 1) || {}, ym = Y + '-' + String(i + 1).padStart(2, '0'), on = S.date.slice(0, 7) === ym, cours = ym === AUJ.slice(0, 7);
        const ca = x.ca != null ? +x.ca : null, bud = x.caBudget != null ? +x.caBudget : null, p = ca != null && bud ? 100 * ca / bud : null;
        if (ym > AUJ.slice(0, 7)) { return `<div class="fr-c fut"><span class="n">${MOIS_C[i]}</span><b>—</b><small>${bud ? 'objectif ' + fK(bud) : 'à venir'}</small></div>`; }
        if (ca == null) { return `<div class="fr-c fut"><span class="n">${MOIS_C[i]}</span><b>—</b><small>pas de vente lue</small></div>`; }
        return `<button type="button" class="fr-c${on ? ' on' : ''}" data-fdate="${finMois(ym)}"><span class="n">${MOIS_C[i]}${cours ? '<em>en cours</em>' : ''}</span><b>${fK(ca)}</b><i class="jg"><em style="width:${Math.min(100, p || 0).toFixed(0)}%;background:${on ? 'var(--color-primary)' : (cours ? '#B8B2A8' : col(p))}"></em></i><small title="${p != null ? fN(p) + ' % de l’objectif du mois' + (cours ? ', mois en cours' : '') : ''}">${p != null ? fN(p) + ' % obj.' : 'sans objectif'}</small></button>`;
      }).join('');
    }
    const annuel = S.vue === 'mois';
    return `<div class="db-frise${S.vue === 'ops' || S.vue === 'semaine' ? ' sept' : ''}${S.vue === 'ops' ? ' fr-ops' : ' fr-chiffres'}"><div class="fr-t">${tete}</div><div class="fr-r">${annuel ? '' : fl(-1)}${chips}${annuel ? '' : fl(1)}</div></div>`;
  }

  /* ── Ma place dans le réseau ─────────────────────────────────────────────────────────────────────────────────── */
  /* La bande de comparaison, en tête de l'Opérationnel. Les chiffres sont ceux que TF Buddy calcule
     (`/panel/shops/{s}/insights`, lus par /dashboard/rapports/reseau) : ma valeur, la moyenne du réseau, le meilleur
     chiffre et mon rang. **Les autres magasins ne sont jamais nommés** — TF Buddy ne les rend pas, et le tableau
     entier reste dans Rapports › Réseau. `insights` compare AU MOIS : la bande dit le mois du jour regardé. */
  const RX_MESURES = ['revenue', 'avg_ticket', 'transactions_count'];
  /* TF Buddy nomme `transactions_count` « Tickets » (c'est le nom de Rapports › Réseau) ; ici le magasin lit
     « Trafic client », le mot de la comparaison entre franchisés (Sam, 31/12/2026). */
  const RX_NOMS = { transactions_count: 'Trafic client' };
  const moisRx = () => S.date.slice(0, 7);
  const cleRx = () => 'rx|' + S.shop + '|' + moisRx();
  const moisRxNom = () => MOIS[+moisRx().slice(5, 7) - 1] + ' ' + moisRx().slice(0, 4);
  /** La même règle que Rapports › Réseau : un montant sous mille euros aux centimes, au-delà en entiers. */
  const rxVal = (v, u, d) => v == null ? '—' : u === 'pct' ? fP(v) : u === 'pts' ? nf(v, 1) + ' pt' : u === 'amount' ? (Math.abs(v) < 1000 ? fU(v) : fK(v)) : nf(v, d || 0);
  const rxSigne = (v, u, d) => v == null ? '—' : (v > 0 ? '+ ' : v < 0 ? '− ' : '') + rxVal(Math.abs(v), u === 'pct' ? 'pts' : u, d);
  const ordRx = n => n + (n === 1 ? 'er' : 'e');

  /** La jauge : la moyenne du réseau au milieu, le meilleur chiffre à droite, mon point entre les deux.
   *  Pour un coût (« plus bas, c'est mieux »), le meilleur est le plus bas : la droite reste le mieux. */
  function rxPos(x) {
    if (x.moi == null || x.moyenne == null) { return null; }
    const sens = x.bas ? -1 : 1, ec = x.leader == null ? 0 : (x.leader - x.moyenne) * sens;
    if (!(ec > 0)) { return 50; }
    return Math.max(2, Math.min(98, 50 + 50 * ((x.moi - x.moyenne) * sens) / ec));
  }

  /** Une tuile : le nom et le rang sur la première ligne, la jauge, puis les chiffres sur UNE ligne
   *  (le mien, la moyenne, l'écart à la moyenne, le meilleur) — Sam, 31/12/2026 : « tout sur une ligne ». */
  function rxTuile(x) {
    const u = x.unite, d = x.dec, p = rxPos(x), nom = RX_NOMS[x.cle] || x.nom;
    if (p === null) { return `<div class="db-bt"><div class="k"><span class="n">${esc(nom)}</span><span class="rg mu">pas de comparaison</span></div>
      <div class="jg"><i class="l"></i></div><div class="v"><b>${rxVal(x.moi, u, d)}</b><small>le réseau n’est pas rendu</small></div></div>`; }
    const premier = x.rang === 1, dernier = x.rang != null && x.sur != null && x.rang === x.sur;
    const ecart = x.ecartNul ? ' <span class="mu">(au niveau de la moyenne)</span>'
      : ` <span class="${x.moinsBien ? 'ko' : 'ok'}">(${rxSigne(x.ecart, u, d)})</span>`;
    const meilleur = x.leader == null ? '' : ' · ' + (premier ? 'vous êtes le meilleur' : 'meilleur ' + rxVal(x.leader, u, d));
    return `<button type="button" class="db-bt" data-rxmesure="${esc(x.cle)}" title="${esc(nom)} — ${esc(x.bas ? 'plus bas, c’est mieux' : 'plus haut, c’est mieux')}">
      <div class="k"><span class="n">${esc(nom)}</span><span class="rg${premier ? ' top' : (dernier ? ' bas' : '')}">${x.rang != null ? ordRx(x.rang) + ' <small>/ ' + (x.sur != null ? x.sur : '—') + '</small>' : '<span class="mu">—</span>'}</span></div>
      <div class="jg"><i class="l"></i><span class="md" style="left:50%"></span><span class="lead"></span><span class="mo${premier ? ' top' : ''}" style="left:${p.toFixed(1)}%"></span></div>
      <div class="v"><b>${rxVal(x.moi, u, d)}</b><small>moyenne ${rxVal(x.moyenne, u, d)}${ecart}${meilleur}</small></div></button>`;
  }

  /** La bande entière ; vide hors de l'Opérationnel, et tant que rien n'est lu (elle ne clignote pas).
   *  `tel` : la même lecture en carte du téléphone, les trois jauges l'une sous l'autre. Pas de légende là-bas :
   *  la ligne de chiffres de chaque jauge dit déjà la moyenne et le meilleur, et l'écran doit rester fin. */
  function benchHtml(tel) {
    if (S.vue !== 'ops') { return ''; }
    const cle = cleRx(), D = S.aux[cle], err = S.err[cle];
    const tout = '<button type="button" class="lien" data-rxtout="1">Le tableau complet ›</button>';
    // La légende ne se montre qu'avec des jauges à lire.
    const enTete = (corps, sous, jauges) => tel
      ? `<div class="db-card op-bloc rx-mob"><div class="ct"><span class="op-h2">Ma place dans le réseau</span><span class="db-mini">${esc(sous)}</span></div>
      ${corps}<div class="rx-pied">${tout}</div></div>`
      : `<div class="db-bench"><div class="db-bt tit"><div class="k">Ma place dans le réseau</div>
      <div class="s">${esc(sous)}</div><div class="leg">${jauges ? '<span><i class="mo"></i>mon magasin</span><span><i class="md"></i>moyenne</span><span><i class="lead"></i>le meilleur</span>' : ''}
      ${tout}</div></div>${corps}</div>`;
    if (err) { return enTete(`<div class="db-bt vide">${esc(err)}<button type="button" class="lien" data-recharger>Relire</button></div>`, moisRxNom(), false); }
    if (!D) { return ''; }
    if (D.insuffisant || !Array.isArray(D.mesures) || !D.mesures.length) {
      return enTete('<div class="db-bt vide">Pas assez de données : TF Buddy compare à partir de trois magasins qui ont leurs chiffres.</div>', moisRxNom(), false);
    }
    const par = {}; D.mesures.forEach(x => { par[x.cle] = x; });
    const M = RX_MESURES.map(k => par[k]).filter(Boolean);
    if (!M.length) { return ''; }
    const sous = `${D.magasins ? D.magasins + ' magasins · ' : ''}${moisRxNom()}${moisRx() === AUJ.slice(0, 7) ? ' · mois en cours' : ''}`;
    return enTete(M.map(rxTuile).join(''), sous, true);
  }
  const stAct = a => a.statut === 'fait' || a.statut === 'faite' || a.statut === 'termine' ? 'ok' : (a.statut === 'en_cours' || a.statut === 'encours' || a.statut === 'lancee' ? 'enc' : '');
  const libAct = a => stAct(a) === 'ok' ? 'fait' : (stAct(a) === 'enc' ? 'en cours' : (/^a_?lancer$/.test(a.statut || '') ? 'à lancer' : (a.statut ? String(a.statut).replace(/_/g, ' ') : 'à faire')));
  const MO3 = ['jan', 'fév', 'mar', 'avr', 'mai', 'juin', 'juil', 'août', 'sep', 'oct', 'nov', 'déc'];
  const colAtt = p => p == null ? '#B9B2A8' : atteinte(p).c;
  const AN_HACH = 'repeating-linear-gradient(135deg,#c9c1b4 0 3px,#e8e1d6 3px 6px)';
  function anQ() { return S.anQ || trimestre(); }
  function anCellules() { const P = S.aux[clePerf()]; return Array.isArray(P) ? P.filter(c => String(c.storeId) === String(S.shop)) : null; }
  const anCel = (cells, an, m) => (cells || []).find(c => +c.annee === an && +c.mois === m) || null;
  const anBud = c => c ? (+c.caBudget || +c.caTheorique || 0) : 0;
  const anFutur = (an, m) => an > +AUJ.slice(0, 4) || (an === +AUJ.slice(0, 4) && m > +AUJ.slice(5, 7));
  const anEnCours = (an, m) => an === +AUJ.slice(0, 4) && m === +AUJ.slice(5, 7);
  const anTag = t => t.enCours ? '<span class="db-tg enc">en cours</span>' : (t.clos ? '<span class="db-tg">clos</span>' : '<span class="db-tg fut">à venir</span>');
  function anResume(plan, Y) {
    const A = plan.annee || {}, src = A.objectifSource === 'rampe' ? 'rampe de l’étude, à engager' : 'objectifs de TF Buddy';
    const cours = Y === +AUJ.slice(0, 4), passee = Y < +AUJ.slice(0, 4);
    const enCours = cours && A.attendu != null && A.objectif != null && A.attendu < A.objectif - 0.5;
    const att = A.attendu ? 100 * (A.realise || 0) / A.attendu : null, At = att == null ? null : atteinte(att);
    const T = Array.isArray(plan.trimestres) ? plan.trimestres : [], L = [];
    const tAtt = t => t.attendu ? 100 * (t.realise || 0) / t.attendu : null;
    const ligneT = (t, X) => ({ sig: X.sig, txt: `T${t.t} : ${fP0(tAtt(t))} de l’attendu${t.ecart != null ? ', ' + fSK(t.ecart) : ''}`, attr: `data-ac="an-det" data-acg="anq:${t.t}" title="ouvrir le trimestre"` });
    if (cours) {
      T.filter(t => t.enCours && tAtt(t) != null).forEach(t => { const X = atteinte(tAtt(t)); if (X.sig !== 'green') { L.push(ligneT(t, X)); } });
    } else if (passee) {
      T.filter(t => !t.futur && tAtt(t) != null).forEach(t => { const X = atteinte(tAtt(t)); if (X.sig === 'stop') { L.push(ligneT(t, X)); } });
    }
    return chrResume({
      aria: 'Résumé de l’année ' + Y, v: fK(A.realise),
      et: At ? { sig: At.sig, mot: CHR_MOTS[enCours ? 'cours' : 'clos'][At.sig] } : null,
      q: 'de chiffre d’affaires en ' + Y,
      q2: A.objectif ? `${fP0(100 * (A.realise || 0) / A.objectif)} de l’objectif de ${fK(A.objectif)} · ${src}` : 'pas d’objectif pour cette année',
      jauge: A.objectif ? chrJauge(A.realise, A.objectif, enCours ? A.attendu : A.objectif, At, enCours ? 'attendu à ce jour' : 'objectif', enCours ? A.projection : null) : '',
      meta: A.objectif ? `${enCours ? 'attendu à ce jour ' + fK(A.attendu) : 'objectif ' + fK(A.objectif)}${A.ecart != null ? ` · <span class="${A.ecart >= 0 ? 'ok' : 'ko'}">${fSK(A.ecart)}</span>` : ''}${enCours && A.partEcoulee != null ? ' · ' + fP0(A.partEcoulee) + ' de l’année écoulée' : ''}` : '',
      lev: enCours && A.projection != null ? `<span class="chr-lh">Au rythme actuel : ${fK(A.projection)} en fin d’année</span><span>${fSK(A.projection - A.objectif)} sur l’objectif · la projection, hachurée sur la jauge</span>` : '',
      L, titre: passee ? 'Cette année-là' : 'À corriger', ok: cours ? 'Rien à corriger cette année.' : ''
    });
  }
  function anTrimestres(plan, Y, cells) {
    const T = Array.isArray(plan.trimestres) ? plan.trimestres : [];
    if (!T.length) { return ''; }
    const q0 = anQ();
    return `<div class="db-an-q">${T.map(t => {
      const att = t.attendu ? 100 * (t.realise || 0) / t.attendu : null, on = +t.t === q0;
      const ms = t.mois.map(m => { const c = anCel(cells, Y, m); return { m, b: anBud(c), ca: c && c.ca ? +c.ca : 0 }; });
      const mx = Math.max(...ms.map(x => Math.max(x.b, x.ca)), 1);
      return `<button type="button" class="db-an-qc${on ? ' on' : ''}" data-anq="${t.t}" aria-pressed="${on}">
        <span class="hd"><span class="t">T${t.t}</span>${anTag(t)}${att != null && !t.futur ? `<span class="an-att" style="background:${atteinte(att).f};color:${atteinte(att).t}" title="réalisé face à l’attendu à ce jour">${fP0(att)} · ${atteinte(att).m}</span>` : ''}</span>
        <span class="v">${t.futur ? '—' : fK(t.realise)}<small> / ${fK(t.objectif)}</small></span>
        <span class="mi">${ms.map(x => `<span><span class="bb"><i class="b" style="height:${(44 * x.b / mx).toFixed(0)}px"></i>${anFutur(Y, x.m) ? '' : `<i style="height:${(44 * x.ca / mx).toFixed(0)}px;background:${anEnCours(Y, x.m) ? AN_HACH : colAtt(x.b ? 100 * x.ca / x.b : null)}"></i>`}</span>${MO3[x.m - 1]}</span>`).join('')}</span>
        <span class="s">${t.ecart == null ? (t.futur ? 'trimestre à venir' : '') : `<span style="color:${t.ecart >= 0 ? 'var(--green)' : 'var(--stop)'}">${fSK(t.ecart)}</span> sur l’attendu`}${t.netPct != null && !t.futur ? ' · marge nette ' + fP0(t.netPct) : ''}</span>
      </button>`; }).join('')}</div>`;
  }
  function anDetail(plan, Y, cells) {
    const T = Array.isArray(plan.trimestres) ? plan.trimestres : [];
    const t = T.find(x => +x.t === anQ()) || T.find(x => x.enCours) || T[0];
    if (!t) { return ''; }
    const M = t.mois.map(m => anCel(cells, Y, m) || { mois: m });
    const mx = Math.max(...M.map(x => Math.max(anBud(x), +x.ca || 0)), 1);
    const mois = cells == null ? squelette(1) : `<div class="db-mo">${M.map(x => { const bud = anBud(x), ca = +x.ca || 0, pct = bud ? 100 * ca / bud : null, enc = anEnCours(Y, +x.mois), fut = anFutur(Y, +x.mois);
      return `<div><div class="bars"><i class="b" style="height:${(140 * bud / mx).toFixed(0)}px" title="budget ${fE(bud)}"></i>${fut ? '' : `<i class="r" style="height:${(140 * ca / mx).toFixed(0)}px;background:${enc ? AN_HACH : colAtt(pct)}" title="réalisé ${fE(ca)}${pct != null && !enc ? ' · ' + atteinte(pct).m : ''}"></i>`}</div><div class="n">${MO3[x.mois - 1]} · ${fut || x.ca == null ? '—' : fK(ca)}</div><div class="d">budget ${fK(bud)}${pct != null && !fut && x.ca != null ? ' · ' + fP0(pct) : ''}${enc ? ' · en cours' : ''}${x.tickets ? ' · ' + fN(x.tickets) + ' clients' : ''}</div></div>`; }).join('')}</div>`;
    const cli = t.clients == null ? '—' : (t.clients > 0 ? fN(t.clients) : 'aucun');
    const cliS = (t.clients != null && t.clients < 0 ? fN(-t.clients) + ' clients d’avance · ' : '') + (t.panier ? 'au panier moyen ' + fU(t.panier) : '');
    return `<div class="db-card db-an-det" id="an-det"><div class="ct"><span class="db-lab">Le trimestre ${esc(t.label || 'T' + t.t + ' ' + Y)} — ${t.enCours ? 'en cours' : (t.clos ? 'clos' : 'à venir')}</span><span class="db-mini">${t.mois.map(m => MO3[m - 1]).join(' · ')} · objectifs de TF Buddy, attendu au rythme des budgets mensuels</span></div>
      <div class="g">
        ${mois}
        <dl class="kv">
          <div><dt>Attendu à ce jour</dt><dd>${fK(t.attendu)}<small>${t.ecartPct != null ? 'écart ' + fP(t.ecartPct) + ' · ' : ''}${t.moisRealises || 0} mois lu(s)</small></dd></div>
          <div><dt>Clients manquants</dt><dd>${cli}${cliS ? `<small>${cliS}</small>` : ''}</dd></div>
          ${t.food != null || t.labour != null ? `<div><dt>Coûts</dt><dd>${t.food != null ? 'food ' + fP(t.food) : ''}<small>${t.labour != null ? 'labour ' + fP(t.labour) : ''}</small></dd></div>` : ''}
        </dl>
        <div class="an">${annonce('Annotations et actions', 'Les notes du consultant, les actions du trimestre et leur suivi.')}</div>
      </div></div>`;
  }
  function anBande(Y, cells) {
    const tete = l => `<div class="db-card"><div class="ct"><span class="db-lab">Les 12 mois · ${Y} face à ${Y - 1}</span><span class="db-mini">${l}</span></div>`;
    if (cells == null) { return tete('') + `<div style="padding:12px 16px">${squelette(1)}</div></div>`; }
    const aN1 = cells.some(c => +c.annee === Y - 1 && c.ca);
    const m1 = cells.filter(c => +c.annee === Y && c.ca).map(c => +c.mois).sort((a, b) => a - b)[0];
    const mx = Math.max(...cells.filter(c => +c.annee >= Y - 1).map(c => Math.max(+c.ca || 0, anBud(c))), 1);
    const q0 = anQ();
    const leg = `barre : CA ${Y}, couleur = atteinte du budget · ${aN1 ? 'trait gris : ' + (Y - 1) + ', même mois' : 'pas de ' + (Y - 1) + (m1 ? ' : premier mois vendu en ' + MO3[m1 - 1] + ' ' + Y : '')}`;
    return tete(leg) + `<div class="db-an-12">${[1, 2, 3, 4].map(q => `<div class="tq${q === q0 ? ' on' : ''}"><span class="db-lab">T${q}</span><div class="ms">${[0, 1, 2].map(k => {
      const m = (q - 1) * 3 + k + 1, c = anCel(cells, Y, m), p = anCel(cells, Y - 1, m), b = anBud(c), fut = anFutur(Y, m), enc = anEnCours(Y, m);
      const lu = !fut && c && c.ca != null, ca = lu ? +c.ca : 0, pct = lu && b ? 100 * ca / b : null, pca = p && p.ca ? +p.ca : null;
      const evo = pca && lu && !enc ? `${ca >= pca ? '+' : '−'} ${nf(Math.abs(Math.round(100 * (ca / pca - 1))), 0)} % sur ${Y - 1}` : (pca && enc ? 'mois en cours' : '');
      const tit = MOIS[m - 1] + ' ' + Y + (lu ? ' · CA ' + fE(ca) : '') + (b ? ' · budget ' + fE(b) : '') + (pct != null ? ' · ' + fP(pct) : '') + (lu && c.tickets ? ' · ' + fN(c.tickets) + ' clients' : '') + (pca ? ' · ' + (Y - 1) + ' : ' + fE(pca) : '');
      return `<div class="m" title="${esc(tit)}"><div class="bb">${pca ? `<u style="bottom:${(100 * pca / mx).toFixed(1)}%"></u>` : ''}${lu ? `<i style="height:${(100 * ca / mx).toFixed(1)}%;background:${enc ? AN_HACH : colAtt(pct)}"></i>` : ''}</div>
        <div class="n">${MO3[m - 1]}</div><div class="d">${fut ? '' : (lu ? fK(ca) : '—')}</div><div class="d">${pct == null ? '' : `<span style="color:${enc ? 'var(--muted-2)' : atteinte(pct).t}">${fP0(pct)}</span>`}</div><div class="d">${evo}</div></div>`; }).join('')}</div></div>`).join('')}</div>
      <div class="qb-leg">${legEchelle(ATTEINTE)}<span><i class="hach"></i>mois en cours, pas encore jugé</span></div></div>`;
  }
  function anN1(Y) {
    const k = cleAnN1(), d = S.aux[k], err = S.err[k];
    const tete = sous => `<div class="db-card an-n1"><div class="ct"><span class="db-lab">${Y} face à ${Y - 1} · au rapport de caisse</span><span class="db-mini">${sous}</span></div>`;
    if (err) { return tete('') + `<div class="db-note" style="padding-top:10px">Lecture impossible : ${esc(err)}</div></div>`; }
    if (!d) { return tete('') + `<div style="padding:12px 16px">${squelette(1)}</div></div>`; }
    if (!d.ok) { return tete('') + `<div class="db-note" style="padding-top:10px">${esc(d.error || 'TF Buddy n’a pas rendu les mois.')}</div></div>`; }
    const sg = (S.aux.meta && S.aux.meta.seuils) || {}, seuil = (c, def) => sg[c] != null && isFinite(+sg[c]) ? +sg[c] : def;
    const sF = seuil('food', 40), sL = seuil('labour', 17), sO = seuil('overhead', 13.5);
    const fSP = n => n == null ? '—' : (n >= 0 ? '+' : '−') + nf(Math.abs(n), 1) + ' %';
    const L = (d.mois || []).filter(x => !x.vide && x.ca > 0);
    if (!L.length) { return tete('') + `<div class="db-note" style="padding-top:10px">Aucune vente lue pour ${Y}.</div></div>`; }
    const C = L.filter(x => x.n1Pct != null && !x.enCours);
    const som = (T, f) => T.reduce((t, x) => t + (+f(x) || 0), 0);
    const ca = som(C, x => x.ca), ca1 = som(C, x => x.n1), tk = som(C, x => x.tickets), tk1 = som(C, x => x.n1Tickets);
    const tk1Lu = C.length && C.every(x => x.n1Tickets != null);
    const enc = L.find(x => x.enCours), nom = m => MOIS[+m.slice(5, 7) - 1];
    const borne = C.length ? (C.length === 1 ? nom(C[0].mois) : nom(C[0].mois) + ' → ' + nom(C[C.length - 1].mois)) : '';
    const col = (v, s) => v == null ? 'mu' : (v > s ? 'ko' : '');
    const kp = C.length ? `<div class="an-n1-k">
        <div><span>CA ${Y}</span><b>${fU(ca)}</b><small>${Y - 1} : ${fU(ca1)}</small></div>
        <div><span>Évolution</span><b class="${ca >= ca1 ? 'ok' : 'ko'}">${fSP(100 * (ca / ca1 - 1))}</b><small>${fSK(ca - ca1)}</small></div>
        <div><span>Tickets</span><b>${fN(tk)}</b><small>${tk1Lu ? Y - 1 + ' : ' + fN(tk1) + ' · ' + fSP(100 * (tk / tk1 - 1)) : ''}</small></div>
        <div><span>Panier moyen</span><b>${tk ? fU(ca / tk) : '—'}</b><small>${tk1Lu && tk1 ? Y - 1 + ' : ' + fU(ca1 / tk1) : ''}</small></div></div>`
      : `<div class="db-note" style="padding-top:10px">${d.n1Ventes ? 'Aucun mois clos à comparer.' : 'Pas de ventes en ' + (Y - 1) + ' : rien à comparer.'}</div>`;
    const lig = x => { const ht = x.ca - (+x.tva || 0), cours = !!x.enCours;
      const pers = x.personnelMontant != null && ht > 0 ? 100 * x.personnelMontant / ht : null, frais = x.fraisMontant != null && ht > 0 ? 100 * x.fraisMontant / ht : null;
      const ec = Array.isArray(x.matiereEcartes) ? x.matiereEcartes : [];
      const mat = x.matiere == null ? '<span class="mu">non lue</span>' : `<span class="${col(x.matiere, sF)}">${fP(x.matiere)}</span>${x.matiereSource === 'cockpit' && x.matiereCouvert != null && x.matiereCouvert < 100 ? `<span class="sub">sur ${fP0(x.matiereCouvert)} du CA</span>` : ''}`
        + (ec.length ? `<span class="sub" title="Coût de recette de plus du double du prix hors TVA, écarté du calcul : ${esc(ec.join(' · '))}">${ec.length} recette${ec.length > 1 ? 's' : ''} à vérifier</span>` : '');
      const per = x.pertes == null ? '<span class="mu">—</span>' : (x.pertesRien ? '<span class="mu">rien déclaré</span>' : fP(x.pertes));
      return `<tr class="${cours ? 'enc' : ''}"><td>${MO3[+x.mois.slice(5, 7) - 1]}${cours ? '<span class="sub">en cours</span>' : ''}</td>
        <td><b>${fU(x.ca)}</b>${x.corrections ? `<span class="sub">${x.corrections > 0 ? '+' : '−'}${fU(Math.abs(x.corrections))} corrigés ensuite</span>` : ''}</td>
        <td class="mu">${x.n1 == null ? '—' : fU(x.n1)}</td>
        <td class="${cours || x.n1Pct == null ? 'mu' : (x.n1Pct >= 0 ? 'ok' : 'ko')}">${cours ? '—' : fSP(x.n1Pct)}</td>
        <td>${fN(x.tickets)}</td><td>${x.tickets ? fU(x.ca / x.tickets) : '—'}</td><td>${x.b2b ? fE(x.b2b) : '<span class="mu">—</span>'}</td>
        <td class="${cours ? 'mu' : col(pers, sL)}">${fP(pers)}</td>
        <td class="${cours ? 'mu' : col(frais, sO)}">${fP(frais)}${x.fraisMontant != null ? `<span class="sub">${fE(x.fraisMontant)}</span>` : ''}</td>
        <td>${mat}</td><td>${per}</td></tr>`; };
    const tot = C.length ? `<tr class="tot"><td>${C.length > 1 ? MO3[+C[0].mois.slice(5, 7) - 1] + ' → ' + MO3[+C[C.length - 1].mois.slice(5, 7) - 1] : MO3[+C[0].mois.slice(5, 7) - 1]}</td><td><b>${fU(ca)}</b></td><td class="mu">${fU(ca1)}</td>
        <td class="${ca >= ca1 ? 'ok' : 'ko'}">${fSP(100 * (ca / ca1 - 1))}</td><td>${fN(tk)}</td><td>${tk ? fU(ca / tk) : '—'}</td><td></td><td></td><td></td><td></td><td></td></tr>` : '';
    return tete(C.length ? 'à date égale · ' + borne : 'mois par mois') + kp
      + (enc && C.length ? `<div class="db-note">${nom(enc.mois)} est en cours : ni dans le total ni dans l’évolution.</div>` : '')
      + `<div class="an-n1-w"><table class="db-t an-mois an-n1-t"><thead><tr><th>Mois</th><th>CA ${Y}</th><th>CA ${Y - 1}</th><th>Δ ${Y - 1}</th><th>Tickets</th><th>Panier</th><th>dont B2B</th>
        <th title="le coût du personnel de TF Buddy, sur le CA hors TVA · seuil du réseau ${fPc(sL)}">Personnel / HT</th><th title="les frais du magasin dans TF Buddy, sur le CA hors TVA · seuil du réseau ${fPc(sO)}">Frais / HT</th>
        <th title="le coût matière sur le CA hors TVA · seuil du réseau ${fPc(sF)}">Matière</th><th title="les pertes déclarées, sur le CA">Pertes</th></tr></thead>
        <tbody>${L.map(lig).join('')}${tot}</tbody></table></div>
      <div class="db-note">Le CA est le rapport de caisse (Z) de TF Buddy, avant les corrections. Personnel et frais : les montants de TF Buddy, rapportés au CA hors TVA ; en bordeaux au-dessus du seuil du réseau. Une matière « sur N % du CA » ne compte que les ventes dont la recette a un coût ; une recette qui coûte plus du double de son prix hors TVA en est écartée, « à vérifier » dans TF Buddy (le survol les nomme).</div></div>`;
  }
  function anRampe(plan, Y) {
    const R = (plan.rampe && plan.rampe.annees) || [], A = plan.annee || {};
    if (!R.length) { return ''; }
    const mx = Math.max(...R.map(a => a.ca || 0), 1), engs = plan.engagements || {};
    return `<div class="db-card"><div class="ct"><span class="db-lab">La rampe à 5 ans</span><span class="db-mini">${plan.rampe.potentiel ? 'potentiel à maturité ' + fK(plan.rampe.potentiel) + ' · année ' + plan.rampe.anneeExploitation + ' d’exploitation en ' + Y : 'sans étude de marché'}</span></div>
      <div class="db-jours" style="grid-template-columns:repeat(${R.length},1fr);height:190px">${R.map(a => { const en = engs[String(a.an)]; const cur = a.an === Y;
        return `<div><em>${fK(a.ca)}${en && en.objectif ? '<br><span class="mu" style="font-weight:400">engagé ' + fK(en.objectif) + '</span>' : ''}</em><div class="bb"><i class="${cur ? '' : 'ferme'}" style="height:${(100 * (a.ca || 0) / mx).toFixed(1)}%;${cur ? '' : 'background:#e5d9cc'}"></i>${cur && A.realise ? `<b style="bottom:${(100 * A.realise / mx).toFixed(1)}%;background:var(--prize)"></b>` : ''}</div><span>${a.an} · ${a.maturite ? 'maturité' : 'année ' + a.anneeExploitation + ' · ' + a.coef + ' %'}</span></div>`; }).join('')}</div>
      <div class="db-note">Barres : la rampe de l’étude (potentiel × montée en régime) ; trait orange sur ${Y} : le réalisé à ce jour.</div></div>`;
  }
  function anTableMois(cells, Y) {
    const an = cells.filter(c => +c.annee === Y && c.ca).sort((a, b) => a.mois - b.mois);
    if (!an.length) { return ''; }
    return `<div class="db-card"><div class="ct"><span class="db-lab">${Y}, mois par mois</span></div>
      <table class="db-t an-mois"><thead><tr><th>Mois</th><th>CA</th><th>Budget</th><th title="${esc(ATTEINTE.map(x => x.l).join(' · '))}">Atteinte</th><th>Clients</th><th title="${esc(PAN_TH)}">Panier</th><th>Matière</th><th>Personnel</th><th>Frais généraux</th><th title="${esc(PALIERS.map(x => x.l).join(' · '))}">Marge nette</th></tr></thead><tbody>
      ${an.map(c => { const bud = c.caBudget || c.caTheorique; const pct = bud ? 100 * c.ca / bud : null;
        return `<tr><td>${MO3[c.mois - 1]} ${Y}</td><td>${fK(c.ca)}</td><td class="mu">${fK(bud)}</td><td class="${pct == null || anEnCours(Y, +c.mois) ? 'mu' : (pct >= 100 ? 'ok' : (pct >= 90 ? 'wa' : 'ko'))}">${fP(pct)}${anEnCours(Y, +c.mois) ? '<span class="sub">en cours</span>' : ''}</td><td>${fN(c.tickets)}</td>${panTd(panDe({ panierBase: c.panierBase, panierRetenu: c.panierRetenu, panier: c.panierMoyen }))}<td>${fP(c.foodCostPct)}</td><td>${c.coutsManque ? '<span class="mu" title="le P&L mensuel de TF Buddy ne répond pas pour ce mois">…</span>' : fP(c.labourCostPct)}${c.sansPlanning ? ` <b class="ko" title="${c.sansPlanning} jour${c.sansPlanning > 1 ? 's' : ''} vendu${c.sansPlanning > 1 ? 's' : ''} sans planning dans TF Buddy : le personnel du mois est incomplet">!</b>` : ''}</td><td>${c.coutsManque ? '<span class="mu">…</span>' : fP(c.overheadPct)}</td><td class="${c.margePct == null ? 'mu' : (c.margePct >= 0.2 ? 'ok' : (c.margePct >= 0 ? 'wa' : 'ko'))}">${c.margePct == null ? '—' : fP(100 * c.margePct)}${c.margeNette != null ? ' <span class="mu">· ' + fK(c.margeNette) + '</span>' : ''}</td></tr>`; }).join('')}</tbody></table></div>`;
  }
  const anPli = (k, titre, sous, corps) => `<details class="db-an-pli" data-anpli="${k}"${S.anPli[k] ? ' open' : ''}><summary><span>${titre}</span><small>${sous}</small></summary><div class="in">${corps}</div></details>`;
  function rendAnnee() {
    const Y = annee(), kP = 'plan|' + S.shop + '|' + Y;
    const plan = S.aux[kP], cells = anCellules();
    let h = '';
    if (S.err[clePerf()]) { h += `<div class="db-err">Mois : ${esc(S.err[clePerf()])}</div>`; }
    if (S.err[kP]) { h += `<div class="db-err">Objectif : ${esc(S.err[kP])}</div>`; }
    h += `<p class="db-sous">L’année ${Y} · l’objectif, les quatre trimestres, les douze mois — un clic sur un trimestre l’ouvre</p>`;
    if (!plan && !S.err[kP]) { h += squelette(3); }
    else if (plan && plan.annee) { h += anResume(plan, Y) + anTrimestres(plan, Y, cells) + anDetail(plan, Y, cells); }
    else if (plan) { h += `<div class="db-alerte">${esc(plan.error || 'Pas de plan pour ce magasin.')}</div>`; }
    if (cells || !S.err[clePerf()]) { h += anBande(Y, cells); }
    h += anN1(Y);
    h += `<div class="db-sec">Le trafic — ${Y} face à ${Y - 1}<small>clients, panier moyen, articles par client, mois par mois</small></div>`;
    h += rendAnneeMesures();
    const tab = cells ? anTableMois(cells, Y) : '';
    if (tab) { h += anPli('mois', 'Le détail des mois', 'CA, budget, clients, panier, matière, personnel, frais généraux, marge nette', tab); }
    const rampe = plan && plan.annee ? anRampe(plan, Y) : '';
    if (rampe) { h += anPli('rampe', 'Le long terme', 'la rampe à 5 ans de l’étude de marché, et les engagements', rampe); }
    return h;
  }
  function rendHeures(st) {
    const L = st.heures || [];
    if (!L.length) { return `<div class="db-alerte">Aucune heure vendue sur cette période${st.joursServis && st.joursServis.length === 0 ? ' — TF Buddy n’a pas répondu' : ''}.</div>`; }
    const moy = S.mode === 'moy' && S.vue !== 'jour';
    const val = (l, k) => moy ? l.moy[k] : l[k];
    const nJ = Math.max(1, st.nJoursOuverts || 1);
    const tot = st.totaux || {};
    if (S.heure === null || !L.some(l => l.h === S.heure)) { S.heure = st.meilleure ? st.meilleure.h : L[0].h; }
    const sel = L.find(l => l.h === S.heure) || L[0];
    const LH = Array.isArray(st.heures) ? st.heures.filter(x => x.ca > 0) : [];
    const hCli = LH.length ? LH.reduce((m, x) => x.tickets > m.tickets ? x : m) : null, hCa = LH.length ? LH.reduce((m, x) => x.ca > m.ca ? x : m) : null;
    let h = `<div class="db-tuiles">
      ${hCli ? tuile('Heure avec le plus de clients', hCli.h + ' – ' + (hCli.h + 1) + ' h', fN(moy ? hCli.moy.tickets : hCli.tickets) + ' clients' + (moy ? ' par jour ouvert' : '') + ' · ' + panTxt(panDe(hCli)) + ' · ' + fP(tot.tickets ? 100 * hCli.tickets / tot.tickets : null) + ' des clients') : tuile('Heure avec le plus de clients', '—', '')}
      ${hCa ? tuile('Heure avec le plus de CA', hCa.h + ' – ' + (hCa.h + 1) + ' h', fK(moy ? hCa.moy.ca : hCa.ca) + (moy ? ' par jour ouvert' : '') + ' · ' + fP(tot.ca ? 100 * hCa.ca / tot.ca : null) + ' des ventes · matière ' + fP(hCa.mbPct == null ? null : 100 - hCa.mbPct)) : tuile('Heure avec le plus de CA', '—', '')}
      ${tuile('Marge brute', fK(tot.mb), fP(tot.mbPct) + ' des ventes')}
      ${tuile('Marge après personnel', fSK(tot.res), fP(tot.resPct) + ' des ventes · personnel ' + fK(tot.trav), tot.res >= 0 ? 'bon' : 'vif')}
      ${st.meilleure ? tuile('Heure la plus rentable', st.meilleure.h + ' – ' + (st.meilleure.h + 1) + ' h', fSK(moy ? st.meilleure.moy : st.meilleure.res) + (moy ? ' par jour ouvert' : ''), 'bon') : ''}
      ${st.pire ? tuile('Heure la moins rentable', st.pire.h + ' – ' + (st.pire.h + 1) + ' h', fSK(moy ? st.pire.moy : st.pire.res) + (moy ? ' par jour ouvert' : ''), (moy ? st.pire.moy : st.pire.res) < 0 ? 'vif' : '') : ''}
    </div>`;
    // Le graphique : une grille commune, une colonne par heure — la barre
    // empilée (matière, rémunération, marge nette ; une perte hachurée) et,
    // exactement dessous, la case de la marge nette en euros.
    const max = Math.max(...L.map(l => val(l, 'ca')), 1) * 1.04;
    const teinteMn = pct => pct == null ? 'var(--color-background-secondary)' : (pct < 0 ? '#A32014' : (pct < 20 ? '#B0792A' : '#3f7a52'));
    const HB = 210;
    let barres = '', heures = '', cases = '';
    L.forEach(l => {
      const ca = val(l, 'ca'), mat = val(l, 'mat'), trav = val(l, 'trav'), mn = val(l, 'res');
      const pm = ca > 0 ? 100 * mat / ca : 0, pt = ca > 0 ? 100 * Math.max(0, Math.min(trav, ca - mat)) / ca : 0, pr = ca > 0 ? 100 * Math.max(mn, 0) / ca : 0;
      const pct = ca > 0 ? 100 * mn / ca : null;
      const on = l.h === sel.h;
      barres += `<div class="bh${on ? ' sel' : ''}" data-h="${l.h}"><em>${fE(ca)}</em><div class="st" style="height:${Math.max(2, (HB - 20) * ca / max).toFixed(0)}px"><i style="height:${pm.toFixed(1)}%;background:#e5c9a0"></i><i style="height:${pt.toFixed(1)}%;background:var(--prize)"></i><i style="height:${pr.toFixed(1)}%;background:var(--green)"></i>${mn < 0 && ca > 0 ? `<i style="height:${Math.min(100, 100 * Math.abs(mn) / ca).toFixed(1)}%;background:repeating-linear-gradient(45deg,var(--stop),var(--stop) 3px,#f2c9cf 3px,#f2c9cf 6px)"></i>` : ''}</div></div>`;
      heures += `<div class="hh${on ? ' sel' : ''}" data-h="${l.h}">${l.h} h</div>`;
      cases += `<div class="cell${on ? ' sel' : ''}" data-h="${l.h}" style="background:${teinteMn(pct)}" title="${l.h} – ${l.h + 1} h · après personnel ${fS(mn)}${pct != null ? ' · ' + fP(pct) + ' des ventes' : ''}">${fS(mn)}</div>`;
    });
    h += `<div class="db-card"><div class="ct"><span class="db-lab">${S.vue === 'jour' ? 'Ce que chaque heure rapporte' : (moy ? 'La journée type — moyenne par jour ouvert' : 'La période — total des heures')}</span>
      ${S.vue !== 'jour' ? `<div class="db-ong" style="margin-left:8px"><button data-mode="moy" class="${moy ? 'on' : ''}">Moyenne / jour ouvert</button><button data-mode="tot" class="${moy ? '' : 'on'}">Total</button></div>` : ''}
      <span class="db-mini">le chiffre au-dessus : les ventes de l’heure · la case : la marge après personnel · cliquez une heure</span></div>
      <div class="db-gr" style="grid-template-columns:104px repeat(${L.length},minmax(0,1fr))">
        <div class="lab">Ventes de l’heure</div>${barres}
        <div class="axe"></div><div></div>${heures}
        <div class="lab">Après personnel<br><span>marge brute − personnel</span></div>${cases}
      </div>
      <div class="db-axe" style="padding-top:8px"><span><i class="c" style="background:#e5c9a0"></i>coût matière &nbsp; <i class="c" style="background:var(--prize)"></i>personnel &nbsp; <i class="c" style="background:var(--green)"></i>marge après personnel &nbsp; <i class="c" style="background:var(--stop)"></i>perte</span><span>hauteur de la barre = ventes · case, la marge après personnel en % des ventes : ${PALIERS.map(x => x.l).join(' · ')}</span></div></div>`;
    // La semaine par périodes — matin, midi, après-midi — sous la journée type.
    if ((S.vue === 'semaine' || S.vue === 'mois') && st.periodes && st.periodes.jours) { h += rendPeriodes(st); }
    // Tableau + panneau.
    h += `<div class="db-g2">`;
    h += `<div class="db-card"><div class="ct"><span class="db-lab">Heure par heure — ventes − matière = marge brute · marge brute − personnel = marge après personnel</span></div>
      <table class="db-t"><tr><th>Heure</th><th>Clients</th><th${panDe(tot).base ? ` title="${esc(panSous(panDe(tot).base))}"` : ''}>Panier${panDe(tot).base === 'comptoir' ? ' <small class="mu">hors pro</small>' : ''}</th><th>Ventes</th><th>− Matière</th><th>= Marge brute</th><th>En poste</th><th>− Personnel</th><th>= Après personnel</th></tr>
      ${L.map(l => `<tr class="hv${l.h === sel.h ? ' sel' : ''}${val(l, 'res') < 0 ? ' perte' : ''}" data-h="${l.h}"><td>${l.h === sel.h ? '▾' : '▸'} ${l.h} – ${l.h + 1} h</td><td>${moy ? nf(l.moy.tickets, 0) : fN(l.tickets)}</td><td>${fU(panDe(l).v)}</td><td>${fE(val(l, 'ca'))}</td><td class="mu">${fE(val(l, 'mat'))}</td><td><b>${fE(val(l, 'mb'))}</b> <span class="mu" style="font-weight:400">${fP(l.mbPct)}</span></td><td>${l.poste}</td><td class="mu">${fE(val(l, 'trav'))}</td><td class="${coul(val(l, 'res'))}"><b>${fS(val(l, 'res'))}</b></td></tr>`).join('')}
      <tr class="tot"><td>${S.vue === 'jour' ? 'Journée' : (moy ? 'Jour type' : 'Période')}</td><td>${fN(tot.tickets / (moy ? nJ : 1))}</td><td>${fU(panDe(tot).v)}</td><td>${fE(tot.ca / (moy ? nJ : 1))}</td><td>${fE(tot.mat / (moy ? nJ : 1))}</td><td>${fE(tot.mb / (moy ? nJ : 1))} <span class="mu" style="font-weight:400">${fP(tot.mbPct)}</span></td><td>—</td><td>${fE(tot.trav / (moy ? nJ : 1))}</td><td class="${coul(tot.res)}">${fS(tot.res / (moy ? nJ : 1))}</td></tr></table>
      <div class="db-note" style="padding-top:10px">Ventes, matière, personnel et marge de l’heure viennent de TF Buddy (répartition horaire). Le personnel en poste est la moyenne des jours ouverts.${panDe(tot).base === 'comptoir' ? ' Le panier est hors clients pro.' : (panDe(tot).base === 'total' ? ' Le panier compte les clients pro : leurs tickets ne sont pas encore lus sur toute la période.' : '')}</div></div>`;
    h += rendPanneau(st, sel, moy, nJ);
    h += `</div>`;
    return h;
  }
  function rendPeriodes(st) {
    const P = st.periodes, B = P.bornes || [];
    const mois = S.vue === 'mois';
    const jourDates = Object.keys(P.jours).sort();
    // Au mois, les jours se regroupent par semaine (lundi → dimanche, bornée au
    // mois) : quatre ou cinq colonnes lisibles plutôt que trente. Le rang se
    // lit alors dans la semaine, et la colonne de droite totalise le mois.
    let colonnes;
    if (mois) {
      const sem = {};
      jourDates.forEach(d => { const t = new Date(d + 'T12:00:00'); const lundi = new Date(t); lundi.setDate(t.getDate() - ((t.getDay() + 6) % 7)); const k = lundi.toISOString().slice(0, 10); (sem[k] = sem[k] || []).push(d); });
      colonnes = Object.keys(sem).sort().map(k => ({ cle: k, dates: sem[k] }));
    } else { colonnes = jourDates.map(d => ({ cle: d, dates: [d] })); }
    const PJ = {};
    colonnes.forEach(c => { PJ[c.cle] = {}; B.forEach(b => { const o = { ca: 0, tickets: 0, mb: 0, res: 0 }; c.dates.forEach(d => { const v = P.jours[d][b.cle] || {}; ['ca', 'tickets', 'mb', 'res'].forEach(k => { o[k] += v[k] || 0; }); }); PJ[c.cle][b.cle] = o; }); });
    const dates = colonnes.map(c => c.cle);
    const col = ['ca', 'res', 'tickets'].includes(S.perCol) ? S.perCol : 'ca';
    const NOM = { ca: 'CA', res: 'Après personnel', tickets: 'Clients' };
    const jourNom = d => { const t = new Date(d + 'T12:00:00'); const w = t.toLocaleDateString('fr-BE', { weekday: 'long' }); return w.charAt(0).toUpperCase() + w.slice(1); };
    const enTete = c => {
      if (!mois) { return `<div class="hd">${esc(jourNom(c.cle))}<small>${esc(fD(c.cle))}</small></div>`; }
      const t = new Date(c.cle + 'T12:00:00'); const jeudi = new Date(t); jeudi.setDate(t.getDate() + 3);
      const an1 = new Date(jeudi.getFullYear(), 0, 4); const num = 1 + Math.round(((jeudi - an1) / 86400000 - 3 + ((an1.getDay() + 6) % 7)) / 7);
      const d1 = c.dates[0], d2 = c.dates[c.dates.length - 1];
      return `<div class="hd">Sem. ${num}<small>${d1.slice(8, 10)} – ${fD(d2)}${c.dates.length < 7 ? ' · ' + c.dates.length + ' j' : ''}</small></div>`;
    };
    const W = {}; B.forEach(b => { W[b.cle] = { ca: 0, tickets: 0, mb: 0, res: 0 }; });
    const J = {}; const sem = { ca: 0, tickets: 0, mb: 0, res: 0 };
    dates.forEach(d => { J[d] = { ca: 0, tickets: 0, mb: 0, res: 0 }; B.forEach(b => { const v = PJ[d][b.cle] || {}; ['ca', 'tickets', 'mb', 'res'].forEach(k => { W[b.cle][k] += v[k] || 0; J[d][k] += v[k] || 0; sem[k] += v[k] || 0; }); }); });
    const rangs = d => { const o = B.map(b => b.cle).sort((a, c) => (PJ[d][c] || {}).ca - (PJ[d][a] || {}).ca); const r = {}; o.forEach((k, i) => { r[k] = i + 1; }); return r; };
    const LAB = { 1: '1er', 2: '2e', 3: '3e' };
    // L'échelle : cinq paliers de la meilleure case de la semaine, sur le chiffre choisi.
    const mx = Math.max(1e-9, ...dates.flatMap(d => B.map(b => (PJ[d][b.cle] || {})[col] || 0)));
    const ECH = col === 'res'
      ? [['#3f7a52', '≥ 80 % de la meilleure marge'], ['#88AD94', '55 – 80 %'], ['#AEC7B6', '35 – 55 %'], ['#D1DFD5', '18 – 35 %'], ['#ECF2EE', '< 18 %']]
      : [['#B03048', '≥ 80 % de la meilleure case'], ['#CE7F8E', '55 – 80 %'], ['#DEA8B2', '35 – 55 %'], ['#ECCDD3', '18 – 35 %'], ['#F7EAED', '< 18 %']];
    const teinte = v => { const p = v / mx; if (col === 'res' && v < 0) { return ['#F7E0DC', true]; } if (p >= .8) { return [ECH[0][0], false]; } if (p >= .55) { return [ECH[1][0], true]; } if (p >= .35) { return [ECH[2][0], true]; } if (p >= .18) { return [ECH[3][0], true]; } return [ECH[4][0], true]; };
    const net = (v, clair) => `<span class="${clair ? (v.res >= 0 ? 'ok' : 'ko') : ''}">${fSK(v.res)}</span>`;
    const kv = (v, clair) => `<div class="kv"><span>marge nette</span><span>${net(v, clair)} <span class="pc">${v.ca > 0 ? fN(100 * v.res / v.ca) + ' %' : '—'}</span></span><span>clients</span><span>${fN(v.tickets)}</span></div>`;
    const cell = (v, rg) => {
      if (!v || (!v.ca && !v.tickets)) { return `<div class="c vide"><b>—</b><div class="kv"><span>aucune vente</span><span></span></div></div>`; }
      const [f, clair] = teinte(v[col] || 0);
      return `<div class="c${clair ? ' clair' : ''}" style="background:${f}${clair ? ';color:var(--color-text)' : ''}"><em>${LAB[rg] || ''}</em><b>${fK(v.ca)}</b>${kv(v, clair)}</div>`;
    };
    let g = `<div></div>${colonnes.map(enTete).join('')}<div class="hd">${mois ? 'Mois' : 'Semaine'}</div>`;
    B.forEach(b => {
      g += `<div class="r">${esc(b.nom)}<small>${b.de} – ${b.a} h</small></div>`;
      dates.forEach(d => { g += cell(PJ[d][b.cle], rangs(d)[b.cle]); });
      const w = W[b.cle];
      g += `<div class="c sem"><b>${fK(w.ca)}</b><div class="kv"><span>${mois ? 'du mois' : 'de la semaine'}</span><span>${sem.ca > 0 ? fN(100 * w.ca / sem.ca) + ' %' : '—'}</span><span>marge nette</span><span>${net(w, true)} <span class="pc">${w.ca > 0 ? fN(100 * w.res / w.ca) + ' %' : '—'}</span></span><span>clients</span><span>${fN(w.tickets)}</span></div></div>`;
    });
    g += `<div class="r">${mois ? 'Semaine' : 'Journée'}</div>${dates.map(d => `<div class="c tot"><b>${fK(J[d].ca)}</b>${kv(J[d], true)}</div>`).join('')}<div class="c tot"><b>${fK(sem.ca)}</b>${kv(sem, true)}</div>`;
    const bornesTxt = B.map(b => b.nom.toLowerCase() + ' ' + b.de + ' – ' + b.a + ' h').join(' · ');
    const meilleur = B.length ? B.reduce((m, b) => W[b.cle].ca > W[m.cle].ca ? b : m) : null;
    return `<div class="db-card"><div class="ct" data-perdrop="1" style="cursor:pointer"><span class="db-lab">Les périodes — matin, midi, après-midi</span>
      <span class="db-mini">${bornesTxt}${meilleur && sem.ca > 0 ? ' · ' + (mois ? 'le mois' : 'la semaine') + ' se fait le ' + esc(meilleur.nom.toLowerCase()) + ' : ' + fN(100 * W[meilleur.cle].ca / sem.ca) + ' % des ventes' : ''}</span>
      <span class="db-cdr" style="padding:0;margin-left:8px">${S.perOuvert ? 'replier ▴' : 'voir les périodes ▾'}</span></div>
      ${S.perOuvert ? `<div class="ct" style="border-top:none;padding-top:10px;padding-bottom:0"><span class="db-lab">Colorer par</span><div class="db-ong" style="margin-left:8px">${['ca', 'res', 'tickets'].map(k => `<button data-percol="${k}" class="${col === k ? 'on' : ''}">${NOM[k]}</button>`).join('')}</div><span class="db-mini">le rang dans la case : la place de la période dans ${mois ? 'sa semaine' : 'sa journée'}, au CA</span></div>
      <div class="db-per" style="grid-template-columns:104px repeat(${dates.length},minmax(0,1fr)) 150px">${g}</div>
      <div class="db-perleg">${ECH.map(e => `<span><i style="background:${e[0]}"></i>${e[1]}</span>`).join('')}${col === 'res' ? '<span><i style="background:#F7E0DC"></i>perte</span>' : ''}<span>· les ventes d’avant 6 h comptent dans le matin, celles d’après 19 h dans l’après-midi</span></div>` : ''}</div>`;
  }
  function rendPanneau(st, l, moy, nJ) {
    const V = moy ? l.moy.ca : l.ca, M = moy ? l.moy.mat : l.mat, MB = V - M, T = moy ? l.moy.trav : l.trav, R = MB - T;
    const base = Math.max(V, 1);
    const rows = [['Ventes', V, 0, V, '#8D1D2C'], ['− Coût matière', M, V - M, V, '#e5c9a0'], ['= Marge brute', MB, 0, MB, '#8D1D2C'], ['− Rémunération', T, MB - T, MB, '#B0792A'], ['= Marge nette', R, 0, Math.max(R, 0), R >= 0 ? '#3f7a52' : '#A32014']];
    const top = l.top || [];
    const mx = Math.max(...top.map(x => x.v), 1);
    const pr = st.produits || {};
    const couv = pr.total ? `${pr.jours.length} jour(s) sur ${pr.total}` : '';
    return `<div class="db-card"><div class="ct"><span class="db-lab">${l.h} – ${l.h + 1} h</span><span class="db-mini">${moy ? nf(l.moy.tickets, 0) : fN(l.tickets)} clients · ${esc(panTxt(panDe(l)))}${moy ? ' · par jour ouvert' : ''}</span></div>
      <div class="db-wf">${rows.map((r, k) => `<div class="r${k === 4 ? ' tot' : ''}"><span class="n">${r[0]}</span><span class="b"><i style="left:${Math.max(0, 100 * r[2] / base).toFixed(1)}%;width:${Math.max(0, 100 * (r[3] - r[2]) / base).toFixed(1)}%;background:${r[4]}"></i></span><span class="v ${k === 4 ? coul(R) : ''}">${k === 4 ? fS(R) : fE(r[1])}</span></div>`).join('')}</div>
      <div class="ct" style="border-top:1px solid var(--color-border-tertiary);border-bottom:none;padding:10px 16px 4px"><span class="db-lab">Top 5 de l’heure — par marge brute</span><span class="db-mini">■ marge &nbsp;<span style="color:#c9a36a">■</span> coût matière</span></div>
      ${top.length ? `<div class="db-pl">${top.map((x, k) => `<div class="r"><b class="n">${k + 1}</b><span title="${esc(x.nom)}">${esc(x.nom)}</span><span class="v mu">${nf(x.q, 0)} pcs</span><span class="b"><i style="width:${(100 * x.v / mx).toFixed(1)}%;background:#e5c9a0"></i>${x.m != null ? `<i style="width:${(100 * Math.max(0, x.m) / mx).toFixed(1)}%"></i>` : ''}</span><span class="v"><b>${x.m != null ? fU(x.m) : fU(x.v)}</b></span><span class="v ${x.taux == null ? 'mu' : (x.taux < 50 ? 'wa' : 'ok')}">${x.taux != null ? nf(x.taux, 0) + ' %' : 'sans coût'}</span></div>`).join('')}</div>
        ${(l.cats || []).length ? `<div class="ct" style="border-top:1px solid var(--color-border-tertiary);border-bottom:none;padding:10px 16px 4px"><span class="db-lab">Top 3 des catégories — par marge brute</span><span class="db-mini">${l.categories || ''} catégorie(s) vendue(s)</span></div>
        <div class="db-pl">${l.cats.map((x, k) => `<div class="r"><b class="n">${k + 1}</b><span title="${esc(x.nom)}">${esc(x.nom)}<br><span class="mu" style="font-size:10px">${x.refs} référence(s) · ${x.part != null ? nf(x.part, 0) + ' % des ventes de l’heure' : ''}</span></span><span class="v mu">${nf(x.q, 0)} pcs</span><span class="b"><i style="width:${(100 * x.v / Math.max(...l.cats.map(y => y.v), 1)).toFixed(1)}%;background:#e5c9a0"></i>${x.m != null ? `<i style="width:${(100 * Math.max(0, x.m) / Math.max(...l.cats.map(y => y.v), 1)).toFixed(1)}%"></i>` : ''}</span><span class="v"><b>${x.m != null ? fU(x.m) : fU(x.v)}</b></span><span class="v ${x.taux == null ? 'mu' : (x.taux < 50 ? 'wa' : 'ok')}">${x.taux != null ? nf(x.taux, 0) + ' %' : 'sans coût'}</span></div>`).join('')}</div>` : ''}
        <div class="db-note">${l.references} référence(s) vendue(s) à cette heure${l.topSur ? ' · tickets lus sur ' + l.topSur + ' jour(s)' : ''}${pr.total && !pr.complet ? ' · <b>tickets lus : ' + couv + '</b> — la moisson complète la période au fil des heures' : ''}. Marge = ventes − quantité × coût de la recette ; « sans coût » : recette non chiffrée.</div>`
        : `<div class="db-note" style="padding-top:8px">En construction : TF Buddy ne donne pas encore les produits vendus heure par heure.</div>`}
    </div>`;
  }

  /* The promotions found in the tickets: the third tab of the sales by category. One colour per promotion, in the order
   * of their sales; the discounts without a name in grey. Weights are over the whole takings, VAT included. */
  const PROMO_COUL = ['#2a78d6', '#eb6834', '#3f7a52', '#8e44ad', '#c2185b', '#00838f', '#b8860b'];
  const promoPct = p => p > 0 && p < 10 ? fP(p) : fP0(p);
  const promoPastille = p => `<span class="pr-pl" style="background:rgba(42,120,214,${(0.12 + 0.48 * Math.min(1, p / 80)).toFixed(2)})">${promoPct(p)}</span>`;
  const clePromo = () => 'promo|' + cleSt();
  /** Read when the tab is open only. A long period comes in parts: ask again as long as days are being read. */
  function lirePromo(force, avant) {
    const cle = clePromo();
    prendre(S.aux, cle, '/ventes/promotions?vue=' + (S.vue === 'ops' ? 'jour' : S.vue) + '&date=' + dateH(), force, d => {
      d.suite = d.aLire > 0 && (avant == null || d.aLire < avant);
      if (d.suite) { setTimeout(() => { if (clePromo() === cle && S.cVue === 'promo') { lirePromo(true, d.aLire); } else { delete S.aux[cle]; } }); }
    });
  }
  function promoOnglet(st, catsM) {
    const P = S.aux[clePromo()], err = S.err[clePromo()] || (P && P.error), jour = S.vue !== 'ops' && S.vue !== 'jour' ? 'sur la période' : S.date === AUJ ? 'aujourd’hui' : 'ce jour';
    if (err) { return `<div class="db-note" style="padding-top:12px">Promotions : ${esc(err)}</div>`; }
    if (!P || P.suite) { return `<div class="db-note" style="padding-top:12px" role="status">Lecture des tickets…${P ? ' encore ' + pl(P.aLire, 'jour') : ''}</div><div class="db-acc"><div class="db-sk" style="height:300px"></div></div>`; }
    const regle = {}, coul = {}; let i = 0;
    P.regles.forEach(r => { regle[r.id] = r; coul[r.id] = r.id === 'x' ? '#9a9187' : PROMO_COUL[i++ % PROMO_COUL.length]; });
    const PP = P.produits || {}, tot = (st.totaux && st.totaux.ca) || catsM.reduce((a, c) => a + c.ca, 0), tickets = st.totaux && st.totaux.tickets;
    const part = (v, ca) => ca > 0 ? 100 * v / ca : 0;
    const bande = `<div class="pr-bd"><div class="k"><b>${promoPct(part(P.v, tot))}</b><span>du CA en promotion<br>${fU(P.v)} sur ${fU(tot)}</span></div>
      <div class="k"><b>${fU(P.r)}</b><span>de remises<br>${promoPct(part(P.r, tot))} du CA</span></div>
      <div class="k"><b>${fN(P.tickets)}${tickets ? ' / ' + fN(tickets) : ''}</b><span>tickets avec<br>une promotion</span></div>
      <div class="pr-chips">${P.regles.map(r => `<span class="pr-tg" style="--c:${coul[r.id]}" title="${esc(r.texte || '')}">${esc(r.nom)} <b>×${fN(r.fois)}</b></span>`).join('') || `<span class="db-mini">aucune promotion ${jour}</span>`}</div></div>`;
    const sans = P.aLire > 0 ? `<div class="db-mini pr-sans">${pl(P.aLire, 'jour')} sans lecture des tickets : sans promotions.</div>` : '';
    const G = {};
    catsM.forEach(c => {
      const g = (c.groupe || 'Autres').split(' · ')[0], f = G[g] || (G[g] = { nom: g, ca: 0, q: 0, cats: [], nCats: 0, pv: 0, pq: 0, pr: 0 });
      f.ca += c.ca; f.q += c.q || 0; f.nCats++;
      const cx = { nom: c.categorie, ca: c.ca, q: c.q || 0, refs: c.refs, prods: [], pv: 0, pq: 0, pr: 0 };
      c.produits.forEach(p => {
        const x = PP[String(p.id)]; if (!x) { return; }
        const s = { p, x, pq: 0, pv: 0, pr: 0 }; Object.values(x).forEach(a => { s.pq += a[0]; s.pv += a[1]; s.pr += a[2]; });
        cx.prods.push(s); ['pv', 'pq', 'pr'].forEach(k => { cx[k] += s[k]; });
      });
      if (cx.prods.length) { f.cats.push(cx); ['pv', 'pq', 'pr'].forEach(k => { f[k] += cx[k]; }); }
    });
    const parPart = (a, b) => part(b.pv, b.ca) - part(a.pv, a.ca);
    const touches = Object.values(G).filter(f => f.cats.length).sort(parPart), autres = Object.values(G).filter(f => !f.cats.length).sort((a, b) => b.ca - a.ca);
    const barre = (w, c) => `<span class="barre"><i style="width:${w > 0 ? Math.max(1, Math.min(100, w)).toFixed(1) : 0}%;background:${c || '#2a78d6'}"></i></span>`;
    const remise = r => r > 0.004 ? '−' + fU(r) : '<span class="mu">—</span>';
    const pieces = q => nf(q, q % 1 ? 1 : 0);
    const cols = (ca, x, q) => `${barre(part(x.pv, ca))}<span class="n">${fU(ca)}</span><span class="n pr-pv">${fU(x.pv)}</span><span class="n">${promoPastille(part(x.pv, ca))}</span><span class="n pr-rm">${remise(x.pr)}</span><span class="n">${pieces(x.pq)}<small> / ${fN(q)}</small></span>`;
    // The first group and its first category open by themselves; a click closes them (key « ! »).
    const pli = (cle, premier) => { const k = premier ? cle + '!' : cle, on = premier ? !S.cOuv[k] : !!S.cOuv[k]; return { on, attr: `data-cacc="${esc(k)}"`, tog: `<span><span class="db-tog ${on ? 'on' : ''}">${on ? '▾' : '▸'}</span></span>` }; };
    const promos = s => Object.entries(s.x).sort((a, b) => b[1][1] - a[1][1]).map(([id, x]) => { const R = regle[id] || {};
      return `<div class="db-al u3" title="${esc(R.texte || '')}"><span></span><span class="nom"><i class="pr-pd" style="background:${coul[id]}"></i>${esc(R.nom)}<span class="sub">${fN(x[3])} fois</span></span>${barre(part(x[1], s.p.v), coul[id])}<span class="n"></span><span class="n pr-pv">${fU(x[1])}</span><span class="n mu">${promoPct(part(x[1], s.p.v))}</span><span class="n pr-rm">${remise(x[2])}</span><span class="n">${pieces(x[0])}</span></div>`; }).join('');
    const produit = (s, c) => { const p = s.p;
      return `<div class="db-al p clic" data-fprod="${esc(p.id)}" data-fnom="${esc(p.nom)}" data-fq="${p.q}" data-fv="${p.v}" data-ft="${p.taux != null ? p.taux : ''}" data-fc="${p.c != null ? p.c : ''}" data-fcat="${esc(c.nom)}" role="button" tabindex="0" title="les ventes sur 12 semaines, le prix face au réseau, la recette et la marge"><span></span><span class="nom">${esc(p.nom)}<span class="sub">${pieces(p.q)} vendu${p.q > 1 ? 's' : ''}</span></span>${cols(p.v, s, p.q)}</div>` + promos(s); };
    let rows = touches.map((f, gi) => {
      const o = pli('pg:' + f.nom, gi === 0);
      return `<div class="db-al g" ${o.attr}>${o.tog}<span class="nom">${esc(f.nom)}<span class="sub">${pl(f.nCats, 'catégorie')}${f.cats.length < f.nCats ? ' · ' + f.cats.length + ' avec promotion' : ''}</span></span>${cols(f.ca, f, f.q)}</div>` + (!o.on ? '' : f.cats.sort(parPart).map((c, ci) => {
        const oc = pli('pc:' + c.nom, gi === 0 && ci === 0);
        return `<div class="db-al c" ${oc.attr}>${oc.tog}<span class="nom">${esc(c.nom)}<span class="sub">${c.refs} réf. · ${pieces(c.q)} pièces${c.prods.length < c.refs ? ' · ' + c.prods.length + ' en promotion' : ''}</span></span>${cols(c.ca, c, c.q)}</div>`
          + (!oc.on ? '' : c.prods.sort((a, b) => part(b.pv, b.p.v) - part(a.pv, a.p.v) || b.p.v - a.p.v).map(s => produit(s, c)).join(''));
      }).join(''));
    }).join('');
    if (autres.length) { rows += `<div class="db-al g eteint"><span></span><span class="nom">Sans promotion ${jour}<span class="sub">${autres.map(f => esc(f.nom)).join(' · ')}</span></span>${barre(0)}<span class="n">${fU(autres.reduce((a, f) => a + f.ca, 0))}</span><span class="n mu">—</span><span class="n"></span><span class="n"></span><span class="n"></span></div>`; }
    rows += `<div class="db-al tot"><span></span><span class="nom">Total<span class="sub">${pl(Object.keys(G).length, 'groupe')} · ${touches.length} avec promotion</span></span>${cols(tot, { pv: P.v, pr: P.r, pq: P.q }, catsM.reduce((a, c) => a + (c.q || 0), 0))}</div>`;
    return bande + sans + `<div class="db-acc pro promo"><div class="db-ent"><span></span><span>Groupe › catégorie › produit</span><span>Part vendue en promotion</span><span class="n">CA</span><span class="n">En promo</span><span class="n">Part</span><span class="n">Remise</span><span class="n">Pièces</span></div>${rows}</div>`;
  }

  /* Reading */
  function lire(chemin) {
    return window.DashTfb.fetch(S.api + chemin, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => null).then(j => { if (!r.ok || !j) { throw new Error((j && j.error) || 'erreur ' + r.status); } return j; }));
  }
  function prendre(boite, cle, chemin, force, apres) {
    if ((boite[cle] && !force) || S.enCours[cle]) { return; }
    S.enCours[cle] = true; delete S.err[cle];
    lire(chemin).then(d => { boite[cle] = d; S.lu = new Date(); if (apres) { apres(d); } }, e => { S.err[cle] = e.message; })
      .then(() => { S.enCours[cle] = false; rendre(); });
  }
  const lireAux = (cle, chemin, force) => prendre(S.aux, cle, chemin, force);
  const lireJour = force => lireAux('jourM|' + S.date, '/exploitation/jour?date=' + S.date, force);

  function charger(force) {
    const shop = encodeURIComponent(S.shop), vue = S.vue;
    if (vue === 'morts') { lireAux(cleTM(), cheminTM(), force); rendre(); return; }
    if (vue === 'produits') { lireAux(clePD(), cheminPD(), force); rendre(); return; }
    lireAux('meta', '/meta', false);
    if (vue === 'annee') {
      lireAux(clePerf(), cheminPerf(), force);
      lireAux('plan|' + S.shop + '|' + annee(), '/plan?shop=' + shop + '&exercice=' + annee(), force);
      lireAux(cleAn12(), cheminAn12(), force);
      lireAux(cleAnN1(), cheminAnN1(), force);
      rendre(); return;
    }
    if (S.tel && vue === 'semaine') {
      prendre(S.res, cleRes(), '/exploitation/periode?vue=semaine&date=' + S.date, force);
      lireAux('semJ|' + bornes()[0], '/exploitation/semaine-jours?date=' + S.date, force);
      lireAux(cleInv(), cheminInv(), force);
      rendre(); return;
    }
    // The result and the sales first: a browser opens six connections, the others wait behind them.
    if (vue === 'ops') { lireJour(force); } else { prendre(S.res, cleRes(), '/exploitation/periode?vue=' + vue + '&date=' + S.date, force); }
    prendre(S.st, cleSt(), '/ventes/stats?shop=' + shop + '&vue=' + (vue === 'ops' ? 'jour' : vue) + '&date=' + dateH(), force,
      d => { if (S.heure === null && d.meilleure) { S.heure = d.meilleure.h; } });
    if (S.cVue === 'promo') { lirePromo(force); }
    if (vue === 'mois') { lireAux(clePerf(), cheminPerf(), force); }
    else if (!S.tel) { [...new Set((vue === 'semaine' ? friseSemaines().flat() : friseJours()).map(d => d.slice(0, 7)))].filter(ym => ym <= AUJ.slice(0, 7))
      .forEach(ym => lireAux('frJ|' + ym, '/exploitation/periode?vue=mois&projection=calendar&date=' + finMois(ym), force)); }
    lireAux(cleCanaux(), cheminCanaux(), force);
    lireAux(cleInv(), cheminInv(), force);
    if (vue === 'ops') {
      // Ma place dans le réseau : `insights` compare au mois, jamais au jour.
      lireAux(cleRx(), '/dashboard/rapports/reseau?mois=' + moisRx(), force);
      lireAux(cleOpSuivi(), '/production/flux/suivi?shop=' + shop + '&date=' + S.date, force);
      lireAux('stock|' + S.shop, '/ventes/stock?shop=' + shop, force);
      if (S.eqOuvert && S.eqDeplie) { lireAux('eqh|' + S.shop + '|' + S.date, '/exploitation/equipe-heures?shop=' + shop + '&date=' + S.date, force); }
    } else {
      lireAux(cleS12(), cheminS12(), force);
      if (vue === 'mois') { lireAux(cleCanM(), cheminCanM(), force); }
      if (vue === 'mois' && S.date.slice(0, 7) === AUJ.slice(0, 7)) { lireAux('rentab', '/exploitation/rentabilite?periode=mois', force); }
    }
    rendre();
  }

  /* Drawing */
  /** The date of the page: the strip of days, weeks or months moves it too; the address keeps it. */
  function changerDate(d) {
    if (!d || d > AUJ || d === S.date) { return; }
    S.date = d; S.heure = null; S.jourH = null; S.eqSel = null; S.eqDeplie = null;
    const u = new URL(window.location.href); if (d === AUJ) { u.searchParams.delete('date'); } else { u.searchParams.set('date', d); }
    window.history.replaceState(null, '', u);
    if (S.tel) { S.tel.date(d); }
    charger(false);
  }
  function pas(n) {
    const t = new Date(S.date + 'T12:00:00');
    if (S.vue === 'semaine') { t.setDate(t.getDate() + 7 * n); } else if (S.vue === 'mois') { t.setMonth(t.getMonth() + n, 1); }
    else if (S.vue === 'annee') { t.setFullYear(t.getFullYear() + n); } else { t.setDate(t.getDate() + n); }
    const d = iso(t); changerDate(d > AUJ && S.vue === 'annee' && d.slice(0, 4) === AUJ.slice(0, 4) ? AUJ : d);
  }
  function outils() {
    const lib = { ops: 'Journée du', semaine: 'Semaine du', mois: 'Mois du', annee: 'Année du', morts: 'Journée du' }[S.vue];
    const h = S.lu ? 'lu à ' + String(S.lu.getHours()).padStart(2, '0') + ':' + String(S.lu.getMinutes()).padStart(2, '0') : 'lecture…';
    return `<div class="sd-fig-outils">${lib ? `<label for="db-date">${lib}</label><button type="button" class="btn" data-pas="-1" aria-label="Avant">‹</button><input id="db-date" class="input" type="date" value="${S.date}" max="${AUJ}"><button type="button" class="btn" data-pas="1" aria-label="Après"${S.date >= AUJ ? ' disabled' : ''}>›</button>${S.date !== AUJ ? '<button type="button" class="btn" data-auj>Aujourd’hui</button>' : ''}` : ''}<span class="lu">${h}</span><button type="button" class="btn" data-recharger>Relire</button></div>`;
  }
  function corps() {
    if (S.vue === 'ops') { return rendOps() + annonce('Le reste de la journée', 'La revue du soir, la note Google, la note du jour et le dossier de formation. Les tâches et leurs photos sont dans Tâches du jour.'); }
    if (S.vue === 'morts') { return rendTempsMorts(); }
    if (S.vue === 'annee') { return rendAnnee(); }
    if (S.vue === 'produits') { return rendProduits(); }
    const k = cleRes(), d = S.res[k], m = magasin(d);
    if (S.err[k]) { return `<div class="db-err">Résultat : ${esc(S.err[k])}</div>`; }
    if (!d) { return squelette(3); }
    return m ? qbPage(m, d, S.st[cleSt()], cleSt()) : '<div class="db-alerte">Pas de résultat pour cette période.</div>';
  }
  let attendu = false;
  /** Several answers arriving together are drawn once. */
  function rendre() { if (!attendu) { attendu = true; requestAnimationFrame(() => { attendu = false; dessiner(); }); } }
  function dessiner() {
    const a = document.activeElement, saisie = a && a.id === 'db-date' && $.contains(a);
    if (saisie && a.value !== S.date && a.value) { return; }
    // The same control keeps the focus from one drawing to the next.
    const repere = a && $.contains(a) ? [...a.attributes].filter(x => x.name === 'id' || x.name.startsWith('data-')).map(x => `[${x.name}="${CSS.escape(x.value)}"]`).join('') : '';
    const defil = [...$.querySelectorAll('.eq-defil,.tm-sem-w,.co-defil,.fr-r')].map(x => x.scrollLeft);
    $.innerHTML = S.tel ? S.tel.page() : outils() + friseHtml() + benchHtml() + corps();
    $.querySelectorAll('.eq-defil,.tm-sem-w,.co-defil,.fr-r').forEach((x, i) => { if (defil[i]) { x.scrollLeft = defil[i]; } });
    const frise = $.querySelector('.fr-r'), choisi = frise && frise.querySelector('.fr-c.on');
    if (choisi && !defil[0]) { frise.scrollLeft += choisi.getBoundingClientRect().left - frise.getBoundingClientRect().left - (frise.clientWidth - choisi.offsetWidth) / 2; }
    if (repere) { const x = $.querySelector(repere); if (x) { x.focus({ preventScroll: true }); } }
    $.querySelectorAll('details[data-anpli]').forEach(d => d.addEventListener('toggle', () => { S.anPli[d.dataset.anpli] = d.open; }));
    $.querySelectorAll('details[data-acpo]').forEach(d => d.addEventListener('toggle', () => { S.cOuv['acp:' + d.dataset.acpo] = d.open; }));
    if (S.stk) { stkRendre(); }
    if (S.pd) { pdRendre(); }
    if (S.tel) { S.tel.apres(); }
  }

  /* Gestures */
  const bascule = (o, k) => { if (o[k]) { delete o[k]; } else { o[k] = true; } };
  const choix = (nom, cle) => v => { S[nom] = v; retenir(cle, v); rendre(); };
  function ouvrirProduit(b) { S.pd = null; S.stk = null; S.aller('analyse', { produit: b.dataset.fprod }); }
  /** « À corriger »: the action of the line, then its section on the screen. */
  function corriger(id, geste) {
    const [k, v] = String(geste || '').split(/:(.*)/s);
    if (k === 'stock') { S.aller(v === 'inventaire' ? 'inventaire' : 'stock'); return; }
    if (k === 'vit') { S.vitCarte = true; const O = S.vitOuv || (S.vitOuv = {}); v.split(',').filter(Boolean).forEach(x => { O[x] = true; }); }
    if (k === 'anq') { S.anQ = +v; }
    dessiner();
    acMontrer($.querySelector('#' + CSS.escape(id)));
  }
  const GESTES = {
    pas: v => pas(+v), auj: () => changerDate(AUJ), fdate: changerDate, tmjour: changerDate,
    frsem: v => { const t = new Date(S.date + 'T12:00:00'); t.setDate(t.getDate() + 7 * +v); const d = iso(t); changerDate(d > AUJ ? AUJ : d); },
    fan: v => { const y = annee() + (+v), d = y + S.date.slice(4, 7) + '-01'; changerDate(d > AUJ ? AUJ : finMois(d.slice(0, 7)) > AUJ ? AUJ : finMois(d.slice(0, 7))); },
    recharger: () => charger(true), ac: (v, b) => corriger(v, b.dataset.acg),
    fprod: (v, b) => ouvrirProduit(b), vstk: v => { S.stk = { pid: v, retour: document.activeElement }; stkRendre(); }, pdg: pdOuvrir,
    cmdm: () => S.aller('commandes', { date: S.date }), b2b: () => S.aller('tickets'), invmodale: () => S.aller('pertes'),
    // Ma place dans le réseau : le tableau entier est l'onglet Réseau de Rapports, au mois regardé.
    rxtout: () => S.aller('reseau', moisRx() === AUJ.slice(0, 7) ? null : { mois: moisRx() }),
    rxmesure: () => S.aller('reseau', moisRx() === AUJ.slice(0, 7) ? null : { mois: moisRx() }),
    anq: v => { S.anQ = +v; rendre(); }, tmseuil: v => { S.tmSeuil = +v; retenir('db.tmSeuil', v); charger(false); },
    mode: v => { S.mode = v; rendre(); }, h: v => { S.heure = +v; rendre(); },
    opvit: () => { S.opVitTout = !S.opVitTout; rendre(); }, opvie: v => { S.opVie = v; S.opVitTout = false; rendre(); },
    vitq: v => { const [k, c] = v.split(':'), F = (S.vitFb || (S.vitFb = {}))[k] || (S.vitFb[k] = { ko: true, att: true, ok: false }); F[c] = !F[c]; (S.vitOuv || (S.vitOuv = {}))[k] = true; rendre(); },
    vitall: v => { bascule(S.vitTout || (S.vitTout = {}), v); rendre(); }, vitb: v => { bascule(S.vitOuv || (S.vitOuv = {}), v); rendre(); },
    vitcarte: () => { S.vitCarte = !S.vitCarte; rendre(); }, opcrb: v => { S.opCrb = v; rendre(); }, oppro: choix('opPro', 'db.opPro'),
    opouv: v => { bascule(S.opOuv, v); rendre(); }, cvue: v => { choix('cVue', 'db.cVue')(v); if (v === 'promo') { lirePromo(false); } }, cacc: v => { S.cOuv[v] = !S.cOuv[v]; rendre(); },
    perdrop: () => { S.perOuvert = !S.perOuvert; rendre(); }, percol: v => { S.perCol = v; rendre(); }, calval: choix('calVal', 'db.calVal'),
    s12m: choix('s12m', 'db.s12m'), anm: choix('anm', 'db.anm'), stdrop: () => { S.stockOuvert = !S.stockOuvert; rendre(); },
    cmdliste: () => { S.cmdListeOuvert = !S.cmdListeOuvert; rendre(); }, vue: v => S.aller(v),
    prodrop: () => { S.proOuvert = !S.proOuvert; rendre(); }, invdrop: () => { S.invOuvert = !S.invOuvert; rendre(); },
    coc: v => { S.coCanal = S.coCanal === v ? null : v; rendre(); },
    eqouvre: () => { S.eqOuvert = !S.eqOuvert; if (!S.eqOuvert) { S.eqSel = null; S.eqDeplie = null; } rendre(); },
    eqferme: () => { S.eqOuvert = false; S.eqSel = null; S.eqDeplie = null; rendre(); },
    // The team of the day: a bar or a line chooses the person; the same one again closes it.
    eqsel: (n, b) => {
      if (b.tagName !== 'B') { S.eqSel = n; S.eqDeplie = S.eqDeplie === n ? null : n; }
      else if (S.eqOuvert && S.eqSel === n) { S.eqOuvert = false; S.eqSel = null; S.eqDeplie = null; }
      else { S.eqOuvert = true; S.eqSel = n; S.eqDeplie = n; }
      rendre();
    },
    qbplus: v => { const O = qbOuverts(); bascule(O, v); retenir(QB_PLUS_CLE, JSON.stringify(O)); rendre(); },
  };
  /** The nearest element that carries a gesture answers, once. */
  function geste(ev) {
    for (let e = ev.target; e && e !== $; e = e.parentElement) {
      const k = Object.keys(e.dataset || {}).find(x => GESTES[x] && !(e.tagName === 'DETAILS'));
      if (k) { return e.disabled ? null : [k, e]; }
    }
    return null;
  }
  function ecouter() {
    $.addEventListener('click', ev => { const g = geste(ev); if (g) { GESTES[g[0]](g[1].dataset[g[0]], g[1]); } });
    $.addEventListener('keydown', ev => {
      if ((ev.key !== 'Enter' && ev.key !== ' ') || /^(BUTTON|A|INPUT|SELECT|SUMMARY)$/.test(ev.target.tagName)) { return; }
      const g = geste(ev); if (g && g[1] === ev.target) { ev.preventDefault(); GESTES[g[0]](g[1].dataset[g[0]], g[1]); }
    });
    $.addEventListener('change', ev => { if (ev.target.id === 'db-date') { changerDate(ev.target.value); } });
    document.addEventListener('keydown', ev => { if (ev.key === 'Escape') { if (S.stk) { stkFermer(); } else if (S.pd) { pdFermer(); } } });
    const relire = vues => { if (vues.includes(S.vue) && S.date === AUJ && !document.hidden && !S.stk && $.isConnected) { charger(true); } };
    setInterval(relire, 120000, ['ops']); setInterval(relire, 600000, ['morts']);
  }

  window.DashChiffres = {
    /** The screen: o.vue (ops, semaine, mois, annee, morts, produits), o.date, o.aller; o.tel, the page of the phone. */
    racine(shop, o) {
      Object.assign(S, { shop: String(shop), nom: o.nomShop, api: o.apiBase, aller: o.aller, vue: o.vue, date: o.date && o.date <= AUJ ? o.date : AUJ, tel: o.tel || null });
      $.className = S.tel ? 'sd-fig mob' : 'sd-fig'; $.id = S.tel ? '' : 'dash';
      ecouter(); charger(false);
      return $;
    },
    /** The phone draws its own pages with the same readings and the same pieces. */
    interne: { S, AUJ, iso, nf, fE, fU, fP, fS, fN, fSP, fD, sensDe, opMin, opSk, bornes, magasin, panDe, panTxt, persNiveau, cascade, jourPieces, canauxData, invData, invCarte, rendStock, squelette,
      opDonnees, opDuelBase, opDuelSplit, opDuelHeures, opVitrine, opEquipe, benchHtml, cleOpSuivi, cleRes, cleSt, charger, changerDate, pas, rendre },
  };
})();
