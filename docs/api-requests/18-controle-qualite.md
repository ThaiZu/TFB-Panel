# 18 · Contrôle qualité

Le magasin voit la note de chaque photo, les remarques posées dessus et les points à corriger des 30 derniers jours.

Écran du Panel : `/panel/tasks/today`, la carte « Contrôle qualité » et la note de chaque photo ; l’onglet Contrôle du téléphone.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Le consultant note une photo avec `POST /consultant/shops/{shopId}/task-reviews` (`checklist_id`, `task_id`, `review_date`, `completion_id`, `is_accepted`, `rating` de 1 à 5, `comment`). Aucune lecture n'est documentée pour le magasin. Les notes sont donc déjà enregistrées ; il manque de quoi les lire, les repères sur la photo et la réponse du magasin.

## Tables

### `task_review_mark`

Un repère posé sur la photo.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_review` | BIGINT UNSIGNED | non | → task_review | L'avis (nom de table à confirmer) |
| `position_x` | DECIMAL(5,2) | non |  | En % de la largeur, depuis la gauche |
| `position_y` | DECIMAL(5,2) | non |  | En % de la hauteur, depuis le haut |
| `label` | VARCHAR(255) | non |  | La remarque |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |

### `task_review_correction`

La suite donnée à une photo refusée.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_review` | BIGINT UNSIGNED | non | → task_review | L'avis |
| `status` | ENUM('open','answered','closed') DEFAULT 'open' | non |  | À corriger, répondu, réglé |
| `answer` | TEXT | oui |  | La réponse du magasin |
| `id_attachment` | INT UNSIGNED | oui | → attachment | La nouvelle photo |
| `answered_at` | DATETIME | oui |  | Quand le magasin a répondu |
| `closed_at` | DATETIME | oui |  | Quand le consultant a réglé le point |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ task_review_correction : id_shop
  task_review ||--o{ task_review_mark : id_review
  task_review ||--o{ task_review_correction : id_review
  attachment |o--o{ task_review_correction : id_attachment
```

### Migration SQL

```sql
CREATE TABLE task_review_mark (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_review BIGINT UNSIGNED NOT NULL,
  position_x DECIMAL(5,2) NOT NULL,
  position_y DECIMAL(5,2) NOT NULL,
  label VARCHAR(255) NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_review_mark (id_review)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE task_review_correction (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_review BIGINT UNSIGNED NOT NULL,
  status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  answer TEXT NULL,
  id_attachment INT UNSIGNED NULL,
  answered_at DATETIME NULL,
  closed_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_correction (id_review),
  KEY idx_correction_open (id_shop, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/task-reviews?from=&to=&status=` | Les avis de la période |
| GET | `/task-reviews/{id}` | Un avis, sa photo et ses repères |
| GET | `/task-reviews/summary?days=30` | La note moyenne et les points encore ouverts |
| POST | `/task-reviews/{id}/answer` | La réponse du magasin, avec une photo si besoin |
| POST | `/api/v1/consultant/shops/{shopId}/task-reviews` | Existe, adresse complète : accepter aussi `marks` |

Réponse de `GET /task-reviews/{id}` :

```json
{
  "data": {
    "id": 702,
    "task": {"id": 55, "name": "Vitrine du matin"},
    "date": "2026-12-27",
    "completion": {"id": 9310, "completed_at": "2026-12-27T07:12:00+01:00", "completed_by": "Camille D."},
    "rating": 2,
    "is_accepted": false,
    "comment": "Étiquettes manquantes",
    "photo": {"url": "https://example.com/photo", "expires_at": "2026-12-28T10:20:00+01:00"},
    "marks": [
      {"id": 1, "x": "42.50", "y": "61.00", "label": "Pas de prix"}
    ],
    "correction": {"status": "open", "answer": null}
  }
}
```

## Règles

- Un point à corriger s'ouvre tout seul quand `is_accepted` vaut 0. Une photo sans avis n'est pas une faute.
- Le magasin répond, mais ne change ni la note ni la remarque. Seul le consultant règle le point.
- Si le consultant change son avis, garder l'ancien dans l'historique.
- La photo s'ouvre avec une adresse signée de courte durée, donnée après contrôle du magasin.
- Le nom du consultant peut sortir. Son e-mail et son numéro, non.
- La moyenne ne compte que les photos notées, et donne leur nombre.

## C'est prêt quand

- [ ] Une photo refusée par le consultant apparaît au magasin avec ses repères au bon endroit.
- [ ] La réponse du magasin est visible du consultant.
- [ ] Un avis d'un autre magasin répond 404.
