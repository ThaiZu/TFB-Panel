# 22 · Dziennik strat

Sklep widzi, kto co zapisał, o której godzinie i z jakiego powodu, w wybranym okresie.

Ekran Panelu: `Les chiffres › Invendus` (Liczby › Niesprzedane): osoba i godzina każdego wpisu.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Dane już są: tabela `product_movement` przechowuje `id_employee`, `id_product`, `quantity`, `reason`, `source` i `created_at` dla każdego ruchu `WASTE`. `GET /shops/{idShop}/products/waste` zwraca tylko sumy według produktu. `GET /shops/{shop}/waste-reports/today` zwraca szczegóły, ale tylko z bieżącego dnia i tylko z tokenem urządzenia.

## Tabele

### `product_movement` (istniejąca tabela, do uzupełnienia)

Nie trzeba dodawać kolumn. Wystarczy indeks, jeśli jeszcze go nie ma.


### Migracja SQL

```sql
ALTER TABLE product_movement
  ADD KEY idx_movement_waste (id_shop, movement_type, created_at, id);
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/waste-log?from=&to=&employee=&product=&cursor=` | Wpisy, najnowszy jako pierwszy |

Odpowiedź:

```json
{
  "data": {
    "from": "2026-12-22",
    "to": "2026-12-28",
    "items": [
      {
        "id": 55120,
        "created_at": "2026-12-28T18:42:10+01:00",
        "employee": {"id": 41, "display_name": "Camille D."},
        "product": {"id": 118, "name": "Croissant"},
        "quantity": "6.000",
        "reason": "unsold",
        "reason_label": "Niesprzedane",
        "source": "KITCHEN",
        "value_net": "4.32"
      }
    ],
    "next_cursor": null
  }
}
```

## Zasady

- Tylko do odczytu.
- Okres ma najwyżej 92 dni, po 200 wierszy na stronę.
- Wpis bez osoby zwraca `employee: null`.
- `value_net` to koszt receptury w sklepie, netto. Ma wartość `null`, jeśli receptura nie ma kosztu.
- Suma ilości musi być taka jak w `GET /shops/{idShop}/products/waste` dla tego samego okresu.
- Kod kasowy i telefon osoby nie są zwracane.

## Gotowe, gdy

- [ ] Suma dziennika z jednego dnia jest równa sumie wyświetlanej dziś.
- [ ] Wpis z godziny 23:50 zostaje we właściwym dniu.
- [ ] Konto sklepu ma dostęp bez tokena urządzenia.
