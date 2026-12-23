/* Pages of the shop dashboard whose data is not in TF Buddy yet: absences, rotations, bonuses, cash plan, budget, vault,
   social networks, catalogue, mailbox, automatic messages, training.
   Each one shows the screen to come, greyed out, with examples. Nothing here can be changed or saved. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const nb = v => Number(v).toLocaleString('fr-BE');
  const eur = v => nb(v) + ' €';
  /** A cell starting with « # » is a number: aligned to the right. */
  const cell = (tag, v) => { const s = String(v), n = s.startsWith('#'); return `<${tag}${n ? ' class="n"' : ''}>${esc(n ? s.slice(1) : s)}</${tag}>`; };
  const table = (head, rows, cls) => `<div class="card sd-ex-t${cls ? ' ' + cls : ''}"><table><thead><tr>${head.map(h => cell('th', h)).join('')}</tr></thead><tbody>${rows.map(r => `<tr>${r.map(c => cell('td', c)).join('')}</tr>`).join('')}</tbody></table></div>`;
  const field = (label, value) => `<div><span>${esc(label)}</span><b>${esc(value)}</b></div>`;
  const fields = L => `<div class="card sd-ex-f">${L.map(([l, v]) => field(l, v)).join('')}</div>`;
  const filters = (L, on) => `<div class="sd-ex-b">${L.map((l, i) => `<button type="button" class="filter${i === (on || 0) ? ' is-on' : ''}" disabled>${esc(l)}</button>`).join('')}</div>`;

  function absences() {
    const jour = (j, qui, plus, part) => [j, '06:30 à 14:30', '#8 h', '#' + eur(126), qui, '#' + plus, '#' + part];
    return fields([['Employé', 'Camille D.'], ['Du', 'lundi'], ['Au', 'samedi'], ['Motif', 'Maladie, salaire garanti']])
      + table(['Jour', 'Service', '#Heures', '#Coût qui reste', 'Remplacement', '#Coût en plus', '#Personnel du jour'], [
        jour('Lundi', 'Lucas L.', '+ ' + eur(130), '33 %'), jour('Mercredi', 'Renfort extérieur', '+ ' + eur(196), '44 %'), jour('Jeudi', 'Personne', '—', '29 %'),
        jour('Vendredi', 'Personne', '—', '25 %'), jour('Samedi', 'Personne', '—', '16 %')]);
  }
  function rotations() {
    const R = 'repos', M = '07:00', A = '12:30';
    const semaine = (n, L) => table(['Semaine ' + n, 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim', 'Équipe'], L.map((l, i) => ['Roulement ' + 'ABCD'[i], ...l, i === 1 ? 'Camille' : 'personne']));
    return fields([['Matin', '07:00 à 14:00'], ['Après-midi', '12:30 à 18:30'], ['La semaine 1 commence le', 'lundi 30 novembre']])
      + semaine(1, [[R, R, M, M, M, M, M], [A, A, A, A, A, R, R], [R, R, A, A, A, A, A], [M, M, M, M, M, R, R]])
      + semaine(2, [[A, A, A, A, A, R, R], [R, R, M, M, M, M, M], [M, M, M, M, M, R, R], [R, R, A, A, A, A, A]]);
  }
  const primes = () => table(['Prime', 'Ce qui compte', '#Où on en est', '#Réseau', 'Qui gagne', '#Montant'], [
    ['Ventes croisées', '55 % des tickets à 2 articles ou plus', '#58 %', '#52 %', 'chaque personne', '#' + eur(50)],
    ['Record du magasin', 'Lignes par ticket au-dessus du record', '#2,41', '#2,59', 'chaque personne', '#' + eur(50)],
    ['Objectif du magasin', '100 % de l’objectif du mois', '#63 %', '#96 %', 'toute l’équipe', '#' + eur(50)],
    ['Tartes', '10 pièces au minimum', '#84', '#96', 'la meilleure vente du magasin', '#' + eur(50)],
    ['Quiches', '10 pièces au minimum', '#61', '#53', 'la meilleure vente du magasin', '#' + eur(50)]]);
  function tresorerie() {
    const L = [31, 29, 30, 26, 24, 21, 17.5, 16, 14, 19, 12, 8, 4, 2.6, 6, 9, 13, 15], max = Math.max(...L), min = 5;
    const kpi = (l, v, s) => `<div class="card"><span>${esc(l)}</span><b>${esc(v)}</b><small>${esc(s)}</small></div>`;
    return `<div class="sd-ex-k">${kpi('En caisse dimanche', eur(17468), 'au-dessus du minimum')}${kpi('Point le plus bas', eur(2606), 'semaine 4')}${kpi('Minimum gardé', eur(5000), 'réglé par le magasin')}${kpi('Semaines sous le minimum', '2', 'semaines 3 et 4')}</div>
      <div class="card sd-ex-c"><h3>Argent prévu à la fin de chaque semaine<small>en milliers d’euros · le trait : le minimum gardé</small></h3>
      <div class="sd-ex-g" style="--min:${(88 * min / max).toFixed(1)}%">${L.map((v, i) => `<div><em>${nb(v)}</em><i style="height:${(88 * v / max).toFixed(1)}%"></i><span>S${i < 10 ? 43 + i : i - 9}</span></div>`).join('')}</div></div>`;
  }
  function budget() {
    const P = [['Chiffre d’affaires', 54120, 54700, 51230, 49200, 55476, 54100], ['Matière', 17318, 17504, 16393, 16728, 17752, 17312], ['Personnel', 9200, 9480, 8709, 9348, 9430, 9738],
      ['Loyer et charges', 4200, 4200, 4200, 4200, 4200, 4200], ['Énergie', 1190, 1212, 1127, 1104, 1220, 1233], ['Redevance', 1623, 1641, 1537, 1476, 1664, 1623]];
    const reste = P[0].slice(1).map((v, i) => v - P.slice(1).reduce((s, l) => s + l[i + 1], 0));
    return filters(['Trimestre 1', 'Trimestre 2', 'Trimestre 3', 'Trimestre 4', 'Année'], 2)
      + table(['Poste', '#Juillet, budget', '#réalisé', '#Août, budget', '#réalisé', '#Septembre, budget', '#réalisé'], [...P, ['Reste', ...reste]].map(l => [l[0], ...l.slice(1).map(v => '#' + eur(v))]), 'sd-ex-total');
  }
  const coffre = () => filters(['Tous', 'À renouveler', 'Manquants']) + table(['Document', 'Dossier', 'Déposé le', 'Valable jusqu’au', 'État'], [
    ['Attestation d’assurance RC exploitation', 'Légal', '31/12/2025', '31/12/2026', 'À renouveler'], ['Attestation incendie', 'Légal', '—', '—', 'Manquante'],
    ['Certificat médical d’un employé', 'Formation', '—', '—', 'Manquant'], ['Rapport de visite', 'Rapports de visite', '17/11/2026', '—', 'Nouveau'],
    ['Dossier d’analyse, octobre', 'Finances', '12/11/2026', '—', ''], ['Contrat de franchise', 'Contrat', '01/03/2022', '28/02/2031', '']]);

  const liste = (titre, L) => `<div class="card sd-ex-l"><h3>${esc(titre)}</h3>${L.map(([a, b, c]) => `<div><b>${esc(a)}</b><span>${esc(b)}</span><small>${esc(c)}</small></div>`).join('')}</div>`;
  const reseaux = () => filters(['À publier', 'Commentaires', 'Avis'])
    + table(['Publication', 'Réseau', 'Prévue le', 'État'], [
      ['Nos bûches de Noël sont arrivées', 'Facebook et Instagram', 'samedi à 9 h', 'Prête'], ['La galette, à commander dès maintenant', 'Instagram', 'lundi à 11 h', 'À corriger'], ['Horaires des fêtes', 'Facebook', 'mardi à 8 h', 'À valider']])
    + liste('Commentaires et avis', [['Julie M.', '« Ouvrez-vous le 24 décembre ? »', 'Facebook, à répondre'], ['Marc D.', '« Très bon accueil, pain excellent »', 'Avis Google, 5 étoiles']]);
  const catalogue = () => fields([['Bon à imprimer', 'Catalogue des fêtes'], ['Format', 'A4 plié'], ['Gabarit', 'Deux produits par page'], ['Langue', 'Français']])
    + table(['Produit', 'Catégorie', '#Prix', 'Photo'], [['Bûche chocolat', 'Bûches', '#24,90 €', 'Prête'], ['Bûche framboise', 'Bûches', '#24,90 €', 'Prête'], ['Tarte aux pommes', 'Tartes', '#16,50 €', 'Manquante']])
    + liste('Je vérifie avant d’imprimer', [['Prix', 'les mêmes que sur le webshop', 'à relire'], ['Photos', 'une photo manque', 'à compléter'], ['Coordonnées', 'adresse, téléphone et horaires', 'à relire']]);
  const boite = () => filters(['À traiter', 'Commandes', 'Offres', 'Factures', 'Traités'])
    + table(['De', 'Message', 'Demande repérée', 'Reçu'], [['Sophie L.', 'Gâteau pour 20 personnes samedi', 'Commande', '07:42'], ['Une entreprise voisine', 'Petits-déjeuners pour une réunion', 'Offre', '08:15'], ['Un fournisseur', 'Votre facture de décembre', 'Facture', '08:31']])
    + liste('Les modèles du magasin', [['Commande bien reçue', 'le jour et l’heure du retrait', 'français et néerlandais'], ['Demande de précisions', 'nombre de personnes, allergies, message', 'français']]);
  const messages = () => table(['Envoi', 'À qui', 'Quand', 'Par où'], [['Rappel la veille du retrait', 'le client de chaque commande', 'la veille à 17:00', 'E-mail et SMS'], ['Export des ventes du jour', 'vous', 'chaque matin à 06:00', 'E-mail avec un fichier Excel'],
    ['Fiche d’une promotion', 'l’équipe du magasin', 'au lancement d’un bundle', 'E-mail avec un PDF'], ['Accusé de réception', 'qui écrit au magasin', 'tout de suite', 'E-mail']])
    + liste('Ce qui est parti', [['Rappel la veille du retrait', 'commande de samedi, 10:30', 'parti hier à 17:00'], ['Export des ventes du jour', 'les ventes d’hier', 'parti ce matin à 06:00']]);
  const formations = () => filters(['Toute l’équipe', 'À faire', 'En retard', 'Terminées'])
    + table(['Personne', 'Formation', '#Avancement', 'Échéance', 'Point critique', 'Statut'], [['Camille D.', 'Hygiène et allergènes', '#100 %', '15 janvier', 'Oui', 'Terminée'], ['Lucas L.', 'Hygiène et allergènes', '#60 %', '15 janvier', 'Oui', 'En cours'], ['Nora B.', 'Accueil et vente', '#0 %', '31 janvier', 'Non', 'À faire']]);

  const PAGES = {
    absences: ['une absence, jour par jour : ce qu’elle coûte et qui peut remplacer', absences, 'planning'],
    roulements: ['quatre roulements sur deux semaines, à donner à chacun', rotations, 'planning'],
    primes: ['les primes du mois et ce qui les déclenche', primes],
    tresorerie: ['l’argent prévu en caisse, semaine par semaine', tresorerie],
    budget: ['le budget de l’année face au réalisé', budget],
    coffre: ['les contrats, les attestations et les rapports de visite', coffre],
    reseaux: ['vos publications, les commentaires et les avis des réseaux sociaux', reseaux],
    catalogue: ['le catalogue du magasin, prêt à imprimer', catalogue],
    boite: ['les e-mails du magasin et les demandes repérées dedans', boite],
    messages: ['ce que le magasin envoie tout seul à ses clients et à son équipe', messages, 'export'],
    formations: ['le suivi des formations de chaque personne', formations],
  };
  /** What already exists in the Panel, next to the page to come. */
  const LIENS = {
    planning: '‹ Retour au planning', export: 'Télécharger l’export des ventes',
  };
  window.DashApercus = {
    racine(page, urls) {
      const [quoi, dessin, ...liens] = PAGES[page], el = document.createElement('div');
      el.innerHTML = `${liens.length ? `<p class="sd-ex-r">${liens.map(k => `<a href="${esc(urls[k])}">${LIENS[k]}</a>`).join('')}</p>` : ''}<section class="card sd-soon-card"><h2>En construction</h2><p>Cette page montrera ${esc(quoi)}. Ces informations ne sont pas encore dans TF Buddy : les noms et les chiffres ci-dessous sont des exemples.</p></section>
        <div class="sd-apercu sd-ex" aria-disabled="true">${dessin()}</div>`;
      return el;
    },
  };
})();
