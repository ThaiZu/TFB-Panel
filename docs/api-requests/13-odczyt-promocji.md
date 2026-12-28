# 13 · Odczyt wszystkich promocji

Sklep widzi wszystkie promocje, które go dotyczą: „X+Y”, zestawy, promocje ilościowe i rabaty; trwające, przyszłe i zakończone.

Ekran Panelu: `/panel/products/promotions` i `Ventes par catégorie › Promotions` (Sprzedaż według kategorii › Promocje).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

`GET /shops/{shopId}/scheduled-product-discounts/active` zwraca sklepowi trwające zaplanowane rabaty. Pozostałe (`/admin/promotions/bundles`, `/admin/promotions/buy-x-get-y`, `/admin/promotions/quantity`, `/admin/promotions/scheduled-product-discount`) wymagają uprawnienia `MENU.BUNDLE.MANAGE`.

## Tabele

Nie trzeba tworzyć żadnej tabeli. Czytaj tabele, z których korzystają już endpointy `/admin/promotions/*`.


## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/promotions?status=&type=&from=&to=` | Lista |
| GET | `/promotions/{id}` | Szczegóły promocji |

Odpowiedź `GET /promotions`:

```json
{
  "data": {
    "items": [
      {
        "id": 45,
        "type": "BUY_X_GET_Y",
        "name": "2 croissanty + 1",
        "status": "running",
        "valid_from": "2026-12-01",
        "valid_to": "2026-12-31",
        "sales_channel_scope": "POS",
        "activation_mode": "AUTOMATIC",
        "schedule": [
          {"day_of_week": 1, "time_from": "07:00", "time_to": "11:00"}
        ],
        "products": [
          {"id_product": 118, "id_product_portion": null, "role": "trigger", "quantity": 2},
          {"id_product": 118, "id_product_portion": null, "role": "reward", "quantity": 1}
        ],
        "discount": {"type": "FREE", "value": null},
        "bundle_price": null,
        "owner": "network",
        "editable": false
      }
    ],
    "pagination": {"page": 1, "limit": 50, "total": 1}
  }
}
```

## Zasady

- Zwracaj promocje dla wszystkich sklepów i te, w których wybrano ten sklep. Innych nie.
- Nie zwracaj listy innych sklepów objętych promocją ani autora.
- `status` liczy się według czasu sklepu: `planned`, `running`, `finished` lub `stopped`.
- Wersje robocze sieci nie są zwracane.
- Zakończoną promocję można odczytać przez co najmniej 25 miesięcy, aby porównać ją z poprzednim rokiem.
- Nie rozszerzaj uprawnienia `MENU.BUNDLE.MANAGE` na sklepy: utwórz ten odczyt osobno.

## Gotowe, gdy

- [ ] Promocja zarezerwowana dla innego sklepu nie pojawia się, a jej szczegóły odpowiadają 404.
- [ ] Wszystkie cztery typy wracają ze swoimi produktami.
- [ ] Promocję zakończoną w zeszłym miesiącu można znaleźć przez `status=finished`.
