# 03 · Primes

Le magasin voit les primes du mois, où en est chacun et qui gagne. Le réseau fixe ses primes ; le magasin peut ajouter les siennes.

Écran du Panel : `/panel/team/bonus`, l’onglet Primes de l’équipe et celui de la fiche d’une personne.

Lire d'abord [les règles communes](00-regles-communes.md). La prime Google dépend de la [fiche 23](23-google-et-reseaux-sociaux.md).

## Ce que TF Buddy a déjà

Les ventes par personne (`/shops/{id}/statistics/sales/employees/{date}`), les tickets avec leurs lignes et l'objectif du mois (`/panel/shops/{shopId}/targets`) existent. Il n'y a ni règle de prime ni résultat.

## Tables

### `employee_bonus_rule`

Une prime : ce qui compte, le seuil et le montant.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | oui |  | Le magasin ; vide : tout le réseau |
| `kind` | ENUM('cross_sell','store_record','store_target','google_rating','category','promotion','b2b') | non |  | Ce que la prime mesure |
| `label` | VARCHAR(120) | non |  | Le nom montré à l'équipe |
| `threshold` | DECIMAL(10,2) | oui |  | Le seuil : 55 (%), 4,5 (note), 100 (% de l'objectif) |
| `min_quantity` | INT UNSIGNED | oui |  | Pièces ou tickets au minimum |
| `min_hours` | DECIMAL(6,2) | oui |  | Heures prestées au minimum |
| `amount` | DECIMAL(8,2) | non |  | Le montant en euros |
| `winner` | ENUM('each','team','best') | non |  | Chaque personne, toute l'équipe, la meilleure |
| `valid_from` | DATE | non |  | Premier jour |
| `valid_to` | DATE | oui |  | Dernier jour ; vide : sans fin |
| `is_active` | TINYINT(1) DEFAULT 1 | non |  | En cours ou arrêtée |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `employee_bonus_rule_target`

Les catégories ou les produits d’une prime `category` ou `promotion`.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_rule` | BIGINT UNSIGNED | non | → `employee_bonus_rule` | La prime |
| `id_product_category` | INT UNSIGNED | oui | → product_category | Une catégorie |
| `id_product` | INT UNSIGNED | oui | → product | Ou un produit |

### `employee_bonus_result`

Le résultat gardé quand le mois est clos. Avant la clôture, tout est calculé à la demande.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_rule` | BIGINT UNSIGNED | non | → `employee_bonus_rule` | La prime |
| `period` | CHAR(7) | non |  | Le mois, AAAA-MM |
| `id_employee` | INT UNSIGNED | non | → franchisee_employee | La personne |
| `measured` | DECIMAL(12,2) | oui |  | Ce qu'elle a fait |
| `is_won` | TINYINT(1) | non |  | Gagnée ou non |
| `amount` | DECIMAL(8,2) DEFAULT 0 | non |  | Le montant gagné |
| `paid_at` | DATETIME | oui |  | Le jour où le magasin l'a marquée payée |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ employee_bonus_result : id_shop
  shops ||--o{ employee_bonus_rule : id_shop
  employee_bonus_rule ||--o{ employee_bonus_rule_target : id_rule
  product_category |o--o{ employee_bonus_rule_target : id_product_category
  product |o--o{ employee_bonus_rule_target : id_product
  employee_bonus_rule ||--o{ employee_bonus_result : id_rule
  franchisee_employee ||--o{ employee_bonus_result : id_employee
```

### Migration SQL

```sql
CREATE TABLE employee_bonus_rule (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  kind ENUM('cross_sell','store_record','store_target','google_rating','category','promotion','b2b') NOT NULL,
  label VARCHAR(120) NOT NULL,
  threshold DECIMAL(10,2) NULL,
  min_quantity INT UNSIGNED NULL,
  min_hours DECIMAL(6,2) NULL,
  amount DECIMAL(8,2) NOT NULL,
  winner ENUM('each','team','best') NOT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bonus_rule (id_shop, valid_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_bonus_rule_target (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_rule BIGINT UNSIGNED NOT NULL,
  id_product_category INT UNSIGNED NULL,
  id_product INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_bonus_target (id_rule),
  CONSTRAINT fk_employee_bonus_rule_target_1 FOREIGN KEY (id_rule) REFERENCES employee_bonus_rule (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_bonus_result (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_rule BIGINT UNSIGNED NOT NULL,
  period CHAR(7) NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  measured DECIMAL(12,2) NULL,
  is_won TINYINT(1) NOT NULL,
  amount DECIMAL(8,2) NOT NULL DEFAULT 0,
  paid_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bonus_result (id_rule, period, id_shop, id_employee),
  CONSTRAINT fk_employee_bonus_result_2 FOREIGN KEY (id_rule) REFERENCES employee_bonus_rule (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/bonuses?month=2026-12` | Les primes du mois, l'avancement et les gagnants |
| POST | `/bonuses/rules` | Ajoute une prime du magasin |
| PATCH | `/bonuses/rules/{id}` | Change ou arrête une prime du magasin |
| POST | `/bonuses/{month}/close` | Fige les résultats d'un mois terminé |
| PATCH | `/bonuses/results/{id}` | Marque une prime comme payée |

Réponse de `GET /bonuses` :

```json
{
  "data": {
    "month": "2026-12",
    "closed": false,
    "rules": [
      {
        "id": 3,
        "scope": "network",
        "kind": "cross_sell",
        "label": "Ventes croisées",
        "threshold": "55.00",
        "amount": "50.00",
        "winner": "each",
        "shop_value": "58.00",
        "network_avg": "52.00",
        "employees": [
          {"id_employee": 41, "display_name": "Camille D.", "measured": "61.20", "eligible": true, "is_won": true, "amount": "50.00"}
        ]
      }
    ]
  }
}
```

## Règles

- Un magasin ne modifie que ses propres primes. Celles du réseau (`id_shop` vide) répondent 403.
- `network_avg` est une moyenne, sans nom de magasin ni de personne.
- Les heures prestées viennent du planning, absences déduites.
- Un mois clos ne bouge plus, même si une vente est corrigée ensuite. Refuser la clôture du mois en cours avec 409 `MONTH_NOT_FINISHED`.
- Le salaire horaire ne sort jamais dans cette réponse.
- La prime `google_rating` reste sans résultat tant que la note Google n'est pas dans TF Buddy.

## C'est prêt quand

- [ ] Les montants d'un mois recalculés à la main sur dix tickets donnent le même résultat.
- [ ] Une personne sous le minimum d'heures apparaît avec `eligible: false` et ne gagne rien.
- [ ] Après la clôture, corriger un ticket ne change pas le résultat.
