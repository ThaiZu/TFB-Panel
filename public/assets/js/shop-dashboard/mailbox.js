/* The mailbox of the shop: folders, list, e-mail, writing with an offer or an invoice (/mailbox).
   Ported from the shop dashboard (consultant_BO: panel/public/dashboard/boite.js). The password is sent once and never kept
   here, nor any e-mail; the HTML of an e-mail is cleaned by the server and shown in a frame that is a stranger to the Panel. */
(function () {
  'use strict';
  const { esc, host } = window.DashTfb;
  const API = '/dashboard/boite';
  const ROLES = { inbox: 'Réception', drafts: 'Brouillons', sent: 'Envoyés', archive: 'Archives', junk: 'Indésirables', trash: 'Corbeille' };
  /** The kinds the server sorts the inbox into (services/ShopDashboard/mail_sorting.php). */
  const GENRES = [['', 'Tous'], ['personnes', 'Personnes'], ['commandes', 'Commandes'], ['factures', 'Factures'], ['notifications', 'Notifications'], ['pubs', 'Publicités']];
  const LOT_MAX = 3000;
  /** What can be done with the chosen e-mails, by folder; and how it is said, for one and for several. */
  const GESTES = { archiver: ['Archiver', 'Archivé', 'archivés'], corbeille: ['Corbeille', 'Mis à la corbeille', 'mis à la corbeille'], spam: ['Spam', 'Mis dans les indésirables', 'mis dans les indésirables'], reception: ['Remettre', 'Remis en réception', 'remis en réception'],
    lu: ['Lu'], nonlu: ['Non lu'], deplacer: ['Déplacer', 'Déplacé', 'déplacés'], effacer: ['Effacer', 'Effacé', 'effacés'] };
  const LOTS = { archive: ['reception', 'corbeille', 'spam', 'lu', 'nonlu', 'deplacer'], junk: ['reception', 'corbeille', 'effacer', 'lu', 'nonlu', 'deplacer'], trash: ['reception', 'archiver', 'effacer', 'lu', 'nonlu', 'deplacer'],
    sent: ['archiver', 'corbeille', 'deplacer'], drafts: ['archiver', 'corbeille', 'deplacer'], '': ['archiver', 'corbeille', 'spam', 'lu', 'nonlu', 'deplacer'] };
  const FILES_MAX = 15e6;
  const DESSINS = { inbox: 'M3 13h5l1.5 3h5L16 13h5M3 13l3-8h12l3 8v6H3z', drafts: 'M4 20l1-4L16 5l3 3L8 19zM14 7l3 3', sent: 'M21 3L10 14M21 3l-7 18-4-7-7-4z', archive: 'M3 4h18v4H3zM5 8v12h14V8M10 12h4', junk: 'M12 3l9 16H3zM12 10v4M12 16.500v.010', trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5' };
  const dessin = role => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${DESSINS[role]}"/></svg>`;
  const CLIP = '<svg viewBox="0 0 24 24" role="img" aria-label="avec pièce jointe"><path d="m21 11-9 9a6 6 0 0 1-8.5-8.5l9-9a4 4 0 0 1 5.700 5.700l-9 9a2 2 0 0 1-2.900-2.900l8.300-8.200"/></svg>';

  const two = n => String(n).padStart(2, '0');
  const eur = v => new Intl.NumberFormat('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v || 0).replace(/[   ]/g, ' ') + ' €';
  const jour = s => /^\d{4}-\d{2}-\d{2}/.test(s || '') ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : '';
  const poids = n => n < 1024 ? n + ' o' : n < 1e6 ? Math.round(n / 1000) + ' Ko' : (n / 1e6).toFixed(1).replace('.', ',') + ' Mo';
  const plat = s => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const nomDe = a => a ? a.nom || a.adresse : '';
  /** An address as it is typed: a name with a comma needs its quotes. */
  const adr = a => !a ? '' : !a.nom ? a.adresse : (/[,;<>@"()]/.test(a.nom) ? '"' + a.nom.replace(/["\\]/g, '') + '"' : a.nom) + ' <' + a.adresse + '>';
  const sansPrefixe = s => String(s || '').replace(/^\s*((re|tr|fw|fwd|réf)\s*:\s*)+/i, '');
  function quand(iso) {
    if (!iso) { return ''; }
    const d = new Date(iso), n = new Date();
    if (d.toDateString() === n.toDateString()) { return two(d.getHours()) + ':' + two(d.getMinutes()); }
    return d.toLocaleDateString('fr-BE', Object.assign({ day: 'numeric', month: 'short' }, d.getFullYear() !== n.getFullYear() && { year: 'numeric' }));
  }
  const quandLong = iso => { const d = new Date(iso); return d.toLocaleDateString('fr-BE', { day: 'numeric', month: 'long', year: 'numeric' }) + ' à ' + two(d.getHours()) + ':' + two(d.getMinutes()); };

  const st = {
    shop: null, api: '', nomShop: '', el: null, etat: null, erreur: null, saisie: '',
    dossier: 'INBOX', q: '', page: 1, liste: null, listeErr: null, nListe: 0, nEtat: 0, nTri: 0,
    genre: '', tri: null,  // the kind on screen, and the unread e-mails of each
    coches: new Set(), tout: null, rang: null, maj: false, panneau: '',  // the e-mails that are chosen, or all of them {dernier, total, n}; what is asked about them
    uid: null, msg: null, msgErr: null, nMsg: 0, images: false, occupe: false,
    volet: 'liste',        // on a narrow screen: « liste » or « lire »
    ecrit: null,           // the e-mail being written; it survives a look at another e-mail or a closed mailbox
    surEcrit: false,       // is it the one on the right?
    modeles: null, note: null,
    carnet: null, nCarnet: 0,   // the address book open under « À » or « Cc », and the search it waits for
    carnetVus: new Map(),  // what the server said for the searches already made, while the page lives
    boite: '',             // the address this page works on; the server refuses to act on another one
    lien: '',              // in the settings: the page of the mailbox; there, only opening and closing
    lienPied: '',          // Réglages › Pied des e-mails, said when no footer goes with what is written
    cadre: null,           // the frame of the e-mail that is open, and its word of recognition
  };
  const net = () => {
    const c = window.DashTfb.client(st), avec = x => Object.assign({ boite: st.boite }, x);
    return { get: (p, prm) => c.get(p, p.startsWith(API + '/') ? avec(prm) : prm), post: (p, corps) => c.post(p, avec(corps)) };
  };
  const $ = s => st.el.querySelector(s);
  const dossier = () => (st.etat && st.etat.dossiers.find(d => d.brut === st.dossier)) || null;
  const nomDossier = d => d ? ROLES[d.role] || d.nom : ROLES.inbox;
  const parRole = role => st.etat && st.etat.dossiers.find(d => d.role === role);

  /** An error of the server: a mailbox that is closed goes back to its password, anything else is said where it happened. */
  function rate(e) {
    if (e.code === 401 && e.corps && e.corps.etat) { fermee(e.corps.etat === 'refusee' ? e.message : 'La boîte s’est refermée : tapez son mot de passe.'); return null; }
    if (e.code === 409 && e.corps && e.corps.etat === 'autre') { st.etat = null; rendre(); chargerEtat(); return null; }
    return e.message || 'Pas de réponse : vérifiez la connexion.';
  }
  function fermee(message) {
    st.etat = Object.assign(st.etat || {}, { ouverte: false, dossiers: [] });
    Object.assign(st, { liste: null, listeErr: null, uid: null, msg: null, msgErr: null, erreur: message || null, volet: 'liste', note: null });
    st.nListe++; st.nMsg++; vider();
    rendre();
  }

  /* Reading */
  function chargerEtat(discret) {
    const n = ++st.nEtat;
    return net().get(API).then(d => {
      if (discret && n !== st.nEtat) { return; }   // an older answer that comes last would bring old figures back
      if (!d.ouverte) { if (!discret || (st.etat && st.etat.ouverte)) { st.etat = d; fermee(d.erreur); } return; }
      const autre = st.boite !== '' && st.boite !== d.adresse, avant = st.etat && st.etat.ouverte && !autre;
      if (discret && d.erreur) { return; }
      st.etat = d; st.erreur = d.erreur || null; st.boite = d.adresse;
      if (autre) { changer(); }
      if (!avant) { rendre(); if (st.lien) { if (document.activeElement === document.body) { const a = $('a'); if (a) { a.focus(); } } } else if (!d.erreur) { chargerListe().then(() => { if (document.activeElement === document.body) { viser(); } }).then(chargerTri); } } else { rendreDossiers(); rendreTri(); }
    }).catch(e => { if (discret) { return; } st.erreur = rate(e); if (st.erreur) { rendre(); } });
  }
  /** Another mailbox than before: its numbers of e-mails mean nothing here, only the words of the draft stay. */
  function changer() {
    const w = st.ecrit;
    Object.assign(st, { dossier: 'INBOX', q: '', page: 1, genre: '', tri: null, liste: null, listeErr: null, uid: null, msg: null, msgErr: null, volet: 'liste', surEcrit: false, note: { ok: false, texte: 'La boîte ouverte est maintenant ' + st.boite + '.' } });
    st.nListe++; st.nMsg++; vider();
    if (w) { w.note = { ok: false, texte: 'Cet e-mail partira de ' + st.boite + (w.transfert ? ', sans l’e-mail d’origine.' : '.') }; w.reponse = w.transfert = null; }
  }
  function chargerListe(discret) {
    const n = ++st.nListe, prm = { dossier: st.dossier, page: st.page };
    if (st.q) { prm.q = st.q; }
    if (st.genre) { prm.tri = st.genre; }
    if (!discret) { st.liste = null; st.listeErr = null; vider(); rendreListe(); }
    return net().get(API + '/messages', prm).then(d => { if (n === st.nListe) {
      const fin = Math.max(1, Math.ceil(d.total / d.parPage));
      if (!d.messages.length && fin < st.page) { st.page = fin; return chargerListe(discret); }   // the last page has gone
      st.liste = d; st.listeErr = null; for (const u of st.coches) { if (!ligne(u)) { st.coches.delete(u); } } rendreListe(); } })
      .catch(e => { if (n !== st.nListe) { return; } const t = rate(e); if (t && !discret) { st.listeErr = t; rendreListe(); } });
  }
  const triable = () => { const d = dossier(); return !!d && d.role === 'inbox'; };
  /** The figures of the tiles. The first time, the server reads the headers of the inbox: the list does not wait for it. */
  function chargerTri() {
    if (!triable()) { return; }
    const b = st.boite, n = ++st.nTri;
    net().get(API + '/tri', { dossier: st.dossier }).then(d => { if (b === st.boite && n === st.nTri) { st.tri = d; rendreTri(); } }).catch(rate);
  }
  /** One e-mail read, or unread again: its tile follows. */
  function compter(l, n) { if (st.tri && l && triable() && l.genre in st.tri.nonLus) { st.tri.nonLus[l.genre] = Math.max(0, st.tri.nonLus[l.genre] + n); } rendreTri(); }
  function trier(genre) { st.genre = genre; st.page = 1; chargerListe(); }
  function ouvrirDossier(brut) {
    Object.assign(st, { dossier: brut, q: '', page: 1, genre: '', uid: null, msg: null, msgErr: null, volet: 'liste', note: null });
    st.nMsg++; vider(); rendreNote();
    if (!st.ecrit) { st.surEcrit = false; }
    $('[name="q"]').value = '';
    rendreDossiers(); rendreTri(); rendreDroite(); chargerListe(); chargerTri();
  }
  function ouvrirMessage(uid) {
    const n = ++st.nMsg;
    Object.assign(st, { uid, msg: null, msgErr: null, images: false, surEcrit: false, volet: 'lire', note: null });
    rendreNote(); rendreListe(); rendreDroite();
    net().get(API + '/message', { dossier: st.dossier, uid }).then(d => {
      if (n !== st.nMsg) { return; }
      st.msg = d;
      const l = ligne(uid), f = dossier();
      if (l && !l.lu) { l.lu = true; if (f && f.nonLus > 0) { f.nonLus--; } compter(l, -1); rendreListe(); rendreDossiers(); }
      if (st.surEcrit) { return; }   // meanwhile an e-mail is being written: it keeps the screen
      rendreDroite();
      const h = $('.bal-lire h2'); if (h) { h.focus(); }
    }).catch(e => { if (n !== st.nMsg) { return; } const t = rate(e); if (t) { st.msgErr = t; if (!st.surEcrit) { rendreDroite(); } } });
  }
  const ligne = uid => st.liste && st.liste.messages.find(m => m.uid === uid);

  /* Several e-mails at once */
  function vider() { st.coches.clear(); st.tout = null; st.rang = null; st.panneau = ''; }
  const coche = uid => st.tout ? uid <= st.tout.dernier : st.coches.has(uid);
  const combien = () => st.tout ? st.tout.n : st.coches.size;
  function cocher(uid, oui, maj) {
    const L = st.liste.messages.map(m => m.uid);
    if (st.tout) { L.filter(coche).forEach(u => st.coches.add(u)); st.tout = null; }
    const a = maj && st.rang != null ? L.indexOf(st.rang) : -1, b = L.indexOf(uid);
    (a < 0 ? [uid] : L.slice(Math.min(a, b), Math.max(a, b) + 1)).forEach(u => { if (oui) { st.coches.add(u); } else { st.coches.delete(u); } });
    st.rang = uid; if (!st.coches.size) { st.panneau = ''; }
    rendreChoisis();
  }
  function panneau(p) { st.panneau = p; rendreTri(); const c = $(p ? '.bal-tri :is(select,.btn)' : '.bal-tri [data-lot]:not(:disabled)'); if (c) { c.focus(); } }
  /** What was done, and the way back when the server told where the e-mails went. */
  function dire(action, r, de) {
    const [, un, plusieurs] = GESTES[action];
    st.note = !un ? null : { ok: true, texte: (r.n > 1 ? r.n + ' e-mails ' + plusieurs : un) + (r.cree && ['archiver', 'deplacer'].includes(action) ? ', dans un nouveau dossier.' : '.'),
      retour: r.vers && r.uids && r.uids.length ? { action: 'deplacer', dossier: r.vers, uids: r.uids, vers: de } : null };
  }
  function lot(action, plus) {
    if (st.occupe || !combien()) { return; }
    const de = st.dossier, tout = st.tout, uids = tout ? null : [...st.coches], part = !['lu', 'nonlu'].includes(action);
    occuper(true);
    net().post(API + '/geste', Object.assign({ action, dossier: de }, uids ? { uids } : { tout: { q: st.q, tri: st.genre, dernier: tout.dernier, total: tout.total } }, plus)).then(r => {
      const chez = st.dossier === de, touche = u => (uids || r.pris || []).includes(u);
      if (chez && st.liste) {
        const L = st.liste.messages;
        if (part) {
          if (st.uid && touche(st.uid)) { st.nMsg++; Object.assign(st, { uid: null, msg: null, msgErr: null }); if (!st.surEcrit) { st.volet = 'liste'; rendreDroite(); } }
          st.liste.messages = L.filter(m => !touche(m.uid)); st.liste.total = Math.max(0, st.liste.total - r.n);
          if (!st.liste.messages.length) { st.page = uids && st.page > 1 ? st.page - 1 : 1; }
        } else { L.filter(m => touche(m.uid)).forEach(m => { m.lu = action === 'lu'; }); }
        vider();
      }
      dire(action, r, de); occuper(false); rendreNote(); suivre(chez);
      if (chez) { reprendreMain(); }
    }).catch(e => {
      if (e.code === 422) { raterGeste(e); return; }   // nothing was tried: the name of a folder to correct
      vider(); raterGeste(e); if (st.etat && st.etat.ouverte) { suivre(st.dossier === de); }   // perhaps done all the same: nothing stays chosen, the list tells
    });
  }
  function raterGeste(e) { occuper(false); const t = rate(e); if (t) { st.note = { ok: false, texte: t }; rendreNote(); } }
  /** The cursor goes to the list, unless the shop is already writing or searching. */
  function reprendreMain() { const f = document.activeElement; if (!f || f === document.body) { viser(); } }
  /** After a gesture: the list at once, then the figures of the server. */
  function suivre(chez) { if (chez) { rendreListe(); chargerListe(true); } chargerEtat(true).then(chargerTri); }
  function defaire() {
    const n = st.note && st.note.retour; if (!n || st.occupe) { return; }
    occuper(true);
    net().post(API + '/geste', n).then(() => { st.note = { ok: true, texte: 'Annulé.' }; occuper(false); rendreNote(); suivre([n.vers, n.dossier].includes(st.dossier)); reprendreMain(); }).catch(raterGeste);
  }

  /** Read, unread, archive, bin: one e-mail, the one that is open. */
  function geste(action) {
    const m = st.msg; if (!m || st.occupe) { return; }
    occuper(true);
    net().post(API + '/geste', { action, dossier: m.dossier, uids: [m.uid] }).then(r => {
      occuper(false);
      // The shop may have moved on: another folder, another e-mail, a draft. Then only the list and the figures follow.
      const chez = st.dossier === m.dossier, ouvert = chez && st.uid === m.uid, ici = ouvert && !st.surEcrit;
      const L = chez && st.liste ? st.liste.messages : [], i = L.findIndex(x => x.uid === m.uid), f = st.etat.dossiers.find(d => d.brut === m.dossier);
      if (action === 'nonlu') { if (L[i]) { L[i].lu = false; } if (f && f.nonLus != null) { f.nonLus++; } compter(L[i], 1); } else if (i >= 0) { L.splice(i, 1); st.liste.total--; }
      const suivant = L[Math.min(Math.max(i, 0), L.length - 1)];
      if (ouvert) { Object.assign(st, { uid: null, msg: null }); }
      if (chez && action !== 'nonlu') {
        if (st.tout && i >= 0) { st.tout.n = Math.min(--st.tout.total, LOT_MAX); } else if (st.tout) { vider(); }   // not on this page: chosen or not, nobody can tell
        if (st.coches.delete(m.uid) && !st.coches.size) { st.panneau = ''; }
      }
      dire(action, r, m.dossier);
      if (ici) { st.volet = 'liste'; }
      rendreNote(); rendreDossiers(); rendreListe();
      if (ici) { rendreDroite(); viser(action === 'nonlu' ? m.uid : suivant && suivant.uid); }
      if (r.cree) { chargerEtat(true); }
      if (chez && action !== 'nonlu' && st.liste && (!L.length || st.liste.total > L.length)) { if (!L.length && st.page > 1) { st.page--; } chargerListe(true); }
    }).catch(raterGeste);
  }
  function occuper(oui) { st.occupe = oui; st.el.querySelectorAll('.bal-gestes button, .bal-avis button, .bal-choisir :is(input,button), [data-coche]').forEach(b => { b.disabled = oui; }); rendreTri(); }
  function viser(uid) { const b = (uid && $(`[data-uid="${uid}"]`)) || $('[data-uid]') || $('[data-bal="ecrire"]'); if (b) { b.focus(); } }

  /* Writing */
  function citation(m, entete) {
    let t = String(m.texte || '').trim();
    if (t.length > 20000) { t = t.slice(0, 20000) + '\n[…]'; }
    return '\n\n' + entete + '\n' + t.split('\n').map(l => '> ' + l).join('\n');
  }
  /** What the shop typed itself: all that stands above the first line of the quotation. */
  const propre = w => { const i = w.cite ? w.texte.indexOf(w.cite) : -1; return i < 0 ? w.texte : w.texte.slice(0, i).replace(/\n{1,2}$/, ''); };
  const mots = w => [w.a, w.cc, w.objet, w.texte].join('\u0000');
  const entamee = w => !!w && (mots(w) !== w.debut || w.pieces.length > 0 || !!w.offre || !!w.facture);
  const abandonner = () => st.ecrit && st.ecrit.envoi ? (st.note = { ok: false, texte: 'Un e-mail est en train de partir : patientez.' }, rendreNote(), Promise.resolve(false)) : !entamee(st.ecrit) ? Promise.resolve(true)
    : window.DashTfb.confirmer({ titre: 'Abandonner l’e-mail en cours ?', texte: 'Ce que vous avez écrit sera perdu.', ok: 'Abandonner', danger: true });
  function ecrire(quoi) {
    const m = st.msg;
    abandonner().then(oui => {
      if (!oui) { return; }
      const w = { a: '', cc: '', objet: '', texte: '', pieces: [], offre: null, facture: null, reponse: null, transfert: null, nom: '', origine: '', cite: '', debut: '', ccOuvert: false, choix: null, modele: null, objetModele: '', deOffre: {}, envoi: false, note: null };
      if (quoi !== 'neuf' && m) {
        const qui = m.repondreA || m.de, ref = { dossier: m.dossier, uid: m.uid };
        w.origine = sansPrefixe(m.objet);
        if (quoi === 'transferer') {
          Object.assign(w, { objet: 'Tr: ' + w.origine, transfert: ref, texte: citation(m, '---------- E-mail transféré ----------\nDe : ' + adr(m.de) + '\nObjet : ' + m.objet + '\n') });
        } else {
          const vus = [m.moi, (qui || {}).adresse], autres = [...m.a, ...m.cc].filter(x => !vus.includes(x.adresse) && vus.push(x.adresse));
          // An answer to one's own e-mail goes to the people it was sent to.
          const aMoi = qui && qui.adresse === m.moi && m.a.length > 0;
          Object.assign(w, { a: aMoi ? m.a.map(adr).join(', ') : adr(qui), cc: quoi === 'tous' && !aMoi ? autres.map(adr).join(', ') : quoi === 'tous' ? m.cc.map(adr).join(', ') : '', objet: 'Re: ' + w.origine,
            reponse: ref, nom: (aMoi ? m.a[0].nom : qui && qui.nom) || '', texte: citation(m, (m.date ? 'Le ' + quandLong(m.date) + ', ' : 'Le message de ') + nomDe(m.de).replace(/\s+/g, ' ').slice(0, 200) + ' a écrit :') });
          w.ccOuvert = w.cc !== '';
        }
        w.cite = w.texte.slice(2).split('\n')[0];
      }
      w.debut = mots(w); w.pied = langueDe(w);
      Object.assign(st, { ecrit: w, surEcrit: true, volet: 'lire', note: null });
      rendreNote(); rendreListe(); rendreDroite();
      if (!st.modeles) { net().get(API + '/modeles').then(d => { st.modeles = d.modeles; if (st.ecrit && st.surEcrit) { $('[name="modele"]').innerHTML = optionsModeles(); } }).catch(rate); }
      const c = $(quoi === 'repondre' || quoi === 'tous' ? '[name="texte"]' : '[name="a"]');
      if (c) { c.focus(); if (c.name === 'texte') { c.setSelectionRange(0, 0); c.scrollTop = 0; } }
    });
  }
  const optionsModeles = () => '<option value="">Modèle…</option>' + (st.modeles || []).map(m => `<option value="${esc(m.id)}">${esc(m.nom)}</option>`).join('');

  /** The first name in « Marie Dupont » or « Dupont, Marie »; empty when it is not one. */
  function prenomDe(nom) {
    let n = String(nom || '').trim();
    if (n.includes(',')) { n = n.split(',')[1].trim() || n; }
    if (/^(famille|fam\.?|familie)\s+\S/i.test(n)) { return n; }
    const p = n.split(/\s+/)[0] || '';
    return p.length > 1 && !/\d|@|^(sa|sprl|srl|bv|nv|asbl|vzw|the|le|la|les|de|du)$/i.test(p) ? p : '';
  }
  /** A template with what is known. A number, a total or a day that is not known stays between braces, for the shop to type.
      What comes from the offer is noted in w.deOffre: another offer, or none, takes it back out. */
  function remplir(t, w) {
    const o = w.offre || {}, saisi = (String(w.a).match(/^\s*"?([^"<,;]+(?:,[^"<]+)?)"?\s*</) || [])[1], sien = !w.nom && !!o.id && (!saisi || w.a === w.deOffre.a);
    const v = { prenom: prenomDe(w.nom || saisi || (o.client && !o.client.b2b ? o.client.nom : (o.client || {}).contact)), nom: w.nom || saisi || '', objet: w.origine, magasin: (st.etat && st.etat.nom) || st.nomShop,
      offre: o.id ? String(o.id) : '', total: o.id ? eur(o.total) : '', jour: jour(o.jour) };
    return t.replace(/\{(prenom|nom|objet|magasin|offre|total|jour)\}/g, (x, k) => {
      if (v[k] && (['offre', 'total', 'jour'].includes(k) || (k === 'prenom' && sien))) { w.deOffre[k] = v[k]; }
      return v[k] || (k === 'prenom' || k === 'nom' ? '' : x);
    }).replace(/Bonjour ,/g, 'Bonjour,');
  }
  /** The texts of the draft, changed the same way: the subject and what the shop typed, never the quotation. */
  function refaire(w, f) {
    const avant = propre(w), apres = f(avant), garde = w.objet === w.objetModele;
    if (w.modele === avant.trim()) { w.modele = apres.trim(); }
    w.texte = apres + w.texte.slice(avant.length); w.objet = f(w.objet); if (garde) { w.objetModele = w.objet; }
    $('[name="texte"]').value = w.texte; $('[name="objet"]').value = w.objet; $('[name="a"]').value = w.a;
  }
  /** The offer leaves the draft with what it had filled in; a word that was changed since stays. */
  function oterOffre(w) {
    const { a, ...v } = w.deOffre, seul = x => new RegExp('(?<![\\p{L}\\d])' + x.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?![\\p{L}\\d])', 'gu');
    if (a && w.a === a) { w.a = ''; }
    w.offre = null; w.deOffre = {};
    refaire(w, t => Object.keys(v).reduce((r, k) => k === 'prenom' ? r.replace('Bonjour ' + v[k] + ',', 'Bonjour {prenom},') : r.replace(seul(v[k]), '{' + k + '}'), t));
  }
  /** French or Dutch, from the words typed, then from those of the e-mail answered. */
  function langueDe(w) {
    const n = (t, r) => (t.match(r) || []).length, sien = w.offre && w.offre.client.langue; if (sien === 'fr' || sien === 'nl') { return sien; }
    for (const t of [propre(w), w.cite ? w.texte : '']) {
      const nl = n(t, /\b(het|een|van|voor|wij|ik|niet|graag|bedankt|goedendag|goedemorgen|goedemiddag|beste|groeten|bestelling|jullie|zijn|dank)\b/gi), fr = n(t, /\b(le|la|les|des|une|et|pour|nous|vous|avec|pas|merci|bonjour|cordialement|commande|votre|est)\b/gi);
      if (nl !== fr) { return nl > fr ? 'nl' : 'fr'; }
    }
    return 'fr';
  }
  /** The language of the footer follows the text until it is chosen. */
  function suivreLangue(w) { const c = $('[name="pied"]'); if (c && !w.piedChoisi) { w.pied = c.value = langueDe(w); } }
  function appliquerModele(id) {
    const w = st.ecrit, m = (st.modeles || []).find(x => x.id === id); if (!m) { return; }
    const libre = propre(w).trim();
    (libre && libre !== w.modele ? window.DashTfb.confirmer({ titre: 'Remplacer votre texte par ce modèle ?', ok: 'Remplacer' }) : Promise.resolve(true)).then(oui => {
      if (!oui || st.ecrit !== w) { return; }
      const texte = remplir(m.corps, w);
      w.texte = texte + w.texte.slice(propre(w).length); w.modele = texte.trim();
      if (!w.reponse && !w.transfert && (!w.objet.trim() || w.objet === w.objetModele)) { w.objet = w.objetModele = remplir(m.objet, w); }
      $('[name="texte"]').value = w.texte; $('[name="objet"]').value = w.objet; $('[name="texte"]').focus(); suivreLangue(w);
    });
  }

  /** The list of offers or invoices to attach, under the button that asked for it. */
  function choisir(quoi) {
    const w = st.ecrit;
    if (w.choix && w.choix.quoi === quoi) { w.choix = null; rendreJoindre(); return; }
    w.choix = { quoi, q: '', an: new Date().getFullYear(), L: null, err: null };
    rendreJoindre(); lireChoix();
  }
  function lireChoix() {
    const w = st.ecrit, c = w.choix; c.L = null; c.err = null; rendreChoix();
    const an = c.an;
    (c.quoi === 'offre' ? net().get('/exploitation/offres-client').then(d => d.offres.filter(o => o.etat !== 'arch' && o.client && o.lignes.length))
      : net().get('/dashboard/factures/emises', { periode: an }).then(d => d.factures.slice().sort((a, b) => String(b.date).localeCompare(String(a.date)) || b.id - a.id)))
      .then(L => { if (w.choix === c && c.an === an) { c.L = L; rendreChoix(); } }).catch(e => { if (w.choix === c && c.an === an) { c.err = e.message; rendreChoix(); } });
  }
  function joindre(id) {
    const w = st.ecrit, c = w.choix, d = c.L.find(x => x.id === id); if (!d) { return; }
    if (c.quoi === 'offre' && w.offre) { oterOffre(w); }
    w[c.quoi] = d; w.choix = null;
    if (c.quoi === 'offre') {
      if (!w.a.trim() && d.client.email) { w.a = w.deOffre.a = adr({ nom: d.client.contact || d.client.nom, adresse: d.client.email }); }
      refaire(w, t => remplir(t, w));   // the words the template was waiting for
      suivreLangue(w);
    }
    rendreJoindre();
    const r = $(`[data-bal="retirer"][data-id="${c.quoi}"]`); if (r) { r.focus(); }
  }
  function lireFichiers(files) {
    const w = st.ecrit, L = [...files], dire = t => { w.note = { ok: false, texte: t }; rendreEnvoi(); };
    w.note = null;
    if (w.pieces.length + L.length > 10) { dire('10 fichiers au plus par e-mail.'); return; }
    if ([...w.pieces, ...L].reduce((s, f) => s + (f.taille || f.size || 0), 0) > FILES_MAX) { dire('Les pièces jointes dépassent 15 Mo.'); return; }
    Promise.all(L.map(f => new Promise((ok, ko) => {
      const r = new FileReader();
      r.onload = () => ok({ nom: f.name, type: f.type || 'application/octet-stream', taille: f.size, base64: String(r.result).split(',')[1] || '' });
      r.onerror = () => ko(new Error('« ' + f.name + ' » ne se lit pas.')); r.readAsDataURL(f);
    }))).then(P => { const vide = P.find(p => !p.base64); if (vide) { throw new Error('« ' + vide.nom + ' » est vide.'); } w.pieces.push(...P); if (st.ecrit === w && st.surEcrit) { rendreJoindre(); rendreEnvoi(); } })
      .catch(e => { if (st.ecrit === w && st.surEcrit) { dire(e.message); } });
  }

  function envoyer() {
    const w = st.ecrit; if (w.envoi) { return; }
    w.envoi = true; w.note = null; rendreEnvoi();
    net().post(API + '/envoyer', { a: w.a, cc: w.cc, objet: w.objet, texte: w.texte, reponse: w.reponse, transfert: w.transfert, offre: w.offre && w.offre.id, facture: w.facture && w.facture.id,
      langue: (w.offre && w.offre.client.langue) || 'fr', pieces: w.pieces.map(p => ({ nom: p.nom, type: p.type, base64: p.base64 })), pied: st.etat.pied ? w.pied : '', citation: w.texte.slice(propre(w).length) }).then(r => {
      const l = w.reponse && w.reponse.dossier === st.dossier && ligne(w.reponse.uid); if (l) { l.repondu = true; }
      const ici = st.ecrit === w && st.surEcrit;
      if (st.ecrit === w) { st.ecrit = null; st.surEcrit = false; }
      if (ici) { st.volet = st.uid ? 'lire' : 'liste'; }
      st.note = { ok: !r.avertissement, texte: r.avertissement || 'E-mail envoyé.' };
      rendreNote(); rendreListe();
      if (ici) { rendreDroite(); viser(st.uid); }
      const d = dossier(); if (d && d.role === 'sent') { chargerListe(true); } else if (!parRole('sent')) { chargerEtat(true); }
    }).catch(e => {
      w.envoi = false;
      if (e.corps && ['fermee', 'refusee', 'autre'].includes(e.corps.etat)) { rate(e); return; }
      // No answer, or an answer that is not the mailbox's: the e-mail may have left.
      const doute = e.corps && e.code !== 500 ? !!e.corps.incertain : !e.code || e.code < 400 || e.code >= 500;
      w.note = { ok: false, doute, texte: e.corps && e.corps.incertain ? e.message : doute ? 'L’e-mail est peut-être parti : regardez dans Envoyés avant de le renvoyer.' : e.code === 413 && !e.corps ? 'Les pièces jointes sont trop lourdes.' : e.message };
      if (st.ecrit === w && st.surEcrit) { rendreEnvoi(); } else { st.note = { ok: false, texte: w.note.texte }; rendreNote(); }
    });
  }
  function quitterEcrit() {
    abandonner().then(oui => { if (!oui) { return; } Object.assign(st, { ecrit: null, surEcrit: false, volet: st.uid ? 'lire' : 'liste' }); rendreListe(); rendreDroite(); viser(st.uid); });
  }

  /* Drawing: each part on its own, so that what is being typed stays under the fingers */
  const refus = (texte, quoi) => `<div class="bal-refus"><p class="error">${esc(texte)}</p><button type="button" class="btn" data-bal="${quoi}">Relire</button></div>`;
  function vueOuvrir() {
    return `<form class="card bal-porte" data-bal-form="ouvrir"><h2>Ouvrir la boîte mail</h2>
      <label><span class="field-label">Adresse</span><input class="input" type="email" name="adresse" required autocomplete="username" value="${esc(st.saisie || st.etat.adresse || '')}"></label>
      <label><span class="field-label">Mot de passe de la boîte</span><input class="input" type="password" name="motDePasse" required autocomplete="off"></label>
      <button type="button" class="linklike bal-voir" data-bal="voir">Voir</button>
      <p class="error" role="alert">${esc(st.erreur || '')}</p><p class="muted bal-serveur"></p>
      <button type="submit" class="btn btn--primary">Ouvrir</button>
      <p class="muted">Il reste chiffré sur cet appareil pendant 30 jours.${st.ecrit ? ' Votre e-mail en cours vous attend.' : ''}</p></form>`;
  }
  /* In the settings: what this server still needs, step by step, then an e-mail to oneself. */
  function chargerService() {
    st.service = null; st.serviceErr = null; rendreService();
    return net().get(API + '/service').then(d => {
      st.service = d;
      if (d.cle && !st.cle) { st.cle = true; rendre(); chargerEtat(); } else { rendreService(); }
    }).catch(e => { st.serviceErr = e.message || 'Pas de réponse : vérifiez la connexion.'; rendreService(); });
  }
  function rendreService() {
    const S = st.service, ouverte = !!(st.etat && st.etat.ouverte && !st.erreur), lu = !S && !st.serviceErr;
    const etape = (nom, detail, ok, oui, non) => `<li><b>${nom}</b><span class="muted">${esc(detail)}</span><span class="bal-fait${ok ? ' is-ok' : ''}">${ok === null ? '…' : ok ? oui : non}</span></li>`;
    const fermes = S ? [S.lecture, S.envoi].filter(x => !x.ok).map(x => x.serveur) : [];
    const suite = fermes.length ? 'À autoriser par TF Buddy sur le serveur du Panel : ' + fermes.join(' et ') + '.' : S && !S.cle ? 'La clé se crée toute seule à la prochaine mise en ligne du Panel.' : '';
    st.elService.innerHTML = `<h2>Mise en service</h2><ul class="bal-etapes">${etape('Lecture des e-mails', S ? S.lecture.serveur : '', S ? S.lecture.ok : null, 'Joignable', 'Ne répond pas')}${etape('Envoi des e-mails', S ? S.envoi.serveur : '', S ? S.envoi.ok : null, 'Joignable', 'Ne répond pas')}${etape('Clé du serveur', '', S ? S.cle : null, 'Posée', 'Manque')}${etape('Boîte du magasin', ouverte ? st.etat.adresse : '', S || ouverte ? ouverte : null, 'Ouverte', 'À ouvrir')}${confirmations(S && S.confirmations)}</ul>
      ${suite ? `<p class="muted">${esc(suite)}</p>` : ''}<p class="${st.essai && st.essai.ok ? '' : 'error'}" role="status">${esc(st.serviceErr || (st.essai ? st.essai.texte : ''))}</p>
      <div class="bal-actions"><button type="button" class="btn${lu ? ' is-busy' : ''}" data-bal="verifier"${lu ? ' disabled' : ''}>Vérifier</button>${ouverte ? `<button type="button" class="btn${st.essaiEnvoi ? ' is-busy' : ''}" data-bal="essayer"${st.essaiEnvoi ? ' disabled' : ''}>M’envoyer un e-mail d’essai</button>` : ''}</div>`;
  }
  /* The confirmations of the webshop leave from their own setting, in the webshop screen: said here, changed there. */
  function confirmations(C) {
    if (!C) { return ''; }
    const lien = st.lienWebshop && C.ok !== null ? `<a href="${esc(st.lienWebshop)}">${C.ok ? 'Actives' : 'À régler'}</a>` : C.ok === null ? 'Pas lues' : C.ok ? 'Actives' : 'À régler';
    return `<li><b>Confirmations du webshop</b><span class="muted">${esc(C.adresse)}</span><span class="bal-fait${C.ok ? ' is-ok' : ''}">${lien}</span></li>`;
  }
  function essayer() {
    const a = st.etat.adresse; st.essai = null; st.essaiEnvoi = true; rendreService();
    net().post(API + '/envoyer', { a, objet: 'Essai de la boîte mail', texte: 'Cet e-mail d’essai part des paramètres du Panel. S’il arrive, l’envoi et la lecture fonctionnent.' })
      .then(r => { st.essai = { ok: !r.avertissement, texte: r.avertissement || 'Envoyé à ' + a + '. Il arrive dans « Lire les e-mails ».' }; })
      .catch(e => { const t = rate(e); if (t) { st.essai = { ok: false, texte: t }; } })
      .finally(() => { st.essaiEnvoi = false; rendreService(); });
  }

  function rendre() {
    if (!st.lien) { dessiner(); return; }
    if (st.cle) { dessiner(); } else { st.el.innerHTML = ''; }
    if (!(st.etat && st.etat.ouverte)) { st.essai = null; }
    st.el.append(st.elService); rendreService();
  }
  function dessiner() {
    if (!st.etat) { st.el.innerHTML = st.erreur ? `<div class="card">${refus(st.erreur, 'relire-etat')}</div>` : '<div class="cai-vide card">Lecture de la boîte…</div>'; return; }
    if (!st.etat.ouverte) {
      st.el.innerHTML = vueOuvrir();
      $(st.etat.adresse || st.saisie ? '[name="motDePasse"]' : '[name="adresse"]').focus({ preventScroll: true });
      return;
    }
    if (st.erreur) { st.el.innerHTML = `<div class="card">${refus(st.erreur, 'relire-etat')}<button type="button" class="linklike" data-bal="fermer">Fermer la boîte</button></div>`; return; }
    if (st.lien) {
      st.el.innerHTML = `<section class="card bal-porte"><h2>${esc(st.etat.adresse)}</h2><p class="muted">Ouverte sur cet appareil, avec votre compte.</p>
        <a class="btn btn--primary" href="${esc(st.lien)}">Lire les e-mails</a><button type="button" class="btn" data-bal="fermer">Fermer la boîte</button></section>`;
      return;
    }
    st.el.innerHTML = `<div class="bal-tete"><button type="button" class="btn btn--primary" data-bal="ecrire">Écrire</button><nav class="pco-bascule bal-dossiers" aria-label="Dossiers"></nav><span class="bal-reprise"></span>
        <span class="muted bal-adresse">${esc(st.etat.adresse)}</span><button type="button" class="btn" data-bal="fermer">Fermer la boîte</button></div>
      <div class="bal-avis"><p class="bal-note" role="status"></p></div>
      <div class="bal">
        <section class="card bal-liste" aria-label="E-mails"><form class="bal-q" role="search" data-bal-form="chercher"><input class="input" type="search" name="q" aria-label="Chercher dans ce dossier" placeholder="Chercher…" maxlength="120" value="${esc(st.q)}"><button type="submit" class="btn">Chercher</button></form><div class="bal-tri" role="group" aria-label="Trier et ranger"></div><div class="bal-choisir"></div><div class="bal-lignes"></div></section>
        <section class="card bal-droite" aria-label="E-mail ouvert"></section></div>`;
    rendreNote(); rendreDossiers(); rendreTri(); rendreListe(); rendreDroite();
  }
  function rendreNote() { const p = $('.bal-note'); if (p) { p.textContent = st.note ? st.note.texte : ''; p.classList.toggle('error', !!st.note && !st.note.ok); const b = p.parentNode.querySelector('button'); if (b) { b.remove(); } if (st.note && st.note.retour) { p.insertAdjacentHTML('afterend', '<button type="button" class="btn btn--sm" data-bal="defaire">Annuler</button>'); } } }
  function rendreDossiers() {
    const n = $('.bal-dossiers'); if (!n) { return; }
    const garde = n.contains(document.activeElement), D = st.etat.dossiers, autres = D.filter(d => !d.role), ici = d => d.brut === st.dossier;
    n.innerHTML = D.filter(d => d.role).map(d => `<button type="button" class="${ici(d) ? 'is-on' : ''}" data-dossier="${esc(d.brut)}"${ici(d) ? ' aria-current="true"' : ''}>${dessin(d.role)}<span>${esc(nomDossier(d))}</span>${d.nonLus ? `<em>${d.nonLus}<span class="bal-dit"> non lus</span></em>` : ''}</button>`).join('')
      + (autres.length ? `<select name="dossier" class="${autres.some(ici) ? 'is-on' : ''}" aria-label="Autres dossiers"><option value="">Autres…</option>${autres.map(d => `<option value="${esc(d.brut)}"${ici(d) ? ' selected' : ''}>${esc(d.nom)}</option>`).join('')}</select>` : '');
    if (garde) { (n.querySelector('.is-on') || n.querySelector('button')).focus(); }
  }
  /**
   * Six tiles: the kinds of the inbox, or what can be done as soon as an e-mail is chosen. The buttons stay in place, only
   * their figures change: a click is never lost when the figures arrive.
   */
  function rendreTri() {
    const z = $('.bal-tri'); if (!z) { return; }
    const n = combien(), d = dossier() || {}, etat = st.panneau || (triable() && !n ? 'genres' : 'lots-' + d.role), neuf = z.dataset.etat !== etat, off = st.occupe ? ' disabled' : '';
    z.dataset.etat = etat;
    if (etat === 'genres') {
      if (neuf) { z.innerHTML = GENRES.map(([g, nom]) => `<button type="button" data-genre="${g}">${nom} <em><span></span><span class="bal-dit"> non lus</span></em></button>`).join(''); }
      for (const b of z.children) {
        const g = b.dataset.genre, k = g ? st.tri && st.tri.nonLus[g] : d.nonLus;
        b.setAttribute('aria-pressed', String(g === st.genre)); b.querySelector('em span').textContent = k == null ? '…' : k;
      }
    } else if (etat === 'deplacer') {
      if (neuf) {
        const D = st.etat.dossiers.filter(x => x.brut !== st.dossier && !['sent', 'drafts'].includes(x.role)), propre = D.find(x => !x.role);
        z.innerHTML = `<form class="bal-vers" data-bal-form="deplacer"><select class="input" name="vers" aria-label="Déplacer vers">${D.map(x => `<option value="${esc(x.brut)}"${x === propre ? ' selected' : ''}>${esc(nomDossier(x))}</option>`).join('')}<option value="+">Nouveau dossier…</option></select>
          <input class="input" type="text" name="nouveau" aria-label="Nom du nouveau dossier" placeholder="Nom du dossier" maxlength="40" autocomplete="off"${D.length ? ' hidden' : ''}><span><button type="submit" class="btn btn--primary">Déplacer</button><button type="button" class="btn" data-bal="retour">Retour</button></span></form>`;
      }
      z.querySelectorAll('button').forEach(b => { b.disabled = st.occupe; });
    } else if (etat === 'effacer') {
      z.innerHTML = `<div class="bal-vers"><p>${n > 1 ? `Effacer ces ${n} e-mails` : 'Effacer cet e-mail'} pour de bon ?</p><span><button type="button" class="btn btn--primary" data-bal="effacer"${off}>Effacer</button><button type="button" class="btn" data-bal="retour"${off}>Retour</button></span></div>`;
    } else {
      if (neuf) { z.innerHTML = (LOTS[d.role] || LOTS['']).map(a => `<button type="button" data-lot="${a}">${a === 'reception' && d.role === 'junk' ? 'Pas un spam' : GESTES[a][0]}</button>`).join(''); }
      for (const b of z.children) { b.disabled = !n || st.occupe; }
    }
  }
  /** The boxes of the list, in place, and the line above it. */
  function rendreChoisis() {
    const z = $('.bal-choisir'), L = st.liste ? st.liste.messages : [], n = combien(), pris = L.filter(m => coche(m.uid)).length; if (!z) { return; }
    st.el.querySelectorAll('[data-coche]').forEach(c => { c.checked = coche(+c.dataset.coche); c.disabled = st.occupe; c.closest('li').classList.toggle('is-pris', c.checked); });
    if (!z.firstChild) { z.innerHTML = '<label><input type="checkbox" name="tous"> <span></span></label><button type="button" class="linklike" data-bal="tout"></button>'; }
    z.hidden = !L.length;
    const c = z.querySelector('input'), b = z.querySelector('button'), T = st.liste ? Math.min(st.liste.total, LOT_MAX) : 0;
    c.checked = pris > 0 && pris === L.length; c.indeterminate = pris > 0 && !c.checked; z.querySelector('span').textContent = n ? n + ' choisi' + (n > 1 ? 's' : '') : 'Tout choisir';
    const trop = !!st.liste && st.liste.total > LOT_MAX;
    b.hidden = !!st.tout || !c.checked || T <= L.length || (trop && st.liste.page * st.liste.parPage > LOT_MAX); b.textContent = 'Choisir les ' + T + (trop ? ' plus récents' : '');
    rendreTri();
  }
  function rendreVolet() {
    const b = $('.bal'); if (!b) { return; }
    st.el.classList.toggle('is-lire', st.volet === 'lire');
    $('.bal-reprise').innerHTML = st.ecrit && (!st.surEcrit || st.volet === 'liste') ? '<button type="button" class="btn" data-bal="reprendre">Reprendre l’e-mail en cours</button>' : '';
  }
  function rendreListe() {
    const z = $('.bal-lignes'); if (!z) { return; }
    rendreVolet();
    const f = document.activeElement, vise = z.contains(f) ? f.dataset.uid || '' : null, haut = z.scrollTop;
    const c = vise === '' && f.dataset.coche;
    if (st.listeErr) { z.innerHTML = refus(st.listeErr, 'relire-liste'); rendreChoisis(); return; }
    if (!st.liste) { z.innerHTML = '<p class="muted bal-vide">Lecture…</p>'; rendreChoisis(); return; }
    const { messages: L, total, page, parPage } = st.liste, d = dossier(), envoi = d && ['sent', 'drafts'].includes(d.role), debut = (page - 1) * parPage;
    z.innerHTML = !L.length ? `<p class="muted bal-vide">${st.q ? 'Aucun e-mail pour « ' + esc(st.q) + ' ».' : 'Aucun e-mail ici.'}</p>`
      : `<ul>${L.map(m => `<li><label class="bal-coche"><input type="checkbox" data-coche="${m.uid}" aria-label="Choisir : ${esc(m.objet || 'sans objet')}"></label><button type="button" class="bal-ligne${m.lu ? '' : ' is-neuf'}${m.uid === st.uid && !st.surEcrit ? ' is-on' : ''}" data-uid="${m.uid}"${m.uid === st.uid && !st.surEcrit ? ' aria-current="true"' : ''}>
          <span class="bal-qui">${m.lu ? '' : '<span class="bal-dit">Non lu. </span>'}${esc(envoi ? 'À ' + (m.a.map(nomDe).join(', ') || '—') : nomDe(m.de) || '(sans expéditeur)')}</span><time>${esc(quand(m.date))}</time>
          <span class="bal-objet">${esc(m.objet || '(sans objet)')}</span><span class="bal-signes">${m.repondu ? 'Répondu' : ''}${m.pj ? CLIP : ''}</span></button></li>`).join('')}</ul>
        ${total > parPage ? `<div class="bal-pages"><button type="button" class="btn btn--sm" data-page="${page - 1}"${page > 1 ? '' : ' disabled'}>‹ Précédents</button><span class="muted">${debut + 1} à ${Math.min(debut + parPage, total)} sur ${total}</span><button type="button" class="btn btn--sm" data-page="${page + 1}"${debut + parPage < total ? '' : ' disabled'}>Suivants ›</button></div>` : ''}`;
    if (st.genre && st.tri && st.tri.sur > st.tri.tries) { z.insertAdjacentHTML('beforeend', `<p class="muted bal-vide">Tri des ${st.tri.tries} e-mails les plus récents.</p>`); }
    rendreChoisis(); z.scrollTop = haut;
    if (c) { const b = z.querySelector(`[data-coche="${c}"]`); if (b) { b.focus({ preventScroll: true }); } }
    if (vise) { const b = z.querySelector(`[data-uid="${vise}"]`); if (b) { b.focus({ preventScroll: true }); } }
  }

  function rendreDroite() {
    const z = $('.bal-droite'); if (!z) { return; }
    if (st.carnet) { clearTimeout(st.carnet.t); st.carnet = null; st.nCarnet++; }
    rendreVolet();
    if (st.surEcrit && st.ecrit) { z.innerHTML = vueEcrire(); rendreJoindre(); rendreEnvoi(); return; }
    const retour = '<button type="button" class="linklike bal-retour" data-bal="liste">‹ Liste</button>', m = st.msg;
    if (st.msgErr) { z.innerHTML = retour + refus(st.msgErr, 'relire-message'); return; }
    if (!m) { z.innerHTML = st.uid ? retour + '<p class="muted bal-vide">Lecture…</p>' : '<p class="muted bal-vide">Choisissez un e-mail.</p>'; return; }
    const d = dossier() || {}, off = st.occupe ? ' disabled' : '', bouton = (a, t) => `<button type="button" class="btn" data-bal="${a}"${off}>${t}</button>`;
    const distantes = m.html && !st.images && /(?:src|background|srcset)=["']?\s*(?:https?:)?\/\/|url\(\s*["']?(?:https?:)?\/\//i.test(m.html);
    const piece = p => `${st.api}${API}/piece?${new URLSearchParams({ dossier: m.dossier, uid: m.uid, partie: p.id })}`;
    z.innerHTML = `<article class="bal-lire">${retour}<h2 tabindex="-1">${esc(m.objet || '(sans objet)')}</h2>
      <p>${esc(nomDe(m.de) || '(sans expéditeur)')}${m.de && m.de.nom ? ` <span class="muted">${esc(m.de.adresse)}</span>` : ''}</p>
      <p class="muted">À ${esc(m.a.map(nomDe).join(', ') || '—')}${m.cc.length ? ' · Cc ' + esc(m.cc.map(nomDe).join(', ')) : ''}${m.date ? ' · ' + esc(quandLong(m.date)) : ''}</p>
      <div class="bal-gestes">${bouton('repondre', 'Répondre')}${m.a.length + m.cc.length > 1 ? bouton('tous', 'Répondre à tous') : ''}${bouton('transferer', 'Transférer')}${['junk', 'trash'].includes(d.role) ? bouton('reception', d.role === 'junk' ? 'Pas un spam' : 'Remettre') : ''}${d.role === 'archive' ? '' : bouton('archiver', 'Archiver')}${d.role === 'trash' ? '' : bouton('corbeille', 'Corbeille')}${['junk', 'trash', 'sent', 'drafts'].includes(d.role) ? '' : bouton('spam', 'Spam')}${bouton('nonlu', 'Marquer non lu')}</div>
      ${m.lourd ? '<p class="bal-info">Cet e-mail dépasse 25 Mo : ouvrez-le dans votre messagerie habituelle.</p>' : ''}
      ${distantes ? '<p class="bal-info">Images bloquées : elles diraient à l’expéditeur que vous avez lu. <button type="button" class="linklike" data-bal="images">Les afficher</button></p>' : ''}
      ${m.pieces.length ? `<ul class="bal-pieces" aria-label="Pièces jointes">${m.pieces.map(p => `<li><a class="btn" href="${esc(piece(p))}" target="_blank" rel="noopener">${esc(p.nom)} <span class="muted">${poids(p.taille)}</span></a></li>`).join('')}</ul>` : ''}
      ${m.html ? '<div class="bal-cadre"></div>' : m.lourd ? '' : `<div class="bal-texte">${esc(m.texte) || '<span class="muted">(e-mail vide)</span>'}</div>`}</article>`;
    if (m.html) { $('.bal-cadre').append(cadre(m)); }
    z.scrollTop = 0;
  }
  /** The e-mail in its own frame, with an origin of its own: what it fetches never carries the session of the Panel, whatever the
      address and wherever it is sent on. Nothing is fetched before the click. The only script allowed is this one, which tells the height. */
  function cadre(m) {
    const f = document.createElement('iframe'), mot = [...crypto.getRandomValues(new Uint8Array(16))].map(x => x.toString(16).padStart(2, '0')).join('');
    const csp = `default-src 'none'; script-src 'nonce-${mot}'; style-src 'unsafe-inline'; font-src data:; img-src data:${st.images ? ' https: http:' : ''}`;
    f.title = 'Contenu de l’e-mail';
    f.setAttribute('sandbox', 'allow-scripts allow-popups allow-popups-to-escape-sandbox');
    f.srcdoc = `<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="${csp}"><meta name="referrer" content="no-referrer"><base target="_blank">
      <style>html{overflow-y:hidden}:root:root,:root:root>body{height:auto!important;min-height:0!important;max-height:none!important}body{margin:0;padding:4px 2px;font:14px/1.55 Helvetica,Arial,sans-serif;color:#1c1a17;overflow-wrap:anywhere}img{max-width:100%;height:auto}blockquote{margin:8px 0;padding-left:14px;color:#5c5852}</style>
      <script nonce="${mot}">addEventListener('DOMContentLoaded', () => { const b = document.body, dire = x => parent.postMessage(Object.assign({ mot: '${mot}' }, x), '*'), haut = () => dire({ haut: Math.ceil(Math.max(b.scrollHeight, b.getBoundingClientRect().height)) }); haut(); new ResizeObserver(haut).observe(b); addEventListener('load', haut); addEventListener('keydown', e => { if (e.key === 'Escape') { dire({ echap: true }); } }); });</${'script'}></head><body>${m.html}</body></html>`;
    st.cadre = { f, mot, fois: 0 };
    return f;
  }
  function ditLeCadre(ev) {
    const c = st.cadre, d = ev.data; if (!c || ev.source !== c.f.contentWindow || !d || d.mot !== c.mot) { return; }
    // Two hundred changes are more than any e-mail needs: past them it would be growing by itself.
    if (d.haut > 0 && c.fois++ < 200) { c.f.style.height = Math.min(d.haut, 1e6) + 24 + 'px'; } else if (d.echap) { echapper(); }
  }

  /** The footer of the shop: chosen here when the settings put it on the e-mails written in the mailbox; said to be off otherwise. */
  function pied(w) {
    if (!st.etat.pied) {
      return `<span class="muted bal-pied-non">Pied de page inactif${st.lienPied ? ` · <a href="${esc(st.lienPied)}">Réglages</a>` : ''}</span>`;
    }
    const choix = [['fr', 'Pied de page en français'], ['nl', 'Pied de page en néerlandais'], ['', 'Sans pied de page']];
    return `<select class="input" name="pied" aria-label="Pied de page">${choix.map(([v, l]) => `<option value="${v}"${v === w.pied ? ' selected' : ''}>${l}</option>`).join('')}</select>`;
  }

  /* The address book: the clients, the companies and the suppliers of the shop, under « À » and « Cc ». */

  /** What is being typed: the address after the last comma, and where it starts. */
  function fragmentDe(el) {
    const fin = el.selectionStart == null ? el.value.length : el.selectionStart, avant = el.value.slice(0, fin);
    const debut = Math.max(avant.lastIndexOf(','), avant.lastIndexOf(';')) + 1;
    return { debut, q: avant.slice(debut).trim() };
  }
  /** What is shown while the book holds nobody: waiting, nothing found, or TF Buddy saying nothing at all. */
  const CARNET_DIT = { cherche: 'Recherche…', vide: 'Aucun contact de ce nom.', muet: 'Le carnet du magasin n’a pas répondu.' };
  const CARNET_VUS_MAX = 60;
  /** The answer, laid out as the list shows it: the three kinds, then the people under each. */
  function poserCarnet(c, d) {
    c.L = (d.groupes || []).flatMap(g => [{ titre: g.nom }, ...g.gens]);
    c.i = c.L.findIndex(x => !x.titre);
    c.etat = c.i >= 0 ? 'ok' : d.muet ? 'muet' : 'vide';
  }
  /**
   * Nothing before two letters, nothing on an address already typed; one search at a time, 300 ms after the last key.
   * The same letters never wait twice: TF Buddy reads whole lists, so a search costs a second or two the first time.
   */
  function chercherContacts(el) {
    const { debut, q } = fragmentDe(el);
    if (st.carnet) { clearTimeout(st.carnet.t); }
    if (q.length < 2 || q.includes('@')) { fermerCarnet(); return; }
    const n = ++st.nCarnet, c = st.carnet = { champ: el.name, debut, q, L: [], i: -1, t: 0, etat: 'cherche' };
    const vu = st.carnetVus.get(q);
    if (vu) { poserCarnet(c, vu); rendreCarnet(); return; }
    c.t = setTimeout(() => {
      net().get(API + '/contacts', { q }).then(d => {
        if (st.carnetVus.size >= CARNET_VUS_MAX) { st.carnetVus.clear(); }
        st.carnetVus.set(q, d);
        if (n !== st.nCarnet || st.carnet !== c) { return; }
        poserCarnet(c, d);
        rendreCarnet();
        // The address is typed as before; the field says so rather than leaving the book shut without a word.
      }).catch(() => { if (st.carnet === c) { c.etat = 'muet'; c.L = []; rendreCarnet(); } });
    }, 300);
    rendreCarnet();
  }
  function fermerCarnet() {
    if (st.carnet) { clearTimeout(st.carnet.t); st.carnet = null; st.nCarnet++; }
    rendreCarnet();
  }
  function rendreCarnet() {
    const vieux = $('.bal-carnet'); if (vieux) { vieux.remove(); }
    const c = st.carnet, L = c ? c.L : [], gens = L.some(x => !x.titre), dit = c && !gens ? CARNET_DIT[c.etat] || '' : '';
    for (const nom of ['a', 'cc']) {
      const el = $(`[name="${nom}"]`); if (!el) { continue; }
      // Only people make a list to walk: a word in the book's place is read out as a state, not as an open listbox.
      el.setAttribute('aria-expanded', String(!!c && gens && c.champ === nom));
      el.removeAttribute('aria-activedescendant');
    }
    if (!c || (!gens && dit === '')) { return; }
    const el = $(`[name="${c.champ}"]`), hote = el && el.closest('.bal-a, .bal-cc'); if (!hote) { return; }
    // A word takes the width of the word: a full-width box over « Cc » would read as the field itself.
    hote.insertAdjacentHTML('beforeend', `<div class="bal-carnet${dit ? ' is-dit' : ''}" id="bal-carnet"${dit ? '' : ' role="listbox" aria-label="Contacts du magasin"'}>${dit
      ? `<p class="bal-carnet-dit" role="status">${esc(dit)}</p>`
      : L.map((x, i) => x.titre
        ? `<p>${esc(x.titre)}</p>`
        : `<button type="button" role="option" id="bal-c${i}" data-contact="${i}" class="${i === c.i ? 'is-on' : ''}" aria-selected="${i === c.i}"><span>${esc(x.nom)}${x.ou ? ` <span class="muted">· ${esc(x.ou)}</span>` : ''}</span><span class="muted">${esc(x.email)}</span></button>`).join('')}</div>`);
    if (!dit) { el.setAttribute('aria-activedescendant', 'bal-c' + c.i); }
  }
  /** The arrows walk the people, never the names of the three kinds. */
  function bougerCarnet(pas) {
    const c = st.carnet, gens = c ? c.L.map((x, i) => (x.titre ? -1 : i)).filter(i => i >= 0) : [];
    if (gens.length === 0) { return false; }
    c.i = gens[(gens.indexOf(c.i) + pas + gens.length) % gens.length];
    rendreCarnet();
    const b = $(`[data-contact="${c.i}"]`); if (b) { b.scrollIntoView({ block: 'nearest' }); }
    return true;
  }
  /** The chosen person takes the place of what was typed; the addresses already there stay. */
  function prendreContact(i) {
    const c = st.carnet, w = st.ecrit, x = c && c.L[i];
    if (!x || x.titre || !w) { return; }
    const el = $(`[name="${c.champ}"]`), fin = el.selectionStart == null ? el.value.length : el.selectionStart;
    const avant = el.value.slice(0, c.debut), texte = avant + (avant && !avant.endsWith(' ') ? ' ' : '') + adr({ nom: x.nom, adresse: x.email }) + ', ';
    w[c.champ] = texte + el.value.slice(fin).replace(/^[\s,;]+/, '');
    if (c.champ === 'a') { w.nom = x.nom; }
    fermerCarnet();
    el.value = w[c.champ]; el.focus(); el.setSelectionRange(texte.length, texte.length);
  }

  const champ = (nom, libelle, valeur, plus) => `<label class="bal-champ"><span>${libelle}</span><input class="input" type="text" name="${nom}" autocomplete="off" value="${esc(valeur)}"${plus || ''}></label>`;
  /** « À » and « Cc » propose the people of the shop (bmContacts): the field says so to the screen readers. */
  const CARNET = ' role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bal-carnet"';
  function vueEcrire() {
    const w = st.ecrit;
    return `<form class="bal-ecrire" data-bal-form="envoyer" novalidate><fieldset>
      <button type="button" class="linklike bal-retour" data-bal="liste">‹ Liste</button>
      <h2>${w.reponse ? 'Répondre' : w.transfert ? 'Transférer' : 'Nouvel e-mail'}</h2>
      <div class="bal-a">${champ('a', 'À', w.a, CARNET)}${w.ccOuvert ? '' : '<button type="button" class="linklike" data-bal="cc">Cc</button>'}</div>
      ${w.ccOuvert ? `<div class="bal-cc">${champ('cc', 'Cc', w.cc, CARNET)}</div>` : ''}${champ('objet', 'Objet', w.objet, ' maxlength="250"')}
      <div class="bal-outils"><select class="input" name="modele" aria-label="Modèle">${optionsModeles()}</select>${pied(w)}
        <div class="bal-joindre"><span class="muted">Joindre</span><button type="button" class="btn" data-choix="offre">Offre</button><button type="button" class="btn" data-choix="facture">Facture</button><button type="button" class="btn" data-bal="fichier">Fichier</button><input type="file" name="fichiers" multiple hidden></div></div>
      <div class="bal-choix" hidden></div>
      <textarea class="input" name="texte" aria-label="Texte de l’e-mail">\n${esc(w.texte)}</textarea>
      <ul class="bal-pieces" aria-label="Pièces jointes"></ul></fieldset>
      <div class="bal-envoi"></div></form>`;
  }
  function rendreEnvoi() {
    const z = $('.bal-envoi'), w = st.ecrit; if (!z || !w) { return; }
    const garde = z.contains(document.activeElement);
    $('.bal-ecrire fieldset').disabled = w.envoi;
    z.innerHTML = `<p class="error" role="alert">${w.note ? esc(w.note.texte) : ''}</p>${w.note && w.note.doute ? '<button type="button" class="btn" data-bal="envoyes">Voir Envoyés</button>' : ''}
      <button type="button" class="btn" data-bal="annuler"${w.envoi ? ' disabled' : ''}>Annuler</button><button type="submit" class="btn btn--primary${w.envoi ? ' is-busy' : ''}"${w.envoi ? ' disabled' : ''}>${w.envoi ? 'Envoi…' : 'Envoyer'}</button>`;
    if (garde && !w.envoi) { z.querySelector('[type="submit"]').focus(); }
  }
  function rendreJoindre() {
    const z = $('.bal-ecrire .bal-pieces'), w = st.ecrit; if (!z) { return; }
    const piece = (nom, id, t) => `<li><span>${esc(nom)}${t ? ` <span class="muted">${poids(t)}</span>` : ''}</span>${id === '' ? '' : `<button type="button" class="linklike" data-bal="retirer" data-id="${id}" aria-label="Retirer ${esc(nom)}">Retirer</button>`}</li>`;
    z.innerHTML = [w.transfert && piece('L’e-mail d’origine', ''), w.offre && piece('Offre n° ' + w.offre.id + ' · ' + w.offre.client.nom, 'offre'), w.facture && piece('Facture ' + w.facture.numero + ' · ' + w.facture.client.nom, 'facture'),
      ...w.pieces.map((p, i) => piece(p.nom, i, p.taille))].filter(Boolean).join('');
    st.el.querySelectorAll('[data-choix]').forEach(b => { const on = !!w.choix && w.choix.quoi === b.dataset.choix; b.setAttribute('aria-expanded', on); });
    const c = $('.bal-choix'); c.hidden = !w.choix;
    if (!w.choix) { c.innerHTML = ''; return; }
    const an = new Date().getFullYear();
    c.innerHTML = `<div class="bal-q"><input class="input" type="search" name="choix-q" aria-label="Numéro ou client" placeholder="Numéro ou client…" value="${esc(w.choix.q)}">${w.choix.quoi === 'facture' ? `<select class="input" name="choix-an" aria-label="Année">${[an, an - 1].map(a => `<option${a === w.choix.an ? ' selected' : ''}>${a}</option>`).join('')}</select>` : ''}<button type="button" class="btn" data-choix="${w.choix.quoi}">Fermer</button></div><div class="bal-choix-l"></div>`;
    rendreChoix(); c.querySelector('input').focus();
  }
  function rendreChoix() {
    const z = $('.bal-choix-l'), c = st.ecrit && st.ecrit.choix; if (!z || !c) { return; }
    if (c.err) { z.innerHTML = refus(c.err, 'relire-choix'); return; }
    if (!c.L) { z.innerHTML = '<p class="muted bal-vide">Lecture…</p>'; return; }
    const offre = c.quoi === 'offre', mots = plat(c.q).split(/\s+/).filter(Boolean), texte = x => plat((offre ? x.id + ' ' + x.nom : x.numero) + ' ' + x.client.nom);
    const L = c.L.filter(x => { const t = texte(x); return mots.every(m => t.includes(m)); });
    z.innerHTML = !L.length ? `<p class="muted bal-vide">${c.q ? 'Rien pour cette recherche.' : offre ? 'Aucune offre en cours.' : 'Aucune facture cette année-là.'}</p>`
      : `<ul>${L.slice(0, 50).map(x => `<li><button type="button" data-joindre="${x.id}"><span>${esc(offre ? 'n° ' + x.id : x.numero)}</span><span>${esc(x.client.nom)}</span><span class="muted">${jour(offre ? x.jour : x.date)}</span><span>${eur(offre ? x.total : x.montant)}</span></button></li>`).join('')}</ul>${L.length > 50 ? `<p class="muted bal-vide">Les 50 premières sur ${L.length} : cherchez pour voir les autres.</p>` : ''}`;
  }

  /* Clicks and keys */
  function ouvrir(form) {
    const b = form.querySelector('[type="submit"]'), e = form.querySelector('.error'), mdp = form.elements.motDePasse;
    st.saisie = form.elements.adresse.value; b.disabled = true; b.textContent = 'Ouverture…'; e.textContent = form.querySelector('.bal-serveur').textContent = '';
    net().post(API + '/ouvrir', { adresse: st.saisie, motDePasse: mdp.value }).then(() => {
      Object.assign(st, { etat: null, erreur: null, saisie: '', dossier: 'INBOX', q: '', page: 1, genre: '', tri: null }); rendre(); return chargerEtat();
    }).catch(x => { if (!form.isConnected) { return; } b.disabled = false; b.textContent = 'Ouvrir'; e.textContent = x.message; form.querySelector('.bal-serveur').textContent = x.corps && x.corps.serveur ? 'Réponse du serveur : « ' + x.corps.serveur + ' »' : ''; mdp.value = ''; mdp.focus(); });
  }
  /** Shows or hides what is typed in the password. */
  function voir() {
    const i = $('[name="motDePasse"]'), b = $('.bal-voir'), cache = i.type === 'password';
    i.type = cache ? 'text' : 'password'; b.textContent = cache ? 'Masquer' : 'Voir'; i.focus();
  }
  function fermer() {
    abandonner().then(oui => {
      if (!oui) { return; }
      net().post(API + '/fermer', {}).then(() => { st.ecrit = null; st.surEcrit = false; st.carnetVus.clear(); Object.assign(st, { boite: '', dossier: 'INBOX', q: '', page: 1, genre: '', tri: null }); fermee(null); })
        .catch(e => { st.note = { ok: false, texte: 'La boîte est restée ouverte : ' + e.message }; if ($('.bal-note')) { rendreNote(); } else { st.erreur = st.note.texte; rendre(); } });
    });
  }
  const ACTES = {
    ecrire: () => ecrire('neuf'), repondre: () => ecrire('repondre'), tous: () => ecrire('tous'), transferer: () => ecrire('transferer'),
    archiver: () => geste('archiver'), corbeille: () => geste('corbeille'), nonlu: () => geste('nonlu'), spam: () => geste('spam'), reception: () => geste('reception'), defaire, retour: () => panneau(''), effacer: () => lot('effacer'),
    tout: () => { st.tout = { dernier: st.liste.dernier, total: st.liste.total, n: Math.min(st.liste.total, LOT_MAX) }; rendreChoisis(); $('.bal-choisir input').focus(); }, fermer, verifier: chargerService, essayer, voir,
    images: () => { st.images = true; rendreDroite(); }, annuler: quitterEcrit,
    liste: () => { st.volet = 'liste'; rendreVolet(); viser(st.uid); },
    reprendre: () => { st.surEcrit = true; st.volet = 'lire'; rendreListe(); rendreDroite(); $('[name="texte"]').focus(); },
    cc: () => { st.ecrit.ccOuvert = true; rendreDroite(); $('[name="cc"]').focus(); },
    fichier: () => $('[name="fichiers"]').click(),
    retirer: b => { const w = st.ecrit, i = b.dataset.id; if (i === 'offre') { oterOffre(w); refaire(w, t => remplir(t, w)); } else if (i === 'facture') { w.facture = null; } else { w.pieces.splice(+i, 1); } rendreJoindre(); $('[data-choix="offre"]').focus(); },
    envoyes: () => { const d = parRole('sent'); if (d) { ouvrirDossier(d.brut); } else { chargerEtat(true).then(() => { const x = parRole('sent'); if (x) { ouvrirDossier(x.brut); } }); } },
    'relire-etat': () => { st.etat = null; st.erreur = null; rendre(); chargerEtat(); }, 'relire-liste': () => chargerListe(), 'relire-message': () => ouvrirMessage(st.uid), 'relire-choix': lireChoix,
  };
  /** Escape: the list of documents, then the e-mail being written or read. */
  function echapper() {
    if (document.querySelector('#sd .confirm') || !$('.bal')) { return; }
    const w = st.surEcrit ? st.ecrit : null;
    if (w && w.envoi) { return; }
    if (w && w.choix) { const q = w.choix.quoi; w.choix = null; rendreJoindre(); $(`[data-choix="${q}"]`).focus(); return; }
    if (w) { quitterEcrit(); return; }
    if (st.panneau) { panneau(''); return; }
    if (combien()) { vider(); rendreChoisis(); return; }
    if (st.uid) { const u = st.uid; st.nMsg++; Object.assign(st, { uid: null, msg: null, msgErr: null, volet: 'liste' }); rendreListe(); rendreDroite(); viser(u); }
  }
  function brancher(el) {
    el.addEventListener('click', ev => {
      if (st.carnet && !ev.target.closest('.bal-carnet, [name="a"], [name="cc"]')) { fermerCarnet(); }
      const b = ev.target.closest('button'); if (!b || b.disabled || !el.contains(b)) { return; }
      const d = b.dataset;
      if (d.contact) { prendreContact(+d.contact); return; }
      if (d.bal) { ACTES[d.bal](b); } else if (d.dossier) { ouvrirDossier(d.dossier); } else if (d.genre != null) { trier(d.genre); } else if (d.lot) { if (['deplacer', 'effacer'].includes(d.lot)) { panneau(d.lot); } else { lot(d.lot); } } else if (d.uid) { ouvrirMessage(+d.uid); }
      else if (d.page) { st.page = +d.page; chargerListe().then(() => viser()); } else if (d.choix) { choisir(d.choix); if (!st.ecrit.choix) { $(`.bal-outils [data-choix="${d.choix}"]`).focus(); } } else if (d.joindre) { joindre(+d.joindre); }
    });
    el.addEventListener('mousedown', ev => { const c = ev.target.closest('.bal-coche'); st.maj = !!c && ev.shiftKey; if (st.maj) { ev.preventDefault(); } });
    el.addEventListener('submit', ev => {
      ev.preventDefault(); const f = ev.target, quoi = f.dataset.balForm;
      if (quoi === 'ouvrir') { ouvrir(f); } else if (quoi === 'envoyer') { envoyer(); }
      else if (quoi === 'deplacer') { const v = f.elements.vers.value, nom = f.elements.nouveau.value.trim(); if (v !== '+') { lot('deplacer', { vers: v }); } else if (nom) { lot('deplacer', { nouveau: nom }); } else { f.elements.nouveau.focus(); } }
      else if (quoi === 'chercher') { st.q = f.elements.q.value.trim(); st.page = 1; chargerListe(); }
    });
    el.addEventListener('input', ev => {
      const { name, value } = ev.target, w = st.ecrit;
      if (w && ['a', 'cc', 'objet', 'texte'].includes(name)) { w[name] = value; if (name === 'a') { w.nom = ''; } else if (name === 'texte') { suivreLangue(w); } if (name === 'a' || name === 'cc') { chercherContacts(ev.target); } } else if (name === 'choix-q') { w.choix.q = value; rendreChoix(); }
      else if (name === 'q' && value === '' && st.q) { st.q = ''; st.page = 1; chargerListe(); }   // the cross of the field
    });
    el.addEventListener('change', ev => {
      const t = ev.target;
      if (t.dataset.coche) { cocher(+t.dataset.coche, t.checked, st.maj); st.maj = false; }
      else if (t.name === 'tous') { const L = st.liste.messages; vider(); if (t.checked) { L.forEach(m => st.coches.add(m.uid)); } rendreChoisis(); }
      else if (t.name === 'vers') { const n = $('[name="nouveau"]'); n.hidden = t.value !== '+'; if (!n.hidden) { n.focus(); } }
      else if (t.name === 'dossier') { if (t.value) { ouvrirDossier(t.value); } else { rendreDossiers(); } }
      else if (t.name === 'pied') { st.ecrit.pied = t.value; st.ecrit.piedChoisi = true; }
      else if (t.name === 'modele') { const id = t.value; t.value = ''; appliquerModele(id); } else if (t.name === 'fichiers') { lireFichiers(t.files); t.value = ''; }
      else if (t.name === 'choix-an') { st.ecrit.choix.an = +t.value; lireChoix(); }
    });
    el.addEventListener('keydown', ev => {
      const t = ev.target;
      // Escape shuts the book whatever it shows; the arrows and Enter only walk people.
      if (st.carnet && (t.name === 'a' || t.name === 'cc')) {
        const gens = st.carnet.L.some(x => !x.titre);
        if (gens && (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') && bougerCarnet(ev.key === 'ArrowDown' ? 1 : -1)) { ev.preventDefault(); return; }
        if (gens && ev.key === 'Enter') { ev.preventDefault(); prendreContact(st.carnet.i); return; }
        if (ev.key === 'Escape') { ev.preventDefault(); fermerCarnet(); return; }
      }
      if (ev.key === 'Enter' && t.name === 'choix-q') { ev.preventDefault(); }
      else if (ev.key === 'Enter' && t.name === 'nouveau') { ev.preventDefault(); t.form.requestSubmit(); }   // the layout holds Enter back in every text field
      else if ((ev.key === 'ArrowDown' || ev.key === 'ArrowUp') && t.dataset.uid) {
        const L = [...el.querySelectorAll('[data-uid]')], n = L[L.indexOf(t) + (ev.key === 'ArrowDown' ? 1 : -1)]; if (n) { ev.preventDefault(); n.focus(); }
      }
    });
    document.addEventListener('keydown', ev => { if (ev.key === 'Escape' && !ev.defaultPrevented) { echapper(); } });
    window.addEventListener('message', ditLeCadre);
    window.addEventListener('beforeunload', ev => { if (entamee(st.ecrit)) { ev.preventDefault(); ev.returnValue = ''; } });
    // New e-mails come in by themselves; nothing moves while the page is hidden or something is on its way.
    setInterval(() => { if (!document.hidden && !st.lien && st.etat && st.etat.ouverte && !st.erreur && !st.occupe && !(st.ecrit && st.ecrit.envoi)) { chargerEtat(true).then(() => { if (st.liste && st.page === 1 && !st.q) { return chargerListe(true); } }).then(chargerTri); } }, 180000);
  }

  window.DashBoite = {
    racine(shop, o) {
      st.shop = shop; st.api = o.apiBase; st.nomShop = o.nomShop || ''; st.lienPied = o.lienPied || '';
      st.el = document.createElement('div'); st.el.className = 'bal-racine';
      brancher(st.el); rendre(); if (!st.lien || st.cle) { chargerEtat(); }
      return st.el;
    },
    /** The form alone, for the settings, with what the server still needs (o.cle: it has its key); asked again, it reads both again. */
    reglage(shop, o) {
      if (!st.el) {
        st.lien = o.lien; st.lienWebshop = o.lienWebshop; st.cle = o.cle; st.elService = document.createElement('section'); st.elService.className = 'card bal-service';
        this.racine(shop, o);
      } else { Object.assign(st, { etat: null, erreur: null, essai: null }); rendre(); if (st.cle) { chargerEtat(); } }
      chargerService();
      return st.el;
    },
  };
})();
