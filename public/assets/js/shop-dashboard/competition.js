/* Vendre › Concurrence: one line per product that has a competitor price, the open product beside it (its own page on a phone).
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/dashboard.js, rendConcurrence); the comparison is
   made by the server (competition.php), which also prints it. Loaded after competitors.js, whose drawer corrects a price. */
(function () {
  'use strict';
  const esc = window.DashTfb.esc;
  const nf = (v, d) => Number(v).toLocaleString('fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d });
  const eur = v => v == null ? '–' : nf(v, 2) + ' €';
  const norme = s => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
  const VIDES = new Set(['avec', 'sans', 'pour', 'aux', 'des', 'les', 'une', 'piece', 'pieces', 'ind', 'mini', 'grand', 'petit', 'nature', 'sucre']);
  /** The word that names a product, to find the prices nobody linked to it. */
  const motCle = nom => norme(nom).split(' ').find(m => m.length >= 4 && !VIDES.has(m)) || '';
  const GROUPES = [['tous', 'Tous'], ['sandwiches', 'Sandwiches'], ['salades', 'Salades'], ['plats', 'Plats'], ['boulangerie', 'Boulangerie'], ['patisserie', 'Pâtisserie'], ['autres', 'Autres']];
  const TYPES = [['bakery', 'Boulangerie'], ['confectionery', 'Pâtisserie, confiserie'], ['market', 'Supermarché'], ['other', 'Autre']];
  const UNITES = [['piece', 'pièce'], ['g', 'g'], ['kg', 'kg'], ['cm', 'cm (Ø)']];
  const pct = v => { if (v == null) { return '–'; } const r = Math.sign(v) * Math.round(Math.abs(v)); return (r > 0 ? '+ ' : r < 0 ? '− ' : '') + Math.abs(r) + ' %'; };
  /** More than 5 % above the middle: gold, to look at; more than 5 % below: green. */
  const ton = v => v == null ? '' : v > 5 ? 'wa' : v < -5 ? 'ok' : '';
  const vu = d => d ? d.slice(5, 7) + '/' + d.slice(2, 4) : '–';
  const FORM = { cid: '', cnom: '', ccp: '', ctype: 'bakery', nom: '', prix: '', promo: '', taille: '', unite: 'piece', qualite: '', notes: '' };

  let S = null, api = null, el = null;

  function racine(shop, o) {
    const q = new URLSearchParams(window.location.search), g = q.get('rayon');
    S = { shop, api: o.apiBase, tel: !!o.mobile, moi: o.nomShop || 'Nous', D: null, err: null, enCours: false, photos: {}, demandees: new Set(), vues: {}, depot: false, cible: null, envoiPhoto: false, voir: null, groupe: GROUPES.some(x => x[0] === g) ? g : 'tous',
      p: +q.get('produit') || null, q: '', msg: null, form: null, proches: false, face: 'tous', envoi: false, haut: 0 };
    api = window.DashTfb.client(S, { okFaux: true });
    el = document.createElement('div'); el.className = 'bmc-page';
    el.addEventListener('click', clic); el.addEventListener('keydown', touche); el.addEventListener('input', saisie);
    el.addEventListener('focusout', ev => { if (ev.target.id === 'bmc-q' && !(ev.relatedTarget && ev.relatedTarget.closest('.bmc-res'))) { resultats(''); } });
    el.addEventListener('submit', ev => { ev.preventDefault(); poser(); });
    el.addEventListener('change', ev => { if (ev.target.id === 'bmc-file') { const f = ev.target.files[0]; ev.target.value = ''; if (f) { envoyerPhoto(f); } } });
    // A photo that does not come leaves the plain square, not a broken picture.
    el.addEventListener('error', ev => { if (ev.target.tagName === 'IMG') { const s = document.createElement('i'); ev.target.replaceWith(s); } }, true);
    window.addEventListener('popstate', () => { if (S.tel) { S.p = +new URLSearchParams(window.location.search).get('produit') || null; S.form = null; rendre(); if (!S.p) { window.scrollTo(0, S.haut); } } });
    lireVues(); lire(); return el;
  }

  function lire() {
    S.enCours = true; S.err = null; rendre();
    return api.get('/dashboard/concurrents/comparatif').then(r => { S.D = r; }).catch(e => { S.err = e.message; }).finally(() => { S.enCours = false; rendre(); lirePhotos(); });
  }
  /** Our photos come after the figures, 24 at a time: each one is a recipe TF Buddy has to open. */
  function lirePhotos() {
    if (!S.D) { return; }
    const ids = S.D.comparatif.map(x => x.id).concat(S.p || []).filter(i => !S.demandees.has(i)).slice(0, 24);
    if (!ids.length) { return; }
    ids.forEach(i => S.demandees.add(i));
    api.get('/dashboard/concurrents/photos', { produits: ids.join(',') }).then(r => {
      Object.assign(S.photos, r.photos);
      // In place: a price being typed or a search under way is not redrawn.
      el.querySelectorAll('i[data-photo]').forEach(i => { const u = S.photos[i.dataset.photo]; if (u) { i.outerHTML = image(u, i.dataset.nom || ''); } });
    }).then(lirePhotos, () => {});
  }
  /** The photos of the competitors' products, kept by the Panel: the address of each, by product and competitor. */
  function garderVues(r) {
    S.depot = !!r.depot; S.vues = {};
    r.photos.forEach(p => { S.vues[p.produit + '-' + p.concurrent] = `${S.api}/dashboard/concurrents/photo?produit=${p.produit}&concurrent=${p.concurrent}&v=${p.v}`; });
  }
  function lireVues() { return api.get('/dashboard/concurrents/photos-vues').then(r => { garderVues(r); if (S.D && !S.form) { rendre(); } }, () => {}); }
  const image = (u, alt) => `<img src="${esc(u)}" alt="${esc(alt)}" loading="lazy" referrerpolicy="no-referrer">`;
  const photo = (id, nom) => S.photos[id] ? image(S.photos[id], nom || '') : `<i data-photo="${+id}"${nom ? ` data-nom="${esc(nom)}"` : ''}></i>`;

  /** The products of the shelf, kept together by category; the categories and the products from the best seller down. */
  function duGroupe() {
    const L = S.groupe === 'tous' ? S.D.comparatif : S.D.comparatif.filter(x => x.groupe === S.groupe), C = new Map();
    L.forEach(x => { const c = x.cat || 'Sans catégorie'; C.has(c) ? C.get(c).push(x) : C.set(c, [x]); });
    return [...C.values()].flat();
  }
  /** The open product: the one chosen; on a computer, otherwise the first of the list. One without any price opens too. */
  function choisi() {
    if (S.p) {
      const x = S.D.comparatif.find(l => l.id === S.p); if (x) { return x; }
      const p = S.D.produits.find(l => l.id === S.p);
      return p ? { id: p.id, nom: p.nom, prix: p.prixTtc, poids: '', milieu: null, ecart: null, rang: null, sur: null, prixVus: [] } : null;
    }
    return S.tel ? null : duGroupe()[0] || null;
  }

  /** From the cheapest to the dearest: a dot per competitor, our price as a bar. */
  function position(x) {
    const v = x.prixVus.filter(l => l.compte).map(l => l.prix), W = 112;
    if (!v.length) { return ''; }
    const a = Math.min(...v, x.prix), b = Math.max(...v, x.prix), X = q => (b > a ? 5 + (q - a) / (b - a) * (W - 10) : W / 2).toFixed(1);
    return `<svg class="bmc-pos" width="${W}" height="14" viewBox="0 0 ${W} 14" aria-hidden="true"><rect class="r" x="5" y="5.5" width="${W - 10}" height="3" rx="1.5"/>${v.map(q => `<circle cx="${X(q)}" cy="7" r="2.6"/>`).join('')}<rect class="n" x="${(X(x.prix) - 1.5).toFixed(1)}" y="1" width="3" height="12"/></svg>`;
  }
  function table(L, x) {
    const t = S.tel;
    return `<div class="bmc-c bmc-l"><table><thead><tr><th colspan="2">Catégorie / Produit</th><th class="n">Nous</th>${t ? '' : '<th class="n">Milieu</th>'}<th class="n">Écart</th><th class="n">Rang</th>${t ? '' : '<th class="pos">Position</th><th class="n">Min.</th><th class="chez">Chez</th>'}</tr></thead><tbody>${L.map((l, i) => {
      // The category is written once, above its products.
      const c = l.cat || 'Sans catégorie', neuf = !i || (L[i - 1].cat || 'Sans catégorie') !== c;
      return (neuf ? `<tr class="bmc-cat"><td colspan="9">${esc(c)}</td></tr>` : '') + `<tr data-p="${l.id}"${x && x.id === l.id ? ' class="on"' : ''}><td class="i">${photo(l.id)}</td><td class="nom" title="${esc(l.nom)}"><button type="button" class="bmc-nom"${x && x.id === l.id ? ' aria-current="true"' : ''}>${esc(l.nom)}</button></td><td class="n">${eur(l.prix)}</td>${t ? '' : `<td class="n">${eur(l.milieu)}</td>`}<td class="n ${ton(l.ecart)}">${pct(l.ecart)}</td><td class="n">${l.rang == null ? '–' : `${l.rang}<small> / ${l.sur}</small>`}</td>${t ? '' : `<td class="pos">${position(l)}</td><td class="n">${eur(l.min)}</td><td class="mu chez" title="${esc(l.chez)}">${esc(l.chez || '–')}</td>`}</tr>`; }).join('')
      || `<tr><td colspan="9" class="mu">Aucun prix de concurrent dans ce rayon.</td></tr>`}</tbody></table></div>`;
  }
  /** The competitor's product on the line of its price: the photo, or « + » to add one. */
  function vue(x, l) {
    if (l.nous) { return S.photos[x.id] ? image(S.photos[x.id], '') : `<i data-photo="${+x.id}"></i>`; }
    const u = S.vues[x.id + '-' + l.concurrentId];
    if (u) { return `<button type="button" class="bmc-v" data-voir="${+l.concurrentId}" aria-label="Voir la photo de ${esc(l.nom)}">${image(u, '')}</button>`; }
    return S.depot ? `<button type="button" class="bmc-v plus" data-ajout="${+l.concurrentId}" aria-label="Ajouter la photo de ${esc(l.nom)}" title="Ajouter une photo"${S.envoiPhoto ? ' disabled' : ''}>${S.envoiPhoto && S.cible === x.id + '-' + l.concurrentId ? '…' : '+'}</button>` : '<i></i>';
  }
  /** The two products side by side, in large. */
  function agrandir(x) {
    const l = x && x.prixVus.find(v => v.concurrentId === S.voir), u = l && S.vues[x.id + '-' + S.voir];
    if (!u) { return ''; }
    const fig = (src, nom, p, poids) => `<figure>${src ? image(src, nom) : '<i></i>'}<figcaption>${esc(nom)}<b>${eur(p)}</b><small>${esc(poids || '')}</small></figcaption></figure>`;
    return `<dialog class="bmc-g2" aria-label="${esc(x.nom)}"><div class="bmc-t"><h2>${esc(x.nom)}</h2><button type="button" class="btn btn--ghost btn--sm" data-act="fermervue">Fermer</button></div>
      <div class="bmc-duo">${fig(S.photos[x.id], S.moi, x.prix, x.poids)}${fig(u, l.nom, l.prix, l.poids)}</div>
      ${S.depot ? `<div class="bmc-a"><button type="button" class="btn btn--sm" data-ajout="${+S.voir}">Remplacer</button><button type="button" class="linklike" data-act="retirer">Retirer la photo</button></div>` : ''}</dialog>`;
  }
  /** A price seen: touching it opens its correction. */
  const prix = (l, v, quoi) => `<button type="button" class="bmc-prix" data-corr="${+l.observation}:${+l.id}" aria-label="Corriger le prix ${esc(quoi)}, ${eur(v)}">${eur(v)}</button>`;
  function voisins(x) {
    const mot = motCle(x.nom), dedans = new Set(x.prixVus.map(l => l.id));
    return mot ? S.D.releves.filter(r => !dedans.has(r.id) && r.monProduit !== x.id && norme(r.produit).includes(mot)).sort((a, b) => a.prix - b.prix) : [];
  }
  function detail(x) {
    const L = x.prixVus.concat(x.prix == null ? [] : [{ nous: 1, nom: S.moi, prix: x.prix, poids: x.poids }]).sort((a, b) => a.prix - b.prix || (a.nous ? -1 : 1));
    const V = voisins(x), hors = l => l.vieux ? ' · plus de 3 ans, pas compté' : l.compte ? '' : ' · pas compté';
    return `<section class="bmc-c bmc-d" aria-label="${esc(x.nom)}"><div class="bmc-t"><span class="bmc-ph">${photo(x.id, x.nom)}</span><h2>${esc(x.nom)}</h2></div>
      <div class="bmc-r"><div><b>${eur(x.prix)}</b>notre prix</div><div><b>${eur(x.milieu)}</b>prix du milieu</div><div><b class="${ton(x.ecart)}">${pct(x.ecart)}</b>écart</div><div><b>${x.rang == null ? '–' : x.rang + ' / ' + x.sur}</b>rang</div></div>
      ${x.prixVus.length ? `<table><thead><tr><th colspan="2">Enseigne</th><th class="n">Prix</th><th class="n">Vu</th></tr></thead><tbody>${L.map(l => `<tr class="${l.nous ? 'nous' : l.compte ? '' : 'hors'}"${l.nous ? '' : ` title="${esc(l.produit + (l.promo ? ' · promo' : '') + hors(l))}"`}><td class="i">${vue(x, l)}</td><td class="nom">${esc(l.nom)}${l.ville || l.poids ? `<small>${esc([l.ville, l.poids].filter(Boolean).join(' · '))}</small>` : ''}</td><td class="n">${l.nous ? eur(l.prix) : prix(l, l.prix, 'de ' + l.nom)}</td><td class="n mu">${l.nous ? '' : vu(l.vuLe)}</td></tr>`).join('')}</tbody></table>`
        : '<p class="mu">Aucun prix de concurrent pour ce produit.</p>'}
      <div class="bmc-a"><button type="button" class="btn btn--sm" data-act="form">+ Relevé</button>${V.length ? `<button type="button" class="linklike" data-act="proches" aria-expanded="${S.proches}">${V.length} prix proche${V.length > 1 ? 's' : ''}</button>` : ''}</div>
      ${S.proches && V.length ? `<table><tbody>${V.map(r => `<tr><td class="nom" title="${esc(r.produit)}">${esc(r.produit)} <small>${esc(r.concurrent)}</small></td><td class="n">${prix(r, r.promo > 0 ? r.promo : r.prix, 'de ' + r.produit)}</td></tr>`).join('')}</tbody></table>` : ''}</section>`;
  }
  /** Our gap with each competitor, in %, over the products of the shelf both sell; under three products it says little: last, in grey. */
  function enseignes() {
    const M = new Map();
    duGroupe().forEach(x => x.prixVus.forEach(l => {
      if (!l.compte || !(x.prix > 0) || !(l.prix > 0)) { return; }
      const k = l.concurrentId || l.nom, e = M.get(k) || { nom: l.nom, V: [] };
      e.V.push((x.prix - l.prix) / l.prix * 100); M.set(k, e);
    }));
    return [...M.values()].map(e => ({ nom: e.nom, n: e.V.length, e: Math.round(e.V.reduce((s, v) => s + v, 0) / e.V.length), peu: e.V.length < 3 }))
      .sort((a, b) => a.peu - b.peu || b.e - a.e || a.nom.localeCompare(b.nom, 'fr'));
  }
  /** Where our prices stand: against each competitor, or for the open product alone. Gold: we are dearer; green: cheaper (ton). */
  function face(x) {
    const p = S.face === 'produit', signe = v => (v > 0 ? '+ ' : v < 0 ? '− ' : '');
    const L = p ? (x.prix == null ? [] : x.prixVus.filter(l => l.compte).map(l => ({ nom: l.nom, e: Math.round((l.prix - x.prix) * 100) / 100, t: ton((x.prix - l.prix) / l.prix * 100) })))
      : enseignes();
    L.forEach(l => { if (!p) { l.t = l.peu ? '' : ton(l.e); } });
    const max = Math.max(...L.filter(l => !l.peu).map(l => Math.abs(l.e)), 0) || Math.max(...L.map(l => Math.abs(l.e)), 0);
    if (p && L.length) { L.push({ nom: S.moi, e: 0, nous: 1 }); L.sort((a, b) => a.e - b.e || (a.nous ? -1 : b.nous ? 1 : 0)); }
    const barre = l => `<span class="bmc-b" aria-hidden="true">${l.e ? `<i class="${l.e < 0 ? 'g ' : ''}${l.t}" style="width:${Math.max(2, Math.min(1, Math.abs(l.e) / max) * 48).toFixed(1)}%"></i>` : ''}</span>`;
    return `<section class="bmc-c bmc-d bmc-e" aria-label="La position de nos prix"><div class="seg" role="group" aria-label="Comparer">${[['tous', 'Toutes les enseignes'], ['produit', 'Ce produit']].map(o => `<button type="button" data-face="${o[0]}" aria-pressed="${S.face === o[0]}" class="${S.face === o[0] ? 'is-on' : ''}">${o[1]}</button>`).join('')}</div>
      ${L.length ? `<table><thead><tr><th>${p ? 'Leur prix face au nôtre' : 'Notre prix face à'}</th>${p ? '' : '<th class="n">Prod.</th>'}<th class="b"><span><span>− cher</span><span>+ cher</span></span></th><th class="n">Écart</th></tr></thead><tbody>${L.map(l => `<tr class="${l.nous ? 'nous' : l.peu ? 'hors' : ''}"${l.peu ? ' title="Moins de trois produits en commun"' : ''}><td class="nom" title="${esc(l.nom)}">${esc(l.nom)}</td>${p ? '' : `<td class="n mu">${l.n}</td>`}<td class="b">${barre(l)}</td><td class="n${l.t ? ' ' + l.t : ''}">${l.nous ? eur(x.prix) : p ? signe(l.e) + eur(Math.abs(l.e)) : signe(l.e) + Math.abs(l.e) + ' %'}</td></tr>`).join('')}</tbody></table>`
        : `<p class="mu">Aucun prix à comparer${p ? ' pour ce produit' : ' dans ce rayon'}.</p>`}</section>`;
  }
  function formulaire(x) {
    const F = S.form, opt = (L, v) => L.map(o => `<option value="${esc(o[0])}"${String(v) === String(o[0]) ? ' selected' : ''}>${esc(o[1])}</option>`).join('');
    const C = S.D.concurrents.slice().sort((a, b) => a.nom.localeCompare(b.nom, 'fr')).map(c => [c.id, c.nom + (c.ville ? ' · ' + c.ville : '')]);
    const champ = (k, l, a) => `<label>${l}<input class="input" name="${k}" value="${esc(F[k])}" ${a || ''}></label>`;
    return `<form class="bmc-c bmc-f" aria-label="Un prix vu chez un concurrent" novalidate><div class="bmc-g">
        <label>Concurrent<select class="input" name="cid"><option value="">Nouveau concurrent</option>${opt(C, F.cid)}</select></label>
        ${F.cid ? '' : champ('cnom', 'Son nom', 'maxlength="120"') + champ('ccp', 'Code postal', 'inputmode="numeric" maxlength="4"') + `<label>Type<select class="input" name="ctype">${opt(TYPES, F.ctype)}</select></label>`}
        ${champ('nom', 'Produit vu', 'maxlength="130"')}${champ('prix', 'Prix (€)', 'inputmode="decimal"')}${champ('promo', 'Promo (€)', 'inputmode="decimal"')}${champ('taille', 'Taille', 'inputmode="decimal"')}
        <label>Unité<select class="input" name="unite">${opt(UNITES, F.unite)}</select></label>${champ('qualite', 'Qualité (0 à 10)', 'inputmode="numeric" maxlength="2"')}${champ('notes', 'Note', 'maxlength="200"')}
      </div>${x ? `<label class="bmc-lie"><input type="checkbox" name="lier"${F.lier ? ' checked' : ''}> Comparer à ${esc(x.nom)}</label>` : ''}
      <div class="bmc-a"><button type="submit" class="btn btn--primary btn--sm"${S.envoi || S.incertain ? ' disabled' : ''}>${S.envoi ? 'Envoi…' : 'Enregistrer'}</button><button type="button" class="btn btn--ghost btn--sm" data-act="fermer"${S.envoi ? ' disabled' : ''}>Annuler</button></div></form>`;
  }

  function rendre() {
    if (!S.D) { el.innerHTML = S.err ? api.refus(S.err) : api.attente('Lecture des prix des concurrents…'); return; }
    // The field being typed in keeps the cursor through a new drawing.
    const a = document.activeElement, garde = el.contains(a) && a.name ? { n: a.name, s: a.selectionStart } : null;
    const x = choisi(), G = GROUPES.filter(g => g[0] === 'tous' || g[0] === S.groupe || S.D.comparatif.some(l => l.groupe === g[0]));
    const rayons = `<div class="seg" role="group" aria-label="Rayons">${G.map(g => `<button type="button" data-g="${g[0]}" aria-pressed="${S.groupe === g[0]}" class="${S.groupe === g[0] ? 'is-on' : ''}">${g[1]}</button>`).join('')}</div>`;
    const cherche = `<div class="bmc-q"><input class="input" id="bmc-q" type="search" placeholder="Un produit…" aria-label="Chercher un produit" autocomplete="off" value="${esc(S.q)}"><div class="bmc-res"></div></div>`;
    const tete = S.tel ? (x ? `<div class="bmc-o"><button type="button" class="btn btn--ghost btn--sm" data-act="retour">‹ ${esc(GROUPES.find(g => g[0] === S.groupe)[1])}</button></div>` : `<div class="bmc-o">${cherche}</div><div class="bmc-m">${rayons}</div>`)
      : `<div class="bmc-o">${rayons}${cherche}<span class="sp"></span><button type="button" class="btn btn--sm" data-act="gerer">Concurrents</button><button type="button" class="btn btn--sm" data-act="pdf">PDF A4</button><button type="button" class="btn btn--sm" data-act="form">+ Relevé</button></div>`;
    const dit = S.msg || (S.err ? { ko: 1, t: S.err } : S.D.nonLus ? { ko: 1, t: `${S.D.nonLus} relevé${S.D.nonLus > 1 ? 's' : ''} pas lu${S.D.nonLus > 1 ? 's' : ''} dans TF Buddy : la comparaison est incomplète.`, relire: 1 } : null);
    el.innerHTML = tete + (dit ? `<p class="bmc-msg${dit.ko ? ' ko' : ''}" role="status">${esc(dit.t)}${dit.relire ? ' <button type="button" class="linklike" data-act="relire">Relire</button>' : ''}</p>` : '')
      + (S.form ? formulaire(x) : '') + `<div class="bmc${S.tel ? ' tel' : ''}"${S.enCours ? ' aria-busy="true"' : ''}>${S.tel && x ? '' : table(duGroupe(), x)}${x ? `<div class="bmc-s">${detail(x)}${face(x)}</div>` : ''}</div><input type="file" id="bmc-file" accept="image/*" hidden>${agrandir(x)}`;
    const d = el.querySelector('.bmc-g2'); if (d) { d.addEventListener('close', () => { S.voir = null; d.remove(); }); d.showModal(); }
    if (garde) { const n = el.querySelector(`[name="${garde.n}"]`); if (n) { n.focus(); if (garde.s != null && n.setSelectionRange) { n.setSelectionRange(garde.s, garde.s); } } }
  }
  function resultats(q) {
    const box = el.querySelector('.bmc-res'), n = norme(q); if (!box) { return; }
    if (n.length < 2) { box.innerHTML = ''; return; }
    const L = S.D.produits.filter(p => norme(p.nom + ' ' + p.cat).includes(n)).slice(0, 10);
    box.innerHTML = L.map(p => `<button type="button" data-trouve="${p.id}"><span>${esc(p.nom)}</span><small>${esc(p.cat)} · ${p.prixTtc == null ? 'sans prix' : eur(p.prixTtc)}</small></button>`).join('') || '<p class="mu">Aucun produit trouvé.</p>';
  }

  function adresse(nouvelle) {
    const u = new URL(window.location.href);
    S.groupe === 'tous' ? u.searchParams.delete('rayon') : u.searchParams.set('rayon', S.groupe);
    S.p ? u.searchParams.set('produit', S.p) : u.searchParams.delete('produit');
    window.history[nouvelle ? 'pushState' : 'replaceState'](nouvelle ? { bmc: 1 } : window.history.state, '', u);
  }
  function ouvrir(id, trouve) {
    const versFiche = S.tel && !S.p;
    if (trouve) { S.groupe = 'tous'; }
    if (versFiche) { S.haut = window.scrollY; }
    S.p = id; S.q = ''; S.msg = null; S.form = null; S.proches = false;
    adresse(versFiche); rendre(); lirePhotos();
    if (S.tel) { window.scrollTo(0, 0); } else { const b = el.querySelector(`tr[data-p="${id}"] .bmc-nom`); if (b) { b.focus({ preventScroll: !trouve }); } }
  }
  function ouvrirForm() {
    const x = choisi();
    S.form = Object.assign({}, FORM, { nom: x ? x.nom : '', lier: !!x }); S.msg = null; S.incertain = false; rendre();
    const f = el.querySelector('.bmc-f'); f.scrollIntoView({ block: 'nearest' }); f.querySelector('select').focus({ preventScroll: true });
  }
  function poser() {
    const F = S.form, x = choisi(); if (!F || S.envoi || S.incertain) { return; }
    const corps = { produit: F.lier && x ? x.id : null, nom: F.nom, prix: F.prix, promo: F.promo, taille: F.taille, unite: F.unite, qualite: F.qualite, notes: F.notes };
    if (F.cid) { corps.concurrent = +F.cid; } else { corps.nouveau = { nom: F.cnom, type: F.ctype, cp: F.ccp }; }
    S.envoi = true; S.msg = null; rendre();
    api.post('/dashboard/concurrents/prix-vu', corps).then(() => { S.form = null; S.msg = { t: 'Prix enregistré.' }; return lire(); })
      // No answer: the price may be there. Nothing is sent again before the page is read again.
      .catch(e => { S.incertain = !e.corps || !!e.corps.incertain; S.msg = { ko: 1, t: e.corps ? e.message : 'Pas de réponse : le prix est peut-être enregistré. Relisez avant de recommencer.', relire: S.incertain }; })
      .finally(() => { S.envoi = false; rendre(); });
  }

  /** 1200 px at most, in JPEG: the place and the camera written in the file do not leave the phone. */
  function reduire(f) {
    return new Promise((ok, ko) => {
      const u = URL.createObjectURL(f), im = new Image();
      im.onerror = () => { URL.revokeObjectURL(u); ko(new Error('Cette photo ne se lit pas.')); };
      im.onload = () => {
        const r = Math.min(1, 1200 / Math.max(im.width, im.height)), c = document.createElement('canvas'), g = c.getContext('2d');
        c.width = Math.max(1, Math.round(im.width * r)); c.height = Math.max(1, Math.round(im.height * r));
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(im, 0, 0, c.width, c.height);
        URL.revokeObjectURL(u); ok(c.toDataURL('image/jpeg', .82));
      };
      im.src = u;
    });
  }
  function envoyerPhoto(f) {
    if (!S.cible || S.envoiPhoto) { return; }
    const [p, c] = S.cible.split('-').map(Number); S.voir = null; S.msg = null; S.envoiPhoto = true; rendre();
    reduire(f).then(data => api.post('/dashboard/concurrents/photo', { produit: p, concurrent: c, data })).then(garderVues)
      .catch(e => { S.msg = { ko: 1, t: e.message }; }).finally(() => { S.cible = null; S.envoiPhoto = false; rendre(); });
  }
  function retirerPhoto() {
    const x = choisi(), c = S.voir, l = x.prixVus.find(v => v.concurrentId === c); S.voir = null; rendre();
    window.DashTfb.confirmer({ titre: 'Retirer la photo ?', texte: `${x.nom}, ${l.nom}`, ok: 'Retirer', danger: true }).then(oui => oui && api.post('/dashboard/concurrents/photo-retirer', { produit: x.id, concurrent: c }).then(r => { garderVues(r); S.msg = null; }))
      .catch(e => { S.msg = { ko: 1, t: e.message }; }).finally(rendre);
  }

  function clic(ev) {
    if (ev.target.matches('.bmc-g2')) { ev.target.close(); return; }
    const b = ev.target.closest('button'), t = ev.target.closest('tr[data-p]');
    if (b && b.dataset.g) { S.groupe = b.dataset.g; S.p = null; S.msg = null; S.form = null; S.proches = false; adresse(); rendre(); el.querySelector(`[data-g="${S.groupe}"]`).focus(); return; }
    if (b && b.dataset.face) { S.face = b.dataset.face; rendre(); el.querySelector(`[data-face="${S.face}"]`).focus({ preventScroll: true }); return; }
    if (b && b.dataset.trouve) { ouvrir(+b.dataset.trouve, true); return; }
    if (b && b.dataset.corr) { const [o, i] = b.dataset.corr.split(':').map(Number); window.DashConcurrents.ouvrir({ shop: S.shop, api: S.api, observation: o, element: i, apres: lire }); return; }
    if (b && b.dataset.voir) { S.voir = +b.dataset.voir; rendre(); return; }
    if (b && b.dataset.ajout) { S.cible = choisi().id + '-' + b.dataset.ajout; el.querySelector('#bmc-file').click(); return; }
    if (t) { ouvrir(+t.dataset.p); return; }
    switch (b && b.dataset.act) {
      case 'relire': S.msg = null; S.incertain = false; S.form = null; lire(); break;
      case 'retour': if (window.history.state && window.history.state.bmc) { window.history.back(); } else { S.p = null; S.form = null; S.msg = null; adresse(); rendre(); window.scrollTo(0, S.haut); } break;
      case 'proches': S.proches = !S.proches; rendre(); el.querySelector('[data-act="proches"]').focus(); break;
      case 'form': ouvrirForm(); break;
      case 'fermervue': el.querySelector('.bmc-g2').close(); break;
      case 'retirer': retirerPhoto(); break;
      case 'fermer': S.form = null; S.msg = null; rendre(); break;
      case 'gerer': window.DashConcurrents.ouvrir({ shop: S.shop, api: S.api, apres: lire }); break;
      case 'pdf': S.msg = null; window.DashDoc.ouvrir({ url: S.api + '/dashboard/concurrents/document' + (S.groupe === 'tous' ? '' : '?groupe=' + S.groupe), titre: 'Nos prix face aux concurrents',
        err: m => { S.msg = { ko: 1, t: m }; rendre(); } }); break;
    }
  }
  function touche(ev) { if (ev.key === 'Escape' && ev.target.id === 'bmc-q') { S.q = ''; ev.target.value = ''; resultats(''); } }
  function saisie(ev) {
    const n = ev.target;
    if (n.id === 'bmc-q') { S.q = n.value; resultats(n.value); return; }
    if (S.form && n.name) { S.form[n.name] = n.type === 'checkbox' ? n.checked : n.value; if (n.name === 'cid') { rendre(); } }
  }

  window.DashConcurrence = { racine };
})();
