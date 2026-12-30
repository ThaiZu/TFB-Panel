/* Settings › Pied des e-mails: who writes, the two promotions of the moment, the shop and its links, with the footer as it will leave.
   The page draws no footer itself: the preview is the answer of the server (services/ShopDashboard/email_footer.php), which also writes
   the e-mails. The photos are made small here, in JPEG: Outlook shows no WebP. */
(function () {
  'use strict';
  const T = window.DashTfb, esc = T.esc, API = '/dashboard/reglages/pied';
  const CHAMPS = [['nom', 'Nom'], ['adresse', 'Adresse'], ['telephone', 'Téléphone'], ['email', 'E-mail'], ['heures', 'Heures'], ['societe', 'Société et TVA']];
  const RESEAUX = [['facebook', 'Facebook', 'https://www.facebook.com/…'], ['instagram', 'Instagram', 'https://www.instagram.com/…'], ['avis', 'Avis Google', 'https://g.page/…']];
  const PROMOS = [['ruby', 'Ruby', 'au magasin'], ['apricot', 'Apricot', 'au bureau']];
  const MAILS = [['confirmations', 'Confirmations de commande du webshop'], ['offers', 'Offres'], ['invoices', 'Factures'], ['reminders', 'Relances de paiement']];
  const PHOTO = [580, 340], LOGO = [600, 280];
  const S = { shop: null, api: '', el: null, D: null, err: null, lit: false, F: null, depart: '', images: {}, lg: 'fr', tel: false, P: null, pErr: false, auto: {}, occ: null, msg: null, n: 0, t: 0 };
  const preparing = new Map();
  const C = T.client(S, { shopNombre: true, expire: 'post' });

  const lire = (o, p) => p.split('.').reduce((x, k) => x == null ? x : x[k], o);
  const mettre = (o, p, v) => { const K = p.split('.'), d = K.pop(); K.reduce((x, k) => x[k], o)[d] = v; };
  const copie = o => JSON.parse(JSON.stringify(o));
  const change = () => !!S.F && (JSON.stringify(S.F) !== S.depart || Object.keys(S.images).length > 0);
  const nomShop = () => S.F.reglages.textes.nom || S.D.magasin.nom || '';
  /** What a field shows while the shop has typed nothing in it. */
  function source(p) {
    const k = p.split('.');
    if (p === 'personne.nom') { return S.D.moi.nom; }
    if (p.startsWith('personne.fonction')) { return S.D.moi.fonction; }
    if (k[1] === 'textes') { return S.D.magasin[k[2]] || ''; }
    if (k[1] === 'equipe') { return nomShop() ? S.D.equipe[k[2]] + nomShop() : ''; }
    return k[3] === 'bouton' ? S.D.boutons[k[4]][k[2]] : '';
  }
  const valeur = p => lire(S.F, p) || source(p);
  const eur = (n, l) => { const v = Number(n).toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return l === 'nl' ? '€ ' + v : v + ' €'; };

  /* Reading and saving */
  function charger() {
    if (S.lit) { return; }
    S.lit = true; S.err = null; dessiner();
    C.get(API).then(recevoir).catch(e => { S.err = e.message; }).finally(() => { S.lit = false; dessiner(); });
  }
  // Keep the private pictures in this editor only. Redrawing the preview must not fetch R2 on every keystroke.
  async function recevoir(d) {
    await Promise.all(Object.entries(d.images).map(async ([k, meta]) => {
      if (!meta) { return; }
      try {
        const response = await fetch(S.api + API + '/image?' + new URLSearchParams({ quoi: k, footerShop: S.shop, v: meta.v }));
        if (!response.ok || !/^image\/(png|jpeg)$/i.test(response.headers.get('Content-Type'))) { throw new Error(); }
        const blob = await response.blob();
        meta.src = await new Promise((ok, ko) => {
          const reader = new FileReader();
          reader.onload = () => ok(reader.result); reader.onerror = ko; reader.readAsDataURL(blob);
        });
      } catch { meta.src = ''; }
    }));
    S.D = d; S.F = copie({ reglages: d.reglages, personne: d.personne, enabled: d.enabled }); S.depart = JSON.stringify(S.F); S.images = {}; S.auto = {};
    if (!S.P) { produits(); }
  }
  function produits() {
    S.pErr = false;
    C.get(API + '/produits').then(d => { S.P = d.produits; }).catch(() => { S.pErr = true; }).finally(() => { if (S.F) { PROMOS.forEach(([k]) => { const s = S.el.querySelector(`[data-produit="${k}"]`); if (s) { s.innerHTML = options(k); } }); } });
  }
  function enregistrer() {
    if (S.occ || preparing.size) { return Promise.resolve(false); }
    S.occ = 'garder'; S.el.querySelector('.pe-g').inert = true; S.msg = null; pied();
    return C.post(API, { footerShop: Number(S.shop), revision: S.D.revision, enabled: S.F.enabled, reglages: S.F.reglages, personne: S.F.personne, images: S.images })
      .then(async d => { await recevoir(d); S.msg = { t: d.texte }; return true; })
      .catch(e => { S.msg = { ko: true, t: e.message }; return false; })
      .then(ok => { S.el.querySelector('.pe-g').inert = false; S.occ = null; if (ok) { dessiner(); } else { pied(); } return ok; });
  }
  /** The e-mail leaves from the mailbox of the shop, to itself, with what is saved. */
  async function essayer() {
    if (S.occ || preparing.size || ((change() || !S.D.enregistre) && !await enregistrer())) { return; }
    S.occ = 'essai'; S.msg = null; pied();
    try {
      const b = await C.get('/dashboard/boite');
      if (!b.ouverte) { throw new Error('Ouvrez d’abord votre boîte dans « Boîte mail ».'); }
      const nl = S.lg === 'nl', r = await C.post('/dashboard/boite/envoyer', { a: b.adresse, objet: nl ? 'Test van de voettekst' : 'Essai du pied de page', essai: true, pied: S.lg,
        texte: nl ? 'Goedendag,\n\nZo zien uw e-mails eruit.\n\nMet vriendelijke groeten,' : 'Bonjour,\n\nVoici à quoi ressemblent vos e-mails.\n\nBien à vous,' });
      S.msg = r.avertissement ? { ko: true, t: r.avertissement } : { t: 'E-mail de test envoyé à ' + b.adresse + '.' };
    } catch (e) { S.msg = { ko: true, t: e.message }; }
    S.occ = null; pied();
  }

  /* The pictures */
  /** A picture as a JPEG on white: a photo fills its frame, a logo keeps its shape. */
  function reduire(src, [l, h], plein) {
    return new Promise((ok, ko) => {
      const im = new Image(), t = setTimeout(() => ko(new Error('La photo ne vient pas.')), 15000);
      im.onerror = () => { clearTimeout(t); ko(new Error('Cette image ne se lit pas.')); };
      im.onload = () => {
        clearTimeout(t);
        const W = im.naturalWidth, H = im.naturalHeight, r = plein ? Math.max(l / W, h / H) : Math.min(1, l / W, h / H), c = document.createElement('canvas'), g = c.getContext('2d');
        c.width = plein ? l : Math.max(1, Math.round(W * r)); c.height = plein ? h : Math.max(1, Math.round(H * r));
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.imageSmoothingQuality = 'high'; g.drawImage(im, (c.width - W * r) / 2, (c.height - H * r) / 2, W * r, H * r);
        try { ok({ data: c.toDataURL('image/jpeg', plein ? .85 : .93), taille: [c.width, c.height] }); } catch (e) { ko(new Error('Cette image ne se lit pas.')); }
      };
      im.src = src;
    });
  }
  const tailles = {};
  /** The address of a picture: the new one, or the one that is kept. */
  function image(k) {
    if (k in S.images) { return S.images[k] || (k === 'logo' ? null : ''); }
    return S.D.images[k]?.src || '';
  }
  async function poserImage(k, src) {
    const job = Symbol();
    preparing.set(k, job); pied();
    try {
      const r = await reduire(src, k === 'logo' ? LOGO : PHOTO, k !== 'logo');
      if (preparing.get(k) !== job) { return; }
      S.images[k] = r.data; tailles[k] = r.taille; S.msg = null;
    } catch (e) {
      if (preparing.get(k) !== job) { return; }
      S.msg = { ko: true, t: e.message };
    }
    preparing.delete(k); dessiner();
  }
  function fichier(k, f) { const u = URL.createObjectURL(f); poserImage(k, u).finally(() => URL.revokeObjectURL(u)); }

  /* A product chosen: its photo, and texts to start from. What the shop typed itself stays. */
  function choisir(k, id) {
    const p = S.F.reglages.promos[k], x = (S.P || []).find(q => q.id === id), avant = S.auto[k];
    preparing.delete(k);
    p.produit = x ? x.id : null; p.produitNom = x ? x.nom : '';
    if (x) {
      const prix = l => x.prix ? ' ' + eur(x.prix, l) : '', bureau = k === 'apricot', neuf = { titre: { fr: x.nom.slice(0, 70), nl: x.nomNl.slice(0, 70) },
        texte: { fr: (bureau ? 'Livré au bureau pour toute l’équipe.' : 'Tout frais, à emporter au magasin.') + prix('fr'), nl: (bureau ? 'Op kantoor geleverd, voor het hele team.' : 'Vers bereid, af te halen in de winkel.') + prix('nl') } };
      ['titre', 'texte'].forEach(c => ['fr', 'nl'].forEach(l => { if (!p[c][l] || (avant && p[c][l] === avant[c][l])) { p[c][l] = neuf[c][l]; } }));
      S.auto[k] = neuf; p.on = true;
      if (x.photo) { poserImage(k, `${S.api}/exploitation/offres-client/photo?${new URLSearchParams({ u: x.photo })}`); return; }
      S.images[k] = null;
    }
    dessiner();
  }

  /* The page */
  const seg = (nom, V, choix) => `<div class="seg cai-seg">${V.map(([v, l]) => `<button type="button" data-pe="${nom}" data-v="${v}" aria-pressed="${v === choix}"${v === choix ? ' class="is-on"' : ''}>${l}</button>`).join('')}</div>`;
  const langues = () => seg('langue', [['fr', 'Français'], ['nl', 'Néerlandais']], S.lg);
  const suit = p => !lire(S.F, p) || lire(S.F, p) === source(p);
  const origine = (p, t) => suit(p) ? t : `<button type="button" class="linklike" data-pe="retablir" data-v="${p}">Rétablir</button>`;
  const ligne = (on, nom, champ, d) => `<div class="pe-l">${on === null ? '<span></span>' : `<input type="checkbox" data-on="${on}" aria-label="Afficher : ${nom}"${lire(S.F, on) ? ' checked' : ''}>`}<span>${nom}</span><div>${champ}</div><span class="pe-s">${d}</span></div>`;
  const saisie = (p, nom, max, ph) => `<input class="input" type="text" data-p="${p}" value="${esc(valeur(p))}" aria-label="${nom}"${max ? ` maxlength="${max}"` : ''} autocomplete="off"${ph ? ` placeholder="${esc(ph)}"` : ''}>`;
  const deSource = (on, p, nom, d, max) => ligne(on, nom, saisie(p, nom, max || 160), origine(p, d)).replace('<div class="pe-l">', `<div class="pe-l" data-d="${esc(d)}">`);
  function options(k) {
    const p = S.F.reglages.promos[k], L = (S.P || []).filter(x => k === 'ruby' || x.bureau), G = {};
    L.forEach(x => { (G[x.categorie] = G[x.categorie] || []).push(x); });
    const seul = p.produit && !L.some(x => x.id === p.produit) ? `<option value="${p.produit}" selected>${esc(p.produitNom)}</option>` : '';
    return `<option value="">${S.pErr ? 'Les produits n’ont pas pu être lus' : S.P ? 'Choisir…' : 'Lecture des produits…'}</option>${seul}` + Object.keys(G).map(c => `<optgroup label="${esc(c)}">${G[c].map(x => `<option value="${x.id}"${x.id === p.produit ? ' selected' : ''}>${esc(x.nom)}</option>`).join('')}</optgroup>`).join('');
  }
  function promo([k, nom, ou]) {
    const b = 'reglages.promos.' + k + '.', p = S.F.reglages.promos[k], u = image(k), c = (q, l, max) => `<label class="w"><span class="cai-lab">${l}</span>${saisie(b + q + '.' + S.lg, l, max)}</label>`;
    return `<div class="pe-p"><label class="pe-on"><input type="checkbox" data-on="${b}on"${p.on ? ' checked' : ''}><b>${nom}</b><span>${ou}</span></label>
      <div class="pe-ph">${u ? `<img src="${esc(u)}" alt="">` : '<i></i>'}<label class="btn">${u ? 'Changer la photo' : 'Ajouter une photo'}<input type="file" accept="image/*" data-image="${k}"></label>${u || (!(k in S.images) && S.D.images[k]) ? '<button type="button" class="linklike" data-pe="retirer" data-v="' + k + '">Retirer la photo</button>' : ''}</div>
      <div class="pe-f"><label class="w"><span class="cai-lab">Produit</span><select class="input" data-produit="${k}">${options(k)}</select></label>${c('titre', 'Titre', 70)}${c('texte', 'Texte', 200)}${c('bouton', 'Bouton', 40)}
        <div class="w"><span class="cai-lab">Le bouton ouvre</span>${seg('lien-' + k, [['site', 'Site web'], ['office', 'Office']], p.lien)}</div>
        ${['du', 'au'].map(d => `<label><span class="cai-lab">${d === 'du' ? 'Du' : 'Au'}</span><input class="input" type="date" data-p="${b}${d}" value="${p[d] || ''}"></label>`).join('')}</div></div>`;
  }
  const carte = (titre, corps, plus) => `<section class="card rgl-carte"><div class="pe-tete"><h3 class="rgl-h">${titre}</h3>${plus || ''}</div>${corps}</section>`;
  function formulaire() {
    const R = 'reglages.', logo = image('logo'), propre = 'logo' in S.images ? !!S.images.logo : !!(S.D.images.logo && S.D.images.logo.propre);
    return carte('La personne qui écrit', deSource(R + 'signe.nom', 'personne.nom', 'Nom', 'Personne connectée', 120) + deSource(R + 'signe.fonction', 'personne.fonction.' + S.lg, 'Fonction', 'Mon équipe', 120) + deSource(R + 'signe.equipe', R + 'equipe.' + S.lg, 'Envoi automatique', 'Sans personne', 120))
      + carte('Le magasin', ligne(R + 'champs.logo', 'Logo', `<div class="pe-logo">${logo ? `<img src="${esc(logo)}" alt="">` : ''}<label class="btn">Changer le logo<input type="file" accept="image/*" data-image="logo"></label></div>`, propre ? '<button type="button" class="linklike" data-pe="logo">Rétablir</button>' : S.D.images.logo && !S.D.images.logo.propre && !S.D.images.logo.reseau ? 'Logo du magasin' : 'Logo du réseau')
        + CHAMPS.map(([k, l]) => deSource(R + 'champs.' + k, R + 'textes.' + k, l, 'Fiche du magasin')).join(''))
      + carte('Les promotions du moment', `<div class="pe-2">${PROMOS.map(promo).join('')}</div>`, langues())
      + carte('Les liens', ligne(R + 'liens.webshop', 'Webshop', `<span class="pe-v">${esc(S.D.magasin.webshop || '')}</span>`, 'Automatique') + ligne(R + 'liens.itineraire', 'Itinéraire', '<span class="pe-v">Google Maps, adresse du magasin</span>', 'Automatique')
        + RESEAUX.map(([k, l, ph]) => ligne(R + 'liens.' + k + '.on', l, saisie(R + 'liens.' + k + '.url', l, null, ph), '')).join(''))
      + carte('Ajouter ce pied de page à', `<label class="pe-u"><input type="checkbox" data-on="${R}boite"${S.F.reglages.boite ? ' checked' : ''}><span>E-mails écrits dans la Boîte mail</span><span></span></label>`
        + MAILS.map(([key, label]) => '<label class="pe-u"><input type="checkbox" data-on="enabled.' + key + '"' + (S.F.enabled[key] ? ' checked' : '') + '><span>' + label + '</span><span>' + (['invoices', 'reminders'].includes(key) ? 'Sans les promotions' : '') + '</span></label>').join(''))
      + '<div class="pe-pied"></div>';
  }
  function pied() {
    const z = S.el.querySelector('.pe-pied'); if (!z) { return; }
    const on = k => S.occ === k ? ' is-busy' : '', off = S.occ || preparing.size ? ' disabled' : '';
    const missing = Object.entries(S.D.images).some(([k, meta]) => meta && !meta.src && !(k in S.images));
    const info = missing ? 'Certaines images sont indisponibles. Elles seront conservées.' : S.D.migration ? 'Enregistrez pour transférer le pied de page existant vers TF Buddy.' : '';
    z.innerHTML = `${info ? '<div class="cai-msg" role="status">' + info + '</div>' : ''}${S.msg ? `<div class="cai-msg ${S.msg.ko ? 'cai-ko' : 'cai-ok'}" role="status">${esc(S.msg.t)}</div>` : ''}<div class="cai-acts"><button type="button" class="btn btn--primary${on('garder')}" data-pe="garder"${S.occ || preparing.size || (S.D.enregistre && !change()) ? ' disabled' : ''}>Enregistrer</button>
      ${S.cle ? `<button type="button" class="btn${on('essai')}" data-pe="essai"${off}>M’envoyer un e-mail de test</button>` : ''}</div>`;
  }
  function dessiner() {
    if (!S.el) { return; }
    if (!S.F) { S.el.innerHTML = S.err ? C.refus(S.err) : C.attente('Lecture dans TF Buddy…'); return; }
    if (!S.el.querySelector('.pe')) {
      S.el.innerHTML = `<div class="pe"><div class="pe-g"></div><section class="card rgl-carte pe-d"><div class="pe-tete"><h3 class="rgl-h">Aperçu</h3><div class="pe-choix"></div></div><div class="pe-cadre"></div></section></div>`;
    }
    S.el.querySelector('.pe-g').innerHTML = formulaire();
    S.el.querySelector('.pe-choix').innerHTML = langues() + seg('ecran', [['0', 'Ordinateur'], ['1', 'Téléphone']], S.tel ? '1' : '0');
    pied(); apercu(0);
  }
  /** The footer as the server writes it, once the typing pauses. */
  function apercu(delai) {
    clearTimeout(S.t);
    S.t = setTimeout(() => {
      const n = ++S.n, logo = image('logo') ? tailles.logo && S.images.logo ? tailles.logo : (S.D.images.logo || {}).taille : null;
      C.post(API + '/apercu', { reglages: S.F.reglages, magasin: S.D.magasin, langue: S.lg, qui: { nom: valeur('personne.nom'), fonction: valeur('personne.fonction.' + S.lg) }, photos: PROMOS.map(p => p[0]).filter(k => image(k)), logo })
        .then(d => { if (n === S.n) { montrer(d); } }).catch(() => { /* the former preview stays */ });
    }, delai);
  }
  function montrer(d) {
    const z = S.el.querySelector('.pe-cadre'); if (!z) { return; }
    const f = document.createElement('iframe'), avant = z.querySelector('iframe');
    let html = d.html; Object.entries(d.images).forEach(([k, cid]) => { html = html.split('cid:' + cid).join(esc(image(k))); });
    f.title = 'Aperçu du pied des e-mails';
    // No script runs in it; the page only reads its height.
    f.setAttribute('sandbox', 'allow-same-origin allow-popups allow-popups-to-escape-sandbox');
    f.style.height = avant ? avant.style.height : '600px';
    f.onload = () => {
      const b = f.contentDocument && f.contentDocument.body; if (!b) { return; }
      const haut = () => { f.style.height = Math.ceil(b.getBoundingClientRect().height) + 'px'; };
      haut(); new ResizeObserver(haut).observe(b);
    };
    z.classList.toggle('is-tel', S.tel);
    f.srcdoc = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><base target="_blank"><style>${d.style}html{overflow:hidden}body{margin:0;padding:20px;display:flow-root;font:14px/1.55 Helvetica,Arial,sans-serif;color:#1c1a17;background:#fff}</style></head><body><p style="margin:0 0 14px;color:#767069">${S.lg === 'nl' ? 'De tekst van de e-mail' : 'Le texte de l’e-mail'}</p>${html}</body></html>`;
    if (avant) { avant.replaceWith(f); } else { z.append(f); }
  }

  /* Clicks and typing */
  function clic(ev) {
    const relire = ev.target.closest('[data-act="relire"]'); if (relire) { charger(); return; }
    const b = ev.target.closest('[data-pe]'); if (!b || b.disabled) { return; }
    const a = b.dataset.pe, v = b.dataset.v;
    if (a === 'garder') { enregistrer(); return; }
    if (a === 'essai') { essayer(); return; }
    if (a === 'langue') { S.lg = v; }
    else if (a === 'ecran') { S.tel = v === '1'; }
    else if (a.startsWith('lien-')) { S.F.reglages.promos[a.slice(5)].lien = v; }
    else if (a === 'retablir') { mettre(S.F, v, ''); }
    else if (a === 'retirer') { preparing.delete(v); S.images[v] = null; }
    else if (a === 'logo') { preparing.delete('logo'); S.images.logo = null; if (S.D.images.logo && !S.D.images.logo.propre) { delete S.images.logo; } }
    const ou = b.closest('.pe-choix') ? '.pe-choix ' : '.pe-g ';
    dessiner();
    const f = S.el.querySelector(`${ou}[data-pe="${a}"][data-v="${v}"]`) || S.el.querySelector(`[data-p="${v}"]`); if (f) { f.focus({ preventScroll: true }); }
  }
  function saisir(ev) {
    const t = ev.target, p = t.dataset.p; if (!p) { return; }
    mettre(S.F, p, t.value === '' && t.type === 'date' ? null : t.value.trim() === source(p) ? '' : t.value);
    const r = /liens\.(\w+)\.url$/.exec(p);   // a link is shown as soon as it is there
    if (r) { S.F.reglages.liens[r[1]].on = t.value.trim() !== ''; S.el.querySelector(`[data-on="reglages.liens.${r[1]}.on"]`).checked = t.value.trim() !== ''; }
    pied(); apercu(300);
  }
  function modifie(ev) {
    const t = ev.target;
    if (t.dataset.on) { mettre(S.F, t.dataset.on, t.checked); pied(); apercu(0); }
    else if (t.dataset.image) { if (t.files[0]) { fichier(t.dataset.image, t.files[0]); } }
    else if (t.dataset.produit) { choisir(t.dataset.produit, +t.value); }
    else if (t.dataset.p) {
      const l = t.closest('[data-d]');
      if (!t.value.trim()) { t.value = source(t.dataset.p); }   // left empty, a text follows its source again
      if (l) { l.querySelector('.pe-s').innerHTML = origine(t.dataset.p, esc(l.dataset.d)); }
      if (t.dataset.p === 'reglages.textes.nom') { const q = S.el.querySelector(`[data-p="reglages.equipe.${S.lg}"]`); q.value = valeur(q.dataset.p); }
    }
  }

  window.DashPied = {
    vue(shop, o) {
      if (S.shop && S.shop !== String(shop)) { window.location.reload(); return document.createElement('div'); }
      S.api = o.apiBase; S.cle = o.cle;
      if (!S.el) {
        S.shop = String(shop); S.el = document.createElement('div'); S.el.className = 'pe-module';
        S.el.addEventListener('click', clic); S.el.addEventListener('input', saisir); S.el.addEventListener('change', modifie);
        window.addEventListener('beforeunload', ev => { if (change()) { ev.preventDefault(); ev.returnValue = ''; } });
      }
      if (!S.D) { charger(); } else if (S.pErr) { produits(); }
      return S.el;
    },
  };
})();
