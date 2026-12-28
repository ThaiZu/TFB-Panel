# 10 · Sejf

Dokumenty sklepu w jednym miejscu, z datą ważności. Ekran wskazuje te, których brakuje, i te do odnowienia.

Ekran Panelu: `/panel/finance/vault`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

`GET /shops/{id}/knowledge-base/resources` zwraca dokumenty sieci, tylko do odczytu. Dla własnych dokumentów sklepu nie ma nic.

## Tabele

### `vault_document_type`

Lista oczekiwanych dokumentów, ustawiana przez sieć.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `folder` | ENUM('contract','legal','finance','training','visit_report') | nie |  | Folder |
| `label` | VARCHAR(160) | nie |  | Nazwa |
| `is_required` | TINYINT(1) DEFAULT 0 | nie |  | Każdy sklep musi go mieć |
| `has_expiry` | TINYINT(1) DEFAULT 0 | nie |  | Ma datę końcową |
| `notice_days` | SMALLINT UNSIGNED DEFAULT 60 | nie |  | Ile dni wcześniej ostrzegać |
| `is_active` | TINYINT(1) DEFAULT 1 | nie |  | Nadal wymagany |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_vault_document`

Dodany dokument.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_type` | BIGINT UNSIGNED | tak | → `vault_document_type` | Typ; puste: dowolny dokument |
| `folder` | ENUM('contract','legal','finance','training','visit_report') | nie |  | Folder |
| `title` | VARCHAR(190) | nie |  | Tytuł |
| `id_attachment` | INT UNSIGNED | nie | → attachment | Plik |
| `id_employee` | INT UNSIGNED | tak | → franchisee_employee | Osoba, której dotyczy |
| `document_date` | DATE | tak |  | Data dokumentu |
| `valid_until` | DATE | tak |  | Data końcowa |
| `source` | ENUM('shop','network') | nie |  | Dodany przez sklep lub przez sieć |
| `archived_at` | DATETIME | tak |  | Zastąpiony lub wycofany |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_vault_exemption`

Wymagany dokument, który nie dotyczy tego sklepu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `id_type` | BIGINT UNSIGNED | nie | → `vault_document_type` | Typ |
| `reason` | VARCHAR(255) | nie |  | Dlaczego |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### `shop_vault_access`

Kto co otworzył.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_document` | BIGINT UNSIGNED | nie | → `shop_vault_document` | Dokument |
| `id_user` | INT UNSIGNED | nie | → user | Konto |
| `action` | ENUM('open','download') | nie |  | Otwarty lub pobrany |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### Powiązania między tabelami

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

### Migracja SQL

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

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/vault?folder=&status=` | Dokumenty, także te, których brakuje |
| POST | `/vault` | Dodaje dokument (wysłanie pliku) |
| PATCH | `/vault/{id}` | Zmienia tytuł lub daty |
| POST | `/vault/{id}/archive` | Usuwa go z listy |
| GET | `/vault/{id}/file` | Zwraca krótkotrwały adres do otwarcia |
| PUT | `/vault/exemptions/{type}` | Oznacza, że ten dokument nie dotyczy sklepu |
| DELETE | `/vault/exemptions/{type}` | Ponownie go wymaga |

Odpowiedź `GET /vault`:

```json
{
  "data": {
    "summary": {"to_renew": 1, "missing": 1},
    "items": [
      {
        "id": 14,
        "type": {"id": 2, "label": "Ubezpieczenie OC działalności"},
        "folder": "legal",
        "title": "Zaświadczenie 2026",
        "document_date": "2025-12-31",
        "valid_until": "2026-12-31",
        "status": "to_renew",
        "source": "shop",
        "version": 1
      },
      {
        "id": null,
        "type": {"id": 3, "label": "Zaświadczenie przeciwpożarowe"},
        "folder": "legal",
        "status": "missing"
      }
    ]
  }
}
```

## Zasady

- Status jest obliczany: `ok`, `to_renew`, `expired`, `missing` lub `new` (dodany przez sieć i nigdy nieotwarty).
- Przyjmuj PDF, JPG i PNG, do 15 MB. Sprawdzaj prawdziwy typ pliku, a nie rozszerzenie.
- Plik otwiera się przez krótkotrwały podpisany adres, wydawany po sprawdzeniu sklepu.
- Dokument dotyczący osoby wymaga uprawnienia do zarządzania personelem.
- Sklep nie zmienia ani nie archiwizuje dokumentu dodanego przez sieć.
- Nic nie jest usuwane: dodanie nowej wersji archiwizuje starą.

## Gotowe, gdy

- [ ] Dokument, który kończy się za 30 dni, trafia do „À renouveler” (do odnowienia).
- [ ] Konto innego sklepu nie może ani zobaczyć, ani otworzyć pliku.
- [ ] Każde otwarcie zostawia wiersz w historii.
