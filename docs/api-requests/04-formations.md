# 04 · Formations

Pour chaque personne : les formations à suivre, où elle en est, la date limite et si le point est critique.

Écran du Panel : `/panel/training`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les formations du réseau existent (`/operational-framework/trainings`), ainsi que des sessions de cours (`/franchisee-shop/{id}/course-commissions`, `/franchisee-employee/{id}/courses`). La documentation signale que `GET /course-commission/{id_commission}/participants` échoue : la méthode appelée n'existe pas dans le contrôleur. Avant de créer la table, vérifier si les sessions de cours peuvent porter l'avancement.

## Tables

### `employee_training_assignment`

Une formation donnée à une personne. L’avancement est la part des trois étapes faites.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_employee` | INT UNSIGNED | non | → franchisee_employee | La personne |
| `id_training` | INT UNSIGNED | non | → operational_training | La formation du réseau (nom de table à confirmer) |
| `is_critical` | TINYINT(1) DEFAULT 0 | non |  | Point critique : hygiène, allergènes… |
| `due_date` | DATE | oui |  | Date limite |
| `read_at` | DATETIME | oui |  | Étape 1 : la fiche est lue |
| `quiz_passed_at` | DATETIME | oui |  | Étape 2 : le questionnaire est réussi |
| `observed_at` | DATETIME | oui |  | Étape 3 : le geste a été vu en magasin |
| `observed_by` | INT UNSIGNED | oui |  | Le compte qui l'a vu |
| `status` | ENUM('todo','in_progress','done','cancelled') DEFAULT 'todo' | non |  | Où en est la formation |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ employee_training_assignment : id_shop
  franchisee_employee ||--o{ employee_training_assignment : id_employee
  operational_training ||--o{ employee_training_assignment : id_training
```

### Migration SQL

```sql
CREATE TABLE employee_training_assignment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  id_training INT UNSIGNED NOT NULL,
  is_critical TINYINT(1) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  read_at DATETIME NULL,
  quiz_passed_at DATETIME NULL,
  observed_at DATETIME NULL,
  observed_by INT UNSIGNED NULL,
  status ENUM('todo','in_progress','done','cancelled') NOT NULL DEFAULT 'todo',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_training_employee (id_shop, id_employee, id_training),
  KEY idx_training_due (id_shop, status, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/trainings?status=&employee=` | L'équipe et ses formations |
| POST | `/trainings/assignments` | Donne une formation à une ou plusieurs personnes |
| PATCH | `/trainings/assignments/{id}` | Change la date limite ou coche une étape |
| POST | `/trainings/assignments/{id}/cancel` | Retire la formation |

Corps de `POST /trainings/assignments` :

```json
{
  "request_key": "c5b0f0a4-9f1c-4a63-8a53-2a4a7a2f9d01",
  "id_training": 8,
  "employee_ids": [41, 38],
  "due_date": "2027-01-15",
  "is_critical": true
}
```

Réponse de `GET /trainings` :

```json
{
  "data": {
    "summary": {"todo": 1, "in_progress": 1, "done": 1, "overdue": 0},
    "items": [
      {
        "id": 21,
        "id_employee": 38,
        "display_name": "Lucas L.",
        "training": {"id": 8, "name": "Hygiène et allergènes"},
        "is_critical": true,
        "due_date": "2027-01-15",
        "progress_percent": 67,
        "status": "in_progress",
        "overdue": false,
        "version": 2
      }
    ]
  }
}
```

## Règles

- `progress_percent` et `overdue` sont calculés, jamais envoyés par le Panel.
- Le statut passe à `done` quand les trois étapes sont faites.
- Donner deux fois la même formation à la même personne ne crée pas de doublon : rendre la ligne existante.
- Une personne partie garde son historique mais sort de la liste par défaut.
- Corriger aussi la route des participants, ou la retirer de la documentation.

## C'est prêt quand

- [ ] Une formation avec deux étapes sur trois affiche 67 %.
- [ ] Une date limite passée et non terminée sort dans `overdue`.
- [ ] La route des participants répond, ou n'existe plus.
