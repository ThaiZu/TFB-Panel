# 10 · Coffre

Les documents du magasin au même endroit, avec leur date de validité. L’écran signale ceux qui manquent et ceux à renouveler.

Écran du Panel : `/panel/finance/vault`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

`GET /shops/{id}/knowledge-base/resources` donne les documents du réseau, en lecture. Il n'y a rien pour les documents propres à un magasin.

## Tables

### `vault_document_type`

La liste des documents attendus, réglée par le réseau.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `folder` | ENUM('contract','legal','finance','training','visit_report') | non |  | Le dossier |
| `label` | VARCHAR(160) | non |  | Le nom |
| `is_required` | TINYINT(1) DEFAULT 0 | non |  | Chaque magasin doit l'avoir |
| `has_expiry` | TINYINT(1) DEFAULT 0 | non |  | Il a une date de fin |
| `notice_days` | SMALLINT UNSIGNED DEFAULT 60 | non |  | Prévenir combien de jours avant |
| `is_active` | TINYINT(1) DEFAULT 1 | non |  | Encore demandé |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_vault_document`

Un document déposé.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_type` | BIGINT UNSIGNED | oui | → `vault_document_type` | Le type ; vide : document libre |
| `folder` | ENUM('contract','legal','finance','training','visit_report') | non |  | Le dossier |
| `title` | VARCHAR(190) | non |  | Le titre |
| `id_attachment` | INT UNSIGNED | non | → attachment | Le fichier |
| `id_employee` | INT UNSIGNED | oui | → franchisee_employee | La personne concernée |
| `document_date` | DATE | oui |  | La date du document |
| `valid_until` | DATE | oui |  | La date de fin |
| `source` | ENUM('shop','network') | non |  | Déposé par le magasin ou par le réseau |
| `archived_at` | DATETIME | oui |  | Remplacé ou retiré |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_vault_exemption`

Un document demandé qui ne concerne pas ce magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `id_type` | BIGINT UNSIGNED | non | → `vault_document_type` | Le type |
| `reason` | VARCHAR(255) | non |  | Pourquoi |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |

### `shop_vault_access`

Qui a ouvert quoi.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_document` | BIGINT UNSIGNED | non | → `shop_vault_document` | Le document |
| `id_user` | INT UNSIGNED | non | → user | Le compte |
| `action` | ENUM('open','download') | non |  | Ouvert ou téléchargé |
| `created_at` | DATETIME | non |  | Date de création |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_vault_exemption : id_shop
  shops ||--o{ shop_vault_document : id_shop
  vault_document_type |o--o{ shop_vault_document : id_type
  attachment ||--o{ shop_vault_document : id_attachment
  franchisee_employee |o--o{ shop_vault_document : id_employee
  vault_document_type ||--o{ shop_vault_exemption : id_type
  shop_vault_document ||--o{ shop_vault_access : id_document
  user ||--o{ shop_vault_access : id_user
```

### Migration SQL

```sql
CREATE TABLE vault_document_type (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  folder ENUM('contract','legal','finance','training','visit_report') NOT NULL,
  label VARCHAR(160) NOT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  has_expiry TINYINT(1) NOT NULL DEFAULT 0,
  notice_days SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_vault_document (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_type BIGINT UNSIGNED NULL,
  folder ENUM('contract','legal','finance','training','visit_report') NOT NULL,
  title VARCHAR(190) NOT NULL,
  id_attachment INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NULL,
  document_date DATE NULL,
  valid_until DATE NULL,
  source ENUM('shop','network') NOT NULL,
  archived_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_vault_shop (id_shop, folder, archived_at),
  KEY idx_vault_expiry (id_shop, valid_until),
  CONSTRAINT fk_shop_vault_document_2 FOREIGN KEY (id_type) REFERENCES vault_document_type (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_vault_exemption (
  id_shop INT UNSIGNED NOT NULL,
  id_type BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,id_type),
  CONSTRAINT fk_shop_vault_exemption_1 FOREIGN KEY (id_type) REFERENCES vault_document_type (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_vault_access (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_document BIGINT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  action ENUM('open','download') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_vault_access (id_document, created_at),
  CONSTRAINT fk_shop_vault_access_1 FOREIGN KEY (id_document) REFERENCES shop_vault_document (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/vault?folder=&status=` | Les documents, y compris ceux qui manquent |
| POST | `/vault` | Dépose un document (envoi de fichier) |
| PATCH | `/vault/{id}` | Change le titre ou les dates |
| POST | `/vault/{id}/archive` | Le retire de la liste |
| GET | `/vault/{id}/file` | Rend une adresse courte pour l'ouvrir |
| PUT | `/vault/exemptions/{type}` | Dit que ce document ne concerne pas le magasin |
| DELETE | `/vault/exemptions/{type}` | Le demande à nouveau |

Réponse de `GET /vault` :

```json
{
  "data": {
    "summary": {"to_renew": 1, "missing": 1},
    "items": [
      {
        "id": 14,
        "type": {"id": 2, "label": "Assurance RC exploitation"},
        "folder": "legal",
        "title": "Attestation 2026",
        "document_date": "2025-12-31",
        "valid_until": "2026-12-31",
        "status": "to_renew",
        "source": "shop",
        "version": 1
      },
      {
        "id": null,
        "type": {"id": 3, "label": "Attestation incendie"},
        "folder": "legal",
        "status": "missing"
      }
    ]
  }
}
```

## Règles

- Le statut est calculé : `ok`, `to_renew`, `expired`, `missing` ou `new` (déposé par le réseau et jamais ouvert).
- Accepter PDF, JPG et PNG, 15 Mo au plus. Vérifier le vrai type du fichier, pas son extension.
- Le fichier s'ouvre avec une adresse signée de courte durée, donnée après contrôle du magasin.
- Un document qui concerne une personne demande le droit de gérer le personnel.
- Le magasin ne modifie ni n'archive un document déposé par le réseau.
- Rien n'est effacé : déposer une nouvelle version archive l'ancienne.

## C'est prêt quand

- [ ] Un document qui finit dans 30 jours sort dans « À renouveler ».
- [ ] Un compte d'un autre magasin ne peut ni voir ni ouvrir le fichier.
- [ ] Chaque ouverture laisse une ligne dans l'historique.
