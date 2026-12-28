# 21 · Note du jour et défis de la semaine

Une note par jour pour expliquer les chiffres : la pluie, le four en panne, la kermesse. Et les défis de la semaine, imprimés sur le briefing.

Écran du Panel : `Les chiffres › La journée` et le briefing du lundi.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les notes de TF Buddy sont celles du consultant (`/consultant/shops/{shopId}/notes`). Le magasin n'en a pas.

## Tables

### `shop_day_note`

Une note par magasin et par jour.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `note_date` | DATE | non |  | Le jour |
| `body` | VARCHAR(2000) | non |  | Le texte |
| `author_name` | VARCHAR(80) | oui |  | Le prénom, si la personne le met |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_week_challenge`

Un défi de la semaine.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `monday` | DATE | non |  | La semaine où il se joue |
| `position` | TINYINT UNSIGNED | non |  | L'ordre, 1 à 5 |
| `body` | VARCHAR(300) | non |  | Le défi |
| `target_value` | DECIMAL(10,2) | oui |  | Le but chiffré |
| `target_unit` | VARCHAR(20) | oui |  | Pièces, %, € |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_week_challenge : id_shop
  shops ||--o{ shop_day_note : id_shop
```

### Migration SQL

```sql
CREATE TABLE shop_day_note (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  note_date DATE NOT NULL,
  body VARCHAR(2000) NOT NULL,
  author_name VARCHAR(80) NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_day_note (id_shop, note_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_week_challenge (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  monday DATE NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  body VARCHAR(300) NOT NULL,
  target_value DECIMAL(10,2) NULL,
  target_unit VARCHAR(20) NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_week_challenge (id_shop, monday, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/day-notes?from=&to=` | Les notes, et celles du même jour l'an passé |
| PUT | `/day-notes/{date}` | Écrit la note ; un texte vide l'efface |
| GET | `/week-challenges/{monday}` | Les défis d'une semaine |
| PUT | `/week-challenges/{monday}` | Remplace les défis de la semaine |

Réponse de `GET /day-notes` :

```json
{
  "data": {
    "items": [
      {
        "date": "2026-12-28",
        "body": "Four en panne jusqu'à 10 h",
        "author_name": "Camille",
        "version": 1,
        "last_year": {"date": "2025-12-29", "body": "Marché de Noël sur la place"}
      }
    ]
  }
}
```

Corps de `PUT /week-challenges/2027-01-04` :

```json
{
  "revision": "3a91bc",
  "items": [
    {"body": "Proposer une galette à chaque client", "target_value": "60.00", "target_unit": "pièces"}
  ]
}
```

## Règles

- Le même jour l'an passé est à 364 jours, pour comparer un lundi avec un lundi.
- Un jour sans note n'a pas de ligne. Ne pas rendre de texte vide.
- Refuser une date qui n'est pas un lundi pour les défis.
- Le texte est rendu tel quel, sans HTML.
- Le consultant du magasin peut lire la note du jour. Les autres magasins, non.

## C'est prêt quand

- [ ] Deux personnes qui écrivent la note en même temps : la seconde reçoit 409 et voit le texte déjà là.
- [ ] Effacer le texte retire la note.
- [ ] Les défis de la semaine s'impriment sur le briefing.
