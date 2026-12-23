/* The action plan: the screen of the shop dashboard, greyed out. TF Buddy does not keep the plan of a shop yet;
   the lines below are examples and say so. Styles: consultant_BO, panel/public/dashboard/plan-fil.css. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  const EXEMPLES = [
    ['À faire', 'paf-att', 'Demandé par le consultant', 'Revoir la vitrine de l’après-midi', 'Ce qu’il faut faire, pour quand, et une photo une fois que c’est fait.'],
    ['En cours', 'paf-att', 'Décidé en magasin', 'Former une personne à la cuisson du matin', 'Votre propre action, avec sa date.'],
    ['Fait', 'paf-ok', 'Visite du consultant', 'Le compte rendu de la visite', 'Ce qui a été vu, les photos et les actions qui en découlent.'],
  ];
  const ligne = ([etat, ton, origine, titre, texte]) => `<div class="paf-e"><div class="paf-d">date</div><div class="paf-t"><i></i></div><div class="card paf-c">
    <div class="paf-k">${esc(origine)} · <span class="${ton}">${esc(etat)}</span></div><div class="paf-ti">${esc(titre)}</div><div class="paf-x">${esc(texte)}</div></div></div>`;

  window.DashPlanAction = {
    racine() {
      const el = document.createElement('div');
      el.innerHTML = `<section class="card sd-soon-card"><h2>En construction</h2><p>Cette page n’est pas encore disponible dans le Panel. Voici à quoi elle ressemblera, avec des exemples.</p></section>
        <div class="paf sd-apercu" aria-disabled="true"><div class="paf-f">${['Tout', 'À faire', 'En cours', 'Fait', 'Visites'].map((f, i) => `<button type="button" class="filter${i ? '' : ' is-on'}" disabled>${f}</button>`).join('')}</div>
        <div class="paf-cols"><div>${EXEMPLES.map(ligne).join('')}</div>
        <aside class="paf-cote"><section class="card paf-boite"><h3>Mes prochaines échéances</h3><p class="paf-l">Les actions à finir, la plus proche en premier.</p></section>
        <section class="card paf-boite"><h3>Les visites</h3><p class="paf-l">La prochaine visite du consultant et les comptes rendus des précédentes.</p></section></aside></div></div>`;
      return el;
    },
  };
})();
