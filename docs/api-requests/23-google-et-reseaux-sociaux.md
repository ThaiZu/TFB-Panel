# 23 · Google et réseaux sociaux

La note et les avis Google du magasin, ses publications Facebook et Instagram et les commentaires, avec la réponse depuis le Panel.

Écran du Panel : `/panel/marketing/social`, les QR codes et la note Google de la journée.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Rien. La fiche du magasin n'a ni adresse Google ni compte social. Il faut aussi un accès à l'API Google Business Profile et à l'API de Meta : la demande prend du temps et doit partir avant le développement.

## Tables

### `shop_social_account`

Un compte ou une fiche reliée au magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `platform` | ENUM('google','facebook','instagram') | non |  | Le réseau |
| `external_id` | VARCHAR(160) | non |  | Le numéro de la fiche ou de la page |
| `display_name` | VARCHAR(160) | non |  | Son nom |
| `profile_url` | VARCHAR(400) | oui |  | L'adresse publique |
| `review_url` | VARCHAR(400) | oui |  | L'adresse « Laisser un avis » |
| `token_encrypted` | VARBINARY(4096) | oui |  | L'accès, chiffré |
| `token_expires_at` | DATETIME | oui |  | Sa date de fin |
| `status` | ENUM('connected','expired','disconnected') DEFAULT 'connected' | non |  | L'état du lien |
| `last_synced_at` | DATETIME | oui |  | La dernière lecture |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_rating_daily`

La note de chaque jour, pour voir son évolution.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_account` | BIGINT UNSIGNED | non | → `shop_social_account` | La fiche |
| `rating_date` | DATE | non | PK | Le jour |
| `rating_avg` | DECIMAL(3,2) | non |  | La note moyenne |
| `rating_count` | INT UNSIGNED | non |  | Le nombre d'avis |

### `shop_review`

Un avis et sa réponse.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_account` | BIGINT UNSIGNED | non | → `shop_social_account` | La fiche |
| `external_id` | VARCHAR(160) | non |  | Son numéro chez Google |
| `author_name` | VARCHAR(160) | oui |  | L'auteur |
| `rating` | TINYINT UNSIGNED | non |  | 1 à 5 |
| `body` | TEXT | oui |  | Le texte |
| `published_at` | DATETIME | non |  | La date |
| `reply_body` | TEXT | oui |  | La réponse |
| `replied_at` | DATETIME | oui |  | La date de la réponse |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_social_post`

Une publication préparée.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `body` | TEXT | non |  | Le texte |
| `link_url` | VARCHAR(400) | oui |  | Le lien |
| `status` | ENUM('draft','to_approve','to_fix','approved','published','failed') DEFAULT 'draft' | non |  | Où elle en est |
| `review_comment` | VARCHAR(500) | oui |  | Ce que le réseau demande de corriger |
| `planned_at` | DATETIME | oui |  | Quand elle doit partir |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_social_post_media`

Les photos d’une publication.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_post` | BIGINT UNSIGNED | non | → `shop_social_post` | La publication |
| `id_media` | INT UNSIGNED | non | → media_library | La photo de la médiathèque (nom de table à confirmer) |
| `position` | TINYINT UNSIGNED | non |  | L'ordre |

### `shop_social_post_target`

Une publication sur un compte.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_post` | BIGINT UNSIGNED | non | → `shop_social_post` | La publication |
| `id_account` | BIGINT UNSIGNED | non | → `shop_social_account` | Le compte |
| `external_id` | VARCHAR(160) | oui |  | Son numéro une fois publiée |
| `published_at` | DATETIME | oui |  | Quand |
| `error_code` | VARCHAR(80) | oui |  | La raison d'un échec |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_social_comment`

Un commentaire reçu.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_account` | BIGINT UNSIGNED | non | → `shop_social_account` | Le compte |
| `external_id` | VARCHAR(160) | non |  | Son numéro |
| `external_post_id` | VARCHAR(160) | non |  | La publication commentée |
| `author_name` | VARCHAR(160) | oui |  | L'auteur |
| `body` | TEXT | oui |  | Le texte |
| `published_at` | DATETIME | non |  | La date |
| `status` | ENUM('to_answer','answered','hidden') DEFAULT 'to_answer' | non |  | Où il en est |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_social_post : id_shop
  shops ||--o{ shop_social_account : id_shop
  shop_social_account ||--o{ shop_rating_daily : id_account
  shop_social_account ||--o{ shop_review : id_account
  shop_social_post ||--o{ shop_social_post_media : id_post
  media_library ||--o{ shop_social_post_media : id_media
  shop_social_post ||--o{ shop_social_post_target : id_post
  shop_social_account ||--o{ shop_social_post_target : id_account
  shop_social_account ||--o{ shop_social_comment : id_account
```

### Migration SQL

```sql
CREATE TABLE shop_social_account (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  platform ENUM('google','facebook','instagram') NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  display_name VARCHAR(160) NOT NULL,
  profile_url VARCHAR(400) NULL,
  review_url VARCHAR(400) NULL,
  token_encrypted VARBINARY(4096) NULL,
  token_expires_at DATETIME NULL,
  status ENUM('connected','expired','disconnected') NOT NULL DEFAULT 'connected',
  last_synced_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_social_account (platform, external_id),
  KEY idx_social_shop (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rating_daily (
  id_account BIGINT UNSIGNED NOT NULL,
  rating_date DATE NOT NULL,
  rating_avg DECIMAL(3,2) NOT NULL,
  rating_count INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_account,rating_date),
  CONSTRAINT fk_shop_rating_daily_0 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_review (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  author_name VARCHAR(160) NULL,
  rating TINYINT UNSIGNED NOT NULL,
  body TEXT NULL,
  published_at DATETIME NOT NULL,
  reply_body TEXT NULL,
  replied_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review (id_account, external_id),
  KEY idx_review_date (id_account, published_at),
  CONSTRAINT fk_shop_review_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  link_url VARCHAR(400) NULL,
  status ENUM('draft','to_approve','to_fix','approved','published','failed') NOT NULL DEFAULT 'draft',
  review_comment VARCHAR(500) NULL,
  planned_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_post_plan (status, planned_at),
  KEY idx_post_shop (id_shop, planned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post_media (
  id_post BIGINT UNSIGNED NOT NULL,
  id_media INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_post,id_media),
  CONSTRAINT fk_shop_social_post_media_0 FOREIGN KEY (id_post) REFERENCES shop_social_post (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post_target (
  id_post BIGINT UNSIGNED NOT NULL,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NULL,
  published_at DATETIME NULL,
  error_code VARCHAR(80) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_post,id_account),
  CONSTRAINT fk_shop_social_post_target_0 FOREIGN KEY (id_post) REFERENCES shop_social_post (id) ON DELETE CASCADE,
  CONSTRAINT fk_shop_social_post_target_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_comment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  external_post_id VARCHAR(160) NOT NULL,
  author_name VARCHAR(160) NULL,
  body TEXT NULL,
  published_at DATETIME NOT NULL,
  status ENUM('to_answer','answered','hidden') NOT NULL DEFAULT 'to_answer',
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_comment (id_account, external_id),
  CONSTRAINT fk_shop_social_comment_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/social/accounts` | Les comptes reliés, sans leur accès |
| POST | `/social/accounts/{platform}/connect` | Commence la connexion chez Google ou Meta |
| DELETE | `/social/accounts/{id}` | Coupe le lien et efface l'accès |
| GET | `/social/ratings?from=&to=` | La note et son évolution |
| GET | `/social/reviews?answered=` | Les avis |
| PUT | `/social/reviews/{id}/reply` | Répond, ou change la réponse |
| GET | `/social/posts?status=` | Les publications |
| POST | `/social/posts` | Prépare une publication |
| PATCH | `/social/posts/{id}` | La corrige |
| POST | `/social/posts/{id}/submit` | L'envoie au réseau pour accord |
| GET | `/social/comments?status=` | Les commentaires |
| POST | `/social/comments/{id}/reply` | Répond |
| PATCH | `/social/comments/{id}` | Masque ou montre |

Réponse de `GET /social/ratings` :

```json
{
  "data": {
    "account": {"id": 3, "platform": "google", "profile_url": "https://example.com/fiche", "review_url": "https://example.com/avis"},
    "rating_avg": "4.60",
    "rating_count": 214,
    "change_30_days": {"rating_avg": "0.10", "rating_count": 9},
    "last_synced_at": "2026-12-28T06:00:00+01:00"
  }
}
```

## Règles

- L'accès est chiffré, ne sort jamais par l'API et n'apparaît pas dans les journaux.
- Une tâche lit la note et les avis chaque jour, et les commentaires chaque heure.
- Une réponse n'est marquée envoyée qu'après l'accord de Google ou de Meta.
- Une publication part seulement une fois acceptée par le réseau.
- Un avis supprimé chez Google disparaît aussi ici.
- Un accès expiré met le compte en `expired` et le dit au magasin.
- On peut livrer Google seul d'abord : c'est ce qui sert au briefing, aux QR codes et aux primes.

## C'est prêt quand

- [ ] La note affichée est celle de la fiche publique.
- [ ] Une réponse écrite dans le Panel apparaît chez Google.
- [ ] Couper le lien efface l'accès de la base.
