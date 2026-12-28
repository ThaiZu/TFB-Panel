# 06 · Trésorerie

Le magasin voit l’argent prévu à la fin de chaque semaine et les semaines où il passe sous son minimum. Le dimanche, il note le vrai solde de la banque.

Écran du Panel : `/panel/finance/cash`.

Lire d'abord [les règles communes](00-regles-communes.md). Les factures à payer viennent de la [fiche 07](07-fournisseurs-et-paiements.md).

## Ce que TF Buddy a déjà

Les ventes passées et l'objectif du mois se lisent. Il n'existe ni solde, ni prévision, ni échéance de paiement.

## Tables

### `shop_cash_plan`

Les réglages, une ligne par magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `first_monday` | DATE | non |  | La première semaine du plan |
| `opening_balance` | DECIMAL(12,2) | non |  | Le solde au départ |
| `minimum_balance` | DECIMAL(12,2) DEFAULT 0 | non |  | Le minimum à garder |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_cash_balance`

Le solde réel noté par le magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `balance_date` | DATE | non | PK | Le jour du solde |
| `amount` | DECIMAL(12,2) | non |  | Le solde, négatif si découvert |
| `source` | ENUM('manual','bank') DEFAULT 'manual' | non |  | Saisi, ou lu à la banque plus tard |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_cash_movement`

Une entrée ou une sortie prévue, une fois ou répétée.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `direction` | ENUM('in','out') | non |  | Entrée ou sortie |
| `category` | ENUM('supplier','staff','rent','energy','royalty','tax','loan','other') | non |  | Le poste |
| `label` | VARCHAR(120) | non |  | Le nom |
| `amount` | DECIMAL(12,2) | non |  | Toujours positif, TVA comprise |
| `first_date` | DATE | non |  | La première échéance |
| `recurrence` | ENUM('none','weekly','monthly','quarterly','yearly') DEFAULT 'none' | non |  | La répétition |
| `last_date` | DATE | oui |  | La dernière échéance ; vide : sans fin |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_cash_sales_forecast`

Les ventes prévues d’une semaine, quand le magasin corrige le calcul.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `monday` | DATE | non | PK | La semaine |
| `amount` | DECIMAL(12,2) | non |  | Les ventes prévues, TVA comprise |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_cash_sales_forecast : id_shop
  shops ||--o{ shop_cash_movement : id_shop
  shops ||--o{ shop_cash_balance : id_shop
  shops ||--o{ shop_cash_plan : id_shop
```

### Migration SQL

```sql
CREATE TABLE shop_cash_plan (
  id_shop INT UNSIGNED NOT NULL,
  first_monday DATE NOT NULL,
  opening_balance DECIMAL(12,2) NOT NULL,
  minimum_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_balance (
  id_shop INT UNSIGNED NOT NULL,
  balance_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  source ENUM('manual','bank') NOT NULL DEFAULT 'manual',
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,balance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_movement (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  direction ENUM('in','out') NOT NULL,
  category ENUM('supplier','staff','rent','energy','royalty','tax','loan','other') NOT NULL,
  label VARCHAR(120) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  first_date DATE NOT NULL,
  recurrence ENUM('none','weekly','monthly','quarterly','yearly') NOT NULL DEFAULT 'none',
  last_date DATE NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cash_movement (id_shop, first_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_sales_forecast (
  id_shop INT UNSIGNED NOT NULL,
  monday DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,monday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/cash-plan?weeks=18` | Les semaines calculées, le point le plus bas et le minimum |
| PUT | `/cash-plan` | Change les réglages |
| PUT | `/cash-plan/balances/{date}` | Note le solde réel d'un jour |
| PUT | `/cash-plan/sales/{monday}` | Corrige les ventes prévues, ou revient au calcul avec `null` |
| GET | `/cash-plan/movements` | Les entrées et sorties prévues |
| POST | `/cash-plan/movements` | Ajoute une entrée ou une sortie |
| PATCH | `/cash-plan/movements/{id}` | La change |
| DELETE | `/cash-plan/movements/{id}` | La supprime |

Réponse de `GET /cash-plan` :

```json
{
  "data": {
    "minimum_balance": "5000.00",
    "lowest": {"monday": "2027-01-18", "amount": "2606.00"},
    "weeks_below_minimum": 2,
    "version": 4,
    "weeks": [
      {
        "monday": "2026-12-28",
        "opening": "17468.00",
        "sales": "12300.00",
        "sales_source": "last_year",
        "in": "0.00",
        "out": "14120.00",
        "closing": "15648.00",
        "actual": null,
        "movements": [
          {"id": 9, "label": "Loyer", "category": "rent", "direction": "out", "date": "2027-01-01", "amount": "4200.00"}
        ]
      }
    ]
  }
}
```

## Règles

- Solde de fin = solde de début + ventes + entrées − sorties.
- Un solde réel remplace le calcul : la semaine suivante part de lui.
- Sans correction, les ventes prévues sont celles de la même semaine l'an passé, décalée de 364 jours. À défaut, l'objectif du mois réparti sur ses jours. `sales_source` dit laquelle : `manual`, `last_year`, `target` ou `none`.
- Une échéance mensuelle le 31 tombe le dernier jour des mois plus courts.
- Les factures ouvertes de la fiche 07 s'ajoutent à leur date d'échéance, sans être recopiées ici.

## C'est prêt quand

- [ ] Un plan de 18 semaines recalculé dans un tableur donne les mêmes soldes.
- [ ] Noter un solde réel change toutes les semaines suivantes et aucune avant.
- [ ] Une facture payée disparaît des sorties prévues.
