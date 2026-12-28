# 15 · Zasady lojalnościowe i Bingo

Sklep odczytuje obowiązujące u niego zasady, aby wyjaśnić je klientom przy ladzie.

Ekran Panelu: `/panel/clients/cards`: „Ses règles” (zasady) i „Bingo de la saison” (Bingo sezonu).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Zasady istnieją po stronie sieci: `GET /admin/loyalty/personal/config` i `GET /admin/loyalty/personal/bingo`, z uprawnieniem `LOYALTY.MANAGE`. Sklep odczytuje tylko klientów i sumy (`/shops/{shopId}/loyalty/customers` i `/shops/{shopId}/loyalty/statistics`).

## Tabele

Nie trzeba tworzyć żadnej tabeli. Czytaj tabele, z których korzystają już endpointy `/admin/loyalty/*`.


## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/loyalty/rules` | Punkty, nagrody i karty na pieczątki |
| GET | `/loyalty/bingo` | Bieżący i następny sezon |

Odpowiedź `GET /loyalty/rules`:

```json
{
  "data": {
    "points": {
      "slice_cents": 100,
      "points_per_slice": 1,
      "multipliers": [
        {"weekday": 2, "starts_at": "14:00", "ends_at": "17:00", "coefficient": "2.00"}
      ]
    },
    "offers": [
      {"id_product": 118, "product_name": "Croissant", "point_price": 40, "validity_days": 30}
    ],
    "stamp_programs": [
      {
        "id": 2,
        "name": "Karta na chleb",
        "products": [
          {"id": 77, "name": "Chleb biały"}
        ],
        "stamps_required": 10,
        "reward": "Jeden chleb gratis",
        "validity_days": 365
      }
    ]
  }
}
```

Odpowiedź `GET /loyalty/bingo`:

```json
{
  "data": {
    "current": {
      "id": 4,
      "name": "Zima",
      "start_date": "2026-12-07",
      "end_date": "2027-03-07",
      "threshold_cents": 1000,
      "validity_days": 30,
      "weeks": [
        {"number": 1, "start_date": "2026-12-07", "theme": "Cynamon", "icon": "star"}
      ],
      "rewards": [
        {"milestone": 3, "amount_cents": 200}
      ]
    },
    "next": null
  }
}
```

## Zasady

- Tylko do odczytu. Ustawienia pozostają po stronie sieci.
- Zwracaj tylko mnożniki tego sklepu i te, które obowiązują wszędzie.
- Nie zwracaj numerów kampanii ani innych ustawień wewnętrznych.
- Teksty są zwracane w języku z `Accept-Language`, domyślnie po francusku.
- Bez trwającego sezonu `current` ma wartość `null`.
- Nazwy pól kart na pieczątki trzeba dopasować do istniejącego programu: dokumentacja nie pokazuje jego ustawień.

## Gotowe, gdy

- [ ] Konto bez `LOYALTY.MANAGE` odczytuje te dwa endpointy, a na endpointach sieci nadal dostaje 403.
- [ ] Zwracane zasady są tymi, które stosuje kasa.
- [ ] Mnożnik zarezerwowany dla innego sklepu nie pojawia się.
