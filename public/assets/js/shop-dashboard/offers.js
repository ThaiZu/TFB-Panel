/* Offers: four groups, a full-width list, and one large drawer for an offer or its form.
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/offres.js); panel.js gives it its connection. */
(function () {
  'use strict';

  const ETATS = { cours: 'en cours', conv: 'convertie', arch: 'archivée' };
  /** The groups of the list. « Passées »: still open in TF Buddy although the day of the event is over. */
  const ONGLETS = [['cours', 'En cours'], ['pass', 'Passées'], ['conv', 'Converties'], ['arch', 'Archivées']];
  const VIDES = { cours: 'Aucune offre en cours.', pass: 'Aucune offre passée.', conv: 'Aucune offre convertie.', arch: 'Aucune offre archivée.' };
  const LOT = 10;       // offers per call (OC_LOT, services/ShopDashboard/offers.php)
  const nf2 = new Intl.NumberFormat('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const eur = v => (v == null || isNaN(v)) ? '—' : nf2.format(v).replace(/[  ]/g, ' ') + ' €';
  const nq = v => (v == null || isNaN(v)) ? '' : (Math.round(v) === v ? String(v) : String(v).replace('.', ','));
  const esc = v => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const auj = () => { const t = new Date(); return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0'); };
  const dFr = s => /^\d{4}-\d{2}-\d{2}/.test(s || '') ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : (s || '—');
  /** A day in the list: with its weekday this year, with its year otherwise. */
  const dListe = s => { if (!datee(s)) { return '—'; } const [a, m, j] = s.split('-').map(Number); return a === new Date().getFullYear() || s >= auj() ? new Date(a, m - 1, j).toLocaleDateString('fr-BE', { weekday: 'short', day: '2-digit', month: '2-digit' }) + (a !== new Date().getFullYear() ? '/' + a : '') : dFr(s); };
  const datee = s => /^(?!0000)\d{4}-\d{2}-\d{2}$/.test(s || '');
  const lireNombre = t => { const s = String(t == null ? '' : t).trim().replace(/[\s  €]/g, '').replace(',', '.'); if (s === '') { return null; } const v = parseFloat(s); return isNaN(v) ? undefined : v; };
  const ico = d => `<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="${d}"></path></svg>`;
  const I = { plus: 'M12 5v14M5 12h14', x: 'M6 6l12 12M18 6L6 18', g: 'M15 5l-7 7 7 7', d: 'M9 5l7 7-7 7', chercher: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5.2-5.2' };

  const st = {
    shop: null, api: '', nomShop: '', el: null, onCompte: null,
    liste: null, n: null, lu: null, err: null, charge: false,
    onglet: 'cours', q: '', sel: null,
    mode: null,           // null | 'edit' | 'conv' | 'suppr' | 'mail'
    hors: new Set(),      // « Passées »: the offers unticked, left out of the archiving
    lot: null,            // {fait, total, action}: several offers being archived, or put back
    fiche: false,         // the record of a client was opened: read it again when this page comes back
    entre: false, vers: null,   // the drawer slides in once; where the focus goes at the next drawing
    form: null,           // le brouillon de l'offre (nouvelle ou modifiée)
    conv: null,           // {retrait, employe}
    mail: null,           // {a, langue, objet, message} or {motif}: the e-mail about to leave
    msg: null,            // {ok, texte}
    occupe: false,
    produits: null, prodErr: null, vendeur: null, employes: null, empErr: null,
    compo: null,          // {cle, ligne, choix} : le menu ou la promotion qu'on compose
    formules: null,       // {promos, menus, compo, cadeaux} de TF Buddy ; vides quand le compte ne peut pas les lire
    seuils: { ko: 1.67, att: 2.5, food: 40 },   // ceux de « Recette & marge », relus avec les produits
    cli: { type: 'particulier', q: '', l: null, err: null, enCours: false },
    aller: null,          // le dashboard : aller('boite', intention)
  };

  /* --- lectures et écritures ------------------------------------------------------------------------------------ */
  const url = (p, prm) => st.api + p + '?' + new URLSearchParams(prm || {}).toString();
  const appel = (u, o) => window.DashTfb.entetes(st.shop, st.api)
    .then(h => window.DashTfb.fetch(u, Object.assign({ credentials: 'same-origin' }, o, { headers: Object.assign({ Accept: 'application/json' }, o && o.body ? { 'Content-Type': 'application/json' } : {}, h) })))
    .then(r => r.json().catch(() => ({})).then(j => r.ok ? j : Promise.reject(new Error((j && (j.error || j.texte || j.message)) || ('HTTP ' + r.status)))));
  const lire = (p, prm) => appel(url(p, prm));
  const ecrire = corps => appel(st.api + '/exploitation/offres-client', { method: 'POST', body: JSON.stringify(corps) });
  function charger(frais) {
    st.charge = true; st.err = null; rendre();
    return lire('/exploitation/offres-client', frais ? { frais: 1 } : null).then(d => {
      st.liste = d.offres || []; st.n = d.n || null; st.lu = d.lu || null;
      if (st.sel != null && !st.liste.some(o => o.id === st.sel)) { st.sel = null; if (st.mode !== 'edit') { st.mode = null; } }
      if (st.onCompte) { st.onCompte(st.n ? st.n.cours : null); }
    }).catch(e => { st.err = e.message; }).finally(() => { st.charge = false; rendre(); });
  }
  /** What the list shows and the field holds for each product: its name; two products of one name also tell their category, then their price, then their number. */
  function nommer(P) {
    P.forEach(p => { p.choix = p.nom; });
    for (const plus of [p => p.cat, p => p.prixTtc != null ? eur(p.prixTtc) : '', p => 'n° ' + p.id]) {
      const n = new Map(); P.forEach(p => n.set(p.choix, (n.get(p.choix) || 0) + 1));
      P.filter(p => n.get(p.choix) > 1).forEach(p => { p.choix = [p.choix, plus(p)].filter(Boolean).join(' · '); });
    }
  }
  function chargerProduits() {
    if (st.produits || st.prodErr === '…') { return; }
    st.prodErr = '…';
    lire('/exploitation/promos-magasin/produits').then(d => { st.produits = (d.produits || []).filter(p => p.id > 0).sort((a, b) => parCat(a.cat, b.cat) || a.nom.localeCompare(b.nom, 'fr')); nommer(st.produits); st.prodErr = null; st.vendeur = d.vendeur || null; if (d.seuils) { st.seuils = d.seuils; } })
      .catch(e => { st.prodErr = e.message; }).finally(rendre);
  }
  /** Categories in order, no category last. */
  const parCat = (a, b) => (a ? 0 : 1) - (b ? 0 : 1) || (a || '').localeCompare(b || '', 'fr');
  /** The menu a line belongs to: its products are shown together, under its name and at its price. */
  const menuDe = l => l.formule && l.formule.menu || '';
  const rayon = l => menuDe(l) ? 'Menus' : (produitDe(l.idProduit) || {}).cat || '';
  /** Lines with a discount in euros that a menu may explain. */
  const partagees = L => L.filter(l => !l.formule && l.idProduit && l.qte > 0 && !(l.remiseMontant > 0 && l.remiseType === 1));
  const aReconnaitre = L => { const R = partagees(L); return R.length > 1 && R.some(l => l.remiseMontant > 0); };
  /**
   * TF Buddy gives the products of an offer back under their own names, without that of the menu. A menu is found again by what
   * it holds: products it offers, as many of each, that come to its price. [{menu, X: its lines, n: how many menus}]
   */
  function menusReconnus(L) {
    const F = st.formules, out = [], pris = new Set(), noms = new Set(L.map(menuDe));
    if (!F || !F.lu || !st.produits || !aReconnaitre(L)) { return out; }
    const R = partagees(L), tot = l => l.total != null ? l.total : (totalLigne(l) || {}).total;
    const libre = (id, q, X) => R.find(l => !pris.has(l) && !X.includes(l) && l.idProduit === id && Math.abs(l.qte - q) < 1e-9);
    const essayer = (nom, X, n, prix) => {
      if (X.length < 2 || X.some(l => !l) || !X.some(l => l.remiseMontant > 0) || Math.abs(X.reduce((s, l) => s + tot(l), 0) - n * prix) > .005) { return false; }
      const base = nom.replace(/ · /g, ' '), dit = X.map(l => l.nom.split(' · ')).find(m => m.length > 1 && (m[0] === base || m[0].startsWith(base + ' ')));
      let menu = dit ? dit[0] : base;
      for (let k = 2; noms.has(menu); k++) { menu = base + ' ' + k; }
      noms.add(menu); X.forEach(l => pris.add(l)); out.push({ menu, X, n }); return true;
    };
    F.menus.forEach(m => R.filter(l => l.idProduit === m.produits[0].id).forEach(l => {
      const n = l.qte / m.produits[0].qte; if (pris.has(l)) { return; }
      essayer(m.nom, m.produits.slice(1).reduce((X, x) => [...X, libre(x.id, n * x.qte, X)], [l]), n, m.prix);
    }));
    F.compo.forEach(m => R.forEach(l => {
      const plat = !pris.has(l) && m.plats.find(x => x.id === l.idProduit); if (!plat) { return; }
      const suite = (k, X, prix) => k === m.etapes.length ? essayer(m.nom, X, l.qte, prix)
        : m.etapes[k].choix.some(c => { const y = libre(c.id, l.qte, X); return y && suite(k + 1, [...X, y], prix + c.plus); }) || (!m.etapes[k].requis && suite(k + 1, X, prix));
      suite(0, [l], plat.prix);
    }));
    return out;
  }
  /**
   * TF Buddy keeps an offer product by product: the name of a menu stands before that of each of its products
   * (« Menu Lunch · Coca-Cola »). Puts them back together; `place`: in the lines themselves.
   */
  function enMenus(L, place) {
    const par = new Map(), lot0 = Math.max(0, ...L.map(l => l.formule ? l.formule.lot : 0)), vus = menusReconnus(L), dits = new Set(vus.flatMap(x => x.X));
    L.forEach(l => { const k = l.formule || !l.nom || dits.has(l) ? -1 : l.nom.indexOf(' · '); if (k > 0) { const m = l.nom.slice(0, k); par.set(m, [...(par.get(m) || []), l]); } });
    const pgcd = (a, b) => b ? pgcd(b, a % b) : a, neuf = new Map();
    [...vus.map(x => [x.menu, x.X, x.n]), ...[...par].filter(([, X]) => X.length > 1)].forEach(([menu, X, fois], i) => {
      const n = fois ? fois : X.every(l => Number.isInteger(l.qte) && l.qte > 0) ? X.reduce((d, l) => pgcd(d, l.qte), 0) : 1;
      X.forEach((l, rang) => neuf.set(l, { nom: l.nom.startsWith(menu + ' · ') ? l.nom.slice(menu.length + 3) : l.nom, formule: { cle: 'menu', menu, rang, lot: lot0 + i + 1, qte: l.qte / n, montant: l.remiseValeur == null && l.remiseMontant > 0 ? Math.round(100 * l.remiseMontant / n) : undefined } }));
    });
    return L.map(l => neuf.has(l) ? Object.assign(place ? l : Object.assign({}, l), neuf.get(l)) : l);
  }
  /** The lines as they are shown: one block for a menu, one for each other line. `i`: its first line, `n`: how many menus. */
  function blocs(L) {
    const B = [];
    L.forEach((l, i) => { const d = B[B.length - 1]; if (menuDe(l) && d && d.menu && d.lot === l.formule.lot) { d.L.push(l); } else { B.push({ i, menu: menuDe(l), lot: l.formule && l.formule.lot, L: [l] }); } });
    B.forEach(b => { if (b.menu) { const q = lireNombre(b.L[0].qte); b.n = q == null ? null : q / b.L[0].formule.qte; } });
    return B;
  }
  const nomPar = l => (l.formule.qte > 1 ? nq(l.formule.qte) + ' × ' : '') + l.nom;
  /** The menus, then the lines by category, each category in the order it was entered; a line still empty stays last. */
  const parRayon = L => L.map((l, i) => ({ l, i })).sort((a, b) => (a.l.idProduit ? 0 : 1) - (b.l.idProduit ? 0 : 1) || (menuDe(b.l) ? 1 : 0) - (menuDe(a.l) ? 1 : 0)
    || (menuDe(a.l) && menuDe(b.l) ? a.l.formule.lot - b.l.formule.lot || a.l.formule.rang - b.l.formule.rang : parCat(rayon(a.l), rayon(b.l))) || a.i - b.i).map(x => x.l);
  /** The name of the category above line `i`, when it starts there. */
  const titre = (L, i) => { const c = rayon(L[i]); return !L[i].idProduit || (i ? L[i - 1].idProduit && rayon(L[i - 1]) === c : !c) ? '' : c || 'Autres'; };
  /** Puts the lines of the form in order, once the products are known. Returns where a line went. */
  function trier() {
    const f = st.mode === 'edit' && st.form, L = f && f.lignes;
    // The menus of an offer opened again are found once their contents are read.
    if (f && !f.lue && st.formules && st.formules.lu) { f.lue = true; f.trier = f.trier || aReconnaitre(f.lignes); }
    if (!f || !f.trier || !st.produits) { return i => i; }
    const tel = JSON.stringify(L) === f.lignesDepart;
    f.trier = false; f.lignes = parRayon(enMenus(L, true));
    // The order alone is not a change to write.
    if (tel) { f.lignesDepart = JSON.stringify(f.lignes); }
    return i => f.lignes.indexOf(L[i]);
  }
  function chargerFormules() {
    if (st.formules || !st.produits) { return; }
    st.formules = { promos: [], menus: [], compo: [], cadeaux: [], autres: [], lu: false, promosLues: false, cadeauxLus: false, promosMotif: null, cadeauxMotif: null };
    const F = st.formules, plats = st.produits.filter(p => p.menu).slice(0, 120).map(p => p.id);
    // A line being typed is not in the draft yet: it is redrawn once it is.
    lire('/exploitation/offres-client/formules', plats.length ? { produits: plats.join(',') } : {}).then(d => { ['promos', 'menus', 'compo', 'cadeaux', 'autres'].forEach(k => { F[k] = d[k] || []; }); F.promosLues = d.promosLues !== false; F.cadeauxLus = d.cadeauxLus !== false; F.promosMotif = d.promosMotif || null; F.cadeauxMotif = d.cadeauxMotif || null; }).catch(() => {})
      .finally(() => { F.lu = true; if (st.formules === F && (st.mode === 'edit' || st.sel != null) && !(document.activeElement && document.activeElement.dataset.ofl)) { rendre(); } });
  }
  /** The photo of the webshop. Without one the product is simply shown without photo. */
  const photo = id => (produitDe(id) || {}).photo ? `<img class="of-ph" src="${esc(produitDe(id).photo)}" alt="" decoding="sync" referrerpolicy="no-referrer" onerror="this.remove()">` : '';
  function chargerEmployes() {
    if (st.employes || st.empErr === '…') { return; }
    st.empErr = '…';
    lire('/exploitation/offres-client/employes').then(d => { st.employes = d.employes || []; st.empErr = null; })
      .catch(e => { st.empErr = e.message; }).finally(rendre);
  }
  /** The client of the form as its record says it: the page that prepared the offer only knows its name. */
  function lireClient() {
    const c = st.form && st.form.client;
    if (!c) { return; }
    c.lecture = true; c.err = null;
    lire('/exploitation/promos-magasin/clients', { id: c.id }).then(d => { Object.assign(c, d.client, { lu: true }); })
      .catch(e => { c.err = e.message; }).finally(() => { c.lecture = false; rendre(); });
  }
  let tCli = null;
  function chercherClients() {
    clearTimeout(tCli);
    const c = st.cli;
    if (c.type !== 'b2b' && c.q.trim().length < 2) { c.l = null; c.err = null; rendre(); return; }
    tCli = setTimeout(() => {
      c.enCours = true; rendre();
      const q = c.q.trim();
      lire('/exploitation/promos-magasin/clients', { type: c.type, q }).then(d => { if (c.q.trim() === q) { c.l = d.clients || []; c.err = null; } })
        .catch(e => { c.err = e.message; }).finally(() => { c.enCours = false; rendre(); });
    }, 300);
  }

  /* --- ce qui se voit ------------------------------------------------------------------------------------------- */
  const offre = id => (st.liste || []).find(o => o.id === id) || null;
  const groupe = o => o.etat === 'cours' && datee(o.jour) && o.jour < auj() ? 'pass' : o.etat;
  const cherche = () => st.q.trim() !== '';
  /** The offers of the chosen group; a search looks through all of them. The next event first, the others from the latest. */
  function visibles() {
    const q = st.q.trim().toLowerCase(), suite = o => datee(o.jour) ? o.jour : '9999';
    const L = (st.liste || []).filter(o => q ? [String(o.id), o.nom, o.description, o.client ? o.client.nom : '', ...(o.lignes || []).map(l => l.nom)].join(' ').toLowerCase().includes(q) : groupe(o) === st.onglet);
    if (q || st.onglet === 'conv' || st.onglet === 'arch') { return L; }
    return L.sort((a, b) => st.onglet === 'pass' ? b.jour.localeCompare(a.jour) : suite(a).localeCompare(suite(b)));
  }
  const cochees = () => (st.liste || []).filter(o => groupe(o) === 'pass' && !st.hors.has(o.id)).map(o => o.id);
  const lieu = o => o.retrait ? 'retrait en magasin' : 'livraison' + (o.livraison && (o.livraison.cp || o.livraison.ville) ? ' ' + [o.livraison.cp, o.livraison.ville].filter(Boolean).join(' ') : '');
  const etat = o => { const g = groupe(o); return `<span class="of-etat ${g}">${g === 'pass' ? 'événement passé' : ETATS[g] || g}</span>`; };
  /** The record of the client, in another tab: the offer being written stays as it is. */
  const lienFiche = c => { const a = (window.DashTfb.adresses || {})[c.b2b ? 'clients' : 'particuliers']; return a && c.id ? `<a class="of-lien" href="${esc(a)}?client=${+c.id}" target="_blank" rel="noopener" data-offiche="1">Fiche client</a>` : ''; };

  /** The four groups: what they hold, what they are worth, and the way to see them. */
  function groupes() {
    return `<div class="of-gr" role="group" aria-label="Offres">${ONGLETS.map(([k, l]) => {
      const L = (st.liste || []).filter(o => groupe(o) === k), on = !cherche() && st.onglet === k;
      return `<button type="button" id="of-g-${k}" class="of-gr-b${on ? ' is-on' : ''}" data-ofong="${k}" aria-pressed="${on}"><span>${l}</span><b>${L.length}</b><small>${eur(L.reduce((t, o) => t + (o.total || 0), 0))}</small></button>`;
    }).join('')}</div>`;
  }

  function liste() {
    const v = visibles(), q = cherche(), passees = !q && st.onglet === 'pass' && v.length > 0, n = cochees().length, bloque = st.occupe || st.lot;
    const manque = o => !o.client ? 'sans client' : !(o.lignes || []).length ? 'sans produit' : '';
    const lignes = v.map(o => `<tr id="of-l-${o.id}" data-ofsel="${o.id}" tabindex="0"${o.id === st.sel ? ' class="on"' : ''}>${passees ? `<td class="c-co"><input type="checkbox" id="of-c-${o.id}" data-ofcoche="${o.id}" aria-label="Archiver l’offre n° ${o.id}"${st.hors.has(o.id) ? '' : ' checked'}${bloque ? ' disabled' : ''}></td>` : ''}
        <td class="c-no">${o.id}</td><td class="c-of">${esc(o.nom || 'Offre sans nom')}${manque(o) && o.etat === 'cours' ? `<small class="of-mz att">${manque(o)}</small>` : ''}</td><td class="c-cl">${o.client ? esc(o.client.nom) : '—'}</td>
        <td class="c-ev">${dListe(o.jour)}</td><td class="c-li">${esc(lieu(o))}</td>${q ? `<td>${etat(o)}</td>` : ''}<td class="n">${eur(o.total)}</td></tr>`).join('');
    const lot = st.lot ? `<div class="of-lot" role="status"><span>${st.lot.action === 'archiver' ? 'Archivage' : 'Remise en cours'} ${st.lot.fait} / ${st.lot.total}</span><i><b style="width:${Math.round(100 * st.lot.fait / st.lot.total)}%"></b></i></div>`
      : passees ? `<button type="button" id="of-archiver" class="db-btn prim" data-oflot="1"${n && !bloque ? '' : ' disabled'}>Archiver${n ? ` ${n} offre${n > 1 ? 's' : ''}` : ''}</button>` : '';
    return `<div class="of-g" id="of-liste"><div class="of-outils"><label class="of-q">${ico(I.chercher)}<input id="of-q" type="search" aria-label="Chercher une offre" placeholder="Offre, client, produit" value="${esc(st.q)}"></label>${lot}</div>
      ${v.length ? `<table class="of-t"><thead><tr>${passees ? `<th class="c-co"><input type="checkbox" id="of-toutes" data-oftoutes="1" aria-label="Tout cocher"${n === v.length ? ' checked' : ''}${bloque ? ' disabled' : ''}></th>` : ''}<th class="c-no">N°</th><th>Offre</th><th class="c-cl">Client</th><th class="c-ev">Événement</th><th class="c-li">Retrait ou livraison</th>${q ? '<th>État</th>' : ''}<th class="n">Total TTC</th></tr></thead><tbody>${lignes}</tbody></table>`
        : `<p class="of-vide">${q ? 'Aucune offre trouvée.' : VIDES[st.onglet]}</p>`}</div>`;
  }

  const NB = ' ';
  const pctT = v => String(Math.round(v * 100) / 100).replace('.', ',') + NB + '%';
  const pct1 = v => String(Math.round(v * 10) / 10).replace('.', ',') + NB + '%';
  /** Le client est-il complet pour une offre ? B2B : TVA et adresse ; particulier : e-mail ou téléphone. */
  function avClient(c) {
    if (!c) { return { ton: 'att', l: 'Pas de client', d: 'pas de PDF' }; }
    if (c.lecture && !c.lu) { return { ton: 'mu', l: 'Client', d: 'lecture…' }; }
    if (c.err && !c.lu) { return { ton: 'mu', l: 'Client', d: c.err }; }
    const adr = [c.rue, [c.cp, c.ville].filter(Boolean).join(' ')].filter(Boolean).join(', ');
    if (c.b2b) {
      const m = [!c.tva ? 'la TVA' : '', !adr ? 'l’adresse' : ''].filter(Boolean);
      return m.length ? { ton: 'att', l: 'Client incomplet', d: 'il manque ' + m.join(' et ') } : { ton: 'ok', l: 'Client complet', d: 'TVA ' + c.tva + ' · ' + adr };
    }
    const j = c.email || c.tel || c.contact;
    return j ? { ton: 'ok', l: 'Client complet', d: c.email || c.tel || 'contact renseigné' } : { ton: 'att', l: 'Client incomplet', d: 'ni e-mail ni téléphone' };
  }
  const avLigne = (ton, l, d) => `<li><span class="of-av-l ${ton}">${l}</span><span class="of-mu">${d}</span></li>`;
  /** Les coûts et la marge de l'offre, face à l'objectif du réseau (st.seuils.food, 40 %). */
  function avMarge(M) {
    if (!st.produits) { return avLigne('mu', 'Coûts', st.prodErr && st.prodErr !== '…' ? esc(st.prodErr) : 'lecture…'); }
    if (!M || !M.n) { return ''; }
    const food = st.seuils.food, sans = M.n - M.nOk, r = [sans ? avLigne('att', `${sans} produit${sans > 1 ? 's' : ''} sans coût`, 'hors de la marge') : ''];
    if (M.nOk && M.food != null) { const bon = M.food <= food + 0.05; r.push(avLigne(bon ? 'ok' : 'att', 'Matière ' + pct1(M.food), 'objectif ' + pctT(food) + ' au plus')); }
    return r.join('');
  }
  const avMail = c => !c || (!c.lu && !('langue' in c)) ? '' : c.email ? avLigne('ok', 'E-mail', esc(c.email) + (c.langue ? ' · ' + LANGUES[c.langue] : '')) : avLigne('att', 'Pas d’e-mail', 'l’offre ne peut pas partir');
  function avant(client, M) {
    const c = avClient(client);
    return `<section class="of-bloc of-avant"><h3>Avant d’envoyer</h3><ul>${avLigne(c.ton, c.l, esc(c.d))}${avMail(client)}${avMarge(M)}</ul></section>`;
  }

  const produitDe = id => (st.produits || []).find(p => p.id === id) || null;
  const pc1 = v => v == null || isNaN(v) ? '—' : String(Math.round(v * 10) / 10).replace('.', ',') + ' %';
  function margeLigne(idProduit, qte, totalTtc, totalHt, tvaLigne) {
    const p = produitDe(idProduit);
    const tva = tvaLigne != null ? tvaLigne : (p && p.tva != null ? p.tva : null);
    const ht = totalHt != null ? totalHt : (totalTtc != null && tva != null ? totalTtc / (1 + tva / 100) : null);
    const cout = p && p.cout != null && qte > 0 ? qte * p.cout : null;
    const marge = ht != null && cout != null ? ht - cout : null;
    return { ht, cout, marge, pct: marge != null && ht > 0 ? 100 * marge / ht : null, reseau: !!(p && p.source === 'reseau' && cout != null) };
  }
  function margeOffre(ms) {
    const ok = ms.filter(m => m.marge != null), som = (L, k) => L.reduce((s, m) => s + m[k], 0);
    const ht = som(ok, 'ht'), cout = som(ok, 'cout'), marge = ht - cout;
    return { ht, cout, marge, pct: ht > 0 ? 100 * marge / ht : null, food: ht > 0 ? 100 * cout / ht : null, coef: cout > 0 ? ht / cout : null,
      n: ms.length, nOk: ok.length, nReseau: ok.filter(m => m.reseau).length };
  }
  /** The margin of the products of a menu, when each one has a cost. */
  function margeEnsemble(ms) {
    const ok = ms.every(m => m.marge != null), som = k => ms.reduce((s, m) => s + (m[k] || 0), 0), ht = som('ht');
    return { ht, cout: ok ? som('cout') : null, marge: ok ? som('marge') : null, pct: ok && ht > 0 ? 100 * som('marge') / ht : null, reseau: ms.some(m => m.reseau) };
  }
  const zoneMarge = pct => pct == null || isNaN(pct) ? 'mu' : pct < 40 ? 'ko' : pct < 60 ? 'att' : 'ok';
  /** « Marge » : prix HT, coût matière, marge brute. */
  function margeBloc(M, lignesHtml) {
    if (!st.produits || !M || !M.n) { return ''; }
    if (!M.nOk) { return '<section class="of-bloc"><h3>Marge</h3><p class="of-mu">Aucun produit n’a de coût de recette.</p></section>'; }
    return `<section class="of-bloc"><h3>Marge <span class="of-mz ${zoneMarge(M.pct)}">${pc1(M.pct)}</span></h3><dl class="of-marge-k">
        <div><dt>Prix HT</dt><dd>${eur(M.ht)}</dd></div><div><dt>Coût matière</dt><dd>${eur(M.cout)}</dd></div><div><dt>Marge brute</dt><dd>${eur(M.marge)}</dd></div></dl>${lignesHtml || ''}</section>`;
  }
  /** La marge d'une offre de TF Buddy, ligne par ligne (le détail, à droite de la liste). */
  function margeDetail(o) {
    chargerProduits(); if (aReconnaitre(o.lignes || [])) { chargerFormules(); }
    const T = parRayon(enMenus(o.lignes || [])), ms = T.map(l => margeLigne(l.idProduit, l.qte, l.total, l.totalNet, l.tva)), M = margeOffre(ms);
    const L = blocs(T).map(b => Object.assign({ nom: b.menu || b.L[0].nom }, b.menu ? margeEnsemble(b.L.map((l, k) => ms[b.i + k])) : ms[b.i]));
    const t = L.length ? `<table class="of-marge-t"><thead><tr><th>Produit</th><th class="n">HT</th><th class="n">Coût</th><th class="n">Marge</th></tr></thead><tbody>
      ${L.map(m => `<tr><td>${esc(m.nom)}${m.reseau ? '<small>coût du réseau</small>' : ''}</td><td class="n">${eur(m.ht)}</td><td class="n">${m.cout != null ? eur(m.cout) : '<span class="of-mu">—</span>'}</td>
        <td class="n">${m.marge != null ? `<span class="of-mz ${zoneMarge(m.pct)}">${pc1(m.pct)}</span>` : '<span class="of-mu">sans coût</span>'}</td></tr>`).join('')}</tbody></table>` : '';
    return avant(o.client, st.produits ? M : null) + margeBloc(M, t);
  }

  /* L'aperçu, au gabarit A4 version A (§13.4) : les champs de l'offre, rien d'autre. */
  function apercu(o) {
    const L = parRayon(enMenus(o.lignes || []));
    const c = o.client, avec = L.some(l => photo(l.idProduit));
    const ht = o.totalNet, tva = ht != null ? o.totalProduits - ht : null;
    const refs = [['Date', dFr(o.cree)], ['Jour de l’événement', o.jour ? dFr(o.jour) + (o.heure ? ' à ' + o.heure.replace(':', ' h ') : '') : '—'],
      [o.retrait ? 'Retrait' : 'Livraison', o.retrait ? 'en magasin' : [o.livraison.rue, [o.livraison.cp, o.livraison.ville].filter(Boolean).join(' ')].filter(Boolean).join(', ') || '—'],
      ['Conditions', o.conditions || '—']];
    return `<div class="doc-a4">
      <div class="doc__head"><img class="doc__logo${st.logoShop ? ' of-logo' : ''}" src="${esc(st.logoShop || st.logo)}" alt="${esc(st.nomShop || 'L’Atelier By')}"><div class="doc__type"><b>Offre de prix</b>${o.id == null ? '' : `N° ${o.id} · `}${dFr(o.cree)}</div></div>
      <div class="doc__parties"><div><div class="doc__label">Émetteur</div><p><b>${esc((st.vendeur || {}).nom || st.nomShop || 'L’Atelier By')}</b></p>${((st.vendeur || {}).lignes || []).map(l => `<p>${esc(l)}</p>`).join('')}</div>
        <div><div class="doc__label">Destinataire</div>${c ? `<p><b>${esc(c.nom)}</b></p>${c.contact ? `<p>${esc(c.contact)}</p>` : ''}${c.rue || c.cp || c.ville ? `<p>${esc([c.rue, [c.cp, c.ville].filter(Boolean).join(' ')].filter(Boolean).join(', '))}</p>` : ''}${c.tva ? `<p>TVA ${esc(c.tva)}</p>` : ''}` : '<p class="doc__manque">pas de client sur l’offre</p>'}</div></div>
      <div class="doc__refs">${refs.map(([k, v]) => `<div><div class="doc__label">${k}</div><div class="v">${esc(v)}</div></div>`).join('')}</div>
      ${o.description ? `<div class="doc__objet"><div class="doc__label">Objet</div><p>${esc(o.description)}</p></div>` : ''}
      <table${avec ? ' class="of-avec"' : ''}><thead><tr>${avec ? '<th></th>' : ''}<th>Désignation</th><th class="num">Qté</th><th class="num">PU TTC</th><th class="num">TVA</th><th class="num">Total TTC</th></tr></thead><tbody>
        ${blocs(L).map(b => { const i = b.i, l = b.L[0]; return b.menu ? ligneMenu(b, titre(L, i), avec) : `${titre(L, i) ? `<tr class="of-cat"><td colspan="${avec ? 6 : 5}">${esc(titre(L, i))}</td></tr>` : ''}<tr>${avec ? `<td>${photo(l.idProduit)}</td>` : ''}<td><b>${esc(l.nom)}</b>${l.remiseMontant > 0 ? `<span class="sub">${l.total === 0 ? 'offert' : `remise ${l.remiseValeur != null && l.remiseType !== 2 ? nq(l.remiseValeur) + ' % · ' : ''}${eur(l.remiseMontant)}`}</span>` : ''}</td><td class="num">${nq(l.qte)}</td><td class="num">${eur(l.pu)}</td><td class="num">${l.tva != null ? nq(l.tva) + ' %' : ''}</td><td class="num">${eur(l.total)}</td></tr>`; }).join('') || '<tr><td colspan="5" class="doc__manque">pas de produit sur l’offre</td></tr>'}
        ${!o.retrait && o.livraison.frais > 0 ? `<tr>${avec ? '<td></td>' : ''}<td><b>Livraison</b></td><td class="num">1</td><td class="num">${eur(o.livraison.frais)}</td><td class="num"></td><td class="num">${eur(o.livraison.frais)}</td></tr>` : ''}
      </tbody></table>
      <table class="doc__totals"><tbody>
        ${ht != null ? `<tr><td>Total HT des produits</td><td class="num">${eur(ht)}</td></tr><tr><td>TVA</td><td class="num">${eur(tva)}</td></tr>` : ''}
        ${!o.retrait && o.livraison.frais > 0 ? `<tr><td>Livraison</td><td class="num">${eur(o.livraison.frais)}</td></tr>` : ''}
        <tr class="is-due"><td>Total TTC</td><td class="num">${eur(o.total)}</td></tr></tbody></table>
      <div class="doc__box"><div class="doc__label">Bon pour accord</div><div class="doc__sign"><div>Date</div><div>Nom</div><div>Signature</div></div></div>
      <div class="doc__foot"><span>${esc((st.vendeur || {}).pied || st.nomShop || '')}</span><span>Page 1 / 1</span></div>
    </div>`;
  }

  /* The PDF is this page, written by the server: what is sent is the order of its lines, its menus, and the photos made small. */
  const petites = new Map();
  /** A photo of the webshop as a small square JPEG, or null: a PDF holds no WebP. */
  function petite(src) {
    if (!petites.has(src)) {
      petites.set(src, new Promise(ok => {
        const im = new Image(), fin = v => { clearTimeout(t); if (!v) { petites.delete(src); } ok(v); }, t = setTimeout(() => fin(null), 12000);
        im.onerror = () => fin(null);
        im.onload = () => {
          try {
            const c = document.createElement('canvas'), x = c.getContext('2d'), k = c.width = c.height = 168, r = k / Math.min(im.naturalWidth, im.naturalHeight), w = im.naturalWidth * r, h = im.naturalHeight * r;
            x.fillStyle = '#fff'; x.fillRect(0, 0, k, k); x.drawImage(im, (k - w) / 2, (k - h) / 2, w, h); fin(c.toDataURL('image/jpeg', .86));
          } catch (e) { fin(null); }
        };
        im.src = url('/exploitation/offres-client/photo', { u: src });
      }));
    }
    return petites.get(src);
  }
  /** Writes the PDF of the page and shows it in the tab; TF Buddy's own when it cannot be written. */
  async function pdfDe(o, lang, tab, secours) {
    try {
      // The menus are part of the page: their contents are waited for.
      for (let i = 0; i < 60 && aReconnaitre(o.lignes || []) && !(st.formules && st.formules.lu); i++) { await new Promise(r => setTimeout(r, 250)); }
      const W = enMenus(o.lignes || []), ids = [...new Set(W.map(l => l.idProduit).filter(id => (produitDe(id) || {}).photo))], photos = {};
      await Promise.all(ids.map(async id => { const p = await petite(produitDe(id).photo); if (p) { photos[id] = p; } }));
      const blocsPdf = blocs(parRayon(W)).map(b => ({ menu: b.menu, n: b.menu ? b.n : 0, lignes: b.L.map(l => W.indexOf(l)) }));
      const r = await appel(st.api + '/exploitation/offres-client/pdf', { method: 'POST', body: JSON.stringify({ id: o.id, lang, blocs: blocsPdf, photos }) });
      tab.location.replace(url('/exploitation/offres-client/pdf', { id: o.id, lang, cle: r.cle }));
    } catch (e) { tab.location.replace(secours); }
  }

  /** A menu on the page of the client: its name and its price, then what it holds. */
  function ligneMenu(b, cat, avec) {
    const som = k => b.L.reduce((s, l) => s + (l[k] || 0), 0), total = som('total'), rm = som('remiseMontant'), T = [...new Set(b.L.map(l => l.tva))], vide = '<td class="num"></td>'.repeat(4);
    return `${cat ? `<tr class="of-cat"><td colspan="${avec ? 6 : 5}">${esc(cat)}</td></tr>` : ''}<tr class="of-menu"><td${avec ? ' colspan="2"' : ''}><b>${esc(b.menu)}</b>${rm > 0 && b.n > 0 ? `<span class="sub">au lieu de ${eur((total + rm) / b.n)}</span>` : ''}</td><td class="num">${nq(b.n)}</td><td class="num">${b.n > 0 ? eur(total / b.n) : ''}</td><td class="num">${T.length === 1 && T[0] != null ? nq(T[0]) + ' %' : ''}</td><td class="num">${eur(total)}</td></tr>
      ${b.L.map(l => `<tr class="of-menu-l">${avec ? `<td>${photo(l.idProduit)}</td>` : ''}<td>${esc(nomPar(l))}</td>${vide}</tr>`).join('')}`;
  }

  /** The right half of the drawer: the A4 page. */
  const volet = o => `<div class="of-apercu" id="of-a4"><div class="of-apercu-c">${apercu(o)}</div></div>`;
  /** The drawer: head, body, foot; one offer, or the form. */
  function tiroir(nom, meta, actions, corps, pied, cls) {
    const entre = st.entre ? ' pcl-tir-entre' : ''; st.entre = false;
    return `<div class="pcl-tir-voile" data-offermer="1"></div><aside class="pcl-tir pcl-tir-e of-tir${entre}" role="dialog" aria-modal="true" aria-label="${esc(nom)}">
      <div class="pcl-tir-tete"><div><div class="pcl-tir-nom">${esc(nom)}</div><div class="pcl-fmeta">${meta}</div></div><div class="pcl-e-pas">${actions}<button type="button" id="of-x" class="btn btn--sm btn--icon" data-offermer="1" aria-label="Fermer">${ico(I.x)}</button></div></div>
      <div class="pcl-tir-corps ${cls}" id="of-corps">${corps}</div><div class="of-pied">${st.msg ? message() : ''}<div class="pcl-tir-pied">${pied}</div></div></aside>`;
  }
  const message = () => `<div class="${st.msg.ok ? 'of-ok' : 'db-err'}" role="${st.msg.ok ? 'status' : 'alert'}"><span>${esc(st.msg.texte)}</span>${st.msg.annuler ? '<button type="button" id="of-annuler-lot" class="of-lien" data-ofdefaire="1">Annuler</button>' : ''}</div>`;

  function detail(o) {
    const conv = o.etat === 'conv', pdfOk = !!o.client && (o.lignes || []).length > 0, dis = st.occupe ? ' disabled' : '';
    const pdf = l => url('/exploitation/offres-client/pdf', { id: o.id, lang: l });
    const V = visibles(), i = V.findIndex(x => x.id === o.id);
    const pas = (n, l, d) => `<button type="button" id="of-pas${n}" class="btn btn--icon btn--sm" data-ofpas="${n}"${i < 0 || !V[i + n] ? ' disabled' : ''} aria-label="${l}">${ico(d)}</button>`;
    const meta = [`n° ${o.id}`, etat(o), o.client ? `${esc(o.client.nom)} ${lienFiche(o.client)}` : 'sans client', datee(o.jour) ? 'événement le ' + dFr(o.jour) + (o.heure ? ' à ' + esc(o.heure.replace(':', ' h ')) : '') : ''].filter(Boolean).map(x => `<span>${x}</span>`).join('');
    const cote = st.mode === 'conv' ? convForm(o) : st.mode === 'suppr' ? supprForm(o) : st.mode === 'mail' ? mailForm() : '';
    return tiroir(o.nom || 'Offre sans nom', meta, pas(-1, 'Offre précédente', I.g) + (i >= 0 ? `<span class="pcl-tir-pos">${i + 1} / ${V.length}</span>` : '') + pas(1, 'Offre suivante', I.d),
      `<div class="of-cote" id="of-g">${cote}${margeDetail(o)}</div>${volet(o)}`,
      `${conv || o.etat === 'arch' ? '' : `<button type="button" id="of-b-conv" class="btn btn--primary btn--sm" data-ofgeste="convertir"${(o.lignes || []).length ? dis : ' disabled'}>Convertir en commande</button>`}
        ${conv ? '' : `<button type="button" id="of-b-modif" class="btn btn--sm" data-ofgeste="modifier"${dis}>Modifier</button>`}
        ${pdfOk ? `<span class="of-pdf">PDF ${['fr', 'nl', 'en', 'it', 'pl'].map(l => `<a href="${pdf(l)}" target="_blank" rel="noopener" data-ofpdf="${l}">${l.toUpperCase()}</a>`).join('')}</span>` : ''}
        ${o.etat === 'arch' ? '' : `<button type="button" id="of-b-mail" class="btn btn--sm" data-ofgeste="envoyer"${dis}>Envoyer par e-mail</button>`}<span class="pcl-sp"></span>
        ${conv ? '' : o.etat === 'arch' ? `<button type="button" id="of-b-arch" class="btn btn--sm" data-ofgeste="reactiver"${dis}>Remettre en cours</button>` : `<button type="button" id="of-b-arch" class="btn btn--sm" data-ofgeste="archiver"${dis}>Archiver</button>`}
        ${conv ? '' : `<button type="button" id="of-b-suppr" class="btn btn--sm btn--danger" data-ofgeste="supprimer"${dis}>Supprimer</button>`}`, 'of-vue');
  }

  const convDepart = o => (/^\d{4}-\d{2}-\d{2}$/.test(o.jour) ? o.jour : auj()) + 'T' + (/^\d{2}:\d{2}/.test(o.heure || '') ? o.heure.slice(0, 5) : '10:00');
  function convForm(o) {
    chargerEmployes();
    const c = st.conv;
    const emps = st.employes ? st.employes.map(e => `<option value="${e.id}"${String(e.id) === String(c.employe) ? ' selected' : ''}>${esc(e.nom)}</option>`).join('') : '';
    return `<section class="of-panneau"><h3>Convertir en commande</h3>
      <div class="of-ch2"><label>${o.retrait ? 'Retrait' : 'Départ de la livraison'}<input class="of-in" type="datetime-local" id="of-conv-quand" value="${esc(c.retrait)}"></label>
        <label>Préparée par${st.employes ? `<select class="of-in" id="of-conv-emp"><option value="">choisir…</option>${emps}</select>` : `<span class="of-in of-in--ro">${st.empErr && st.empErr !== '…' ? esc(st.empErr) : 'lecture de l’équipe…'}</span>`}</label></div>
      <div class="of-actions"><button type="button" class="db-btn" data-ofretour="1">Annuler</button><button type="button" id="of-conv-ok" class="db-btn prim" data-ofconvertir="1"${st.occupe ? ' disabled' : ''}>Créer la commande</button></div></section>`;
  }
  const LANGUES = { fr: 'français', nl: 'néerlandais', en: 'anglais', pl: 'polonais' };
  function mailForm() {
    const m = st.mail, annuler = '<button type="button" class="db-btn" id="of-mail-non" data-ofretour="1">Annuler</button>';
    if (!m || m.motif) { return `<section class="of-panneau"><h3>Envoyer l’offre</h3><p>${m ? esc(m.motif) + '.' : 'lecture du message…'}</p><div class="of-actions">${annuler}</div></section>`; }
    return `<section class="of-panneau of-mail"><h3>Envoyer l’offre</h3><dl><div><dt>À</dt><dd>${esc(m.a)}</dd></div><div><dt>Langue</dt><dd>${esc(m.langue)}</dd></div>${m.objet ? `<div><dt>Objet</dt><dd>${esc(m.objet)}</dd></div>` : ''}</dl>
      <div class="of-mail-t">${m.message ? esc(m.message) : 'Le message ne se lit pas ici ; TF Buddy enverra le sien.'}</div>
      <div class="of-actions">${annuler}<button type="button" id="of-mail-ok" class="db-btn prim" data-ofenvoyer="1"${st.occupe ? ' disabled' : ''}>Envoyer</button></div></section>`;
  }
  function supprForm(o) {
    return `<section class="of-panneau of-panneau--stop"><h3>Supprimer l’offre n° ${o.id} ?</h3><p>Elle disparaît définitivement de TF Buddy.</p>
      <div class="of-actions"><button type="button" class="db-btn" id="of-suppr-non" data-ofretour="1">Annuler</button><button type="button" class="db-btn of-stop" data-ofsupprimer="1"${st.occupe ? ' disabled' : ''}>Supprimer</button></div></section>`;
  }

  /* --- le formulaire : les champs de OfferInput ----------------------------------------------------------------- */
  function brouillon(o) {
    if (!o) {
      return { id: null, nom: '', description: '', client: null, jour: '', heure: '', retrait: true, livraison: { rue: '', cp: '', ville: '', frais: '' }, conditions: '',
        lignes: [], lignesDepart: '[]', trier: true };
    }
    const lignes = (o.lignes || []).map(l => ({ idProduit: l.idProduit, nom: l.nom, qte: l.qte, pu: l.pu, remiseValeur: l.remiseValeur, remiseMontant: l.remiseMontant, remiseType: l.remiseType, tva: l.tva }));
    return { id: o.id, nom: o.nom, description: o.description, client: o.client ? { id: o.client.id, nom: o.client.nom, b2b: o.client.b2b, ville: o.client.ville, cp: o.client.cp, rue: o.client.rue, tva: o.client.tva, email: o.client.email, tel: o.client.tel, contact: o.client.contact, langue: o.client.langue, lu: true } : null,
      jour: /^\d{4}-\d{2}-\d{2}$/.test(o.jour) ? o.jour : '', heure: o.heure || '', retrait: o.retrait,
      livraison: { rue: o.livraison.rue || '', cp: o.livraison.cp || '', ville: o.livraison.ville || '', frais: o.livraison.frais ? String(o.livraison.frais).replace('.', ',') : '' },
      conditions: o.conditions, lignes, lignesDepart: JSON.stringify(lignes), clientDepart: !!o.client, trier: true };
  }
  /** Au centime comme le panel TF Buddy : toFixed(2), sur la valeur binaire exacte (0,285 → 0,28 ; 0,125 → 0,13). */
  const centimes = x => +(+x).toFixed(2);
  function remiseHors(l) {
    const v = lireNombre(l.remiseValeur), pu = lireNombre(l.pu);
    if (v == null) { return ''; }
    if (v < 0) { return 'pas de remise négative'; }
    if (l.remiseType === 2) { return pu != null && v > pu ? 'au plus le prix d’une pièce' : ''; }
    return v > 100 ? 'de 0 à 100 %' : '';
  }
  function totalLigne(l) {
    const q = lireNombre(l.qte), pu = lireNombre(l.pu);
    if (q == null || q === undefined || pu == null || pu === undefined) { return null; }
    const brut = centimes(q * pu), v = lireNombre(l.remiseValeur);
    if (v == null || v === undefined) {
      const rm = Math.min(Math.max(0, l.remiseMontant || 0), brut);
      return { brut, piece: null, rm, total: centimes(brut - rm) };
    }
    const val = centimes(v);
    const piece = val <= 0 ? 0 : Math.min(centimes(l.remiseType === 2 ? val : pu * val / 100), pu);
    return { brut, piece, rm: centimes(piece * q), total: centimes((pu - piece) * q) };
  }
  /** The draft as an offer, for the A4 page. */
  function vueDe(f) {
    const o = f.id != null ? offre(f.id) : null;
    const lignes = f.lignes.filter(l => l.nom || l.idProduit).map(l => {
      const t = totalLigne(l), p = produitDe(l.idProduit), tva = l.tva != null ? l.tva : p ? p.tva : null, total = t ? t.total : null;
      return { idProduit: l.idProduit, nom: l.nom, qte: lireNombre(l.qte), pu: lireNombre(l.pu), remiseValeur: l.remiseValeur, remiseType: l.remiseType, remiseMontant: t ? t.rm : 0,
        formule: l.formule, tva, total, net: total != null && tva != null ? total / (1 + tva / 100) : null };
    });
    const frais = f.retrait ? 0 : lireNombre(f.livraison.frais) || 0, som = k => lignes.reduce((s, l) => s + (l[k] || 0), 0);
    return { id: f.id, cree: o ? o.cree : auj(), description: f.description, client: f.client, jour: f.jour, heure: f.heure || '', retrait: f.retrait, conditions: f.conditions,
      livraison: Object.assign({}, f.livraison, { frais }), lignes, totalProduits: som('total'), totalNet: lignes.length && lignes.every(l => l.net != null) ? som('net') : null, total: som('total') + frais };
  }
  /** Redraws the A4 page alone, at each key; `f`: the draft with what is being typed. */
  /** What the lines of a draft come to: the total and the margin of each one, and those of the offer. */
  function compte(f) {
    const L = f.lignes.map(l => { const t = totalLigne(l), m = margeLigne(l.idProduit, lireNombre(l.qte), t ? t.total : null, null, null); return { l, t, m }; }), P = L.filter(x => x.l.idProduit);
    return { L, M: P.length ? margeOffre(P.map(x => x.m)) : null };
  }
  /** The cells of a block: those of its line, or of the whole menu. */
  function ensemble(b, X) {
    const P = b.L.map((l, k) => X[b.i + k]);
    return b.menu ? { l: P[0].l, t: P.every(x => x.t) ? { total: P.reduce((s, x) => s + x.t.total, 0), rm: P.reduce((s, x) => s + x.t.rm, 0) } : null, m: margeEnsemble(P.map(x => x.m)) } : P[0];
  }
  const celTotal = x => x.t ? eur(x.t.total) : '—';
  const celMarge = x => x.m.marge != null ? `${eur(x.m.marge)}<small class="of-mz ${zoneMarge(x.m.pct)}">${pc1(x.m.pct)}</small>` : `<span class="of-mu">${x.l.idProduit && st.produits ? 'sans coût' : '—'}</span>`;
  const bas = (f, M) => avant(f.client, M) + margeBloc(M);
  function vif(f) {
    const c = st.el.querySelector('.of-edit .of-apercu-c'); if (!c) { return; }
    const v = vueDe(f || st.form), t = st.el.querySelector('#of-total');
    c.innerHTML = apercu(v); if (t) { t.textContent = eur(v.total); }
    const F = f || st.form, { L, M } = compte(F), B = blocs(F.lignes), poserHtml = (n, h) => { if (n) { n.innerHTML = h; } };
    st.el.querySelectorAll('.of-lignes tbody tr:not(.of-cat)').forEach((tr, i) => { if (B[i]) { const x = ensemble(B[i], L); poserHtml(tr.querySelector('.of-l-t'), celTotal(x)); poserHtml(tr.querySelector('.of-l-m'), celMarge(x)); } });
    poserHtml(st.el.querySelector('.of-bas'), bas(f || st.form, M));
    echelle();
  }
  /** Puts what a field of a line holds in that line. */
  function poser(l, c, v) {
    if (c === 'nom') {
      const p = (st.produits || []).find(x => x.choix === v);
      l.nom = p ? p.nom : v; l.idProduit = p ? p.id : 0;
      if (p && p.prixTtc != null && (l.pu == null || l.pu === '' || !l.puTouche)) { l.pu = p.prixTtc; }
      l.remiseMontant = 0; l.remiseValeur = null; l.remiseType = null; l.tva = null;
    } else if (c === 'remiseValeur') { const x = lireNombre(v); l.remiseValeur = x == null || x === undefined ? null : centimes(x); if (l.remiseValeur == null) { l.remiseMontant = 0; } if (!l.remiseType) { l.remiseType = 1; } }
    else if (c === 'remiseType') { l.remiseType = +v === 2 ? 2 : 1; }
    else { l[c] = v; if (c === 'pu') { l.puTouche = true; } }
    return l;
  }
  /** What TF Buddy sells this product with: its promotions, then the menus it is part of. */
  function formulesDe(l) {
    const p = produitDe(l.idProduit), F = st.formules, pu = lireNombre(l.pu), j = st.form.jour || auj();
    if (!p || !F || !(pu > 0)) { return []; }
    const promos = F.promos.filter(x => (!x.du || j >= x.du) && (!x.au || j <= x.au) && !x.x.includes(p.id) && (x.p.includes(p.id) || x.c.includes(p.catId))
      && (x.type === 'PERCENTAGE_DISCOUNT' || (!(p.part < 1) && x.valeur < pu)))
      .map(x => ({ cle: 'p' + x.id, nom: [x.nom, x.texte].filter(Boolean).join(' · '), promo: x }));
    // « X bought, Y given » opens the choice of what is given.
    const cadeaux = F.cadeaux.filter(x => valable(x, j) && dans(x.achat, p) && donnes(x, p).length).map(x => ({ cle: 'o' + x.id, nom: nomCadeau(x), promo: x }));
    const menus = F.menus.filter(m => (m.produits.length > 1 || m.produits[0].qte > 1) && m.produits.some(x => x.id === p.id) && partMenu(m, l))
      .map(m => ({ cle: 'm' + m.id, nom: `${m.nom} · ${eur(m.prix)} · ${m.produits.map(x => (x.qte === 1 ? '' : nq(x.qte) + ' ') + produitDe(x.id).nom).join(' + ')}`, menu: m }));
    // A menu to put together opens its choices, with this product as its dish.
    const compo = F.compo.filter(m => m.plats.some(x => x.id === p.id)).map(m => ({ cle: 'c' + m.id, nom: m.nom + '…', menu: m, compo: m }));
    return [...promos, ...cadeaux, ...menus, ...compo];
  }
  const valable = (x, j) => (!x.du || j >= x.du) && (!x.au || j <= x.au);
  const dans = (cote, p) => p.prixTtc > 0 && !(p.part < 1) && !cote.x.includes(p.id) && (cote.p.includes(p.id) || cote.c.includes(p.catId));
  /** What may be given with this product: TF Buddy gives the cheapest, so nothing dearer when each could be the other. */
  const donnes = (x, p) => st.produits.filter(y => dans(x.cadeau, y) && !(y.prixTtc > p.prixTtc && dans(x.achat, y) && dans(x.cadeau, p))
    && (x.cadeau.type === 'FREE' || x.cadeau.type === 'PERCENTAGE_DISCOUNT' || x.cadeau.valeur < y.prixTtc));
  const prixCadeau = (x, pu) => centimes(Math.max(0, { FREE: 0, PERCENTAGE_DISCOUNT: pu * (1 - x.cadeau.valeur / 100), FIXED_AMOUNT_DISCOUNT: pu - x.cadeau.valeur, FIXED_PRICE: x.cadeau.valeur }[x.cadeau.type]));
  const aPrix = x => ({ FREE: x.cadeau.qte > 1 ? 'offerts' : 'offert', PERCENTAGE_DISCOUNT: 'à − ' + pctT(x.cadeau.valeur), FIXED_AMOUNT_DISCOUNT: 'à − ' + eur(x.cadeau.valeur), FIXED_PRICE: 'à ' + eur(x.cadeau.valeur) }[x.cadeau.type]);
  const nomCadeau = x => `${x.nom} · ${x.achat.qte} acheté${x.achat.qte > 1 ? 's' : ''}, ${x.cadeau.qte} ${aPrix(x)}`;
  /** How many times the promotion counts for this quantity. */
  const fois = (x, q) => Math.min(Math.floor((q || 0) / x.achat.qte + 1e-9), x.max || Infinity);
  /** Puts the given product under the bought one, as a line of its own: the client sees what is offered. */
  function poserCadeau(l, x, id) {
    const f = st.form, lot = Math.max(0, ...f.lignes.map(y => y.formule ? y.formule.lot : 0)) + 1, c = ligneDe(id);
    if (fois(x, lireNombre(l.qte)) < 1) { l.qte = x.achat.qte; }
    c.qte = fois(x, lireNombre(l.qte)) * x.cadeau.qte;
    if (x.cadeau.type === 'FREE') { remettre(c, 1, 100); } else if (x.cadeau.type === 'PERCENTAGE_DISCOUNT') { remettre(c, 1, x.cadeau.valeur); } else { remettre(c, 2, c.pu - prixCadeau(x, c.pu)); }
    l.formule = { cle: 'o' + x.id, lot, cadeau: x }; c.formule = { cle: 'o' + x.id, lot, cadeau: x, donne: true };
    f.lignes.splice(f.lignes.indexOf(l) + 1, 0, c);
  }
  /** The discount of each piece of a menu, in euros, so that the whole comes to its price; null when a product is not sold here or nothing is saved. */
  function partMenu(m, l) {
    const P = m.produits.map(x => { const p = produitDe(x.id); return { id: x.id, qte: x.qte, pu: x.id === l.idProduit ? lireNombre(l.pu) : p && p.prixTtc }; });
    if (P.some(x => !(x.pu > 0))) { return null; }
    const som = P.reduce((s, x) => s + x.pu * x.qte, 0), gain = Math.round((som - m.prix) * 100);
    if (gain <= 0) { return null; }
    P.forEach(x => { x.r = Math.floor(gain * x.pu / som + 1e-9); });
    let reste = gain - P.reduce((s, x) => s + x.r * x.qte, 0);
    [...P].sort((a, b) => a.qte - b.qte).forEach(x => { const n = Math.min(Math.floor(reste / x.qte + 1e-9), Math.floor(x.pu * 100) - x.r); if (n > 0) { x.r += n; reste -= n * x.qte; } });
    // « 6 for 5,00 € » does not share out by piece: the cents left make one line a discount on its whole.
    if (reste > 0) { P[0].montant = P[0].r * P[0].qte + reste; }
    return P;
  }
  const remettre = (l, type, v) => Object.assign(l, { remiseType: type, remiseValeur: centimes(v), remiseMontant: 0 });
  /** Takes the promotion off a line; a menu leaves all its lines at once. */
  function defaire(l) {
    const g = l.formule;
    if (!g) { return; }
    const L = st.form.lignes.filter(x => x.formule && x.formule.lot === g.lot);
    // What was given goes with its promotion.
    if (g.cadeau) { st.form.lignes = st.form.lignes.filter(x => !(L.includes(x) && x.formule.donne)); L.forEach(x => { delete x.formule; }); return; }
    L.forEach(x => { delete x.formule; Object.assign(x, { remiseValeur: null, remiseMontant: 0, remiseType: null }); });
  }
  function appliquer(l, cle) {
    const f = st.form, x = formulesDe(l).find(y => y.cle === cle), lot = Math.max(0, ...f.lignes.map(y => y.formule ? y.formule.lot : 0)) + 1;
    defaire(l);
    if (!x) { return; }
    if (x.promo) {
      const { type, valeur } = x.promo;
      remettre(l, type === 'PERCENTAGE_DISCOUNT' ? 1 : 2, type === 'FIXED_PRICE' ? lireNombre(l.pu) - valeur : valeur); l.formule = { cle, lot }; return;
    }
    poserMenu(l, x.menu, cle, lot);
  }
  /** Spreads a menu over its lines: that of the product, and one for each of the others. */
  function poserMenu(l, m, cle, lot) {
    const f = st.form, P = partMenu(m, l), n = Math.max(1, Math.round((lireNombre(l.qte) || 1) / P.find(y => y.id === l.idProduit).qte));
    // One product several times is a lot, not a menu. A second menu of the same name gets a number.
    const base = m.nom.replace(/ · /g, ' '), pris = new Set(f.lignes.map(menuDe)); let menu = P.length > 1 ? base : '';
    for (let k = 2; menu && pris.has(menu); k++) { menu = base + ' ' + k; }
    P.forEach((y, rang) => {
      const p = produitDe(y.id), c = y.id === l.idProduit ? l : { idProduit: p.id, nom: p.nom, pu: p.prixTtc, tva: null };
      c.qte = y.qte * n; c.formule = { cle, lot, qte: y.qte, montant: y.montant, menu, rang };
      if (y.montant) { Object.assign(c, { remiseType: null, remiseValeur: null, remiseMontant: centimes(y.montant * n / 100) }); } else { remettre(c, 2, y.r / 100); }
      if (c !== l) { f.lignes.push(c); }
    });
    f.trier = true;
  }
  /** What can be added at once: the menus, then the promotions that hold a product of the shop. */
  /** The first promotion of a product, for the list of products. */
  const enPromo = p => st.formules && st.formules.lu && p.prixTtc > 0 ? (formulesDe({ idProduit: p.id, pu: p.prixTtc }).filter(x => x.promo).map(x => x.promo.nom)[0] || '') : '';
  const achetes = x => st.produits.filter(p => dans(x.achat, p) && donnes(x, p).length);
  const couverts = x => st.produits.filter(p => p.prixTtc > 0 && formulesDe({ idProduit: p.id, pu: p.prixTtc }).some(y => y.cle === 'p' + x.id));
  function choixOffres() {
    const F = st.formules;
    if (!F || !F.lu) { return ''; }
    const menus = [...F.compo.map(m => ['c' + m.id, m.nom]), ...F.menus.filter(m => produitDe(m.produits[0].id) && partMenu(m, ligneDe(m.produits[0].id))).map(m => ['m' + m.id, `${m.nom} · ${eur(m.prix)}`])];
    const j = st.form.jour || auj(), sur = L => L.length === 1 ? L[0].choix : '', gris = [...F.autres.map(x => [x.nom, x.non])];
    // One that cannot be used is shown with its reason; one that ended is not.
    const trier = (L, pris, texte) => L.flatMap(x => {
      if (x.au && j > x.au) { return []; }
      const P = x.du && j < x.du ? [] : pris(x);
      if (P.length) { return [texte(x, sur(P))]; }
      gris.push([x.nom, x.du && j < x.du ? 'à partir du ' + dFr(x.du) : 'aucun produit vendu ici']); return [];
    });
    const promos = trier(F.promos, couverts, (x, p) => ['p' + x.id, [p, x.nom, x.texte].filter(Boolean).join(' · ')]);
    const offerts = trier(F.cadeaux, achetes, (x, p) => ['o' + x.id, [p, nomCadeau(x), x.horaire].filter(Boolean).join(' · ')]);
    const G = (nom, L, vide) => `<optgroup label="${nom}">${L.length ? L.map(([v, t]) => `<option value="${v}">${esc(t)}</option>`).join('') : `<option disabled>${vide}</option>`}</optgroup>`, pas = m => m === 'session' ? 'votre session a expiré, reconnectez-vous' : m === 'injoignable' ? 'elles n\u2019ont pas répondu, réessayez' : 'votre compte ne les lit pas';
    return `<select class="of-in of-offres" id="of-offres" aria-label="Menus et promotions"><option value="">Menus et promotions…</option>${G('Menus', menus, 'aucun menu')}${G('Promotions', promos, F.promosLues ? 'aucune en cours' : pas(F.promosMotif))}${G('X achetés, Y offerts', offerts, F.cadeauxLus ? 'aucune en cours' : pas(F.cadeauxMotif))}${gris.length ? `<optgroup label="Pas possibles dans cette offre">${gris.map(([n, m]) => `<option disabled>${esc(n)} · ${esc(m)}</option>`).join('')}</optgroup>` : ''}</select>`;
  }
  const ligneDe = id => { const p = produitDe(id); return { idProduit: id, nom: p.nom, qte: 1, pu: p.prixTtc, remiseValeur: null, remiseMontant: 0, remiseType: null }; };
  /** The menu or the promotion being put together: its steps, the menu it makes once complete, and its price. */
  function composition() {
    const C = st.compo, F = st.formules;
    if (!C || !F) { return null; }
    if (C.cle[0] === 'p') { const x = F.promos.find(y => 'p' + y.id === C.cle); return x && { nom: x.nom, etapes: [{ nom: 'Produit', requis: true, choix: couverts(x) }], pret: !!C.choix[0] }; }
    if (C.cle[0] === 'o') {
      const x = F.cadeaux.find(y => 'o' + y.id === C.cle), p = C.choix[0] && produitDe(C.choix[0]);
      if (!x) { return null; }
      const L = p ? donnes(x, p) : [];
      // The same product is given unless another one is chosen.
      if (p && !L.some(y => y.id === C.choix[1])) { C.choix[1] = L.some(y => y.id === p.id) ? p.id : L.length === 1 ? L[0].id : 0; }
      const d = p && C.choix[1] ? produitDe(C.choix[1]) : null, q = C.ligne ? lireNombre(C.ligne.qte) : 0, n = Math.max(1, fois(x, q)), a = Math.max(q || 0, x.achat.qte), pu = C.ligne ? lireNombre(C.ligne.pu) : p && p.prixTtc;
      return { nom: x.nom, etapes: [{ nom: x.achat.qte + ' acheté' + (x.achat.qte > 1 ? 's' : ''), requis: true, choix: achetes(x) }, { nom: x.cadeau.qte + ' ' + aPrix(x), requis: true, choix: L }], pret: !!d, cadeau: x,
        prix: d && centimes(a * pu + n * x.cadeau.qte * prixCadeau(x, d.prixTtc)), piece: d && centimes(a * pu + n * x.cadeau.qte * d.prixTtc) };
    }
    const m = F.compo.find(y => 'c' + y.id === C.cle);
    if (!m) { return null; }
    const vendu = L => L.map(x => produitDe(x.id)).filter(p => p && p.prixTtc > 0);
    const etapes = [{ nom: 'Plat', requis: true, choix: vendu(m.plats) }, ...m.etapes.map(e => ({ nom: e.nom || 'Choix', requis: e.requis, choix: vendu(e.choix) }))];
    const pret = etapes.every((e, i) => !e.requis || C.choix[i]);
    if (!pret) { return { nom: m.nom, etapes, pret }; }
    const pris = C.choix.map((id, i) => ({ id, i })).filter(x => x.id), produits = [];
    pris.forEach(({ id }) => { const d = produits.find(x => x.id === id); if (d) { d.qte++; } else { produits.push({ id, qte: 1 }); } });
    const prix = centimes(m.plats.find(x => x.id === C.choix[0]).prix + pris.filter(x => x.i).reduce((s, { id, i }) => s + m.etapes[i - 1].choix.find(x => x.id === id).plus, 0));
    const pu = C.ligne ? lireNombre(C.ligne.pu) : null, piece = centimes(produits.reduce((s, x) => s + x.qte * (x.id === C.choix[0] && pu > 0 ? pu : produitDe(x.id).prixTtc), 0));
    return { nom: m.nom, etapes, pret, prix, piece, menu: { id: m.id + '-' + C.choix.map(x => x || 0).join('-'), nom: m.nom, prix, produits } };
  }
  function composer() {
    const K = composition(), C = st.compo;
    if (!K) { return ''; }
    const calcule = K.menu || K.cadeau && K.pret, moins = calcule && K.prix < K.piece;
    return `<div class="of-compo" role="group" aria-label="${esc(K.nom)}"><b>${esc(K.nom)}</b><button type="button" class="of-x" data-ofcompox="1" title="Fermer" aria-label="Fermer">×</button>
      <div class="of-compo-c">${K.etapes.map((e, i) => `<label>${esc(e.nom)}<select class="of-in" id="of-c-${i}" data-ofcompo="${i}"><option value="">${e.requis ? 'Choisir…' : 'Sans'}</option>${e.choix.map(p => `<option value="${p.id}"${p.id === C.choix[i] ? ' selected' : ''}>${esc(p.choix)}</option>`).join('')}</select></label>`).join('')}</div>
      <div class="of-compo-b"><button type="button" class="btn btn--primary btn--sm" id="of-c-ok" data-ofcompook="1"${K.pret ? '' : ' disabled'}>Ajouter</button>${calcule ? `<span><b>${eur(moins ? K.prix : K.piece)}</b> <small${moins ? '' : ' class="of-mz att"'}>${moins ? `au lieu de ${eur(K.piece)}` : K.prix > K.piece ? `moins cher à la pièce : le menu coûterait ${eur(K.prix)}` : 'même prix à la pièce'}</small></span>` : ''}</div></div>`;
  }
  /** Puts what was put together in the offer; a menu dearer than its products leaves them at their own price. */
  function ajouterCompo() {
    const K = composition(), C = st.compo, f = st.form;
    if (!K || !K.pret) { return; }
    const l = C.ligne && f.lignes.includes(C.ligne) ? C.ligne : ligneDe(C.choix[0]);
    if (l !== C.ligne) { f.lignes.push(l); }
    defaire(l);
    if (K.cadeau) { poserCadeau(l, K.cadeau, C.choix[1]); }
    else if (!K.menu) { appliquer(l, C.cle); }
    else {
      if (K.prix < K.piece) {
        poserMenu(l, K.menu, 'm' + K.menu.id, Math.max(0, ...f.lignes.map(y => y.formule ? y.formule.lot : 0)) + 1);
      } else { const n = lireNombre(l.qte) || 1; K.menu.produits.forEach(x => { const c = x.id === l.idProduit ? l : ligneDe(x.id); c.qte = x.qte * n; if (c !== l) { f.lignes.push(c); } }); }
    }
    f.trier = true; st.compo = null; st.vers = versQte(l);
  }
  function ouvrirCompo(cle, ligne) { st.compo = { cle, ligne: ligne || null, choix: ligne ? [ligne.idProduit] : [] }; st.vers = ligne ? '#of-c-1' : '#of-c-0'; }
  /** So many times this menu: all its lines follow. */
  const foisMenu = (l, n) => Object.assign(l, { qte: n * l.formule.qte, remiseMontant: l.formule.montant ? centimes(l.formule.montant * n / 100) : 0 });
  /** The quantity of a line, or of the menu it is in. */
  const versQte = l => () => { const L = st.form.lignes, i = menuDe(l) ? L.findIndex(x => x.formule && x.formule.lot === l.formule.lot) : L.indexOf(l); return `[data-ofl="${i}"][data-ofc="${menuDe(l) ? 'lot' : 'qte'}"]`; };
  const entier = v => { const n = lireNombre(v); return n >= 1 && Number.isInteger(n) ? n : null; };
  /** A menu keeps its proportions: its other lines follow the quantity, or it is undone. */
  function suivre(l, c) {
    const g = l.formule;
    if (!g) { return; }
    if (g.cadeau) {
      const L = st.form.lignes.filter(x => x.formule && x.formule.lot === g.lot), q = lireNombre(l.qte), x = g.cadeau;
      if (g.donne) {
        const n = q / x.cadeau.qte, a = L.find(y => !y.formule.donne);
        // More given than the promotion allows, or another price: the line is one like the others.
        if (c !== 'qte' || !(n >= 1 && Number.isInteger(n) && n <= (x.max || Infinity))) { L.forEach(y => { delete y.formule; }); if (c === 'qte') { Object.assign(l, { remiseValeur: null, remiseMontant: 0, remiseType: null }); } } else if (fois(x, lireNombre(a.qte)) !== n) { a.qte = n * x.achat.qte; }
      } else if (c === 'qte') { const n = fois(x, q); if (n >= 1) { L.find(y => y.formule.donne).qte = n * x.cadeau.qte; } else { defaire(l); } }
      return;
    }
    if (c === 'qte' && g.qte) {
      const n = lireNombre(l.qte) / g.qte;
      if (n >= 1 && Number.isInteger(n)) { st.form.lignes.forEach(x => { if (x.formule && x.formule.lot === g.lot) { x.qte = n * x.formule.qte; if (x.formule.montant) { x.remiseMontant = centimes(x.formule.montant * n / 100); } } }); } else { defaire(l); }
    } else if (c === 'pu' || c === 'nom') { defaire(l); } else if (c !== 'qte') { st.form.lignes.forEach(x => { if (x.formule && x.formule.lot === g.lot) { delete x.formule; } }); }
  }
  function choixFormule(l, i) {
    if (l.formule && l.formule.donne) { return `<small class="of-mu">${esc(l.formule.cadeau.nom)}</small>`; }
    const F = formulesDe(l), ici = l.formule ? l.formule.cle : '';
    if (!F.length) { return ''; }
    const G = (nom, k) => { const L = F.filter(x => x[k]); return L.length ? `<optgroup label="${nom}">${L.map(x => `<option value="${x.cle}"${x.cle === ici ? ' selected' : ''}>${esc(x.nom)}</option>`).join('')}</optgroup>` : ''; };
    const quoi = [F.some(x => x.promo) ? 'promotion' : '', F.some(x => x.menu) ? 'menu' : ''].filter(Boolean).join(' ou '), nom = quoi[0].toUpperCase() + quoi.slice(1);
    return `<select class="of-in of-formule${ici ? ' est' : ''}" data-offormule="${i}" aria-label="${nom}"><option value="">${ici ? 'Sans ' + quoi : nom + '…'}</option>${G('Promotions', 'promo')}${G('Menus', 'menu')}</select>`;
  }
  function formulaire() {
    chargerProduits(); chargerFormules();
    const f = st.form, nouveau = f.id == null;
    const K = compte(f), M = K.M;
    const L = blocs(f.lignes).map(b => { const i = b.i, x = ensemble(b, K.L), { l, t } = x; return b.menu ? `${titre(f.lignes, i) ? `<tr class="of-cat"><td>${esc(titre(f.lignes, i))}</td></tr>` : ''}<tr class="of-menu"><td><b class="of-nom">${esc(b.menu)}</b><ul>${b.L.map(y => `<li>${photo(y.idProduit)}<span>${esc(nomPar(y))}</span></li>`).join('')}</ul></td>
      <td class="n"><input class="of-in of-in--n" data-ofl="${i}" data-ofc="lot" aria-label="Quantité" value="${esc(nq(b.n))}" inputmode="numeric"></td>
      <td class="n">${t && b.n > 0 ? eur(t.total / b.n) : ''}</td><td class="n">${t && t.rm > 0 && b.n > 0 ? `<small class="of-mu">au lieu de ${eur((t.total + t.rm) / b.n)}</small>` : ''}</td><td class="n of-l-t">${celTotal(x)}</td><td class="n of-l-m">${celMarge(x)}</td>
      <td><button type="button" class="of-x" data-oflx="${i}" title="Retirer le menu" aria-label="Retirer le menu">×</button></td></tr>` : `${titre(f.lignes, i) ? `<tr class="of-cat"><td>${esc(titre(f.lignes, i))}</td></tr>` : ''}<tr><td><div class="of-pr">${photo(l.idProduit)}${l.idProduit ? `<b class="of-nom">${esc((produitDe(l.idProduit) || {}).choix || l.nom)}</b>` : `<input class="of-in" list="of-produits" data-ofl="${i}" data-ofc="nom" value="${esc(l.nom)}" aria-label="Produit" placeholder="Produit">`}</div>${l.idProduit || !l.nom ? '' : '<small class="of-ko">choisissez un produit de la liste</small>'}${choixFormule(l, i)}</td>
      <td class="n"><input class="of-in of-in--n" data-ofl="${i}" data-ofc="qte" aria-label="Quantité" value="${esc(nq(l.qte))}" inputmode="decimal"></td>
      <td class="n"><input class="of-in of-in--n" data-ofl="${i}" data-ofc="pu" aria-label="Prix TTC" value="${esc(l.pu == null ? '' : String(l.pu).replace('.', ','))}" inputmode="decimal"></td>
      <td class="n"><span class="of-rem"><input class="of-in of-in--n" data-ofl="${i}" data-ofc="remiseValeur" value="${esc(l.remiseValeur == null ? '' : String(l.remiseValeur).replace('.', ','))}" inputmode="decimal" placeholder="0" aria-label="Remise"><select class="of-in of-in--u" data-ofl="${i}" data-ofc="remiseType" aria-label="Remise en"><option value="1"${l.remiseType !== 2 ? ' selected' : ''}>%</option><option value="2"${l.remiseType === 2 ? ' selected' : ''}>€ / pièce</option></select></span>${remiseHors(l) ? `<small class="of-ko">${remiseHors(l)}</small>` : t && t.rm > 0 ? `<small class="of-mu">− ${eur(t.rm)}</small>` : ''}</td><td class="n of-l-t">${celTotal(x)}</td>
      <td class="n of-l-m">${celMarge(x)}</td>
      <td><button type="button" class="of-x" data-oflx="${i}" title="Retirer la ligne" aria-label="Retirer la ligne">×</button></td></tr>`; }).join('');
    const c = st.cli;
    const v = vueDe(f), mail = !!(f.client && f.client.email);
    const res = c.l ? c.l.map(x => `<button type="button" class="of-cli" data-ofcli="${x.id}"><span>${esc(x.nom)}${x.b2b ? ' · B2B' : ''}</span><small>${esc([x.ville, x.tva ? 'TVA ' + x.tva : '', x.contact].filter(Boolean).join(' · '))}</small></button>`).join('') : '';
    return tiroir(nouveau ? 'Nouvelle offre' : f.nom || 'Offre sans nom', nouveau ? '' : `<span>n° ${f.id}</span>`, '', `<div class="of-form" id="of-g">
        <div class="of-ch2">
          <label class="large">Nom de l’offre<input class="of-in" id="of-f-nom" data-off="nom" value="${esc(f.nom)}" placeholder="Anniversaire 21/11"></label>
          <div class="large of-client"><span class="of-lab">Client</span>
            ${f.client ? `<div class="of-cli-choisi"><span>${esc([f.client.nom, f.client.b2b ? 'B2B' : '', f.client.ville].filter(Boolean).join(' · '))}</span>${lienFiche(f.client)}<button type="button" id="of-clix" class="of-lien" data-ofclix="1">Changer</button></div>`
              : `<div class="of-cli-q"><span class="seg"><button type="button" id="of-t-p" data-oftype="particulier" class="${c.type === 'particulier' ? 'is-on' : ''}">Particulier</button><button type="button" id="of-t-b" data-oftype="b2b" class="${c.type === 'b2b' ? 'is-on' : ''}">B2B</button></span>
                <input class="of-in" id="of-cli-q" type="search" aria-label="Chercher un client" value="${esc(c.q)}" placeholder="${c.type === 'b2b' ? 'Société ou TVA' : 'Nom, e-mail, téléphone'}"></div>
                <div class="of-cli-l">${c.enCours ? '<span class="of-mu">lecture…</span>' : ''}${c.err ? `<span class="of-ko">${esc(c.err)}</span>` : ''}${res}${c.l && !c.l.length ? '<span class="of-mu">Aucun client trouvé.</span>' : ''}</div>`}</div>
          <div class="of-quand"><label>Jour de l’événement<input class="of-in" id="of-f-jour" type="date" data-off="jour" value="${esc(f.jour)}"></label><label>Heure<input class="of-in" id="of-f-heure" type="time" data-off="heure" value="${esc(f.heure || '')}"></label></div>
          <div class="of-lab"><span>Retrait ou livraison</span><span class="seg"><button type="button" id="of-r-1" data-ofretrait="1" class="${f.retrait ? 'is-on' : ''}">Retrait en magasin</button><button type="button" id="of-r-0" data-ofretrait="0" class="${f.retrait ? '' : 'is-on'}">Livraison</button></span></div>
          ${f.retrait ? '' : `<label class="large">Adresse de livraison<input class="of-in" id="of-l-rue" data-ofliv="rue" value="${esc(f.livraison.rue)}"></label>
            <div class="large of-liv"><label>Code postal<input class="of-in" id="of-l-cp" data-ofliv="cp" value="${esc(f.livraison.cp)}"></label><label>Ville<input class="of-in" id="of-l-ville" data-ofliv="ville" value="${esc(f.livraison.ville)}"></label>
            <label>Frais (€ TTC)<input class="of-in" id="of-l-frais" data-ofliv="frais" value="${esc(f.livraison.frais)}" inputmode="decimal"></label></div>`}
          <label class="large">Conditions<input class="of-in" id="of-f-cond" data-off="conditions" value="${esc(f.conditions)}" placeholder="Acompte de 30 %"></label>
          <label class="large">Description<textarea class="of-in" id="of-f-desc" data-off="description" rows="2">${esc(f.description)}</textarea></label>
        </div>
        <datalist id="of-produits">${(st.produits || []).map(p => `<option value="${esc(p.choix)}"${p.cat || enPromo(p) ? ` label="${esc([p.cat, enPromo(p)].filter(Boolean).join(' · '))}"` : ''}></option>`).join('')}</datalist>
        <div class="table-scroll"><table class="of-lignes"><thead><tr><th>Produit</th><th class="n">Quantité</th><th class="n">Prix TTC</th><th class="n">Remise</th><th class="n">Total TTC</th><th class="n">Marge HT</th><th></th></tr></thead><tbody>${L}</tbody></table></div>
        <div class="of-plus"><button type="button" id="of-ajout" class="btn btn--sm of-ajout" data-ofajout="1">${ico(I.plus)}Ajouter un produit</button>${choixOffres()}</div>${composer()}${st.prodErr && st.prodErr !== '…' ? `<p class="of-ko">Les produits ne se lisent pas : ${esc(st.prodErr)}</p>` : ''}
        <div class="of-bas">${bas(f, M)}</div>
      </div>${volet(v)}`,
      `${mail ? `<button type="button" id="of-env" class="btn btn--primary btn--sm" data-ofenregistrer="envoi"${st.occupe ? ' disabled' : ''}>${nouveau ? 'Créer et envoyer' : 'Enregistrer et envoyer'}</button>` : ''}<button type="button" id="of-enr" class="btn btn--sm${mail ? '' : ' btn--primary'}" data-ofenregistrer="1"${st.occupe ? ' disabled' : ''}>${nouveau ? mail ? 'Créer sans envoyer' : 'Créer l’offre' : 'Enregistrer'}</button><button type="button" id="of-ann" class="btn btn--sm" data-offermer="1">Annuler</button><span class="of-total">Total TTC <b id="of-total">${eur(v.total)}</b></span>`, 'of-edit');
  }

  function html() {
    const edition = st.mode === 'edit' && st.form, o = !edition && st.sel != null ? offre(st.sel) : null, passees = st.onglet === 'pass' && !cherche();
    const tete = `<div class="of-tete"><button type="button" class="db-btn sd-soon" disabled title="En construction">Newsletter <small>en construction</small></button><button type="button" id="of-nouvelle" class="db-btn${passees && st.liste && cochees().length ? '' : ' prim'}" data-ofnouvelle="1">${ico(I.plus)}Nouvelle offre</button></div>`;
    const tir = edition ? formulaire() : o ? detail(o) : '', msg = st.msg && !tir ? message() : '';
    if (st.err && !st.liste) { return tete + msg + `<div class="db-err"><span>Les offres ne se lisent pas : ${esc(st.err)}</span><button type="button" class="of-lien" data-ofrelire="1">Relire</button></div>` + tir; }
    if (!st.liste) { return tete + '<div class="of-charge"><div class="db-sk" style="height:84px;margin-bottom:14px"></div><div class="db-sk" style="height:320px"></div></div>' + tir; }
    return tete + groupes() + msg + liste() + tir;
  }

  /* --- les gestes ----------------------------------------------------------------------------------------------- */
  function finir(p, texte, apres) {
    st.occupe = true; st.msg = null; rendre();
    return p.then(r => { st.msg = { ok: true, texte }; if (apres) { apres(r); } charger(true); })
      .catch(e => { st.msg = { ok: false, texte: e.message }; })
      .finally(() => { st.occupe = false; rendre(); });
  }
  /** Several offers archived, or put back, a few at a time. What TF Buddy really kept is read again at the end. */
  async function plusieurs(action, ids) {
    const faites = [], refus = []; let arret = null;
    st.lot = { action, fait: 0, total: ids.length }; st.msg = null; rendre();
    for (let i = 0; i < ids.length && !arret; i += LOT) {
      const part = ids.slice(i, i + LOT);
      try {
        const r = await ecrire({ action, ids: part });
        faites.push(...r.faites); refus.push(...r.refus);
        // A whole batch refused: the next ones would be too.
        if (!r.faites.length) { arret = (r.refus[0] || {}).motif || 'refusé'; }
      } catch (e) { arret = e.message; }
      st.lot.fait = Math.min(ids.length, i + LOT); rendre();
    }
    await charger(true);
    const archive = action === 'archiver', p = n => n > 1 ? 's' : '', cours = new Set((st.liste || []).filter(o => o.etat === 'cours').map(o => o.id));
    const ok = st.err ? faites : faites.filter(id => archive ? !cours.has(id) : cours.has(id)), manque = ids.length - ok.length;
    st.lot = null;
    st.msg = { ok: !manque, annuler: archive && ok.length ? ok : null, texte: `${ok.length} offre${p(ok.length)} ${archive ? 'archivée' + p(ok.length) : 'remise' + p(ok.length) + ' en cours'}.`
      + (manque ? ` ${manque} non ${archive ? 'archivée' : 'remise'}${p(manque)}${arret || refus.length ? ' : ' + (arret || refus[0].motif) : ''}.` : '') };
    if (st.onglet === 'pass' && !visibles().length) { st.onglet = 'cours'; }
    st.vers = st.msg.annuler ? '#of-annuler-lot' : '#of-g-' + st.onglet; rendre();
  }
  function ouvrir(id) { st.entre = st.sel == null; st.sel = id; st.mode = null; st.mail = null; st.msg = null; st.vers = st.entre ? '#of-x' : null; rendre(); }
  /** Closes the drawer; a form with something written in it asks first. */
  async function fermer() {
    if (st.occupe) { return; }
    if (st.mode === 'edit' && st.form && empreinte(st.form) !== st.form.depart
      && !await window.DashTfb.confirmer({ titre: 'Abandonner vos changements ?', ok: 'Abandonner', danger: true })) { return; }
    const id = st.sel;
    if (st.mode === 'edit') { st.form = null; st.mode = null; st.msg = null; st.vers = id != null ? '#of-b-modif' : '#of-nouvelle'; return rendre(); }
    Object.assign(st, { sel: null, mode: null, conv: null, mail: null, msg: null, vers: '#of-l-' + id }); rendre();
  }
  const empreinte = f => JSON.stringify([f.nom, f.description, f.client && f.client.id, f.jour, f.heure, f.retrait, f.livraison, f.conditions, f.lignes]);
  function editer(f) {
    st.entre = st.sel == null; f.depart = empreinte(f); st.form = f; st.mode = 'edit'; st.msg = null; st.vers = '#of-f-nom';
    st.compo = null; st.cli = { type: f.client && f.client.b2b ? 'b2b' : 'particulier', q: '', l: null, err: null, enCours: false };
    if (f.client && !f.client.lu) { lireClient(); }
    rendre();
  }
  /** Saves the draft, then sends it when asked: one click, two writes, and each one says how it ended. */
  function enregistrer(envoi) {
    const f = st.form;
    const lignes = f.lignes.map(l => { const t = totalLigne(l); return { idProduit: l.idProduit, nom: l.nom, qte: lireNombre(l.qte), pu: lireNombre(l.pu), remiseValeur: l.remiseValeur, remiseMontant: t ? t.rm : 0, remiseType: l.remiseType, ...(menuDe(l) ? { menu: menuDe(l) } : {}) }; });
    if (!f.nom.trim()) { st.msg = { ok: false, texte: 'Donnez un nom à l’offre.' }; return rendre(); }
    if (!lignes.length || lignes.some(l => !l.idProduit || !(l.qte > 0) || l.pu == null || l.pu === undefined || l.pu < 0)) { st.msg = { ok: false, texte: 'Chaque ligne demande un produit du catalogue, une quantité et un prix.' }; return rendre(); }
    if (f.heure && !f.jour) { st.msg = { ok: false, texte: 'Une heure demande aussi le jour de l’événement.' }; return rendre(); }
    const hors = f.lignes.find(l => remiseHors(l));   // B8
    if (hors) { st.msg = { ok: false, texte: 'La remise de « ' + (hors.nom || 'une ligne') + ' » : ' + remiseHors(hors) + '.' }; return rendre(); }
    if (f.id != null && f.clientDepart && !f.client) { st.msg = { ok: false, texte: 'Le client d’une offre ne se retire pas : choisissez-en un autre.' }; return rendre(); }
    const corps = { nom: f.nom, description: f.description, conditions: f.conditions, jour: f.jour, heure: f.heure || '', retrait: f.retrait,
      livraison: { rue: f.livraison.rue, cp: f.livraison.cp, ville: f.livraison.ville, frais: lireNombre(f.livraison.frais) || 0 } };
    if (f.client) { corps.clientId = f.client.id; }
    // Une modification ne renvoie les produits que s'ils ont changé : TF Buddy remplace alors toutes les lignes.
    const depart = JSON.stringify(f.lignes);
    if (f.id == null || depart !== f.lignesDepart) { corps.lignes = lignes; }
    const nouveau = f.id == null;
    const fait = nouveau ? 'Offre créée' : 'Offre enregistrée';
    const ecrit = ecrire(nouveau ? { action: 'creer', offre: corps } : { action: 'modifier', id: f.id, offre: corps });
    finir(!envoi ? ecrit : ecrit.then(r => (r.id ? ecrire({ action: 'envoyer', id: r.id }) : Promise.reject(new Error('son numéro n’est pas connu : ouvrez-la pour l’envoyer.')))
      .then(m => Object.assign({}, r, { a: m.a }), e => Object.assign({}, r, { rate: e.message }))),
      fait + '.',
      r => {
        st.mode = null; st.form = null;
        st.vers = '#of-x';
        if (envoi) { st.msg = r.a ? { ok: true, texte: `${fait} et envoyée à ${r.a}.` } : { ok: false, texte: `${fait}, mais pas envoyée. ${r.rate}` }; }
        // The list read next holds it; until then the answer does.
        if (r && r.id) { st.sel = r.id; if (r.offre) { st.liste = [r.offre, ...(st.liste || []).filter(o => o.id !== r.id)]; } }
      });
  }

  function brancher() {
    const el = st.el;
    const on = (sel, ev, fn) => el.querySelectorAll(sel).forEach(n => n.addEventListener(ev, fn));
    on('[data-ofpdf]', 'click', e => {
      const a = e.currentTarget, o = offre(st.sel), tab = o && st.produits && !e.ctrlKey && !e.metaKey && !e.shiftKey ? window.open('', '_blank') : null;
      if (!tab) { return; }
      e.preventDefault(); tab.opener = null; tab.document.title = 'Offre ' + o.id; tab.document.body.textContent = 'Le PDF se prépare…'; pdfDe(o, a.dataset.ofpdf, tab, a.href);
    });
    on('[data-ofong]', 'click', e => { st.onglet = e.currentTarget.dataset.ofong; st.q = ''; rendre(); });
    on('[data-ofsel]', 'click', e => { if (!e.target.closest('.c-co')) { ouvrir(+e.currentTarget.dataset.ofsel); } });
    on('[data-ofsel]', 'keydown', e => { if (e.key === 'Enter' && e.target === e.currentTarget) { e.preventDefault(); ouvrir(+e.currentTarget.dataset.ofsel); } });
    on('[data-ofcoche]', 'change', e => { const id = +e.currentTarget.dataset.ofcoche; if (e.currentTarget.checked) { st.hors.delete(id); } else { st.hors.add(id); } rendre(); });
    on('[data-oftoutes]', 'change', e => { st.hors = e.currentTarget.checked ? new Set() : new Set(visibles().map(o => o.id)); rendre(); });
    on('[data-oflot]', 'click', async () => {
      const ids = cochees(), n = ids.length;
      if (n && await window.DashTfb.confirmer({ titre: `Archiver ${n} offre${n > 1 ? 's' : ''} ?`, texte: n > 1 ? 'Leur événement est passé.' : 'Son événement est passé.', ok: 'Archiver' })) { plusieurs('archiver', ids); }
    });
    on('[data-ofdefaire]', 'click', () => plusieurs('reactiver', st.msg.annuler));
    on('[data-ofrelire]', 'click', () => charger(true));
    on('[data-ofnouvelle]', 'click', () => editer(brouillon(null)));
    on('[data-offermer]', 'click', fermer);
    on('[data-ofretour]', 'click', () => { st.vers = { conv: '#of-b-conv', mail: '#of-b-mail' }[st.mode] || '#of-b-suppr'; st.mode = null; st.conv = null; st.mail = null; st.msg = null; rendre(); });
    on('[data-offiche]', 'click', () => { st.fiche = true; });
    on('[data-ofpas]', 'click', e => { const V = visibles(), o = V[V.findIndex(x => x.id === st.sel) + +e.currentTarget.dataset.ofpas]; if (o) { ouvrir(o.id); } });
    on('[data-ofgeste]', 'click', e => {
      const g = e.currentTarget.dataset.ofgeste, o = offre(st.sel);
      if (!o) { return; }
      st.msg = null;
      if (g === 'modifier') { return editer(brouillon(o)); }
      if (g === 'convertir') { st.mode = 'conv'; st.conv = { retrait: convDepart(o), employe: '' }; st.vers = '#of-conv-quand'; return rendre(); }
      if (g === 'envoyer') {
        st.mode = 'mail'; st.mail = null; st.vers = '#of-mail-non'; rendre();
        const mien = () => st.mode === 'mail' && st.sel === o.id;
        return lire('/exploitation/offres-client/email', { id: o.id }).then(m => { if (mien()) { st.mail = m; st.vers = m.motif ? '#of-mail-non' : '#of-mail-ok'; rendre(); } })
          .catch(err => { if (mien()) { st.mail = { motif: err.message.replace(/\.$/, '') }; rendre(); } });
      }
      if (g === 'supprimer') { st.mode = 'suppr'; st.vers = '#of-suppr-non'; return rendre(); }
      if (g === 'archiver' || g === 'reactiver') { finir(ecrire({ action: g, id: o.id }), g === 'archiver' ? 'Offre archivée.' : 'Offre remise en cours.'); }
    });
    on('[data-ofenvoyer]', 'click', () => { const o = offre(st.sel); if (o) { finir(ecrire({ action: 'envoyer', id: o.id }), 'Offre envoyée à ' + st.mail.a + '.', () => { st.mode = null; st.mail = null; st.vers = '#of-b-mail'; }); } });
    on('[data-ofsupprimer]', 'click', () => { const o = offre(st.sel); if (o) { finir(ecrire({ action: 'supprimer', id: o.id }), 'Offre n° ' + o.id + ' supprimée.', () => { st.mode = null; st.sel = null; }); } });
    on('[data-ofconvertir]', 'click', () => {
      const o = offre(st.sel), q = el.querySelector('#of-conv-quand'), em = el.querySelector('#of-conv-emp');
      st.conv.retrait = q ? q.value : st.conv.retrait; st.conv.employe = em ? em.value : st.conv.employe;
      if (!st.conv.retrait) { st.msg = { ok: false, texte: 'La date et l’heure de retrait sont obligatoires.' }; return rendre(); }
      if (!st.conv.employe) { st.msg = { ok: false, texte: 'Choisissez qui prépare la commande.' }; return rendre(); }
      if (o) { finir(ecrire({ action: 'convertir', id: o.id, retrait: st.conv.retrait, employe: +st.conv.employe }), 'Commande créée.', () => { st.mode = null; st.conv = null; }); }
    });
    const cq = el.querySelector('#of-conv-quand'); if (cq) { cq.addEventListener('change', () => { st.conv.retrait = cq.value; }); }
    const ce = el.querySelector('#of-conv-emp'); if (ce) { ce.addEventListener('change', () => { st.conv.employe = ce.value; }); }
    const q = el.querySelector('#of-q');
    if (q) { q.addEventListener('input', () => { st.q = q.value; const p = q.selectionStart; rendre(); const q2 = st.el.querySelector('#of-q'); if (q2) { q2.focus(); q2.setSelectionRange(p, p); } }); }
    if (st.mode !== 'edit' || !st.form) { return; }
    const f = st.form;
    on('[data-off]', 'input', e => { f[e.currentTarget.dataset.off] = e.currentTarget.value; vif(); });
    on('[data-ofliv]', 'input', e => { f.livraison[e.currentTarget.dataset.ofliv] = e.currentTarget.value; vif(); });
    on('[data-ofl]', 'input', e => {
      const { ofl: i, ofc: c } = e.currentTarget.dataset, v = e.currentTarget.value;
      if (c === 'lot') {
        const n = entier(v), lot = f.lignes[i].formule.lot, du = l => l.formule && l.formule.lot === lot;
        if (n) { f.lignes.filter(du).forEach(l => foisMenu(l, n)); }
        return vif(n ? null : Object.assign({}, f, { lignes: f.lignes.map(l => du(l) ? Object.assign({}, l, { qte: null }) : l) }));
      }
      if (c === 'qte' || c === 'pu') { poser(f.lignes[i], c, v); }
      vif(Object.assign({}, f, { lignes: f.lignes.map((l, k) => k === +i ? poser(Object.assign({}, l), c, v) : l) }));
    });
    on('[data-ofretrait]', 'click', e => { f.retrait = e.currentTarget.dataset.ofretrait === '1'; st.vers = f.retrait ? '#of-f-cond' : '#of-l-rue'; rendre(); });
    on('[data-ofl]', 'change', e => {
      if (e.currentTarget.dataset.ofc === 'lot') { return apresGeste(); }
      const { ofl: i, ofc: c } = e.currentTarget.dataset, l = poser(f.lignes[i], c, e.currentTarget.value);
      suivre(l, c);
      if (c === 'nom' && l.idProduit) { f.trier = true; st.vers = () => `[data-ofl="${f.lignes.indexOf(l)}"][data-ofc="qte"]`; }
      apresGeste();
    });
    on('[data-oflx]', 'click', e => { const i = +e.currentTarget.dataset.oflx; const l = f.lignes[i]; if (menuDe(l)) { f.lignes = f.lignes.filter(x => !(x.formule && x.formule.lot === l.formule.lot)); } else { defaire(l); f.lignes = f.lignes.filter(x => x !== l); } rendre(); });
    on('[data-offormule]', 'change', e => { const l = f.lignes[e.currentTarget.dataset.offormule], v = e.currentTarget.value; if (v[0] === 'c' || v[0] === 'o') { ouvrirCompo(v, l); return rendre(); } appliquer(l, v); st.vers = menuDe(l) ? versQte(l) : () => `[data-offormule="${f.lignes.indexOf(l)}"]`; rendre(); });
    on('#of-offres', 'change', e => {
      const v = e.currentTarget.value;
      if (v[0] !== 'm') {
        st.compo = null;
        if (v) {
          ouvrirCompo(v);
          // Tied to one product: nothing to choose, it goes in.
          const E = v[0] === 'c' ? [] : composition().etapes;
          if (E.length && E[0].choix.length === 1) { st.compo.choix[0] = E[0].choix[0].id; const K = composition(); if (K.etapes.every(x => x.choix.length === 1)) { ajouterCompo(); } else { st.vers = '#of-c-1'; } }
        }
        return rendre();
      }
      const l = ligneDe(st.formules.menus.find(m => 'm' + m.id === v).produits[0].id); f.lignes.push(l); appliquer(l, v); st.compo = null; st.vers = versQte(l); rendre();
    });
    on('[data-ofcompo]', 'change', e => { const i = +e.currentTarget.dataset.ofcompo; st.compo.choix[i] = +e.currentTarget.value || 0; st.vers = st.el.querySelector('#of-c-' + (i + 1)) ? '#of-c-' + (i + 1) : '#of-c-ok'; rendre(); });
    on('[data-ofcompox]', 'click', () => { st.compo = null; st.vers = '#of-offres'; rendre(); });
    on('[data-ofcompook]', 'click', () => { ajouterCompo(); rendre(); });
    on('[data-ofajout]', 'click', () => { f.lignes.push({ idProduit: 0, nom: '', qte: 1, pu: null, remiseValeur: null, remiseMontant: 0, remiseType: null }); rendre(); const n = st.el.querySelectorAll('[data-ofc="nom"]'); if (n.length) { n[n.length - 1].focus(); } });
    on('[data-oftype]', 'click', e => { st.cli.type = e.currentTarget.dataset.oftype; st.cli.l = null; st.vers = '#of-cli-q'; chercherClients(); rendre(); });
    const cliq = el.querySelector('#of-cli-q');
    if (cliq) { cliq.addEventListener('input', () => { st.cli.q = cliq.value; const p = cliq.selectionStart; chercherClients(); const c2 = st.el.querySelector('#of-cli-q'); if (c2 && c2 !== cliq) { c2.focus(); c2.setSelectionRange(p, p); } }); }
    on('[data-ofcli]', 'click', e => { const x = (st.cli.l || []).find(c => String(c.id) === e.currentTarget.dataset.ofcli); if (x) { f.client = { id: x.id, nom: x.nom, b2b: x.b2b, ville: x.ville, tva: x.tva, contact: x.contact }; st.vers = '#of-f-jour'; lireClient(); rendre(); } });
    on('[data-ofclix]', 'click', () => { f.client = null; st.cli.q = ''; st.cli.l = null; st.vers = '#of-cli-q'; if (st.cli.type === 'b2b') { chercherClients(); } rendre(); });
    on('[data-ofenregistrer]', 'click', e => enregistrer(e.currentTarget.dataset.ofenregistrer === 'envoi'));
  }

  /** A value typed in a line redraws the form once the pointer is up and the focus has moved: the click that ended the typing still counts. */
  let appui = false;
  document.addEventListener('pointerdown', () => { appui = true; }, true);
  ['pointerup', 'pointercancel'].forEach(t => document.addEventListener(t, () => { appui = false; }, true));
  function apresGeste() { setTimeout(() => { if (appui) { document.addEventListener('pointerup', () => setTimeout(rendre, 0), { once: true, capture: true }); } else { rendre(); } }, 0); }
  /** Drawer: Escape closes it, Tab stays in it. */
  document.addEventListener('keydown', ev => {
    const t = st.el && st.el.isConnected ? st.el.querySelector('.of-tir') : null;
    if (!t || document.querySelector('.dash-fen')) { return; }
    if (ev.key === 'Escape') { ev.preventDefault(); fermer(); return; }
    if (ev.key !== 'Tab') { return; }
    const L = [...t.querySelectorAll('button:not(:disabled),a[href],input,select,textarea')].filter(x => x.offsetParent), a = L[0], z = L[L.length - 1], ici = document.activeElement;
    if (!t.contains(ici) || (!ev.shiftKey && ici === z)) { ev.preventDefault(); a.focus(); } else if (ev.shiftKey && ici === a) { ev.preventDefault(); z.focus(); }
  });
  /** Back from the record of the client: what was completed there counts here. */
  document.addEventListener('visibilitychange', () => {
    if (document.hidden || !st.fiche || !st.el || !st.el.isConnected) { return; }
    st.fiche = false;
    if (st.mode === 'edit') { lireClient(); } else { charger(true); }
  });

  /** L'aperçu A4 prend la largeur de sa moitié, sa taille réelle au plus. */
  function echelle() {
    const c = st.el && st.el.querySelector('.of-apercu-c'), d = c && c.querySelector('.doc-a4');
    if (!d || !c.parentElement.clientWidth) { return; }
    const s = getComputedStyle(c.parentElement), k = Math.max(0.3, Math.min(1, (c.parentElement.clientWidth - parseFloat(s.paddingLeft) - parseFloat(s.paddingRight)) / 794));
    d.style.transform = 'scale(' + k + ')';
    c.style.width = Math.round(794 * k) + 'px'; c.style.height = Math.round(d.offsetHeight * k) + 'px';
  }
  window.addEventListener('resize', echelle);

  function rendre() {
    if (!st.el) { return; }
    const ou = trier();
    if (typeof st.vers === 'function') { st.vers = st.vers(); }
    // Le champ qui a la main la garde (une lecture qui arrive ne doit pas faire perdre la saisie).
    const a = document.activeElement, dans = a && st.el.contains(a) ? a : null, pos = dans && dans.selectionStart != null ? dans.selectionStart : null;
    const cle = st.vers || (dans ? dans.id ? '#' + dans.id : dans.dataset.ofl ? `[data-ofl="${ou(+dans.dataset.ofl)}"][data-ofc="${dans.dataset.ofc}"]` : null : null), vers = !!st.vers;
    const vue = st.mode === 'edit' ? 'f' : st.sel, hauts = st.vue === vue ? ['#of-corps', '#of-g', '#of-a4'].map(k => [k, (st.el.querySelector(k) || {}).scrollTop]) : [];
    st.vue = vue; st.vers = null;
    st.el.innerHTML = html();
    brancher();
    echelle(); requestAnimationFrame(echelle);
    hauts.forEach(([k, h]) => { const n = h && st.el.querySelector(k); if (n) { n.scrollTop = h; } });
    const b = cle ? st.el.querySelector(cle) : null;
    if (b) { b.focus({ preventScroll: !vers }); if (!vers && pos != null && b.setSelectionRange) { try { b.setSelectionRange(pos, pos); } catch (e) { /* champ sans curseur */ } } }
  }

  window.DashOffres = {
    /** L'élément du module pour ce magasin, gardé d'un rendu du dashboard à l'autre. */
    racine(shop, o) {
      o = o || {};
      if (o.apiBase) { st.api = o.apiBase; }
      // Le nom du magasin arrive avec la liste des magasins : l'aperçu (l'émetteur) se redessine quand il change.
      if (o.logo) { st.logo = o.logo; }
      st.logoShop = o.logoShop || null;
      if (o.nomShop && o.nomShop !== st.nomShop) { st.nomShop = o.nomShop; if (st.el && st.mode !== 'edit') { setTimeout(rendre, 0); } }
      if (o.onCompte) { st.onCompte = o.onCompte; }
      if (o.aller) { st.aller = o.aller; }
      if (!st.el || String(st.shop) !== String(shop)) {
        st.shop = String(shop); st.el = document.createElement('div'); st.el.className = 'of-racine';
        Object.assign(st, { liste: null, n: null, sel: null, onglet: 'cours', q: '', hors: new Set(), lot: null, mode: null, form: null, msg: null, produits: null, prodErr: null, vendeur: null, employes: null, empErr: null, formules: null, compo: null });
        charger(false);
      }
      return st.el;
    },
    relire() { if (st.el) { charger(true); } },
    /** Une offre pré-remplie : {nom, description, jour, retrait, client, clientQ, lignes}. */
    nouvelle(p) {
      if (!st.el || !p) { return; }
      const f = brouillon(null);
      Object.assign(f, { nom: p.nom || '', description: p.description || '', jour: p.jour || '', retrait: p.retrait !== false, client: p.client || null,
        lignes: (p.lignes || []).map(l => ({ idProduit: l.idProduit, nom: l.nom, qte: l.qte, pu: l.pu, remiseValeur: null, remiseMontant: 0, remiseType: null })) });
      st.sel = null; editer(f);
      if (!p.client && p.clientQ) { st.cli.q = p.clientQ; chercherClients(); }
    },
    /** Ouvre une offre (citée dans un e-mail) : son tiroir. */
    voir(id) {
      if (!st.el) { return; }
      st.form = null; ouvrir(+id);
      if (st.liste && !st.liste.some(o => o.id === +id)) { st.msg = { ok: false, texte: 'L’offre n° ' + id + ' n’est pas une offre de ce magasin dans TF Buddy.' }; }
      rendre();
    },
  };
})();
