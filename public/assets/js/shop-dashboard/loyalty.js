/* Loyalty: the clients recognised at the till, by profile, and the loyalty cards. Read only.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js, the view « Fidélité »); panel.js gives it its connection. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const $ = document.createElement('div');
  const S = { shop: null, nom: '', api: '', tabs: {}, aux: {}, enCours: {}, err: {},
    fdOnglet: 'p', fdProfil: null, fdT: 30, fdPer: 'mois', fdPub: 'p', fdCF: 'tous', fdCQ: '', fdCarte: null, fdClient: null, fdListe: false, fdQ: '' };

  const nf = (n, d) => Number(n).toLocaleString('fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d });
  const fU = n => n == null ? '—' : nf(n, 2) + ' €';
  const fP = n => n == null ? '—' : nf(n, 1) + ' %';
  const fP0 = n => n == null ? '—' : nf(Math.round(n), 0) + ' %';
  const iso = d => d.toISOString().slice(0, 10);
  function acMontrer(el) {
    if (!el) { return; }
    const doux = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    el.style.scrollMarginTop = '16px';
    el.scrollIntoView({ behavior: doux ? 'smooth' : 'auto', block: 'start' });
    el.classList.remove('ac-vu'); void el.offsetWidth; el.classList.add('ac-vu');
    clearTimeout(el._acT); el._acT = setTimeout(() => el.classList.remove('ac-vu'), 1800);
  }
  function cleFD() { return 'fd|' + S.shop; }
  function cleFDCA() { return 'fdca|' + S.shop + '|' + S.fdPer; }
  function cleFDK() { return 'fdk|' + S.shop + '|' + S.fdClient; }
  function cleFDT() { return 'fdt|' + S.shop + '|' + S.fdT; }
  function cleFDC() { return 'fdc|' + S.shop + '|' + S.fdClient; }
  const FD_JOURS = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
  const FD_MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  function fdRadar(series, axes, taille, maxv) {
    const K = Object.keys(axes), n = K.length, cx = taille / 2, R = taille / 2 - 72, mx = maxv || 100;
    const ang = i => -Math.PI / 2 + 2 * Math.PI * i / n;
    const pt = (i, f) => (cx + R * f * Math.cos(ang(i))).toFixed(1) + ',' + (cx + R * f * Math.sin(ang(i))).toFixed(1);
    let h = '';
    [0.25, 0.5, 0.75, 1].forEach(f => { h += `<polygon points="${K.map((k, i) => pt(i, f)).join(' ')}" fill="none" stroke="var(--color-border-tertiary)"/>`; });
    K.forEach((k, i) => {
      const c = Math.cos(ang(i)), sn = Math.sin(ang(i));
      h += `<line x1="${cx}" y1="${cx}" x2="${pt(i, 1).split(',')[0]}" y2="${pt(i, 1).split(',')[1]}" stroke="var(--color-border-tertiary)"/>`;
      h += `<text x="${(cx + (R + 12) * c).toFixed(1)}" y="${(cx + (R + 12) * sn + (sn < -0.5 ? -4 : sn > 0.5 ? 12 : 4)).toFixed(1)}" font-size="11" text-anchor="${Math.abs(c) < 0.3 ? 'middle' : (c > 0 ? 'start' : 'end')}" fill="var(--color-text-muted)">${esc(axes[k])}</text>`;
    });
    series.filter(x => x && x.v).forEach(x => {
      h += `<polygon points="${K.map((k, i) => pt(i, Math.min(mx, Math.max(2, x.v[k] || 0)) / mx)).join(' ')}" fill="${x.c}" fill-opacity="${x.fond}" stroke="${x.c}" stroke-width="${x.w}" stroke-linejoin="round"/>`;
    });
    return `<svg viewBox="0 0 ${taille} ${taille}" class="fd-radar" role="img">${h}</svg>`;
  }
  const fdDepuis = j => j == null ? '—' : (j === 0 ? 'aujourd’hui' : (j === 1 ? 'hier' : 'il y a ' + j + ' j'));
  function fdLegende(a, b) { return `<div class="fd-leg"><span><i style="background:${a.c}"></i>${esc(a.lib)}</span><span><i style="background:var(--color-text-muted)"></i>${esc(b)}</span></div>`; }
  const FD_ECHELLE = [[0, 'stop', 'faible'], [20, 'prize', 'moyenne'], [50, 'green', 'bonne']];
  const FD_ECH_C = { stop: 'var(--stop)', prize: 'var(--prize)', green: 'var(--green)' };
  function fdScan(d) {
    const max = 90;
    const bande = v => FD_ECHELLE.reduce((b, x) => (v >= x[0] ? x : b), FD_ECHELLE[0]);
    const J = d.jour || {}, v = J.part == null ? 0 : J.part, pos = Math.min(v, max) / max * 100;
    const segs = FD_ECHELLE.map((x, i) => { const fin = i + 1 < FD_ECHELLE.length ? FD_ECHELLE[i + 1][0] : max;
      return `<i style="left:${x[0] / max * 100}%;width:${(fin - x[0]) / max * 100}%;background:${FD_ECH_C[x[1]]}" title="${x[0]} à ${fin} % : ${x[2]}"></i>`; }).join('');
    const reperes = FD_ECHELLE.map(x => x[0]).concat([max]).map(n => `<span style="left:${n / max * 100}%">${n} %</span>`).join('');
    const autres = [['mois', 'Ce mois-ci', d.mois], ['memoire', '90 jours', d.memoire]].filter(x => x[2] && x[2].part != null);
    const marques = autres.map(x => `<em class="fd-scan-m" style="left:${Math.min(x[2].part, max) / max * 100}%" title="${x[1]} : ${nf(x[2].part, 1)} %"></em>`).join('');
    const lev = autres.map(x => { const b = bande(x[2].part);
      return `<span class="chr-lh">${x[1]} ${nf(x[2].part, 1)} %<span class="chr-et fd-scan-et"><i class="ac-ic ac-${b[1]}" aria-hidden="true"></i>${b[2]}</span></span><span>${nf(x[2].identifies, 0)} sur ${nf(x[2].tickets, 0)} tickets</span>`; }).join('');
    const B = bande(v);
    return chrResume({ aria: 'Résumé de la fidélité',
      v: J.part == null ? '—' : nf(v, 1) + ' %', et: J.part == null ? null : { sig: B[1], mot: B[2] },
      q: 'des tickets d’aujourd’hui ont un client scanné', q2: `${nf(J.identifies || 0, 0)} tickets sur ${nf(J.tickets || 0, 0)} à l’heure qu’il est`,
      jauge: `<div class="fd-scan-e"><div class="fd-scan-b">${segs}${marques}<em style="left:${pos}%" title="Aujourd’hui : ${nf(v, 1)} %"></em></div><div class="fd-scan-r">${reperes}</div></div>`,
      meta: 'sous 20 % faible · 20 à 50 % moyenne · 50 % et plus bonne' + (marques ? ' · les traits fins : le mois et les 90 jours' : ''), lev }).replace('class="db-card chr"', 'class="db-card chr fd-scan"');
  }
  function fdTendance(choisi) {
    const k = cleFDT(), t = S.aux[k];
    const bascule = `<span class="fd-tg">${[30, 90, 180].map(n => `<button type="button" data-fdt="${n}" class="${S.fdT === n ? 'on' : ''}">${n} j</button>`).join('')}</span>`;
    let corps;
    if (S.err[k] || (t && t.error)) { corps = `<p class="fd-note">Tendance indisponible : ${esc(S.err[k] || t.error)}</p>`; }
    else if (!t) { corps = '<div class="db-attente">Lecture de la tendance…</div>'; }
    else {
      const P = (t.points || []).map(x => ({ d: x.date, n: (x.parProfil || {})[choisi.id] || 0 }));
      const a = P.length ? P[0].n : 0, b = P.length ? P[P.length - 1].n : 0, dv = b - a;
      const pct = a > 0 ? Math.round(100 * dv / a) : null;
      const sens = dv > 0 ? 'mt' : dv < 0 ? 'bs' : 'eg';
      const W = 360, H = 230, g = 34, dr = 12, hb = 26, ht = 14;
      const mx = Math.max(4, ...P.map(x => x.n)) * 1.15;
      const X = i => g + (W - g - dr) * (P.length > 1 ? i / (P.length - 1) : 0), Y = v => H - hb - (H - hb - ht) * v / mx;
      const ligne = P.map((x, i) => X(i).toFixed(1) + ',' + Y(x.n).toFixed(1)).join(' ');
      const aire = P.length ? `${X(0).toFixed(1)},${Y(0).toFixed(1)} ${ligne} ${X(P.length - 1).toFixed(1)},${Y(0).toFixed(1)}` : '';
      const grad = [0, 0.5, 1].map(f => { const v = Math.round(mx / 1.15 * f); return `<line x1="${g}" x2="${W - dr}" y1="${Y(v).toFixed(1)}" y2="${Y(v).toFixed(1)}" class="fd-tq"/><text x="${g - 6}" y="${(Y(v) + 3.5).toFixed(1)}" text-anchor="end" class="fd-tl">${v}</text>`; }).join('');
      const jj = s2 => s2.slice(8, 10) + '/' + s2.slice(5, 7);
      const ix = P.length ? [0, Math.floor((P.length - 1) / 2), P.length - 1] : [];
      const dates = ix.map((i, n) => `<text x="${X(i).toFixed(1)}" y="${H - 8}" text-anchor="${n === 0 ? 'start' : n === 2 ? 'end' : 'middle'}" class="fd-tl">${jj(P[i].d)}</text>`).join('');
      corps = `<p class="fd-tdel ${sens}"><b>${dv === 0 ? 'Stable' : (dv > 0 ? '+' : '') + nf(dv, 0) + ' client' + (Math.abs(dv) > 1 ? 's' : '')}</b>${pct != null && dv !== 0 ? ` (${pct > 0 ? '+' : ''}${pct} %)` : ''}<span>${nf(a, 0)} il y a ${t.jours} jours → ${nf(b, 0)} aujourd’hui</span></p>
        <svg viewBox="0 0 ${W} ${H}" class="fd-tsvg" role="img" aria-label="Clients ${esc(choisi.nom)} sur ${t.jours} jours">${grad}
          <polygon points="${aire}" fill="${esc(choisi.couleur)}" opacity=".12"/><polyline points="${ligne}" fill="none" stroke="${esc(choisi.couleur)}" stroke-width="2.2" stroke-linejoin="round"/>
          ${P.length ? `<circle cx="${X(P.length - 1).toFixed(1)}" cy="${Y(b).toFixed(1)}" r="4" fill="${esc(choisi.couleur)}"/>` : ''}${dates}</svg>
        ${resteALire(t.aLire)}`;
    }
    return `<div class="db-card fd-c"><div class="ct">Évolution · ${esc(choisi.nom)}${bascule}</div>${corps}</div>`;
  }
  function fdOnglets() {
    return `<div class="fd-ong">${[['p', 'Profils des clients'], ['c', 'Cartes de fidélité']].map(([k, l]) => `<button type="button" data-fdong="${k}" class="${S.fdOnglet === k ? 'on' : ''}">${l}</button>`).join('')}</div>`;
  }
  const fdJour = iso => { if (!iso) { return '—'; } const d = new Date(iso); return isNaN(d) ? '—' : fdDepuis(Math.max(0, Math.round((Date.now() - d.getTime()) / 86400000))); };
  function fdPoints(n, r, col, petit) {
    return `<span class="fdc-dots${petit ? ' p' : ''}">${Array.from({ length: r }, (_, i) => `<i style="background:${i < n ? col : 'var(--color-background-secondary)'}"></i>`).join('')}</span>`;
  }
  const FD_COULEUR = '#8D1D2C';
  function fdCarteChip(p) {
    const col = FD_COULEUR;
    if (p.timbres) {
      return `<span class="fdc-chip"><i class="fdc-ic" style="background:${esc(col)}"></i>${esc(p.nom)} ${fdPoints(p.timbres.progres, p.timbres.requis, col, true)} <b>${p.timbres.progres}/${p.timbres.requis}</b>${p.timbres.pretes ? `<span class="fdc-pret">${p.timbres.pretes} prête${p.timbres.pretes > 1 ? 's' : ''}</span>` : ''}</span>`;
    }
    if (p.points) {
      const prochain = (p.points.paliers || []).find(t => !t.atteint);
      const atteint = (p.points.paliers || []).filter(t => t.atteint).pop();
      return `<span class="fdc-chip"><i class="fdc-ic" style="background:${esc(col)}"></i>${esc(p.nom)} <b>${nf(p.points.solde, 0)} pts</b>${atteint ? `<span class="fdc-pret">bon de ${nf(atteint.euros, 0)} € prêt</span>` : ''}${prochain ? `<small>${nf(prochain.reste, 0)} pts du palier ${nf(prochain.euros, 0)} €</small>` : ''}</span>`;
    }
    return `<span class="fdc-chip"><i class="fdc-ic" style="background:${esc(col)}"></i>${esc(p.nom)}</span>`;
  }
  const fdPl = (n, a, b) => nf(n, 0) + ' ' + (n > 1 ? b : a);
  const fdPrets = c => (c.cartes || []).reduce((s, p) => s + (p.timbres ? p.timbres.pretes : 0) + (p.points && (p.points.paliers || []).some(t => t.atteint) ? 1 : 0), 0);
  const fdBarres = (R, lab) => { const mx = Math.max(1, ...R); return `<div class="fdp-hi">${R.map((n, i) => `<div><span>${n || ''}</span><i style="height:${n ? Math.max(4, 44 * n / mx) : 2}px;opacity:${n ? (0.45 + 0.55 * i / Math.max(1, R.length - 1)).toFixed(2) : 0.25}"></i><small>${lab(i)}</small></div>`).join('')}</div>`; };
  function fdBloc(def, L) {
    const P = L.map(c => (c.cartes || []).find(p => p.id === def.id)).filter(Boolean);
    const T = P.filter(p => p.timbres), Pt = P.filter(p => p.points);
    const req = T[0] ? T[0].timbres.requis : 0;
    const tIci = P.reduce((s, p) => s + ((p.gagnesIci || {}).timbres || 0), 0), pIci = P.reduce((s, p) => s + ((p.gagnesIci || {}).points || 0), 0);
    const pretes = P.reduce((s, p) => s + (p.timbres ? p.timbres.pretes : 0) + (p.points && (p.points.paliers || []).some(t => t.atteint) ? 1 : 0), 0);
    const K = [`<div><b>${nf(P.length, 0)}</b>inscrit${P.length > 1 ? 's' : ''}</div>`];
    if (T.length || !Pt.length) { K.push(`<div><b>${nf(tIci, 0)}</b>timbres gagnés ici</div>`); }
    if (Pt.length) { K.push(`<div><b>${nf(pIci, 0)}</b>points gagnés ici</div>`); }
    K.push(`<div><b>${nf(pretes, 0)}</b>${Pt.length && !T.length ? 'bons prêts' : 'récompenses prêtes'}</div>`);
    const viz = [];
    if (T.length && req > 0) {
      const R = Array(req).fill(0); T.forEach(p => { R[Math.max(0, Math.min(req - 1, p.timbres.progres))]++; });
      K.push(`<div><b>${nf(T.filter(p => [1, 2].includes(p.timbres.reste)).length, 0)}</b>à 1 ou 2 timbres</div>`);
      viz.push((Pt.length ? '<div class="fdp-vt">timbres</div>' : '') + fdBarres(R, i => i === 0 || i === req - 1 || i % 3 === 0 ? String(i) : ''));
    }
    if (Pt.length) {
      const pal = (Pt.map(p => (p.points.paliers || [])[0]).find(Boolean) || { points: 100 }).points || 100, R = [0, 0, 0, 0, 0];
      Pt.forEach(p => { R[Math.max(0, Math.min(4, Math.floor(4 * p.points.solde / pal)))]++; });
      K.push(`<div><b>${nf(R[3], 0)}</b>à moins de ${nf(pal / 4, 0)} pts du bon</div>`);
      viz.push((T.length ? '<div class="fdp-vt">points</div>' : '') + fdBarres(R, i => i === 4 ? nf(pal, 0) + ' et +' : nf(i * pal / 4, 0) + '–' + nf((i + 1) * pal / 4 - 1, 0)));
    }
    const sous = [T.length && req ? req + ' timbres' : '', Pt.length ? 'points' : ''].filter(Boolean).join(' · ');
    const ouverte = String(S.fdCarte) === String(def.id);
    return `<div class="fdp-carte${ouverte ? ' on' : ''}" id="fdc-carte-${esc(def.id)}" data-fdcarte="${esc(def.id)}" style="background:${FD_COULEUR}" title="${ouverte ? 'Fermer le détail' : 'Voir le détail de la carte'}">
      <div class="nm">${esc(def.nom)}<span>${T.length && Pt.length ? 'timbres et points' : T.length ? 'à timbres' : 'à points'}</span></div><div class="rc">${esc(sous)}</div>
      <div class="fdp-k">${K.join('')}</div>${viz.length > 1 ? '<div class="fdp-vz">' + viz.map(v => '<div>' + v + '</div>').join('') + '</div>' : viz.join('')}</div>`;
  }
  /** Not in TF Buddy yet. */
  const fdBingo = () => `<div class="fdp-carte sd-bingo" aria-disabled="true"><div class="nm">Bingo de la saison <small>en construction</small></div>
    <div class="rc">Une case cochée par semaine d’achat, un bon toutes les quelques cases. Les saisons et leurs règles ne sont pas encore dans TF Buddy.</div></div>`;
  const fdResume = o => chrResume(o).replace('class="db-card chr"', 'class="db-card chr fd-chr-c"');
  function rendCartes() {
    const k = cleFDCA(), d = S.aux[k];
    const per = `<span class="fd-tg">${[['mois', 'Ce mois'], ['30', '30 j'], ['annee', 'Année']].map(([v, l]) => `<button type="button" data-fdper="${v}" class="${S.fdPer === v ? 'on' : ''}">${l}</button>`).join('')}</span>`;
    if (S.err[k]) { return `<div class="fdp-choix">${per}</div><div class="db-err">Cartes de fidélité : ${esc(S.err[k])}</div>`; }
    if (!d) { return `<div class="fdp-choix">${per}</div><div class="db-attente">Lecture des cartes de fidélité…</div>`; }
    if (d.error) { return `<div class="fdp-choix">${per}</div><div class="db-err">Cartes de fidélité : ${esc(d.error)}</div>`; }
    const L = d.clients || [], E = d.entreprises || [], li = d.liens || {};
    const P = L.filter(c => (c.type || 'particulier') === 'particulier');
    const gens = L.filter(c => c.type === 'personne'), comptes = L.filter(c => c.type === 'societe');
    const pub = S.fdPub === 'e' ? 'e' : 'p';
    const bascule = `<div class="pco-bascule fdp-pub" role="tablist" aria-label="Particuliers ou entreprises">${[['p', 'Particuliers', fdPl(P.length, 'inscrit', 'inscrits')],
      ['e', 'Entreprises', fdPl(E.length, 'société', 'sociétés') + ' · ' + fdPl(gens.length, 'personne', 'personnes')]].map(([v, l, em]) =>
      `<button type="button" role="tab" aria-selected="${pub === v}" data-fdpub="${v}" class="${pub === v ? 'is-on' : ''}">${l} <em>${em}</em></button>`).join('')}</div>`;
    let h = `<div class="fdp"><div class="fdp-choix">${bascule}${per}</div>`;
    const lu = esc(S.nom) + ' · lu dans TF Buddy à ' + esc(String(d.lu).slice(11, 16));
    if (pub === 'p') {
      const prets = P.reduce((s, c) => s + fdPrets(c), 0);
      const AC = [];
      if (prets) { AC.push({ sig: 'prize', txt: `${fdPl(prets, 'récompense prête', 'récompenses prêtes')} à offrir en caisse`, attr: 'data-fdac="pret" title="la liste, filtrée sur « Récompense prête »"' }); }
      (d.cartes || []).forEach(def => { const n = P.filter(c => (c.cartes || []).some(p => p.id === def.id && p.timbres && [1, 2].includes(p.timbres.reste))).length;
        if (n) { AC.push({ sig: 'prize', txt: `${esc(def.nom)} : ${fdPl(n, 'client', 'clients')} à 1 ou 2 timbres, à relancer`, attr: `data-fdacc="${esc(def.id)}" title="le détail de la carte et ses clients"` }); } });
      const aIns = d.reconnusCaisse90 != null ? Math.max(0, d.reconnusCaisse90 - L.length) : null;
      h += `<div class="db-sec">Les particuliers, du client reconnu à la récompense<small>${lu}</small></div>`;
      h += fdResume({ aria: 'Résumé des cartes des particuliers', v: nf(P.length, 0), q: (P.length > 1 ? 'particuliers inscrits' : 'particulier inscrit') + ' à une carte',
        q2: d.reconnusCaisse90 != null ? `sur ${fdPl(d.reconnusCaisse90, 'client reconnu', 'clients reconnus')} en caisse ces 90 derniers jours · ${nf(aIns, 0)} à inscrire` : '',
        lev: `<span class="chr-lh">${fdPl(P.filter(c => c.achats).length, 'a acheté', 'ont acheté')} ici</span><span>sur la période choisie</span>`,
        L: AC, ok: 'Rien à corriger : aucune récompense en attente, aucun client à relancer.' });
      const cartes = (d.cartes || []).filter(def => P.some(c => (c.cartes || []).some(p => p.id === def.id)));
      h += `<div class="db-sec">Leurs cartes<small>soldes actuels, tous magasins · un clic sur une carte ouvre son détail</small></div>`;
      h += `<div class="fdp-cartes">${cartes.map(def => fdBloc(def, P)).join('')}${fdBingo()}</div>`;
      const ouverte = (d.cartes || []).find(c => String(c.id) === String(S.fdCarte));
      if (ouverte) { h += `<div class="db-card fdp-det">${fdCarteDetail(ouverte, d)}</div>`; }
      const filtres = `<span class="fd-tg">${[['tous', 'Tous'], ['pret', 'Récompense prête'], ['inactif', 'Inactifs ici']].map(([v, l]) => `<button type="button" data-fdcf="${v}" class="${S.fdCF === v ? 'on' : ''}">${l}</button>`).join('')}</span>`;
      const lignes = P.map(c => `<tr data-fdc="${esc(c.id)}" data-fdct="${esc(c.nom.toLowerCase())}" data-fdcp="${fdPrets(c) ? 1 : 0}" data-fdci="${c.achats ? 0 : 1}"><td>${esc(c.nom)}${c.bloque ? '<small>bloqué</small>' : ''}</td><td>${(c.cartes || []).map(p => fdCarteChip(p)).join('')}</td>
        <td class="n">${nf(c.achats, 0)}<small>${fU(c.montant)}</small></td><td>${esc(fdJour(c.dernierAchat))}</td><td class="n"><span class="db-lien">Sa fiche ›</span></td></tr>`).join('');
      h += `<div class="db-sec" id="fdc-clients">Par client<small>${fdPl(P.length, 'particulier inscrit', 'particuliers inscrits')} · un clic ouvre sa fiche</small></div>
        <div class="db-card fdp-liste"><div class="fdc-filtre"><input type="search" class="db-sel" data-fdcq="1" placeholder="Rechercher un client…" value="${esc(S.fdCQ)}" aria-label="Rechercher un client">${filtres}</div>
        ${P.length ? `<table class="fd-t fdp-t"><thead><tr><th>Client</th><th>Ses cartes et où il en est</th><th class="n">Achats</th><th>Dernier achat</th><th></th></tr></thead><tbody>${lignes}</tbody></table><p class="fd-dd-rien" hidden>Aucun client ne correspond.</p>` : '<p class="fd-dd-rien">Aucun particulier inscrit.</p>'}
        ${d.erreurClients ? `<p class="fd-note">Liste incomplète : ${esc(d.erreurClients)}</p>` : ''}</div>`;
    } else {
      const prets = [...gens, ...comptes].reduce((s, c) => s + fdPrets(c), 0);
      const sansP = E.filter(e => e.personnes > 0 && !e.inscrites), pers = E.reduce((s, e) => s + (e.personnes || 0), 0);
      const AC = [];
      if (prets) { AC.push({ sig: 'prize', txt: `${fdPl(prets, 'récompense prête', 'récompenses prêtes')} à offrir (comptes société et personnes)`, attr: 'data-fdac="pret" title="les sociétés qui en ont une"' }); }
      sansP.forEach(e => AC.push({ sig: 'prize', txt: `${esc(e.nom)} : aucune des ${nf(e.personnes, 0)} personnes rattachées n’a la carte`, attr: `data-fdacs="${esc(e.id)}" title="la société"` }));
      h += `<div class="db-sec">Les entreprises, leurs comptes et leurs personnes<small>${lu}</small></div>`;
      h += fdResume({ aria: 'Résumé des cartes des entreprises', v: nf(E.length, 0), q: (E.length > 1 ? 'entreprises' : 'entreprise') + ' à la carte',
        q2: `${fdPl(gens.length, 'personne inscrite', 'personnes inscrites')} sur ${nf(pers, 0)} rattachées à ces sociétés dans TF Buddy · ${fdPl(comptes.length, 'compte société', 'comptes société')} à la carte`,
        lev: `<span class="chr-lh">${fdPl([...gens, ...comptes].filter(c => c.achats).length, 'a acheté', 'ont acheté')} ici</span><span>sur la période choisie</span>`,
        L: AC, ok: 'Rien à corriger : aucune récompense en attente, chaque société a au moins une personne inscrite.' });
      if (!li.lu) { h += '<div class="db-alerte">Les clients de TF Buddy du magasin n’ont pas pu être lus : les sociétés et leurs personnes restent parmi les particuliers.</div>'; }
      const filtres = `<span class="fd-tg">${[['tous', 'Toutes'], ['pret', 'Récompense prête'], ['sans', 'Sans personne inscrite']].map(([v, l]) => `<button type="button" data-fdcf="${v}" class="${S.fdCF === v ? 'on' : ''}">${l}</button>`).join('')}</span>`;
      h += `<div class="db-sec" id="fdc-clients">Société par société<small>en haut le compte de la société, en bas ses personnes · un nom ouvre sa fiche</small></div>
        <div class="fdc-filtre fdp-fl"><input type="search" class="db-sel" data-fdcq="1" placeholder="Rechercher une société ou une personne…" value="${esc(S.fdCQ)}" aria-label="Rechercher une société">${filtres}</div>`;
      h += E.length ? `<div class="fdp-tl">${E.map(e => fdTuile(e, L)).join('')}</div><p class="fd-dd-rien" hidden>Aucune société ne correspond.</p>`
        : '<div class="db-alerte">Aucune entreprise du magasin n’a de carte, et aucune de leurs personnes n’en a une pour l’instant.</div>';
      const notes = [];
      if (li.sansCarte) { notes.push(`${fdPl(li.sansCarte, 'autre société', 'autres sociétés')} du magasin ${li.sansCarte > 1 ? 'n’ont' : 'n’a'} ni carte ni personne inscrite.`); }
      if (li.lu && !li.bureaux) { notes.push('Les bureaux n’ont pas pu être lus : les personnes rattachées à une société par leur seul bureau manquent.'); }
      if (notes.length) { h += `<p class="fd-note">${notes.join(' ')}</p>`; }
    }
    return h + '</div>';
  }
  function fdTuile(e, L) {
    const compte = L.find(c => c.type === 'societe' && c.id === e.id), gens = L.filter(c => c.type === 'personne' && c.societe === e.id);
    const tous = compte ? [compte, ...gens] : gens, prets = tous.reduce((s, c) => s + fdPrets(c), 0);
    const ach = tous.reduce((s, c) => s + (c.achats || 0), 0), mt = tous.reduce((s, c) => s + (c.montant || 0), 0);
    const sous = [e.bureaux && e.bureaux.length ? (e.bureaux.length > 1 ? 'bureaux ' : 'bureau ') + e.bureaux.join(', ') : e.ville, (e.facturation || []).join(' / ')].filter(Boolean).join(' · ');
    const cherche = [e.nom, ...gens.map(c => c.nom)].join(' ').toLowerCase();
    return `<div class="db-card fdp-ti" id="fdc-soc-${esc(e.id)}" data-fdst="${esc(cherche)}" data-fdsp="${prets ? 1 : 0}" data-fdsv="${gens.length ? 0 : 1}">
      <div class="fdp-ti-h"><div>${esc(e.nom)}${sous ? `<small>${esc(sous)}</small>` : ''}</div><div class="r">${fdPl(ach, 'achat', 'achats')} ici<small>${fU(mt)} sur la période</small></div></div>
      <div class="fdp-ti-b"><div class="fdp-lab">Le compte de la société</div>${compte ? `<div class="fdp-ti-v"><div>${(compte.cartes || []).map(p => fdCarteChip(p)).join('')}</div></div>
        <p class="fdp-ti-l"><span class="db-lien" data-fdc="${esc(compte.id)}">Sa fiche ›</span></p>` : '<p class="fdp-s">Pas de carte au nom de la société.</p>'}</div>
      <div class="fdp-ti-b"><div class="fdp-lab">Ses personnes · ${fdPl(gens.length, 'inscrite', 'inscrites')} sur ${nf(e.personnes || 0, 0)}</div>
        ${gens.length ? `<div class="fdp-ti-2"><div><span class="fdp-s">${prets ? `<span class="fdc-pret">${fdPl(prets, 'récompense prête', 'récompenses prêtes')}</span>` : 'aucune récompense prête'}</span>${e.personnes ? `<span class="fdp-bar"><i style="width:${Math.min(100, Math.round(100 * gens.length / e.personnes))}%"></i></span><span class="fdp-s">${Math.round(100 * gens.length / e.personnes)} % des personnes de la société</span>` : ''}</div></div>
          <div class="fdp-nm">${gens.map(c => `<span data-fdc="${esc(c.id)}" title="Ouvrir sa fiche">${esc(c.nom)}</span>`).join('')}</div>`
          : `<p class="fdp-s">${e.personnes ? `Aucune des ${nf(e.personnes, 0)} personnes rattachées n’a la carte : à leur proposer.` : 'Aucune personne n’est rattachée à cette société dans TF Buddy.'}</p>`}</div></div>`;
  }
  /** A card seen from the shop; its rules are set by the network and not readable here yet. */
  function fdCarteDetail(c, d) {
    const R = c.repartition || [], mx = Math.max(1, ...R), prochain = p => (p.timbres || {}).progres || (p.points || {}).solde || 0;
    const barres = R.length ? `<div class="fdc-mini g">${R.map((n, i) => `<div><span>${n || ''}</span><i style="height:${n ? Math.max(4, 70 * n / mx) : 2}px;background:${FD_COULEUR};opacity:${n ? (0.35 + 0.65 * i / Math.max(1, R.length - 1)).toFixed(2) : 0.12}"></i><small>${i}</small></div>`).join('')}</div>` : '';
    const siens = (d.clients || []).map(cl => ({ cl, p: cl.cartes.find(p => p.id === c.id) })).filter(x => x.p).sort((a, b) => prochain(b.p) - prochain(a.p));
    return `<div class="fdc-det" style="--c:${FD_COULEUR}"><div class="fdc-det-g">
      <div><div class="lab">La carte</div><div class="fdc-kv"><span>État</span><b>${c.active ? 'active' : 'arrêtée'}</b>
        ${c.requis ? `<span>Récompense</span><b>à ${c.requis} timbres</b>` : ''}${(c.paliers || []).length ? `<span>Paliers</span><b>${c.paliers.map(t => nf(t.points, 0) + ' pts = ' + fU(t.euros)).join(' · ')}</b>` : ''}</div></div>
      <div class="sd-soon"><div class="lab">Ses règles <small>en construction</small></div><p class="fd-note">Les produits qui font gagner un timbre, la récompense et la durée de validité ne se lisent pas encore depuis le compte du magasin.</p></div>
      <div><div class="lab">Dans ce magasin · ${esc(d.periode === 'annee' ? 'cette année' : d.periode === '30' ? '30 jours' : 'ce mois')}</div>
        <div class="fdc-kv"><span>Clients sur la carte</span><b>${nf(c.clients, 0)}</b><span>Ont gagné ici</span><b>${nf(c.actifsIci, 0)}</b><span>${c.pointsIci && !c.timbresIci ? 'Points gagnés ici' : 'Timbres gagnés ici'}</span><b>${nf(c.timbresIci || c.pointsIci, 0)}</b>
          ${c.requis ? `<span>À 1 ou 2 timbres du cadeau</span><b>${nf(c.presque, 0)}</b>` : ''}<span>Récompenses prêtes</span><b class="ok">${nf(c.pretes, 0)}</b></div>
        ${barres ? '<div class="sub" style="margin-top:10px">Clients par nombre de timbres</div>' + barres : ''}</div></div>
      <div class="lab" style="margin-top:14px">Ses clients · du plus avancé au moins avancé</div>
      <div class="fdc-siens">${siens.map(({ cl, p }) => `<span data-fdc="${esc(cl.id)}" title="Ouvrir sa fiche">${esc(cl.nom)} ${p.timbres ? fdPoints(p.timbres.progres, p.timbres.requis, FD_COULEUR, true) + ' <b>' + p.timbres.progres + '/' + p.timbres.requis + '</b>' : p.points ? '<b>' + nf(p.points.solde, 0) + ' pts</b>' : ''}${p.timbres && p.timbres.pretes ? '<span class="fdc-pret">prête</span>' : ''}</span>`).join('') || '<span class="fd-note">Aucun client.</span>'}</div></div>`;
  }
  function fdCarteClient() {
    const k = cleFDK(), d = S.aux[k];
    let h = `<div class="db-sec">Fidélité · ${d && d.cartes && d.cartes.length > 1 ? 'ses cartes' : 'sa carte'}<small>solde actuel, tous magasins · lu dans TF Buddy</small></div>`;
    if (S.err[k] || (d && d.error)) { return h + `<div class="db-alerte">Carte de fidélité : ${esc(S.err[k] || d.error)}</div>`; }
    if (!d) { return h + '<div class="db-attente">Lecture de sa carte…</div>'; }
    if (!d.inscrit) {
      const prop = (d.disponibles || []).map(c => '« ' + c.nom + ' »').join(', ');
      return h + `<div class="db-card fdc-pas"><b>Pas inscrit à une carte de fidélité.</b><span>${prop ? 'À lui proposer en caisse : ' + esc(prop) + '.' : 'Aucune carte active dans TF Buddy.'}</span></div>`;
    }
    const cartes = d.cartes.map(p => {
      if (p.timbres) {
        const t = p.timbres;
        return `<div class="fdc-carte" style="background:${FD_COULEUR}"><div class="nm">${esc(p.nom)}</div><div class="rc">${t.requis} timbres</div>
          <div class="fdc-tps" style="grid-template-columns:repeat(${Math.min(10, t.requis)},1fr)">${Array.from({ length: t.requis }, (_, i) => `<i class="${i < t.progres ? 'f' : ''}"></i>`).join('')}</div>
          <div class="bas"><span>${t.progres} / ${t.requis} · encore ${t.reste} timbre${t.reste > 1 ? 's' : ''}</span><span>${t.pretes ? t.pretes + ' récompense' + (t.pretes > 1 ? 's' : '') + ' prête' + (t.pretes > 1 ? 's' : '') : (p.gagnesIci.timbres ? p.gagnesIci.timbres + ' timbres gagnés ici cette année' : '')}</span></div></div>`;
      }
      if (p.points) {
        const pr = (p.points.paliers || []).find(x => !x.atteint), att = (p.points.paliers || []).filter(x => x.atteint).pop();
        return `<div class="fdc-carte" style="background:${FD_COULEUR}"><div class="nm">${esc(p.nom)}</div><div class="rc">points</div><div class="fdc-pts">${nf(p.points.solde, 0)} points</div>
          <div class="bas"><span>${att ? 'palier ' + nf(att.euros, 0) + ' € atteint' : ''}</span><span>${pr ? nf(pr.reste, 0) + ' points du palier ' + nf(pr.euros, 0) + ' €' : ''}</span></div></div>`;
      }
      return '';
    }).join('');
    const faire = [];
    d.cartes.forEach(p => {
      if (p.timbres && p.timbres.pretes) { faire.push([p.nom + ' : récompense à offrir', 'prête', 'ok']); }
      else if (p.timbres) { faire.push([p.nom, 'à ' + p.timbres.reste + ' timbre' + (p.timbres.reste > 1 ? 's' : ''), '']); }
      if (p.points) { (p.points.paliers || []).filter(x => x.atteint).slice(-1).forEach(x => faire.push(['Bon de ' + nf(x.euros, 0) + ' €', 'à utiliser', 'ok'])); }
    });
    return h + `<div class="fdc-cc">${cartes}<div class="db-card fdc-faire"><div class="lab">À faire en caisse</div><ul>${faire.map(([a, b, c]) => `<li>${esc(a)}<span class="${c}">${esc(b)}</span></li>`).join('')}</ul>
      <div class="fdc-kv"><span>Achats ici cette année</span><b>${nf(d.achats, 0)} · ${fU(d.montant)}</b><span>Dernier achat</span><b>${esc(fdJour(d.dernierAchat))}</b><span>Scans de sa carte</span><b>${nf(d.reconnaissances, 0)}</b></div></div></div>`;
  }
  function rendFidelite() {
    if (S.fdClient) { return rendFideliteClient(); }
    if (S.fdOnglet === 'c') { return fdOnglets() + rendCartes(); }
    const k = cleFD(), d = S.aux[k];
    if (S.err[k]) { return fdOnglets() + `<div class="db-err">Fidélité : ${esc(S.err[k])}</div>`; }
    if (!d) { return fdOnglets() + '<div class="db-attente">Lecture des clients du magasin… La première ouverture relit les tickets des 90 derniers jours : comptez une à deux minutes.</div>'; }
    const P = d.profils || [], N = d.scannes || 0;
    const choisi = P.find(p => String(p.id) === String(S.fdProfil)) || P.find(p => p.clients > 0 && p.unite !== 'base') || P[0];
    let h = fdOnglets() + `<div class="db-sec">Les profils des clients scannés<small>${nf(N, 0)} clients reconnus en caisse sur ${d.memoire} jours · ${nf(d.identifies, 0)} tickets sur ${nf(d.tickets, 0)}${d.tickets ? ', soit 1 sur ' + nf(Math.round(d.tickets / Math.max(1, d.identifies)), 0) : ''} · rythme lu sur ${d.fenetre} jours</small></div>`;
    if (!d.articlesLus && N) { h += '<div class="db-alerte">TF Buddy ne rend pas les articles des tickets : le type d’achat reste vide.</div>'; }
    h += fdScan(d.scan);
    h += resteALire(d.aLire);
    h += `<div class="fd-tuiles">${P.slice().reverse().map(p => {
      const vide = !p.clients;
      return `<button class="fd-tui${p === choisi ? ' on' : ''}${vide ? ' vide' : ''}" data-fdp="${esc(p.id)}">
        <span class="fd-tn"><i style="background:${esc(p.couleur)}"></i>${esc(p.nom)}</span>
        <b>${nf(p.part, 1)} %</b><span class="fd-n">${nf(p.clients, 0)} client${p.clients > 1 ? 's' : ''} sur ${nf(N, 0)}</span>
        <span class="fd-bar"><i style="width:${Math.max(1.5, p.part)}%;background:${esc(p.couleur)}"></i></span>
        <span class="fd-cond"><small>Condition</small>${esc(p.condition.charAt(0).toUpperCase() + p.condition.slice(1))}<em>${esc(p.equivalent)}</em></span>
        ${vide ? '<span class="fd-vide">Aucun client à ce rythme pour l’instant.</span>' : `<span class="fd-kv"><span>Part du CA scanné</span><b>${fP(p.partCa)}</b><span>Panier moyen</span><b>${fU(p.panier)}</b><span>En commande</span><b>${p.commande == null ? '<span title="TF Buddy ne dit pas encore d’où vient le ticket">—</span>' : fP0(p.commande)}</b></span>`}</button>`;
    }).join('')}</div>
      <p class="fd-note">Ces conditions sont celles du départ : les régler par magasin est en construction. Cliquer une vignette affiche son profil dans les radars.</p>`;
    const M = d.moyenne || {};
    const serie = { c: choisi.couleur, lib: choisi.nom + ' · ' + nf(choisi.clients, 0) + ' client' + (choisi.clients > 1 ? 's' : '') };
    h += `<div class="fd-g2 fd-g3"><div class="db-card fd-c"><div class="ct">Récurrence · ${esc(choisi.nom)}<span class="db-mini">0 au centre, 100 au bord</span></div>
        ${fdRadar([{ v: M.radar, c: 'var(--color-text-muted)', fond: 0.06, w: 1.2 }, { v: choisi.radar, c: choisi.couleur, fond: 0.16, w: 2.2 }], d.axes, 330)}${fdLegende(serie, 'Moyenne des ' + nf(N, 0) + ' clients')}</div>
      <div class="db-card fd-c"><div class="ct">Type d’achat · ${esc(choisi.nom)}<span class="db-mini">part des articles, en %</span></div>
        ${fdRadar([{ v: M.familles, c: 'var(--color-text-muted)', fond: 0.06, w: 1.2 }, { v: choisi.familles, c: choisi.couleur, fond: 0.16, w: 2.2 }], d.familles, 330, 80)}${fdLegende(serie, 'Moyenne')}</div>${fdTendance(choisi)}</div>`;
    const C = d.clients || [];
    const nomP = id => (P.find(p => String(p.id) === String(id)) || {});
    const ouvert = !!S.fdListe;
    h += `<div class="db-card fd-dd${ouvert ? ' ouvert' : ''}"><div class="fd-dd-h"><button type="button" class="fd-dd-t" data-fdliste="1" aria-expanded="${ouvert}"><span class="fd-dd-ch">›</span>Les clients qui reviennent<small>${nf(C.length, 0)} client${C.length > 1 ? 's' : ''} au-dessus du profil de base · un clic ouvre son historique</small></button>
      ${C.length ? `<input type="search" class="db-sel fd-dd-q" data-fdq="1" placeholder="Rechercher un client ou un profil…" value="${esc(S.fdQ || '')}" aria-label="Rechercher un client">` : ''}</div>`;
    h += C.length ? `<div class="fd-dd-c"><table class="fd-t"><thead><tr><th>Client</th><th>Profil</th><th class="n">Rythme</th><th>Dernier passage</th><th class="n">Panier</th><th>Achète surtout</th><th></th></tr></thead><tbody>${C.map(c => {
      const p = nomP(c.profil), top = Object.entries(c.familles || {}).filter(x => x[1] > 0).sort((a, b) => b[1] - a[1]).slice(0, 2).map(x => (d.familles[x[0]] || x[0]).toLowerCase() + ' ' + x[1] + ' %').join(', ');
      return `<tr data-fdc="${esc(c.client)}" data-fdtexte="${esc((c.nom + ' ' + (p.nom || '')).toLowerCase())}"><td>${esc(c.nom)}</td><td><i class="fd-pt" style="background:${esc(p.couleur)}"></i>${esc(p.nom)}<small>${esc(p.condition || '')}</small></td>
        <td class="n">${nf(c.rythme, 1)} / mois<small>${nf(c.passagesFenetre, 0)} passages en ${d.fenetre} j</small></td><td>${esc(fdDepuis(c.depuis))}</td>
        <td class="n">${fU(c.eur / Math.max(1, c.tk))}</td><td>${esc(top || '—')}</td><td class="n"><span class="db-lien">Historique ›</span></td></tr>`;
    }).join('')}</tbody></table><p class="fd-dd-rien" hidden>Aucun client ne correspond à la recherche.</p></div></div>` : '<p class="fd-dd-rien">Aucun client au-dessus du profil de base pour l’instant : les cartes scannées en caisse les feront apparaître.</p></div>';
    return h;
  }
  const FD_CANAUX = [['commande', 'Commande comptoir', '#8D1D2C'], ['comptoir', 'Comptoir', '#B0792A'], ['webshop', 'Webshop', '#1B6FA8']];
  function fdCanaux(c) {
    if (!c) { return ''; }
    const tot = FD_CANAUX.reduce((a, x) => a + (c[x[0]] || 0), 0);
    if (!tot) { return ''; }
    const L = FD_CANAUX.map(x => ({ k: x[0], lib: x[1], coul: x[2], n: c[x[0]] || 0, p: 100 * (c[x[0]] || 0) / tot }));
    const dom = L.slice().sort((a, b) => b.n - a.n)[0];
    const phrase = dom.p >= 60 ? 'Achète surtout ' + { comptoir: 'au comptoir', commande: 'en commande au comptoir', webshop: 'sur le webshop' }[dom.k] + '.' : 'Achète par plusieurs canaux.';
    return `<div class="db-card fd-can"><div class="fd-can-h"><b>Ses canaux d’achat</b><span>${esc(phrase)}</span></div>
      <div class="fd-can-b">${L.filter(x => x.n > 0).map(x => `<i style="width:${x.p.toFixed(2)}%;background:${x.coul}" title="${esc(x.lib)} : ${nf(x.n, 0)} fois"></i>`).join('')}</div>
      <div class="fd-can-l">${L.map(x => `<span><i style="background:${x.coul}"></i>${esc(x.lib)} <b>${nf(x.p, 0)} %</b><small>${nf(x.n, 0)} fois</small></span>`).join('')}</div></div>`;
  }
  function rendFideliteClient() {
    const k = cleFDC(), d = S.aux[k];
    let h = `<p class="fd-retour"><span class="db-lien" data-fdretour="1">‹ Retour aux ${S.fdOnglet === 'c' ? 'cartes' : 'profils'}</span></p>`;
    if (S.err[k]) { return h + `<div class="db-err">Fiche client : ${esc(S.err[k])}</div>`; }
    if (!d) { return h + '<div class="db-attente">Lecture de l’historique du client…</div>'; }
    if (d.error) { return h + `<div class="db-alerte">Historique des achats : ${esc(d.error)}</div>` + resteALire(d.aLire) + fdCarteClient(); }
    const P = d.profils || [], p = P.find(x => x.id === d.profil) || {};
    const fD2 = j => j.slice(8, 10) + '/' + j.slice(5, 7) + '/' + j.slice(0, 4);
    h += `<div class="db-card fd-tete"><div class="fd-id"><span class="fd-av">${esc((d.nom || '?').charAt(0))}</span><div><b>${esc(d.nom)}</b><span>premier ticket reconnu le ${esc(fD2(d.premier))} · dernier passage ${esc(fdDepuis(d.depuis))}</span></div></div>
      <div class="fd-k"><div><b style="color:${esc(p.couleur)}">${esc(p.nom || '—')}</b><span>${esc(p.condition || '')}<br>sur ${d.fenetre || 30} jours</span></div>
        <div><b>${nf(d.passages, 0)}</b><span>passages<br>sur 180 jours</span></div><div><b>${fU(d.eur)}</b><span>dépensés<br>${fU(d.eur / Math.max(1, d.tk))} par passage</span></div>
        ${d.canaux ? `<div><b>${nf(d.cmd, 0)} / ${nf(d.canalLu, 0)}</b><span>en commande<br>${nf(d.canalLu - d.cmd, 0)} au comptoir</span></div>` : `<div><b>${nf(d.tk, 0)}</b><span>tickets<br>sur 180 jours</span></div>`}</div></div>`;
    h += resteALire(d.aLire) + fdCanaux(d.canaux);
    h += fdCarteClient();
    const mois = (d.parMois || []).map(m => { const q = P.find(x => x.id === m.profil) || {}; const mm = +m.mois.slice(5, 7);
      return `<div class="fd-mo"><span>${esc(FD_MOIS[mm - 1].charAt(0).toUpperCase() + FD_MOIS[mm - 1].slice(1))}</span><span class="r">${nf(m.passages, 0)} passage${m.passages > 1 ? 's' : ''}</span><span><i class="fd-pt" style="background:${esc(q.couleur)}"></i>${esc(q.nom)}</span><small class="r">${m.jours < 28 ? 'sur ' + m.jours + ' jours · ' : ''}${nf(m.rythme, 1)} par mois</small></div>`; }).join('');
    const T = (d.tickets || []).slice().reverse(), parJ = {};
    T.forEach(t => { const j = t.quand.slice(0, 10); parJ[j] = parJ[j] || { e: 0, cmd: false, cpt: false }; parJ[j].e += t.montant; if (t.commande) { parJ[j].cmd = true; } else { parJ[j].cpt = true; } });
    const iso = x => x.toISOString().slice(0, 10);
    const deb = new Date(d.premier + 'T12:00:00'); deb.setDate(deb.getDate() - ((deb.getDay() + 6) % 7));
    const fin = new Date(d.au + 'T12:00:00');
    let cal = `<div class="fd-cal"><span></span>${FD_JOURS.map(j => `<span class="h">${j}</span>`).join('')}<span class="h">€</span>`;
    const semaines = [];
    for (let s0 = new Date(deb); s0 <= fin; s0.setDate(s0.getDate() + 7)) { semaines.push(new Date(s0)); }
    semaines.slice(-14).forEach(s0 => {
      let tot = 0, cases = '';
      for (let i = 0; i < 7; i++) { const x = new Date(s0); x.setDate(s0.getDate() + i); const j = iso(x), v = parJ[j];
        if (v) { tot += v.e; }
        cases += j > d.au ? '<span class="c futur"></span>' : `<span class="c${v ? (v.cpt ? ' cpt' : ' cmd') : ''}" title="${v ? esc(j.slice(8, 10) + '/' + j.slice(5, 7) + ' : ' + fU(v.e)) : ''}">${v && v.e >= 10 ? nf(Math.round(v.e), 0) : ''}</span>`; }
      cal += `<span class="s">${iso(s0).slice(8, 10)}/${iso(s0).slice(5, 7)}</span>${cases}<span class="t">${tot ? fU(tot) : '—'}</span>`;
    });
    cal += '</div>';
    const mxJ = Math.max(1, ...(d.parJour || [0]));
    const jours = `<div class="fd-bj">${(d.parJour || []).map((n, i) => `<div><i style="height:${Math.round(100 * n / mxJ)}%"></i><b>${n}</b><span>${FD_JOURS[i]}</span></div>`).join('')}</div>`;
    const moments = Object.entries(d.moments || {}).filter(x => x[1]).sort((a, b) => b[1] - a[1]).map(x => x[0] + ' ' + x[1]).join(' · ');
    const mxA = Math.max(1, ...(d.articles || []).map(a => a.q));
    const art = (d.articles || []).slice(0, 7).map(a => `<div class="fd-hb"><span>${esc(a.nom)}</span><i><b style="width:${Math.round(100 * a.q / mxA)}%"></b></i><span class="n">${nf(a.q, 0)}</span></div>`).join('');
    h += `<div class="fd-g3"><div class="db-card fd-c"><div class="ct">Son profil, mois par mois</div><div class="fd-mos">${mois}</div></div>
      <div class="db-card fd-c"><div class="ct">Ses passages<span class="db-mini">${d.canaux ? '<i class="fd-sq cmd"></i>commande <i class="fd-sq cpt"></i>comptoir · ' : ''}€ par semaine</span></div>${cal}</div>
      <div class="db-card fd-c"><div class="ct">Ses habitudes</div><p class="fd-lab">Jour de passage</p>${jours}<p class="fd-lab">Moment</p><p class="fd-mom">${esc(moments)}</p><p class="fd-lab">Ses produits</p>${art}</div></div>`;
    const M = d.moyenne || {}, serie = { c: p.couleur || 'var(--color-primary)', lib: d.nom };
    h += `<div class="fd-g3b"><div class="db-card fd-c"><div class="ct">Récurrence</div>${fdRadar([{ v: M.radar, c: 'var(--color-text-muted)', fond: 0.06, w: 1.2 }, { v: d.radar, c: serie.c, fond: 0.16, w: 2.2 }], d.axes, 280)}${fdLegende(serie, 'Moyenne')}</div>
      <div class="db-card fd-c"><div class="ct">Type d’achat</div>${fdRadar([{ v: M.familles, c: 'var(--color-text-muted)', fond: 0.06, w: 1.2 }, { v: d.familles, c: serie.c, fond: 0.16, w: 2.2 }], d.famillesLib, 280, 80)}${fdLegende(serie, 'Moyenne')}</div>
      <div class="db-card fd-c"><div class="ct">Ses tickets<span class="db-mini">du plus récent au plus ancien</span></div><div class="fd-tk"><table class="fd-t"><thead><tr><th>Date</th><th>Canal</th><th class="n">Montant</th><th>Articles</th></tr></thead><tbody>${(d.tickets || []).map(t => {
        const dt = new Date(t.quand.replace(' ', 'T'));
        return `<tr><td>${esc(t.quand.slice(8, 10) + '/' + t.quand.slice(5, 7))}<small>${FD_JOURS[(dt.getDay() + 6) % 7]} ${esc(t.quand.slice(11, 16))}</small></td><td>${{ commande: 'Commande', webshop: 'Webshop', comptoir: 'Comptoir' }[t.canal] || '—'}</td><td class="n">${fU(t.montant)}</td><td>${esc((t.articles || []).join(', '))}</td></tr>`; }).join('')}</tbody></table></div></div></div>`;
    return h;
  }
  function fdBrancher() {
    $.querySelectorAll('[data-fdp]').forEach(b => b.addEventListener('click', () => { S.fdProfil = b.dataset.fdp; rendre(); }));
    $.querySelectorAll('[data-fdt]').forEach(b => b.addEventListener('click', () => { S.fdT = +b.dataset.fdt; charger(false); }));
    $.querySelectorAll('[data-fdong]').forEach(b => b.addEventListener('click', () => { S.fdOnglet = b.dataset.fdong; urlMaj(); charger(false); }));
    $.querySelectorAll('[data-fdpub]').forEach(b => b.addEventListener('click', () => { if (S.fdPub === b.dataset.fdpub) { return; } S.fdPub = b.dataset.fdpub; S.fdCF = 'tous'; S.fdCQ = ''; urlMaj(); rendre(); }));
    $.querySelectorAll('[data-fdper]').forEach(b => b.addEventListener('click', () => { S.fdPer = b.dataset.fdper; charger(false); }));
    $.querySelectorAll('[data-fdcarte]').forEach(b => b.addEventListener('click', () => { S.fdCarte = String(S.fdCarte) === b.dataset.fdcarte ? null : b.dataset.fdcarte; charger(false); }));
    $.querySelectorAll('[data-fdac="pret"]').forEach(b => b.addEventListener('click', () => { S.fdCF = 'pret'; $.querySelectorAll('[data-fdcf]').forEach(x => x.classList.toggle('on', x.dataset.fdcf === 'pret')); filtrerCartes(); acMontrer(document.getElementById('fdc-clients')); }));
    $.querySelectorAll('[data-fdacc]').forEach(b => b.addEventListener('click', () => { S.fdCarte = b.dataset.fdacc; charger(false); acMontrer(document.getElementById('fdc-carte-' + b.dataset.fdacc)); }));
    $.querySelectorAll('[data-fdacs]').forEach(b => b.addEventListener('click', () => acMontrer(document.getElementById('fdc-soc-' + b.dataset.fdacs))));
    const filtrerCartes = () => {
      const q = (S.fdCQ || '').trim().toLowerCase(); let n = 0;
      $.querySelectorAll('tr[data-fdct]').forEach(tr => { const ok = (!q || tr.dataset.fdct.includes(q)) && (S.fdCF !== 'pret' || tr.dataset.fdcp === '1') && (S.fdCF !== 'inactif' || tr.dataset.fdci === '1'); tr.hidden = !ok; n += ok ? 1 : 0; });
      $.querySelectorAll('[data-fdst]').forEach(t => { const ok = (!q || t.dataset.fdst.includes(q)) && (S.fdCF !== 'pret' || t.dataset.fdsp === '1') && (S.fdCF !== 'sans' || t.dataset.fdsv === '1'); t.hidden = !ok; n += ok ? 1 : 0; });
      const r = $.querySelector('.fdp .fd-dd-rien'); if (r && $.querySelector('tr[data-fdct], [data-fdst]')) { r.hidden = n > 0; }
    };
    $.querySelectorAll('[data-fdcf]').forEach(b => b.addEventListener('click', () => { S.fdCF = b.dataset.fdcf; $.querySelectorAll('[data-fdcf]').forEach(x => x.classList.toggle('on', x === b)); filtrerCartes(); }));
    $.querySelectorAll('[data-fdcq]').forEach(i => { i.addEventListener('input', () => { S.fdCQ = i.value; filtrerCartes(); }); });
    if ($.querySelector('tr[data-fdct], [data-fdst]')) { filtrerCartes(); }
    $.querySelectorAll('[data-fdc]').forEach(b => b.addEventListener('click', () => { S.fdClient = b.dataset.fdc; urlMaj(); charger(false); window.scrollTo(0, 0); }));
    $.querySelectorAll('[data-fdretour]').forEach(b => b.addEventListener('click', () => { S.fdClient = null; urlMaj(); charger(false); }));
    const dd = $.querySelector('.fd-dd');
    const filtrer = q => {
      if (!dd) { return; }
      let n = 0;
      dd.querySelectorAll('tr[data-fdtexte]').forEach(tr => { const ok = !q || tr.dataset.fdtexte.includes(q); tr.hidden = !ok; n += ok ? 1 : 0; });
      const rien = dd.querySelector('.fd-dd-c .fd-dd-rien[hidden], .fd-dd-c table + .fd-dd-rien');
      if (rien) { rien.hidden = n > 0; }
    };
    $.querySelectorAll('[data-fdliste]').forEach(b => b.addEventListener('click', () => { S.fdListe = !S.fdListe; dd.classList.toggle('ouvert', S.fdListe); b.setAttribute('aria-expanded', S.fdListe); }));
    $.querySelectorAll('[data-fdq]').forEach(i => {
      i.addEventListener('input', () => {
        S.fdQ = i.value; const q = i.value.trim().toLowerCase();
        if (q && !S.fdListe) { S.fdListe = true; dd.classList.add('ouvert'); }
        filtrer(q);
      });
      filtrer((S.fdQ || '').trim().toLowerCase());
    });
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

  /** The tickets come a month at a time: what is missing is asked again by itself, and said when it does not come. */
  function resteALire(n) {
    if (!n) { return ''; }
    return Object.values(S.enCours).some(Boolean) ? `<p class="fd-note" role="status">Lecture des tickets : encore ${nf(n, 0)} jour${n > 1 ? 's' : ''}. Les chiffres se complètent tout seuls.</p>`
      : `<div class="db-alerte">${nf(n, 0)} jour${n > 1 ? 's' : ''} de tickets n’${n > 1 ? 'ont' : 'a'} pas pu être lu${n > 1 ? 's' : ''} : ces chiffres sont incomplets. <button type="button" class="linklike" data-fdrelire="1">Relire</button></div>`;
  }

  /* Reading */
  function lire(chemin) {
    return window.DashTfb.fetch(S.api + chemin, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => null).then(j => { if (!r.ok || !j) { throw new Error((j && j.error) || 'erreur ' + r.status); } return j; }));
  }
  function lireAux(cle, chemin, force) {
    if (S.enCours[cle] || (S.aux[cle] && !force)) { return; }
    S.enCours[cle] = true; delete S.err[cle];
    const suite = avant => lire(chemin).then(d => {
      S.aux[cle] = d;
      if (d.aLire && (avant == null || d.aLire < avant)) { rendre(); return suite(d.aLire); }
      return null;
    });
    suite(null).catch(e => { if (!S.aux[cle]) { S.err[cle] = e.message; } }).then(() => { S.enCours[cle] = false; rendre(); });
  }
  function charger(force) {
    if (S.fdClient) {
      lireAux(cleFDC(), '/fidelite/client?client=' + encodeURIComponent(S.fdClient), force);
      lireAux(cleFDK(), '/fidelite/carte-client?client=' + encodeURIComponent(S.fdClient), force);
    } else if (S.fdOnglet === 'c') { lireAux(cleFDCA(), '/fidelite/cartes?periode=' + S.fdPer, force); }
    else {
      lireAux(cleFD(), '/fidelite/profils/magasin', force);
      lireAux(cleFDT(), '/fidelite/profils/tendance?jours=' + S.fdT, force);
    }
    rendre();
  }

  /** The cards have their own address; an open client stays in it. */
  function urlMaj() {
    const u = new URL(window.location.href), page = S.tabs[S.fdOnglet];
    if (page) { u.pathname = new URL(page, u).pathname; }
    if (S.fdClient) { u.searchParams.set('client', S.fdClient); } else { u.searchParams.delete('client'); }
    window.history.replaceState(null, '', u);
  }
  function rendre() {
    const a = document.activeElement, champ = a && $.contains(a) ? ['data-fdq', 'data-fdcq'].find(k => a.hasAttribute(k)) : null, pos = champ ? a.selectionStart : 0;
    $.className = 'sd-fidelite'; $.innerHTML = rendFidelite();
    fdBrancher();
    $.querySelectorAll('[data-fdrelire]').forEach(b => b.addEventListener('click', () => charger(true)));
    if (champ) { const n = $.querySelector('[' + champ + ']'); if (n) { n.focus(); n.setSelectionRange(pos, pos); } }
  }

  window.DashFidelite = {
    racine(shop, o) {
      S.shop = String(shop); S.api = o.apiBase || ''; S.nom = o.nomShop || ''; S.tabs = o.tabs || {}; S.fdOnglet = o.onglet === 'c' ? 'c' : 'p';
      const c = new URL(window.location.href).searchParams.get('client'); S.fdClient = c && /^\d{1,10}$/.test(c) ? c : null;
      charger(false);
      return $;
    },
  };
})();
