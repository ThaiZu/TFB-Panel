# Règles communes

Ces règles valent pour les 26 fiches. Une fiche ne les répète pas ; quand elle dit autre chose, c'est elle qui compte.

## D'où viennent ces fiches

Les routes citées comme existantes viennent de la documentation du serveur de test (`https://test.tfbuddy.com/docs/openapi.json`), lue le 28 décembre 2026. Rien n'a été essayé avec un vrai compte de magasin.

Le schéma de la base de TF Buddy n'est pas visible d'ici. Les tables sont donc des propositions. Avant d'écrire une migration :

1. Chercher si une table existante garde déjà l'information. Si oui, l'utiliser et adapter la fiche.
2. Remplacer les noms supposés (`shops`, `franchisee_employee`, `client`, `task_review`, `consultant_visit`…) par les vrais.
3. Reprendre le type exact des clés existantes, signé ou non, avant de poser une clé étrangère. Le SQL des fiches ne crée de clé étrangère qu'entre les nouvelles tables.
4. Suivre le système de migration du dépôt, avec le retour en arrière.

Dans les tableaux, `→` indique vers quelle table pointe la colonne.

## Accès

Reprendre le contrôle des routes `/panel/shops/{shop}/webshop-weekday-discounts` et `/panel/shops/{shop}/franchise/campaigns`.

- Le jeton est un jeton d'accès du Panel, avec un `sub` positif.
- Le magasin de l'adresse est celui du jeton. Sinon répondre 404, comme aujourd'hui.
- Le numéro d'une ligne ne suffit jamais : chaque requête SQL filtre aussi sur `id_shop`. Pour une table fille, passer par la table mère.
- L'auteur vient du jeton. Un auteur ou un magasin envoyé dans le corps est refusé.

## Réponses

- Une réussite rend `{"data": …}` avec `Cache-Control: private, no-store`. Les routes qui existent déjà gardent leur format.
- Les montants sont des chaînes avec deux décimales et un point : `"1210.00"`. Pas de nombre à virgule flottante.
- Les jours s'écrivent `AAAA-MM-JJ`. Les heures datées portent leur fuseau : `2026-12-28T18:42:10+01:00`.
- Un jour est un jour du magasin, dans son fuseau.
- Ce qui n'est pas connu vaut `null`. Zéro veut dire zéro.
- Une liste rend 50 lignes par page, 200 au plus, sauf si la fiche dit autrement.

## Écritures

- Un champ inconnu ou une valeur invalide répond 422, avec le nom du champ dans `errors`.
- Une modification envoie la `version` lue. Si elle a changé, répondre 409 avec la version actuelle, sans rien écrire. Quand une route remplace une liste entière, `revision` joue le même rôle.
- Une création envoie un `request_key` au format UUID. Le même envoi répété rend la même réponse, sans créer deux lignes. Le même `request_key` avec un autre contenu répond 409.
- Garder ces clés dans la table d'idempotence existante s'il y en a une. Sinon en créer une seule pour toutes les fiches, avec le magasin, la clé, l'empreinte du contenu et la réponse.
- Tout ce qui va ensemble s'écrit dans une seule transaction.

| Code | Quand |
|---|---|
| 400 | Le corps ou la période est illisible |
| 401 | Pas de jeton, ou jeton expiré |
| 403 | Le compte n'a pas le droit de faire cette action |
| 404 | La ligne n'existe pas, ou elle est à un autre magasin |
| 409 | La version a changé, ou l'action n'est plus possible |
| 422 | Un champ est refusé |

## Base de données

- MySQL ou MariaDB, InnoDB, `utf8mb4`.
- `id_shop` vide veut dire « tout le réseau ». Un index unique laisse passer plusieurs valeurs vides : le vérifier aussi dans le code.
- Les fichiers restent dans le stockage actuel. La base garde le numéro de la pièce jointe.
- Les données d'une personne se suppriment ou se rendent anonymes avec les règles déjà en place dans TF Buddy. S'il n'y en a pas pour un type de donnée, demander la durée avant de livrer.

## Livraison

Faire une fiche par pull request. Pour chacune :

- la migration et son retour en arrière ;
- les tests de la fiche, plus un test avec le compte d'un autre magasin et un test de version dépassée ;
- la documentation OpenAPI à jour, avec le détail des réponses et pas seulement `object` ;
- un essai sur le serveur de test avant la production.

Répondre ensuite avec les vrais noms de tables, les écarts par rapport à la fiche et la date de mise en test. Le Panel sera branché à ce moment-là.
