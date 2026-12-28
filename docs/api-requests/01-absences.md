# 01 · Absences et congés

Le magasin note qui est absent, quels jours et pourquoi. Il voit ce que l’absence coûte et choisit un remplaçant, jour par jour.

Écran du Panel : `/panel/team/absences`, et le bouton « Absente ou en congé » du planning.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Le planning se lit avec `GET /shops/{shopId}/schedule` et s'écrit avec `POST /schedule`, `PATCH /schedule/{scheduleId}` et `PUT /shops/{shopId}/schedule`. Un service contient l'employé, le jour et les heures, rien d'autre. L'employé a déjà `money_per_hour` et `employment_type`. Il n'existe aucune route d'absence.

## Tables

### `shop_employee_absence`

Une ligne par absence, de son premier à son dernier jour.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_employee` | INT UNSIGNED | non | → franchisee_employee | La personne absente |
| `date_from` | DATE | non |  | Premier jour |
| `date_to` | DATE | non |  | Dernier jour |
| `kind` | ENUM('sick','paid_leave','circumstantial','unpaid','unjustified') | non |  | Maladie, congé payé, congé de circonstance, sans solde, injustifiée |
| `is_paid` | TINYINT(1) | non |  | 1 : le magasin continue de payer |
| `certificate_received` | TINYINT(1) DEFAULT 0 | non |  | Le certificat est arrivé |
| `status` | ENUM('active','cancelled') DEFAULT 'active' | non |  | Une absence annulée reste dans l'historique |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_employee_absence_shift`

Une ligne par service touché. Elle garde les heures et le taux du jour, même si le service change ensuite.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_absence` | BIGINT UNSIGNED | non | → `shop_employee_absence` | L'absence |
| `id_schedule` | INT UNSIGNED | oui | → franchisee_employee_schedule | Le service prévu ; vide s'il a été retiré du planning |
| `work_date` | DATE | non |  | Le jour |
| `start_hour` | TIME | non |  | Début prévu |
| `end_hour` | TIME | non |  | Fin prévue |
| `hourly_cost` | DECIMAL(8,2) | non |  | Coût horaire de la personne ce jour-là |
| `replacement_kind` | ENUM('none','employee','external') DEFAULT 'none' | non |  | Personne, quelqu'un de l'équipe, quelqu'un d'extérieur |
| `id_replacement_employee` | INT UNSIGNED | oui | → franchisee_employee | Le remplaçant de l'équipe |
| `id_replacement_schedule` | INT UNSIGNED | oui | → franchisee_employee_schedule | Son service au planning |
| `external_name` | VARCHAR(80) | oui |  | Le nom du renfort extérieur |
| `external_hourly_cost` | DECIMAL(8,2) | oui |  | Son coût horaire |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_employee_absence : id_shop
  franchisee_employee ||--o{ shop_employee_absence : id_employee
  shop_employee_absence ||--o{ shop_employee_absence_shift : id_absence
  franchisee_employee_schedule |o--o{ shop_employee_absence_shift : id_schedule
  franchisee_employee |o--o{ shop_employee_absence_shift : id_replacement_employee
  franchisee_employee_schedule |o--o{ shop_employee_absence_shift : id_replacement_schedule
```

### Migration SQL

```sql
CREATE TABLE shop_employee_absence (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  kind ENUM('sick','paid_leave','circumstantial','unpaid','unjustified') NOT NULL,
  is_paid TINYINT(1) NOT NULL,
  certificate_received TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_absence_period (id_shop, date_from, date_to),
  KEY idx_absence_employee (id_employee, date_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_employee_absence_shift (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_absence BIGINT UNSIGNED NOT NULL,
  id_schedule INT UNSIGNED NULL,
  work_date DATE NOT NULL,
  start_hour TIME NOT NULL,
  end_hour TIME NOT NULL,
  hourly_cost DECIMAL(8,2) NOT NULL,
  replacement_kind ENUM('none','employee','external') NOT NULL DEFAULT 'none',
  id_replacement_employee INT UNSIGNED NULL,
  id_replacement_schedule INT UNSIGNED NULL,
  external_name VARCHAR(80) NULL,
  external_hourly_cost DECIMAL(8,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_absence_shift (id_absence, work_date, start_hour),
  CONSTRAINT fk_shop_employee_absence_shift_1 FOREIGN KEY (id_absence) REFERENCES shop_employee_absence (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/absences?from=&to=` | Les absences de la période, avec leurs services |
| POST | `/absences/preview` | Calcule les services touchés et les coûts, sans rien écrire |
| POST | `/absences` | Enregistre l'absence |
| PATCH | `/absences/{id}` | Change les dates, le motif ou le certificat |
| POST | `/absences/{id}/cancel` | Annule l'absence et remet les services retirés |
| PUT | `/absences/{id}/shifts/{shift}/replacement` | Choisit ou retire le remplaçant d'un jour |

Corps de `POST /absences` (et de `/preview`, sans `request_key`) :

```json
{
  "request_key": "5b0c7c1e-6c0e-4c0e-9a55-0d3d1c0f7a10",
  "id_employee": 41,
  "date_from": "2026-12-28",
  "date_to": "2027-01-02",
  "kind": "sick",
  "is_paid": true
}
```

Réponse de `GET /absences` :

```json
{
  "data": {
    "items": [
      {
        "id": 12,
        "id_employee": 41,
        "display_name": "Camille D.",
        "date_from": "2026-12-28",
        "date_to": "2027-01-02",
        "kind": "sick",
        "is_paid": true,
        "certificate_received": false,
        "status": "active",
        "version": 1,
        "shifts": [
          {
            "id": 77,
            "id_schedule": 9041,
            "work_date": "2026-12-28",
            "start_hour": "06:30",
            "end_hour": "14:30",
            "hours": "8.00",
            "remaining_cost": "126.00",
            "extra_cost": "130.00",
            "replacement": {"kind": "employee", "id_employee": 38, "display_name": "Lucas L.", "id_schedule": 9102}
          }
        ]
      }
    ]
  }
}
```

## Règles

- Absence payée : le service reste au planning et son coût reste dans le résultat. La personne ne compte plus comme présente.
- Absence non payée : le service sort du planning et son coût sort du résultat. L'annulation le remet aux mêmes heures.
- Un remplaçant de l'équipe reçoit un vrai service au planning. Refuser avec 409 `SHIFT_OVERLAP` s'il travaille déjà à ces heures.
- Le renfort extérieur n'est pas créé comme employé. Son coût s'ajoute au personnel du jour.
- Refuser avec 409 `ABSENCE_OVERLAP` deux absences actives de la même personne qui se chevauchent.
- `GET /shops/{shopId}/schedule` rend en plus `absence: {id, is_paid}` ou `null` sur chaque service. Le motif n'y figure pas.
- Ne prévoir aucun champ libre pour la maladie. Le motif se lit seulement avec le droit de gérer le personnel.

## C'est prêt quand

- [ ] Une semaine de maladie payée laisse le coût du personnel inchangé et retire la personne des présents.
- [ ] Une absence sans solde baisse le coût du personnel, et son annulation le rétablit au centime.
- [ ] Un remplacement ajoute le service et le coût du remplaçant, une seule fois même si l'envoi est répété.
- [ ] Le compte d'un autre magasin reçoit 404.
