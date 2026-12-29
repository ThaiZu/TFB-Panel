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
    S = { shop, api: o.apiBase, tel: !!o.mobile, moi: o.nomShop || 'Nous', D: null, err: null, enCours: false, photos: {}, demandees: new Set(), groupe: GROUPES.some(x => x[0] === g) ? g : 'tous',
      p: +q.get('produit') || null, q: '', msg: null, form: null, proches: false, envoi: false, haut: 0 };
    api = window.DashTfb.client(S, { okFaux: true });
    el = document.createElement('div'); el.className = 'bmc-page';
    el.addEventListener('click', clic); el.addEventListener('keydown', touche); el.addEventListener('input', saisie);
    el.addEventListener('focusout', ev => { if (ev.target.id === 'bmc-q' && !(ev.relatedTarget && ev.relatedTarget.closest('.bmc-res'))) { resultats(''); } });
    el.addEventListener('submit', ev => { ev.preventDefault(); poser(); });
    // A photo that does not come leaves the plain square, not a broken picture.
    el.addEventListener('error', ev => { if (ev.target.tagName === 'IMG') { const s = document.createElement('i'); ev.target.replaceWith(s); } }, true);
    window.addEventListener('popstate', () => { if (S.tel) { S.p = +new URLSearchParams(window.location.search).get('produit') || null; S.form = null; rendre(); if (!S.p) { window.scrollTo(0, S.haut); } } });
    lire(); return el;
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
  const image = (u, alt) => `<img src="${esc(u)}" alt="${esc(alt)}" loading="lazy" referrerpolicy="no-referrer">`;
  const photo = (id, nom) => S.photos[id] ? image(S.photos[id], nom || '') : `<i data-photo="${+id}"${nom ? ` data-nom="${esc(nom)}"` : ''}></i>`;

  const duGroupe = () => S.groupe === 'tous' ? S.D.comparatif : S.D.comparatif.filter(x => x.groupe === S.groupe);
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
    return `<div class="bmc-c bmc-l"><table><thead><tr><th colspan="2">Produit</th><th class="n">Nous</th>${t ? '' : '<th class="n">Milieu</th>'}<th class="n">Écart</th><th class="n">Rang</th>${t ? '' : '<th class="pos">Position</th><th class="n">Min.</th><th class="chez">Chez</th>'}</tr></thead><tbody>${L.map(l =>
      `<tr data-p="${l.id}"${x && x.id === l.id ? ' class="on"' : ''}><td class="i">${photo(l.id)}</td><td class="nom" title="${esc(l.nom)}"><button type="button" class="bmc-nom"${x && x.id === l.id ? ' aria-current="true"' : ''}>${esc(l.nom)}</button></td><td class="n">${eur(l.prix)}</td>${t ? '' : `<td class="n">${eur(l.milieu)}</td>`}<td class="n ${ton(l.ecart)}">${pct(l.ecart)}</td><td class="n">${l.rang == null ? '–' : `${l.rang}<small> / ${l.sur}</small>`}</td>${t ? '' : `<td class="pos">${position(l)}</td><td class="n">${eur(l.min)}</td><td class="mu chez" title="${esc(l.chez)}">${esc(l.chez || '–')}</td>`}</tr>`).join('')
      || `<tr><td colspan="9" class="mu">Aucun prix de concurrent dans ce rayon.</td></tr>`}</tbody></table></div>`;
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
      ${x.prixVus.length ? `<table><thead><tr><th>Enseigne</th><th class="n">Prix</th><th class="n">Poids</th><th class="n">Vu</th></tr></thead><tbody>${L.map(l => `<tr class="${l.nous ? 'nous' : l.compte ? '' : 'hors'}"${l.nous ? '' : ` title="${esc(l.produit + (l.promo ? ' · promo' : '') + hors(l))}"`}><td class="nom">${esc(l.nom)}${l.ville ? ` <small>${esc(l.ville)}</small>` : ''}</td><td class="n">${l.nous ? eur(l.prix) : prix(l, l.prix, 'de ' + l.nom)}</td><td class="n">${l.poids ? esc(l.poids) : '<span class="mu">–</span>'}</td><td class="n mu">${l.nous ? '' : vu(l.vuLe)}</td></tr>`).join('')}</tbody></table>`
        : '<p class="mu">Aucun prix de concurrent pour ce produit.</p>'}
      <div class="bmc-a"><button type="button" class="btn btn--sm" data-act="form">+ Relevé</button>${V.length ? `<button type="button" class="linklike" data-act="proches" aria-expanded="${S.proches}">${V.length} prix proche${V.length > 1 ? 's' : ''}</button>` : ''}</div>
      ${S.proches && V.length ? `<table><tbody>${V.map(r => `<tr><td class="nom" title="${esc(r.produit)}">${esc(r.produit)} <small>${esc(r.concurrent)}</small></td><td class="n">${prix(r, r.promo > 0 ? r.promo : r.prix, 'de ' + r.produit)}</td></tr>`).join('')}</tbody></table>` : ''}</section>`;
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
      + (S.form ? formulaire(x) : '') + `<div class="bmc${S.tel ? ' tel' : ''}"${S.enCours ? ' aria-busy="true"' : ''}>${S.tel ? (x ? detail(x) : table(duGroupe(), null)) : table(duGroupe(), x) + (x ? detail(x) : '')}</div>`;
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

  function clic(ev) {
    const b = ev.target.closest('button'), t = ev.target.closest('tr[data-p]');
    if (b && b.dataset.g) { S.groupe = b.dataset.g; S.p = null; S.msg = null; S.form = null; S.proches = false; adresse(); rendre(); el.querySelector(`[data-g="${S.groupe}"]`).focus(); return; }
    if (b && b.dataset.trouve) { ouvrir(+b.dataset.trouve, true); return; }
    if (b && b.dataset.corr) { const [o, i] = b.dataset.corr.split(':').map(Number); window.DashConcurrents.ouvrir({ shop: S.shop, api: S.api, observation: o, element: i, apres: lire }); return; }
    if (t) { ouvrir(+t.dataset.p); return; }
    switch (b && b.dataset.act) {
      case 'relire': S.msg = null; S.incertain = false; S.form = null; lire(); break;
      case 'retour': if (window.history.state && window.history.state.bmc) { window.history.back(); } else { S.p = null; S.form = null; S.msg = null; adresse(); rendre(); window.scrollTo(0, S.haut); } break;
      case 'proches': S.proches = !S.proches; rendre(); el.querySelector('[data-act="proches"]').focus(); break;
      case 'form': ouvrirForm(); break;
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
