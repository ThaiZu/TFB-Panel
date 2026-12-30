/* Production › Ventes et commandes: what left the shop between two dates, and what to plan for the days ahead.
   services/ShopDashboard/production_needs.php does the sums; panel.js gives the connection. */
(function () {
  'use strict';
  const esc = window.DashTfb.esc;
  const nf = (v, d) => v == null ? '—' : (+v).toLocaleString('fr-BE', { maximumFractionDigits: d == null ? 1 : d }).replace(/\s/g, ' ');
  const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const AUJ = () => { try { return new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Brussels' }); } catch (e) { return ymd(new Date()); } };
  const plus = (j, n) => { const d = new Date(j + 'T12:00:00'); d.setDate(d.getDate() + n); return ymd(d); };
  const lundi = j => plus(j, -((new Date(j + 'T12:00:00').getDay() + 6) % 7));
  const jours = (a, b) => Math.round((new Date(b + 'T12:00:00') - new Date(a + 'T12:00:00')) / 864e5) + 1;
  const pl = (n, un, des) => n > 1 ? des : un;
  const MAX = { vendu: 62, prevoir: 14 };
  const JOURS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

  const st = { shop: null, api: '', el: null, vue: 'vendu', dates: {}, fam: '', D: {}, err: {}, lit: null, lus: null, tele: '', msg: null };
  const C = window.DashTfb.client(st);
  /**
   * Les colonnes que l'on coche ou décoche, par page : la clé, le libellé, cochée à la première ouverture, et le bloc
   * dont elle fait partie (le trait qui le sépare du bloc d'avant va sur sa première colonne encore cochée). « Les
   * sept jours » et « le détail des jours » sont des blocs entiers de colonnes. Le nom du produit reste toujours là.
   */
  const COLS = {
    vendu: [['vendu', 'Vendu', true, 'a'], ['cmd', 'Dont commandes', true, 'a'], ['jete', 'Jeté', true, 'b'], ['pct', 'Part jetée', true, 'b'], ['jours', 'Les sept jours', true, 'c']],
    prevoir: [['jours', 'Le détail des jours', true, 'a'], ['comptoir', 'Comptoir', true, 'b'], ['cmd', 'Commandé', true, 'b'], ['total', 'Total', true, 'b']],
  };
  /** Le titre de la colonne dans le tableau, quand il est plus court que dans la liste. */
  const TETES = { pct: '%' };
  const COL = { vendu: null, prevoir: null };
  for (const v of ['vendu', 'prevoir']) { COL[v] = window.DashColonnes.creer('db.pn.col.' + v, COLS[v], () => rendre(), {}); }

  /** The shortcuts of a page: [label, first day, last day]. */
  function raccourcis() {
    const a = AUJ(), l = lundi(a), fin = plus(a.slice(0, 7) + '-01', -1);
    return st.vue === 'vendu'
      ? [['La semaine d’avant', plus(l, -7), plus(l, -1)], ['Les 4 dernières semaines', plus(a, -28), plus(a, -1)], ['Le mois d’avant', fin.slice(0, 7) + '-01', fin]]
      : [['Demain', plus(a, 1), plus(a, 1)], ['Les 7 prochains jours', plus(a, 1), plus(a, 7)], ['La semaine prochaine', plus(l, 7), plus(l, 13)]];
  }
  const P = () => st.dates[st.vue];
  const question = () => ({ vue: st.vue, du: P().du, au: P().au, fam: st.fam });
  const cle = () => Object.values(question()).join('|');
  function valable() {
    const { du, au } = P(), a = AUJ();
    if (!du || !au) { return 'Choisissez deux dates.'; }
    if (du > au) { return 'La date de début vient après celle de fin.'; }
    if (st.vue === 'vendu' && au >= a) { return 'Ce qui s’est vendu : jusqu’à hier.'; }
    if (st.vue === 'prevoir' && du < a) { return 'À prévoir : à partir d’aujourd’hui.'; }
    return jours(du, au) > MAX[st.vue] ? `${MAX[st.vue]} jours au plus.` : '';
  }

  /** Reads the page asked. A long period comes in several answers; it stops when one of them brings nothing new. */
  function charger() {
    const k = cle(), q = question();
    if (valable() || st.D[k] || st.lit === k) { return; }
    st.lit = k; st.lus = null; delete st.err[k]; rendre();
    const suite = avant => C.get('/dashboard/production/besoins', q).then(d => {
      if (st.lit !== k) { return null; }
      if (!d.encours) { st.D[k] = d; return null; }
      if (d.lus <= avant) { throw new Error(`TF Buddy n’a pas rendu les ventes de ${d.jours - d.lus} ${pl(d.jours - d.lus, 'jour', 'jours')} sur ${d.jours}. Relisez dans un instant.`); }
      st.lus = [d.lus, d.jours]; rendre();
      return suite(d.lus);
    });
    suite(-1).catch(e => { if (st.lit === k) { st.err[k] = e.message; } }).finally(() => { if (st.lit === k) { st.lit = null; rendre(); } });
  }

  function fichier(format) {
    const url = st.api + '/dashboard/production/besoins/document?' + new URLSearchParams(Object.assign({ format }, question()));
    const titre = st.vue === 'vendu' ? 'Ventes et commandes' : 'À prévoir';
    st.msg = null;
    if (format === 'pdf') { window.DashDoc.ouvrir({ url, entetes: C.entetes, titre, err: m => { st.msg = { err: m }; rendre(); } }); return; }
    if (st.tele) { return; }
    st.tele = format; rendre();
    C.entetes().then(h => window.DashTfb.fetch(url, { headers: h, credentials: 'same-origin' })).then(r => {
      if (!r.ok) { return r.json().catch(() => ({})).then(j => { throw new Error(j.error || 'erreur ' + r.status); }); }
      return r.blob().then(b => {
        const u = URL.createObjectURL(b), nom = window.DashDoc._nomDe(r, titre, b.type);
        window.DashDoc.telecharger(u, nom); setTimeout(() => URL.revokeObjectURL(u), 60000);
        st.msg = { texte: nom + ' téléchargé.' };
      });
    }).catch(e => { st.msg = { err: e.message }; }).finally(() => { st.tele = ''; rendre(); });
  }

  /* ── The page ── */
  const tuile = (lib, v, sous) => `<div class="card"><p>${lib}</p><p class="rpt-tu-v">${v}</p><p class="rpt-tu-n"><span>${sous || ''}</span></p></div>`;
  const pieces = v => nf(v) + ' ' + pl(v, 'pièce', 'pièces');
  function tuiles(D) {
    const T = D.total, n = `${D.n} ${pl(D.n, 'jour', 'jours')}`, cdes = D.fam ? '' : `${nf(D.commandes)} ${pl(D.commandes, 'commande', 'commandes')}`;
    if (D.vue === 'vendu') {
      return tuile('Vendu', pieces(T.vendu), n) + tuile('Dont commandes', pieces(T.cmd), cdes) + tuile('Jeté', pieces(T.jete), 'au jour de la saisie') + tuile('Part jetée', T.pct == null ? '—' : nf(T.pct) + ' %', 'jeté ÷ (vendu + jeté)');
    }
    const i = T.jours.reduce((m, j, k) => j[0] > T.jours[m][0] ? k : m, 0);
    return tuile('À prévoir', pieces(T.total), n) + tuile('Vente habituelle au comptoir', pieces(T.comptoir), 'moyenne des 4 dernières semaines') + tuile('Déjà commandé', pieces(T.cmd), cdes)
      + tuile('Plus gros jour', T.total > 0 ? esc(D.jours[i][3]) : '—', T.total > 0 ? pieces(T.jours[i][0]) : '');
  }
  function table(D) {
    const td = (t, deb, cls) => `<td class="num${deb ? ' rpt-deb' : ''}${cls ? ' ' + cls : ''}">${t}</td>`, th = (t, deb) => `<th scope="col" class="num${deb ? ' rpt-deb' : ''}">${t}</th>`;
    const vendu = D.vue === 'vendu', court = D.n > 7, vues = COL[D.vue].visibles();
    const TE = vendu
      ? { vendu: deb => th('Vendu', deb), cmd: deb => th('Dont commandes', deb), jete: deb => th('Jeté', deb), pct: deb => th('%', deb), jours: deb => JOURS.map((j, i) => th(j, deb && !i)).join('') }
      : { jours: deb => D.jours.map((j, i) => th(esc(j[1]), deb && !i)).join(''), comptoir: deb => th('Comptoir', deb), cmd: deb => th('Commandé', deb), total: deb => th('Total', deb) };
    const CA = vendu
      ? { vendu: (l, deb) => td(nf(l.vendu), deb), cmd: (l, deb) => td(nf(l.cmd), deb), jete: (l, deb) => td(nf(l.jete), deb),
        pct: (l, deb) => td(l.pct == null ? '—' : nf(l.pct) + ' %', deb), jours: (l, deb) => l.jours.map((v, i) => td(nf(v, v < 10 ? 1 : 0), deb && !i)).join('') }
      : { jours: (l, deb) => l.jours.map(([q, c], i) => td(nf(q, 2) + (c > 0 ? `<span class="sub">dont ${nf(c, 2)}${court ? '' : ' ' + pl(c, 'commandé', 'commandés')}</span>` : ''), deb && !i, q ? '' : 'cai-faible')).join(''),
        comptoir: (l, deb) => td(nf(l.comptoir), deb), cmd: (l, deb) => td(nf(l.cmd, 2), deb), total: (l, deb) => td(`<b>${nf(l.total, 2)}</b>`, deb) };
    const tetes = vues.map(c => TE[c.k](c.deb)).join('');
    const cases = l => vues.map(c => CA[c.k](l, c.deb)).join('');
    const large = k => k === 'jours' ? (vendu ? JOURS.length : D.n) : 1;
    const n = 1 + vues.reduce((t, c) => t + large(c.k), 0);
    return `<section class="card table-card cai-carte"><div class="table-scroll"><table class="rpt-cmp rpt-prod"><thead><tr><th scope="col">Produit</th>${tetes}</tr></thead>
      ${D.groupes.map(g => `<tbody><tr class="rpt-fam"><th scope="rowgroup" colspan="${n}"><span>${esc(g.nom)}</span></th></tr>${g.lignes.map(l => `<tr><th scope="row">${esc(l.nom)}</th>${cases(l)}</tr>`).join('')}</tbody>`).join('')}
      <tfoot><tr><th scope="row">Total</th>${cases(D.total)}</tr></tfoot></table></div></section>`;
  }
  /** The families of the last table read for these dates: they stay while one of them is read. */
  function familles() {
    const D = st.D[[st.vue, P().du, P().au, ''].join('|')] || st.D[cle()], L = D ? D.familles : [];
    return st.fam && !L.includes(st.fam) ? [st.fam, ...L] : L;
  }
  function page() {
    const { du, au } = P(), a = AUJ(), e = valable(), k = cle(), D = !e && st.D[k];
    const borne = st.vue === 'vendu' ? `max="${plus(a, -1)}"` : `min="${a}"`, F = familles();
    const btn = (f, lib, prim) => `<button type="button" class="btn ${prim ? 'btn--primary' : 'btn--ghost'} btn--sm${st.tele === f ? ' is-busy' : ''}" data-act="fichier" data-v="${f}" data-foc="f-${f}"${st.tele ? ' disabled' : ''}>${lib}</button>`;
    const barre = `<section class="cai-barre rpt-outils"><span class="rpt-racc">${raccourcis().map(([l, x, y]) => `<button type="button" class="linklike${x === du && y === au ? ' rpt-on' : ''}" data-act="racc" data-du="${x}" data-au="${y}" data-foc="r-${l}">${l}</button>`).join(' ')}</span>
      <label class="field cai-champ">Du <input type="date" class="cai-date" data-champ="du" value="${esc(du)}" ${borne}></label><label class="field cai-champ">au <input type="date" class="cai-date" data-champ="au" value="${esc(au)}" ${borne}></label>
      ${F.length > 1 || st.fam ? `<label class="field"><select data-champ="fam" aria-label="Famille"><option value="">Toutes les familles</option>${F.map(f => `<option${f === st.fam ? ' selected' : ''}>${esc(f)}</option>`).join('')}</select></label>` : ''}
      ${D && D.groupes.length ? COL[st.vue].html() : ''}
      ${D ? `<span class="cai-btns">${btn('pdf', 'PDF')}${btn('csv', 'CSV')}${btn('xlsx', 'Excel', true)}</span>` : ''}</section>`;
    const dit = !D ? '' : esc(D.texte) + (D.vue === 'vendu' ? ' · la moyenne de chaque jour à droite' : ' · vente habituelle au comptoir + commandes');
    const seg = `<div class="rpt-ligne rpt-par-l"><div class="seg rpt-par rpt-par-2" role="group" aria-label="Page">${[['vendu', 'Ce qui s’est vendu'], ['prevoir', 'À prévoir']].map(([v, l]) => `<button type="button" class="${v === st.vue ? 'is-on' : ''}" aria-pressed="${v === st.vue}" data-act="vue" data-v="${v}" data-foc="v-${v}">${l}</button>`).join('')}</div><span class="cai-aide">${dit}</span></div>`;
    if (!D) {
      const vide = e ? `<div class="cai-vide card cai-ko">${esc(e)}</div>` : st.err[k] ? C.refus(st.err[k])
        : C.attente(st.lus ? `Lecture des ventes : ${st.lus[0]} jours sur ${st.lus[1]}…` : 'Lecture des ventes et des commandes dans TF Buddy…');
      return barre + seg + vide;
    }
    const note = D.vue === 'vendu' ? 'Une commande compte le jour de son retrait.' : D.peu ? `${nf(D.peu)} ${pl(D.peu, 'produit vendu', 'produits vendus')} moins d’une fois par jour, sans commande : non repris.` : '';
    return barre + `<section class="rpt-tuiles" aria-label="Totaux">${tuiles(D)}</section>` + seg
      + (D.groupes.length ? table(D) : `<div class="cai-vide card">${D.vue === 'vendu' ? 'Aucune vente sur la période.' : 'Rien à prévoir sur ces jours.'}</div>`) + (note ? `<p class="cai-aide">${note}</p>` : '');
  }
  function rendre() {
    if (!st.el) { return; }
    const f = document.activeElement, d = f && st.el.contains(f) ? f.dataset : {}, m = st.msg;
    st.el.innerHTML = `<div class="cai rpt">${st.lit ? '<div class="cai-fil" aria-hidden="true"></div>' : ''}${m ? `<div class="cai-msg ${m.err ? 'cai-ko' : 'cai-ok'}" role="status">${esc(m.err || m.texte)}</div>` : ''}${page()}</div>`;
    const re = d.champ ? st.el.querySelector(`[data-champ="${d.champ}"]`) : d.foc ? [...st.el.querySelectorAll('[data-foc]')].find(x => x.dataset.foc === d.foc) : null;
    if (re) { re.focus(); }
  }
  function aller() { st.msg = null; st.lit = null; rendre(); charger(); }

  function geste(ev) {
    if (COL[st.vue].clic(ev, st.el)) { return; }
    const a = ev.target.closest('[data-act]');
    if (!a) { return; }
    switch (a.dataset.act) {
      case 'vue': if (st.vue !== a.dataset.v) { st.vue = a.dataset.v; aller(); } break;
      case 'racc': st.dates[st.vue] = { du: a.dataset.du, au: a.dataset.au }; aller(); break;
      case 'fichier': fichier(a.dataset.v); break;
      case 'relire': delete st.err[cle()]; aller(); break;
    }
  }
  function saisie(ev) {
    if (COL[st.vue].change(ev, st.el)) { return; }
    const c = ev.target.dataset.champ, v = ev.target.value;
    if (c === 'fam') { st.fam = v; aller(); }
    if ((c === 'du' || c === 'au') && v !== P()[c]) { P()[c] = v; aller(); }
  }

  window.DashBesoins = {
    racine(shop, o) {
      const el = document.createElement('div');
      Object.assign(st, { shop: String(shop), api: o.apiBase, el });
      for (const vue of ['prevoir', 'vendu']) { st.vue = vue; const [, du, au] = raccourcis()[vue === 'vendu' ? 1 : 2]; st.dates[vue] = { du, au }; }
      el.className = 'rpt-module';
      el.addEventListener('click', geste); el.addEventListener('change', saisie);
      el.addEventListener('keydown', e => { COL[st.vue].touche(e, el); });
      rendre(); charger();
      return el;
    },
  };
})();
