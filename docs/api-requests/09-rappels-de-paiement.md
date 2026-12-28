# 09 · Rappels de paiement automatiques

TF Buddy rappelle tout seul les factures en retard des entreprises, selon les délais choisis par le magasin, et garde la trace de chaque envoi.

Écran du Panel : `Les chiffres › Factures › Impayés`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

L'envoi à la main existe : `POST /client/{clientId}/invoices/reminders/soft` et `POST /client/{clientId}/invoices/reminders/hard`. Les impayés aussi : `GET /shops/{shopId}/unpaid-invoices/clients` et `GET /shops/{shopId}/clients/{clientId}/unpaid-invoices`. Il manque le réglage, l'envoi programmé et l'historique.

## Tables

### `payment_reminder_setting`

Le réglage du magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `mode` | ENUM('off','prepare','automatic') DEFAULT 'off' | non |  | Éteint, préparé puis envoyé par le magasin, ou envoyé tout seul |
| `soft_after_days` | SMALLINT UNSIGNED DEFAULT 7 | non |  | Rappel doux, en jours après l'échéance |
| `hard_after_days` | SMALLINT UNSIGNED DEFAULT 14 | non |  | Rappel ferme |
| `repeat_every_days` | SMALLINT UNSIGNED DEFAULT 7 | non |  | Ensuite, tous les combien de jours |
| `sms_on_repeat` | TINYINT(1) DEFAULT 0 | non |  | Ajouter un SMS aux rappels suivants |
| `send_at` | TIME DEFAULT '09:00:00' | non |  | L'heure d'envoi, à l'heure du magasin |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `payment_reminder`

Un rappel préparé ou envoyé.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_client` | INT UNSIGNED | non | → client | L'entreprise |
| `step` | ENUM('soft','hard','repeat') | non |  | L'étape |
| `channel` | ENUM('email','sms') | non |  | Le moyen |
| `status` | ENUM('planned','sending','sent','failed','cancelled') DEFAULT 'planned' | non |  | Où il en est |
| `recipient` | VARCHAR(190) | non |  | L'adresse ou le numéro |
| `subject` | VARCHAR(255) | oui |  | L'objet |
| `body` | TEXT | non |  | Le texte envoyé |
| `planned_for` | DATETIME | non |  | Quand il doit partir |
| `sent_at` | DATETIME | oui |  | Quand il est parti |
| `error_code` | VARCHAR(60) | oui |  | La raison d'un échec |
| `dedupe_key` | VARCHAR(120) | non |  | Client, étape, rang et moyen : empêche le doublon |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `payment_reminder_invoice`

Les factures citées dans un rappel.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_reminder` | BIGINT UNSIGNED | non | → `payment_reminder` | Le rappel |
| `id_invoice` | INT UNSIGNED | non | → invoice | La facture |
| `amount_due` | DECIMAL(12,2) | non |  | Le montant dû au moment de l'envoi |

### `payment_reminder_pause`

Une entreprise ou une facture à ne pas rappeler.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_client` | INT UNSIGNED | non | → client | L'entreprise |
| `id_invoice` | INT UNSIGNED | oui | → invoice | Une seule facture ; vide : toutes |
| `reason` | ENUM('agreement','dispute','other') | non |  | Accord, contestation, autre |
| `until_date` | DATE | oui |  | Jusqu'à quand ; vide : sans fin |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ payment_reminder_pause : id_shop
  shops ||--o{ payment_reminder : id_shop
  shops ||--o{ payment_reminder_setting : id_shop
  client ||--o{ payment_reminder : id_client
  payment_reminder ||--o{ payment_reminder_invoice : id_reminder
  invoice ||--o{ payment_reminder_invoice : id_invoice
  client ||--o{ payment_reminder_pause : id_client
  invoice |o--o{ payment_reminder_pause : id_invoice
```

### Migration SQL

```sql
CREATE TABLE payment_reminder_setting (
  id_shop INT UNSIGNED NOT NULL,
  mode ENUM('off','prepare','automatic') NOT NULL DEFAULT 'off',
  soft_after_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  hard_after_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
  repeat_every_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  sms_on_repeat TINYINT(1) NOT NULL DEFAULT 0,
  send_at TIME NOT NULL DEFAULT '09:00:00',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  step ENUM('soft','hard','repeat') NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  status ENUM('planned','sending','sent','failed','cancelled') NOT NULL DEFAULT 'planned',
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NULL,
  body TEXT NOT NULL,
  planned_for DATETIME NOT NULL,
  sent_at DATETIME NULL,
  error_code VARCHAR(60) NULL,
  dedupe_key VARCHAR(120) NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reminder (id_shop, dedupe_key),
  KEY idx_reminder_plan (status, planned_for),
  KEY idx_reminder_client (id_shop, id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder_invoice (
  id_reminder BIGINT UNSIGNED NOT NULL,
  id_invoice INT UNSIGNED NOT NULL,
  amount_due DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_reminder,id_invoice),
  CONSTRAINT fk_payment_reminder_invoice_0 FOREIGN KEY (id_reminder) REFERENCES payment_reminder (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder_pause (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  id_invoice INT UNSIGNED NULL,
  reason ENUM('agreement','dispute','other') NOT NULL,
  until_date DATE NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reminder_pause (id_shop, id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/payment-reminders/settings` | Le réglage |
| PUT | `/payment-reminders/settings` | Le change |
| GET | `/payment-reminders?status=&client=` | Les rappels prévus et envoyés |
| POST | `/payment-reminders/{id}/send` | Envoie un rappel préparé |
| POST | `/payment-reminders/{id}/cancel` | L'annule |
| POST | `/payment-reminders/pauses` | Suspend une entreprise ou une facture |
| DELETE | `/payment-reminders/pauses/{id}` | Reprend les rappels |

Réponse de `GET /payment-reminders` :

```json
{
  "data": {
    "items": [
      {
        "id": 31,
        "client": {"id": 204, "company_name": "Bureau Martin"},
        "step": "soft",
        "channel": "email",
        "status": "planned",
        "recipient": "compta@example.com",
        "planned_for": "2026-12-29T09:00:00+01:00",
        "sent_at": null,
        "invoices": [
          {"id": 3310, "due_date": "2026-12-22", "amount_due": "184.20"}
        ]
      }
    ]
  }
}
```

## Règles

- Une tâche planifiée prépare les rappels chaque jour, puis envoie ceux du mode `automatic`.
- Juste avant l'envoi, relire les factures. Retirer celles qui sont payées ; s'il n'en reste aucune, annuler.
- Un rappel sans réponse du serveur d'envoi passe en `failed`. Il n'est jamais renvoyé tout seul, car il est peut-être parti.
- Seules les entreprises sont rappelées. Un particulier ne reçoit rien.
- Un envoi à la main par les anciennes routes s'écrit aussi dans `payment_reminder`, pour ne pas rappeler deux fois.
- Allumer le mode automatique ne rattrape pas d'un coup les vieilles étapes : un seul rappel par entreprise le premier jour.

## C'est prêt quand

- [ ] Une facture payée entre la préparation et l'envoi ne reçoit pas de rappel.
- [ ] La tâche lancée deux fois le même jour n'envoie qu'une fois.
- [ ] Une entreprise suspendue ne reçoit rien jusqu'à la date choisie.
