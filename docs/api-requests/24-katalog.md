# 24 · Katalog sklepu

Sklep układa katalog do druku na podstawie szablonu sieci: produkty, zdjęcia, ceny, dane kontaktowe.

Ekran Panelu: `/panel/marketing/catalogue`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Można odczytać zdjęcia (`GET /media-library`), produkty, ceny i okresy sprzedaży (`/product-availability-periods`). Nie ma ani szablonów, ani zapisanych katalogów.

## Tabele

### `catalogue_template`

Szablon sieci.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `name` | VARCHAR(120) | nie |  | Nazwa |
| `format` | ENUM('A4','A4_FOLDED','A5') | nie |  | Format |
| `products_per_page` | TINYINT UNSIGNED | nie |  | Produktów na stronie |
| `layout` | JSON | nie |  | Układ strony |
| `is_active` | TINYINT(1) DEFAULT 1 | nie |  | Proponowany sklepom |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_catalogue`

Katalog sklepu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_template` | BIGINT UNSIGNED | tak | → `catalogue_template` | Szablon |
| `title` | VARCHAR(160) | nie |  | Tytuł |
| `lang` | CHAR(2) DEFAULT 'fr' | nie |  | Język |
| `id_availability_period` | INT UNSIGNED | tak | → product_availability_period | Okres, z którego pochodzą produkty |
| `status` | ENUM('draft','ready','printed') DEFAULT 'draft' | nie |  | Obecny stan |
| `contact` | JSON | nie |  | Drukowany adres, telefon, godziny i webshop |
| `printed_at` | DATETIME | tak |  | Kiedy go wydrukowano |
| `id_pdf_attachment` | INT UNSIGNED | tak | → attachment | PDF zachowany w chwili druku |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_catalogue_product`

Produkty katalogu, w kolejności.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_catalogue` | BIGINT UNSIGNED | nie | → `shop_catalogue` | Katalog |
| `id_product` | INT UNSIGNED | nie | → product | Produkt |
| `id_media` | INT UNSIGNED | tak | → media_library | Wybrane zdjęcie |
| `position` | SMALLINT UNSIGNED | nie |  | Kolejność |
| `printed_price` | DECIMAL(8,2) | tak |  | Cena zamrożona przy druku |

### Powiązania między tabelami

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

### Migracja SQL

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

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/catalogue-templates` | Szablony |
| GET | `/catalogues` | Katalogi sklepu |
| POST | `/catalogues` | Tworzy katalog, pusty lub na podstawie okresu |
| GET | `/catalogues/{id}` | Zawartość i punkty do sprawdzenia |
| PUT | `/catalogues/{id}` | Zapisuje go w całości |
| GET | `/catalogues/{id}/pdf` | Plik do druku |
| POST | `/catalogues/{id}/printed` | Oznacza jako wydrukowany i zamraża ceny |
| DELETE | `/catalogues/{id}` | Usuwa wersję roboczą |

Odpowiedź `GET /catalogues/{id}`:

```json
{
  "data": {
    "id": 7,
    "title": "Katalog świąteczny",
    "template": {"id": 1, "name": "Dwa produkty na stronie", "format": "A4_FOLDED"},
    "lang": "fr",
    "status": "draft",
    "version": 6,
    "products": [
      {
        "id_product": 310,
        "name": "Rolada czekoladowa",
        "category": "Rolady świąteczne",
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

## Zasady

- Wersja robocza zawsze pokazuje aktualne ceny. Ceny zamrażają się przy druku.
- Punkt blokujący (brak ceny, produkt wycofany ze sprzedaży) nie pozwala przejść do `ready`.
- Wydrukowany katalog już się nie zmienia. Aby zrobić go od nowa, utwórz kopię.
- Sklep nie zmienia szablonów.
- Zdjęcia pochodzą z biblioteki mediów i muszą być ważne w dniu druku.
- Plik dla drukarni: PDF, 300 punktów na cal, 3 mm spadu.

## Gotowe, gdy

- [ ] Cena zmieniona w TF Buddy zmienia się w wersji roboczej, a nie w wydrukowanym katalogu.
- [ ] Produkt bez ceny blokuje druk i wiadomo, który to produkt.
- [ ] PDF się otwiera i ma właściwą liczbę stron.
