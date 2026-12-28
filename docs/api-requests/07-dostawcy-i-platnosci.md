# 07 · Dostawcy i płatności

Sklep widzi, ile jest winien każdemu dostawcy, kiedy musi zapłacić i co już zapłacił. Te dwie strony nie mają jeszcze makiety w Panelu: ich zawartość wywnioskowano z nazw w menu i trzeba ją potwierdzić przed kodowaniem.

Ekran Panelu: szare pozycje „Fournisseurs” (dostawcy) i „Paiements” (płatności) w menu „Trésorerie” (płynność finansowa).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Zamówienia surowców istnieją. Faktury dostawcy można odczytać po stronie dostawcy (`/material-suppliers/{supplierId}/orders/{orderId}/invoices`). Nie ma listy faktur do zapłaty dla sklepu ani śledzenia płatności.

## Tabele

### `shop_supplier_bill`

Faktura otrzymana przez sklep.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_material_supplier` | INT UNSIGNED | tak | → material_supplier | Dostawca znany w TF Buddy |
| `supplier_name` | VARCHAR(160) | nie |  | Jego nazwa w chwili wpisania |
| `bill_number` | VARCHAR(80) | nie |  | Numer faktury |
| `bill_date` | DATE | nie |  | Data faktury |
| `due_date` | DATE | nie |  | Termin |
| `amount_net` | DECIMAL(12,2) | nie |  | Netto |
| `vat_amount` | DECIMAL(12,2) | nie |  | VAT |
| `amount_gross` | DECIMAL(12,2) | nie |  | Kwota do zapłaty |
| `id_material_order` | INT UNSIGNED | tak | → material_order | Powiązane zamówienie |
| `id_attachment` | INT UNSIGNED | tak | → attachment | Plik PDF |
| `is_disputed` | TINYINT(1) DEFAULT 0 | nie |  | Sklep kwestionuje fakturę |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_supplier_payment`

Płatność, całkowita lub częściowa.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_bill` | BIGINT UNSIGNED | nie | → `shop_supplier_bill` | Faktura |
| `paid_on` | DATE | nie |  | Dzień płatności |
| `amount` | DECIMAL(12,2) | nie |  | Kwota |
| `method` | ENUM('transfer','direct_debit','card','cash','other') | nie |  | Sposób |
| `reference` | VARCHAR(140) | tak |  | Tytuł płatności |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_supplier_bill : id_shop
  material_supplier |o--o{ shop_supplier_bill : id_material_supplier
  material_order |o--o{ shop_supplier_bill : id_material_order
  attachment |o--o{ shop_supplier_bill : id_attachment
  shop_supplier_bill ||--o{ shop_supplier_payment : id_bill
```

### Migracja SQL

```sql
CREATE TABLE shop_supplier_bill (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_material_supplier INT UNSIGNED NULL,
  supplier_name VARCHAR(160) NOT NULL,
  bill_number VARCHAR(80) NOT NULL,
  bill_date DATE NOT NULL,
  due_date DATE NOT NULL,
  amount_net DECIMAL(12,2) NOT NULL,
  vat_amount DECIMAL(12,2) NOT NULL,
  amount_gross DECIMAL(12,2) NOT NULL,
  id_material_order INT UNSIGNED NULL,
  id_attachment INT UNSIGNED NULL,
  is_disputed TINYINT(1) NOT NULL DEFAULT 0,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_supplier_bill (id_shop, supplier_name, bill_number),
  KEY idx_supplier_bill_due (id_shop, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_supplier_payment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_bill BIGINT UNSIGNED NOT NULL,
  paid_on DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('transfer','direct_debit','card','cash','other') NOT NULL,
  reference VARCHAR(140) NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_supplier_payment (id_bill),
  CONSTRAINT fk_shop_supplier_payment_1 FOREIGN KEY (id_bill) REFERENCES shop_supplier_bill (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/supplier-bills?status=&supplier=&due_before=` | Faktury wraz z sumą do zapłaty i po terminie |
| GET | `/supplier-bills/suppliers` | Suma dla każdego dostawcy |
| POST | `/supplier-bills` | Dodaje fakturę |
| PATCH | `/supplier-bills/{id}` | Poprawia ją lub kwestionuje |
| POST | `/supplier-bills/{id}/payments` | Zapisuje płatność |
| DELETE | `/supplier-bills/{id}/payments/{payment}` | Usuwa płatność wpisaną przez pomyłkę |

Odpowiedź `GET /supplier-bills`:

```json
{
  "data": {
    "totals": {"open": "8420.50", "overdue": "1210.00"},
    "items": [
      {
        "id": 5,
        "supplier": {"id": 12, "name": "Młyn Północny"},
        "bill_number": "2026-1184",
        "bill_date": "2026-12-02",
        "due_date": "2027-01-01",
        "amount_gross": "1210.00",
        "paid": "500.00",
        "remaining": "710.00",
        "status": "partial",
        "version": 1
      }
    ]
  }
}
```

## Zasady

- Status jest obliczany: `open`, `partial`, `paid`, `overdue` lub `disputed`.
- Odrzuć płatność większą niż pozostała kwota z 422 `AMOUNT_TOO_HIGH`.
- Odrzuć powtórzony numer u tego samego dostawcy z 409 `BILL_EXISTS`.
- To API zapisuje płatności. Nie zleca żadnej w banku.

## Gotowe, gdy

- [ ] Dwie płatności częściowe zamykają fakturę co do centa.
- [ ] Suma do zapłaty równa się sumie pozostałych kwot z listy.
- [ ] Zawartość obu stron została zatwierdzona przed rozpoczęciem prac.
