/* Costs of the month: one line per cost, added, changed, deleted or copied from the month before.
   Layout of the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js « Frais » and frais.js), written for the Panel.
   VAT of a cost has no place in TF Buddy yet: its columns are shown grey, « en construction ». */
(function () {
  'use strict';
  const T = window.DashTfb, esc = T.esc;
  const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  const st = { shop: null, api: '', el: null, mois: '', D: null, err: null, seq: 0, msg: null, occ: null, ed: null, form: null, res: null };
  const C = T.client(st, { prefixeGet: '/dashboard/frais', prefixePost: '/dashboard/frais' });

  const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const ceMois = () => iso(new Date()).slice(0, 7);
  const moisMax = () => (+ceMois().slice(0, 4) + 1) + '-12';
  const decaler = (m, n) => iso(new Date(+m.slice(0, 4), +m.slice(5) - 1 + n, 1)).slice(0, 7);
  const moisLib = m => MOIS[+m.slice(5, 7) - 1] + ' ' + m.slice(0, 4);
  const jourLib = d => d.slice(8, 10) + '/' + d.slice(5, 7) + '/' + d.slice(0, 4);
  const eur = n => (+n).toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
  const pl = (n, un, plusieurs) => n + ' ' + (n > 1 ? plusieurs : un);
  const off = x => x ? ' disabled' : '';
  const SOON = '<small>en construction</small>';

  /** An amount as typed in Belgium: « 1.234,56 », « 1 234,56 », « 1234.56 ». Unreadable: NaN. */
  function nombre(v) {
    let t = String(v == null ? '' : v).replace(/[\s\u00a0\u2009\u202f€]/g, '');
    if (t.includes(',')) { if (!/^\d{1,3}(\.\d{3})*,\d*$|^\d+,\d*$/.test(t)) { return NaN; } t = t.replace(/\./g, '').replace(',', '.'); }
    else if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(t)) { t = t.replace(/\./g, ''); }
    return /^(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) : NaN;
  }

  /* The form « Ajouter un frais » */

  const formNeuf = () => ({ nom: '', type: '', montant: '', base: 'mois', mois: st.mois, repeter: 'mois', jour: '1' });
  function moisDe(F) {
    const m = +F.mois.slice(5, 7), de = F.repeter === 'annee' ? 1 : m, a = F.repeter === 'mois' ? m : 12, L = [];
    for (let i = de; i <= a; i++) { L.push(F.mois.slice(0, 5) + String(i).padStart(2, '0')); }
    return L;
  }
  const plage = L => L.length === 1 ? moisLib(L[0]) : MOIS[+L[0].slice(5) - 1] + ' → ' + moisLib(L[L.length - 1]);
  const jourOk = F => /^\d{1,2}$/.test(F.jour) && +F.jour >= 1 && +F.jour <= 31;
  function manque(F) {
    return [F.nom.trim() ? '' : 'le libellé', nombre(F.montant) > 0 ? '' : 'le montant', st.D && st.D.types.length && !F.type ? 'le type' : '',
      jourOk(F) ? '' : 'le jour (1 à 31)'].filter(Boolean).join(', ');
  }
  function apercu(F) {
    const m = manque(F);
    if (m) { return 'À indiquer : ' + m + '.'; }
    const L = moisDe(F), n = L.length, v = nombre(F.montant), c = Math.round(v * 100);
    const mois = F.base === 'total' ? Math.floor(c / n) / 100 : c / 100, dernier = F.base === 'total' ? (c - Math.floor(c / n) * (n - 1)) / 100 : mois;
    return `${plage(L)}, le ${+F.jour === 1 ? '1er' : +F.jour}${n > 1 ? ' de chaque mois' : ''} : ${eur(mois)}${n > 1 ? ' par mois' : ''}${dernier !== mois ? ', le dernier ' + eur(dernier) : ''}${n > 1 ? ' · ' + eur(F.base === 'total' ? v : mois * n) + ' en tout' : ''}.`;
  }
  const bouton = F => { const n = moisDe(F).length; return n > 1 ? 'Ajouter les ' + n + ' mois' : 'Ajouter le frais'; };

  function seg(k, options) {
    return `<span class="seg">${options.map(([v, l]) => `<button type="button" class="${st.form[k] === v ? 'is-on' : ''}" aria-pressed="${st.form[k] === v}" data-act="choix" data-k="${k}" data-v="${v}">${l}</button>`).join('')}</span>`;
  }
  const segGris = L => `<span class="seg sd-soon" aria-disabled="true">${L.map(l => `<button type="button" disabled>${l}</button>`).join('')}</span>`;
  const champ = (id, lib, corps) => `<div class="pm-f"><label for="${id}">${lib}</label>${corps}</div>`;
  const groupe = (lib, corps) => `<div class="pm-f" role="group" aria-label="${lib}"><label>${lib}</label>${corps}</div>`;
  const optionsTypes = v => `<option value="">— choisir —</option>` + st.D.types.map(t => `<option value="${esc(t.id)}"${String(t.id) === String(v) ? ' selected' : ''}>${esc(t.nom)}</option>`).join('');

  function carteAjout() {
    const F = st.form, an = +ceMois().slice(0, 4), annees = [an - 1, an, an + 1];
    const mois = F.repeter === 'annee'
      ? annees.map(y => `<option value="${y}${F.mois.slice(4)}"${+F.mois.slice(0, 4) === y ? ' selected' : ''}>${y}</option>`).join('')
      : annees.map(y => `<optgroup label="${y}">${MOIS.map((nom, i) => { const v = y + '-' + String(i + 1).padStart(2, '0'); return `<option value="${v}"${v === F.mois ? ' selected' : ''}>${nom} ${y}</option>`; }).join('')}</optgroup>`).join('');
    return `<div class="db-card fx-aj"><div class="ct"><span class="db-lab">Ajouter un frais</span><span class="db-mini">une ligne par mois</span></div>
      <div class="fx-aj-f">
        <div class="pm-row fx-aj-r1">
          ${champ('fx-nom', 'Libellé', `<input class="pm-in" id="fx-nom" data-in="nom" maxlength="120" autocomplete="off" placeholder="ex. Assurance incendie" value="${esc(F.nom)}">`)}
          ${st.D.types.length ? champ('fx-type', 'Type de frais', `<select class="pm-in" id="fx-type" data-in="type">${optionsTypes(F.type)}</select>`) : ''}
          ${champ('fx-montant', 'Montant', `<span class="pm-eur"><input class="pm-in" id="fx-montant" data-in="montant" inputmode="decimal" autocomplete="off" placeholder="0,00" value="${esc(F.montant)}"><i>€</i></span>`)}
          ${groupe('Le montant est', seg('base', [['mois', 'par mois'], ['total', 'un total à répartir']]))}
        </div>
        <div class="pm-row fx-aj-r2">
          ${champ('fx-mois', F.repeter === 'annee' ? 'Année' : F.repeter === 'fin' ? 'À partir de' : 'Mois', `<select class="pm-in" id="fx-mois" data-in="mois">${mois}</select>`)}
          ${champ('fx-jour', 'Jour du mois', `<input class="pm-in fx-aj-j" id="fx-jour" data-in="jour" inputmode="numeric" maxlength="2" autocomplete="off" value="${esc(F.jour)}" title="Au-delà de la fin du mois : le dernier jour">`)}
          ${groupe('Répéter', seg('repeter', [['mois', 'ce mois seulement'], ['fin', 'jusqu’en décembre'], ['annee', 'toute l’année']]))}
          <div class="pm-f"><label class="sd-soon">TVA comprise dans le montant ? ${SOON}</label>${segGris(['Oui', 'Non'])}</div>
        </div>
        <div class="fx-aj-pied"><span class="fx-aj-ap" data-apercu>${esc(apercu(F))}</span><button type="button" class="db-btn fx-aj-ok" data-act="ajouter"${off(st.occ || manque(F))}>${st.occ === 'ajout' ? 'Envoi…' : esc(bouton(F))}</button></div>
      </div>${resultat()}</div>`;
  }

  /** What the last addition created, month by month, and its undo. */
  function resultat() {
    const R = st.res;
    if (!R) { return ''; }
    const ok = R.lignes.filter(x => x.ok), ko = R.lignes.find(x => !x.ok);
    const suite = !ko ? '' : ko.incertain
      ? `<br>TF Buddy n’a pas répondu pour ${esc(moisLib(ko.mois))} : relisez ce mois avant de recommencer. Les mois suivants n’ont pas été envoyés.`
      : `<br>TF Buddy refuse ${esc(moisLib(ko.mois))} : ${esc(ko.erreur || '')}. Les mois suivants n’ont pas été envoyés.`;
    return `<div class="fx-aj-res${ko ? ' ko' : ''}" role="status"><b>${esc(R.poste)}</b> : ajouté pour ${esc(plage(ok.map(x => x.mois)))}${R.reporte ? ' ; TF Buddy le reporte lui-même sur les mois suivants' : ''}.${suite}
      ${ok.every(x => x.id) ? `<button type="button" class="db-btn" data-act="annuler-ajout"${off(st.occ)}>${st.occ === 'annuler' ? 'Annulation…' : 'Annuler cet ajout'}</button>` : ''}</div>`;
  }

  /* The month */

  const relireBtn = '<button type="button" class="db-btn" data-act="relire">↻ Relire</button>';

  function cartePostes() {
    const D = st.D;
    const lignes = D.lignes.map(l => `<tr><td>${esc(l.poste)}${l.type ? `<span class="sub">${esc(l.type)}</span>` : ''}</td><td class="n">${eur(l.montant)}</td>
      <td>${segGris(['Oui', 'Non'])}</td><td>${segGris(['0 %', '6 %', '12 %', '21 %'])}</td><td class="n sd-soon">—</td><td class="n sd-soon">—</td></tr>`).join('');
    return `<div class="db-card"><div class="ct"><span class="db-lab">Les frais du mois</span><span class="db-mini">${pl(D.lignes.length, 'poste', 'postes')} · la TVA de chaque frais est en construction</span></div>
      <div class="table-scroll"><table class="fx-t"><thead><tr><th>Poste</th><th class="n">Montant saisi</th><th class="sd-soon">TVA comprise ?</th><th class="sd-soon">Taux de TVA</th><th class="n sd-soon">Hors TVA</th><th class="n sd-soon">TVA</th></tr></thead>
      <tbody>${lignes}<tr class="tot"><td>Total du mois</td><td class="n">${eur(D.saisi)}</td><td colspan="4"></td></tr></tbody></table></div></div>`;
  }

  function carteLignes() {
    const D = st.D, L = D.detail, occ = st.occ, avant = moisLib(decaler(st.mois, -1));
    const remplace = L.length ? `, à la place ${L.length > 1 ? 'des ' + L.length : 'de celui'} de ${moisLib(st.mois)}` : '';
    let h = `<div class="db-card frl"><div class="ct"><span class="db-lab">Les lignes du mois</span><span class="db-mini">${pl(L.length, 'ligne', 'lignes')}</span></div>
      <div class="frl-barre"><button type="button" class="db-btn" data-act="copier"${off(occ)}>${occ === 'copier' ? 'Copie…' : 'Copier du mois précédent'}</button><span class="frl-aide">les frais de ${esc(avant + remplace)}</span></div>`;
    if (!L.length) { return h + `<p class="frl-vide">Aucun frais en ${esc(moisLib(st.mois))}.</p></div>`; }
    const rows = L.map(l => {
      const E = st.ed;
      if (E && E.id === l.id) {
        return `<tr class="frl-ed"><td><input type="date" class="pm-in" data-ed="date" min="2020-01-01" max="${esc(D.moisMax)}-31" value="${esc(E.date)}" aria-label="Date"></td>
          <td><select class="pm-in" data-ed="type" aria-label="Type">${optionsTypes(E.type)}</select></td>
          <td><input class="pm-in" data-ed="description" maxlength="255" autocomplete="off" value="${esc(E.description)}" aria-label="Description"></td>
          <td class="n"><input class="pm-in frl-m" data-ed="montant" inputmode="decimal" autocomplete="off" value="${esc(E.montant)}" aria-label="Montant"></td>
          <td class="frl-act"><button type="button" class="db-btn frl-ok" data-act="enregistrer"${off(occ)}>${occ === l.id ? 'Envoi…' : 'Enregistrer'}</button><button type="button" class="linklike" data-act="fermer"${off(occ)}>Annuler</button></td></tr>`;
      }
      return `<tr${occ === l.id ? ' class="enc"' : ''}><td>${l.date ? esc(jourLib(l.date)) : '<span class="mu">—</span>'}</td><td>${esc(l.typeNom || '—')}</td><td>${l.description ? esc(l.description) : '<span class="mu">—</span>'}</td><td class="n">${eur(l.montant)}</td>
        <td class="frl-act"><button type="button" class="linklike" data-act="modifier" data-id="${l.id}"${off(occ)}>Modifier</button><button type="button" class="linklike" data-act="supprimer" data-id="${l.id}"${off(occ)}>${occ === l.id ? 'Suppression…' : 'Supprimer'}</button></td></tr>`;
    }).join('');
    return h + `<div class="table-scroll"><table class="fx-t frl-t"><thead><tr><th>Date</th><th>Type</th><th>Description</th><th class="n">Montant</th><th></th></tr></thead>
      <tbody>${rows}<tr class="tot"><td colspan="3">Total des lignes</td><td class="n">${eur(D.saisi)}</td><td></td></tr></tbody></table></div></div>`;
  }

  function page() {
    const D = st.D, lib = moisLib(st.mois);
    let h = `<div class="fx"><div class="fx-nav"><span class="db-lab">Mois</span><button type="button" class="db-btn" data-act="mois" data-v="-1" aria-label="Mois précédent"${off(st.mois <= '2020-01')}>‹</button><span class="fx-mois" aria-live="polite">${esc(lib)}</span><button type="button" class="db-btn" data-act="mois" data-v="1" aria-label="Mois suivant"${off(st.mois >= moisMax())}>›</button>${st.mois !== ceMois() ? '<button type="button" class="db-btn" data-act="mois" data-v="0">Ce mois-ci</button>' : ''}</div>
      <p class="fx-intro">Les frais du magasin, mois par mois. Un frais qui manque s’ajoute plus bas, pour le mois ou toute l’année.</p>`;
    if (st.msg) { h += `<p class="frl-msg ${st.msg.cls}" role="status">${esc(st.msg.texte)}${st.msg.relire ? ' <button type="button" class="linklike" data-act="relire">Relire le mois</button>' : ''}</p>`; }
    if (st.err) { return h + `<div class="db-err">Frais : ${esc(st.err)} ${relireBtn}</div></div>`; }
    if (!D) { return h + C.attente('Lecture des frais…') + '</div>'; }
    if (!D.lu) { return h + `<div class="db-alerte">TF Buddy n’a pas répondu pour les frais de ${esc(lib)}. ${relireBtn}</div></div>`; }
    if (D.lignes.length) {
      h += `<div class="ac"><div class="ac-cle"><span class="v">${eur(D.saisi)}</span><span class="q">${esc('de frais saisis en ' + lib)}<small>${pl(D.detail.length, 'ligne', 'lignes')}</small></span></div></div>` + cartePostes();
    } else { h += `<div class="db-alerte">Aucun frais saisi en ${esc(lib)}.</div>`; }
    return h + carteLignes() + carteAjout() + `<section class="card sd-soon-card" aria-disabled="true"><h2>Frais hors TVA et effet sur le résultat ${SOON}</h2>
      <p>La TVA de chaque frais n’a pas encore sa place dans TF Buddy : le hors TVA et la part des frais dans le résultat viendront ensuite.</p></section></div>`;
  }

  function rendre() {
    const a = document.activeElement, cle = a && st.el.contains(a) ? ['data-in', 'data-ed'].map(k => a.hasAttribute(k) ? `[${k}="${a.getAttribute(k)}"]` : '').join('') || (a.id && '#' + a.id)
      || (a.dataset.act ? `[data-act="${a.dataset.act}"]` + (a.dataset.v ? `[data-v="${a.dataset.v}"]` : '') + (a.dataset.k ? `[data-k="${a.dataset.k}"]` : '') + (a.dataset.id ? `[data-id="${a.dataset.id}"]` : '') : '') : '';
    st.el.innerHTML = page();
    const b = cle && st.el.querySelector(cle);
    if (b) { b.focus(); }
  }

  function charger() {
    const n = ++st.seq;
    return C.get('/mois', { shop: st.shop, mois: st.mois }).then(d => { if (n === st.seq) { st.D = d; st.err = null; } })
      .catch(e => { if (n === st.seq) { st.err = e.message; } }).finally(() => { if (n === st.seq) { rendre(); } });
  }
  function ouvrirMois(m) {
    Object.assign(st, { mois: m, D: null, err: null, msg: null, ed: null, res: null });
    if (!st.form.nom && !st.form.montant) { st.form = formNeuf(); }
    rendre(); charger();
  }

  /** One write. Without an answer the outcome is uncertain: said as such, never sent again. */
  function envoyer(quoi, chemin, corps, suite) {
    if (st.occ) { return; }
    st.occ = quoi; st.msg = null; rendre();
    C.post(chemin, corps).then(r => { suite(r); return charger(); }).catch(e => {
      const j = e.corps || {};
      st.msg = { cls: j.incertain ? 'incertain' : 'ko', texte: j.error || j.texte || e.message, relire: !!(j.incertain || j.relire) };
    }).finally(() => { st.occ = null; rendre(); });
  }
  const dire = r => { st.ed = null; st.msg = { cls: 'ok', texte: r.texte || 'Enregistré.' }; };

  function geste(ev) {
    const b = ev.target.closest('[data-act]');
    if (!b || b.disabled) { return; }
    const D = st.D, F = st.form, l = D && D.detail && D.detail.find(x => x.id === +b.dataset.id);
    switch (b.dataset.act) {
      case 'mois': ouvrirMois(+b.dataset.v ? decaler(st.mois, +b.dataset.v) : ceMois()); break;
      case 'relire': st.msg = null; st.D = null; st.err = null; rendre(); charger(); break;
      case 'choix': F[b.dataset.k] = b.dataset.v; rendre(); break;
      case 'modifier':
        if (l) { st.msg = null; st.ed = { id: l.id, date: l.date || '', type: l.type || '', description: l.description, montant: String(l.montant.toFixed(2)).replace('.', ',') }; rendre(); st.el.querySelector('[data-ed="montant"]').focus(); }
        break;
      case 'fermer': st.ed = null; rendre(); break;
      case 'enregistrer': {
        const E = st.ed, m = nombre(E.montant);
        if (!(m > 0) || !E.date || !E.type) { st.msg = { cls: 'ko', texte: 'Indiquez la date, le type et un montant positif.' }; rendre(); return; }
        envoyer(E.id, '/modifier', { shop: st.shop, id: E.id, mois: st.mois, date: E.date, type: E.type, description: E.description.trim(), montant: m }, dire);
        break;
      }
      case 'supprimer':
        if (l) {
          T.confirmer({ titre: 'Supprimer ce frais ?', texte: `${l.description || l.typeNom || 'Frais'}, ${eur(l.montant)}${l.date ? ', du ' + jourLib(l.date) : ''}.`, ok: 'Supprimer', danger: true })
            .then(oui => { if (oui) { envoyer(l.id, '/supprimer', { shop: st.shop, id: l.id, mois: st.mois }, dire); } });
        }
        break;
      case 'copier': {
        const n = D.detail.length, partir = () => envoyer('copier', '/copier', { shop: st.shop, mois: st.mois, remplace: n }, dire);
        if (!n) { partir(); return; }
        T.confirmer({ titre: `Remplacer les frais de ${moisLib(st.mois)} ?`, texte: `${n > 1 ? 'Les ' + n + ' frais' : 'Le frais'} de ce mois ${n > 1 ? 'sont supprimés' : 'est supprimé'}, puis ceux de ${moisLib(decaler(st.mois, -1))} sont copiés.`, ok: 'Remplacer', danger: true })
          .then(oui => { if (oui) { partir(); } });
        break;
      }
      case 'ajouter': {
        if (manque(F)) { return; }
        const L = moisDe(F), partir = () => envoyer('ajout', '/ajout', { shop: st.shop, nom: F.nom.trim(), type: F.type || null, montant: nombre(F.montant), base: F.base, mois: F.mois, jour: +F.jour, repeter: F.repeter },
          r => { st.res = r; st.form = formNeuf(); });
        if (L.length === 1) { partir(); return; }
        T.confirmer({ titre: `Ajouter « ${F.nom.trim()} » pour ${L.length} mois ?`, texte: `${plage(L)}, une ligne par mois.`, ok: bouton(F) }).then(oui => { if (oui) { partir(); } });
        break;
      }
      case 'annuler-ajout': {
        const lignes = st.res.lignes.filter(x => x.ok).map(x => ({ id: x.id, mois: x.mois }));
        T.confirmer({ titre: 'Annuler cet ajout ?', texte: `${pl(lignes.length, 'ligne est supprimée', 'lignes sont supprimées')}.`, ok: 'Supprimer', danger: true })
          .then(oui => { if (oui) { envoyer('annuler', '/annuler', { shop: st.shop, lignes }, r => { st.res = null; dire(r); }); } });
        break;
      }
    }
  }

  /** Typing does not redraw the page: the preview and the button follow. */
  function saisie(ev) {
    const t = ev.target, F = st.form;
    if (t.dataset.ed) { st.ed[t.dataset.ed] = t.value; return; }
    if (!t.dataset.in) { return; }
    F[t.dataset.in] = t.value;
    if (t.dataset.in === 'type' && !F.nom.trim() && t.value) { F.nom = t.selectedOptions[0].textContent; st.el.querySelector('[data-in="nom"]').value = F.nom; }
    st.el.querySelector('[data-apercu]').textContent = apercu(F);
    const b = st.el.querySelector('[data-act="ajouter"]'); b.disabled = !!st.occ || !!manque(F); if (!st.occ) { b.textContent = bouton(F); }
  }

  window.DashFrais = {
    racine(shop, o) {
      Object.assign(st, { shop: String(shop), api: o.apiBase, mois: ceMois() });
      st.form = formNeuf();
      st.el = document.createElement('div'); st.el.className = 'fx-module';
      st.el.addEventListener('click', geste); st.el.addEventListener('input', saisie);
      rendre(); charger();
      return st.el;
    },
  };
})();
