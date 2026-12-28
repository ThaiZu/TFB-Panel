# 02 · Roulements

Quatre roulements, A à D, sur deux semaines. Chaque personne reçoit une lettre, et le planning de la semaine se remplit à partir de là.

Écran du Panel : `/panel/team/rotations`.

Lire d'abord [les règles communes](00-regles-communes.md). Les jours d’absence viennent de la [fiche 01](01-absences.md) ; les roulements peuvent sortir avant.

## Ce que TF Buddy a déjà

Le planning jour par jour existe (`/schedule`, `/shops/{shopId}/schedule`). Rien ne garde une semaine type.

## Tables

### `shop_rotation_setting`

Les réglages du magasin, une ligne par magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `first_monday` | DATE | non |  | Un lundi où commence la semaine 1 |
| `morning_start` | TIME | non |  | Début du matin |
| `morning_end` | TIME | non |  | Fin du matin |
| `afternoon_start` | TIME | non |  | Début de l'après-midi |
| `afternoon_end` | TIME | non |  | Fin de l'après-midi |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_rotation_slot`

La grille : ce que fait chaque lettre, chaque jour des deux semaines. 56 lignes par magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `letter` | CHAR(1) | non | PK | A, B, C ou D |
| `week_number` | TINYINT UNSIGNED | non | PK | 1 ou 2 |
| `weekday` | TINYINT UNSIGNED | non | PK | 1 pour lundi, 7 pour dimanche |
| `slot` | ENUM('off','morning','afternoon') DEFAULT 'off' | non |  | Repos, matin ou après-midi |

### `shop_rotation_employee`

La lettre de chaque personne.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `id_employee` | INT UNSIGNED | non | → franchisee_employee | La personne |
| `letter` | CHAR(1) | non |  | A, B, C ou D |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_rotation_employee : id_shop
  shops ||--o{ shop_rotation_slot : id_shop
  shops ||--o{ shop_rotation_setting : id_shop
  franchisee_employee ||--o{ shop_rotation_employee : id_employee
```

### Migration SQL

```sql
CREATE TABLE shop_rotation_setting (
  id_shop INT UNSIGNED NOT NULL,
  first_monday DATE NOT NULL,
  morning_start TIME NOT NULL,
  morning_end TIME NOT NULL,
  afternoon_start TIME NOT NULL,
  afternoon_end TIME NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rotation_slot (
  id_shop INT UNSIGNED NOT NULL,
  letter CHAR(1) NOT NULL,
  week_number TINYINT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  slot ENUM('off','morning','afternoon') NOT NULL DEFAULT 'off',
  PRIMARY KEY (id_shop,letter,week_number,weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rotation_employee (
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  letter CHAR(1) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,id_employee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/rotations` | Les réglages, la grille et les lettres |
| PUT | `/rotations` | Remplace les réglages et la grille entière |
| PUT | `/rotations/employees/{employee}` | Donne une lettre à une personne, ou la retire avec `null` |
| POST | `/rotations/apply` | Remplit une semaine du planning, ou montre ce qui serait créé |

Corps de `POST /rotations/apply` :

```json
{"request_key": "0f7a7f39-1d32-4b6e-8a41-9c0c3a1f22b7", "monday": "2027-01-04", "dry_run": true}
```

Réponse :

```json
{
  "data": {
    "monday": "2027-01-04",
    "week_number": 2,
    "created": [
      {"id_employee": 41, "work_date": "2027-01-06", "start_hour": "07:00", "end_hour": "14:00", "id_schedule": null}
    ],
    "skipped": [
      {"id_employee": 38, "work_date": "2027-01-06", "reason": "ALREADY_PLANNED"}
    ],
    "without_letter": [52]
  }
}
```

## Règles

- La semaine 1 ou 2 se calcule avec `first_monday`. Refuser une date qui n'est pas un lundi.
- Remplir une semaine n'efface et ne modifie jamais un service déjà prévu. Ces jours sortent dans `skipped`.
- Sauter les personnes inactives et les jours d'absence, avec la raison `INACTIVE` ou `ABSENT`.
- `dry_run` à vrai n'écrit rien. À faux, tout est créé dans une seule transaction.
- Les services créés sont des services normaux : le magasin les change ensuite comme les autres.

## C'est prêt quand

- [ ] Deux semaines de suite donnent la grille 1 puis la grille 2.
- [ ] Le même `request_key` envoyé deux fois ne crée pas deux fois les services.
- [ ] Un service posé à la main avant le remplissage est intact après.
