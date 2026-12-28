# 14 · Uruchomienie zestawu

Panel już proponuje pary produktów i cenę. Sklep powinien móc sam uruchomić zestaw, tylko u siebie.

Ekran Panelu: `/panel/products/promotions`, przycisk „Lancer” (uruchom).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Utworzony zestaw odczytuje się przez [kartę 13](13-odczyt-promocji.md), a mierzy przez [kartę 12](12-promocja-na-paragonie.md). Wysyłka karty promocji do zespołu jest w [karcie 25](25-poczta-i-wiadomosci-automatyczne.md).

## Co TF Buddy już ma

Istnieją `POST /admin/promotions/bundles` i `POST /admin/promotions/bundles/calculate`, z uprawnieniem `MENU.BUNDLE.MANAGE`. Treść przyjmuje `shop_scope_type`, `shop_ids`, `bundle_promotion.bundle_price`, `items` i `schedule`. Nie ma daty początku, daty końca ani kanału sprzedaży.

## Tabele

### `promotion` (istniejąca tabela, do uzupełnienia)

Tabela promocji. Nazwa jest założona: użyj prawdziwej.

| Kolumna do dodania | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_owner_shop` | INT UNSIGNED | tak | → shops | Sklep, który ją utworzył; puste: sieć |
| `valid_from` | DATE | tak |  | Dodać, jeśli zestawy nie mają dat |
| `valid_to` | DATE | tak |  | Dodać, jeśli zestawy nie mają dat |
| `request_key` | CHAR(36) | tak |  | Zapobiega podwójnemu utworzeniu |

### Migracja SQL

```sql
ALTER TABLE promotion
  ADD COLUMN id_owner_shop INT UNSIGNED NULL,
  ADD COLUMN valid_from DATE NULL,
  ADD COLUMN valid_to DATE NULL,
  ADD COLUMN request_key CHAR(36) NULL,
  ADD UNIQUE KEY uq_promotion_request (id_owner_shop, request_key),
  ADD KEY idx_promotion_owner (id_owner_shop, valid_to);
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| POST | `/promotions/bundles/calculate` | Cena zwykła, rabat i marża, bez tworzenia czegokolwiek |
| POST | `/promotions/bundles` | Tworzy i uruchamia zestaw |
| PATCH | `/promotions/bundles/{id}` | Zmienia nazwę, datę końca lub godziny |
| POST | `/promotions/bundles/{id}/stop` | Zatrzymuje go od razu |

Treść `POST /promotions/bundles`:

```json
{
  "request_key": "a2b6c1a0-8f5e-4f2e-9a0b-6f1f3f6b2d44",
  "name": "Kawa i croissant",
  "bundle_price": "4.50",
  "items": [
    {"id_product": 118, "id_product_portion": null, "quantity": 1},
    {"id_product": 240, "id_product_portion": null, "quantity": 1}
  ],
  "valid_from": "2027-01-04",
  "valid_to": "2027-01-31",
  "sales_channel_scope": "POS",
  "schedule": []
}
```

Odpowiedź:

```json
{
  "data": {"id": 312, "status": "planned", "regular_price": "5.20", "bundle_price": "4.50", "discount": "0.70", "margin_percent": "61.4", "version": 1}
}
```

## Zasady

- Serwer narzuca `SELECTED_SHOPS` tylko ze sklepem z tokena. Przesłane `shop_ids` jest odrzucane z 422.
- Ceny i koszty receptur należą do sklepu i są ponownie odczytywane na serwerze.
- Odrzuć cenę równą zwykłej lub wyższą (422 `NO_DISCOUNT`) oraz cenę poniżej kosztu receptur (422 `BELOW_COST`).
- Każdy produkt musi być w sprzedaży w tym sklepie.
- Maksymalny czas trwania i liczbę zestawów naraz ustawia sieć. Zaproponuj 31 dni i 3 zestawy.
- Sklep zmienia tylko własne zestawy. Po uruchomieniu produkty i cena już się nie zmieniają.
- Zestaw zaczynający się dziś trafia na kasę bez ponownego uruchamiania stanowiska.

## Gotowe, gdy

- [ ] Zestaw utworzony przez sklep działa na jego kasie i nie działa w innym sklepie.
- [ ] Dwa kliknięcia „Lancer” tworzą jeden zestaw.
- [ ] Zatrzymanie zestawu usuwa go z kasy w mniej niż minutę.
