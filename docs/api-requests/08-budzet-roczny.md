# 08 · Budżet roczny

Budżet na rok, miesiąc po miesiącu i pozycja po pozycji, obok wykonania.

Ekran Panelu: `/panel/finance/budget`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Kwoty netto zależą od [karty 05](05-vat-kosztow.md).

## Co TF Buddy już ma

Cele miesiąca odczytuje się przez `GET /panel/shops/{shopId}/targets`. Zapisuje się je po stronie sieci (`PUT /admin/shops/{shopId}/targets`). Cel dotyczy wskaźnika, a nie pozycji kosztów.

## Tabele

### `shop_budget`

Budżet na rok.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `fiscal_year` | SMALLINT UNSIGNED | nie |  | Rok |
| `status` | ENUM('draft','validated') DEFAULT 'draft' | nie |  | W przygotowaniu lub zatwierdzony |
| `validated_at` | DATETIME | tak |  | Dzień zatwierdzenia |
| `validated_by` | INT UNSIGNED | tak |  | Konto, które zatwierdziło |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_budget_line`

Jedna kwota na pozycję i miesiąc, netto.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_budget` | BIGINT UNSIGNED | nie | → `shop_budget` | Budżet |
| `month` | TINYINT UNSIGNED | nie |  | Od 1 do 12 |
| `category` | ENUM('revenue','material','staff','overhead','energy','royalty','other') | nie |  | Pozycja |
| `amount` | DECIMAL(12,2) | nie |  | Planowana kwota |

### `cost_budget_category`

Do której pozycji budżetu trafia każdy rodzaj kosztu. Ustawia sieć.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_cost` | INT UNSIGNED | nie | PK | Rodzaj kosztu z `GET /costs` |
| `category` | ENUM('overhead','energy','royalty','other') | nie |  | Pozycja |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_budget : id_shop
  shop_budget ||--o{ shop_budget_line : id_budget
```

### Migracja SQL

```sql
CREATE TABLE shop_budget (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  fiscal_year SMALLINT UNSIGNED NOT NULL,
  status ENUM('draft','validated') NOT NULL DEFAULT 'draft',
  validated_at DATETIME NULL,
  validated_by INT UNSIGNED NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shop_budget (id_shop, fiscal_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_budget_line (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_budget BIGINT UNSIGNED NOT NULL,
  month TINYINT UNSIGNED NOT NULL,
  category ENUM('revenue','material','staff','overhead','energy','royalty','other') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_budget_line (id_budget, month, category),
  CONSTRAINT fk_shop_budget_line_1 FOREIGN KEY (id_budget) REFERENCES shop_budget (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cost_budget_category (
  id_cost INT UNSIGNED NOT NULL,
  category ENUM('overhead','energy','royalty','other') NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/budgets/{year}` | Budżet i wykonanie, miesiąc po miesiącu |
| PUT | `/budgets/{year}` | Zapisuje wszystkie pozycje |
| POST | `/budgets/{year}/copy` | Zaczyna od wykonania lub budżetu z poprzedniego roku |
| POST | `/budgets/{year}/validate` | Zatwierdza budżet |

Odpowiedź `GET /budgets/2026` (jeden miesiąc):

```json
{
  "data": {
    "year": 2026,
    "status": "validated",
    "version": 3,
    "months": [
      {
        "month": 7,
        "complete": true,
        "costs_without_vat": 2,
        "lines": [
          {"category": "revenue", "budget": "54120.00", "actual": "54700.00"},
          {"category": "material", "budget": "17318.00", "actual": "17504.00"}
        ],
        "remaining": {"budget": "16589.00", "actual": "16663.00"}
      }
    ]
  }
}
```

## Zasady

- Wykonanie liczy się z tych samych danych co wynik sklepu. Nigdy się go nie zapisuje.
- Pozostało = obrót − wszystkie inne pozycje.
- Niezakończony miesiąc zwraca `complete: false`. Przyszły miesiąc zwraca `actual: null`, a nie zero.
- Wszystko jest netto. Koszt bez podanego VAT liczy się w `costs_without_vat`.
- Zatwierdzony budżet można nadal zmienić, ale wraca wtedy do `draft`.
- Rodzaj kosztu bez pozycji trafia do `other`.

## Gotowe, gdy

- [ ] Wykonanie zamkniętego miesiąca jest równe wykonaniu z ekranu wyniku.
- [ ] Rok jest równy sumie dwunastu miesięcy.
- [ ] Zapis ze starą wersją dostaje 409.
