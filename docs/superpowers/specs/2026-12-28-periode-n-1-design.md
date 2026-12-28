# Rapports › Période : comparaison N-1

**But.** Lire et sortir les ventes d'une période face à la même période un an plus tôt, avec un tableau. Maquette validée le 28/12/2026.

**Approches.** L'onglet Période, qui n'avait que deux fichiers de flux de caisse (retenu) ; l'onglet Efficacité, qui compare déjà mais par mois entiers seulement ; un onglet de plus, pour une même question.

**Règles.**
- Comparer à : N-1 mêmes dates (par défaut), N-1 mêmes jours de semaine (364 jours plus tôt), ou sans comparaison.
- La journée en cours sort des deux côtés.
- Totaux : CA TTC, tickets, panier moyen, marge. Tableau par jour (62 jours au plus), semaine, mois ou catégorie ; sans choix, le détail suit la longueur de la période (14 jours, 62 jours).
- Le CA TTC et les tickets viennent de `statistics/sales/kpis`, une lecture par ligne et par année ; les catégories de `product-category-groups`, avec les règles de Ventes et marge (CA HT, marge sur les produits au coût connu).
- Sans vente : « — ». Une ligne que TF Buddy n'a pas rendue est dite « pas lue », jamais mise à zéro, et aucun fichier ne sort tant qu'il en manque une.
- PDF, CSV et Excel portent le tableau affiché. Les deux fichiers de flux de caisse restent, inchangés.
- Le 29 février : comparé au 28 pour une période, à rien pour un jour seul.

**Hors périmètre.** L'ancienne page des autres langues ; une comparaison avec une période libre.
**À vérifier en TEST.** Que le CA d’un mois entier est celui de l’onglet Mois (deux sources de TF Buddy). Jusqu'où remontent les ventes de chaque magasin ; la durée de lecture de 62 jours par jour (124 lectures la première fois, gardées ensuite).
