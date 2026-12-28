# 12 · Promocja w każdej pozycji paragonu

Dziś Panel zgaduje promocję pozycji na podstawie kwoty rabatu. Z numerem promocji wynik jest dokładny.

Ekran Panelu: `Ventes par catégorie › Promotions` (Sprzedaż według kategorii › Promocje) oraz „Où les promotions sont utilisées” (gdzie używa się promocji).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Kasa wysyła już `promotion_id` i `promotion_group` dla każdego produktu w `POST /pos/transactions/commit-paid-sale`. Odpowiedź zawiera też `applied_promotions`. Natomiast `GET /shops/{id}/transactions?include=products` zwraca tylko `item_discount_value`. Najpierw sprawdź: jeśli numer jest już gdzieś zapisany, wystarczy go zwracać.

## Tabele

### `transaction_product` (istniejąca tabela, do uzupełnienia)

Tylko jeśli numer nie jest jeszcze zapisywany.

| Kolumna do dodania | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_promotion` | INT UNSIGNED | tak | → promotion | Zastosowana promocja |
| `promotion_type` | VARCHAR(40) | tak |  | Jej typ w chwili sprzedaży |
| `promotion_name` | VARCHAR(160) | tak |  | Jej nazwa w chwili sprzedaży |
| `promotion_group_key` | CHAR(36) | tak |  | Łączy pozycje jednego zestawu lub jednego „X+Y” |
| `id_voucher` | INT UNSIGNED | tak | → voucher | Użyty voucher |
| `discount_source` | ENUM('promotion','voucher','manual','flash_sale','client') | tak |  | Skąd pochodzi rabat |

### Migracja SQL

```sql
ALTER TABLE transaction_product
  ADD COLUMN id_promotion INT UNSIGNED NULL,
  ADD COLUMN promotion_type VARCHAR(40) NULL,
  ADD COLUMN promotion_name VARCHAR(160) NULL,
  ADD COLUMN promotion_group_key CHAR(36) NULL,
  ADD COLUMN id_voucher INT UNSIGNED NULL,
  ADD COLUMN discount_source ENUM('promotion','voucher','manual','flash_sale','client') NULL,
  ADD KEY idx_tp_promotion (id_promotion, id_transaction);
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/shops/{id}/transactions?date=&include=products` | Istnieje: dodać `promotion` do każdej pozycji |
| GET | `/shops/{shopId}/transactions/{transactionId}` | Istnieje: ta sama zmiana |
| GET | `/panel/shops/{shop}/promotions/usage?from=&to=` | Nowy: suma dla każdej promocji |

Pozycja paragonu:

```json
{
  "id_product": 118,
  "quantity": "2.000",
  "unit_gross_price": "3.20",
  "item_discount_value": "1.60",
  "total_gross_value_after_discount": "4.80",
  "promotion": {"id": 45, "type": "BUY_X_GET_Y", "name": "2 croissanty + 1", "group": "8f6c1f0e-5a1c-4d57-9a57-0c8a3f1f6b11", "source": "promotion"}
}
```

Odpowiedź `GET /promotions/usage`:

```json
{
  "data": {
    "from": "2026-12-01",
    "to": "2026-12-28",
    "items": [
      {
        "promotion": {"id": 45, "name": "2 croissanty + 1", "type": "BUY_X_GET_Y"},
        "tickets": 62,
        "uses": 70,
        "quantity": "210.000",
        "sales_gross": "448.00",
        "discount_gross": "224.00"
      }
    ],
    "other_discounts": {"tickets": 11, "discount_gross": "38.40"},
    "unknown_before": "2027-01-15"
  }
}
```

## Zasady

- Numer zapisuje się w chwili sprzedaży i już się nie zmienia, nawet gdy promocja zostanie zmieniona lub usunięta.
- Stare pozycje zostają puste. `promotion: null` przy rabacie znaczy „nie wiadomo”.
- `unknown_before` podaje datę, od której numery są zapisywane.
- Zestaw sprzedany dwa razy liczy się jako dwa użycia, nawet na jednym paragonie.
- Sprzedaż anulowana lub skorygowana znika z sumy.
- Te pola nie mogą spowolnić ani zablokować sprzedaży na kasie.

## Gotowe, gdy

- [ ] „X+Y”, zestaw, zaplanowany rabat i voucher nabite na kasie wracają każdy ze swoim źródłem.
- [ ] Suma rabatów według promocji i pozostałych rabatów jest równa całemu rabatowi z dnia.
- [ ] Dawny odbiorca API, który ignoruje `promotion`, działa jak wcześniej.
