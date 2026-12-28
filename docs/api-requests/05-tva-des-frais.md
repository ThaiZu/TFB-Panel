# 05 · TVA des frais

Chaque frais dit si la TVA est comprise et à quel taux. Le résultat du magasin peut alors se calculer hors TVA.

Écran du Panel : `Les chiffres › Frais` : colonnes « TVA comprise ? », « Taux », « Hors TVA » et « TVA », et l’ajout d’un frais.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

`GET` et `POST /shops/{id_shop}/costs`, `PATCH` et `DELETE /shops/costs/{id}`, `POST /shops/{id_shop}/costs/copy`. Un frais contient `id_cost`, `date`, `amount` et `description`. Aucun champ de TVA.

## Tables

### `shop_cost` (table existante, à compléter)

La table lue par `GET /shops/{id_shop}/costs`. Son nom est supposé : utiliser le vrai.

| Colonne à ajouter | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `vat_included` | TINYINT(1) | oui |  | 1 : montant TVA comprise. 0 : montant hors TVA ou sans TVA. Vide : pas encore indiqué |
| `vat_rate` | DECIMAL(5,2) | oui |  | 0, 6, 12 ou 21 |

### `shop_cost_vat_default`

Le choix du magasin pour chaque type de frais, proposé à la saisie suivante.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `id_cost` | INT UNSIGNED | non | → cost | Le type de frais |
| `vat_included` | TINYINT(1) | non |  | Même sens que ci-dessus |
| `vat_rate` | DECIMAL(5,2) | non |  | Le taux |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_cost_vat_default : id_shop
  cost ||--o{ shop_cost_vat_default : id_cost
```

### Migration SQL

```sql
ALTER TABLE shop_cost
  ADD COLUMN vat_included TINYINT(1) NULL,
  ADD COLUMN vat_rate DECIMAL(5,2) NULL;

CREATE TABLE shop_cost_vat_default (
  id_shop INT UNSIGNED NOT NULL,
  id_cost INT UNSIGNED NOT NULL,
  vat_included TINYINT(1) NOT NULL,
  vat_rate DECIMAL(5,2) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,id_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/shops/{id_shop}/costs?period=` | Existe : ajouter les champs de TVA |
| POST | `/shops/{id_shop}/costs` | Existe : accepter `vat_included` et `vat_rate` |
| PATCH | `/shops/costs/{id}` | Existe : accepter les deux champs |
| POST | `/shops/{id_shop}/costs/copy` | Existe : copier aussi les deux champs |
| GET | `/shops/{id_shop}/costs/vat-defaults` | Nouvelle : le choix par type de frais |
| PUT | `/shops/{id_shop}/costs/vat-defaults/{id_cost}` | Nouvelle : change ce choix |

Un frais dans la réponse :

```json
{
  "id": 881,
  "id_shop": 3,
  "id_cost": 14,
  "cost_name": "Électricité",
  "date": "2026-12-01",
  "amount": "1210.00",
  "description": "",
  "vat_included": true,
  "vat_rate": "21.00",
  "amount_net": "1000.00",
  "vat_amount": "210.00"
}
```

## Règles

- TVA comprise : `amount_net = amount / (1 + vat_rate / 100)`, arrondi au centime, et `vat_amount = amount - amount_net`.
- Hors TVA : `amount_net = amount` et `vat_amount = amount × vat_rate / 100`.
- Pas encore indiqué : les deux montants valent `null`. Ne jamais supposer un taux.
- Les frais déjà saisis restent vides après la migration.
- `amount` garde le montant saisi. Les anciens écrans continuent de marcher sans changement.
- `PATCH` et `DELETE` vérifient que le frais appartient au magasin du jeton, sinon 404.

## C'est prêt quand

- [ ] 1 210,00 € TVA comprise à 21 % donne 1 000,00 € et 210,00 €.
- [ ] Un frais ancien rend `null` pour les quatre champs.
- [ ] La copie du mois précédent garde le choix de TVA.
- [ ] Un ancien appel sans les nouveaux champs répond comme avant.
