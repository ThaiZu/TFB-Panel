# 19 · Plan d’action

Les actions décidées avec le consultant, qui s’en charge et pour quand. À côté : la prochaine visite et les comptes rendus.

Écran du Panel : `/panel/tasks/action-plan`.

Lire d'abord [les règles communes](00-regles-communes.md). Le lien avec une photo refusée vient de la [fiche 18](18-controle-qualite.md).

## Ce que TF Buddy a déjà

Les visites existent côté consultant : `GET /consultant/visits`, `/consultant/visits/{id}/report`. Une visite a une date de début réelle, mais pas de date prévue. Il n'existe pas d'action à suivre.

## Tables

### `shop_action`

Une action à faire.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `title` | VARCHAR(190) | non |  | Ce qu'il faut faire |
| `detail` | TEXT | oui |  | Les précisions |
| `priority` | ENUM('high','normal','low') DEFAULT 'normal' | non |  | L'urgence |
| `assignee` | ENUM('shop','consultant','network') DEFAULT 'shop' | non |  | Qui s'en charge |
| `id_employee` | INT UNSIGNED | oui | → franchisee_employee | La personne du magasin |
| `due_date` | DATE | oui |  | La date limite |
| `status` | ENUM('open','in_progress','done','checked','cancelled') DEFAULT 'open' | non |  | Où elle en est |
| `id_visit` | INT UNSIGNED | oui | → consultant_visit | La visite d'où elle vient |
| `id_task_review` | BIGINT UNSIGNED | oui | → task_review | Ou la photo refusée |
| `done_at` | DATETIME | oui |  | Quand elle a été finie |
| `created_by` | INT UNSIGNED | non |  | Le compte qui l'a créée |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_action_event`

L’historique : chaque changement, message ou photo.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_action` | BIGINT UNSIGNED | non | → `shop_action` | L'action |
| `id_user` | INT UNSIGNED | non | → user | Qui |
| `from_status` | VARCHAR(20) | oui |  | L'état d'avant |
| `to_status` | VARCHAR(20) | oui |  | L'état d'après |
| `comment` | TEXT | oui |  | Le message |
| `id_attachment` | INT UNSIGNED | oui | → attachment | La photo |
| `created_at` | DATETIME | non |  | Date de création |

### `consultant_visit` (table existante, à compléter)

La table des visites. Son nom est supposé : utiliser le vrai.

| Colonne à ajouter | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `planned_for` | DATETIME | oui |  | La date prévue |
| `shared_at` | DATETIME | oui |  | Quand le compte rendu est partagé avec le magasin |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_action : id_shop
  franchisee_employee |o--o{ shop_action : id_employee
  consultant_visit |o--o{ shop_action : id_visit
  task_review |o--o{ shop_action : id_task_review
  shop_action ||--o{ shop_action_event : id_action
  user ||--o{ shop_action_event : id_user
  attachment |o--o{ shop_action_event : id_attachment
```

### Migration SQL

```sql
CREATE TABLE shop_action (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  detail TEXT NULL,
  priority ENUM('high','normal','low') NOT NULL DEFAULT 'normal',
  assignee ENUM('shop','consultant','network') NOT NULL DEFAULT 'shop',
  id_employee INT UNSIGNED NULL,
  due_date DATE NULL,
  status ENUM('open','in_progress','done','checked','cancelled') NOT NULL DEFAULT 'open',
  id_visit INT UNSIGNED NULL,
  id_task_review BIGINT UNSIGNED NULL,
  done_at DATETIME NULL,
  created_by INT UNSIGNED NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_action_shop (id_shop, status, due_date),
  KEY idx_action_visit (id_visit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_action_event (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_action BIGINT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status VARCHAR(20) NULL,
  comment TEXT NULL,
  id_attachment INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_action_event (id_action, created_at),
  CONSTRAINT fk_shop_action_event_1 FOREIGN KEY (id_action) REFERENCES shop_action (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE consultant_visit
  ADD COLUMN planned_for DATETIME NULL,
  ADD COLUMN shared_at DATETIME NULL;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/actions?status=` | Les actions, la plus proche en premier |
| POST | `/actions` | Ajoute une action |
| PATCH | `/actions/{id}` | Change l'état, la personne ou la date |
| POST | `/actions/{id}/events` | Ajoute un message ou une photo |
| GET | `/actions/{id}/events` | L'historique |
| GET | `/visits` | La prochaine visite et les précédentes |
| GET | `/visits/{id}/report` | Le compte rendu partagé |

Réponse de `GET /actions` :

```json
{
  "data": {
    "summary": {"open": 3, "overdue": 1},
    "items": [
      {
        "id": 18,
        "title": "Refaire les étiquettes de la vitrine",
        "priority": "high",
        "assignee": "shop",
        "employee": {"id": 41, "display_name": "Camille D."},
        "due_date": "2027-01-05",
        "overdue": false,
        "status": "in_progress",
        "source": {"kind": "visit", "id": 77, "date": "2026-12-17"},
        "comments": 2,
        "version": 3
      }
    ]
  }
}
```

## Règles

- Le magasin fait passer une action jusqu'à `done`. Seuls le consultant et le réseau la passent en `checked`.
- Il ne supprime pas une action du consultant. Il peut répondre.
- Chaque changement d'état écrit une ligne d'historique dans la même transaction.
- Une visite n'est visible qu'une fois son compte rendu partagé. La prochaine visite montre seulement sa date.
- Les notes internes du consultant (`/consultant/shops/{shopId}/notes`) ne sortent jamais ici.

## C'est prêt quand

- [ ] Une action créée par le consultant apparaît dans le Panel avec sa visite.
- [ ] Une action en retard sort dans `overdue`.
- [ ] Un compte rendu pas encore partagé répond 404 au magasin.
