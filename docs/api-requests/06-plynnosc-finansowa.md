# 06 · Płynność finansowa

Sklep widzi, ile pieniędzy będzie na koniec każdego tygodnia i w których tygodniach spadnie poniżej minimum. W niedzielę wpisuje prawdziwe saldo z banku.

Ekran Panelu: `/panel/finance/cash`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Faktury do zapłaty pochodzą z [karty 07](07-dostawcy-i-platnosci.md).

## Co TF Buddy już ma

Można odczytać dawną sprzedaż i cel miesiąca. Nie ma ani salda, ani prognozy, ani terminów płatności.

## Tabele

### `shop_cash_plan`

Ustawienia, jeden wiersz na sklep.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `first_monday` | DATE | nie |  | Pierwszy tydzień planu |
| `opening_balance` | DECIMAL(12,2) | nie |  | Saldo początkowe |
| `minimum_balance` | DECIMAL(12,2) DEFAULT 0 | nie |  | Minimum do zachowania |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_cash_balance`

Rzeczywiste saldo wpisane przez sklep.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `balance_date` | DATE | nie | PK | Dzień salda |
| `amount` | DECIMAL(12,2) | nie |  | Saldo, ujemne przy debecie |
| `source` | ENUM('manual','bank') DEFAULT 'manual' | nie |  | Wpisane ręcznie albo później odczytane z banku |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_cash_movement`

Planowany wpływ lub wydatek, jednorazowy albo powtarzany.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `direction` | ENUM('in','out') | nie |  | Wpływ lub wydatek |
| `category` | ENUM('supplier','staff','rent','energy','royalty','tax','loan','other') | nie |  | Pozycja |
| `label` | VARCHAR(120) | nie |  | Nazwa |
| `amount` | DECIMAL(12,2) | nie |  | Zawsze dodatnia, z VAT |
| `first_date` | DATE | nie |  | Pierwszy termin |
| `recurrence` | ENUM('none','weekly','monthly','quarterly','yearly') DEFAULT 'none' | nie |  | Powtarzanie |
| `last_date` | DATE | tak |  | Ostatni termin; puste: bez końca |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_cash_sales_forecast`

Prognoza sprzedaży na tydzień, gdy sklep poprawia obliczenie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `monday` | DATE | nie | PK | Tydzień |
| `amount` | DECIMAL(12,2) | nie |  | Prognozowana sprzedaż, z VAT |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_cash_sales_forecast : id_shop
  shops ||--o{ shop_cash_movement : id_shop
  shops ||--o{ shop_cash_balance : id_shop
  shops ||--o{ shop_cash_plan : id_shop
```

### Migracja SQL

```sql
CREATE TABLE shop_cash_plan (
  id_shop INT UNSIGNED NOT NULL,
  first_monday DATE NOT NULL,
  opening_balance DECIMAL(12,2) NOT NULL,
  minimum_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_balance (
  id_shop INT UNSIGNED NOT NULL,
  balance_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  source ENUM('manual','bank') NOT NULL DEFAULT 'manual',
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,balance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_movement (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  direction ENUM('in','out') NOT NULL,
  category ENUM('supplier','staff','rent','energy','royalty','tax','loan','other') NOT NULL,
  label VARCHAR(120) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  first_date DATE NOT NULL,
  recurrence ENUM('none','weekly','monthly','quarterly','yearly') NOT NULL DEFAULT 'none',
  last_date DATE NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cash_movement (id_shop, first_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_cash_sales_forecast (
  id_shop INT UNSIGNED NOT NULL,
  monday DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,monday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/cash-plan?weeks=18` | Obliczone tygodnie, najniższy punkt i minimum |
| PUT | `/cash-plan` | Zmienia ustawienia |
| PUT | `/cash-plan/balances/{date}` | Zapisuje rzeczywiste saldo z danego dnia |
| PUT | `/cash-plan/sales/{monday}` | Poprawia prognozę sprzedaży albo wraca do obliczenia przez `null` |
| GET | `/cash-plan/movements` | Planowane wpływy i wydatki |
| POST | `/cash-plan/movements` | Dodaje wpływ lub wydatek |
| PATCH | `/cash-plan/movements/{id}` | Zmienia pozycję |
| DELETE | `/cash-plan/movements/{id}` | Usuwa pozycję |

Odpowiedź `GET /cash-plan`:

```json
{
  "data": {
    "minimum_balance": "5000.00",
    "lowest": {"monday": "2027-01-18", "amount": "2606.00"},
    "weeks_below_minimum": 2,
    "version": 4,
    "weeks": [
      {
        "monday": "2026-12-28",
        "opening": "17468.00",
        "sales": "12300.00",
        "sales_source": "last_year",
        "in": "0.00",
        "out": "14120.00",
        "closing": "15648.00",
        "actual": null,
        "movements": [
          {"id": 9, "label": "Czynsz", "category": "rent", "direction": "out", "date": "2027-01-01", "amount": "4200.00"}
        ]
      }
    ]
  }
}
```

## Zasady

- Saldo końcowe = saldo początkowe + sprzedaż + wpływy − wydatki.
- Rzeczywiste saldo zastępuje obliczone: następny tydzień zaczyna się od niego.
- Bez poprawki prognoza sprzedaży to sprzedaż z tego samego tygodnia rok wcześniej, przesunięta o 364 dni. Jeśli jej brak, cel miesiąca rozłożony na dni. `sales_source` mówi, skąd pochodzi: `manual`, `last_year`, `target` lub `none`.
- Miesięczny termin 31. dnia przypada na ostatni dzień krótszych miesięcy.
- Otwarte faktury z karty 07 dodają się w dniu ich terminu, bez kopiowania tutaj.

## Gotowe, gdy

- [ ] Plan na 18 tygodni przeliczony w arkuszu daje te same salda.
- [ ] Wpisanie rzeczywistego salda zmienia wszystkie kolejne tygodnie i żadnego wcześniejszego.
- [ ] Zapłacona faktura znika z planowanych wydatków.
