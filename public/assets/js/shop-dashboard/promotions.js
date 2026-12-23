/* Promotions: what the till and the webshop apply today, and the bundle assistant (the finding, the pairs, the price, the sheet).
   Read only. Ported from the shop dashboard (consultant_BO: panel/public/dashboard/bundles.js); panel.js gives it its connection. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const nf = (v, d) => new Intl.NumberFormat('fr-BE', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }).format(v || 0).replace(/[   ]/g, ' ');
  const eur = v => nf(v, 2) + ' €';
  const pct = (v, d) => nf(v, d == null ? 1 : d) + ' %';
  const sgn = (v, d) => (v >= 0 ? '+ ' : '− ') + nf(Math.abs(v), d == null ? 2 : d);
  const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  const C = { x: '#A82E40', y: '#1B6FA8', autre: '#cfc8bd', grille: '#ece6dc', axe: '#9a948b', encre: '#2b2724' };
  const PHASES = ['Le constat', 'Les couples', 'Le prix', 'La fiche'];
  const PRISES = [[0.05, '1 client sur 20'], [0.1, '1 client sur 10'], [0.2, '1 client sur 5']];

  const st = { shop: null, api: '', el: null, d: null, err: null, promos: null, errP: null, phase: 1, sel: 0, prix: null, nom: '', duree: '1m', canal: 'tous', prise: 0.1 };

  /* Reading */
  function lire(chemin) {
    return window.DashTfb.fetch(st.api + chemin, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json().catch(() => null).then(j => { if (!r.ok || !j) { throw new Error((j && j.error) || 'erreur ' + r.status); } return j; }));
  }
  /** The months of tickets come a part at a time: asked again while the number of missing days falls. */
  function chargerBundles(avant) {
    st.err = null; st.lecture = true;
    lire('/dashboard/promotions/bundles').then(d => {
      const garde = st.d && st.d.couples && st.phase > 1; st.d = d;
      if (!garde) { choisir(0); }
      if (d.aLire && (avant == null || d.aLire < avant)) { rendre(); return chargerBundles(d.aLire); }
      st.lecture = false; rendre(); return null;
    }).catch(e => { st.err = e.message; st.lecture = false; rendre(); });
  }
  function chargerPromos() {
    st.errP = null;
    lire('/dashboard/promotions').then(d => { st.promos = d; }).catch(e => { st.errP = e.message; }).then(rendre);
  }

  /* The figures */
  const prod = id => (st.d.produits || []).find(p => p.id === id) || null;
  const couples = () => (st.d && st.d.couples) || [];
  const couple = () => couples()[st.sel] || null;
  function choisir(i) {
    st.sel = Math.max(0, Math.min(i, couples().length - 1));
    const c = couple();
    st.prix = c ? c.prix : null;
    st.nom = c ? nomPropose(c) : '';
  }
  function nomPropose(c) {
    const m = { 'le matin': 'Duo du matin', 'le midi': 'Duo du midi', 'l’après-midi': 'Duo du goûter' }[c.moment];
    return m || (c.xNom + ' + ' + c.yNom).slice(0, 80);
  }
  /** A pair at a price, computed as the server does. */
  function chiffrer(X, Y, prix) {
    const sep = X.ttc + Y.ttc, htB = prix * (X.ht + Y.ht) / sep, mB = htB - X.cout - Y.cout, gain = mB - X.me;
    const n = Math.round(st.prise * X.q * 30 / st.d.periode.jours);
    return { separes: sep, prix, remise: sep - prix, remisePct: 100 * (sep - prix) / sep, htB, margeBundle: mB, margeBundlePct: 100 * mB / htB, gainTicket: gain,
      bundlesMois: n, gainMois: st.prise * X.q * 30 / st.d.periode.jours * gain, coef: htB / (X.cout + Y.cout), margeSep: X.me + Y.me };
  }
  const zone = r => r >= 7.95 && r <= 12.55 ? 'bon' : (r > (st.d.regles.remiseTrop || 15) ? 'trop' : '');
  /** From next Monday, for the chosen duration. */
  function dates(duree) {
    const a = new Date(); a.setHours(12, 0, 0, 0);
    const du = new Date(a); du.setDate(a.getDate() + ((8 - a.getDay()) % 7 || 7));
    const au = new Date(du);
    if (duree === '2s') { au.setDate(du.getDate() + 13); } else { au.setMonth(du.getMonth() + (duree === '2m' ? 2 : 1)); au.setDate(au.getDate() - 1); }
    return [du, au];
  }
  const jour = (d, an) => JOURS[d.getDay()] + ' ' + d.getDate() + ' ' + MOIS[d.getMonth()] + (an ? ' ' + d.getFullYear() : '');
  const jm = d => String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0');
  const jmS = s => s ? String(s).slice(8, 10) + '/' + String(s).slice(5, 7) : '';

  /* The charts */
  const halo = (x, y, t, a, c, fw) => `<text x="${x.toFixed(1)}" y="${y.toFixed(1)}" font-size="11.5" font-weight="${fw || 400}" text-anchor="${a || 'middle'}" fill="${c || C.encre}" stroke="#fff" stroke-width="4" stroke-linejoin="round" paint-order="stroke">${esc(t)}</text>`;
  /** Each product: its margin (vertical) and the pieces sold (horizontal, log scale). */
  function nuage(w) {
    const P = st.d.produits || [], base = st.d.base.base, h = 380, g = 52, dr = 14, hh = 16, b = 42, W = w - g - dr, H = h - hh - b;
    const qmax = Math.max(1000, ...P.map(p => p.q)), lmax = Math.log10(qmax * 1.4);
    const lx = q => g + W * Math.log10(Math.max(1, q)) / lmax, ly = m => hh + H * (1 - Math.max(0, Math.min(100, m)) / 100);
    const cs = couples(), xs = new Set(cs.map(c => c.x)), ys = new Set(cs.map(c => c.y)), sel = couple();
    let s = `<rect x="${lx(qmax / 8).toFixed(1)}" y="${ly(base).toFixed(1)}" width="${(g + W - lx(qmax / 8)).toFixed(1)}" height="${Math.max(0, ly(5) - ly(base)).toFixed(1)}" fill="${C.x}" fill-opacity=".06" rx="6"/>`
      + `<rect x="${g}" y="${ly(100).toFixed(1)}" width="${W}" height="${(ly(st.d.regles.margeHaute) - ly(100)).toFixed(1)}" fill="${C.y}" fill-opacity=".06" rx="6"/>`;
    for (let m = 0; m <= 100; m += 20) { s += `<line x1="${g}" x2="${g + W}" y1="${ly(m).toFixed(1)}" y2="${ly(m).toFixed(1)}" stroke="${C.grille}"/><text x="${g - 8}" y="${(ly(m) + 4).toFixed(1)}" font-size="11" text-anchor="end" fill="${C.axe}">${m} %</text>`; }
    for (const q of [1, 10, 100, 1000, 10000]) { if (q <= qmax * 1.4) { s += `<line x1="${lx(q).toFixed(1)}" x2="${lx(q).toFixed(1)}" y1="${hh}" y2="${hh + H}" stroke="${C.grille}"/><text x="${lx(q).toFixed(1)}" y="${hh + H + 16}" font-size="11" text-anchor="middle" fill="${C.axe}">${nf(q)}</text>`; } }
    s += `<text x="${g + W}" y="${hh + H + 34}" font-size="11" text-anchor="end" fill="#7a736a">pièces vendues en ${st.d.periode.jours} jours (échelle log) →</text>`;
    const tri = P.slice().sort((a, b2) => (xs.has(a.id) || ys.has(a.id) ? 1 : 0) - (xs.has(b2.id) || ys.has(b2.id) ? 1 : 0));
    tri.forEach(p => {
      const c = xs.has(p.id) ? C.x : (ys.has(p.id) ? C.y : C.autre), gros = c !== C.autre;
      s += `<circle cx="${lx(p.q).toFixed(1)}" cy="${ly(p.m).toFixed(1)}" r="${gros ? 5 : 3.2}" fill="${c}" stroke="#fff" stroke-width="${gros ? 1.5 : 1}"><title>${esc(p.nom)} : ${nf(p.q)} pièces, marge ${pct(p.m)}</title></circle>`;
    });
    s += `<line x1="${g}" x2="${g + W}" y1="${ly(base).toFixed(1)}" y2="${ly(base).toFixed(1)}" stroke="${C.encre}" stroke-width="1.5" stroke-dasharray="5 4"/>`;
    s += halo(g + 6, ly(base) - 7, 'votre marge de base : ' + pct(base), 'start');
    s += halo(g + W - 6, ly(9), 'ils font le volume, pas la marge', 'end', '#8D1D2C', 400);
    s += halo(g + W - 6, ly(97) + 4, 'grande valeur ajoutée, peu vendus', 'end', '#1B5D8C', 400);
    if (sel) {
      [[prod(sel.x), C.x], [prod(sel.y), C.y]].forEach(([p]) => {
        if (!p) { return; }
        const x = lx(p.q), droite = x < g + W * 0.7;
        s += `<circle cx="${x.toFixed(1)}" cy="${ly(p.m).toFixed(1)}" r="8" fill="none" stroke="${C.encre}" stroke-width="1.2"/>`;
        s += halo(x + (droite ? 12 : -12), ly(p.m) + 4, p.nom, droite ? 'start' : 'end');
      });
    }
    return `<svg width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" role="img" aria-label="La marge et les ventes de chaque produit" style="display:block;font-family:inherit">${s}</svg>`;
  }
  /** From −22 % to both prices added up, by 10 cents. */
  function prixPossibles(X, Y) {
    const sep = Math.round((X.ttc + Y.ttc) * 100) / 100, L = [];
    for (let p = Math.max(X.ttc + 0.1, Math.round(sep * 0.78 * 10) / 10); p <= sep + 1e-6; p = Math.round((p + 0.1) * 100) / 100) { L.push(Math.round(p * 100) / 100); }
    if (L[L.length - 1] !== sep) { L.push(sep); }
    return L.slice(-12);
  }
  function colonnes(w, X, Y) {
    const L = prixPossibles(X, Y), cols = L.map(p => chiffrer(X, Y, p));
    const h = 280, g = 48, dr = 8, hh = 24, b = 46, W = w - g - dr, H = h - hh - b, top = Math.max(...cols.map(c => c.margeBundle), X.me) * 1.14;
    const y = v => hh + H * (1 - v / top), bw = W / cols.length;
    let s = '';
    for (let v = 0; v <= top; v += top > 6 ? 2 : 1) { s += `<line x1="${g}" x2="${g + W}" y1="${y(v).toFixed(1)}" y2="${y(v).toFixed(1)}" stroke="${v === 0 ? '#d9d2c7' : C.grille}"/><text x="${g - 8}" y="${(y(v) + 4).toFixed(1)}" font-size="11" text-anchor="end" fill="${C.axe}">${v} €</text>`; }
    cols.forEach((c, i) => {
      const z = zone(c.remisePct), col = z === 'bon' ? C.x : (z === 'trop' ? '#F7E0DC' : '#d9cfc4'), on = Math.abs(c.prix - st.prix) < 0.001;
      const x0 = g + i * bw + bw * 0.18, lg = bw * 0.64, yy = y(c.margeBundle), cx = g + i * bw + bw / 2;
      s += `<g data-bdprix="${c.prix}" style="cursor:pointer"><rect x="${(g + i * bw).toFixed(1)}" y="${hh}" width="${bw.toFixed(1)}" height="${(H + b).toFixed(1)}" fill="transparent"/>`
        + `<path d="M${x0.toFixed(1)},${y(0).toFixed(1)}V${(yy + 4).toFixed(1)}Q${x0.toFixed(1)},${yy.toFixed(1)} ${(x0 + 4).toFixed(1)},${yy.toFixed(1)}H${(x0 + lg - 4).toFixed(1)}Q${(x0 + lg).toFixed(1)},${yy.toFixed(1)} ${(x0 + lg).toFixed(1)},${(yy + 4).toFixed(1)}V${y(0).toFixed(1)}Z" fill="${col}"><title>${eur(c.prix)} : marge ${eur(c.margeBundle)} (${pct(c.margeBundlePct)}), le client gagne ${eur(c.remise)}</title></path>`
        + (on ? `<rect x="${(cx - Math.min(28, bw / 2 - 1)).toFixed(1)}" y="${(y(0) + 6).toFixed(1)}" width="${Math.min(56, bw - 2).toFixed(1)}" height="21" rx="6" fill="#8D1D2C"/>` : '')
        + `<text x="${cx.toFixed(1)}" y="${(y(0) + 21).toFixed(1)}" font-size="${bw < 54 ? 11 : 12}" text-anchor="middle" fill="${on ? '#fff' : C.encre}">${eur(c.prix).replace('\u00a0€', bw < 54 ? '' : '\u00a0€')}</text>`
        + `<text x="${cx.toFixed(1)}" y="${(y(0) + 40).toFixed(1)}" font-size="11" text-anchor="middle" fill="#7a736a">${c.remise < 0.005 ? 'séparés' : '−' + pct(c.remisePct, 0)}</text></g>`;
      if (on || i === 0 || i === cols.length - 1) { s += halo(cx, yy - 7, eur(c.margeBundle)); }
    });
    s += `<line x1="${g}" x2="${g + W}" y1="${y(X.me).toFixed(1)}" y2="${y(X.me).toFixed(1)}" stroke="${C.encre}" stroke-width="1.5" stroke-dasharray="5 4"/>`;
    s += halo(g + 4, y(X.me) - 7, X.nom + ' seul : ' + eur(X.me), 'start');
    return `<svg width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" role="img" aria-label="La marge du bundle selon son prix" style="display:block;font-family:inherit">${s}</svg>`;
  }

  /* What is shown */
  function tete(titre, bulle) {
    const pas = PHASES.map((p, i) => { const n = i + 1, fait = n < st.phase, on = n === st.phase, ok = fait;
      return `<li class="${fait ? 'fait' : (on ? 'on' : '')}">${ok ? `<button type="button" data-bdphase="${n}">` : ''}<span>${fait ? '✓' : n}</span>${p}${ok ? '</button>' : ''}</li>`; }).join('');
    return `<header class="bd-h"><div><h2>${esc(titre)}</h2><p>${esc(bulle)}</p></div><ol class="bd-pas">${pas}</ol></header>`;
  }
  const pied = (boutons, mu) => `<footer class="bd-act">${boutons}<span class="esp"></span><span class="mu">${mu || ''}</span></footer>`;
  const tuile = (k, v, s, cl) => `<div class="bd-tuile${cl ? ' ' + cl : ''}"><div class="k">${esc(k)}</div><div class="v">${v}</div><div class="s">${s}</div></div>`;
  const nomCourt = n => String(n || '').replace(/ \(à emporter\)/i, '');
  const maj = n => (n ? n.charAt(0).toUpperCase() + n.slice(1) : n);

  /** The base margin first, its state in words, then where the number comes from. */
  const MARGE = m => m < 40 ? ['stop', 'faible'] : (m < 60 ? ['prize', 'à surveiller'] : ['green', 'bonne']);
  function resume(B, d) {
    const [sig, mot] = MARGE(B.base);
    return `<div class="bd-rs"><div class="bd-rs-v"><span class="v">${pct(B.base)}</span><span class="e"><i class="ac-ic ac-${sig}" aria-hidden="true"></i>marge ${mot}</span></div>
        <div class="bd-rs-q">votre marge de base<span>prix hors TVA − coût de recette, sur ${nf(B.produits)} produits chiffrés · du ${jmS(d.periode.du)} au ${jmS(d.periode.au)}, ${nf(B.pieces)} pièces vendues</span></div>
        <div class="bd-rs-l"><span>${pct(B.sousPct, 0)} des pièces vendues sous la marge de base</span><span>${pct(B.hautPct)} à ${pct(d.regles.margeHaute, 0)} de marge et plus : ce qu’il faut faire monter</span></div>
      </div>`;
  }
  function phase1() {
    const d = st.d, B = d.base, P = d.produits || [], cs = couples();
    const X = cs.map(c => prod(c.x)).filter(Boolean), Y = [...new Map(cs.map(c => [c.y, prod(c.y)])).values()].filter(Boolean);
    const liste = (L, cl) => L.map(p => `<li><i class="${cl}"></i><span class="n" title="${esc(p.nom)}">${esc(maj(nomCourt(p.nom)))}</span><span>${nf(p.q)} pcs</span><b>${pct(p.m)}</b></li>`).join('');
    const bulle = cs.length
      ? `Ce qui fait votre volume (${X.slice(0, 3).map(p => p.nom.toLowerCase()).join(', ')}) est sous votre marge de base ; ce qui rapporte le plus (${Y.slice(0, 3).map(p => nomCourt(p.nom).toLowerCase()).join(', ')}) se vend peu. Couplons-les : le produit qui attire fait vendre celui qui rapporte.`
      : `Je ne trouve pas encore de couple qui fasse monter votre marge de base : il faut des produits à ${pct(d.regles.margeHaute, 0)} de marge et plus, avec leur coût de recette.`;
    return tete('Votre marge de base, et ce qui la tire vers le bas', bulle) + resume(B, d)
      + `<div class="bd-c1"><div><p class="bd-t">Chaque produit : sa marge et ses ventes</p><div class="bd-graphe" data-bdgraphe="nuage"></div>
        <p class="bd-leg"><span><i style="background:${C.x}"></i>le produit qui attire, à coupler</span><span><i style="background:${C.y}"></i>le produit à grande valeur ajoutée</span><span><i style="background:${C.autre}"></i>les autres produits</span><span><i class="tir"></i>la marge de base</span></p></div>
        <div class="bd-listes"><p class="bd-t">Ils font le volume, pas la marge</p><ul class="bd-l">${liste(X, 'r') || '<li class="mu">—</li>'}</ul>
          <p class="bd-t" style="margin-top:16px">Grande valeur ajoutée, peu vendus</p><ul class="bd-l">${liste(Y, 'b') || '<li class="mu">—</li>'}</ul></div></div>
      ${pied(cs.length ? '<button type="button" class="bd-btn go" data-bdphase="2">Voir les couples qui montent la marge ›</button>' : '', 'Les chiffres de ' + esc(d.magasin))}`;
  }
  function phase2() {
    const cs = couples(), d = st.d;
    const lignes = cs.map((c, i) => {
      const X = prod(c.x), Y = prod(c.y), k = chiffrer(X, Y, c.prix);
      return `<tr class="${i === st.sel ? 'on' : ''}" data-bdsel="${i}"><td><span class="bd-rd"></span></td>
        <td><b>${esc(X.nom)}</b><span class="s">${nf(X.q)} pcs · marge ${pct(X.m)}</span></td><td class="pl">+</td>
        <td><b>${esc(maj(nomCourt(Y.nom)))}</b><span class="s">marge ${pct(Y.m)}</span></td>
        <td class="n">${eur(k.separes)} → <b class="rb">${eur(c.prix)}</b><span class="s">−${eur(k.remise)} · −${pct(k.remisePct, 0)}</span></td>
        <td class="n"><s>${pct(X.m)}</s> → <b>${pct(k.margeBundlePct)}</b></td>
        <td class="n"><b class="ok">${sgn(k.gainTicket)} €</b></td>
        <td class="n"><b>${sgn(k.gainMois, 0)} €</b><span class="s">${nf(k.bundlesMois)} bundles</span></td>
        <td>${c.moment ? `<span class="bd-mo">${esc(c.moment)}</span>` : ''}</td></tr>`;
    }).join('');
    const c = couple(), X = prod(c.x), Y = prod(c.y), k = chiffrer(X, Y, c.prix);
    const B = d.base, ht2 = B.ventesHt + k.bundlesMois * (k.htB - X.ht) * d.periode.jours / 30, mg2 = B.marge + k.bundlesMois * k.gainTicket * d.periode.jours / 30;
    return tete('Les couples qui montent votre marge', 'Chaque couple part d’un produit qui attire mais rapporte peu, et lui ajoute un produit à grande valeur ajoutée. La remise est petite, la marge du ticket monte. Choisissez le couple à lancer.')
      + `<div class="bd-tab"><table><thead><tr><th></th><th>Le produit qui attire</th><th></th><th>+ le produit qui rapporte</th><th class="n">Séparés → bundle</th><th class="n">Marge du ticket</th><th class="n">En plus / ticket</th><th class="n">Par mois*</th><th>Le moment</th></tr></thead><tbody>${lignes}</tbody></table></div>
      <div class="bd-bilan"><div><span class="bd-t" style="margin:0">${esc(X.nom)} + ${esc(nomCourt(Y.nom).toLowerCase())}, si ${esc(PRISES.find(p => p[0] === st.prise)[1])} le prend</span>
        <p><b>${sgn(k.gainMois, 0)} € de marge par mois</b> · votre marge de base passe de <b>${pct(B.base)}</b> à <b>${pct(100 * mg2 / ht2, 2)}</b> · ${nf(k.bundlesMois)} bundles par mois, environ ${nf(k.bundlesMois / 30, 0)} par jour</p></div>
        <label class="bd-reg">Prise <select data-bdprise="1">${PRISES.map(([v, l]) => `<option value="${v}"${v === st.prise ? ' selected' : ''}>${l}</option>`).join('')}</select></label></div>
      <p class="bd-note">* si ${esc(PRISES.find(p => p[0] === st.prise)[1])} qui achète le produit qui attire prend le bundle. « En plus / ticket » : la marge du bundle moins celle du produit qui attire vendu seul, pour le client qui ne prenait que lui ; un client qui prenait déjà les deux paie la remise.</p>
      ${pied('<button type="button" class="bd-btn go" data-bdphase="3">Régler le prix : ' + esc(X.nom) + ' + ' + esc(nomCourt(Y.nom)) + ' ›</button><button type="button" class="bd-btn" data-bdphase="1">‹ Le constat</button>', cs.length + ' couple' + (cs.length > 1 ? 's' : '') + ' proposés')}`;
  }
  function phase3() {
    const c = couple(), X = prod(c.x), Y = prod(c.y), k = chiffrer(X, Y, st.prix), B = st.d.base;
    return tete('Le prix du bundle : ' + X.nom + ' + ' + nomCourt(Y.nom), `Séparés, ils font ${eur(k.separes)}. À ${eur(st.prix)}, le client gagne ${eur(k.remise)} ; un bundle laisse ${eur(k.margeBundle)} de marge, « ${X.nom} » seul ${eur(X.me)}. Cliquez une colonne pour changer le prix.`)
      + `<div class="bd-c3"><div><p class="bd-t">La marge que laisse un bundle, selon son prix</p><div class="bd-graphe" data-bdgraphe="prix"></div>
          <p class="bd-leg"><span><i style="background:${C.x}"></i>la remise conseillée : ${st.d.regles.remiseConseil[0]} à ${st.d.regles.remiseConseil[1]} %</span><span><i style="background:#d9cfc4"></i>possible</span><span><i style="background:#F7E0DC"></i>plus de ${st.d.regles.remiseTrop} % : trop de remise</span><span><i class="tir"></i>la marge du produit vendu seul</span></p></div>
        <div class="bd-choix"><p class="bd-t">À ${eur(st.prix)}</p><div class="bd-tuiles">
          ${tuile('Le client gagne', eur(k.remise), '−' + pct(k.remisePct) + ' sur ' + eur(k.separes))}${tuile('Marge du bundle', eur(k.margeBundle) + ' <small>HT</small>', pct(k.margeBundlePct) + ' · « ' + esc(X.nom) + ' » seul : ' + pct(X.m))}
          ${tuile('Marge en plus', sgn(k.gainTicket) + ' €', 'par client qui prend le bundle au lieu de « ' + esc(X.nom) + ' » seul', 'ok')}${tuile('Par mois, ' + PRISES.find(p => p[0] === st.prise)[1], sgn(k.gainMois, 0) + ' €', nf(k.bundlesMois) + ' bundles · ' + nf(k.bundlesMois / 30, 0) + ' par jour')}</div>
          <ul class="bd-pq"><li><b>Garde-fou</b> : ${k.margeBundlePct >= B.base ? 'la marge du bundle reste au-dessus de votre marge de base (' + pct(B.base) + ').' : 'à ce prix, la marge du bundle (' + pct(k.margeBundlePct) + ') passe sous votre marge de base (' + pct(B.base) + ') : elle monte quand même celle de « ' + esc(X.nom) + ' » vendu seul.'}</li>
          <li><b>Le prix rond</b> : un prix en dizaines de centimes se dit en une phrase et se rend sans petite monnaie.</li>
          <li><b>À surveiller</b> : « ${esc(nomCourt(Y.nom))} » se vend ${nf(Y.q)} fois en ${st.d.periode.jours} jours ; le bilan dira combien de bundles il a fallu pour monter ce chiffre.</li></ul></div></div>
      ${pied('<button type="button" class="bd-btn go" data-bdphase="4">Préparer la fiche du bundle ›</button><button type="button" class="bd-btn" data-bdphase="2">‹ Les couples</button>', 'Ensuite : la fiche du bundle')}`;
  }
  function phase4() {
    const c = couple(), X = prod(c.x), Y = prod(c.y), k = chiffrer(X, Y, st.prix), d = st.d, [du, au] = dates(st.duree);
    const gagner = k.margeSep / k.margeBundle - 1;
    return tete('La fiche du bundle, déjà remplie', `Vos prix et vos coûts de recette y sont. Réglez le nom, les canaux et la durée. Le lancement depuis cette page est en construction : la promotion n’est pas créée.`)
      + `<div class="bd-c4"><div class="bd-fiche">
        <div class="bd-l4"><span>Nom</span><input class="bd-in bd-nom" data-bdnom="1" maxlength="80" value="${esc(st.nom)}"></div>
        <div class="bd-l4"><span>Le client achète</span><b>1 × ${esc(X.nom)} + 1 × ${esc(nomCourt(Y.nom))}<span class="s">les deux produits sur le même ticket · répétable</span></b></div>
        <div class="bd-l4"><span>Il paie</span><b><span class="bd-prix">${eur(st.prix)}</span><span class="bd-barre">${eur(k.separes)}</span><span class="bd-gain">il gagne ${eur(k.remise)} · −${pct(k.remisePct, 0)}</span></b></div>
        <div class="bd-l4"><span>Où</span><div class="bd-seg">${Object.entries(d.regles.canaux).map(([v, l]) => `<button type="button" class="${st.canal === v ? 'on' : ''}" data-bdcanal="${v}">${esc({ tous: 'Comptoir et webshop', comptoir: 'Comptoir', webshop: 'Webshop' }[v] || l)}</button>`).join('')}</div></div>
        <div class="bd-l4"><span>Quand</span><b>du ${esc(jour(du))} au ${esc(jour(au, true))}<span class="bd-dur"><select class="bd-in" data-bdduree="1">${Object.entries(d.regles.durees).map(([v, l]) => `<option value="${v}"${v === st.duree ? ' selected' : ''}>${esc(l)}${v === '1m' ? ' · la durée standard' : ''}</option>`).join('')}</select></span><span class="s">toujours à partir du lundi qui suit la validation</span></b></div>
        <div class="bd-l4"><span>En caisse</span><b>La remise s’applique toute seule quand « ${esc(X.nom)} » et « ${esc(nomCourt(Y.nom))} » sont sur le même ticket.</b></div></div>
        <aside class="bd-cote"><p class="bd-t">Ce qu’elle vous laisse</p><div class="bd-tuiles">
          ${tuile('Marge du bundle', eur(k.margeBundle) + ' <small>HT</small>', pct(k.margeBundlePct) + ' du prix hors TVA')}${tuile('Coefficient', '×' + nf(k.coef, 2), 'prix payé HT ÷ coût de recette', k.coef >= 2.5 ? 'ok' : '')}
          ${tuile('Pour garder votre marge', sgn(100 * gagner, 0) + ' % de bundles', 'vendus séparément, les deux laissent ' + eur(k.margeSep) + ' HT : chaque bundle en laisse ' + eur(k.margeSep - k.margeBundle) + ' de moins, à rattraper par le nombre', 'large')}</div></aside></div>
      <div class="bd-envoi sd-soon" aria-disabled="true"><div><span class="bd-n">1</span><span><b>En construction.</b> Créer la promotion en caisse, ${esc(jour(du))} à l’ouverture.</span></div>
        <div><span class="bd-n">2</span><span><b>En construction.</b> Envoyer la fiche de la promotion à l’équipe.</span></div></div>
      ${pied('<button type="button" class="bd-btn go" disabled title="En construction">Lancer ' + esc(jour(du).split(' ')[0]) + ' ' + jm(du) + '</button><button type="button" class="bd-btn" data-bdphase="3">‹ Le prix</button>', 'En attendant, demandez cette promotion au réseau')}`;
  }
  /** The promotions of the day, at the till and on the webshop: read, never changed here. */
  function actives() {
    const p = st.promos, tete2 = '<div class="db-sec">Les promotions en cours<small>ce que la caisse et le webshop appliquent</small></div>';
    if (st.errP) { return tete2 + `<div class="db-err">Les promotions n’ont pas pu être lues : ${esc(st.errP)}</div>`; }
    if (!p) { return tete2 + '<div class="db-card"><div class="db-attente">Lecture des promotions…</div></div>'; }
    const jj = s => s ? String(s).slice(8, 10) + '/' + String(s).slice(5, 7) + '/' + String(s).slice(0, 4) : '';
    const per = c => c.du && c.au ? 'du ' + jj(c.du) + ' au ' + jj(c.au) : (c.au ? 'jusqu’au ' + jj(c.au) : (c.du ? 'depuis le ' + jj(c.du) : 'sans date de fin'));
    const sur = c => { const L = c.produits || [], n = c.categories || 0;
      return esc([L.slice(0, 4).join(', ') + (L.length > 4 ? ' et ' + (L.length - 4) + ' autres' : ''), n ? n + ' catégorie' + (n > 1 ? 's' : '') : ''].filter(Boolean).join(' · ') || 'tout le magasin'); };
    const caisse = p.caisse === null ? '<div class="db-alerte">Les promotions de la caisse n’ont pas pu être lues.</div>'
      : (p.caisse.length ? `<div class="bd-tab"><table><thead><tr><th>En caisse</th><th>Remise ou prix</th><th>Sur</th><th>Période</th><th>Heures</th></tr></thead><tbody>${p.caisse.map(c =>
        `<tr><td><b>${esc(c.nom)}</b>${c.reseau ? '<span class="s">réseau</span>' : ''}</td><td>${esc(c.gain || '—')}${c.fixe ? '<span class="s">prix fixe</span>' : ''}</td><td>${sur(c)}${c.exclus ? `<span class="s">sauf ${c.exclus} produit${c.exclus > 1 ? 's' : ''}</span>` : ''}</td><td>${esc(per(c))}</td><td>${esc(c.cren)}</td></tr>`).join('')}</tbody></table></div>`
        : '<p class="bd-vide">Aucune promotion en caisse aujourd’hui.</p>');
    const web = p.webshop === null ? '<div class="db-alerte">Les remises du webshop n’ont pas pu être lues.</div>'
      : (p.webshop.length ? `<div class="bd-tab"><table><thead><tr><th>Sur le webshop</th><th>Remise</th><th>À partir de</th></tr></thead><tbody>${p.webshop.map(w =>
        `<tr><td><b>chaque ${esc(JOURS[w.jour % 7])}</b></td><td>−${pct(w.pct, w.pct % 1 ? 1 : 0)}</td><td>${w.min > 0 ? eur(w.min) + ' de panier' : 'sans minimum'}</td></tr>`).join('')}</tbody></table></div>`
        : '<p class="bd-vide">Aucune remise par jour sur le webshop.</p>');
    return `${tete2}<section class="db-card bd">${caisse}${web}</section>`;
  }
  const usage = () => `<div class="db-sec">Où les promotions sont utilisées</div><section class="card sd-soon-card"><h2>En construction</h2><p>Combien de fois chaque promotion est passée en caisse, et ce qu’elle a coûté : ces chiffres ne sont pas encore dans le Panel.</p></section>`;
  function assistant() {
    const tit = '<div class="db-sec">Créer un bundle qui monte votre marge<small>un produit qui attire, un produit qui rapporte</small></div>';
    if (st.err && !st.d) { return tit + `<div class="db-err">Les ventes et les coûts n’ont pas pu être lus : ${esc(st.err)}</div>`; }
    if (!st.d) { return tit + '<div class="db-card"><div class="db-attente">Lecture des ventes et des coûts de recette…</div></div>'; }
    if (st.d.error) { return tit + `<div class="db-alerte">${esc(st.d.error)}</div>`; }
    if (st.phase > 1 && !couple()) { st.phase = 1; }
    const n = st.d.aLire, reste = !n ? '' : (st.lecture ? `<p class="bd-note" role="status">Lecture des tickets : encore ${n} jour${n > 1 ? 's' : ''}. Les couples se précisent tout seuls.</p>`
      : `<div class="db-alerte">${n} jour${n > 1 ? 's' : ''} de tickets n’${n > 1 ? 'ont' : 'a'} pas pu être lu${n > 1 ? 's' : ''} : les couples sont calculés sur le reste.</div>`);
    return `${tit}${reste}<section class="db-card bd">${[phase1, phase2, phase3, phase4][st.phase - 1]()}</section>`;
  }
  const html = () => actives() + assistant() + usage();
  function dessiner() {
    st.el.querySelectorAll('[data-bdgraphe]').forEach(el => {
      const w = Math.max(320, Math.floor(el.clientWidth));
      if (el.dataset.bdgraphe === 'nuage') { el.innerHTML = nuage(w); }
      else { const c = couple(); if (c) { el.innerHTML = colonnes(w, prod(c.x), prod(c.y)); } }
    });
  }
  function rendre() {
    if (!st.el) { return; }
    const a = document.activeElement, nom = a && st.el.contains(a) && a.dataset.bdnom, pos = nom ? a.selectionStart : null;
    st.el.innerHTML = html();
    dessiner();
    brancher();
    if (nom) { const i = st.el.querySelector('[data-bdnom]'); if (i) { i.focus(); try { i.setSelectionRange(pos, pos); } catch (e) { /* sans curseur */ } } }
  }
  /** A step opened: its title comes into view and takes the focus. */
  function montrer() {
    const h = st.el.querySelector('.bd-h h2'); if (!h) { return; }
    const doux = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    h.tabIndex = -1; h.closest('.bd').scrollIntoView({ block: 'start', behavior: doux ? 'smooth' : 'auto' }); h.focus({ preventScroll: true });
  }
  function brancher() {
    const on = (sel, ev, fn) => st.el.querySelectorAll(sel).forEach(x => x.addEventListener(ev, fn));
    on('[data-bdphase]', 'click', e => { st.phase = +e.currentTarget.dataset.bdphase; rendre(); montrer(); });
    on('[data-bdsel]', 'click', e => { choisir(+e.currentTarget.dataset.bdsel); rendre(); });
    on('[data-bdprise]', 'change', e => { st.prise = +e.currentTarget.value; rendre(); });
    on('[data-bdprix]', 'click', e => { st.prix = +e.currentTarget.dataset.bdprix; rendre(); });
    on('[data-bdnom]', 'input', e => { st.nom = e.currentTarget.value; });
    on('[data-bdcanal]', 'click', e => { st.canal = e.currentTarget.dataset.bdcanal; rendre(); });
    on('[data-bdduree]', 'change', e => { st.duree = e.currentTarget.value; rendre(); });
  }
  let tRedim = null;
  window.addEventListener('resize', () => { clearTimeout(tRedim); tRedim = setTimeout(() => { if (st.el && st.el.isConnected && st.d) { rendre(); } }, 200); });

  window.DashPromotions = {
    racine(shop, o) {
      st.api = o.apiBase || ''; st.shop = String(shop);
      st.el = document.createElement('div'); st.el.className = 'bd-racine sd-promos';
      rendre(); chargerPromos(); chargerBundles();
      window.requestAnimationFrame(rendre);
      return st.el;
    },
  };
})();
