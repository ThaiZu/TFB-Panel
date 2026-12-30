/* The screens taken from the shop dashboard, inside the Panel (views/shop-dashboard/index.twig).
   window.DashTfb keeps the interface the screens already use; here it means "the signed-in Panel account":
   always connected, every write carries the form protection token, and one shop only. Loaded before the screens. */
(function () {
  'use strict';
  const host = document.getElementById('sd');
  const config = JSON.parse(document.getElementById('sd-config').textContent);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const maj = t => { t = String(t || ''); return t.charAt(0).toUpperCase() + t.slice(1); };
  const headers = () => Promise.resolve({ 'X-CSRF-Token': config.csrf });
  const signIn = () => window.location.reload();

  /** fetch; an ended session (the Panel answers with its sign-in page) becomes an error the screen can show. */
  function request(url, init) {
    return window.fetch(url, init).then(r => {
      if (r.redirected && /\/auth(\?|\/|$)/i.test(new URL(r.url).pathname + new URL(r.url).search)) {
        const e = new Error('Votre session a expiré : rechargez la page pour vous reconnecter.'); e.code = 401; throw e;
      }
      return r;
    });
  }

  const BOUTON = '<button type="button" class="btn btn--primary" data-act="tfb-connecter">Se reconnecter</button>';
  function client(st, o) {
    o = o || {};
    const json = r => r.json().catch(() => null).then(j => {
      // An answer that is not the Panel's own (a gateway page): without body, the screens treat a write as uncertain.
      if (!r.ok || !j || (o.okFaux && j.ok === false)) { const e = new Error((j && (j.error || j.texte)) || ('erreur ' + r.status)); e.code = r.status; e.corps = j; throw e; }
      return j;
    });
    const get = (p, prm) => headers().then(h => request(st.api + (o.prefixeGet || '') + p + '?' + new URLSearchParams(prm || {}).toString(),
      { headers: Object.assign({ Accept: 'application/json' }, h), credentials: 'same-origin' })).then(json);
    const post = (p, corps) => headers().then(h => request(st.api + (o.prefixePost || '') + p, { method: 'POST', credentials: 'same-origin',
      headers: Object.assign({ Accept: 'application/json', 'Content-Type': 'application/json' }, h), body: JSON.stringify(corps || {}) })).then(json);
    return {
      esc, maj, json, get, post, BOUTON, LIEN: '',
      entetes: headers,
      vuExpire: d => d,
      connecte: () => true,
      connecter: signIn,
      attente: (t, cls) => `<div class="${cls || 'cai-vide'} card">${esc(t)}</div>`,
      refus: (texte, avecBouton, suite, pre) => `<section class="card ${pre || 'cai'}-refus"><p>${esc(texte)}</p><div class="${pre || 'cai'}-acts"><button type="button" class="btn" data-act="relire">Relire</button></div>${suite || ''}</section>`,
    };
  }

  /** A small window over the screen. Escape, Cancel or a click beside it: no answer. */
  function fenetre(o, champ, valeur) {
    return new Promise(done => {
      const before = document.activeElement, el = document.createElement('div');
      el.className = 'confirm dash-fen';
      el.innerHTML = `<form class="confirm__box card" role="dialog" aria-modal="true" aria-label="${esc(o.titre)}">
        <h3>${esc(o.titre)}</h3>${o.texte ? `<p>${esc(o.texte)}</p>` : ''}${champ}
        <div class="confirm__actions"><button type="button" class="btn btn--ghost" data-fen="non">Annuler</button><button type="submit" class="btn ${o.danger ? 'confirm__danger' : 'btn--primary'}">${esc(o.ok || 'Confirmer')}</button></div></form>`;
      const close = yes => { const answer = valeur(yes, el); document.removeEventListener('keydown', key, true); el.remove(); if (before && before.isConnected) { before.focus(); } done(answer); };
      const key = ev => {
        if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); close(false); return; }
        if (ev.key !== 'Tab') { return; }
        const b = [...el.querySelectorAll('input,button')], i = b.indexOf(document.activeElement);
        ev.preventDefault(); b[(i + (ev.shiftKey ? b.length - 1 : 1)) % b.length].focus();
      };
      el.addEventListener('click', ev => { if (ev.target === el || ev.target.closest('[data-fen]')) { close(false); } });
      el.addEventListener('submit', ev => { ev.preventDefault(); ev.stopPropagation(); close(true); });
      document.addEventListener('keydown', key, true);
      host.append(el);
      const first = el.querySelector('input') || el.querySelector('[type="submit"]');
      first.focus(); if (first.select) { first.select(); }
    });
  }
  /** In place of window.confirm(): true or false. */
  const confirmer = o => fenetre(o, '', yes => yes);
  /** In place of window.prompt(): the text, or null. */
  const demander = o => fenetre(o, `<label class="sd-demande"><span>${esc(o.libelle)}</span><input class="input" type="text" value="${esc(o.valeur)}"></label>`,
    (yes, el) => yes ? el.querySelector('input').value : null);

  /** The PIN of the signed-in account; the answer holds the sentence to show. */
  function changerPin(shop, api, p) {
    return client({ api: '' }).post(config.pin, { current_pin: p.actuel, new_pin: p.nouveau, pin_confirm: p.confirmation });
  }

  window.DashTfb = {
    client, confirmer, demander, changerPin, esc, maj, fetch: request, host,
    entetes: headers,
    etat: () => ({ connecte: true, expireSession: null }),
    ouvrir: signIn,
    oublier() {},
    /** Addresses of Panel pages the screens link to, and of the barcode reader. */
    adresses: config.urls, lecteur: config.reader,
  };

  /** Links between the screens: each one is a page of the Panel. What an address cannot carry (a client, a prefilled offer) waits in the tab. */
  const PASSAGE = 'sd-passage';
  function aller(vue, id) {
    const objet = id && typeof id === 'object';
    if (vue === 'caisse' && objet && id.ticket) { vue = 'tickets'; id = { ticket: id.ticket }; }
    const url = config.urls[vue];
    if (!url) { return; }
    let suite = '';
    if (objet && (id.client || id.offre)) { try { sessionStorage.setItem(PASSAGE, JSON.stringify({ vue, id })); } catch (e) { /* storage refused: the page opens without it */ } }
    // Caisse: which corrections to show; the till checks these values itself.
    else if (objet || (vue === 'caisse' && id)) { suite = '?' + new URLSearchParams(id); }
    else if (vue === 'tournees' && id) { suite = '&route=' + encodeURIComponent(id); }
    window.location.href = url + suite;
  }
  function passage(vue) {
    try {
      const p = JSON.parse(sessionStorage.getItem(PASSAGE)); sessionStorage.removeItem(PASSAGE);
      return p && p.vue === vue ? p.id : null;
    } catch (e) { return null; }
  }

  /** A tab of the screen is a page of the Panel: its address follows, so a reload or a shared link opens the same tab. */
  function onOnglet(onglet) {
    const url = config.tabs[onglet];
    const lien = url && new URL(url, window.location.href);
    const ici = lien && lien.pathname === window.location.pathname && (lien.searchParams.get('tab') || '') === (new URLSearchParams(window.location.search).get('tab') || '');
    if (url && !ici) { window.history.replaceState(null, '', url); }
  }

  /** Clients: the tab asked for, one client from a link (« ?client= », or the one that waited in the tab), and an offer prepared from the record of a client. */
  function clients(o, tabs) {
    const p = passage('clients'), id = /^[1-9]\d{0,9}$/.test(tabs.intention.client || '') ? tabs.intention.client : null;
    const client = p ? p.client : id && (config.page === 'b2b' ? { id, entreprise: true } : id);
    return window.DashClients.racine(config.shop, Object.assign(o, tabs, client && { client }, { mode: 'complet', nomShop: host.dataset.shopName, titre: false }));
  }

  /** Offers: the prefilled one that waited in the tab opens as soon as the list is drawn. */
  function offres(o) {
    const el = window.DashOffres.racine(config.shop, Object.assign(o, { nomShop: host.dataset.shopName, logo: config.logo, logoShop: config.shopLogo })), p = passage('offres');
    if (p && p.offre) { setTimeout(() => window.DashOffres.nouvelle(p.offre), 0); }
    return el;
  }

  /** Competitors: these buttons stay above the page of the Panel, the drawer opens over it. */
  function concurrents() {
    const ouvrir = vue => window.DashConcurrents.ouvrir({ shop: config.shop, api: config.api, vue, apres: () => window.location.reload() });
    const el = document.createElement('div'); el.className = 'sd-cnq';
    el.innerHTML = `<button type="button" class="btn sd-soon" disabled title="En construction">+ Relevé terrain <small>en construction</small></button>
      <button type="button" class="btn" data-cnq-vue="liste">Gérer les concurrents</button><button type="button" class="btn" data-cnq-vue="prix">Prix comparés</button>`;
    el.addEventListener('click', ev => { const b = ev.target.closest('[data-cnq-vue]'); if (b) { ouvrir(b.dataset.cnqVue); } });
    if (config.page === 'prix') { setTimeout(() => ouvrir('prix'), 0); }
    return el;
  }

  /** One call to the Panel itself (not to the dashboard screens): its answer, or an error with its reason and status. */
  const appel = (url, method, payload) => window.fetch(url, { method, credentials: 'same-origin',
    headers: Object.assign({ Accept: 'application/json' }, payload && { 'Content-Type': 'application/json' }), body: payload && JSON.stringify(Object.assign({}, payload, { _csrf: config.csrf })) })
    .then(r => r.json().then(b => { if (!r.ok || b.success !== true) { throw Object.assign(new Error(b.reason || 'failed'), { status: r.status }); } return b.data; }));

  /** Online shop: its settings, with the special days and the products of the Panel inside. */
  function boutique(o, tabs) {
    const root = document.querySelector('[data-special-days-host]');
    let special = null, specialPret = null, lire = () => {};
    if (root) {
      const request = payload => appel(root.dataset.endpoint, payload ? 'POST' : 'GET', payload), t = JSON.parse(root.querySelector('[data-ws-messages]').textContent);
      const days = window.WebshopSpecialDays(root, { t, request, slots: (mode, added) => window.DashBoutique.creneaux(mode, added), saved: () => window.DashBoutique.relire() });
      lire = () => request().then(d => { days.render(d); root.hidden = false; }).catch(() => { root.hidden = true; });
      // The dialog leaves the screen, whose styles are not its own.
      const place = document.createElement('div'); place.setAttribute('data-webshop-settings', ''); place.append(root.querySelector('dialog')); document.body.append(place);
      special = root; specialPret = lire();
      const produits = document.querySelector('[data-products-host]'), adresse = produits.dataset.endpoint;
      const { load } = window.WebshopProducts(produits, { t, request: (id, valeurs) => id ? appel(adresse + '/' + id, 'PUT', valeurs) : appel(adresse, 'GET') });
      load().then(la => { if (la) { produits.hidden = false; window.DashBoutique.produits(produits, load); } });
    }
    return window.DashBoutique.racine(config.shop, Object.assign(o, tabs, { special, specialPret, onHoraires: () => lire() }));
  }

  /** Day, week, month, year, idle times: one module, one page of the menu each. */
  const figures = (o, vue) => window.DashChiffres.racine(config.shop, Object.assign(o, { vue, nomShop: host.dataset.shopName }));

  /** Products › Développement: the tabs of the product pages above the reading of the shop. */
  function croissance(o) {
    const el = document.createElement('div');
    el.innerHTML = `<div class="cai-tete"><nav class="page-tabs cai-tabs" aria-label="Produits"><a class="page-tabs__tab" href="${esc(config.urls.produits)}">Liste</a><a class="page-tabs__tab is-on" aria-current="page" href="${esc(config.urls.developpement)}">Développement</a>${window.DashProduits.onglets().map(([k, l]) => `<a class="page-tabs__tab" href="${esc(config.tabs[k])}">${esc(l)}</a>`).join('')}</nav></div>`;
    el.append(figures(o, 'produits'));
    return el;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const o = { apiBase: config.api, aller, date: config.date || undefined };
    const tabs = { onglet: config.page, onOnglet, intention: Object.assign(Object.fromEntries(new URLSearchParams(window.location.search)), { onglet: config.page }) };
    // Purchases: three entries of the menu, one module. The scanner stocktaking is the stocktaking tab in its scanner mode.
    const purchases = page => () => {
      const scanner = config.page === 'scanner';
      return window.DashAchats.racine(config.shop, Object.assign(o, tabs, { page }, scanner && { onglet: 'inventaire', intention: { onglet: 'inventaire', mode: 'scanner' } }));
    };
    const screen = {
      orders: () => window.DashCommandes.racine(config.shop, o),
      deliveries: () => window.DashLivraison.racine(config.shop, Object.assign(o, { page: config.page, intention: config.route || null })),
      production: () => config.page === 'besoins' ? window.DashBesoins.racine(config.shop, o) : window.DashProdTfb.racine(config.shop, Object.assign(o, { onglet: config.page })),
      till: () => window.DashCaisse.racine(config.shop, Object.assign(o, tabs)),
      invoices: () => { Object.assign(tabs.intention, passage('factures')); return window.DashFactures.racine(config.shop, Object.assign(o, tabs)); },
      reports: () => window.DashRapports.racine(config.shop, Object.assign(o, tabs)),
      costs: () => window.DashFrais.racine(config.shop, o),
      // On a phone the price list and the till names are read; they are changed on a computer.
      products: () => window.DashProduits.racine(config.shop, Object.assign(o, tabs, { lecture: config.phone && ['tarifs', 'caisse'].includes(config.page) })),
      materials: purchases('matieres'),
      'supplier-orders': purchases('cmdfour'),
      stock: purchases('stock'),
      complaints: () => window.DashReclamations.racine(config.shop, Object.assign(o, tabs)),
      royalties: () => window.DashRedevances.racine(config.shop, Object.assign(o, { mobile: config.phone })),
      clients: () => clients(o, tabs),
      offers: () => offres(o),
      competitors: concurrents,
      competition: () => window.DashConcurrence.racine(config.shop, Object.assign(o, { mobile: config.phone, nomShop: host.dataset.shopName })),
      team: () => window.DashEquipe.racine(config.shop, Object.assign(o, { onOnglet, onglet: { schedule: 'planning', attendance: 'pointages' }[config.page] || 'resp', date: config.date, liste: config.page === 'employees' })),
      marketing: () => {
        const suite = window.DashCampagnes.racine(config.shop, Object.assign({}, o, { mode: config.page }));
        return config.page === 'campagnes' ? window.DashCalendrier.racine(config.shop, Object.assign(o, { assets: config.assets, suite })) : suite;
      },
      'order-form': () => window.DashBon.racine(config.shop, Object.assign(o, { assets: config.assets, logo: config.logo })),
      cards: () => window.DashCartes.racine(config.shop, Object.assign(o, { assets: config.assets, logo: config.logo, aide: config.urls.aide })),
      webshop: () => boutique(o, tabs),
      support: () => window.DashAssistance.racine(config.shop, Object.assign(o, tabs, config.page === 'nouvelle' && { intention: { onglet: 'demandes', nouvelle: true } })),
      settings: () => {
        const q = tabs.intention;
        return window.DashReglages.racine(config.shop, Object.assign(o, tabs, { modele: config.model, lienBoite: config.urls.boite, lienWebshop: config.urls.boutique ? config.urls.boutique + '#ws-mail' : null, cleBoite: config.mailbox, retour: q.abo === 'retour' ? { session: q.session_id } : null }));
      },
      figures: () => figures(o, config.page),
      growth: () => croissance(o),
      analysis: () => window.DashAnalyse.racine(config.shop, o),
      qr: () => window.DashQr.racine(config.shop, Object.assign(o, { assets: config.assets })),
      tasks: () => window.DashTaches.racine(config.shop, Object.assign(o, { nomShop: host.dataset.shopName })),
      'action-plan': () => window.DashPlanAction.racine(),
      loyalty: () => window.DashFidelite.racine(config.shop, Object.assign(o, { onglet: config.page, tabs: config.tabs, nomShop: host.dataset.shopName })),
      promotions: () => window.DashPromotions.racine(config.shop, o),
      mailbox: () => window.DashBoite.racine(config.shop, Object.assign(o, { nomShop: host.dataset.shopName, lienPied: config.urls.pied })),
      previews: () => window.DashApercus.racine(config.page, config.urls),
      phone: () => window.DashTelephone.racine(config.shop, Object.assign(o, { onglet: config.page, nomShop: host.dataset.shopName })),
      briefing: () => window.DashBriefing.racine(config.shop, Object.assign(o, { nomShop: host.dataset.shopName, logo: config.logo })),
    }[config.screen];
    host.querySelector('[data-sd-screen]').replaceChildren(screen());
    if (config.phone && config.screen !== 'phone') { window.DashTelephone.cadre(host.dataset.title); }
    if (config.new) { host.querySelector('[data-act="nouvelle"]')?.click(); }
  });
})();
