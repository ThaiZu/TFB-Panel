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

  /** The confirmation window of the screens, in place of window.confirm(). Escape, Cancel or a click beside it: no. */
  function confirmer(o) {
    return new Promise(done => {
      const before = document.activeElement, el = document.createElement('div');
      el.className = 'confirm dash-fen';
      el.innerHTML = `<div class="confirm__box card" role="dialog" aria-modal="true" aria-label="${esc(o.titre)}">
        <h3>${esc(o.titre)}</h3>${o.texte ? `<p>${esc(o.texte)}</p>` : ''}
        <div class="confirm__actions"><button type="button" class="btn btn--ghost" data-fen="non">Annuler</button><button type="button" class="btn ${o.danger ? 'confirm__danger' : 'btn--primary'}" data-fen="oui">${esc(o.ok || 'Confirmer')}</button></div></div>`;
      const close = v => { document.removeEventListener('keydown', key, true); el.remove(); if (before && before.isConnected) { before.focus(); } done(v); };
      const key = ev => {
        if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); close(false); return; }
        if (ev.key !== 'Tab') { return; }
        const b = [...el.querySelectorAll('button')], i = b.indexOf(document.activeElement);
        ev.preventDefault(); b[(i + (ev.shiftKey ? b.length - 1 : 1)) % b.length].focus();
      };
      el.addEventListener('click', ev => {
        const b = ev.target.closest('[data-fen]');
        if (ev.target === el || b) { close(!!b && b.dataset.fen === 'oui'); }
      });
      document.addEventListener('keydown', key, true);
      host.append(el);
      el.querySelector('[data-fen="oui"]').focus();
    });
  }

  window.DashTfb = {
    client, confirmer, esc, maj, fetch: request, host,
    entetes: headers,
    etat: () => ({ connecte: true, expireSession: null }),
    ouvrir: signIn,
    oublier() {},
    /** Addresses of Panel pages the screens link to, and of the barcode reader. */
    adresses: config.urls, lecteur: config.reader,
  };

  /** Links between the screens: each one is a page of the Panel. */
  function aller(vue, id) {
    const url = config.urls[vue];
    if (!url) { return; }
    // Caisse: which corrections to show; the till checks these values itself.
    const objet = id && typeof id === 'object';
    const suite = objet && vue !== 'caisse' ? '?' + new URLSearchParams(id) : vue === 'tournees' && id ? '&route=' + encodeURIComponent(id) : vue === 'caisse' && id ? '?' + new URLSearchParams(id) : '';
    window.location.href = url + suite;
  }

  /** A tab of the screen is a page of the Panel: its address follows, so a reload or a shared link opens the same tab. */
  function onOnglet(onglet) {
    const url = config.tabs[onglet];
    if (url && new URL(url, window.location.href).pathname !== window.location.pathname) { window.history.replaceState(null, '', url); }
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
      production: () => window.DashProdTfb.racine(config.shop, Object.assign(o, { onglet: config.page })),
      till: () => window.DashCaisse.racine(config.shop, Object.assign(o, tabs)),
      invoices: () => window.DashFactures.racine(config.shop, Object.assign(o, tabs)),
      reports: () => window.DashRapports.racine(config.shop, Object.assign(o, tabs)),
      costs: () => window.DashFrais.racine(config.shop, o),
      products: () => window.DashProduits.racine(config.shop, Object.assign(o, tabs)),
      materials: purchases('matieres'),
      'supplier-orders': purchases('cmdfour'),
      stock: purchases('stock'),
      complaints: () => window.DashReclamations.racine(config.shop, Object.assign(o, tabs)),
      royalties: () => window.DashRedevances.racine(config.shop, o),
    }[config.screen];
    host.querySelector('[data-sd-screen]').replaceChildren(screen());
    if (config.new) { host.querySelector('[data-act="nouvelle"]')?.click(); }
  });
})();
