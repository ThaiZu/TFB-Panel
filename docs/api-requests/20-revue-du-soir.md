# 20 · Revue du soir

Avant la fermeture, quelques questions une par une : invendus notés, stock compté, commandes closes, tâches pas faites et pourquoi.

Écran du Panel : `/panel/tasks/today`, le bouton « Revue du soir ».

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les tâches, les invendus, le stock et les commandes se lisent. `GET /shops/{shopId}/task-reminders` donne les tâches en retard du jour. Rien ne garde les questions ni les réponses.

## Tables

### `evening_review_question`

Une question. Les lignes sans magasin sont celles du réseau.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | oui |  | Le magasin ; vide : tout le réseau |
| `question_key` | VARCHAR(40) | non |  | Un nom fixe : `waste`, `stock`, `orders`, `photos`… |
| `label` | VARCHAR(255) | non |  | La question |
| `check_kind` | ENUM('none','waste_entered','stock_counted','orders_closed','photos_done','tasks_done') DEFAULT 'none' | non |  | Ce que TF Buddy vérifie avant de la poser |
| `check_value` | INT | oui |  | Le seuil : jours, nombre ou % |
| `position` | SMALLINT UNSIGNED | non |  | L'ordre |
| `is_active` | TINYINT(1) DEFAULT 1 | non |  | Posée ou non |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `evening_review_choice`

Les réponses possibles d’une question.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_question` | BIGINT UNSIGNED | non | → `evening_review_question` | La question |
| `label` | VARCHAR(120) | non |  | Le texte du bouton |
| `is_ok` | TINYINT(1) | non |  | 1 : tout va bien |
| `position` | SMALLINT UNSIGNED | non |  | L'ordre |

### `shop_evening_review`

La revue d’un soir.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `review_date` | DATE | non |  | Le jour |
| `status` | ENUM('in_progress','closed') DEFAULT 'in_progress' | non |  | En cours ou finie |
| `id_employee` | INT UNSIGNED | oui | → franchisee_employee | Qui l'a faite |
| `closed_at` | DATETIME | oui |  | L'heure de fin |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_evening_review_answer`

Une réponse. Le texte de la question est gardé, au cas où elle change.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_review` | BIGINT UNSIGNED | non | → `shop_evening_review` | La revue |
| `id_question` | BIGINT UNSIGNED | oui | → `evening_review_question` | La question |
| `id_task` | INT UNSIGNED | oui | → task | Ou la tâche pas faite |
| `question_text` | VARCHAR(255) | non |  | La question posée |
| `answer_text` | VARCHAR(255) | non |  | La réponse choisie |
| `is_ok` | TINYINT(1) | non |  | Tout va bien ou non |
| `answered_by_check` | TINYINT(1) DEFAULT 0 | non |  | 1 : TF Buddy a vérifié, personne n'a répondu |
| `created_at` | DATETIME | non |  | Date de création |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_evening_review : id_shop
  shops ||--o{ evening_review_question : id_shop
  evening_review_question ||--o{ evening_review_choice : id_question
  franchisee_employee |o--o{ shop_evening_review : id_employee
  shop_evening_review ||--o{ shop_evening_review_answer : id_review
  evening_review_question |o--o{ shop_evening_review_answer : id_question
  task |o--o{ shop_evening_review_answer : id_task
```

### Migration SQL

```sql
CREATE TABLE evening_review_question (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  question_key VARCHAR(40) NOT NULL,
  label VARCHAR(255) NOT NULL,
  check_kind ENUM('none','waste_entered','stock_counted','orders_closed','photos_done','tasks_done') NOT NULL DEFAULT 'none',
  check_value INT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_question (id_shop, question_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE evening_review_choice (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_question BIGINT UNSIGNED NOT NULL,
  label VARCHAR(120) NOT NULL,
  is_ok TINYINT(1) NOT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_review_choice (id_question),
  CONSTRAINT fk_evening_review_choice_1 FOREIGN KEY (id_question) REFERENCES evening_review_question (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_evening_review (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  review_date DATE NOT NULL,
  status ENUM('in_progress','closed') NOT NULL DEFAULT 'in_progress',
  id_employee INT UNSIGNED NULL,
  closed_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evening_review (id_shop, review_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_evening_review_answer (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_review BIGINT UNSIGNED NOT NULL,
  id_question BIGINT UNSIGNED NULL,
  id_task INT UNSIGNED NULL,
  question_text VARCHAR(255) NOT NULL,
  answer_text VARCHAR(255) NOT NULL,
  is_ok TINYINT(1) NOT NULL,
  answered_by_check TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_review_answer (id_review),
  CONSTRAINT fk_shop_evening_review_answer_1 FOREIGN KEY (id_review) REFERENCES shop_evening_review (id) ON DELETE CASCADE,
  CONSTRAINT fk_shop_evening_review_answer_2 FOREIGN KEY (id_question) REFERENCES evening_review_question (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/evening-reviews/{date}` | Les questions à poser, les points déjà en ordre et les réponses |
| PUT | `/evening-reviews/{date}/answers` | Enregistre une ou plusieurs réponses |
| POST | `/evening-reviews/{date}/close` | Termine la revue |
| GET | `/evening-reviews?from=&to=` | L'historique |

Réponse de `GET /evening-reviews/2026-12-28` :

```json
{
  "data": {
    "date": "2026-12-28",
    "status": "in_progress",
    "checked": [
      {"question_key": "orders", "label": "Commandes closes", "is_ok": true}
    ],
    "questions": [
      {
        "id": 1,
        "question_key": "waste",
        "label": "Les invendus du jour ne sont pas notés.",
        "choices": [
          {"id": 1, "label": "Je le fais maintenant", "is_ok": true},
          {"id": 3, "label": "Oublié", "is_ok": false}
        ],
        "answer": null
      }
    ],
    "late_tasks": [
      {"id_task": 55, "name": "Nettoyer le four", "answer": null}
    ],
    "version": 1
  }
}
```

## Règles

- Une question avec vérification n'est posée que si le point n'est pas en ordre.
- La journée est celle du magasin. La revue reste ouverte jusqu'à 4 h le lendemain.
- Une revue finie ne se modifie plus.
- La raison d'une tâche pas faite s'écrit aussi dans la note de la tâche, pour ne pas la demander deux fois.
- Une vérification qui échoue pose la question, elle ne bloque pas la revue.

## C'est prêt quand

- [ ] Un soir où tout est en ordre ne pose aucune question.
- [ ] Quitter puis revenir reprend à la question suivante.
- [ ] Changer une question ne modifie pas les revues passées.
