/* The tasks of the day, checklist by checklist: what is done, the photos, what is late. Read only.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js, the view « Tâches »); panel.js gives it its connection. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const $ = document.createElement('div');
  /** Today in Brussels, as the server counts it. */
  const AUJ = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Brussels', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
  const garde = cle => { try { return localStorage.getItem(cle) === '1'; } catch (e) { return false; } };
  const S = { shop: null, nom: '', api: '', vue: 'taches', date: AUJ, lu: null, aux: {}, auxLu: {}, enCours: {}, err: {},
    tjQ: '', tjOuv: {}, tjF: 'tout', tjGuide: garde('db.tjGuide'), tjRT: null, tjRet: null, tjNiv: [],
    cqVoir: null, cqFiltre: 'tout', cqTente: {}, soir: false, retour: null,
    /** On a phone (phone.js): its page (tach, ctrl), what draws it, and what follows its date. */
    tel: null };
  const etroit = window.matchMedia('(max-width: 760px)');

  const nf = (n, d) => Number(n).toLocaleString('fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d });
  const coul = n => n == null ? 'mu' : (n >= 0 ? 'ok' : 'ko');
  const fD = d => d ? d.slice(8, 10) + '/' + d.slice(5, 7) : '';
  const fDL = d => { if (!d) { return ''; } const t = new Date(d + 'T12:00:00'); return t.toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); };
  const MOIS_C = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  function bornesSemaine() {
    const t = new Date(S.date + 'T12:00:00');
    const j = (t.getDay() + 6) % 7;
    const du = new Date(t); du.setDate(t.getDate() - j);
    const au = new Date(du); au.setDate(du.getDate() + 6);
    return [du.toISOString().slice(0, 10), au.toISOString().slice(0, 10)];
  }
  const iso = d => d.toISOString().slice(0, 10);
  const tacheObligatoire = t => t.obligatoire !== false;
  function tachesJour(d) {
    const sh = d ? (d.shops || []).find(x => String(x.shopId) === String(S.shop)) : null;
    return sh ? (sh.taches || []).filter(tacheObligatoire) : [];
  }
  const JOURS_C = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  const opMin = h => { const p = String(h || '').split(':'); return (+p[0] || 0) * 60 + (+p[1] || 0); };
  const opHM = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
  function opMaintenant() {
    if (S.date !== AUJ) { return null; }
    // L'heure du magasin, pas celle de l'ordinateur qui regarde : le réseau est en Belgique.
    try { return opMin(new Date().toLocaleTimeString('fr-BE', { timeZone: 'Europe/Brussels', hour: '2-digit', minute: '2-digit', hour12: false })); }
    catch (e) { const t = new Date(); return t.getHours() * 60 + t.getMinutes(); }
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
  const TJ_ZONES = { 1: ['Vente', '#8D1D2C'], 2: ['Boulangerie', '#B0792A'], 3: ['Traiteur', '#3f7a52'], 4: ['Nettoyage', '#1f5f8b'], 5: ['Gestion', '#6B4FBB'] };
  const TJ_MOMENTS = { 1: 'Ouverture', 2: 'Journée', 3: 'Après-midi', 4: 'Fermeture', 5: 'Chaque semaine', 6: 'Chaque mois' };
  const TJ_CAM = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>';
  const cleTJ = d => 'tj|' + S.shop + '|' + d;
  const cheminTJ = d => '/pwa/tasks?shop=' + encodeURIComponent(S.shop) + '&date=' + d;
  function tjSemaine() { const t = new Date(bornesSemaine()[0] + 'T12:00:00'); return Array.from({ length: 7 }, (_, i) => { const x = new Date(t); x.setDate(t.getDate() + i); return iso(x); }); }
  const tjFaite = t => t.statut === 'notee' || t.statut === 'aControler' || t.statut === 'aValider' || (t.statut === 'sansPhoto' && !t.photoRequise);
  const tjSansPhoto = t => t.statut === 'sansPhoto' && !!t.photoRequise;
  const tjPct = (a, b) => b ? Math.round(100 * a / b) : null;
  const tjCouleur = p => p == null ? 'var(--color-border-secondary)' : (p >= 90 ? 'var(--green)' : (p >= 50 ? 'var(--prize)' : 'var(--stop)'));
  const tjCouleurT = p => p == null ? '' : (p >= 90 ? 'var(--green)' : (p >= 50 ? 'var(--prize-ink)' : 'var(--stop)'));
  function tjCode(nom) {
    const s = String(nom || '').trim();
    let m = s.match(/^([0-9])\.([1-9])\.(\d{2})\s*[·—–:-]\s*(.+)$/);
    if (m) { return { code: m[1] + '.' + m[2] + '.' + m[3], zone: +m[1], moment: +m[2], titre: m[4] }; }
    m = s.match(/^([A-Z]{2,5}(?:-[A-Z0-9]{1,6}){1,3})\s*[·—–:-]\s*(.+)$/);
    if (m) { return { code: m[1], zone: 0, moment: 0, titre: m[2] }; }
    return { code: '', zone: 0, moment: 0, titre: s || 'Sans checklist' };
  }
  function tjNiveau(n, niveaux) {
    const lv = (Array.isArray(niveaux) ? niveaux : []).find(x => +x.n === +n);
    const def = { 5: ['Exemplaire', 'var(--green)'], 4: ['Conforme', 'var(--green)'], 3: ['NC mineur', 'var(--prize)'], 2: ['NC majeur', 'var(--stop)'], 1: ['NC critique', 'var(--ink)'] }[n] || ['', 'var(--muted-2)'];
    return { nom: lv && lv.nom ? String(lv.nom).replace(/^Non conforme\s*[—–-]\s*/i, 'NC ') : def[0], couleur: (lv && lv.couleur) || def[1] };
  }
  function tjChecklists(d) {
    const sh = d ? (d.shops || []).find(x => String(x.shopId) === String(S.shop)) : null;
    const conn = (sh && Array.isArray(sh.checklists) ? sh.checklists : []).filter(c => c && c.nom);
    const noms = conn.map(c => c.nom).sort((a, b) => b.length - a.length);
    const G = {};
    tachesJour(d).forEach(t => {
      const s = String(t.checklist || '');
      let L = noms.filter(n => s.indexOf(n) >= 0);
      if (!L.length && s) { L = s.split(/,\s*(?=[0-9]\.[1-9]\.\d{2}|[A-Z]{2,5}-)/).map(x => x.trim()).filter(Boolean); }
      (L.length ? [...new Set(L)] : ['']).forEach(n => { (G[n] = G[n] || []).push(t); });
    });
    const mNow = opMaintenant(), hNow = mNow == null ? null : opHM(mNow);
    const rang = c => !c.code ? 2 : (/^\d/.test(c.code) ? 0 : 1);
    return Object.keys(G).map(nom => {
      const L = G[nom], c = tjCode(nom), cl = conn.find(x => x.nom === nom);
      const hs = L.map(t => t.heure).filter(Boolean).sort();
      const heure = (cl && cl.heure) || hs[0] || null;
      const faites = L.filter(tjFaite).length;
      const etat = faites >= L.length ? 'faite' : (faites ? 'partie' : (hNow && heure && heure > hNow ? 'avenir' : 'pas'));
      return Object.assign(c, { cle: nom || '—', heure, T: L, faites, total: L.length, etat });
    }).sort((a, b) => rang(a) - rang(b) || a.code.localeCompare(b.code) || a.titre.localeCompare(b.titre));
  }
  const tjNC = (t, seuil) => t.note != null && (t.note < seuil || t.accepte === false);
  const tjCtlAttente = t => t.statut === 'aControler' || t.statut === 'aValider';
  const tjAPhoto = t => !!(t.photoRequise || t.photo || t.note != null || t.statut === 'notee' || t.statut === 'aControler');
  const tjCouleurNote = (m, seuil) => m == null ? '' : (m >= seuil ? 'var(--green)' : (m >= seuil - 1 ? 'var(--prize-ink)' : 'var(--stop)'));
  function tjACorriger(D) {
    if (S.date !== AUJ || !D) { return ''; }
    const CL = tjChecklists(D), L = [];
    CL.forEach((c, i) => { if (c.etat !== 'partie' && c.etat !== 'pas') { return; }
      L.push({ sig: c.etat === 'pas' ? 'stop' : 'prize', txt: `<span class="ac-j">${esc(c.code || '—')}</span>${esc(c.titre)} · ${c.etat === 'pas' ? 'pas commencée' : 'en partie'}, ${c.faites} / ${c.total}`,
        attr: `data-ac="tj-cl-${i}" data-acg="tjcl:${esc(c.cle)}" title="ouvrir la checklist"` }); });
    const r = tjRes(D), cle = r.T.length ? { v: (r.p == null ? '—' : r.p + ' %'), q: 'des tâches obligatoires faites, en cours', s: `${r.f} / ${r.T.length}${r.ph ? ' · ' + r.phR + ' / ' + r.ph + ' photos' : ''}` } : null;
    return acBloc(L, true, cle);
  }
  function tjRes(D) {
    const T = tachesJour(D), f = T.filter(tjFaite).length, sp = T.filter(tjSansPhoto).length;
    const ph = T.filter(tjAPhoto), phR = ph.filter(tjFaite).length, seuil = +D.seuil || 4;
    const N = T.filter(t => t.note != null), moy = N.length ? N.reduce((a, t) => a + t.note, 0) / N.length : null;
    return { T, f, p: tjPct(f, T.length), sp, ph: ph.length, phR, seuil, N: N.length, moy, nc: N.filter(t => tjNC(t, seuil)).length, ctl: T.filter(tjCtlAttente).length };
  }
  function tjBande(mob) {
    const J = tjSemaine(), fdC = s => { const x = new Date(s + 'T12:00:00'); return x.getDate() + ' ' + MOIS_C[x.getMonth()]; };
    const cases = J.map(d => {
      const t = new Date(d + 'T12:00:00'), sel = d === S.date;
      const lib = mob ? JOURS_C[t.getDay()].slice(0, 2) + ' ' + t.getDate() : JOURS_C[t.getDay()] + ' ' + t.getDate();
      if (d > AUJ) { return `<div class="tj-j avenir"><div class="l">${lib}</div><b class="mu">—</b><small>à venir</small></div>`; }
      const D = S.aux[cleTJ(d)], at = ` data-tjjour="${d}" role="button" tabindex="0" title="ouvrir ce jour"`;
      if (!D) { return `<div class="tj-j${sel ? ' on' : ''}"${at}><div class="l">${lib}</div>${S.err[cleTJ(d)] ? '<b class="mu">?</b><small>pas lue</small>' : '<div class="db-sk" style="height:22px;margin:6px 0 4px;width:60%"></div><small>lecture…</small>'}</div>`; }
      const r = tjRes(D), p = r.p, barre = `<div class="tj-barre"><i style="width:${p || 0}%;background:${tjCouleur(p)}"></i></div>`;
      if (mob) {
        return `<div class="tj-j${sel ? ' on' : ''}${d === AUJ ? ' auj' : ''}"${at}><div class="l">${lib}</div>`
          + `<b style="color:${p == null ? '' : tjCouleur(p)}">${p == null ? '—' : p + '%'}</b>${barre}</div>`;
      }
      const res = r.T.length ? `<div class="tj-jr"><span title="photos rendues">${TJ_CAM}<em style="color:${r.ph ? tjCouleurT(tjPct(r.phR, r.ph)) : ''}">${r.ph ? r.phR + '/' + r.ph : '—'}</em></span></div>` : '';
      return `<div class="tj-j${sel ? ' on' : ''}"${at}><div class="l">${lib}${d === AUJ ? ' · en cours' : ''}</div>`
        + `<div class="tj-jh"><b style="color:${p == null ? '' : tjCouleur(p)}">${p == null ? '—' : p + ' %'}</b><small title="${r.sp ? r.sp + ' cochée' + (r.sp > 1 ? 's' : '') + ' sans la photo demandée' : ''}">${r.T.length ? r.f + ' / ' + r.T.length + '<span class="tj-mot"> faites</span>' + (r.sp ? ' · ' + r.sp + ' sans photo' : '') : 'aucune tâche'}</small></div>`
        + `${res}${barre}</div>`;
    }).join('');
    const suiv = J[6] >= AUJ ? ' disabled' : '';
    if (mob) {
      return `<div class="tj-sem"><button type="button" class="fr-fl" data-frsem="-1" aria-label="semaine d’avant">‹</button><span class="db-lab">Semaine du ${esc(fdC(J[0]))} au ${esc(fdC(J[6]))}</span>`
        + `<button type="button" class="fr-fl" data-frsem="1" aria-label="semaine d’après"${suiv}>›</button></div><div class="tj-bande">${cases}</div>`;
    }
    return `<div class="tj-sem"><span class="db-lab">Semaine du ${esc(fdC(J[0]))} au ${esc(fdC(J[6]))}</span><span class="db-mini">tâches obligatoires faites et photos rendues, jour par jour · cliquez un jour pour l’ouvrir</span>
      <span class="tj-fl"><button type="button" class="db-btn" data-frsem="-1">‹ semaine d’avant</button><button type="button" class="db-btn" data-frsem="1"${suiv}>semaine d’après ›</button></span></div><div class="tj-bande">${cases}</div>`;
  }
  function tjGuide(CL) {
    const ex = CL.find(c => /^\d/.test(c.code)) || { code: '1.1.02', titre: 'Photos des comptoirs', zone: 1, moment: 1 };
    const [z, m, n] = ex.code.split('.');
    const zc = (TJ_ZONES[+z] || ['', '#5c5852'])[1];
    const tete = `<div class="ct" data-tjguide="1" role="button" tabindex="0"><span class="db-lab">Comment c’est organisé</span><span class="db-mini">une checklist = une liste de tâches à faire à un moment de la journée ; chaque checklist a un code à trois parties</span><span class="tj-repli">${S.tjGuide ? 'replier ▴' : 'déplier ▾'}</span></div>`;
    if (!S.tjGuide) { return `<div class="db-card tj-guide">${tete}</div>`; }
    return `<div class="db-card tj-guide">${tete}<div class="tj-g">
      <div class="tj-g-code"><span class="tj-g-big"><i style="background:${zc}1f;color:${zc}">${esc(z)}</i>.<i style="background:#1f5f8b1f;color:#1f5f8b">${esc(m)}</i>.<i>${esc(n)}</i></span><span>${esc(ex.code)} · ${esc(ex.titre)}</span>
        <span class="db-mini">${esc((TJ_ZONES[+z] || [''])[0])} · ${esc(TJ_MOMENTS[+m] || '')} · checklist n° ${esc(n)}</span></div>
      <div class="tj-g-col"><span class="db-lab">1er chiffre · qui</span>${Object.keys(TJ_ZONES).filter(k => +k > 0).map(k => `<div><span class="tj-code" style="background:${TJ_ZONES[k][1]}">${k}</span> ${TJ_ZONES[k][0]}</div>`).join('')}<div><span class="tj-code" style="background:#5c5852">0</span> SOP et manuel</div></div>
      <div class="tj-g-col"><span class="db-lab">2e chiffre · quand</span>${Object.keys(TJ_MOMENTS).map(k => `<div><span class="tj-code" style="background:#5c5852">.${k}</span> ${TJ_MOMENTS[k]}</div>`).join('')}</div>
      <div class="tj-g-col tj-g-txt"><span class="db-lab">Obligatoire</span><p>Une tâche obligatoire doit être faite chaque jour où elle revient. Les pourcentages de cette page ne comptent qu’elles.</p>
        <span class="db-lab">Photo</span><p>Une tâche qui demande une photo n’est faite que si la photo est rendue : cochée sans photo, elle ne compte pas.</p>
        <span class="db-lab">Contrôle qualité <small>en construction</small></span><p>La note de chaque photo et les remarques du contrôleur ne sont pas encore dans TF Buddy.</p></div></div></div>`;
  }
  function tjRetardDans(D) {
    const R = S.tjRet, par = {}, deja = new Set();
    if (S.date !== AUJ || !D || !R || !R.magasin || !R.n || !Array.isArray(R.taches)) { return { par, deja }; }
    const T = tachesJour(D).filter(t => !tjFaite(t));
    R.taches.forEach(r => {
      let t = T.find(x => String(x.taskId) === String(r.id) && !par[String(x.taskId)]);
      if (!t) { const L = T.filter(x => tjNorm(x.tache) === tjNorm(r.nom) && !par[String(x.taskId)]); if (L.length === 1) { t = L[0]; } }
      if (t) { par[String(t.taskId)] = r; deja.add(String(r.id)); }
    });
    return { par, deja };
  }
  function tjTache(t, X, niveaux) {
    const ok = tjFaite(t), sp = tjSansPhoto(t), x = X[String(t.taskId)], rt = !ok && S.tjRT ? S.tjRT.par[String(t.taskId)] : null;
    const quand = v => hhmm(v) + (String(v).slice(0, 10) !== S.date ? ' (le ' + fD(String(v).slice(0, 10)) + ')' : '');
    const qui = t.faitePar ? ' par ' + esc(t.faitePar) : '';
    const meta = ok ? (t.faitLe ? 'faite à ' + quand(t.faitLe) + qui : 'faite' + qui)
      : (sp ? 'cochée sans photo' + (t.faitLe ? ' à ' + quand(t.faitLe) : '') + qui : (S.date === AUJ ? 'pas encore faite' : 'pas faite') + (t.heure ? ' · prévue à ' + esc(t.heure) : ''))
      + (rt ? ` · <span style="color:var(--stop)">${esc(retardTexte(rt))}</span> <span style="color:var(--color-text-muted)">(rappel de TF Buddy, échéance ${esc(echeance(rt))})</span>` : '');
    const com = t.note != null && t.comment && !/^auto/i.test(t.comment) ? `<q>${esc(t.comment)}</q>` : '';
    const lit = !S.aux[cleCQ()] && !S.err[cleCQ()], aPhoto = t.photoRequise || !!t.photo || t.note != null;
    const ph = x && x.ph ? `<button type="button" class="tj-ph" data-cqvoir="${esc(t.taskId)}" title="voir la photo${x.reperes.length ? ' et les remarques du contrôleur' : ''}">${cqPhoto(x, { mini: true, heure: false, badge: false })}${x.reperes.length ? `<em>${x.reperes.length}</em>` : ''}</button>`
      : (aPhoto ? `<span class="tj-ph vide${lit && (ok || t.note != null) ? ' lit' : ''}" title="${lit && (ok || t.note != null) ? 'photo en lecture…' : (ok || t.note != null ? 'photo pas encore lue' : 'pas de photo')}">${TJ_CAM}</span>` : '<span class="tj-ph rien"></span>');
    return `<div class="tj-t${ok ? '' : (sp ? ' sp' : ' non')}"><span class="tj-ok">${ok ? '✓' : (sp ? '!' : '✗')}</span>
      <span class="tj-n">${esc(t.tache)}${t.photoRequise ? ` <span class="tj-cam" title="photo demandée">${TJ_CAM}</span>` : ''}<small>${meta}</small>${com}</span>${ph}</div>`;
  }
  function tjLigne(c, X, niveaux) {
    // La barre d'une checklist a la couleur de son état : faite, en partie, pas faite, à venir.
    const p = tjPct(c.faites, c.total), ouv = !!S.tjOuv[c.cle], coul = { faite: 'var(--green)', partie: 'var(--prize)', pas: 'var(--stop)', avenir: 'var(--color-border-secondary)' }[c.etat];
    const zc = c.zone ? TJ_ZONES[c.zone][1] : '#5c5852';
    const st = { faite: '<span class="tj-st ok">faite</span>', partie: '<span class="tj-st wa">en partie</span>', pas: `<span class="tj-st ko">${S.date === AUJ ? 'pas commencée' : 'pas faite'}</span>`, avenir: '<span class="tj-st mu">à venir</span>' }[c.etat];
    const nRt = S.tjRT ? c.T.filter(t => !tjFaite(t) && S.tjRT.par[String(t.taskId)]).length : 0;
    const sous = [c.heure ? esc(c.heure) : 'sans heure', c.zone ? TJ_ZONES[c.zone][0] : (c.code ? 'ancien code' : ''), c.moment ? TJ_MOMENTS[c.moment] : ''].filter(Boolean).join(' · ')
      + (nRt ? ` · <span style="color:var(--stop)">${nRt} en retard</span>` : '');
    const T = c.T.slice().sort((a, b) => (tjFaite(a) ? 0 : 1) - (tjFaite(b) ? 0 : 1) || String(a.heure || '').localeCompare(String(b.heure || '')) || String(a.tache).localeCompare(String(b.tache)));
    return `<div class="tj-cl${ouv ? ' open' : ''}"${c.i != null ? ` id="tj-cl-${c.i}"` : ''}><div class="tj-h" data-tjcl="${esc(c.cle)}" role="button" tabindex="0" aria-expanded="${ouv}">
        <span class="tj-code" style="background:${zc}">${esc(c.code || '—')}</span><span class="tj-nom">${esc(c.titre)}<small>${sous}</small></span>
        <span class="tj-p"><span class="tj-prog"><i style="width:${Math.max(p || 0, 2)}%;background:${coul}"></i></span><span><b>${c.faites}</b> / ${c.total}</span></span>${st}<span class="tj-repli">${ouv ? 'replier ▴' : 'voir ▾'}</span></div>
      ${ouv ? `<div class="tj-ts">${T.map(t => tjTache(t, X, niveaux)).join('')}</div>` : ''}</div>`;
  }
  const tjNorm = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const cleCQd = d => 'cqph|' + S.shop + '|' + d;
  const cheminCQd = d => '/pwa/tasks/photos?shop=' + encodeURIComponent(S.shop) + '&date=' + d;
  function tjRechercheCharger() { if (tjNorm(S.tjQ).length >= 2) { tjSemaine().filter(d => d <= AUJ).forEach(d => lireAux(cleCQd(d), cheminCQd(d))); } }
  function tjResultats(niveaux) {
    const q = tjNorm(S.tjQ);
    if (q.length < 2) { return '<div class="db-mini tj-q-vide">Tapez au moins deux lettres : chaque tâche qui les contient, ses sept jours et ses photos.</div>'; }
    const J = tjSemaine(), T = {};
    J.forEach(d => {
      tachesJour(S.aux[cleTJ(d)]).forEach(t => {
        const k = String(t.taskId), x = T[k] || (T[k] = { tache: t.tache, checklist: t.checklist || '', jours: {} });
        x.jours[d] = { t };
      });
      const P = S.aux[cleCQd(d)];
      ((P && P.photos) || []).forEach(p => { const x = T[String(p.taskId)]; if (x && x.jours[d] && p.photo) { x.jours[d].photo = p.photo; } });
    });
    const L = Object.values(T).filter(x => tjNorm(x.tache + ' ' + x.checklist).includes(q)).sort((a, b) => a.checklist.localeCompare(b.checklist) || a.tache.localeCompare(b.tache));
    if (!L.length) { return `<div class="db-mini tj-q-vide">Aucune tâche de la semaine ne contient « ${esc(String(S.tjQ).trim())} ».</div>`; }
    const nPh = L.reduce((a, x) => a + Object.values(x.jours).filter(j => j.photo).length, 0);
    const attente = J.filter(d => d <= AUJ).some(d => !S.aux[cleCQd(d)] && !S.err[cleCQd(d)]);
    return `<div class="tj-q-som">${L.length} tâche${L.length > 1 ? 's' : ''} · ${nPh} photo${nPh > 1 ? 's' : ''} cette semaine${attente ? ' · lecture des photos…' : ''}</div>` + L.map(x => {
      const c = tjCode(x.checklist), zc = c.zone ? TJ_ZONES[c.zone][1] : '#5c5852';
      const cases = J.map(d => {
        const j = x.jours[d], t = new Date(d + 'T12:00:00'), lib = JOURS_C[t.getDay()] + ' ' + t.getDate();
        if (!j) { return `<div class="tj-q-c rien"><span class="tj-q-d">${esc(lib)}</span><span class="tj-q-ph vide"></span><span class="tj-q-v">${d > AUJ ? 'à venir' : 'pas prévue'}</span></div>`; }
        const tt = j.t, ok = tjFaite(tt), sp = tjSansPhoto(tt), n = tt.note != null ? tjNiveau(tt.note, niveaux) : null;
        const st = ok ? 'faite' : (sp ? 'sans photo' : (d === AUJ ? 'pas encore faite' : 'pas faite'));
        const img = j.photo ? `<a class="tj-q-ph" href="${esc(j.photo)}" target="_blank" rel="noopener" title="ouvrir la photo"><img src="${esc(j.photo)}" alt="" loading="lazy"></a>` : `<span class="tj-q-ph vide">${tt.photoRequise ? TJ_CAM : ''}</span>`;
        return `<div class="tj-q-c${ok ? '' : (sp ? ' sp' : ' non')}"><span class="tj-q-d">${esc(lib)}${tt.faitLe ? ' · ' + esc(String(tt.faitLe).slice(11, 16)) : ''}</span>${img}<span class="tj-q-v">${n ? `<span class="tj-note" style="background:${n.couleur}"><b>${tt.note}</b>${esc(n.nom)}</span>` : esc(st)}</span></div>`;
      }).join('');
      return `<div class="tj-q-t"><div class="tj-q-h"><span class="tj-code" style="background:${zc}">${esc(c.code || '—')}</span><span class="tj-nom">${esc(x.tache)}<small>${esc(c.titre)}</small></span></div>
        <div class="tj-q-j">${cases}</div></div>`;
    }).join('');
  }
  function tjRecherche(niveaux) {
    S.tjNiv = niveaux;
    const J = tjSemaine();
    return `<div class="db-card tj-q" id="tj-recherche"><div class="ct"><span class="db-lab">Chercher une tâche</span><span class="db-mini">la semaine du ${esc(fD(J[0]))} au ${esc(fD(J[6]))}, jour par jour, avec ses photos</span></div>
      <div class="tj-q-b"><input class="tj-q-in" type="search" data-tjq="1" value="${esc(S.tjQ || '')}" placeholder="Une tâche, une checklist, un comptoir : « biscuiterie », « chambre froide », « 1.1.02 »…" aria-label="Chercher une tâche"></div>
      <div id="tj-q-res">${tjResultats(niveaux)}</div></div>`;
  }
  function tjJourMobile(D) {
    const r = tjRes(D), jl = new Date(S.date + 'T12:00:00').toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long' });
    const pas = r.T.length - r.f, manque = r.ph - r.phR;
    const cel = (k, v, s, st) => `<div><span class="k">${k}</span><b${st ? ` style="color:${st}"` : ''}>${v}</b><small>${s}</small></div>`;
    const g = cel('Tâches', r.p == null ? '—' : r.p + '%', r.T.length ? (pas ? pas + ' pas faite' + (pas > 1 ? 's' : '') : 'toutes faites') + (r.sp ? ' · ' + r.sp + ' sans photo' : '') : 'aucune', r.p == null ? '' : tjCouleur(r.p))
      + cel('Photos', r.ph ? r.phR + '/' + r.ph : '—', !r.ph ? 'aucune demandée' : (manque ? manque + ' manque' + (manque > 1 ? 'nt' : '') : 'toutes rendues'), r.ph ? tjCouleur(tjPct(r.phR, r.ph)) : '');
    return `<div class="db-card tj-jm"><div class="tj-jm-t"><b>${esc(jl.charAt(0).toUpperCase() + jl.slice(1))}</b>${S.date === AUJ ? ' · en cours' : ''}</div><div class="tj-jm-g">${g}</div></div>`;
  }
  function rendTachesMag(mob) {
    const k = cleTJ(S.date), D = S.aux[k];
    let h = `<div class="tj-tete"><p class="db-sous">${esc(fDL(S.date))} · ce qui a été fait ou pas, checklist par checklist</p>${rvBouton()}</div>`;
    h += tjBande(mob);
    S.tjRT = tjRetardDans(D);
    h += S.date === AUJ ? retards() : '';
    if (!mob) { h += tjACorriger(D); }
    if (S.err[k]) { h += `<div class="db-err">Tâches : ${esc(S.err[k])} <button class="db-btn" data-recharger="1">↻ Relire</button></div>`; }
    if (!D) { return h + (S.err[k] ? '' : squelette(6)) + tjGuide([]); }
    if (D.api && D.api.erreur && !tachesJour(D).length) { h += `<div class="db-alerte">TF Buddy n’a pas répondu pour ce jour : ${esc(D.api.erreur)}</div>`; }
    const T = tachesJour(D), CL = tjChecklists(D), niveaux = D.repartition || [];
    CL.forEach((c, i) => { c.i = i; });   // l'ancre de « À corriger » (tj-cl-i), dans l'ordre des codes
    if (!D.photosLues) { h += '<div class="db-alerte">Une partie des photos de ce jour n’a pas pu être lue : ces tâches sont comptées comme faites, sans leur photo.</div>'; }
    if (mob) { h += tjJourMobile(D); }
    h += tjGuide(CL);
    h += tjRecherche(niveaux);
    if (!T.length) { return h + `<div class="db-card"><div class="db-mini" style="padding:16px">Aucune tâche obligatoire pour ce jour.</div></div>`; }
    const n = { pas: CL.filter(c => c.etat === 'pas').length, partie: CL.filter(c => c.etat === 'partie').length, faite: CL.filter(c => c.etat === 'faite').length, avenir: CL.filter(c => c.etat === 'avenir').length };
    const F = S.tjF === 'tout' ? CL : CL.filter(c => c.etat === S.tjF);
    const filtre = (v, lib, cls) => `<button type="button" class="tj-f ${cls}${S.tjF === v ? ' on' : ''}" data-tjf="${v}">${lib}</button>`;
    const X = {}; (cqListe() || []).forEach(x => { X[String(x.taskId)] = x; });
    const P = S.aux[cleCQ()];
    h += `<div class="db-card"><div class="ct"><span class="db-lab">Les checklists du jour</span><span class="db-mini">dans l’ordre des codes · ${CL.length} checklist${CL.length > 1 ? 's' : ''} · ${T.length} tâches obligatoires${P ? '' : (S.err[cleCQ()] ? ' · photos : ' + esc(S.err[cleCQ()]) : ' · lecture des photos…')}</span>
        <span class="tj-filtres">${filtre('tout', 'Toutes ' + CL.length, 'mu')}${filtre('pas', (S.date === AUJ ? 'Pas commencées ' : 'Pas faites ') + n.pas, 'ko')}${filtre('partie', 'En partie ' + n.partie, 'wa')}${filtre('faite', 'Faites ' + n.faite, 'ok')}${n.avenir || S.tjF === 'avenir' ? filtre('avenir', 'À venir ' + n.avenir, 'mu') : ''}</span>
        <button type="button" class="db-btn" data-tjtout="${F.every(c => S.tjOuv[c.cle]) ? '0' : '1'}">${F.length && F.every(c => S.tjOuv[c.cle]) ? 'Tout replier' : 'Tout déplier'}</button></div>
      ${F.length ? F.map(c => tjLigne(c, X, niveaux)).join('') : '<div class="db-mini" style="padding:14px 16px">Aucune checklist dans ce filtre.</div>'}</div>`;
    return h;
  }
  const rvLogo = (c, d) => `<svg class="rv-logo" viewBox="0 0 48 48" aria-hidden="true"><rect x="9" y="8" width="26" height="34" rx="4" fill="none" stroke="${d}" stroke-width="3.2"/><rect x="16" y="5" width="12" height="6" rx="2" fill="${d}"/><path d="M14 20l3 3 5-6M14 31l3 3 5-6" fill="none" stroke="${d}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M25 21h5M25 32h5" stroke="${d}" stroke-width="3" stroke-linecap="round"/><circle cx="37" cy="37" r="9" fill="${c}"/><path d="M39.5 31.5a6 6 0 1 0 3 9 5 5 0 0 1-3-9z" fill="#fff"/></svg>`;
  function squelette(n) {
    return `<div class="db-tuiles">${Array.from({ length: 5 }, () => `<div class="db-tui"><div class="db-sk" style="width:60%"></div><div class="db-sk" style="height:24px;margin:8px 0 6px"></div><div class="db-sk" style="width:80%"></div></div>`).join('')}</div>
      <div class="db-card"><div class="ct"><div class="db-sk" style="width:220px"></div></div><div style="padding:14px 16px">${Array.from({ length: n }, () => `<div class="db-sk" style="margin-bottom:10px"></div>`).join('')}</div></div>`;
  }
  const pl = (n, mot, motPl) => n + ' ' + (n > 1 ? (motPl || mot + 's') : mot);
  const hhmm = v => v ? String(v).slice(11, 16) : '';
  function ncNiveau(D, n) {
    const def = { 1: ['critique', '#8D1D2C'], 2: ['majeure', '#A32014'], 3: ['mineure', '#B0792A'] }[n] || ['non conforme', '#8D1D2C'];
    const lv = (D && Array.isArray(D.niveaux) ? D.niveaux : []).find(x => +x.n === +n);
    if (!lv || !lv.nom) { return { court: def[0], couleur: def[1] }; }
    const court = String(lv.nom).split(/[—–-]/).pop().trim().toLowerCase().replace(/eur$/, 'eure');
    return { court: court || def[0], couleur: lv.couleur || def[1] };
  }
  const CQ_PERIME = 15 * 60 * 1000;
  const CQ_RANG = { nc: 0, ctl: 1, ok: 2, ko: 3, mu: 4 };
  const CQ_FILTRES = [['nc', 'Écarts', 'var(--prize)'], ['ctl', 'À contrôler', 'var(--muted-2)'], ['ok', 'Conformes', 'var(--green)'], ['ko', 'Non rendues', 'var(--stop)'], ['mu', 'Sans photo', 'var(--faint)']];
  function cleCQ() { return 'cqph|' + S.shop + '|' + S.date; }
  function cheminCQ() { return '/pwa/tasks/photos?shop=' + encodeURIComponent(S.shop) + '&date=' + S.date; }
  function cqRelire() {
    const k = cleCQ();
    if (S.enCours[k] || Date.now() - (S.cqTente[k] || 0) < 60000) { return; }
    S.cqTente[k] = Date.now();
    // Des URL neuves : sans le cache partagé (rafraichir), qui les servirait déjà vieilles.
    lireAux(k, cheminCQ(), true);
  }
  const cqNom = t => String(t.tache || '').replace(/^Photo du comptoir\s*(?:après-midi\s*)?-\s*/i, 'Comptoir · ').replace(/^Contrôle Qualité\s*[–-]\s*/i, 'CQ · ');
  const cqCl = c => String(c || '').replace(/\.$/, '');
  function cqEtat(t, D, seuil) {
    if (t.note != null) {
      if (t.note >= seuil && t.accepte !== false) { return { c: 'ok', bd: t.note + '/5', lib: 'Conforme' }; }
      const n = ncNiveau(D, t.note);
      return { c: 'nc', bd: t.note + '/5 · ' + n.court, lib: 'Non-conformité ' + n.court, coul: n.couleur };
    }
    if (t.statut === 'aControler' || t.statut === 'aValider') { return { c: 'ctl', bd: 'rendue', lib: 'Photo rendue' }; }
    if (t.statut === 'sansPhoto') { return { c: 'mu', bd: 'sans photo', lib: 'Rendue sans photo' }; }
    return { c: 'ko', bd: 'non rendue', lib: S.date === AUJ ? 'Pas encore rendue' : 'Pas rendue ce jour' };
  }
  function cqListe() {
    const d = S.vue === 'taches' ? S.aux[cleTJ(S.date)] : S.aux['taches|' + S.date];
    if (!d || d.indispo) { return null; }
    const sh = (d.shops || []).find(x => String(x.shopId) === String(S.shop));
    const T = ((sh && sh.taches) || []).filter(t => t.photoRequise || t.photo || t.note != null || t.statut === 'aControler' || t.statut === 'notee');
    const P = S.aux[cleCQ()];
    // L'URL signée vieillit : au-delà de quinze minutes, on la renouvelle.
    if (P && Date.now() - (S.auxLu[cleCQ()] || 0) > CQ_PERIME) { cqRelire(); }
    const ph = {};
    (P && Array.isArray(P.photos) ? P.photos : []).forEach(p => { if (/^https:\/\//.test(String(p.photo || ''))) { ph[String(p.taskId)] = p; } });
    const cls = P && P.checklists ? P.checklists : {};
    const D = { niveaux: d.repartition }, seuil = d.seuil || 4;
    return T.map(t => {
      const p = ph[String(t.taskId)] || null;
      return Object.assign({}, t, { ph: p, e: cqEtat(t, D, seuil), D: D,
        cl: t.checklist || (p && p.checklist) || cls[String(t.taskId)] || null,
        reperes: p && Array.isArray(p.reperes) ? p.reperes : [] });
    }).sort((a, b) => (CQ_RANG[a.e.c] - CQ_RANG[b.e.c]) || String(a.faitLe || '9').localeCompare(String(b.faitLe || '9')) || cqNom(a).localeCompare(cqNom(b)));
  }
  const cqFiltrees = L => S.cqFiltre === 'tout' ? L : L.filter(x => x.e.c === S.cqFiltre);
  const cqQuand = v => !v ? '' : (String(v).slice(0, 10) === S.date ? hhmm(v) : 'le ' + fD(String(v).slice(0, 10)) + ' à ' + hhmm(v));
  function cqPhoto(x, o) {
    o = o || {};
    const P = S.aux[cleCQ()];
    if (!x.ph) {
      const attend = !P && !S.err[cleCQ()] && x.e.c !== 'ko' && x.e.c !== 'mu';
      if (attend) { return `<span class="db-cqph att${o.cls ? ' ' + o.cls : ''}"></span>`; }
      const txt = x.e.c === 'ko' ? (S.date === AUJ ? 'pas encore rendue' : 'pas de photo') : (x.e.c === 'mu' ? 'sans photo' : 'photo indisponible');
      return `<span class="db-cqph vide ${x.e.c}${o.cls ? ' ' + o.cls : ''}"><b>${x.e.c === 'ko' ? '✗' : '—'}</b>${o.mini ? '' : esc(txt)}</span>`;
    }
    const rep = o.mini ? '' : x.reperes.map(r => { const c = ncNiveau(x.D, r.niveau || x.note).couleur;
      return `<i style="left:${(r.x * 100).toFixed(1)}%;top:${(r.y * 100).toFixed(1)}%;width:${(r.l * 100).toFixed(1)}%;height:${(r.h * 100).toFixed(1)}%;border-color:${esc(c)}">${o.txt ? `<u style="background:${esc(c)}">${r.n}. ${esc(r.txt || '')}</u>` : ''}</i>`; }).join('');
    return `<span class="db-cqph${o.cls ? ' ' + o.cls : ''}"><img src="${esc(x.ph.photo)}" alt=""${o.cls === 'max' ? '' : ' loading="lazy"'} data-cqimg="1">${rep}`
      + `${o.heure === false || !x.faitLe ? '' : `<em class="h">${esc(hhmm(x.faitLe))}</em>`}${o.badge === false ? '' : `<em class="cqbd ${x.e.c}">${esc(o.court ? (x.note != null ? x.note + '/5' : x.e.bd) : x.e.bd)}</em>`}</span>`;
  }
  function cqLoupe(mobile) {
    if (!S.cqVoir || (S.vue !== 'jour' && S.vue !== 'ops' && S.vue !== 'taches')) { return ''; }
    const L = cqListe();
    // La journée pas encore lue (un retour d'un autre jour vient d'être ouvert) : la photo s'ouvrira à la lecture.
    if (!L) { return ''; }
    const F = L ? cqFiltrees(L) : [];
    const i = F.findIndex(x => String(x.taskId) === String(S.cqVoir));
    if (i < 0) { S.cqVoir = null; return ''; }
    const x = F[i];
    const reps = x.reperes.filter(r => r.txt);
    const constat = x.comment && !/^auto/i.test(x.comment) ? x.comment : '';
    const q = reps.length || constat ? `<q class="${x.e.c}">${reps.map(r => `<b>${r.n}. ${esc(r.txt)}</b>`).join('<br>')}${constat && (!reps.length || !reps.some(r => constat.indexOf(r.txt) >= 0)) ? (reps.length ? '<br>' : '') + esc(constat) : ''}</q>` : '';
    const rendu = x.e.c === 'ko' ? (S.date === AUJ ? 'pas encore rendue' : 'pas rendue ce jour')
      : (x.faitLe ? (String(x.faitLe).slice(0, 10) === S.date ? 'à ' : '') + cqQuand(x.faitLe) + (x.faitePar ? ' par ' + esc(x.faitePar) : '') + (x.e.c === 'mu' ? ', sans photo' : '') : 'rendue');
    const fiche = `<div class="fi"><em class="cqbd ${x.e.c}">${esc(x.e.bd)}</em><h3>${esc(cqNom(x))}</h3>${x.cl ? `<div class="q">${esc(cqCl(x.cl))}</div>` : ''}${q}
      <dl><dt>Rendue</dt><dd>${rendu}</dd><dt>Notée</dt><dd class="tj-soon">en construction</dd></dl>
      ${x.ph ? `<a class="db-lien" href="${esc(x.ph.photo)}" target="_blank" rel="noopener">Ouvrir la photo seule ↗</a>` : ''}</div>`;
    const nav = `${i + 1} / ${F.length}${S.cqFiltre !== 'tout' ? ' · ' + esc((CQ_FILTRES.find(f => f[0] === S.cqFiltre) || [])[1] || '').toLowerCase() : ''}`;
    if (mobile) {
      return `<div class="db-cql mob" role="dialog" aria-label="${esc(cqNom(x))}"><div class="hd"><span>${nav}</span><button type="button" class="x" data-cqfermer="1" aria-label="fermer">✕</button></div>
        <div class="ph" data-cqswipe="1">${cqPhoto(x, { txt: true, heure: false, badge: false, cls: 'max' })}</div>
        <div class="bas">${fiche}<div class="act"><button type="button" data-cqnav="-1"${i ? '' : ' disabled'}>‹ Précédente</button><button type="button" class="p" data-cqnav="1"${i < F.length - 1 ? '' : ' disabled'}>Suivante ›</button></div></div></div>`;
    }
    return `<div class="db-cql" role="dialog" aria-label="${esc(cqNom(x))}"><div class="hd"><span>${nav}</span><b>${esc(cqNom(x))}</b>${x.cl ? `<small>${esc(cqCl(x.cl))}</small>` : ''}<button type="button" class="x" data-cqfermer="1" aria-label="fermer">✕</button></div>
      <div class="mi"><button type="button" class="fl" data-cqnav="-1"${i ? '' : ' disabled'} aria-label="précédente">‹</button>
        <div class="ph">${cqPhoto(x, { txt: true, heure: false, badge: false, cls: 'max' })}</div>${fiche}
        <button type="button" class="fl" data-cqnav="1"${i < F.length - 1 ? '' : ' disabled'} aria-label="suivante">›</button></div>
      <div class="ba" id="db-cqba">${F.map(y => `<button type="button" data-cqvoir="${esc(y.taskId)}" class="${y === x ? 'on' : ''}" title="${esc(cqNom(y))}">${cqPhoto(y, { mini: true, heure: false, badge: false })}</button>`).join('')}</div></div>`;
  }

  /* The tasks whose hour has passed, the reminder of TF Buddy */
  const quandLe = s => { const m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/.exec(s || ''); return m ? (+m[3]) + ' ' + MOIS_C[+m[2] - 1] + ' à ' + m[4] + ':' + m[5] : s; };
  const depuis = n => n < 60 ? n + ' min' : (n < 1440 ? Math.floor(n / 60) + ' h' + (n % 60 ? ' ' + String(n % 60).padStart(2, '0') : '') : Math.floor(n / 1440) + ' j');
  const retardTexte = t => t.retard ? 'en retard de ' + depuis(t.retard) : 'en retard depuis l’instant';
  function blocRetard(R, deja) {
    if (!R || !R.magasin || !R.n) { return ''; }
    const L = R.taches.filter(t => !(deja && deja.has(String(t.id))));
    if (!L.length) { return ''; }
    const hors = deja && deja.size;
    const lab = hors ? 'En retard, hors des checklists du jour' : 'En retard';
    const mini = hors ? `${L.length} ${L.length > 1 ? 'tâches' : 'tâche'} du rappel de TF Buddy dans aucune checklist de ce jour (${R.n - L.length} autre${R.n - L.length > 1 ? 's' : ''} sur ${R.n - L.length > 1 ? 'leur ligne' : 'sa ligne'}, plus bas) · elles se font dans Kitchen, sur la tablette`
      : `${L.length} tâche${L.length > 1 ? 's' : ''} du magasin dont l’échéance est passée (le rappel de TF Buddy) · elles se font dans Kitchen, sur la tablette`;
    return `<div class="db-card pst-retard" role="status"><div class="ct"><span class="db-lab">${lab}</span><span class="db-mini">${mini}</span></div>
      <table class="pst-rt"><tbody>${L.map(t => `<tr><td>${esc(t.nom)}</td><td class="num">échéance ${esc(quandLe(t.echeance))}</td><td class="num pst-ko">${retardTexte(t)}</td></tr>`).join('')}</tbody></table></div>`;
  }
  const echeance = t => quandLe(t.echeance);

  function retards() {
    if (S.err.retard) { return `<div class="db-alerte">Tâches en retard : ${esc(S.err.retard)}</div>`; }
    return blocRetard(S.tjRet, S.tjRT.deja);
  }

  /* The evening review: shown as it will be, not usable yet */
  const rvBouton = () => `<button type="button" class="db-btn rv-btn sd-soon" data-rvouvrir="1">${rvLogo('#8D1D2C', '#2b2622')}Revue du soir <small>en construction</small></button>`;
  function rvApercu() {
    const choix = L => `<div class="rv-rep">${L.map(t => `<button type="button" class="rv-chip" disabled>${esc(t)}</button>`).join('')}</div>`;
    return `<div class="rv-fond sd-rv" data-rvfermer="1"><div class="rv-tel" role="dialog" aria-modal="true" aria-label="Revue du soir" data-rien="1">
      <div class="rv-hd"><span class="rv-x"></span><div><b>${rvLogo('#8D1D2C', '#2b2622')}Revue du soir</b><span>${esc(S.nom)}</span></div><button type="button" class="rv-x" data-rvfermer="1" aria-label="Fermer">✕</button></div>
      <div class="rv-sc"><div class="sd-soon-card"><h2>En construction</h2><p>Cette fonction n’est pas encore disponible dans le Panel. Voici un exemple de ce qu’elle demandera, une question à la fois, avant la fermeture.</p></div>
        <div class="sd-rv-ex" aria-hidden="true"><div class="rv-ctx">Exemple · une checklist pas finie</div><div class="rv-bul">2 tâches ne sont pas faites dans « Fermeture du magasin ». Pourquoi ?</div>
        ${choix(['Fait, pas coché', 'Pas eu le temps', 'Manque de personnel', 'Oublié'])}
        <div class="rv-ctx">Exemple · la gestion</div><div class="rv-bul">La journée est-elle clôturée dans la caisse ?</div>${choix(['Oui', 'Pas encore'])}
        <div class="rv-ctx">Exemple · pour demain</div><div class="rv-bul">Un mot pour l’équipe de demain ?</div></div>
        <div class="rv-pied"><button type="button" class="rv-b" data-rvfermer="1">Fermer</button></div></div></div></div>`;
  }
  const annonceControle = `<section class="card sd-soon-card" aria-disabled="true"><h2>Contrôle qualité <small>en construction</small></h2>
    <p>La note de chaque photo, les remarques du contrôleur posées sur la photo et les non-conformités des 30 derniers jours.</p></section>`;

  /* Reading */
  function lire(chemin) {
    return window.DashTfb.fetch(S.api + chemin, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => null).then(j => { if (!r.ok || !j) { throw new Error((j && j.error) || 'erreur ' + r.status); } return j; }));
  }
  function lireAux(cle, chemin, force) {
    if ((S.aux[cle] && !force) || S.enCours[cle]) { return; }
    S.enCours[cle] = true; delete S.err[cle];
    lire(chemin).then(d => { S.aux[cle] = d; S.auxLu[cle] = Date.now(); if (cle === cleTJ(S.date)) { S.lu = new Date(); } }, e => { S.err[cle] = e.message; })
      .then(() => { S.enCours[cle] = false; rendre(); });
  }
  /** The day first, then its photos and what is late, then the other days of the week. */
  function charger(force) {
    lireAux(cleTJ(S.date), cheminTJ(S.date), force);
    lireAux(cleCQ(), cheminCQ(), force);
    if (S.tel && S.tel.vue() === 'ctrl') { rendre(); return; }
    if (S.date === AUJ) { lire('/dashboard/taches/retard').then(d => { S.tjRet = d; delete S.err.retard; }, e => { S.err.retard = e.message; }).then(rendre); }
    tjSemaine().filter(d => d !== S.date && d <= AUJ).forEach(d => lireAux(cleTJ(d), cheminTJ(d), force && d === AUJ));
    tjRechercheCharger();
    rendre();
  }

  /* Drawing */
  function changerDate(d) {
    if (!d || d === S.date) { return; }
    S.date = d > AUJ ? AUJ : d; S.cqVoir = null; S.lu = null;
    const u = new URL(window.location.href); if (S.date === AUJ) { u.searchParams.delete('date'); } else { u.searchParams.set('date', S.date); }
    window.history.replaceState(null, '', u);
    if (S.tel) { S.tel.date(S.date); }
    charger(false);
  }
  function plus(n) { const t = new Date(S.date + 'T12:00:00'); t.setDate(t.getDate() + n); changerDate(iso(t)); }
  function outils() {
    const h = S.lu ? 'lu à ' + String(S.lu.getHours()).padStart(2, '0') + ':' + String(S.lu.getMinutes()).padStart(2, '0') : S.err[cleTJ(S.date)] ? '' : 'lecture…';
    return `<div class="sd-fig-outils"><label for="db-date">Journée du</label><button type="button" class="btn" data-pas="-1" aria-label="Avant">‹</button><input id="db-date" class="input" type="date" value="${S.date}" max="${AUJ}"><button type="button" class="btn" data-pas="1" aria-label="Après"${S.date >= AUJ ? ' disabled' : ''}>›</button>${S.date !== AUJ ? '<button type="button" class="btn" data-auj="1">Aujourd’hui</button>' : ''}<span class="lu">${h}</span><button type="button" class="btn" data-recharger="1">Relire</button></div>`;
  }
  let attendu = false;
  /** Several answers arriving together are drawn once. */
  function rendre() { if (!attendu) { attendu = true; requestAnimationFrame(() => { attendu = false; dessiner(); }); } }
  function dessiner() {
    const a = document.activeElement, dedans = a && $.contains(a);
    if (dedans && a.id === 'db-date' && a.value && a.value !== S.date) { return; }
    // The same control keeps the focus, and the search its cursor, from one drawing to the next.
    const repere = dedans ? [...a.attributes].filter(x => x.name === 'id' || x.name.startsWith('data-')).map(x => `[${x.name}="${CSS.escape(x.value)}"]`).join('') : '';
    const curseur = dedans && a.dataset.tjq ? a.selectionStart : null, mob = !!S.tel || etroit.matches;
    $.innerHTML = S.tel ? S.tel.page() + cqLoupe(true) + (S.soir ? rvApercu() : '') : outils() + `<div class="${mob ? 'tj-mob' : ''}">${rendTachesMag(mob)}</div>${annonceControle}${cqLoupe(mob)}${S.soir ? rvApercu() : ''}`;
    if (repere) { const x = $.querySelector(repere); if (x) { x.focus({ preventScroll: true }); if (curseur !== null) { x.setSelectionRange(curseur, curseur); } } }
    const ba = $.querySelector('#db-cqba'), on = ba && ba.querySelector('.on');
    if (on) { ba.scrollLeft = on.offsetLeft - ba.clientWidth / 2 + on.clientWidth / 2; }
    const ouvert = $.querySelector('.db-cql,.sd-rv');
    document.documentElement.classList.toggle('db-cq-ouvert', !!ouvert);
    if (ouvert && !ouvert.contains(document.activeElement)) { ouvert.querySelector('button.x,button.rv-x').focus({ preventScroll: true }); }
    if (S.tel) { S.tel.apres(); }
  }

  /* Gestures */
  function fermer() {
    S.cqVoir = null; S.soir = false; dessiner();
    const x = S.retour && $.querySelector(S.retour); S.retour = null;
    if (x) { x.focus({ preventScroll: true }); }
  }
  function suivante(pas) {
    const F = cqFiltrees(cqListe() || []), j = F.findIndex(x => String(x.taskId) === String(S.cqVoir)) + pas;
    if (F[j]) { S.cqVoir = String(F[j].taskId); dessiner(); }
  }
  const GESTES = {
    pas: v => plus(+v), auj: () => changerDate(AUJ), tjjour: changerDate, frsem: v => plus(7 * +v), recharger: () => charger(true),
    tjcl: v => { S.tjOuv[v] = !S.tjOuv[v]; rendre(); }, tjf: v => { S.tjF = v; rendre(); },
    tjtout: v => { tjChecklists(S.aux[cleTJ(S.date)]).filter(c => S.tjF === 'tout' || c.etat === S.tjF).forEach(c => { S.tjOuv[c.cle] = v === '1'; }); rendre(); },
    tjguide: () => { S.tjGuide = !S.tjGuide; try { localStorage.setItem('db.tjGuide', S.tjGuide ? '1' : '0'); } catch (e) { /* storage refused: the choice lasts until the page is left */ } rendre(); },
    // « À corriger »: the checklist opens and comes on the screen.
    ac: (v, b) => { S.tjOuv[String(b.dataset.acg || '').replace(/^tjcl:/, '')] = true; S.tjF = 'tout'; dessiner(); acMontrer($.querySelector('#' + CSS.escape(v))); },
    cqvoir: v => { if (!S.cqVoir) { S.retour = `[data-cqvoir="${CSS.escape(v)}"]`; } S.cqVoir = v; dessiner(); },
    cqnav: v => suivante(+v), cqfermer: fermer, rvouvrir: () => { S.retour = '[data-rvouvrir]'; S.soir = true; dessiner(); }, rvfermer: fermer, rien: () => {},
  };
  /** The nearest element that carries a gesture answers, once. */
  function geste(ev) {
    for (let e = ev.target; e && e !== $; e = e.parentElement) {
      const k = Object.keys(e.dataset || {}).find(x => GESTES[x]);
      if (k) { return e.disabled ? null : [k, e]; }
    }
    return null;
  }
  function touche(ev) {
    const ouvert = $.querySelector('.db-cql,.sd-rv');
    if (ouvert) {
      if (ev.key === 'Escape') { ev.preventDefault(); fermer(); }
      else if (S.cqVoir && (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight')) { ev.preventDefault(); suivante(ev.key === 'ArrowLeft' ? -1 : 1); }
      else if (ev.key === 'Tab') {
        const L = [...ouvert.querySelectorAll('button:not(:disabled),a[href]')], i = L.indexOf(document.activeElement);
        ev.preventDefault(); L[(i + (ev.shiftKey ? L.length - 1 : 1)) % L.length].focus();
      }
      return;
    }
    if ((ev.key !== 'Enter' && ev.key !== ' ') || !$.contains(ev.target) || /^(BUTTON|A|INPUT|SELECT)$/.test(ev.target.tagName)) { return; }
    const g = geste(ev); if (g && g[1] === ev.target) { ev.preventDefault(); GESTES[g[0]](g[1].dataset[g[0]], g[1]); }
  }
  function ecouter() {
    $.addEventListener('click', ev => { const g = geste(ev); if (g) { GESTES[g[0]](g[1].dataset[g[0]], g[1]); } });
    $.addEventListener('change', ev => { if (ev.target.id === 'db-date') { changerDate(ev.target.value); } });
    $.addEventListener('input', ev => {
      if (!ev.target.dataset.tjq) { return; }
      S.tjQ = ev.target.value; $.querySelector('#tj-q-res').innerHTML = tjResultats(S.tjNiv); tjRechercheCharger();
    });
    // A photo that no longer loads: its address has expired, a new one is asked for.
    $.addEventListener('error', ev => { if (ev.target.dataset && ev.target.dataset.cqimg) { ev.target.parentNode.classList.add('perdue'); ev.target.remove(); cqRelire(); } }, true);
    document.addEventListener('keydown', touche);
    etroit.addEventListener('change', rendre);
    setInterval(() => { if (S.date === AUJ && !document.hidden && !S.cqVoir && !S.soir && $.isConnected) { charger(true); } }, 300000);
  }

  window.DashTaches = {
    racine(shop, o) {
      Object.assign(S, { shop: String(shop), nom: o.nomShop, api: o.apiBase, date: o.date && o.date <= AUJ ? o.date : AUJ, tel: o.tel || null });
      $.className = S.tel ? 'sd-fig mob' : 'sd-fig'; $.id = S.tel ? '' : 'dash';
      ecouter(); charger(false);
      return $;
    },
    /** The phone draws its own pages with the same readings and the same pieces. */
    interne: { S, cleTJ, tjPct, tjCouleur, hhmm, cqListe, cqPhoto, cqNom, cqQuand, annonceControle, rendTachesMag, charger, changerDate, rendre },
  };
})();
