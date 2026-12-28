# 24 · Catalogue du magasin

Le magasin compose son catalogue à imprimer à partir d’un modèle du réseau : produits, photos, prix, coordonnées.

Écran du Panel : `/panel/marketing/catalogue`.

Lire d'abord [les règles communes](00-regles-communes.md).

## Ce que TF Buddy a déjà

Les photos (`GET /media-library`), les produits, les prix et les périodes de vente (`/product-availability-periods`) se lisent. Il n'y a ni modèle ni catalogue enregistré.

## Tables

### `catalogue_template`

Un modèle du réseau.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `name` | VARCHAR(120) | non |  | Le nom |
| `format` | ENUM('A4','A4_FOLDED','A5') | non |  | Le format |
| `products_per_page` | TINYINT UNSIGNED | non |  | Produits par page |
| `layout` | JSON | non |  | La mise en page |
| `is_active` | TINYINT(1) DEFAULT 1 | non |  | Proposé aux magasins |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_catalogue`

Un catalogue du magasin.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | PK | Numéro de la ligne |
| `id_shop` | INT UNSIGNED | non |  | Le magasin |
| `id_template` | BIGINT UNSIGNED | oui | → `catalogue_template` | Le modèle |
| `title` | VARCHAR(160) | non |  | Le titre |
| `lang` | CHAR(2) DEFAULT 'fr' | non |  | La langue |
| `id_availability_period` | INT UNSIGNED | oui | → product_availability_period | La période d'où viennent les produits |
| `status` | ENUM('draft','ready','printed') DEFAULT 'draft' | non |  | Où il en est |
| `contact` | JSON | non |  | Adresse, téléphone, horaires et webshop imprimés |
| `printed_at` | DATETIME | oui |  | Quand il a été imprimé |
| `id_pdf_attachment` | INT UNSIGNED | oui | → attachment | Le PDF gardé au moment de l'impression |
| `version` | INT UNSIGNED DEFAULT 1 | non |  | Augmente à chaque modification |
| `updated_by` | INT UNSIGNED | oui |  | Le compte qui a écrit en dernier, lu dans le jeton |
| `created_at` | DATETIME | non |  | Date de création |
| `updated_at` | DATETIME | non |  | Date de dernière modification |

### `shop_catalogue_product`

Les produits du catalogue, dans l’ordre.

| Colonne | Type | Vide possible | Clé | Contenu |
|---|---|---|---|---|
| `id_catalogue` | BIGINT UNSIGNED | non | → `shop_catalogue` | Le catalogue |
| `id_product` | INT UNSIGNED | non | → product | Le produit |
| `id_media` | INT UNSIGNED | oui | → media_library | La photo choisie |
| `position` | SMALLINT UNSIGNED | non |  | L'ordre |
| `printed_price` | DECIMAL(8,2) | oui |  | Le prix figé à l'impression |

### Liens entre les tables

```mermaid
erDiagram
  shops ||--o{ shop_catalogue : id_shop
  catalogue_template |o--o{ shop_catalogue : id_template
  product_availability_period |o--o{ shop_catalogue : id_availability_period
  attachment |o--o{ shop_catalogue : id_pdf_attachment
  shop_catalogue ||--o{ shop_catalogue_product : id_catalogue
  product ||--o{ shop_catalogue_product : id_product
  media_library |o--o{ shop_catalogue_product : id_media
```

### Migration SQL

```sql
CREATE TABLE catalogue_template (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  format ENUM('A4','A4_FOLDED','A5') NOT NULL,
  products_per_page TINYINT UNSIGNED NOT NULL,
  layout JSON NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_catalogue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_template BIGINT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  id_availability_period INT UNSIGNED NULL,
  status ENUM('draft','ready','printed') NOT NULL DEFAULT 'draft',
  contact JSON NOT NULL,
  printed_at DATETIME NULL,
  id_pdf_attachment INT UNSIGNED NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_catalogue_shop (id_shop, updated_at),
  CONSTRAINT fk_shop_catalogue_2 FOREIGN KEY (id_template) REFERENCES catalogue_template (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_catalogue_product (
  id_catalogue BIGINT UNSIGNED NOT NULL,
  id_product INT UNSIGNED NOT NULL,
  id_media INT UNSIGNED NULL,
  position SMALLINT UNSIGNED NOT NULL,
  printed_price DECIMAL(8,2) NULL,
  PRIMARY KEY (id_catalogue,id_product),
  CONSTRAINT fk_shop_catalogue_product_0 FOREIGN KEY (id_catalogue) REFERENCES shop_catalogue (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API à créer

Toutes les adresses commencent par `/api/v1/panel/shops/{shop}`.

| Méthode | Adresse | À quoi elle sert |
|---|---|---|
| GET | `/catalogue-templates` | Les modèles |
| GET | `/catalogues` | Les catalogues du magasin |
| POST | `/catalogues` | En crée un, vide ou à partir d'une période |
| GET | `/catalogues/{id}` | Son contenu et les points à vérifier |
| PUT | `/catalogues/{id}` | L'enregistre en entier |
| GET | `/catalogues/{id}/pdf` | Le bon à imprimer |
| POST | `/catalogues/{id}/printed` | Le marque imprimé et fige les prix |
| DELETE | `/catalogues/{id}` | Supprime un brouillon |

Réponse de `GET /catalogues/{id}` :

```json
{
  "data": {
    "id": 7,
    "title": "Catalogue des fêtes",
    "template": {"id": 1, "name": "Deux produits par page", "format": "A4_FOLDED"},
    "lang": "fr",
    "status": "draft",
    "version": 6,
    "products": [
      {
        "id_product": 310,
        "name": "Bûche chocolat",
        "category": "Bûches",
        "price": "24.90",
        "photo": {"id": 88, "thumbnail": "https://example.com/88"}
      }
    ],
    "checks": [
      {"code": "PHOTO_MISSING", "id_product": 77, "blocking": false},
      {"code": "PRICE_MISSING", "id_product": 91, "blocking": true}
    ]
  }
}
```

## Règles

- Un brouillon montre toujours les prix du jour. Les prix se figent à l'impression.
- Un point bloquant (prix absent, produit retiré de la vente) empêche de passer à `ready`.
- Un catalogue imprimé ne change plus. Pour le refaire, en créer une copie.
- Le magasin ne modifie pas les modèles.
- Les photos viennent de la médiathèque, encore valables à la date d'impression.
- Fichier pour l'imprimeur : PDF, 300 points par pouce, 3 mm de fond perdu.

## C'est prêt quand

- [ ] Un prix changé dans TF Buddy change dans le brouillon, pas dans le catalogue imprimé.
- [ ] Un produit sans prix bloque l'impression et dit lequel.
- [ ] Le PDF s'ouvre et fait le bon nombre de pages.
