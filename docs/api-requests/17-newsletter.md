# 17 · Newsletter

Le magasin écrit à ses clients qui ont dit oui, à un groupe choisi, et voit ce que l’envoi a donné.

Écran du Panel : `Vendre › Offres`, l’onglet Newsletter.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les clients ont une adresse e-mail (`/shops/{shopId}/clients`). La documentation ne montre ni accord du client pour la publicité, ni envoi groupé.

## Tables

### `client_marketing_consent`

L’accord du client, par moyen de contact.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_client` | INT UNSIGNED | non | → client | Le client |
| `channel` | ENUM('email','sms') | non |  | Le moyen |
| `status` | ENUM('granted','withdrawn') | non |  | Oui, ou retiré |
| `source` | ENUM('webshop','till','form','import') | non |  | Où il l'a donné |
| `wording_version` | VARCHAR(40) | non |  | La phrase qu'il a acceptée |
| `granted_at` | DATETIME | non |  | Quand |
| `withdrawn_at` | DATETIME | oui |  | Quand il l'a retiré |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `newsletter_segment`

Un groupe de clients, décrit par des règles.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | oui |  | Le magasin ; vide : tout le réseau |
| `name` | VARCHAR(120) | non |  | Le nom |
| `rules` | JSON | non |  | Les règles : dernier achat, panier, produits, langue |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `newsletter_campaign`

Un envoi.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_segment` | BIGINT UNSIGNED | non | → `newsletter_segment` | Le groupe |
| `name` | VARCHAR(160) | non |  | Le nom, pour le magasin |
| `status` | ENUM('draft','scheduled','sending','sent','cancelled') DEFAULT 'draft' | non |  | Où il en est |
| `scheduled_at` | DATETIME | oui |  | Quand il part |
| `sent_at` | DATETIME | oui |  | Quand il est parti |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `newsletter_content`

Le texte, par langue.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_campaign` | BIGINT UNSIGNED | non | → `newsletter_campaign` | L'envoi |
| `lang` | CHAR(2) | non | PK | fr, nl ou en |
| `subject` | VARCHAR(200) | non |  | L'objet |
| `body` | MEDIUMTEXT | non |  | Le texte |

### `newsletter_delivery`

Une ligne par client et par envoi.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_campaign` | BIGINT UNSIGNED | non | → `newsletter_campaign` | L'envoi |
| `id_client` | INT UNSIGNED | non | → client | Le client |
| `status` | ENUM('queued','sent','bounced','failed') DEFAULT 'queued' | non |  | Où il en est |
| `token_hash` | CHAR(64) | non | UK | Le code du lien de désinscription, haché |
| `sent_at` | DATETIME | oui |  | Parti |
| `opened_at` | DATETIME | oui |  | Ouvert |
| `clicked_at` | DATETIME | oui |  | Cliqué |
| `unsubscribed_at` | DATETIME | oui |  | Désinscrit depuis cet envoi |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ newsletter_campaign : id_shop
  shops ||--o{ newsletter_segment : id_shop
  shops ||--o{ client_marketing_consent : id_shop
  client ||--o{ client_marketing_consent : id_client
  newsletter_segment ||--o{ newsletter_campaign : id_segment
  newsletter_campaign ||--o{ newsletter_content : id_campaign
  newsletter_campaign ||--o{ newsletter_delivery : id_campaign
  client ||--o{ newsletter_delivery : id_client
```

### Migration SQL

```sql
CREATE TABLE client_marketing_consent (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  status ENUM('granted','withdrawn') NOT NULL,
  source ENUM('webshop','till','form','import') NOT NULL,
  wording_version VARCHAR(40) NOT NULL,
  granted_at DATETIME NOT NULL,
  withdrawn_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_consent (id_shop, id_client, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_segment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  rules JSON NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_campaign (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_segment BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  status ENUM('draft','scheduled','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_at DATETIME NULL,
  sent_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_newsletter_plan (status, scheduled_at),
  KEY idx_newsletter_shop (id_shop, created_at),
  CONSTRAINT fk_newsletter_campaign_2 FOREIGN KEY (id_segment) REFERENCES newsletter_segment (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_content (
  id_campaign BIGINT UNSIGNED NOT NULL,
  lang CHAR(2) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  PRIMARY KEY (id_campaign,lang),
  CONSTRAINT fk_newsletter_content_0 FOREIGN KEY (id_campaign) REFERENCES newsletter_campaign (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_delivery (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_campaign BIGINT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  status ENUM('queued','sent','bounced','failed') NOT NULL DEFAULT 'queued',
  token_hash CHAR(64) NOT NULL,
  sent_at DATETIME NULL,
  opened_at DATETIME NULL,
  clicked_at DATETIME NULL,
  unsubscribed_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_newsletter_client (id_campaign, id_client),
  UNIQUE KEY uq_newsletter_token (token_hash),
  CONSTRAINT fk_newsletter_delivery_1 FOREIGN KEY (id_campaign) REFERENCES newsletter_campaign (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/newsletter/segments` | Les groupes, avec leur nombre de clients joignables |
| POST | `/newsletter/segments` | Crée un groupe |
| GET | `/newsletter/campaigns` | Les envois et leurs résultats |
| POST | `/newsletter/campaigns` | Prépare un envoi |
| PATCH | `/newsletter/campaigns/{id}` | Le corrige avant le départ |
| POST | `/newsletter/campaigns/{id}/test` | L'envoie à l'adresse du magasin |
| POST | `/newsletter/campaigns/{id}/schedule` | Le programme |
| POST | `/newsletter/campaigns/{id}/cancel` | L'annule avant le départ |
| PUT | `/clients/{client}/marketing-consent` | Note l'accord ou le retrait |
| POST | `/api/v1/newsletter/unsubscribe` | Publique, adresse complète : désinscrit avec le code du lien |

Un envoi dans la liste :

```json
{
  "id": 6,
  "name": "Galettes",
  "status": "sent",
  "segment": {"id": 2, "name": "Clients de décembre"},
  "sent_at": "2026-12-27T09:00:00+01:00",
  "results": {"sent": 412, "bounced": 6, "opened": 188, "clicked": 41, "unsubscribed": 2},
  "languages": ["fr", "nl"],
  "version": 5
}
```

## Règles

- Aucun envoi sans accord enregistré. Un client déjà connu n'a pas donné son accord pour autant.
- Relire l'accord au moment de l'envoi, pas seulement à la préparation.
- Chaque e-mail contient un lien de désinscription qui marche sans se connecter.
- Le même client ne reçoit pas plus d'une newsletter du magasin par semaine.
- Le magasin voit des totaux. Il ne voit pas quel client a ouvert.
- Un envoi demande d'abord un test réussi.
- Nettoyer le texte : pas de script ni de formulaire dans l'e-mail.

## C'est prêt quand

- [ ] Un client qui se désinscrit ne reçoit plus rien, même si un envoi est déjà programmé.
- [ ] Une panne au milieu de l'envoi ne fait pas partir deux fois le même e-mail.
- [ ] Un groupe sans client joignable ne peut pas être programmé.
