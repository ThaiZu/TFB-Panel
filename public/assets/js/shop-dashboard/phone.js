/* The shop dashboard on a phone (/pwa): a header with the date, six tabs at the bottom, a sheet « Plus » for the other pages.
   The figures and the tasks are the modules of the computer (figures.js, tasks.js): they read, this file lays out.
   A page of the dashboard opened on a phone gets the same header and the same tabs (cadre). Loaded last. */
(function () {
  'use strict';
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const svg = d => `<svg viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`;
  const ICO = {
    ops: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    exp: '<path d="M5 20V11M11 20V5M17 20v-8M2 20h20"/>',
    ctrl: '<path d="M3 8h4l2-3h6l2 3h4v11H3z"/><circle cx="12" cy="13" r="3.6"/>',
    tach: '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3 6 1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17"/>',
    sem: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    prim: '<circle cx="12" cy="9" r="6"/><path d="M8.6 13.8 7 22l5-3 5 3-1.6-8.2"/>',
    plus: '<path d="M4 7h16M4 12h16M4 17h16"/>',
    relire: '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 5v6h-6"/>',
    retour: '<path d="M15 5l-7 7 7 7"/>',
    commandes: '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2 2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2M9 12h6M9 16h4"/>',
    tournees: '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8zM6 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4M17 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4"/>',
    bureaux: '<path d="M5 21V4h9v17M14 9h5v12M3 21h18M8 8h3M8 12h3M8 16h3"/>',
    produits: '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
    concurrence: '<path d="M12 4v16M7 20h10M4 7h16M4 7l-2.5 6h5zM20 7l-2.5 6h5z"/>',
    boutique: '<path d="M4 9h16v11H4zM3 9l2-5h14l2 5M10 20v-6h4v6"/>',
    redevances: '<path d="M3 7h18v12H3zM3 7l3-4h12l3 4M16 13h.5"/>',
    aide: '<path d="M3 5h18v14H3zM3 6l9 7 9-7"/>',
    horaires: '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>',
    employes: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    reseau: '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>',
    notifications: '<path d="M6 9a6 6 0 0 1 12 0c0 6 2 8 2 8H4s2-2 2-8M10 21h4"/>',
    profil: '<path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8"/>',
    ordinateur: '<path d="M4 4h16v12H4zM2 20h20"/>',
    sortie: '<path d="M10 4H5v16h5M9 12h11M16 8l4 4-4 4"/>',
  };
  const ONGLETS = [['ops', 'Opérationnel'], ['exp', 'Exploitation'], ['ctrl', 'Contrôle'], ['tach', 'Tâches'], ['sem', 'Semaine'], ['prim', 'Primes']];
  const PLUS = [['La journée', [['commandes', 'Commandes'], ['tournees', 'Tournées'], ['bureaux', 'Bureaux']]],
    ['Vendre', [['produits', 'Produits'], ['concurrence', 'Concurrence'], ['boutique', 'Boutique en ligne']]],
    ['L’équipe', [['horaires', 'Planning'], ['employes', 'Employés']]],
    ['Le magasin', [['redevances', 'Redevances'], ['reseau', 'Comparaison du réseau'], ['aide', 'Demande au bureau']]],
    ['Mon compte', [['notifications', 'Notifications'], ['profil', 'Profil'], ['ordinateur', 'Version ordinateur'], ['sortie', 'Se déconnecter']]]];
  const adresses = () => window.DashTfb.adresses;
  const adresse = k => { const u = new URL(adresses().telephone, window.location.href); u.searchParams.set('onglet', k); return u.pathname + u.search; };

  /* The frame: the same on the six tabs and on the other pages */
  function onglets(on, marques) {
    return `<nav class="mb-tabs" aria-label="Pages du téléphone">${ONGLETS.map(([k, l]) => {
      const p = marques && marques[k];
      return `<a href="${esc(adresse(k))}" data-tab="${k}"${on === k ? ' class="on" aria-current="page"' : ''}><i>${svg(ICO[k])}${p && p !== 'n' ? `<b class="pt p${p}"></b>` : ''}</i>${l}</a>`;
    }).join('')}</nav>`;
  }
  const bouton = (act, ico, nom, extra) => `<button type="button" class="mb-ic" data-tel="${act}" aria-label="${nom}"${extra || ''}>${svg(ICO[ico])}</button>`;
  /** The sheet « Plus »: the pages the phone opens besides its tabs. */
  function feuille(host, classique) {
    const d = document.createElement('dialog'); d.className = 'mbp'; d.setAttribute('aria-label', 'Plus');
    d.innerHTML = `<div class="mbp-t"><h2>Plus</h2><button type="button" class="mb-ic" data-tel="fermer" aria-label="Fermer">${svg('<path d="M6 6l12 12M18 6L6 18"/>')}</button></div>`
      + PLUS.map(([g, L]) => `<h3>${g}</h3><div class="mbp-g">${L.map(([k, l]) => `<a href="${esc(adresses()[k])}" data-plus="${k}">${svg(ICO[k])}<span>${l}</span></a>`).join('')}</div>`).join('')
      + `<p class="mbp-pied">Changer un prix, régler la boutique ou l’abonnement se fait à l’ordinateur.${classique ? ` <a href="?classic=1">Version précédente</a>` : ''}</p>`;
    d.addEventListener('click', ev => {
      if (ev.target === d || ev.target.closest('[data-tel=fermer]')) { d.close(); return; }
      const a = ev.target.closest('[data-plus=ordinateur]');
      if (a) { document.cookie = 'app_mode=panel; path=/; max-age=2592000; samesite=Lax'; }
    });
    host.append(d);
    return () => d.showModal();
  }
  /** The shop, or the choice of the shop for whoever follows several. */
  function magasinDans(el) {
    const choix = document.querySelector('[data-sd-shops] details');
    if (choix) { el.replaceChildren(choix); }
  }

  /** The page of another module on a phone: a way back, its title, and the tabs. */
  function cadre(titre) {
    const host = window.DashTfb.host, tete = document.createElement('header');
    tete.className = 'mb-hd';
    tete.innerHTML = `<div class="l1"><a class="mb-ic" href="${esc(adresses().telephone)}" aria-label="Retour au tableau de bord">${svg(ICO.retour)}</a><h1 class="t">${esc(titre)}</h1>${bouton('plus', 'plus', 'Plus', ' aria-haspopup="dialog"')}</div>`;
    host.prepend(tete); host.insertAdjacentHTML('beforeend', onglets('', null));
    const ouvrir = feuille(host, false);
    tete.querySelector('[data-tel=plus]').addEventListener('click', ouvrir);
  }

  /* The six tabs */
  const F = window.DashChiffres && window.DashChiffres.interne, K = window.DashTaches && window.DashTaches.interne;
  if (!F || !K) { window.DashTelephone = { cadre }; return; }
  const { S, AUJ, iso, nf, fE, fU, fP, fS, fN, fSP, fD, sensDe, opMin } = F;
  const T = { onglet: 'ops', date: AUJ, el: {}, vu: {}, o: null, host: null };

  /** Where a figure stands: v good, o to watch, r to take up again, n nothing to judge. One place for every limit. */
  const MA = {
    ca: p => p == null ? 'n' : (p >= 100 ? 'v' : (p >= 90 ? 'o' : 'r')),
    net: p => p == null ? 'n' : (p >= 15 ? 'v' : (p >= 5 ? 'o' : 'r')),
    mat: (p, s) => p == null || s == null ? 'n' : (p <= s ? 'v' : (p <= s + 10 ? 'o' : 'r')),
    poub: p => p == null ? 'n' : (p <= 1.5 ? 'v' : (p <= 3 ? 'o' : 'r')),
    ctrl: (r, t) => !t ? 'n' : (r >= t ? 'v' : (r / t >= 0.8 ? 'o' : 'r')),
    cli: (n, j7) => n == null || !j7 ? 'n' : (n >= 0.95 * j7 ? 'v' : (n >= 0.85 * j7 ? 'o' : 'r')),
  };
  const pire = L => L.includes('r') ? 'r' : (L.includes('o') ? 'o' : (L.includes('v') ? 'v' : 'n'));
  const pl = (n, mot) => fN(n) + ' ' + mot + (Math.abs(n) > 1 ? 's' : '');
  const seuil = (d, k) => d && d.seuils && d.seuils[k] != null ? +d.seuils[k] : null;
  function tuile(t) {
    const tag = t.ouvre ? 'button type="button"' : t.vue ? `a href="${esc(adresses()[t.vue])}"` : 'div';
    return `<${tag} class="ma-t"${t.ouvre ? ` data-${t.ouvre}="1" aria-expanded="${!!t.ouvert}"` : ''}><span class="k"><i class="pt p${t.pt}"></i>${t.k}</span><span class="v">${t.v}</span>${t.s ? `<span class="s">${t.s}</span>` : ''}${t.ouvre || t.vue ? `<span class="ch" aria-hidden="true">${t.ouvert ? '▴' : '›'}</span>` : ''}</${tag.split(' ')[0]}>`;
  }
  /** Equal tiles over the full width; an opened one shows its detail under the grid. */
  const grille = L => `<div class="ma-g${L.length % 2 ? ' g3' : ''}">${L.map(tuile).join('')}</div>${L.filter(t => t.ouvert).map(t => `<div class="ma-tir">${t.tir()}</div>`).join('')}`;
  const attente = n => `<div class="ma-g">${Array.from({ length: n }, () => '<div class="ma-t"><div class="db-sk" style="width:55%"></div><div class="db-sk" style="height:22px;margin:8px 0 6px;width:70%"></div></div>').join('')}</div>`;
  const refus = t => `<div class="db-err">${esc(t)} <button type="button" class="db-btn" data-recharger="1">Relire</button></div>`;

  /* Opérationnel */
  function duel(D) {
    const { now, JD, m, tk } = D;
    if (!m) { return ''; }
    const B = F.opDuelBase(D), j7 = B.j7, jl = esc(B.jourNom.slice(0, 3)) + '.' + (j7 ? ' ' + fD(j7.date) : ''), ref = m.refTickets != null;
    const ec = d => d == null ? '<span class="eq">—</span>' : `<span class="${sensDe(d)}">${fSP(d)}</span>`;
    const L = [['Clients', fN(tk), j7 ? fN(j7.tickets) : '—', ec(B.dTk), ref ? fN(m.refTickets) : ''],
      [B.panBase === 'comptoir' ? 'Panier comptoir' : 'Panier', B.panA != null ? fU(B.panA) : '—', B.pan7 != null ? fU(B.pan7) : '—', ec(B.dPan), '']];
    const note = [j7 ? jl + (j7.moment ? ' à ' + esc(j7.moment) : ', la journée') : 'pas de ventes lues le ' + esc(B.jourNom) + ' d’avant',
      ref ? 'réf. : ' + esc((JD.reference && JD.reference.libelle) || 'la moyenne des derniers mêmes jours') + ', la journée' : ''].filter(Boolean).join(' · ');
    return `<div class="db-card op-bloc op-dm"><div class="ct"><span class="op-h2">Face à ${esc(B.jourNom)} dernier</span></div>
      <table><thead><tr><th></th><th>${now == null ? 'Jour' : 'Auj.'}</th><th>${jl}</th><th>écart</th>${ref ? '<th>réf.</th>' : ''}</tr></thead>
      <tbody>${L.map(r => `<tr><td>${r[0]}</td><td class="a">${r[1]}</td><td class="b">${r[2]}</td><td class="d">${r[3]}</td>${ref ? `<td class="r">${r[4]}</td>` : ''}</tr>`).join('')}</tbody></table>
      <div class="op-dm-n">${note}</div></div>`;
  }
  /** The team over the day: one thin bar per person, and the line of now. A bar opens its person. */
  function journee(D) {
    const { now, m, planning } = D, enPoste = now == null ? 0 : planning.filter(p => opMin(p.debut) <= now && now < opMin(p.fin)).length;
    const tete = `<div class="ct"><span class="op-h2">La journée</span><span class="db-mini">${m && m.planningHeures ? nf(m.planningHeures, 1) + ' h au planning' : ''}${now != null && planning.length ? ' · ' + fN(enPoste) + ' en poste' : ''}</span></div>`;
    const pts = planning.flatMap(p => [opMin(p.debut), opMin(p.fin)]);
    if (!pts.length) { return `<div class="db-card op-bloc">${tete}<div class="db-mini op-rien">${m ? 'Aucun planning pour ce jour.' : 'Lecture…'}</div></div>`; }
    const h0 = Math.floor(Math.min(...pts) / 60), h1 = Math.max(h0 + 1, Math.ceil(Math.max(...pts) / 60));
    const x = mn => Math.max(0, Math.min(100, 100 * (mn / 60 - h0) / (h1 - h0))), pas = h1 - h0 > 12 ? 3 : 2, axe = [];
    for (let hh = h0; hh <= h1; hh += pas) { axe.push(`<span style="left:${x(hh * 60).toFixed(2)}%">${hh} h</span>`); }
    const barres = planning.slice().sort((a, b) => opMin(a.debut) - opMin(b.debut)).map(p => {
      const d = opMin(p.debut), f = opMin(p.fin), nom = p.nom || (p.postes || []).join(', ');
      const cls = now == null ? 'jr' : (d <= now && now < f ? 'ici' : (f <= now ? 'fini' : 'av'));
      const etat = { ici: 'en poste', fini: 'fini', av: 'arrive à ' + p.debut, jr: 'au planning' }[cls];
      return `<div class="jm-l"><i class="${cls}" style="left:${x(d).toFixed(2)}%;width:${(x(f) - x(d)).toFixed(2)}%"><b data-eqsel="${esc(p.nom || '')}" title="${esc(nom)} · ${esc(p.debut)}–${esc(p.fin)} · ${esc(etat)}">${esc(nom)}</b></i></div>`;
    }).join('');
    const tn = now != null && now >= h0 * 60 && now <= h1 * 60 ? `<span class="jm-now" style="left:${x(now).toFixed(2)}%"></span>` : '';
    return `<div class="db-card op-bloc">${tete}<div class="jm"><div class="jm-ax">${axe.join('')}</div><div class="jm-z">${tn}${barres}</div></div>
      <button type="button" class="op-eqm" data-eqouvre aria-expanded="${!!S.eqOuvert}"><span>L’équipe du jour</span><span aria-hidden="true">${S.eqOuvert ? '▴' : '›'}</span></button></div>${S.eqOuvert ? F.opEquipe(D) : ''}`;
  }
  function pageOps() {
    const D = F.opDonnees(), errU = S.err[F.cleOpSuivi()];
    const vitrine = D.U ? F.opVitrine(D, true)
      : `<div class="db-card op-bloc"><div class="ct"><span class="op-h2">La vitrine</span></div><div class="op-rien">${errU ? `<span class="db-mini">${esc(errU)}</span>` : F.opSk()}</div></div>`;
    return `<div class="op-mob">${F.opDuelSplit(D)}${duel(D)}${F.opDuelHeures(D)}${F.benchHtml(true)}${vitrine}${journee(D)}
      <div class="op-stock">${S.aux['stock|' + S.shop] ? F.rendStock() : S.err['stock|' + S.shop] ? '' : '<div class="db-stbar"><span class="t">Stock<small>lecture de l’inventaire…</small></span></div>'}</div></div>`;
  }

  /* Exploitation */
  function points(m, d) {
    const auj = S.date === AUJ, att = m.objectifJour && m.ca != null ? 100 * m.ca / m.objectifJour : null;
    const enCours = auj && m.projectionPart != null && m.projectionPart < 100, proj = enCours && m.projectionAtteinte != null ? 100 * m.projectionAtteinte : null;
    const I = F.invData(), niv = { ok: 'v', orange: 'o', rouge: 'r', noir: 'r' }[F.persNiveau(m.labourPct, d.seuils)] || 'n';
    return [
      ['le chiffre', att != null && att >= 100 ? 'v' : (enCours ? MA.ca(proj) : (auj ? 'n' : MA.ca(att)))],
      ['le résultat', auj || m.net == null ? 'n' : MA.net(m.netPct)],
      ['les clients', MA.cli(m.tickets, m.j7 && m.j7.tickets)],
      ['la matière', MA.mat(m.coutMatierePct, seuil(d, 'food'))],
      ['le personnel', auj ? 'n' : niv],
      ['la poubelle', !I || !I.lu ? 'n' : (!I.declare ? (auj ? 'n' : 'o') : MA.poub(m.ca ? 100 * I.cout / m.ca : null))],
    ];
  }
  function heros(kick, chip, cls, chiffre, clsChiffre, mot, sous, suite) {
    return `<div class="db-card ma-hero"><div class="top"><span class="kick">${kick}</span><span class="chip ${cls}">${chip}</span></div>
      <div class="big"><b class="${clsChiffre}">${chiffre}</b><span>${mot}</span></div>${sous ? `<div class="sub">${sous}</div>` : ''}${suite}</div>`;
  }
  function pageExp() {
    const cle = 'jourM|' + S.date, d = S.aux[cle], m = F.magasin(d);
    if (!m) { return S.err[cle] ? refus(S.err[cle]) : attente(4); }
    const L = points(m, d), pb = L.filter(p => p[1] === 'r' || p[1] === 'o'), vert = L.filter(p => p[1] === 'v').length, auj = S.date === AUJ;
    const cls = pb.some(p => p[1] === 'r') ? 'ko' : (pb.length ? 'wa' : (vert ? 'ok' : 'mu'));
    const chip = pb.length ? pl(pb.length, 'point') + ' à surveiller' : (!vert ? 'pas encore jugé' : (vert < L.length ? 'rien à signaler' : 'tout est au vert'));
    const sous = [pb.length ? 'à surveiller : ' + pb.map(p => p[0]).join(', ') : '', auj ? 'la journée continue' : ''].filter(Boolean).join(' · ');
    const I = F.invData(), C = F.canauxData(), web = C && C.jour ? C.jour.webshop : null;
    const tuiles = [
      { k: 'Invendus', pt: L[5][1], ouvre: 'invdrop', ouvert: S.invOuvert, tir: () => F.invCarte(true),
        v: !I ? '…' : (I.declare ? fE(I.cout) : '0 €'), s: !I ? 'lecture…' : (!I.lu ? 'TF Buddy ne répond pas' : (I.declare ? pl(I.pieces, 'pièce') + (m.ca ? ' · ' + fP(100 * I.cout / m.ca) + ' du chiffre' : '') : (auj ? 'se déclarent à la fermeture' : 'rien déclaré'))) },
      { k: 'Comptoir', pt: 'n', vue: 'commandes', v: fE(m.caComptoir != null ? m.caComptoir : m.ca),
        s: [m.caPro != null ? 'pro ' + fE(m.caPro) : '', web != null ? 'web ' + fE(web) : ''].filter(Boolean).join(' · ') },
    ];
    return heros('Le résultat du jour', chip, cls, m.net == null ? '—' : fS(m.net), m.net == null ? '' : MA.net(m.netPct),
      m.net == null ? esc(m.motifNet || 'calcul incomplet') : fP(m.netPct) + ' des ventes' + (m.provisoire ? ' · provisoire' : ''), sous, F.cascade(m, d))
      + grille(tuiles) + `<div class="ma-large">${F.jourPieces(m, d, S.st[F.cleSt()]).categories}</div>`;
  }

  /* Semaine */
  /** A day against its goal; today, under it, is not judged yet. */
  const jourCA = j => !j.objectif ? 'n' : (j.date === AUJ && j.ca < j.objectif ? 'n' : MA.ca(100 * j.ca / j.objectif));
  const nomJour = j => String(j.court || fD(j.date)).replace(/\s+\d+$/, '');
  function herosSem(m, J, att) {
    const V = J.filter(j => !j.ferme || j.ca != null), e = m.ecart, dernier = J.filter(j => j.passe && !j.ferme && j.ca != null).pop();
    const cls = e == null ? 'mu' : (e >= 0 ? 'ok' : (att >= 90 ? 'wa' : 'ko')), chip = e == null ? 'en lecture' : (e >= 0 ? 'en avance' : (att >= 90 ? 'à moins de 10 %' : 'en retard'));
    const mx = Math.max(1, ...V.map(j => Math.max(j.ca || 0, j.objectif || 0))) * 1.06, h = v => (100 * v / mx).toFixed(1) + '%';
    const cols = V.map(j => {
      const fait = j.passe && j.ca != null;
      return `<div>${fait && j.objectif ? `<span class="p">${nf(Math.round(100 * j.ca / j.objectif), 0)}</span>` : ''}${fait ? `<i class="${jourCA(j)}" style="height:${h(j.ca)}"></i>` : (j.objectif ? `<i class="av" style="height:${h(j.objectif)}"></i>` : '')}${j.objectif ? `<b style="bottom:${h(j.objectif)}"></b>` : ''}</div>`;
    }).join('');
    const col = `style="grid-template-columns:repeat(${V.length || 1},minmax(0,1fr))"`;
    return heros('Chiffre de la semaine' + (dernier ? ' · au ' + esc(fD(dernier.date)) : ''), chip, cls, e == null ? '…' : fS(e), cls, e == null ? 'la semaine' : 'sur l’objectif à ce jour',
      [fE(m.realise != null ? m.realise : m.ca) + (m.attendu ? ' / ' + fE(m.attendu) : ''), att != null ? fP(att) + ' de l’objectif' : '', m.tickets ? fN(m.tickets) + ' clients' : ''].filter(Boolean).join(' · '),
      `<div class="ma-wk" ${col}>${cols}</div><div class="ma-wk-ax" ${col}>${V.map(j => `<span${j.date === AUJ ? ' class="auj"' : ''}>${esc(nomJour(j))}</span>`).join('')}</div>
      <div class="ma-leg"><span><i class="v"></i>tenu</span><span><i class="o"></i>à moins de 10 %</span><span><i class="r"></i>en dessous</span><span><i class="t"></i>objectif</span></div>`);
  }
  /** Day by day: the mandatory tasks handed in, and the waste. */
  function damier(J) {
    const SJ = S.aux['semJ|' + F.bornes()[0]], err = S.err['semJ|' + F.bornes()[0]], X = {}; ((SJ && SJ.jours) || []).forEach(x => { X[x.date] = x; });
    const cell = (c, v, t) => `<td class="${c}"${t ? ` title="${esc(t)}"` : ''}>${v}</td>`, vide = SJ || err ? '—' : '…';
    const ligne = (lib, f) => `<tr><th scope="row">${lib}</th>${J.map(j => !j.passe || j.ferme ? cell('f', j.ferme ? '×' : '·') : f(j, X[j.date] || {})).join('')}</tr>`;
    return `<div class="ma-dam"><table><thead><tr><th></th>${J.map(j => `<th scope="col"${j.date === AUJ ? ' class="auj"' : ''}>${esc(j.court || fD(j.date)).replace(' ', '<br>')}</th>`).join('')}</tr></thead><tbody>`
      + ligne('Tâches', (j, x) => { const c = x.controles; return !c ? cell('n', vide) : !c.total ? cell('n', '—') : cell(j.date === AUJ && c.rendus < c.total ? 'n' : MA.ctrl(c.rendus, c.total), c.rendus + '/' + c.total, [...c.manquent, ...c.sansPhotoNoms.map(n => n + ' (sans photo)')].join(', ')); })
      + ligne('Poubelle', (j, x) => { const p = x.poubelle; return !p ? cell('n', vide) : !p.pieces ? cell('n', '0') : cell(j.date === AUJ ? 'n' : MA.poub(j.ca ? 100 * p.cout / j.ca : null), nf(Math.round(p.cout), 0) + ' €', pl(p.pieces, 'pièce')); })
      + `</tbody></table><div class="ma-leg"><span><i class="v"></i>bon</span><span><i class="o"></i>à surveiller</span><span><i class="r"></i>à reprendre</span><span><i class="n"></i>rien ou en cours</span></div>${err ? `<div class="db-mini">${esc(err)}</div>` : ''}</div>`;
  }
  function pointsSem(m, d) {
    const realise = m.realise != null ? m.realise : m.ca, base = m.realiseHt || realise;
    return { att: m.attendu ? 100 * realise / m.attendu : null, net: MA.net(m.net != null && base ? 100 * m.net / base : null), base, mat: MA.mat(m.coutMatierePct, seuil(d, 'food')), poub: MA.poub(m.invendus == null ? null : m.invendusPct) };
  }
  function pageSem() {
    const cle = F.cleRes(), d = S.res[cle], m = F.magasin(d);
    if (!m) { return S.err[cle] ? refus(S.err[cle]) : attente(4); }
    const J = Array.isArray(m.jours) ? m.jours : [], P = pointsSem(m, d), pan = F.panDe(m), s = seuil(d, 'food');
    return herosSem(m, J, P.att) + damier(J) + grille([
      { k: 'Résultat', pt: P.net, v: m.net != null ? fS(m.net) : '—', s: m.net != null ? (P.base ? fP(100 * m.net / P.base) + ' des ventes' : '') : esc(m.motifNet || 'calcul incomplet') },
      { k: 'Matière', pt: P.mat, v: fP(m.coutMatierePct), s: s != null ? 'seuil ' + fP(s) : '' },
      { k: 'Invendus', pt: P.poub, ouvre: 'invdrop', ouvert: S.invOuvert, tir: () => F.invCarte(true), v: m.invendus != null ? fE(m.invendus) : '—',
        s: m.invendusPieces != null ? pl(m.invendusPieces, 'pièce') + (m.invendusPct != null ? ' · ' + fP(m.invendusPct) : '') : 'rien déclaré' },
      { k: 'Panier', pt: 'n', v: pan.v != null ? fU(pan.v) : '—', s: pan.base === 'comptoir' ? 'hors clients pro' : (pan.base === 'total' ? 'clients pro compris' : '') },
    ]);
  }

  /* Contrôle */
  function comptes() {
    const L = K.cqListe(); if (!L) { return null; }
    const n = c => L.filter(x => x.e.c === c).length, ko = n('ko'), mu = n('mu');
    return { L, ko, mu, r: L.length - ko - mu };
  }
  function pageCtrl() {
    const C = comptes(), auj = K.S.date === AUJ, err = K.S.err[K.cleTJ(K.S.date)];
    let h = '';
    if (!C) { h = err ? refus(err) : attente(2); }
    else if (!C.L.length) { h = '<div class="db-card op-rien">Aucun contrôle en photo ce jour.</div>'; }
    else {
      const cel = (k, v, s, coul) => `<div><span class="k">${k}</span><b${coul ? ` style="color:${coul}"` : ''}>${v}</b><small>${s}</small></div>`;
      const court = x => K.cqNom(x).replace(/^(Comptoir|CQ) · /, '');
      h = `<div class="db-card cq-jm"><div class="g">${cel('Rendues', C.r + '/' + C.L.length, C.r === C.L.length ? 'toutes' : 'avec leur photo', K.tjCouleur(K.tjPct(C.r, C.L.length)))}${cel(auj ? 'À rendre' : 'Pas rendues', C.ko, auj ? 'encore' : 'ce jour', C.ko && !auj ? 'var(--stop)' : '')}${cel('Sans photo', C.mu, 'cochées', C.mu ? 'var(--prize)' : '')}</div></div>
        <div class="ma-car">${C.L.map(x => `<button type="button" class="db-cqc" data-cqvoir="${esc(x.taskId)}">${K.cqPhoto(x, { court: true, heure: false })}<span class="n">${esc(court(x))}</span><span class="m">${x.e.c === 'ko' ? (auj ? 'à rendre' : 'pas rendue') : esc(K.cqQuand(x.faitLe))}</span></button>`).join('')}</div>`;
    }
    return h + `<div class="ma-rc">${[['reclamation', 'Réclamation'], ['aide', 'Demande au bureau'], ['inventaire', 'Inventaire']].map(([k, l]) => `<a href="${esc(adresses()[k])}">${l}</a>`).join('')}</div>${K.annonceControle}`;
  }

  /* The modules: figures for three tabs, tasks for two; one on the screen at a time, the other keeps its readings */
  const MODULE = { ops: 'fig', exp: 'fig', sem: 'fig', ctrl: 'tac', tach: 'tac', prim: 'prim' };
  const suivre = { date: d => { T.date = d; entete(); }, apres: () => barre() };
  function monter(q) {
    const o = Object.assign({}, T.o, { date: T.date });
    if (q === 'fig') {
      return window.DashChiffres.racine(T.o.shop, Object.assign(o, { vue: T.onglet === 'sem' ? 'semaine' : 'ops', tel: Object.assign({ page: () => `<div class="ma">${T.onglet === 'sem' ? pageSem() : T.onglet === 'exp' ? pageExp() : pageOps()}</div>` }, suivre) }));
    }
    if (q === 'tac') {
      return window.DashTaches.racine(T.o.shop, Object.assign(o, { tel: Object.assign({ vue: () => T.onglet, page: () => T.onglet === 'tach' ? `<div class="tj-mob">${K.rendTachesMag(true)}</div>` : `<div class="ma">${pageCtrl()}</div>` }, suivre) }));
    }
    return window.DashApercus.racine('primes', adresses());
  }
  /** What another tab moved or left behind: the date, the readings of its page, and the day in progress after two minutes. */
  function rattraper(q) {
    const M = { fig: F, tac: K }[q]; if (!M) { return; }
    if (q === 'fig') { M.S.vue = T.onglet === 'sem' ? 'semaine' : 'ops'; }
    if (M.S.date !== T.date) { M.changerDate(T.date); return; }
    M.charger(T.date === AUJ && Date.now() - (T.vu[q] || 0) > 120000);
  }
  function montrer(onglet) {
    T.onglet = onglet;
    const q = MODULE[onglet], u = new URL(window.location.href);
    if (onglet === 'ops') { u.searchParams.delete('onglet'); } else { u.searchParams.set('onglet', onglet); }
    window.history.replaceState(null, '', u);
    if (T.el[q]) { T.zone.replaceChildren(T.el[q]); rattraper(q); } else { T.el[q] = monter(q); T.zone.replaceChildren(T.el[q]); }
    T.vu[q] = Date.now();
    entete(); barre(); window.scrollTo({ top: 0, behavior: 'instant' });
  }

  function entete() {
    const sem = T.onglet === 'sem', t = new Date(T.date + 'T12:00:00');
    let lib, fin = T.date >= AUJ;
    if (sem) {
      const du = new Date(t); du.setDate(t.getDate() - (t.getDay() + 6) % 7); const au = new Date(du); au.setDate(du.getDate() + 6);
      lib = 'du ' + fD(iso(du)) + ' au ' + fD(iso(au)); fin = iso(au) >= AUJ;
    } else { lib = (T.date === AUJ ? 'aujourd’hui · ' : '') + t.toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long' }); }
    T.pas.hidden = T.onglet === 'prim';
    T.pas.querySelector('b').textContent = lib;
    T.pas.querySelector('[data-tel=suivant]').disabled = fin;
    T.tete.querySelector('[data-tel=relire]').hidden = T.onglet === 'prim';
  }
  /** The colour of each tab: what is already known, nothing is read for it. */
  function barre() {
    const P = {}, cle = 'jourM|' + T.date, d = S.aux[cle], m = F.magasin(d);
    if (m && S.vue === 'ops' && S.date === T.date) { P.exp = pire(points(m, d).map(p => p[1])); }
    if (S.vue === 'semaine') { const ds = S.res[F.cleRes()], ms = F.magasin(ds); if (ms) { const s = pointsSem(ms, ds); P.sem = pire([MA.ca(s.att), s.net, s.mat, s.poub]); } }
    const C = T.el.tac && K.S.date === T.date ? comptes() : null;
    if (C && C.L.length) { P.ctrl = C.ko + C.mu === 0 ? 'v' : (T.date === AUJ ? 'o' : MA.ctrl(C.r, C.L.length)); }
    // Only the marks change: the tab that holds the focus keeps it.
    T.nav.querySelectorAll('[data-tab]').forEach(a => {
      const k = a.dataset.tab, on = k === T.onglet, i = a.querySelector('i'), p = P[k] && P[k] !== 'n' ? P[k] : '';
      a.classList.toggle('on', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); }
      const b = i.querySelector('b'); if (b) { b.remove(); }
      if (p) { i.insertAdjacentHTML('beforeend', `<b class="pt p${p}"></b>`); }
    });
  }
  function pas(n) {
    const t = new Date(T.date + 'T12:00:00'); t.setDate(t.getDate() + n * (T.onglet === 'sem' ? 7 : 1));
    const d = iso(t) > AUJ ? AUJ : iso(t); if (d === T.date) { return; }
    const M = { fig: F, tac: K }[MODULE[T.onglet]]; if (M) { M.changerDate(d); }
  }

  window.DashTelephone = {
    cadre,
    /** o: onglet, date, nomShop, apiBase, aller. */
    racine(shop, o) {
      const el = document.createElement('div'); el.className = 'mb';
      Object.assign(T, { o: Object.assign({}, o, { shop }), onglet: MODULE[o.onglet] ? o.onglet : 'ops', date: o.date && o.date <= AUJ ? o.date : AUJ, el: {}, vu: {} });
      el.innerHTML = `<header class="mb-hd"><div class="l1"><div class="t">${esc(o.nomShop)}</div>${bouton('plus', 'plus', 'Plus', ' aria-haspopup="dialog"')}${bouton('relire', 'relire', 'Relire')}</div>
        <div class="ma-d"><button type="button" data-tel="avant" aria-label="Précédent">‹</button><b aria-live="polite"></b><button type="button" data-tel="suivant" aria-label="Suivant">›</button></div></header>
        <div class="mb-sc"></div>${onglets(T.onglet, null)}`;
      Object.assign(T, { tete: el.querySelector('.mb-hd'), pas: el.querySelector('.ma-d'), zone: el.querySelector('.mb-sc'), nav: el.querySelector('.mb-tabs') });
      magasinDans(el.querySelector('.t'));
      const ouvrir = feuille(el, true);
      el.addEventListener('click', ev => {
        const b = ev.target.closest('[data-tel],[data-tab]'); if (!b) { return; }
        if (b.dataset.tab) {
          if (ev.ctrlKey || ev.metaKey || ev.shiftKey) { return; }
          ev.preventDefault(); if (b.dataset.tab !== T.onglet) { montrer(b.dataset.tab); } else { window.scrollTo({ top: 0, behavior: 'smooth' }); }
          return;
        }
        ({ plus: ouvrir, avant: () => pas(-1), suivant: () => pas(1), relire: () => { const M = { fig: F, tac: K }[MODULE[T.onglet]]; if (M) { M.charger(true); T.vu[MODULE[T.onglet]] = Date.now(); } } }[b.dataset.tel] || (() => {}))();
      });
      // An application left open overnight: the next day is a new page.
      const aujourdhui = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Brussels', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
      document.addEventListener('visibilitychange', () => { if (!document.hidden && aujourdhui() !== AUJ) { window.location.reload(); } });
      montrer(T.onglet);
      return el;
    },
  };
})();
