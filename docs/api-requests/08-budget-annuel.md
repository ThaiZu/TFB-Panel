# 08 · Budget annuel

Le budget de l’année, mois par mois et poste par poste, à côté du réalisé.

Écran du Panel : `/panel/finance/budget`.

Lire d'abord [les règles communes](00-regles-communes.md). Le hors TVA dépend de la [fiche 05](05-tva-des-frais.md).

## Ce que TF Buddy a déjà

Les objectifs du mois se lisent avec `GET /panel/shops/{shopId}/targets`. Ils s'écrivent côté réseau (`PUT /admin/shops/{shopId}/targets`). Un objectif porte sur une mesure, pas sur un poste de dépense.

## Tables

### `shop_budget`

Le budget d’une année.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `fiscal_year` | SMALLINT UNSIGNED | non |  | L'année |
| `status` | ENUM('draft','validated') DEFAULT 'draft' | non |  | En préparation ou validé |
| `validated_at` | DATETIME | oui |  | Le jour de la validation |
| `validated_by` | INT UNSIGNED | oui |  | Le compte qui a validé |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_budget_line`

Un montant par poste et par mois, hors TVA.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_budget` | BIGINT UNSIGNED | non | → `shop_budget` | Le budget |
| `month` | TINYINT UNSIGNED | non |  | 1 à 12 |
| `category` | ENUM('revenue','material','staff','overhead','energy','royalty','other') | non |  | Le poste |
| `amount` | DECIMAL(12,2) | non |  | Le montant prévu |

### `cost_budget_category`

À quel poste du budget va chaque type de frais. Réglé par le réseau.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_cost` | INT UNSIGNED | non | PK | Le type de frais de `GET /costs` |
| `category` | ENUM('overhead','energy','royalty','other') | non |  | Le poste |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_budget : id_shop
  shop_budget ||--o{ shop_budget_line : id_budget
```

### Migration SQL

```sql
CREATE TABLE shop_budget (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  fiscal_year SMALLINT UNSIGNED NOT NULL,
  status ENUM('draft','validated') NOT NULL DEFAULT 'draft',
  validated_at DATETIME NULL,
  validated_by INT UNSIGNED NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shop_budget (id_shop, fiscal_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_budget_line (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_budget BIGINT UNSIGNED NOT NULL,
  month TINYINT UNSIGNED NOT NULL,
  category ENUM('revenue','material','staff','overhead','energy','royalty','other') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_budget_line (id_budget, month, category),
  CONSTRAINT fk_shop_budget_line_1 FOREIGN KEY (id_budget) REFERENCES shop_budget (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cost_budget_category (
  id_cost INT UNSIGNED NOT NULL,
  category ENUM('overhead','energy','royalty','other') NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/budgets/{year}` | Le budget et le réalisé, mois par mois |
| PUT | `/budgets/{year}` | Enregistre toutes les lignes |
| POST | `/budgets/{year}/copy` | Part du réalisé ou du budget de l'année précédente |
| POST | `/budgets/{year}/validate` | Valide le budget |

Réponse de `GET /budgets/2026` (un mois) :

```json
{
  "data": {
    "year": 2026,
    "status": "validated",
    "version": 3,
    "months": [
      {
        "month": 7,
        "complete": true,
        "costs_without_vat": 2,
        "lines": [
          {"category": "revenue", "budget": "54120.00", "actual": "54700.00"},
          {"category": "material", "budget": "17318.00", "actual": "17504.00"}
        ],
        "remaining": {"budget": "16589.00", "actual": "16663.00"}
      }
    ]
  }
}
```

## Règles

- Le réalisé est calculé avec les mêmes données que le résultat du magasin. Il n'est jamais enregistré.
- Reste = chiffre d'affaires − tous les autres postes.
- Un mois pas fini rend `complete: false`. Un mois à venir rend `actual: null`, pas zéro.
- Tout est hors TVA. Un frais sans TVA indiquée compte dans `costs_without_vat`.
- Un budget validé se modifie encore, mais repasse en `draft`.
- Un type de frais sans poste va dans `other`.

## C'est prêt quand

- [ ] Le réalisé d'un mois clos est égal à celui de l'écran Résultat.
- [ ] L'année est égale à la somme des douze mois.
- [ ] Une écriture faite avec une ancienne version reçoit 409.
