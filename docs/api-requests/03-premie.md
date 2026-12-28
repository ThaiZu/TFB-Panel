# 03 · Premie

Sklep widzi premie z danego miesiąca, postęp każdej osoby i kto wygrywa. Sieć ustala swoje premie; sklep może dodać własne.

Ekran Panelu: `/panel/team/bonus`, zakładka premii zespołu („Primes”) i zakładka w karcie pracownika.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Premia Google zależy od [karty 23](23-google-i-media-spolecznosciowe.md).

## Co TF Buddy już ma

Istnieje sprzedaż według osoby (`/shops/{id}/statistics/sales/employees/{date}`), paragony z pozycjami i cel miesiąca (`/panel/shops/{shopId}/targets`). Nie ma ani reguł premii, ani wyników.

## Tabele

### `employee_bonus_rule`

Premia: co się liczy, próg i kwota.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | tak |  | Sklep; puste: cała sieć |
| `kind` | ENUM('cross_sell','store_record','store_target','google_rating','category','promotion','b2b') | nie |  | Co mierzy premia |
| `label` | VARCHAR(120) | nie |  | Nazwa pokazywana zespołowi |
| `threshold` | DECIMAL(10,2) | tak |  | Próg: 55 (%), 4,5 (ocena), 100 (% celu) |
| `min_quantity` | INT UNSIGNED | tak |  | Minimalna liczba sztuk lub paragonów |
| `min_hours` | DECIMAL(6,2) | tak |  | Minimalna liczba przepracowanych godzin |
| `amount` | DECIMAL(8,2) | nie |  | Kwota w euro |
| `winner` | ENUM('each','team','best') | nie |  | Każda osoba, cały zespół, najlepsza osoba |
| `valid_from` | DATE | nie |  | Pierwszy dzień |
| `valid_to` | DATE | tak |  | Ostatni dzień; puste: bez końca |
| `is_active` | TINYINT(1) DEFAULT 1 | nie |  | Trwa lub zatrzymana |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `employee_bonus_rule_target`

Kategorie lub produkty premii `category` albo `promotion`.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_rule` | BIGINT UNSIGNED | nie | → `employee_bonus_rule` | Premia |
| `id_product_category` | INT UNSIGNED | tak | → product_category | Kategoria |
| `id_product` | INT UNSIGNED | tak | → product | Albo produkt |

### `employee_bonus_result`

Wynik zapisany po zamknięciu miesiąca. Przed zamknięciem wszystko liczy się na żądanie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_rule` | BIGINT UNSIGNED | nie | → `employee_bonus_rule` | Premia |
| `period` | CHAR(7) | nie |  | Miesiąc, RRRR-MM |
| `id_employee` | INT UNSIGNED | nie | → franchisee_employee | Osoba |
| `measured` | DECIMAL(12,2) | tak |  | Wynik tej osoby |
| `is_won` | TINYINT(1) | nie |  | Zdobyta lub nie |
| `amount` | DECIMAL(8,2) DEFAULT 0 | nie |  | Zdobyta kwota |
| `paid_at` | DATETIME | tak |  | Dzień, w którym sklep oznaczył ją jako wypłaconą |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ employee_bonus_result : id_shop
  shops ||--o{ employee_bonus_rule : id_shop
  employee_bonus_rule ||--o{ employee_bonus_rule_target : id_rule
  product_category |o--o{ employee_bonus_rule_target : id_product_category
  product |o--o{ employee_bonus_rule_target : id_product
  employee_bonus_rule ||--o{ employee_bonus_result : id_rule
  franchisee_employee ||--o{ employee_bonus_result : id_employee
```

### Migracja SQL

```sql
CREATE TABLE employee_bonus_rule (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  kind ENUM('cross_sell','store_record','store_target','google_rating','category','promotion','b2b') NOT NULL,
  label VARCHAR(120) NOT NULL,
  threshold DECIMAL(10,2) NULL,
  min_quantity INT UNSIGNED NULL,
  min_hours DECIMAL(6,2) NULL,
  amount DECIMAL(8,2) NOT NULL,
  winner ENUM('each','team','best') NOT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bonus_rule (id_shop, valid_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_bonus_rule_target (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_rule BIGINT UNSIGNED NOT NULL,
  id_product_category INT UNSIGNED NULL,
  id_product INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_bonus_target (id_rule),
  CONSTRAINT fk_employee_bonus_rule_target_1 FOREIGN KEY (id_rule) REFERENCES employee_bonus_rule (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_bonus_result (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_rule BIGINT UNSIGNED NOT NULL,
  period CHAR(7) NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  measured DECIMAL(12,2) NULL,
  is_won TINYINT(1) NOT NULL,
  amount DECIMAL(8,2) NOT NULL DEFAULT 0,
  paid_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bonus_result (id_rule, period, id_shop, id_employee),
  CONSTRAINT fk_employee_bonus_result_2 FOREIGN KEY (id_rule) REFERENCES employee_bonus_rule (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/bonuses?month=2026-12` | Premie miesiąca, postęp i zwycięzcy |
| POST | `/bonuses/rules` | Dodaje premię sklepu |
| PATCH | `/bonuses/rules/{id}` | Zmienia lub zatrzymuje premię sklepu |
| POST | `/bonuses/{month}/close` | Zamraża wyniki zakończonego miesiąca |
| PATCH | `/bonuses/results/{id}` | Oznacza premię jako wypłaconą |

Odpowiedź `GET /bonuses`:

```json
{
  "data": {
    "month": "2026-12",
    "closed": false,
    "rules": [
      {
        "id": 3,
        "scope": "network",
        "kind": "cross_sell",
        "label": "Sprzedaż dodatkowa",
        "threshold": "55.00",
        "amount": "50.00",
        "winner": "each",
        "shop_value": "58.00",
        "network_avg": "52.00",
        "employees": [
          {"id_employee": 41, "display_name": "Camille D.", "measured": "61.20", "eligible": true, "is_won": true, "amount": "50.00"}
        ]
      }
    ]
  }
}
```

## Zasady

- Sklep zmienia tylko własne premie. Premie sieci (puste `id_shop`) odpowiadają 403.
- `network_avg` to średnia, bez nazwy sklepu i bez nazwiska.
- Przepracowane godziny pochodzą z grafiku, po odjęciu nieobecności.
- Zamknięty miesiąc już się nie zmienia, nawet po późniejszej korekcie sprzedaży. Odrzuć zamknięcie bieżącego miesiąca z 409 `MONTH_NOT_FINISHED`.
- Stawka godzinowa nigdy nie pojawia się w tej odpowiedzi.
- Premia `google_rating` nie ma wyniku, dopóki oceny Google nie ma w TF Buddy.

## Gotowe, gdy

- [ ] Kwoty z miesiąca przeliczone ręcznie na dziesięciu paragonach dają ten sam wynik.
- [ ] Osoba poniżej minimum godzin ma `eligible: false` i niczego nie zdobywa.
- [ ] Po zamknięciu korekta paragonu nie zmienia wyniku.
