/* Pages of the shop dashboard whose data is not in TF Buddy yet: absences, rotations, bonuses, cash plan, budget, vault.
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

  const PAGES = {
    absences: ['une absence, jour par jour : ce qu’elle coûte et qui peut remplacer', absences, true],
    roulements: ['quatre roulements sur deux semaines, à donner à chacun', rotations, true],
    primes: ['les primes du mois et ce qui les déclenche', primes],
    tresorerie: ['l’argent prévu en caisse, semaine par semaine', tresorerie],
    budget: ['le budget de l’année face au réalisé', budget],
    coffre: ['les contrats, les attestations et les rapports de visite', coffre],
  };
  window.DashApercus = {
    racine(page, retour) {
      const [quoi, dessin, planning] = PAGES[page], el = document.createElement('div');
      el.innerHTML = `${planning && retour ? `<p class="sd-ex-r"><a href="${esc(retour)}">‹ Retour au planning</a></p>` : ''}<section class="card sd-soon-card"><h2>En construction</h2><p>Cette page montrera ${esc(quoi)}. Ces informations ne sont pas encore dans TF Buddy : les noms et les chiffres ci-dessous sont des exemples.</p></section>
        <div class="sd-apercu sd-ex" aria-disabled="true">${dessin()}</div>`;
      return el;
    },
  };
})();
