# 26 · Zapytania ofertowe

Sklep pyta kilku dostawców o cenę surowca, otrzymuje odpowiedzi i je porównuje.

Ekran Panelu: `Matières › Appels d’offres` (Surowce › Zapytania ofertowe), szara zakładka i pozycja menu.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Zapotrzebowania na surowce istnieją (`/shops/{idShop}/material-requisitions`), z plikiem PDF i dostawcą. Służą do zamawiania, a nie do porównywania cen. Surowiec mówi, czy jego cena jest wolna (`source_type` ma wartość `OPEN`), czy wynegocjowana przez centralę.

## Tabele

### `shop_tender`

Zapytanie o cenę.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `title` | VARCHAR(190) | nie |  | Temat |
| `message` | TEXT | tak |  | Wiadomość do dostawców |
| `reply_deadline` | DATE | nie |  | Odpowiedź do dnia |
| `lang` | CHAR(2) DEFAULT 'fr' | nie |  | Język |
| `status` | ENUM('draft','sent','closed','cancelled') DEFAULT 'draft' | nie |  | Obecny etap |
| `sent_at` | DATETIME | tak |  | Kiedy zostało wysłane |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_tender_item`

Surowiec, o który pytamy.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_tender` | BIGINT UNSIGNED | nie | → `shop_tender` | Zapytanie |
| `id_material` | INT UNSIGNED | nie | → material | Surowiec |
| `quantity` | DECIMAL(12,3) | nie |  | Ilość, w jednostce surowca |
| `note` | VARCHAR(255) | tak |  | Dodatkowa informacja |

### `shop_tender_supplier`

Zaproszony dostawca.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_tender` | BIGINT UNSIGNED | nie | → `shop_tender` | Zapytanie |
| `id_material_supplier` | INT UNSIGNED | tak | → material_supplier | Znany dostawca |
| `name` | VARCHAR(160) | nie |  | Nazwa konta lub osoby |
| `email` | VARCHAR(190) | nie |  | Jego adres |
| `token_hash` | CHAR(64) | tak | UK | Kod z jego linku do odpowiedzi, zahaszowany |
| `invited_at` | DATETIME | tak |  | Zaproszony |
| `responded_at` | DATETIME | tak |  | Odpowiedział |
| `declined_at` | DATETIME | tak |  | Nie odpowie |

### `shop_tender_offer`

Cena dostawcy za surowiec.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_item` | BIGINT UNSIGNED | nie | → `shop_tender_item` | Surowiec |
| `id_supplier_invite` | BIGINT UNSIGNED | nie | → `shop_tender_supplier` | Dostawca |
| `unit_price_net` | DECIMAL(12,4) | nie |  | Cena netto za jednostkę surowca |
| `package_size` | DECIMAL(12,3) | tak |  | Wielkość opakowania |
| `min_quantity` | DECIMAL(12,3) | tak |  | Minimalna ilość |
| `valid_until` | DATE | tak |  | Cena ważna do |
| `note` | VARCHAR(255) | tak |  | Dodatkowa informacja |
| `is_chosen` | TINYINT(1) DEFAULT 0 | nie |  | Wybrana przez sklep |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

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

### Migracja SQL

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

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/tenders?status=` | Zapytania |
| POST | `/tenders` | Przygotowuje zapytanie |
| GET | `/tenders/{id}` | Szczegóły i porównanie |
| PUT | `/tenders/{id}` | Zmienia wersję roboczą |
| POST | `/tenders/{id}/send` | Wysyła je do dostawców |
| POST | `/tenders/{id}/offers` | Zapisuje ręcznie cenę podaną przez telefon |
| POST | `/tenders/{id}/close` | Zamyka zapytanie i zachowuje wybory |
| GET | `/api/v1/tenders/reply/{token}` | Publiczny, pełny adres: zapytanie widziane przez dostawcę |
| PUT | `/api/v1/tenders/reply/{token}` | Publiczny, pełny adres: jego odpowiedź |

Odpowiedź `GET /tenders/{id}`:

```json
{
  "data": {
    "id": 4,
    "title": "Sałata i pomidory",
    "status": "sent",
    "reply_deadline": "2027-01-08",
    "version": 2,
    "suppliers": [
      {"id": 9, "name": "Warzywa Centrum", "responded": true},
      {"id": 10, "name": "Zielona Hala", "responded": false}
    ],
    "items": [
      {
        "id": 15,
        "material": {"id": 210, "name": "Sałata lodowa", "unit": "kg"},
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

## Zasady

- Przyjmowane są tylko surowce z wolną ceną. Surowiec centrali jest odrzucany z 422 `CENTRAL_MATERIAL`.
- Porównuj ceny przeliczone na tę samą jednostkę, netto.
- Dostawca nie widzi innych zaproszonych, ich cen ani obecnej ceny sklepu.
- Link do odpowiedzi przestaje działać po terminie. Ogranicz liczbę prób.
- Wysłane zapytanie już się nie zmienia. Można zaprosić kolejnego dostawcę.
- Wybór ceny nie składa zamówienia i nie zmienia cennika. Sklep zamawia potem jak zwykle.

## Gotowe, gdy

- [ ] Dwie odpowiedzi w opakowaniach różnej wielkości porównuje się w cenie za kilogram.
- [ ] Link jednego dostawcy nie daje żadnej informacji o innym.
- [ ] Link otwarty po terminie nie przyjmuje już cen.
