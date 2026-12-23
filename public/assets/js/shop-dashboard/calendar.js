/* Marketing: the year in one view, the campaigns and the seasons of the products with what they sold.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/marketing.js); the campaigns and the seasons come from TF Buddy. */
(function () {
  'use strict';

  const { esc } = window.DashTfb;
  const auj = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  const st = { shop: null, api: '', assets: '', el: null, suite: null, an: new Date().getFullYear(), cal: {}, calErr: null, saisons: null, saisonsErr: null, produitsLus: true, saisonOuverte: null, ventes: {} };

  function lire(p) {
    return window.DashTfb.fetch(st.api + p, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => ({})).then(j => r.ok ? j : Promise.reject(new Error((j && (j.error || j.texte)) || ('HTTP ' + r.status)))));
  }
  function chargerAnnee() {
    const an = st.an;
    st.calErr = null;
    if (st.cal[an]) { return; }
    lire('/dashboard/marketing/annee?annee=' + an).then(d => { st.cal[an] = d.campagnes || []; }).catch(e => { if (st.an === an) { st.calErr = e.message; } }).finally(rendre);
  }
  function chargerSaisons() {
    st.saisonsErr = null;
    if (st.saisons) { return; }
    lire('/dashboard/marketing/saisons').then(d => { st.saisons = d.saisons || []; st.produitsLus = d.produitsLus; }).catch(e => { st.saisonsErr = e.message; }).finally(rendre);
  }

  const MOIS_C = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const jourAn = (iso, an) => { const d = new Date(iso + 'T00:00:00'), o = new Date(an, 0, 1); return Math.round((d - o) / 864e5); };
  const joursAn = an => (new Date(an + 1, 0, 1) - new Date(an, 0, 1)) / 864e5;
  function barre(du, au, an) {
    const n = joursAn(an), a = Math.max(0, jourAn(du, an)), b = Math.min(n - 1, jourAn(au, an));
    return b < a ? null : [100 * a / n, Math.max(0.6, 100 * (b - a + 1) / n)];
  }
  /** The windows of a season in the year: every year from day to day (over New Year: two pieces), or once, at its dates. */
  function fenetres(s, an) {
    if (!s.recurrente) { return s.debut <= an + '-12-31' && s.fin >= an + '-01-01' ? [[s.debut, s.fin]] : []; }
    return s.debut <= s.fin ? [[an + '-' + s.debut, an + '-' + s.fin]] : [[an + '-01-01', an + '-' + s.fin], [an + '-' + s.debut, an + '-12-31']];
  }
  function saisonImage(nom) {
    const f = String(nom || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '');
    const m = [['printan', 'printemps'], ['estival', 'ete'], ['automn', 'automne'], ['hivern', 'hiver'], ['noel', 'noel'], ['nicolas', 'saint-nicolas'],
      ['epiphanie', 'epiphanie'], ['mere', 'fete-des-meres'], ['pascal', 'paques'], ['paque', 'paques'], ['valentin', 'saint-valentin'], ['chandeleur', 'chandeleur'],
      ['glace', 'glace'], ['b2b', 'b2b']].find(([k]) => f.includes(k));
    return st.assets + 'images/seasons/' + (m ? m[1] : 'standard') + '.png';
  }
  /** The season a year before the one on screen: [from, to]. */
  function fenetreN1(s, an) { return fenetreN(s, an).map(d => jourValide((+d.slice(0, 4) - 1) + d.slice(4))); }
  /** The season of the year on screen: [from, to] (over New Year: to the next year). */
  function fenetreN(s, an) {
    if (!s.recurrente) { return [s.debut, s.fin]; }
    return [jourValide(an + '-' + s.debut), jourValide((s.debut <= s.fin ? an : an + 1) + '-' + s.fin)];
  }
  /** 29 February in a year without one: the 28th. */
  function jourValide(iso) { return iso.slice(5) === '02-29' && new Date(+iso.slice(0, 4), 1, 29).getMonth() !== 1 ? iso.slice(0, 5) + '02-28' : iso; }
  const plusJours = (iso, n) => { const d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  const ecartJours = (du, au) => Math.round((new Date(au + 'T12:00:00') - new Date(du + 'T12:00:00')) / 864e5);
  function chargerVentes(s) {
    const f = fenetreN1(s, st.an);
    if (!(s.produits || []).length) { return; }
    const cle = s.id + ':' + f[0];
    if (st.ventes[cle] && !st.ventes[cle].err && !st.ventes[cle].nErr && !st.ventes[cle].cErr) { return; }
    const V = st.ventes[cle] = { du: f[0], au: f[1] };
    if (f[0] > auj()) { V.futur = V.pasCommencee = true; return; }
    const lireP = (du, au) => lire('/dashboard/marketing/ventes-periode?saison=' + s.id + '&du=' + du + '&au=' + au);
    const fin = () => { V.vide = !!(V.d && V.d.total && !V.d.total.q && (!V.n || (V.n.total && !V.n.total.q))); rendre(); };
    const att = [lireP(f[0], f[1]).then(d => { V.d = d; }).catch(e => { V.err = e.message; })];
    const g = fenetreN(s, st.an), a = auj();
    if (g && g[0] <= a) {
      const au = g[1] < a ? g[1] : a;
      V.nDu = g[0]; V.nAu = au; V.enCours = g[1] >= a;
      att.push(lireP(g[0], au).then(d => { V.n = d; }).catch(e => { V.nErr = e.message; }));
      if (V.enCours) {
        V.cAu = plusJours(f[0], ecartJours(g[0], au));
        if (V.cAu > f[1]) { V.cAu = f[1]; }
        att.push(lireP(f[0], V.cAu).then(d => { V.c = d; }).catch(e => { V.cErr = e.message; }));
      }
    } else { V.pasCommencee = true; }
    Promise.all(att).finally(fin);
  }
  const eur2 = v => v == null || isNaN(v) ? '—' : new Intl.NumberFormat('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v).replace(/[\u202f\u00a0]/g, ' ') + ' €';
  const dLongue = iso => /^\d{4}-\d{2}-\d{2}/.test(iso || '') ? (+iso.slice(8, 10)) + ' ' + MOIS_C[+iso.slice(5, 7) - 1] + ' ' + iso.slice(0, 4) : '—';
  function listeSaison(s, img) {
    const n = (s.produits || []).length, f = fenetreN1(s, st.an), V = f ? st.ventes[s.id + ':' + f[0]] : null;
    const aMois = iso => (+iso.slice(8, 10)) + ' ' + MOIS_C[+iso.slice(5, 7) - 1];
    const quand = !f ? '' : !V || V.pasCommencee ? `l’an dernier, du ${dLongue(f[0])} au ${dLongue(f[1])}${V ? ' ; cette saison n’a pas encore commencé' : ''}`
      : V.enCours ? `cette saison jusqu’au ${aMois(V.nAu)}, l’écart face aux mêmes jours de l’an dernier ; N-1 : toute la saison, du ${aMois(f[0])} au ${dLongue(f[1])}`
      : `cette saison, du ${aMois(V.nDu)} au ${dLongue(V.nAu)}, face à l’an dernier, du ${aMois(f[0])} au ${dLongue(f[1])}`;
    const tete = `<div class="cal-drop-h"><img src="${esc(img)}" alt=""><div><b>${esc(s.nom)}</b><small>${debutDe(s)} → ${finDe(s)} · ${n} produit${n > 1 ? 's' : ''} au magasin${quand ? ' · les chiffres : ' + quand : ''}</small></div>
      <button type="button" class="cal-x" data-calsaison="${s.id}" aria-label="Fermer">×</button></div>`;
    if (!n) { return `<div class="cal-drop">${tete}<p class="mc-mu">Aucun produit du magasin dans cette gamme.</p></div>`; }
    const D = V && V.d, P = D ? D.produits : {}, N = V && V.n, PN = N ? N.produits : {};
    const R = V && V.enCours ? V.c : D, PR = R ? R.produits : {};
    const lignes = (s.produits || []).map(r => {
      const k = String(r.id);
      return { cat: r.categorie || '—', nom: r.nom, prix: r.prix, v: P[k] || null, w: PN[k] || null, x: PR[k] || null };
    }).sort((a, b) => ((b.v && b.v.ca) || 0) - ((a.v && a.v.ca) || 0) || ((b.w && b.w.ca) || 0) - ((a.w && a.w.ca) || 0)
      || a.cat.localeCompare(b.cat, 'fr') || a.nom.localeCompare(b.nom, 'fr'));
    const nf1 = v => v == null ? '—' : new Intl.NumberFormat('fr-BE', { maximumFractionDigits: 1 }).format(v).replace(/[\u202f\u00a0]/g, ' ');
    const sk = '<span class="db-sk cal-sk"></span>';
    const cell = (v, k) => !D ? `<td class="n cal-n1">${V && (V.err || V.futur) ? '—' : sk}</td>` : `<td class="n cal-n1">${k(v)}</td>`;
    const pc = v => v < 10 ? nf1(Math.round(v * 10) / 10) : String(Math.round(v));
    const ecart = (n, r, fmt) => {
      if (!R || n == null || r == null) { return ''; }
      if (!r) { return n ? '<span class="cal-ev mu">nouveau</span>' : ''; }
      const d = n - r, sg = d >= 0 ? '+' : '−';
      return `<span class="cal-ev ${d >= 0 ? 'up' : 'dn'}" title="${sg}${fmt(Math.abs(d))}">${sg}${pc(Math.abs(100 * d / r))} %</span>`;
    };
    const cellN = (w, x, cle, fmt) => {
      if (!V || V.pasCommencee) { return '<td class="n">—</td>'; }
      if (V.nErr) { return '<td class="n">—</td>'; }
      if (!N) { return `<td class="n">${sk}</td>`; }
      const n = w ? w[cle] : 0, r = x ? x[cle] : (R ? 0 : null);
      return `<td class="n">${n == null ? '—' : fmt(n)}${ecart(n, r, fmt)}</td>`;
    };
    const corps = lignes.map(l => `<tr><td class="cat">${esc(l.cat)}</td><td>${esc(l.nom)}${l.prix != null ? `<small>${eur2(l.prix)} TTC aujourd’hui</small>` : ''}</td>
      ${cell(l.v, v => v ? nf1(v.q) : '0')}${cellN(l.w, l.x, 'q', nf1)}
      ${cell(l.v, v => v ? eur2(v.ca) : eur2(0))}${cellN(l.w, l.x, 'ca', eur2)}
      ${cell(l.v, v => v && v.caHt != null ? eur2(v.caHt) : v ? '—' : eur2(0))}${cellN(l.w, l.x, 'caHt', eur2)}
      ${cell(l.v, v => !v ? eur2(0) : v.marge != null ? eur2(v.marge) + (v.methode === 'taux' ? '<small title="Vendu aussi en portions ou en variantes : le taux de marge de la recette, appliqué au CA HT">au taux de la recette</small>' : '') : `<span class="cal-motif" title="${esc(v.motif || '')}">${esc(v.motif || '—')}</span>`)}${cell(l.v, v => v && v.margePct != null ? nf1(v.margePct) + ' %' : '—')}</tr>`).join('');
    const T = D && D.total, TN = N && N.total, TR = R && R.total;
    const totN = cle => !V || V.pasCommencee || V.nErr ? '<td class="n">—</td>' : !TN ? `<td class="n">${sk}</td>`
      : `<td class="n">${cle === 'q' ? nf1(TN[cle]) : eur2(TN[cle])}${TR ? ecart(TN[cle], TR[cle], cle === 'q' ? nf1 : eur2) : ''}</td>`;
    const erreurs = [V && V.err ? `les ventes de l’an dernier ne se lisent pas : ${esc(V.err)}` : '', V && V.nErr ? `les ventes de cette saison ne se lisent pas : ${esc(V.nErr)}` : '',
      V && V.cErr ? `les ventes de l’an dernier aux mêmes jours ne se lisent pas (pas d’écart) : ${esc(V.cErr)}` : ''].filter(Boolean);
    return `<div class="cal-drop">${tete}
      ${V && V.futur ? '<p class="cal-note">Cette gamme n’a pas encore eu lieu l’an d’avant : il n’y a pas de vente à comparer.</p>' : ''}
      ${erreurs.map(e => `<p class="cal-alerte">${e.charAt(0).toUpperCase() + e.slice(1)}.</p>`).join('')}
      ${V && V.vide ? `<p class="cal-note">Aucune vente du magasin sur cette saison l’an dernier${V.pasCommencee ? ' — et elle n’a pas encore commencé cette année' : ', ni cette année'} : le magasin n’était peut-être pas encore ouvert, ou la gamme n’y était pas.</p>` : ''}
      <div class="cal-defil"><table class="cal-t"><thead><tr><th>Catégorie</th><th>Produit</th><th class="n cal-n1">Qté N-1</th><th class="n cal-nn">Qté N</th><th class="n cal-n1">CA TTC N-1</th><th class="n cal-nn">CA TTC N</th><th class="n cal-n1">CA HT N-1</th><th class="n cal-nn">CA HT N</th><th class="n">Marge réalisée N-1</th><th class="n">Marge % N-1</th></tr></thead>
        <tbody>${corps}</tbody>
        ${T ? `<tfoot><tr><td colspan="2">La gamme sur la saison${T.sansMarge ? ` <small>${T.sansMarge} produit${T.sansMarge > 1 ? 's' : ''} sans marge calculable l’an dernier (recette ou prix à vérifier) : hors total de la marge</small>` : ''}</td>
          <td class="n cal-n1">${nf1(T.q)}</td>${totN('q')}<td class="n cal-n1">${eur2(T.ca)}</td>${totN('ca')}<td class="n cal-n1">${eur2(T.caHt)}</td>${totN('caHt')}<td class="n">${eur2(T.marge)}</td><td class="n">${T.margePct != null ? nf1(T.margePct) + ' %' : '—'}</td></tr></tfoot>` : ''}</table></div>
      <p class="cal-src">Ventes du magasin lues dans TF Buddy ; N : cette saison, N-1 : la même saison l’an dernier ; sous chaque chiffre N, l’écart avec N-1${V && V.enCours ? ' aux mêmes jours' : ''}. Marge réalisée = CA HT encaissé − quantité × coût de la recette du jour (un produit vendu aussi en portions ou en variantes : le CA HT × le taux de marge de sa recette).</p></div>`;
  }
  const jourMois = mmjj => /^\d{2}-\d{2}$/.test(mmjj || '') ? (+mmjj.slice(3)) + ' ' + MOIS_C[+mmjj.slice(0, 2) - 1] : '—';
  const debutDe = s => s.recurrente ? jourMois(s.debut) : dLongue(s.debut), finDe = s => s.recurrente ? jourMois(s.fin) : dLongue(s.fin);
  const isoCourt = iso => /^\d{4}-\d{2}-\d{2}/.test(iso || '') ? jourMois(iso.slice(5, 10)) : '—';
  const PHASES_C = { en_cours: 'en cours', a_venir: 'à venir', terminee: 'terminée', sans_date: 'sans date' };

  function calAnnee() {
    const an = st.an, C = st.cal[an], ajd = auj(), cetteAnnee = +ajd.slice(0, 4) === an;
    const moisAuj = cetteAnnee ? +ajd.slice(5, 7) - 1 : -1;
    const fond = `<div class="cal-fond" aria-hidden="true">${MOIS_C.map((m, i) => `<i class="${i % 2 ? 'p' : ''}${i === moisAuj ? ' auj' : ''}"></i>`).join('')}</div>`;
    const trait = cetteAnnee ? `<b class="cal-auj" style="left:${(100 * jourAn(ajd, an) / joursAn(an)).toFixed(2)}%"></b>` : '';
    const piste = barres => `<div class="cal-piste">${fond}${trait}${barres}</div>`;

    const campagnes = C == null ? (st.calErr ? '' : '<div class="db-sk" style="height:56px;margin:6px 0"></div>') : C.length ? C.map(c => {
      const b = barre(c.debut, c.fin, an), on = c.phase === 'en_cours';
      return `<div class="cal-l cal-l--c${on ? ' on' : ''}"><div class="cal-lib"><div><b>${esc(c.nom)}</b>
          <small>${isoCourt(c.debut)} → ${isoCourt(c.fin)} · ${c.reseau ? 'réseau' : 'magasin'} · ${esc(c.type)}</small></div><span class="cal-etat${on ? ' on' : ''}">${PHASES_C[c.phase] || ''}</span></div>
        ${piste(b ? `<span class="cal-b" style="left:${b[0].toFixed(2)}%;width:${b[1].toFixed(2)}%;background:${c.reseau ? 'var(--accent)' : 'var(--prize-ink)'}" title="${esc(c.nom)} · ${isoCourt(c.debut)} → ${isoCourt(c.fin)}">${b[1] > 9 ? `<em>${esc(c.nom)}</em>` : ''}</span>` : '')}</div>`;
    }).join('') : `<p class="mc-mu cal-vide">Pas de campagne datée en ${an}.</p>`;

    const S = st.saisons == null ? null : st.saisons.filter(s => fenetres(s, an).length).sort((x, y) => fenetres(x, an).at(-1)[0].localeCompare(fenetres(y, an).at(-1)[0]));
    const enCours = s => cetteAnnee && fenetres(s, an).some(([d, f]) => d <= ajd && ajd <= f);
    const saisons = S == null ? (st.saisonsErr ? '' : '<div class="db-sk" style="height:120px;margin:6px 0"></div>') : !S.length ? `<p class="mc-mu cal-vide">Aucune gamme saisonnière en ${an}.</p>` : S.map(s => {
      const bs = fenetres(s, an).map(([d, f]) => barre(d, f, an)).filter(Boolean);
      const ouv = st.saisonOuverte === s.id, n = (s.produits || []).length, on = enCours(s), img = saisonImage(s.nom);
      const liste = ouv ? listeSaison(s, img) : '';
      return `<div class="cal-l cal-l--s${on ? ' on' : ''}${ouv ? ' ouv' : ''}">
          <button type="button" class="cal-lib cal-lib--s" data-calsaison="${s.id}" aria-expanded="${ouv}"><img class="cal-ill" src="${esc(img)}" alt="" loading="lazy">
            <div><b>${esc(s.nom)}</b><small>${debutDe(s)} → ${finDe(s)}${on ? ' · <span class="cal-maint">en ce moment</span>' : ''}</small></div>
            <span class="cal-nb">${n} produit${n > 1 ? 's' : ''} <i class="cal-chev" aria-hidden="true">▾</i></span></button>
          ${piste(bs.map(b => `<span class="cal-b cal-b--s" style="left:${b[0].toFixed(2)}%;width:${b[1].toFixed(2)}%" title="${esc(s.nom)} · ${debutDe(s)} → ${finDe(s)}"></span>`).join(''))}
        </div>${liste}`;
    }).join('');

    return `<section class="cal">
      <div class="cal-h"><h3>Le calendrier de l’année</h3>${cetteAnnee ? '<span class="cal-leg"><b class="cal-leg-auj"></b>aujourd’hui</span>' : ''}<span class="sp"></span>
        <span class="cal-an"><button type="button" class="db-btn" data-calan="-1" aria-label="Année précédente">‹</button><b>${an}</b><button type="button" class="db-btn" data-calan="1" aria-label="Année suivante">›</button></span></div>
      <div class="cal-tete"><div class="cal-tete-l"></div><div class="cal-mois">${MOIS_C.map((m, i) => `<span class="${i === moisAuj ? 'auj' : ''}">${m}</span>`).join('')}</div></div>
      <div class="cal-sec">Les campagnes du magasin</div>${campagnes}
      <div class="cal-sec">Les saisons des produits <small>les gammes de TF Buddy, dans l’ordre de l’année · un clic ouvre la liste de leurs produits</small></div>${saisons}
      ${[st.calErr, st.saisonsErr].filter(Boolean).map(e => `<p class="cal-alerte" role="alert">${esc(e)} <button type="button" class="btn btn--sm" data-calrelire>Relire</button></p>`).join('')}
      ${st.produitsLus ? '' : '<p class="cal-alerte">TF Buddy ne rend pas les produits du magasin : le nombre de produits de chaque gamme n’est pas connu.</p>'}
    </section>`;
  }

  function rendre() {
    if (!st.el) { return; }
    const tenu = document.activeElement, cle = tenu && st.el.contains(tenu) && ['calan', 'calsaison'].find(k => tenu.dataset[k]), sel = cle && `[data-${cle}="${tenu.dataset[cle]}"]`;
    st.el.firstElementChild.innerHTML = calAnnee();
    if (sel) { st.el.querySelector(sel)?.focus({ preventScroll: true }); }
  }
  function geste(ev) {
    const an = ev.target.closest('[data-calan]'), s = ev.target.closest('[data-calsaison]');
    if (ev.target.closest('[data-calrelire]')) { chargerAnnee(); chargerSaisons(); rendre(); }
    else if (an) { st.an += +an.dataset.calan; st.saisonOuverte = null; chargerAnnee(); rendre(); }
    else if (s) {
      const id = +s.dataset.calsaison; st.saisonOuverte = st.saisonOuverte === id ? null : id;
      if (st.saisonOuverte) { chargerVentes(st.saisons.find(x => x.id === id)); }
      rendre();
    }
  }

  window.DashCalendrier = {
    /** The calendar, then `o.suite`: the list of the campaigns. */
    racine(shop, o) {
      Object.assign(st, { shop: String(shop), api: o.apiBase, assets: o.assets });
      st.el = document.createElement('div'); st.el.className = 'mm-racine';
      st.el.append(document.createElement('div'), o.suite);
      st.el.addEventListener('click', geste);
      chargerAnnee(); chargerSaisons(); rendre();
      return st.el;
    },
  };
})();
