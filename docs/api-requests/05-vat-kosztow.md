# 05 · VAT kosztów

Każdy koszt mówi, czy zawiera VAT i według jakiej stawki. Dzięki temu wynik sklepu można policzyć bez VAT.

Ekran Panelu: `Les chiffres › Frais` (Liczby › Koszty): kolumny „TVA comprise ?” (z VAT?), „Taux” (stawka), „Hors TVA” (netto) i „TVA” (VAT) oraz dodawanie kosztu.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

`GET` i `POST /shops/{id_shop}/costs`, `PATCH` i `DELETE /shops/costs/{id}`, `POST /shops/{id_shop}/costs/copy`. Koszt zawiera `id_cost`, `date`, `amount` i `description`. Nie ma żadnego pola VAT.

## Tabele

### `shop_cost` (istniejąca tabela, do uzupełnienia)

Tabela odczytywana przez `GET /shops/{id_shop}/costs`. Nazwa jest założona: użyj prawdziwej.

| Kolumna do dodania | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `vat_included` | TINYINT(1) | tak |  | 1: kwota z VAT. 0: kwota netto lub bez VAT. Puste: jeszcze nie podano |
| `vat_rate` | DECIMAL(5,2) | tak |  | 0, 6, 12 lub 21 |

### `shop_cost_vat_default`

Wybór sklepu dla każdego rodzaju kosztu, podpowiadany przy kolejnym wpisie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `id_cost` | INT UNSIGNED | nie | → cost | Rodzaj kosztu |
| `vat_included` | TINYINT(1) | nie |  | To samo znaczenie co wyżej |
| `vat_rate` | DECIMAL(5,2) | nie |  | Stawka |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_cost_vat_default : id_shop
  cost ||--o{ shop_cost_vat_default : id_cost
```

### Migracja SQL

```sql
ALTER TABLE shop_cost
  ADD COLUMN vat_included TINYINT(1) NULL,
  ADD COLUMN vat_rate DECIMAL(5,2) NULL;

CREATE TABLE shop_cost_vat_default (
  id_shop INT UNSIGNED NOT NULL,
  id_cost INT UNSIGNED NOT NULL,
  vat_included TINYINT(1) NOT NULL,
  vat_rate DECIMAL(5,2) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,id_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/shops/{id_shop}/costs?period=` | Istnieje: dodać pola VAT |
| POST | `/shops/{id_shop}/costs` | Istnieje: przyjmować `vat_included` i `vat_rate` |
| PATCH | `/shops/costs/{id}` | Istnieje: przyjmować oba pola |
| POST | `/shops/{id_shop}/costs/copy` | Istnieje: kopiować także oba pola |
| GET | `/shops/{id_shop}/costs/vat-defaults` | Nowy: wybór dla każdego rodzaju kosztu |
| PUT | `/shops/{id_shop}/costs/vat-defaults/{id_cost}` | Nowy: zmienia ten wybór |

Koszt w odpowiedzi:

```json
{
  "id": 881,
  "id_shop": 3,
  "id_cost": 14,
  "cost_name": "Prąd",
  "date": "2026-12-01",
  "amount": "1210.00",
  "description": "",
  "vat_included": true,
  "vat_rate": "21.00",
  "amount_net": "1000.00",
  "vat_amount": "210.00"
}
```

## Zasady

- Z VAT: `amount_net = amount / (1 + vat_rate / 100)`, zaokrąglone do centa, oraz `vat_amount = amount - amount_net`.
- Netto: `amount_net = amount` i `vat_amount = amount × vat_rate / 100`.
- Jeszcze nie podano: obie kwoty mają wartość `null`. Nigdy nie zakładaj stawki.
- Koszty wpisane wcześniej pozostają po migracji puste.
- `amount` zachowuje wpisaną kwotę. Starsze ekrany działają dalej bez zmian.
- `PATCH` i `DELETE` sprawdzają, czy koszt należy do sklepu z tokena, w przeciwnym razie 404.

## Gotowe, gdy

- [ ] 1210,00 € z VAT 21% daje 1000,00 € i 210,00 €.
- [ ] Dawny koszt zwraca `null` w czterech polach.
- [ ] Kopia z poprzedniego miesiąca zachowuje wybór VAT.
- [ ] Dawne wywołanie bez nowych pól odpowiada jak wcześniej.
