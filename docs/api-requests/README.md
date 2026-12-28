# API manquantes pour le nouveau tableau de bord

Bonjour. Ces fiches s'adressent à l'agent de code qui travaille sur TF Buddy pour Szymon.

Le nouveau tableau de bord du Panel contient des écrans qui montrent encore des exemples, ou une partie seulement des chiffres, parce que TF Buddy n'a pas d'API pour eux. Il y en a 26. Chaque fiche décrit ce que l'écran attend, ce qui existe déjà, les tables, le SQL, les adresses, les règles et ce qu'il faut vérifier.

Lis d'abord [les règles communes](00-regles-communes.md), puis prends les fiches une par une. Les tables sont des propositions à rapprocher du vrai schéma. Si une table existante convient, utilise-la.

## Les 26 fiches

| N° | Fiche | Travail | Tables | Routes |
|---|---|---|---|---|
| 1 | [Absences et congés](01-absences.md) | À créer | 2 | 6 |
| 2 | [Roulements](02-roulements.md) | À créer | 3 | 4 |
| 3 | [Primes](03-primes.md) | À créer | 3 | 5 |
| 4 | [Formations](04-formations.md) | À créer | 1 | 4 |
| 5 | [TVA des frais](05-tva-des-frais.md) | Champs à ajouter | 2 | 6 |
| 6 | [Trésorerie](06-tresorerie.md) | À créer | 4 | 8 |
| 7 | [Fournisseurs et paiements](07-fournisseurs-et-paiements.md) | À créer | 2 | 6 |
| 8 | [Budget annuel](08-budget-annuel.md) | À créer | 3 | 4 |
| 9 | [Rappels de paiement automatiques](09-rappels-de-paiement.md) | À compléter | 4 | 7 |
| 10 | [Coffre](10-coffre.md) | À créer | 4 | 7 |
| 11 | [Comparaison au réseau](11-comparaison-au-reseau.md) | À compléter | 1 | 4 |
| 12 | [La promotion de chaque ligne de ticket](12-promotion-sur-le-ticket.md) | Champ à ajouter | 1 | 3 |
| 13 | [Lire toutes les promotions](13-lire-toutes-les-promotions.md) | À ouvrir au magasin | aucune | 2 |
| 14 | [Lancer un bundle](14-lancer-un-bundle.md) | À ouvrir au magasin | 1 | 4 |
| 15 | [Règles de fidélité et Bingo](15-regles-de-fidelite.md) | À ouvrir au magasin | aucune | 2 |
| 16 | [Profils de fidélité](16-profils-de-fidelite.md) | À créer | 1 | 3 |
| 17 | [Newsletter](17-newsletter.md) | À créer | 5 | 10 |
| 18 | [Contrôle qualité](18-controle-qualite.md) | À compléter | 2 | 5 |
| 19 | [Plan d’action](19-plan-d-action.md) | À créer | 3 | 7 |
| 20 | [Revue du soir](20-revue-du-soir.md) | À créer | 4 | 4 |
| 21 | [Note du jour et défis de la semaine](21-note-du-jour-et-defis.md) | À créer | 2 | 4 |
| 22 | [Journal des invendus](22-journal-des-invendus.md) | À ouvrir au magasin | 1 | 1 |
| 23 | [Google et réseaux sociaux](23-google-et-reseaux-sociaux.md) | À créer | 7 | 13 |
| 24 | [Catalogue du magasin](24-catalogue.md) | À créer | 3 | 8 |
| 25 | [Boîte mail et messages automatiques](25-boite-mail-et-messages-automatiques.md) | À créer | 4 | 13 |
| 26 | [Appels d’offres](26-appels-d-offres.md) | À créer | 4 | 9 |

Le nombre de tables compte celles à créer et celles à compléter. Le nombre de routes compte aussi celles qui existent et changent.

## Ordre proposé

1. Rapide, les données existent déjà : [La promotion de chaque ligne de ticket](12-promotion-sur-le-ticket.md), [Lire toutes les promotions](13-lire-toutes-les-promotions.md), [Règles de fidélité et Bingo](15-regles-de-fidelite.md), [Journal des invendus](22-journal-des-invendus.md), [TVA des frais](05-tva-des-frais.md), [Contrôle qualité](18-controle-qualite.md).
2. Utile chaque jour : [Absences et congés](01-absences.md), [Roulements](02-roulements.md), [Note du jour et défis de la semaine](21-note-du-jour-et-defis.md), [Revue du soir](20-revue-du-soir.md), [Rappels de paiement automatiques](09-rappels-de-paiement.md), [Lancer un bundle](14-lancer-un-bundle.md), [Plan d’action](19-plan-d-action.md).
3. Gestion et suivi : [Budget annuel](08-budget-annuel.md), [Fournisseurs et paiements](07-fournisseurs-et-paiements.md), [Trésorerie](06-tresorerie.md), [Coffre](10-coffre.md), [Formations](04-formations.md), [Profils de fidélité](16-profils-de-fidelite.md), [Comparaison au réseau](11-comparaison-au-reseau.md), [Primes](03-primes.md).
4. Projets plus longs : [Boîte mail et messages automatiques](25-boite-mail-et-messages-automatiques.md), [Google et réseaux sociaux](23-google-et-reseaux-sociaux.md), [Newsletter](17-newsletter.md), [Catalogue du magasin](24-catalogue.md), [Appels d’offres](26-appels-d-offres.md).

La fiche 7 demande une réponse avant le code : le contenu des pages « Fournisseurs » et « Paiements » n'est pas encore fixé. Pour la fiche 23, la demande d'accès chez Google et Meta peut partir tout de suite, car elle prend du temps.
