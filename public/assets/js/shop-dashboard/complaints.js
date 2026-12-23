/* Complaints about delivered products, and the « Hors produit » tab (drawn by purchases.js).
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js, the « Réclamation » view). */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const S = { shop: null, api: '', liste: null, refs: null, errListe: '', errRefs: '', plafonds: {}, rc: null, rcFiltre: 'tout', rcFour: '', rcFait: null, rcMode: null, rcOng: 'produits', onOnglet() {} };
  const C = window.DashTfb.client(S);
  const $ = document.createElement('div');
  const local = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const AUJ = local(new Date());
  const nf = (n, d) => Number(n).toLocaleString('fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d });
  const fE = n => n == null ? '—' : nf(Math.round(n) || 0, 0) + ' €';
  const fU = n => n == null ? '—' : nf(n, 2) + ' €';
  const fD = d => d ? d.slice(8, 10) + '/' + d.slice(5, 7) : '';

  function lireListe() {
    return C.get('/dashboard/reclamations', { shop: S.shop }).then(d => { S.liste = d; S.errListe = ''; }, e => { S.errListe = e.message; }).then(rendre);
  }
  function lireRefs() {
    return C.get('/dashboard/reclamations/refs', { shop: S.shop }).then(d => { S.refs = d; S.errRefs = ''; }, e => { S.errRefs = e.message; }).then(rendre);
  }
  function lirePlafond(cle, prm) {
    S.plafonds[cle] = null;
    C.get('/dashboard/reclamations/plafond', Object.assign({ shop: S.shop }, prm)).then(d => { S.plafonds[cle] = d; rcMajEnvoi(); }, () => {});
  }
  /** Codes whose product was chosen by hand here: kept on this device, for this shop. */
  const cleCodes = () => 'sd.codes.' + S.shop;
  function codesConnus() { try { return JSON.parse(localStorage.getItem(cleCodes())) || {}; } catch (e) { return {}; } }
  function retenirCode(code, id) {
    try { localStorage.setItem(cleCodes(), JSON.stringify(Object.assign(codesConnus(), { [code]: id }))); return true; } catch (e) { return false; }
  }
  /** TF Buddy knows the barcodes of the packs; without an answer the product is chosen by hand. */
  function demanderCode(R, sc) {
    const codes = [...new Set([sc.code, sc.gtin, sc.gtin.replace(/^0+/, ''), sc.code.replace(/^0+(?=\d{8})/, ''), ...sc.textes])].filter(Boolean);
    C.post('/dashboard/achats/codes', { codes }).then(d => (d.matieres || [])[0], () => null).then(m => {
      if (S.rc !== R || R.scan !== sc) { return; }
      sc.demande = 'faite';
      const F = rcRefs();
      if (m && F && F.matieres.some(x => String(x.id) === String(m.id))) { R.matiere = String(m.id); R.livraison = null; R.q = ''; sc.etat = 'ok'; sc.par = 'tfb'; sc.matiere = R.matiere; }
      rendre();
    });
  }

  const RC_MAX = 4;
  const RC_MOTIFS = { size_or_weight_issue: 'Taille ou poids', broken_packaging: 'Emballage abîmé', incorrect_information: 'Informations incorrectes',
    lack_of_conformity: 'Non conforme à la commande', incorrect_quantity_of_products_in_package: 'Quantité dans l’emballage',
    product_quality: 'Qualité du produit', other: 'Autre raison' };
  const rcPremiere = t => String(t || '').split(/\r?\n/).map(x => x.trim()).find(Boolean) || '';
  const rcSansBonjour = t => String(t || '').replace(/^\s*bonjour[\s,.!]*/i, '');
  const rcJours = d => d ? Math.max(0, Math.round((new Date(AUJ + 'T12:00:00') - new Date(d + 'T12:00:00')) / 86400000)) : null;
  const rcPl = (n, mot) => n + ' ' + mot + (n > 1 ? 's' : '');
  const rcNorm = s => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  /** Une citation courte se coupe entre deux mots, pas au milieu d'un. */
  const rcCoupe = (t, n) => { t = String(t || ''); if (t.length <= n) { return t; } const c = t.slice(0, n), i = c.lastIndexOf(' '); return (i > n * 0.6 ? c.slice(0, i) : c).replace(/[\s,;:.(«-]+$/, '') + '…'; };

  /** L'état d'une réclamation, vu du magasin : « ouverte » n'est pas un
   * statut du panel, c'est une réclamation que personne n'a suivie d'effet. */
  function rcEtat(l) {
    if (l.statut === 'REJECTED') { return { c: 'ko', lib: 'Refusée' }; }
    if (l.statut === 'ACCEPTED' && l.reponse) { return { c: 'ok', lib: 'Réglée' }; }
    if (l.statut === 'ACCEPTED') { return { c: 'sans', lib: 'Acceptée · sans suite' }; }
    if (l.reponse) { return { c: 'ok', lib: 'Répondue' }; }
    return { c: 'att', lib: 'Envoyée · en attente' };
  }
  function rcLignes() { const D = S.liste; return D && Array.isArray(D.lignes) ? D.lignes.filter(l => l.type ? l.type === 'produit' : l.idMatiere && l.motifCode !== 'delivery_issue') : []; }
  const RC_COMP = { CREDIT_NOTE: 'note de crédit', REPLACEMENT: 'remplacement', REFUND: 'remboursement', DISCOUNT: 'remise', NONE: 'aucune' };

  function rcCarte(l) {
    const e = rcEtat(l), j = rcJours(l.le);
    const nPh = l.pj || 0;
    let rep;
    if (e.c === 'ok' || e.c === 'ko') {
      rep = `<div class="rep ${e.c}"><b>${esc(l.fournisseur)}${l.reponseLe ? ' · ' + fD(l.reponseLe) : ''} :</b> ${esc(rcCoupe(rcPremiere(rcSansBonjour(l.reponse)), 160))}</div>`;
    } else if (e.c === 'sans') {
      rep = `<div class="rep sans">Acceptée, aucune suite${j != null ? ' depuis ' + rcPl(j, 'jour') : ''} — à relancer chez ${esc(l.fournisseur)}</div>`;
    } else {
      rep = `<div class="rep att">Envoyée ${j ? 'il y a ' + rcPl(j, 'jour') : 'aujourd’hui'} — en attente de ${esc(l.fournisseur)}</div>`;
    }
    const bouts = [];
    if (l.qte != null) { bouts.push(nf(l.qte, l.qte % 1 ? 1 : 0) + (l.unite ? ' ' + esc(l.unite) : '')); }
    if (l.motif) { bouts.push(esc(RC_MOTIFS[l.motifCode] || l.motif)); }
    if (l.montant) { bouts.push(fE(l.montant)); }
    bouts.push(nPh ? '' + rcPl(nPh, 'photo') : 'sans photo');
    const tx = rcPremiere(l.texte);
    const suite = [l.qteAcceptee != null ? nf(l.qteAcceptee, l.qteAcceptee % 1 ? 1 : 0) + ' accepté' + (l.qteAcceptee > 1 ? 's' : '') : '',
      l.compensation ? 'compensation : ' + esc(RC_COMP[String(l.compensation).toUpperCase()] || String(l.compensation).toLowerCase().replace(/_/g, ' ')) : '',
      l.action ? 'demandé : ' + esc(RC_COMP[String(l.action).toUpperCase()] || String(l.action).toLowerCase().replace(/_/g, ' ')) : ''].filter(Boolean);
    const pieces = Array.isArray(l.pieces) ? l.pieces : [];
    return `<div class="rc-carte"><div class="l1"><span class="rc-st ${e.c}">${esc(e.lib)}</span><span class="d">${esc(fD(l.le))}${l.cle ? ' · ' + esc(l.cle) : l.id ? ' · n° ' + l.id : ''}</span></div>
      <b class="ref">${esc(l.reference || 'Réclamation')}</b><div class="l2">${bouts.join(' · ')}</div>
      <div class="l2">${[l.fournisseur ? esc(l.fournisseur) : '', l.commande ? 'commande ' + esc(l.commande) : '', l.sku ? 'SKU ' + esc(l.sku) : ''].filter(Boolean).join(' · ')}</div>
      ${suite.length ? `<div class="l2">${suite.join(' · ')}</div>` : ''}${l.resolution ? `<div class="tx">${esc(l.resolution)}</div>` : ''}
      ${tx ? `<div class="tx">${esc(tx)}</div>` : ''}${pieces.length ? `<div class="l2">${pieces.map(x => `<button class="rc-lien" data-rcpiece="${esc(x.uuid)}">${esc(x.nom || 'pièce jointe')}</button>`).join(' · ')}</div>` : ''}${rep}</div>`;
  }

  /* Le brouillon du formulaire : il survit au changement d'onglet. */
  function rcNeuf() { return { photos: [], traite: 0, matiere: null, q: '', livraison: null, qte: '1', motif: null, note: '', envoi: false, err: null, scan: null }; }
  function rcForm() { if (!S.rc) { S.rc = rcNeuf(); } return S.rc; }
  /** Scanner ou saisir le produit : le dernier choix du téléphone, le scan d'abord. */
  function rcMode() {
    if (!S.rcMode) { try { S.rcMode = localStorage.getItem('db.rcMode') === 'saisie' ? 'saisie' : 'scan'; } catch (e) { S.rcMode = 'scan'; } }
    return S.rcMode;
  }
  function rcRefs() { const F = S.refs; return F && !F.indispo ? F : null; }
  function rcFournNom(F, id) { const f = (F && F.fournisseurs || []).find(x => String(x.id) === String(id)); return f ? String(f.nom).trim() : 'le fournisseur'; }
  function rcMatiere(F, R) { return R.matiere ? (F.matieres || []).find(m => String(m.id) === String(R.matiere)) || null : null; }
  function rcQte(R) { const n = parseFloat(String(R.qte).replace(',', '.')); return isFinite(n) && n > 0 ? Math.round(n * 100) / 100 : null; }
  /** Les livraisons du fournisseur du produit : les reçues d'abord (déjà
   * réclamées, ou attendues à ce jour), la plus récente en tête. */
  function rcLivraisons(F, m) {
    const L = m ? (F.livraisons || []).filter(l => String(l.fournisseur) === String(m.fournisseur)) : [];
    const recue = l => l.source !== 'en cours' || (l.attendue && l.attendue <= AUJ);
    const date = l => l.attendue || l.le || '';
    return L.filter(recue).sort((a, b) => date(b).localeCompare(date(a))).concat(L.filter(l => !recue(l)).sort((a, b) => date(a).localeCompare(date(b))));
  }
  function rcLivraison(F, R) {
    const L = rcLivraisons(F, rcMatiere(F, R));
    // Une livraison demandée (« réclamer » depuis Reçues, ou choisie) : elle, ou aucune. Sans demande : la plus récente reçue.
    if (R.livraison != null && R.livraison !== '') { return L.find(l => String(l.id) === String(R.livraison)) || null; }
    return L[0] || null;
  }
  function rcLivLib(l) {
    const quand = l.source === 'livrée' ? 'livrée le ' + fD(l.le) : l.source !== 'en cours' ? 'réclamée le ' + fD(l.le)
      : (l.attendue ? (l.attendue <= AUJ ? 'attendue le ' : 'à venir le ') + fD(l.attendue) : 'commandée le ' + fD(l.le));
    return quand + ' · …' + String(l.cle || l.id).slice(-6);
  }
  /** Les produits que CE magasin a déjà réclamés : on les retrouve d'une
   * livraison à l'autre, ils viennent en premier. */
  function rcHabituels(F) {
    const n = {};
    rcLignes().forEach(l => {
      const m = (F.matieres || []).find(x => x.sku && x.sku === l.sku && rcFournNom(F, x.fournisseur) === String(l.fournisseur).trim())
        || (F.matieres || []).find(x => x.sku && x.sku === l.sku);
      if (m) { n[m.id] = (n[m.id] || 0) + 1; }
    });
    return Object.keys(n).sort((a, b) => n[b] - n[a]).slice(0, 4).map(id => (F.matieres || []).find(m => String(m.id) === id)).filter(Boolean);
  }
  function rcSuggestions() {
    const R = rcForm(), F = rcRefs(); if (!F) { return ''; }
    const q = rcNorm(R.q).trim();
    if (q.length < 2) { return ''; }
    const M = (F.matieres || []).filter(m => rcNorm(m.nom).includes(q) || rcNorm(m.sku).includes(q)).slice(0, 7);
    if (!M.length) { return `<div class="vide">Aucun produit ne contient « ${esc(R.q)} ».</div>`; }
    return M.map(m => `<button data-rcmat="${esc(m.id)}"><span>${esc(m.nom)}</span><small>${esc(rcFournNom(F, m.fournisseur))} · SKU ${esc(m.sku)}${m.unite ? ' · ' + esc(m.unite) : ''}</small></button>`).join('');
  }
  /** Ce qui manque pour envoyer, dans l'ordre de l'écran. */
  function rcManque(F, R) {
    if (!R.photos.length) { return R.traite ? 'Photo en cours…' : 'Ajoutez d’abord une photo'; }
    const m = rcMatiere(F, R);
    if (!m) { return 'Choisir le produit'; }
    if (!rcLivraison(F, R)) { return rcLivraisons(F, m).length ? 'Choisir la livraison' : 'Aucune livraison de ' + rcFournNom(F, m.fournisseur); }
    if (!rcQte(R)) { return 'Indiquer combien'; }
    const P = rcPlafond(F, R);
    if (P && rcQte(R) > P.plafond + 1e-9) { return 'Au plus ' + rcQ2(P.plafond) + (P.unite ? ' ' + esc(P.unite) : ''); }
    if (!R.motif) { return 'Choisir le problème'; }
    return '';
  }
  function rcPlafond(F, R) {
    const m = F ? rcMatiere(F, R) : null, l = m ? rcLivraison(F, R) : null;
    if (!m || !l) { return null; }
    const cle = l.id + '|' + m.id;
    if (!(cle in S.plafonds)) { lirePlafond(cle, { livraison: l.id, matiere: m.id }); }
    const P = S.plafonds[cle];
    return P && P.ok && P.plafond != null ? P : null;
  }
  const rcQ2 = n => nf(n, n % 1 ? 2 : 0);
  /** « au plus 24 l, le livré (2 colis de 12 l) » en gris ; au-delà, en bordeaux. */
  function rcMaxTexte(F, R) {
    const P = rcPlafond(F, R); if (!P) { return ''; }
    const m = rcMatiere(F, R), u = P.unite || (m && m.unite) || '', us = u ? ' ' + esc(u) : '', q = rcQte(R);
    const colis = P.colis > 0 ? ` (${rcQ2(P.colis)} colis de ${rcQ2(P.taille)}${us})` : '';
    return q != null && q > P.plafond + 1e-9
      ? `<span class="ko">Au plus ${rcQ2(P.plafond)}${us} : la quantité ${P.livre ? 'livrée' : 'commandée'}${colis}.</span>`
      : `au plus ${rcQ2(P.plafond)}${us}, ${P.livre ? 'le livré' : 'le commandé'}${colis}`;
  }
  function rcValeur(F, R) {
    const m = F ? rcMatiere(F, R) : null, q = rcQte(R);
    if (!m || !q || m.prix == null) { return ''; }
    return `${nf(q, q % 1 ? 2 : 0)} × ${fU(m.prix)} = <b>${fU(q * m.prix)}</b>`;
  }
  function rcBoutonEnvoi(F, R) {
    const manque = F ? rcManque(F, R) : 'Lecture des produits…';
    const lib = R.envoi ? 'Envoi…' : (manque || 'Envoyer à ' + esc(rcFournNom(F, rcMatiere(F, R).fournisseur)));
    return `<button id="rc-envoyer" class="rc-btn" data-rcenvoyer="1" ${manque || R.envoi ? 'disabled' : ''}>${lib}</button>`;
  }

  /** Le formulaire : cinq lignes, dans l'ordre où on les vit au comptoir. */
  function rcFormulaire() {
    const R = rcForm(), F0 = S.refs, F = rcRefs();
    let h = '';
    const f = S.rcFait;
    if (f) {
      h += `<div class="rc-fait"><span class="rond">${RC_ICO.ok}</span><div><b>Envoyée à ${esc(f.fournisseur)}</b><small>${esc(f.nom)} · ${nf(f.qte, f.qte % 1 ? 2 : 0)}${f.unite ? ' ' + esc(f.unite) : ''} · ${f.photos ? rcPl(f.photos, 'photo') : 'sans photo'}${f.id ? ' · n° ' + f.id : ''}</small></div><button data-rcfaitx="1" aria-label="Fermer">${RC_ICO.x}</button></div>`;
      if (f.aRenvoyer) { h += `<div class="rc-err">${esc(f.err || 'La réclamation est partie, mais TF Buddy n’a pas gardé les photos.')} <button class="rc-lien" data-rcrenvoyer="1"${f.envoi ? ' disabled' : ''}>${f.envoi ? 'envoi…' : 'renvoyer les photos'}</button></div>`; }
    }
    // 1. La photo : un seul bouton, l'appareil s'ouvre.
    const P = R.photos, plein = P.length + R.traite >= RC_MAX;
    h += '<div class="rc-champ"><label>La photo <em>obligatoire</em></label>';
    if (P.length || R.traite) {
      h += `<div class="rc-photos">${P.map((p, i) => `<div class="ph"><img src="${p.url}" alt=""><button data-rcsuppr="${i}" aria-label="Retirer la photo">${RC_ICO.x}</button></div>`).join('')}`
        + (R.traite ? '<div class="ph att"><span>…</span></div>' : '')
        + (plein ? '' : '<button class="plus" data-rcphoto="1" aria-label="Une autre photo"><b>' + RC_ICO.plus + '</b>Une autre</button><button class="plus" data-rcimport="1" aria-label="Importer des images depuis vos fichiers"><b>' + RC_ICO.plus + '</b>Importer</button>') + '</div>';
    } else {
      h += '<div class="rc-deux"><button class="rc-prise" data-rcphoto="1"><span>Prendre la photo</span></button><button class="rc-prise rc-import" data-rcimport="1"><span>Importer des images</span></button></div>';
      const ko = rcLignes().filter(l => l.statut === 'REJECTED' && !l.pj && !l.texte);
      if (ko.length) { h += `<div class="rc-aide">${esc(ko[0].fournisseur)} a refusé ${rcPl(ko.length, 'réclamation')} envoyée${ko.length > 1 ? 's' : ''} sans photo ni note : le produit en entier et l’étiquette du carton suffisent.</div>`; }
    }
    h += '</div>';
    // 2. Le produit — et la livraison qui le suit.
    h += '<div class="rc-champ"><label>Le produit</label>';
    if (F) { rcResoudre(F, R); }
    const sc = R.scan, mSel = F ? rcMatiere(F, R) : null, mode = rcMode();
    // Deux façons de dire le produit : scanner l'étiquette, ou le saisir. Le
    // téléphone retient la dernière. Un code inconnu ouvre la saisie : le
    // produit est choisi une fois, puis reconnu.
    const saisie = mode === 'saisie' || (sc && sc.etat === 'inconnu');
    if (!mSel) {
      h += `<div class="rc-mode" role="tablist">${[['scan', RC_CODEBARRE + '<span>Scanner</span>'], ['saisie', '<b aria-hidden="true">' + RC_ICO.clavier + '</b><span>Saisir</span>']]
        .map(o => `<button role="tab" aria-selected="${mode === o[0]}" data-rcmode="${o[0]}" class="${mode === o[0] ? 'on' : ''}">${o[1]}</button>`).join('')}</div>`;
      if (mode === 'scan') {
        h += `<button class="rc-scan" data-rcscan="1"${sc && sc.etat === 'lecture' ? ' disabled' : ''}>${RC_CODEBARRE}<span>${sc && sc.etat === 'lecture' ? 'Lecture du code-barres…' : 'Scanner l’étiquette'}</span></button>`;
        // En direct, la photo reste possible ; en http, on montre où le direct marche.
        if (rcDirectPossible()) { h += '<button class="rc-lien rc-scanalt" data-rcscanphoto="1">ou prendre l’étiquette en photo</button>'; }
      }
    }
    if (sc && sc.etat === 'illisible') { h += '<div class="rc-scanmsg ko">Aucun code-barres lu sur la photo. Reprenez-la de plus près, bien à plat, sans reflet — ou passez sur « Saisir ».</div>'; }
    if (sc && sc.etat === 'erreur') { h += `<div class="rc-scanmsg ko">${esc(sc.err)}</div>`; }
    if (sc && sc.etat === 'lu') { h += `<div class="rc-scanmsg">Code <b>${esc(sc.code)}</b> lu — recherche du produit…</div>`; }
    if (sc && sc.etat === 'inconnu') { h += `<div class="rc-scanmsg">Code <b>${esc(sc.code)}</b> lu, pas encore connu : choisissez le produit une fois, il sera reconnu au prochain scan sur cet appareil.</div>`; }
    if (!F0 && S.errRefs) { h += `<div class="rc-err">${esc(S.errRefs)} <button class="rc-lien" data-rcrelire="1">relire</button></div>`; }
    else if (!F0) { if (saisie || mSel) { h += '<div class="rc-pt">lecture des produits du magasin…</div>'; } }
    else if (!F) { h += `<div class="rc-err">${esc(F0.motif || 'produits indisponibles')}</div>`; }
    else {
      const m = mSel;
      if (m) {
        const L = rcLivraisons(F, m), liv = rcLivraison(F, R);
        h += `<div class="rc-choix"><div><b>${esc(m.nom)}</b><small>${esc(rcFournNom(F, m.fournisseur))} · SKU ${esc(m.sku)}${m.unite ? ' · ' + esc(m.unite) : ''}</small></div><button data-rcmatx="1" aria-label="Changer de produit">${RC_ICO.x}</button></div>`;
        const et = rcEtiquette(sc);
        if (sc && sc.code && (sc.etat === 'ok' || sc.etat === 'appris')) {
          h += `<div class="rc-scanmsg ok">${RC_CODEBARRE}<span>${sc.etat === 'appris' ? 'Code retenu sur cet appareil' : 'Reconnu par le code-barres'}${et ? ' · ' + esc(et) : ''}</span></div>`;
        } else if (et) { h += `<div class="rc-scanmsg ok">${RC_CODEBARRE}<span>${esc(et)}</span></div>`; }
        h += L.length
          ? `<label class="rc-liv">Livraison <select id="rc-liv" data-rcliv="1">${liv ? '' : '<option value="" selected>Choisir la livraison</option>'}${L.map(l => `<option value="${esc(l.id)}"${liv && String(l.id) === String(liv.id) ? ' selected' : ''}>${esc(rcLivLib(l))}</option>`).join('')}</select></label>`
            + (!liv && R.livraison ? `<div class="rc-err">La livraison demandée n’est pas parmi celles de ${esc(rcFournNom(F, m.fournisseur))} pour ce magasin : choisissez la bonne.</div>` : '')
          : `<div class="rc-err">Aucune livraison de ${esc(rcFournNom(F, m.fournisseur))} connue pour ce magasin : la réclamation ne peut pas partir d’ici.</div>`;
      } else if (saisie) {
        const H = rcHabituels(F);
        if (H.length) { h += `<div class="rc-puces">${H.map(x => `<button data-rcmat="${esc(x.id)}">${esc(x.nom)}</button>`).join('')}</div>`; }
        h += `<input id="rc-q" class="rc-in" data-rcq="1" type="search" autocomplete="off" enterkeyhint="search" placeholder="${H.length ? 'Un autre produit' : 'Chercher le produit'} — nom ou SKU" value="${esc(R.q)}">`
          + `<div id="rc-sugg" class="rc-sugg">${rcSuggestions()}</div>`;
      }
    }
    h += '</div>';
    // 3. Combien.
    const mu = F ? rcMatiere(F, R) : null;
    h += `<div class="rc-champ"><label for="rc-qte">Combien${mu && mu.unite ? ' · en ' + esc(mu.unite) : ''}</label><div class="rc-ql"><div class="rc-qte"><button data-rcpas="-1" aria-label="Un de moins">${RC_ICO.moins}</button><input id="rc-qte" data-rcqte="1" inputmode="decimal" autocomplete="off" value="${esc(R.qte)}"><button data-rcpas="1" aria-label="Un de plus">${RC_ICO.plus}</button></div><span id="rc-valeur" class="rc-val">${rcValeur(F, R)}</span></div><div id="rc-max" class="rc-max">${F ? rcMaxTexte(F, R) : ''}</div></div>`;
    // 4. Le problème.
    const motifs = F && F.motifs && F.motifs.length ? F.motifs : Object.keys(RC_MOTIFS).map(k => ({ code: k, nom: RC_MOTIFS[k] }));
    h += `<div class="rc-champ"><label>Le problème</label><div class="rc-puces">${motifs.map(x => `<button data-rcmotif="${esc(x.code)}" class="${R.motif === x.code ? 'on' : ''}">${esc(RC_MOTIFS[x.code] || x.nom)}</button>`).join('')}</div></div>`;
    // 5. Un mot.
    h += `<div class="rc-champ"><label for="rc-note">Un mot pour le fournisseur <em>facultatif</em></label><textarea id="rc-note" class="rc-in" data-rcnote="1" rows="3" maxlength="1500" placeholder="Ce qui ne va pas, comment vous l’avez vu…">${esc(R.note)}</textarea></div>`;
    if (R.err) { h += `<div class="rc-err">${esc(R.err)}</div>`; }
    h += `<div class="rc-envoi">${rcBoutonEnvoi(F, R)}</div>`;
    return `<div class="rc-form" data-scan="${R.scan ? R.scan.etat : ''}" data-nscan="${R.nScan || 0}">${h}</div>`;
  }

  /** Sous le formulaire : ce qui a déjà été réclamé, et ce qu'il en est. */
  function rcHistorique() {
    const D = S.liste, L = rcLignes();
    let h = '<div class="rc-hist"><div class="rc-lab">Mes réclamations · 12 derniers mois</div>';
    if (!D) { return h + (S.errListe ? `<div class="rc-err">${esc(S.errListe)}</div>` : '<div class="rc-pt">lecture de vos réclamations…</div>') + '</div>'; }
    if (D.indispo) { return h + `<div class="rc-err">${esc(D.motif || 'indisponible')}</div></div>`; }
    if (!L.length) { return h + '<div class="rc-pt">Aucune réclamation en 12 mois.</div></div>'; }
    const n = c => L.filter(l => rcEtat(l).c === c).length;
    const F = [['tout', 'Toutes', L.length], ['att', 'En attente', n('att')], ['sans', 'Sans suite', n('sans')], ['ok', 'Réglées', n('ok')], ['ko', 'Refusées', n('ko')]];
    if (S.rcFiltre !== 'tout' && !n(S.rcFiltre)) { S.rcFiltre = 'tout'; }
    const fours = [...new Set(L.map(l => l.fournisseur).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    if (S.rcFour && !fours.includes(S.rcFour)) { S.rcFour = ''; }
    const vis = L.filter(l => (S.rcFiltre === 'tout' || rcEtat(l).c === S.rcFiltre) && (!S.rcFour || l.fournisseur === S.rcFour));
    h += `<div class="rc-resume">${D.ouvertes ? `<b>${D.ouvertes}</b> ouverte${D.ouvertes > 1 ? 's' : ''}` : 'Tout est réglé'}${D.montantOuvert ? ' · ' + fE(D.montantOuvert) + ' au prix d’achat' : ''}</div>`;
    h += `<div class="rc-filtres">${F.filter(f => f[0] === 'tout' || f[2]).map(f => `<button data-rcfiltre="${f[0]}" class="${S.rcFiltre === f[0] ? 'on' : ''}">${f[1]}<b>${f[2]}</b></button>`).join('')}</div>`;
    if (fours.length > 1) { h += `<select class="rc-in" style="margin:0 0 10px" data-rcfour="1" aria-label="Fournisseur"><option value="">Tous les fournisseurs</option>${fours.map(f => `<option${f === S.rcFour ? ' selected' : ''}>${esc(f)}</option>`).join('')}</select>`; }
    return h + vis.map(rcCarte).join('') + '</div>';
  }
  /** Le champ actif garde son focus et sa sélection quand la page se redessine. */
  function rcGarder() {
    const a = document.activeElement;
    if (!a || !a.id || !/^rc-/.test(a.id) || !$.contains(a)) { return null; }
    let deb = null, fin = null; try { deb = a.selectionStart; fin = a.selectionEnd; } catch (e) { /* champ sans sélection */ }
    return { id: a.id, deb: deb, fin: fin };
  }
  function rcRestaurer(g) {
    if (!g) { return; }
    const n = document.getElementById(g.id); if (!n) { return; }
    try { n.focus({ preventScroll: true }); if (g.deb != null) { n.setSelectionRange(g.deb, g.fin); } } catch (e) { /* champ retiré */ }
  }
  /** La quantité change : la valeur et le bouton suivent, sans redessiner. */
  function rcMajEnvoi() {
    const R = rcForm(), F = rcRefs();
    const v = document.getElementById('rc-valeur'); if (v) { v.innerHTML = rcValeur(F, R); }
    const x = document.getElementById('rc-max'); if (x) { x.innerHTML = F ? rcMaxTexte(F, R) : ''; }
    const b = document.getElementById('rc-envoyer'); if (b) { b.outerHTML = rcBoutonEnvoi(F, R); }
  }

  /* La photo : l'appareil, directement — un sélecteur permanent, hors de la
   * page, qu'aucune relecture ne redessine pendant que l'appareil est ouvert. */
  let rcFichier = null, rcFichiers = null;
  /** The files of the device: pictures already taken, several at once. */
  function rcImporter() {
    if (!rcFichiers) {
      rcFichiers = document.createElement('input');
      rcFichiers.type = 'file'; rcFichiers.accept = 'image/*'; rcFichiers.multiple = true; rcFichiers.hidden = true;
      rcFichiers.addEventListener('change', () => { rcAjouter(rcFichiers.files); rcFichiers.value = ''; });
      document.body.appendChild(rcFichiers);
    }
    rcFichiers.click();
  }
  function rcAppareil() {
    if (!rcFichier) {
      rcFichier = document.createElement('input');
      rcFichier.type = 'file'; rcFichier.accept = 'image/*'; rcFichier.hidden = true;
      rcFichier.setAttribute('capture', 'environment');
      rcFichier.addEventListener('change', () => { rcAjouter(rcFichier.files); rcFichier.value = ''; });
      document.body.appendChild(rcFichier);
    }
    rcFichier.click();
  }
  /** Réduite au téléphone (1 600 px, JPEG), comme les photos des plans. */
  function rcReduire(f) {
    return new Promise((ok, ko) => {
      const u = URL.createObjectURL(f), img = new Image();
      img.onload = () => {
        const k = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight));
        const cv = document.createElement('canvas');
        cv.width = Math.max(1, Math.round(img.naturalWidth * k)); cv.height = Math.max(1, Math.round(img.naturalHeight * k));
        cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height);
        URL.revokeObjectURL(u);
        cv.toBlob(b => b ? ok(b) : ko(new Error('photo illisible')), 'image/jpeg', 0.82);
      };
      img.onerror = () => { URL.revokeObjectURL(u); ko(new Error('photo illisible')); };
      img.src = u;
    });
  }
  const rcDataUrl = b => new Promise((ok, ko) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = () => ko(r.error); r.readAsDataURL(b); });
  function rcAjouter(files) {
    const R = rcForm();
    const L = Array.from(files || []).slice(0, Math.max(0, RC_MAX - R.photos.length - R.traite));
    if (!L.length) { return; }
    S.rcFait = null; R.err = files.length > L.length ? 'Quatre photos au plus : les suivantes n’ont pas été ajoutées.' : null; R.traite += L.length; rendre();
    L.forEach(f => rcReduire(f)
      .then(b => { if (S.rc === R) { R.photos.push({ blob: b, url: URL.createObjectURL(b) }); } })
      .catch(() => { if (S.rc === R) { R.err = 'Cette image n’a pas pu être lue : choisissez un fichier JPEG, PNG ou WebP, ou reprenez la photo.'; } })
      .finally(() => { if (S.rc === R) { R.traite--; rendre(); } }));
  }

  const RC_CODEBARRE = '<svg viewBox="0 0 24 24" width="20" height="16" fill="currentColor" aria-hidden="true"><rect x="2" y="4" width="2" height="16"/><rect x="5.5" y="4" width="1" height="16"/><rect x="8" y="4" width="2" height="16"/><rect x="11.5" y="4" width="1" height="16"/><rect x="14" y="4" width="3" height="16"/><rect x="18.5" y="4" width="1" height="16"/><rect x="21" y="4" width="1.5" height="16"/></svg>';
  const RC_SVG = (d, t) => `<svg viewBox="0 0 24 24" width="${t}" height="${t}" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  const RC_ICO = { ok: RC_SVG('M20 6L9 17l-5-5', 16), x: RC_SVG('M18 6L6 18M6 6l12 12', 14), plus: RC_SVG('M12 5v14M5 12h14', 18), moins: RC_SVG('M5 12h14', 18),
    clavier: RC_SVG('M3 6h18a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1zM6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10', 20) };
  const RC_ZX = window.DashTfb.lecteur;
  const RC_FORMATS = ['EAN-13', 'EAN-8', 'UPC-A', 'UPC-E', 'Code128', 'Code39', 'ITF', 'DataBar', 'DataBarExpanded', 'DataMatrix', 'QRCode'];
  let rcZx = null, rcFichierScan = null;
  function rcLecteur() {
    if (!rcZx) {
      rcZx = new Promise((ok, ko) => {
        if (window.ZXingWASM) { ok(window.ZXingWASM); return; }
        const s = document.createElement('script');
        s.src = RC_ZX + 'zxing-reader.js';
        s.onload = () => {
          try {
            const Z = window.ZXingWASM;
            Z.prepareZXingModule({ overrides: { locateFile: (p, pre) => p.endsWith('.wasm') ? new URL(RC_ZX + p, location.href).href : pre + p } });
            ok(Z);
          } catch (e) { ko(e); }
        };
        s.onerror = () => ko(new Error('Le lecteur de code-barres ne s’est pas chargé — vérifiez la connexion.'));
        document.head.appendChild(s);
      });
      rcZx.catch(() => { rcZx = null; });
    }
    return rcZx;
  }
  let rcDirect = null;
  function rcDirectPossible() { return !!(window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia); }
  function rcDirectErreur(e) {
    const n = e && e.name;
    if (n === 'NotAllowedError' || n === 'SecurityError') { return 'L’accès à la caméra a été refusé. Autorisez-le pour ce site dans les réglages du navigateur — ou prenez l’étiquette en photo.'; }
    if (n === 'NotFoundError' || n === 'OverconstrainedError') { return 'Aucune caméra disponible sur cet appareil — prenez l’étiquette en photo.'; }
    if (n === 'NotReadableError' || n === 'AbortError') { return 'La caméra est occupée par une autre application. Fermez-la et réessayez — ou prenez l’étiquette en photo.'; }
    return (e && e.message) || 'La caméra n’a pas démarré — prenez l’étiquette en photo.';
  }
  function rcDirectOuvrir() {
    if (rcDirect) { return; }
    const R = rcForm();
    const el = document.createElement('div');
    el.className = 'rc-direct';
    el.setAttribute('role', 'dialog'); el.setAttribute('aria-label', 'Scanner le code-barres');
    el.innerHTML = '<video playsinline muted autoplay></video><div class="vise"><i></i></div>'
      + '<div class="hd"><span>Visez le code-barres de l’étiquette</span><button data-x aria-label="Fermer">' + RC_ICO.x + '</button></div>'
      + '<div class="msg">Démarrage de la caméra…</div>'
      + '<div class="pied"><button data-torche hidden>Lampe</button><button data-photo disabled>Prendre en photo</button></div>';
    window.DashTfb.host.appendChild(el);
    document.documentElement.classList.add('rc-direct-ouvert');
    const D = rcDirect = { el: el, video: el.querySelector('video'), flux: null, Z: null, fini: false, occupe: false, minuteur: null, essais: 0, torche: false, R: R };
    el.querySelector('[data-x]').addEventListener('click', () => rcDirectFermer(false));
    el.querySelector('[data-photo]').addEventListener('click', () => rcDirectPhoto(D));
    try { history.pushState({ rcDirect: 1 }, ''); } catch (e) { /* historique indisponible */ }
    Promise.all([rcLecteur(), navigator.mediaDevices.getUserMedia({ audio: false,
      video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } } })])
      .then(([Z, flux]) => {
        if (D.fini) { flux.getTracks().forEach(t => t.stop()); return; }
        D.Z = Z; D.flux = flux; D.video.srcObject = flux;
        return D.video.play().then(() => {
          if (D.fini) { return; }
          el.querySelector('.msg').textContent = 'Tenez l’étiquette dans le cadre, à 15–20 cm';
          el.querySelector('[data-photo]').disabled = false;
          const piste = flux.getVideoTracks()[0];
          const cap = piste && piste.getCapabilities ? piste.getCapabilities() : {};
          if (cap.focusMode && cap.focusMode.indexOf('continuous') >= 0) { piste.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {}); }
          if (cap.torch) {
            const b = el.querySelector('[data-torche]'); b.hidden = false;
            b.addEventListener('click', () => {
              D.torche = !D.torche;
              piste.applyConstraints({ advanced: [{ torch: D.torche }] }).then(() => b.classList.toggle('on', D.torche)).catch(() => {});
            });
          }
          rcDirectBoucle(D);
        });
      })
      .catch(e => {
        if (D.fini) { return; }
        rcDirectFermer(false);
        R.scan = { etat: 'erreur', err: rcDirectErreur(e) }; rendre();
      });
  }
  /** Une image du flux, réduite à 1 280 px, lue ; la suivante 120 ms plus tard.
   * Une lecture sur trois cherche plus fort (codes petits ou flous). */
  function rcDirectBoucle(D) {
    if (D.fini) { return; }
    const v = D.video;
    if (!D.occupe && v.readyState >= 2 && v.videoWidth) {
      D.occupe = true; D.essais++;
      const k = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
      const w = Math.round(v.videoWidth * k), h = Math.round(v.videoHeight * k);
      const cv = D.cv || (D.cv = document.createElement('canvas'));
      if (cv.width !== w) { cv.width = w; } if (cv.height !== h) { cv.height = h; }
      const x = cv.getContext('2d', { willReadFrequently: true });
      x.drawImage(v, 0, 0, w, h);
      D.Z.readBarcodes(x.getImageData(0, 0, w, h), { tryHarder: D.essais % 3 === 0, tryRotate: true, tryDownscale: true,
        textMode: 'HRI', maxNumberOfSymbols: 4, formats: RC_FORMATS })
        .then(res => { const lus = (res || []).filter(r => r && r.text && r.isValid !== false); if (lus.length && !D.fini) { rcDirectTrouve(D, lus); } })
        .catch(() => {})
        .then(() => { D.occupe = false; });
    }
    D.minuteur = setTimeout(() => rcDirectBoucle(D), 120);
  }
  /** L'image pleine du flux : la photo de l'étiquette (JPEG), et ses pixels. */
  function rcDirectImage(D) {
    return new Promise(ok => {
      const v = D.video;
      if (!v.videoWidth) { ok(null); return; }
      const cv = document.createElement('canvas'); cv.width = v.videoWidth; cv.height = v.videoHeight;
      const x = cv.getContext('2d'); x.drawImage(v, 0, 0);
      const px = x.getImageData(0, 0, cv.width, cv.height);
      cv.toBlob(b => ok({ blob: b, px: px }), 'image/jpeg', 0.9);
    });
  }
  /** Lu dans le flux. Le flux est lu réduit, pour aller vite : il attrape
   * souvent l'EAN et manque le long code GS1 (lot, dates). L'image pleine est
   * donc relue plus fort, et ce qu'elle trouve s'ajoute. */
  function rcDirectTrouve(D, lus) {
    const R = D.R;
    D.fini = true; clearTimeout(D.minuteur);
    if (navigator.vibrate) { try { navigator.vibrate(70); } catch (e) { /* sans vibreur */ } }
    D.el.classList.add('ok');
    D.el.querySelector('.msg').textContent = 'Code-barres lu';
    rcDirectImage(D).then(im => {
      setTimeout(() => rcDirectFermer(false), 280);
      if (S.rc !== R) { return; }
      const jeton = { etat: 'lecture' };
      R.scan = jeton; R.nScan = (R.nScan || 0) + 1; S.rcFait = null; R.err = null;
      if (im && im.blob && R.photos.length + R.traite < RC_MAX) { rcAjouter([im.blob]); } else { rendre(); }
      const plein = im && im.px && D.Z
        ? D.Z.readBarcodes(im.px, { tryHarder: true, tryRotate: true, tryDownscale: true, textMode: 'HRI', maxNumberOfSymbols: 6, formats: RC_FORMATS }).catch(() => [])
        : Promise.resolve([]);
      plein.then(res => {
        if (S.rc !== R || R.scan !== jeton) { return; }
        const tous = lus.slice();
        (res || []).forEach(r => { if (r && r.text && r.isValid !== false && !tous.some(x => x.text === r.text)) { tous.push(r); } });
        R.scan = Object.assign(rcAnalyse(tous), { etat: 'lu' });
        rendre();
      });
    });
  }
  /** « Prendre en photo » : l'image du moment, lue plus fort, comme une photo. */
  function rcDirectPhoto(D) {
    if (D.fini) { return; }
    D.fini = true; clearTimeout(D.minuteur);
    rcDirectImage(D).then(im => { rcDirectFermer(false); if (im && im.blob) { rcScanner(im.blob); } });
  }
  function rcDirectFermer(parHisto) {
    const D = rcDirect; if (!D) { return; }
    rcDirect = null;
    D.fini = true; clearTimeout(D.minuteur);
    if (D.flux) { D.flux.getTracks().forEach(t => t.stop()); }
    D.el.remove();
    document.documentElement.classList.remove('rc-direct-ouvert');
    if (!parHisto) { try { if (history.state && history.state.rcDirect) { history.back(); } } catch (e) { /* historique indisponible */ } }
  }
  // Le bouton retour du téléphone ferme le viseur ; quitter l'appli coupe la caméra.
  window.addEventListener('popstate', () => { if (rcDirect) { rcDirectFermer(true); } });
  document.addEventListener('visibilitychange', () => { if (document.hidden && rcDirect) { rcDirectFermer(false); } });

  function rcScanAppareil() {
    if (!rcFichierScan) {
      rcFichierScan = document.createElement('input');
      rcFichierScan.type = 'file'; rcFichierScan.accept = 'image/*'; rcFichierScan.hidden = true;
      rcFichierScan.setAttribute('capture', 'environment');
      rcFichierScan.addEventListener('change', () => { const f = rcFichierScan.files && rcFichierScan.files[0]; rcFichierScan.value = ''; if (f) { rcScanner(f); } });
      document.body.appendChild(rcFichierScan);
    }
    // Le lecteur se charge pendant qu'on vise.
    rcLecteur().catch(() => {});
    rcFichierScan.click();
  }
  /** Les pixels de la photo, à 2 400 px au plus : assez pour les barres fines. */
  function rcPixels(f) {
    return new Promise((ok, ko) => {
      const u = URL.createObjectURL(f), img = new Image();
      img.onload = () => {
        const k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
        const cv = document.createElement('canvas');
        cv.width = Math.max(1, Math.round(img.naturalWidth * k)); cv.height = Math.max(1, Math.round(img.naturalHeight * k));
        const x = cv.getContext('2d'); x.drawImage(img, 0, 0, cv.width, cv.height);
        URL.revokeObjectURL(u);
        ok(x.getImageData(0, 0, cv.width, cv.height));
      };
      img.onerror = () => { URL.revokeObjectURL(u); ko(new Error('photo illisible')); };
      img.src = u;
    });
  }
  /** Une date GS1 (AAMMJJ, JJ = 00 : fin du mois) en jj/mm/aaaa. */
  function rcDateGS1(v) {
    if (!/^\d{6}$/.test(v || '')) { return v || ''; }
    const a = 2000 + +v.slice(0, 2), m = +v.slice(2, 4);
    let j = +v.slice(4, 6);
    if (!j) { j = new Date(a, m, 0).getDate(); }
    return String(j).padStart(2, '0') + '/' + String(m).padStart(2, '0') + '/' + a;
  }
  /** Ce que disent les codes lus : la clé du produit, et pour une étiquette
   * GS1 le lot et les dates. La clé est le GTIN (01) — le lot et la date
   * changent d'un carton à l'autre, le GTIN non —, sinon l'EAN, sinon le texte. */
  function rcAnalyse(res) {
    const a = { code: '', gtin: '', lot: '', dlc: '', ddm: '', fab: '', ai240: '', textes: [] };
    res.forEach(r => {
      const t = String(r.text || '').trim(); if (!t) { return; }
      a.textes.push(t);
      if (r.contentType === 'GS1' || /^\(\d{2,4}\)/.test(t)) {
        const re = /\((\d{2,4})\)([^(]*)/g; let x;
        while ((x = re.exec(t))) {
          const ai = x[1], v = x[2].trim();
          if (ai === '01' || ai === '02') { a.gtin = a.gtin || v; }
          else if (ai === '10') { a.lot = a.lot || v; }
          else if (ai === '17') { a.dlc = a.dlc || rcDateGS1(v); }
          else if (ai === '15' || ai === '16') { a.ddm = a.ddm || rcDateGS1(v); }
          else if (ai === '11' || ai === '13') { a.fab = a.fab || rcDateGS1(v); }
          else if (ai === '240' || ai === '241') { a.ai240 = a.ai240 || v; }
        }
      }
    });
    const ean = res.find(r => /^(EAN|UPC)/.test(r.format || ''));
    a.code = rcCle(a.gtin || (ean ? String(ean.text).trim() : '') || a.textes[0] || '');
    return a;
  }
  /** Un EAN-8/13, un UPC et un GTIN-14 désignent le même produit : la clé
   * est le GTIN sur 14 chiffres. Les autres codes restent tels quels. */
  const rcCle = k => /^\d{8,14}$/.test(String(k || '')) ? String(k).padStart(14, '0') : String(k || '');
  /** Le lot et les dates, tels qu'ils partent dans la description. */
  function rcEtiquette(sc) {
    if (!sc) { return ''; }
    return [sc.lot ? 'lot ' + sc.lot : '', sc.dlc ? 'DLC ' + sc.dlc : '', sc.ddm ? 'DDM ' + sc.ddm : '', sc.fab ? 'fabriqué le ' + sc.fab : '',
      sc.gtin ? 'GTIN ' + sc.gtin : (sc.code && sc.etat !== 'illisible' ? 'code ' + sc.code : '')].filter(Boolean).join(' · ');
  }
  /** Le produit d'un code : appris d'abord, puis le SKU du fournisseur. */
  function rcTrouve(F, sc) {
    const C = codesConnus(), M = F.matieres || [];
    const parId = id => M.find(m => String(m.id) === String(id)) || null;
    const cles = [sc.code, sc.gtin, sc.gtin && sc.gtin.replace(/^0+/, ''), sc.ai240].concat(sc.textes || [], (sc.textes || []).map(rcCle)).filter(Boolean);
    for (const k of cles) { if (C[k] && parId(C[k])) { return { m: parId(C[k]), par: 'appris' }; } }
    for (const k of cles) {
      const n = String(k).replace(/^0+/, '');
      const m = M.find(x => x.sku && (x.sku === k || x.sku.replace(/^0+/, '') === n));
      if (m) { return { m: m, par: 'sku' }; }
    }
    return null;
  }
  /** Un code lu attend les références : on le résout dès qu'elles sont là. */
  function rcResoudre(F, R) {
    const sc = R.scan;
    if (!sc || sc.etat !== 'lu') { return; }
    const t = rcTrouve(F, sc);
    if (t) { R.matiere = String(t.m.id); R.livraison = null; R.q = ''; sc.etat = 'ok'; sc.par = t.par; sc.matiere = String(t.m.id); }
    else if (sc.demande === 'faite') { sc.etat = 'inconnu'; }
    else if (!sc.demande) { sc.demande = 'en cours'; demanderCode(R, sc); }
  }
  function rcApprendre(R) {
    const sc = R.scan, F = rcRefs();
    if (!sc || !sc.code || !F || !R.matiere || sc.matiere === R.matiere) { return; }
    if (sc.etat !== 'inconnu' && sc.etat !== 'ok' && sc.etat !== 'appris') { return; }
    const m = rcMatiere(F, R); if (!m) { return; }
    sc.etat = 'appris'; sc.matiere = String(m.id);
    if (!retenirCode(sc.code, String(m.id))) { sc.etat = 'ok'; }
  }
  function rcScanner(f) {
    const R = rcForm(), jeton = { etat: 'lecture' };
    R.scan = jeton; R.nScan = (R.nScan || 0) + 1; S.rcFait = null; R.err = null;
    // La photo de l'étiquette rejoint les photos de la réclamation.
    if (R.photos.length + R.traite < RC_MAX) { rcAjouter([f]); } else { rendre(); }
    Promise.all([rcLecteur(), rcPixels(f)])
      .then(([Z, px]) => Z.readBarcodes(px, { tryHarder: true, tryRotate: true, tryDownscale: true, textMode: 'HRI', maxNumberOfSymbols: 4,
        formats: RC_FORMATS }))
      .then(res => {
        // Un second scan lancé entre-temps l'emporte.
        if (S.rc !== R || R.scan !== jeton) { return; }
        const lus = (res || []).filter(r => r && r.text && r.isValid !== false);
        if (!lus.length) { R.scan = { etat: 'illisible' }; rendre(); return; }
        R.scan = Object.assign(rcAnalyse(lus), { etat: 'lu' });
        rendre();
      })
      .catch(e => { if (S.rc === R && R.scan === jeton) { R.scan = { etat: 'erreur', err: e && e.message ? e.message : 'lecture impossible' }; rendre(); } });
  }

  function rcEnvoyer() {
    const R = rcForm(), F = rcRefs();
    if (R.envoi || !F || rcManque(F, R)) { return; }
    const m = rcMatiere(F, R), liv = rcLivraison(F, R), q = rcQte(R);
    if (!m.idUnite) { R.err = 'L’unité de « ' + m.nom + ' » est inconnue de TF Buddy : la réclamation ne peut pas partir d’ici.'; rendre(); return; }
    if (document.activeElement && document.activeElement.blur) { document.activeElement.blur(); }
    R.envoi = true; R.err = null; rendre();
    Promise.all(R.photos.map(p => rcDataUrl(p.blob)))
      .then(photos => C.post('/dashboard/reclamations', {
        idMatiere: m.id, sku: m.sku, idFournisseur: m.fournisseur, idUnite: m.idUnite,
        quantite: q, idLivraison: liv.id, motif: R.motif,
        texte: [R.note.trim(), rcEtiquette(R.scan) ? 'Étiquette : ' + rcEtiquette(R.scan) : ''].filter(Boolean).join('\n\n'), photos: photos }))
      .then(r => {
        S.rcFait = { id: r && r.id, photos: r && r.annexes ? r.annexes.gardees || r.annexes.envoyees : 0, nom: m.nom, qte: q, unite: m.unite,
          fournisseur: rcFournNom(F, liv.fournisseur) };
        if (r && r.id && r.annexes && !r.annexes.ok) { S.rcFait.aRenvoyer = R.photos.map(p => p.blob); }
        R.photos.forEach(p => URL.revokeObjectURL(p.url));
        S.rc = rcNeuf(); window.scrollTo(0, 0);
        // La liste, et les livraisons « déjà réclamées », ont changé.
        lireListe(); lireRefs();
        rendre();
      })
      .catch(e => {
        // Sans réponse de TF Buddy, la réclamation a pu partir : le formulaire se vide, la liste se relit, rien ne se renvoie.
        if (!e.corps || e.corps.incertain) {
          R.photos.forEach(p => URL.revokeObjectURL(p.url));
          S.rc = rcNeuf(); S.rc.err = (e.corps && e.corps.error) || 'Pas de réponse : issue incertaine, relisez la liste avant de recommencer.';
          lireListe(); lireRefs(); rendre(); return;
        }
        R.envoi = false; R.err = e.message; rendre();
      });
  }
  /** The complaint has gone but its photos have not: only they are sent again. */
  function rcRenvoyer() {
    const f = S.rcFait; if (!f || !f.aRenvoyer || f.envoi) { return; }
    f.envoi = true; f.err = ''; rendre();
    Promise.all(f.aRenvoyer.map(rcDataUrl)).then(photos => C.post('/dashboard/reclamations/photos', { id: f.id, photos }))
      .then(r => { if (r.deja || (r.annexes && r.annexes.ok)) { f.photos = r.annexes ? r.annexes.gardees || r.annexes.envoyees : f.aRenvoyer.length; f.aRenvoyer = null; lireListe(); } else { f.err = 'TF Buddy n’a toujours pas gardé les photos.'; } })
      .catch(e => { f.err = e.message; })
      .finally(() => { f.envoi = false; rendre(); });
  }
  /** Une pièce jointe : son adresse signée, relue au clic (compte du magasin), ouverte dans un nouvel onglet. */
  function rcPiece(uuid) {
    const w = window.open('about:blank', '_blank');
    C.get('/dashboard/achats/piece', { shop: S.shop, uuid }).then(j => { if (!j.url) { throw new Error(j.error || 'adresse indisponible'); } return j.url; })
      .then(u => { if (w) { w.opener = null; w.location.href = u; } else { window.open(u, '_blank', 'noopener'); } })
      .catch(e => { if (w) { w.close(); } rcForm().err = 'Pièce jointe : ' + e.message; rendre(); });
  }

  /* Les gestes du formulaire : une délégation sur la page, posée une fois. */
  function ecouter() {
  $.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b || b.disabled || !$.contains(b)) { return; }
    const R = rcForm(), d = b.dataset;
    if (d.rcong) { S.rcOng = d.rcong; S.onOnglet(S.rcOng); rendre(); return; }
    if (d.rcphoto) { rcAppareil(); return; }
    if (d.rcimport) { rcImporter(); return; }
    if (d.rcscan) { if (rcDirectPossible()) { rcDirectOuvrir(); } else { rcScanAppareil(); } return; }
    if (d.rcscanphoto) { rcScanAppareil(); return; }
    if (d.rcmode) {
      S.rcMode = d.rcmode === 'saisie' ? 'saisie' : 'scan';
      try { localStorage.setItem('db.rcMode', S.rcMode); } catch (er) { /* navigation privée */ }
      // Un échec de lecture ne suit pas dans l'autre mode.
      if (R.scan && ['illisible', 'erreur'].includes(R.scan.etat)) { R.scan = null; }
      rendre(); return;
    }
    if (d.rcsuppr != null) { const p = R.photos.splice(+d.rcsuppr, 1)[0]; if (p) { URL.revokeObjectURL(p.url); } rendre(); return; }
    if (d.rcmat) { R.matiere = d.rcmat; R.q = ''; R.livraison = null; R.err = null; S.rcFait = null; rcApprendre(R); rendre(); return; }
    if (d.rcmatx) { R.matiere = null; R.livraison = null; rendre(); const i = document.getElementById('rc-q'); if (i) { i.focus(); } return; }
    if (d.rcmotif) { R.motif = d.rcmotif; rendre(); return; }
    if (d.rcpas) {
      const n = Math.max(1, Math.round(((rcQte(R) || 0) + +d.rcpas) * 100) / 100);
      R.qte = String(n).replace('.', ',');
      const i = document.getElementById('rc-qte'); if (i) { i.value = R.qte; }
      rcMajEnvoi(); return;
    }
    if (d.rcrelire) { S.errRefs = ''; lireRefs(); rendre(); return; }
    if (d.rcrenvoyer) { rcRenvoyer(); return; }
    if (d.rcenvoyer) { rcEnvoyer(); return; }
    if (d.rcfaitx) { S.rcFait = null; rendre(); return; }
    if (d.rcfiltre) { S.rcFiltre = d.rcfiltre; rendre(); }
    if (d.rcpiece) { rcPiece(d.rcpiece); }
  });
  $.addEventListener('input', e => {
    if (!e.target.dataset) { return; }
    const R = rcForm(), t = e.target;
    if (t.dataset.rcq) { R.q = t.value; const s = document.getElementById('rc-sugg'); if (s) { s.innerHTML = rcSuggestions(); } return; }
    if (t.dataset.rcnote) { R.note = t.value; return; }
    if (t.dataset.rcqte) { R.qte = t.value; rcMajEnvoi(); }
  });
  $.addEventListener('change', e => {
    if (!e.target.dataset) { return; }
    if (e.target.dataset.rcfour) { S.rcFour = e.target.value; rendre(); return; }
    if (!e.target.dataset.rcliv) { return; }
    rcForm().livraison = e.target.value; rendre();
  });
  }

  const rcOnglets = () => `<nav class="page-tabs rc-ong" aria-label="Réclamations">${[['produits', 'Produits'], ['hors', 'Hors produit']].map(([k, l]) => `<button type="button" class="page-tabs__tab${S.rcOng === k ? ' is-on' : ''}" data-rcong="${k}">${l}</button>`).join('')}</nav>`;
  function rendre() {
    if (S.rcOng === 'hors') {
      if ($.querySelector('.ach-module')) { return; }
      $.innerHTML = rcOnglets() + '<div class="rc-vue"></div>';
      $.lastElementChild.appendChild(window.DashAchats.racine(S.shop, { apiBase: S.api, page: 'hors' }));
      return;
    }
    const g = rcGarder();
    $.innerHTML = `${rcOnglets()}<div class="rc-vue rc-bureau"><div class="rc-col">${rcFormulaire()}</div><div class="rc-col">${rcHistorique()}</div></div>`;
    rcRestaurer(g);
  }

  window.DashReclamations = {
    racine(shop, o) {
      S.shop = String(shop); S.api = o.apiBase; S.onOnglet = o.onOnglet; S.rcOng = o.onglet === 'hors' ? 'hors' : 'produits';
      const i = o.intention || {};
      if (/^\d+$/.test(i.matiere || '')) { Object.assign(rcForm(), { matiere: i.matiere, livraison: /^\d+$/.test(i.livraison || '') ? i.livraison : null }); }
      ecouter(); rendre(); lireListe(); lireRefs();
      return $;
    },
  };
})();
