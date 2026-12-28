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
**À vérifier en TEST.** Que la somme des jours d’un mois est bien le CA de l’onglet Mois. Jusqu'où remontent les ventes de chaque magasin ; la durée de lecture de 62 jours par jour (124 lectures la première fois, gardées ensuite).

**Source du CA (28 décembre 2026, demande de l'utilisateur).** Le CA est celui de l'onglet Mois : le « Z », avant corrections. Mois entiers : `monthly-summary`, un appel par mois (3 à 5 s chacun). Jours et semaines : `daily-summary`. Les tickets restent ceux de `statistics/sales/kpis`, dont le CA diffère du Z (novembre 2026 : +181,39 € à Gosselies, +1 047,17 € à Sombreffe). Une réponse lit pendant 30 s au plus ; « Relire » continue la suite.

**Semaine contre semaine (28 décembre 2026, demande de l'utilisateur).** « N-1, mêmes semaines » compare la S45 à la S45, du lundi au dimanche, numéros et jours affichés. Le raccourci « La semaine d'avant » prend la dernière semaine finie et choisit ce mode, sauf si l'utilisateur a choisi le sien. L'année de la dernière semaine décide du décalage (364 ou 371 jours) ; une S53 face à une année de 52 semaines tombe sur la semaine suivante.
