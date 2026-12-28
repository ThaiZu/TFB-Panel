# 25 · Boîte mail et messages automatiques

Le magasin lit et répond à ses e-mails dans le Panel, et règle ce qui part tout seul : rappel de retrait, export des ventes, accusé de réception, fiche d’une promotion.

Écran du Panel : `/panel/mailbox` et `/panel/settings/messages`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

L'adresse et le mot de passe de la boîte du magasin sont déjà gardés (`/admin/shop-mailboxes`). Le webshop a son propre serveur d'envoi (`/panel/shops/{shop}/webshop-mail-settings`). L'export des ventes du jour existe en CSV (`/shops/{id}/reports/sales/daily/csv`). Il manque la lecture des e-mails, les modèles et les envois programmés.

## Tables

### `shop_mail_message`

Un e-mail reçu ou envoyé : de quoi faire la liste. Le texte et les pièces jointes restent sur le serveur de messagerie.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `folder` | VARCHAR(120) | non |  | Le dossier |
| `uid_validity` | BIGINT UNSIGNED | non |  | La version du dossier chez le serveur |
| `uid` | BIGINT UNSIGNED | non |  | Le numéro du message |
| `message_id` | VARCHAR(255) | oui |  | Son identifiant, pour suivre la conversation |
| `direction` | ENUM('in','out') | non |  | Reçu ou envoyé |
| `from_address` | VARCHAR(190) | non |  | L'expéditeur |
| `from_name` | VARCHAR(160) | oui |  | Son nom |
| `subject` | VARCHAR(255) | non |  | L'objet |
| `received_at` | DATETIME | non |  | La date |
| `detected_kind` | ENUM('order','offer','invoice','complaint','other') | oui |  | La demande repérée |
| `is_read` | TINYINT(1) DEFAULT 0 | non |  | Lu |
| `handled_at` | DATETIME | oui |  | Traité |
| `id_client` | INT UNSIGNED | oui | → client | Le client reconnu |
| `id_offer` | INT UNSIGNED | oui | → offer | L'offre faite à partir de cet e-mail |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_mail_template`

Un modèle de réponse.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `name` | VARCHAR(120) | non |  | Le nom |
| `lang` | CHAR(2) DEFAULT 'fr' | non |  | La langue |
| `subject` | VARCHAR(200) | non |  | L'objet |
| `body` | TEXT | non |  | Le texte, avec des champs comme `{prenom}` |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_automation`

Le réglage d’un envoi automatique.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | non | PK | Le magasin |
| `kind` | ENUM('pickup_reminder','sales_export','auto_reply','promotion_sheet') | non | PK | Le type d'envoi |
| `is_active` | TINYINT(1) DEFAULT 0 | non |  | Allumé ou non |
| `channels` | SET('email','sms') DEFAULT 'email' | non |  | Par où |
| `send_at` | TIME | oui |  | L'heure, si elle est fixe |
| `settings` | JSON | non |  | Le reste : textes, adresses, délais |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_automation_log`

Ce qui est parti, ou pas.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `kind` | VARCHAR(30) | non |  | Le type d'envoi |
| `channel` | ENUM('email','sms') | non |  | Par où |
| `recipient` | VARCHAR(190) | non |  | À qui |
| `subject_ref` | VARCHAR(60) | non |  | De quoi il parle : `order:9912`, `day:2026-12-27` |
| `status` | ENUM('sending','sent','failed','unknown') | non |  | Où il en est |
| `error_code` | VARCHAR(60) | oui |  | La raison d'un échec |
| `dedupe_key` | VARCHAR(190) | non |  | Empêche d'envoyer deux fois |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_automation_log : id_shop
  shops ||--o{ shop_automation : id_shop
  shops ||--o{ shop_mail_template : id_shop
  shops ||--o{ shop_mail_message : id_shop
  client |o--o{ shop_mail_message : id_client
  offer |o--o{ shop_mail_message : id_offer
```

### Migration SQL

```sql
CREATE TABLE shop_mail_message (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  folder VARCHAR(120) NOT NULL,
  uid_validity BIGINT UNSIGNED NOT NULL,
  uid BIGINT UNSIGNED NOT NULL,
  message_id VARCHAR(255) NULL,
  direction ENUM('in','out') NOT NULL,
  from_address VARCHAR(190) NOT NULL,
  from_name VARCHAR(160) NULL,
  subject VARCHAR(255) NOT NULL,
  received_at DATETIME NOT NULL,
  detected_kind ENUM('order','offer','invoice','complaint','other') NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  handled_at DATETIME NULL,
  id_client INT UNSIGNED NULL,
  id_offer INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mail_uid (id_shop, folder, uid_validity, uid),
  KEY idx_mail_list (id_shop, handled_at, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_mail_template (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mail_template (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_automation (
  id_shop INT UNSIGNED NOT NULL,
  kind ENUM('pickup_reminder','sales_export','auto_reply','promotion_sheet') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  channels SET('email','sms') NOT NULL DEFAULT 'email',
  send_at TIME NULL,
  settings JSON NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_automation_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  kind VARCHAR(30) NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  recipient VARCHAR(190) NOT NULL,
  subject_ref VARCHAR(60) NOT NULL,
  status ENUM('sending','sent','failed','unknown') NOT NULL,
  error_code VARCHAR(60) NULL,
  dedupe_key VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_automation_log (id_shop, dedupe_key),
  KEY idx_automation_log (id_shop, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/mailbox/messages?filter=&cursor=` | La liste des e-mails |
| GET | `/mailbox/messages/{id}` | Un e-mail, son texte et ses pièces jointes |
| GET | `/mailbox/messages/{id}/attachments/{part}` | Une pièce jointe |
| PATCH | `/mailbox/messages/{id}` | Le marque lu ou traité, ou le relie à un client |
| POST | `/mailbox/messages` | Écrit ou répond |
| GET | `/mailbox/templates` | Les modèles |
| POST | `/mailbox/templates` | En ajoute un |
| PATCH | `/mailbox/templates/{id}` | Le change |
| DELETE | `/mailbox/templates/{id}` | Le supprime |
| GET | `/automations` | Les envois automatiques et leurs réglages |
| PUT | `/automations/{kind}` | En règle un |
| POST | `/automations/{kind}/test` | L'envoie au magasin pour essai |
| GET | `/automations/log?kind=` | Ce qui est parti |

Réponse de `GET /automations` (un envoi) :

```json
{
  "data": {
    "items": [
      {
        "kind": "pickup_reminder",
        "is_active": true,
        "channels": ["email", "sms"],
        "send_at": "17:00",
        "settings": {
          "min_hours_before": 24,
          "texts": {
            "fr": "Bonjour {prenom}, votre commande vous attend demain à {heure}."
          }
        },
        "last_run": {"at": "2026-12-27T17:00:00+01:00", "sent": 14, "failed": 1},
        "version": 2
      }
    ]
  }
}
```

Corps de `POST /mailbox/messages` :

```json
{
  "request_key": "e0d6a4b0-3c7d-4a4e-8b0a-5b2f8f9a1c33",
  "reply_to_id": 4410,
  "to": ["client@example.com"],
  "subject": "Re: Gâteau pour samedi",
  "body": "Bonjour, c'est noté pour samedi à 10 h.",
  "attachments": []
}
```

## Règles

- Le mot de passe de la boîte est chiffré et n'est rendu par aucune route.
- Le HTML d'un e-mail reçu est nettoyé au serveur. Les images distantes ne se chargent pas sans accord.
- Le rappel part la veille du retrait, une fois par commande. Pas pour une commande annulée, déjà retirée ou passée moins de 24 h avant.
- Un envoi sans réponse du serveur est noté `unknown` et n'est jamais refait tout seul.
- L'accusé de réception ne répond pas à un message automatique, ni deux fois en 24 h à la même adresse.
- L'export des ventes ne part qu'aux adresses confirmées par le magasin.
- Les SMS coûtent de l'argent : montrer le nombre envoyé dans le mois et prévoir une limite.
- On peut livrer les messages automatiques avant la boîte mail.

## C'est prêt quand

- [ ] Une commande de samedi reçoit un seul rappel, le vendredi à l'heure choisie.
- [ ] Une commande annulée le vendredi midi ne reçoit rien.
- [ ] Un e-mail contenant un script s'affiche sans l'exécuter.
- [ ] Le magasin A ne peut pas ouvrir un e-mail du magasin B.
