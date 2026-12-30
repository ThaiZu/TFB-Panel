# Employés par poste ou par section

Conception validée le 30 décembre 2026.

## But

Voir d'un coup d'œil qui travaille où sur la page Employés, sans passer par le filtre.

## Choix

- **Toggle** « Poste | Section » à droite du compteur : deux boutons rectangulaires de même largeur. La page s'ouvre sur Poste, puis retient le dernier choix dans le navigateur.
- **Groupes** : une ligne de titre avec le nom et le nombre de personnes visibles, par ordre alphabétique, « Sans poste » à la fin.
- **Une personne, une ligne** : rangée sous son premier poste ou sa première section. Ses autres postes restent dans la colonne.
- **Section** : la règle du planning. Secteur du premier poste qui en a un ; sinon « Comptoir » pour un poste de vente ; sinon le nom du poste.
- **Filtres et tris** : inchangés. Le tri agit à l'intérieur des groupes ; un groupe sans personne visible disparaît.
- **Sections illisibles** : la liste reste par poste et un message le dit.

## Approches

- **Sections lues au premier clic (retenue)** : la page garde sa vitesse, les produits du magasin ne sont lus que si on demande les sections.
- **Sections lues avec la page** : plus simple, mais chaque ouverture attend la liste des produits.
- **Une ligne par poste** : montre tout l'effectif d'un poste, mais la somme des groupes dépasse le nombre d'employés. Écartée.
