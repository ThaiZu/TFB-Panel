# 26 · Appels d’offres

Le magasin demande le prix d’une matière à plusieurs fournisseurs, reçoit leurs réponses et compare.

Écran du Panel : `Matières › Appels d’offres`, onglet et menu gris.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les demandes de matières existent (`/shops/{idShop}/material-requisitions`), avec leur PDF et leur fournisseur. Elles servent à commander, pas à comparer des prix. Les matières disent si leur prix est libre (`source_type` vaut `OPEN`) ou négocié par la centrale.

## Tables

### `shop_tender`

Une demande de prix.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `title` | VARCHAR(190) | non |  | L'objet |
| `message` | TEXT | oui |  | Le mot aux fournisseurs |
| `reply_deadline` | DATE | non |  | Répondre avant |
| `lang` | CHAR(2) DEFAULT 'fr' | non |  | La langue |
| `status` | ENUM('draft','sent','closed','cancelled') DEFAULT 'draft' | non |  | Où elle en est |
| `sent_at` | DATETIME | oui |  | Quand elle est partie |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_tender_item`

Une matière demandée.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_tender` | BIGINT UNSIGNED | non | → `shop_tender` | La demande |
| `id_material` | INT UNSIGNED | non | → material | La matière |
| `quantity` | DECIMAL(12,3) | non |  | La quantité, dans l'unité de la matière |
| `note` | VARCHAR(255) | oui |  | Une précision |

### `shop_tender_supplier`

Un fournisseur invité.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_tender` | BIGINT UNSIGNED | non | → `shop_tender` | La demande |
| `id_material_supplier` | INT UNSIGNED | oui | → material_supplier | Le fournisseur connu |
| `name` | VARCHAR(160) | non |  | Son nom |
| `email` | VARCHAR(190) | non |  | Son adresse |
| `token_hash` | CHAR(64) | oui | UK | Le code de son lien de réponse, haché |
| `invited_at` | DATETIME | oui |  | Invité |
| `responded_at` | DATETIME | oui |  | A répondu |
| `declined_at` | DATETIME | oui |  | Ne répondra pas |

### `shop_tender_offer`

Le prix d’un fournisseur pour une matière.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_item` | BIGINT UNSIGNED | non | → `shop_tender_item` | La matière |
| `id_supplier_invite` | BIGINT UNSIGNED | non | → `shop_tender_supplier` | Le fournisseur |
| `unit_price_net` | DECIMAL(12,4) | non |  | Le prix hors TVA par unité de la matière |
| `package_size` | DECIMAL(12,3) | oui |  | La taille du colis |
| `min_quantity` | DECIMAL(12,3) | oui |  | La quantité minimum |
| `valid_until` | DATE | oui |  | Prix valable jusqu'au |
| `note` | VARCHAR(255) | oui |  | Une précision |
| `is_chosen` | TINYINT(1) DEFAULT 0 | non |  | Choisi par le magasin |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_tender : id_shop
  shop_tender ||--o{ shop_tender_item : id_tender
  material ||--o{ shop_tender_item : id_material
  shop_tender ||--o{ shop_tender_supplier : id_tender
  material_supplier |o--o{ shop_tender_supplier : id_material_supplier
  shop_tender_item ||--o{ shop_tender_offer : id_item
  shop_tender_supplier ||--o{ shop_tender_offer : id_supplier_invite
```

### Migration SQL

```sql
CREATE TABLE shop_tender (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  message TEXT NULL,
  reply_deadline DATE NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  status ENUM('draft','sent','closed','cancelled') NOT NULL DEFAULT 'draft',
  sent_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tender_shop (id_shop, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_tender_item (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tender BIGINT UNSIGNED NOT NULL,
  id_material INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  note VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tender_item (id_tender, id_material),
  CONSTRAINT fk_shop_tender_item_1 FOREIGN KEY (id_tender) REFERENCES shop_tender (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_tender_supplier (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tender BIGINT UNSIGNED NOT NULL,
  id_material_supplier INT UNSIGNED NULL,
  name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  token_hash CHAR(64) NULL,
  invited_at DATETIME NULL,
  responded_at DATETIME NULL,
  declined_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tender_supplier (id_tender, email),
  UNIQUE KEY uq_tender_token (token_hash),
  CONSTRAINT fk_shop_tender_supplier_1 FOREIGN KEY (id_tender) REFERENCES shop_tender (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_tender_offer (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_item BIGINT UNSIGNED NOT NULL,
  id_supplier_invite BIGINT UNSIGNED NOT NULL,
  unit_price_net DECIMAL(12,4) NOT NULL,
  package_size DECIMAL(12,3) NULL,
  min_quantity DECIMAL(12,3) NULL,
  valid_until DATE NULL,
  note VARCHAR(255) NULL,
  is_chosen TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tender_offer (id_item, id_supplier_invite),
  CONSTRAINT fk_shop_tender_offer_1 FOREIGN KEY (id_item) REFERENCES shop_tender_item (id) ON DELETE CASCADE,
  CONSTRAINT fk_shop_tender_offer_2 FOREIGN KEY (id_supplier_invite) REFERENCES shop_tender_supplier (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/tenders?status=` | Les demandes |
| POST | `/tenders` | En prépare une |
| GET | `/tenders/{id}` | Le détail et la comparaison |
| PUT | `/tenders/{id}` | Change un brouillon |
| POST | `/tenders/{id}/send` | L'envoie aux fournisseurs |
| POST | `/tenders/{id}/offers` | Saisit à la main un prix reçu par téléphone |
| POST | `/tenders/{id}/close` | Clôt la demande et garde les choix |
| GET | `/api/v1/tenders/reply/{token}` | Publique, adresse complète : la demande, vue par un fournisseur |
| PUT | `/api/v1/tenders/reply/{token}` | Publique, adresse complète : sa réponse |

Réponse de `GET /tenders/{id}` :

```json
{
  "data": {
    "id": 4,
    "title": "Salade et tomates",
    "status": "sent",
    "reply_deadline": "2027-01-08",
    "version": 2,
    "suppliers": [
      {"id": 9, "name": "Primeur du Centre", "responded": true},
      {"id": 10, "name": "Halle verte", "responded": false}
    ],
    "items": [
      {
        "id": 15,
        "material": {"id": 210, "name": "Salade iceberg", "unit": "kg"},
        "quantity": "40.000",
        "current_price_net": "2.3500",
        "offers": [
          {
            "id": 31,
            "supplier_id": 9,
            "unit_price_net": "2.1000",
            "min_quantity": "10.000",
            "valid_until": "2027-03-31",
            "is_cheapest": true,
            "is_chosen": false
          }
        ]
      }
    ]
  }
}
```

## Règles

- Seules les matières au prix libre sont acceptées. Une matière de la centrale est refusée avec 422 `CENTRAL_MATERIAL`.
- Comparer des prix ramenés à la même unité, hors TVA.
- Un fournisseur ne voit ni les autres invités, ni leurs prix, ni le prix actuel du magasin.
- Le lien de réponse s'arrête à la date limite. Limiter le nombre d'essais.
- Une demande envoyée ne change plus. On peut inviter un fournisseur de plus.
- Choisir un prix ne passe pas de commande et ne change pas le tarif. Le magasin commande ensuite comme d'habitude.

## C'est prêt quand

- [ ] Deux réponses en colis de tailles différentes se comparent au kilo.
- [ ] Le lien d'un fournisseur ne donne aucune information sur un autre.
- [ ] Un lien ouvert après la date limite n'accepte plus de prix.
