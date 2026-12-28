# 11 · Porównanie z siecią

Sklep porównuje się z innymi dla dnia, tygodnia, okresu lub produktu, nigdy nie widząc ich nazw ani liczb.

Ekran Panelu: miejsce sklepu w „La semaine” (tydzień), „L’année” (rok) i w poniedziałkowym briefingu; wiersze „réseau” (sieć) w analizie produktów.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

`GET /panel/shops/{shopId}/insights?year=&month=` już zwraca dla miesiąca wartość sklepu, średnią sieci i miejsce (`your_value`, `network_avg`, `your_rank`, `total_count`). Panel pokazuje to w Rapports › Réseau (Raporty › Sieć). Dla miejsca w miesiącu nie trzeba więc niczego tworzyć. Brakuje innych okresów, produktów i zadań.

## Tabele

### `shop_metric_daily`

Jedna suma na sklep, dzień i wskaźnik, wypełniana co noc. Dzięki niej nie trzeba przy każdym wyświetleniu czytać wszystkich paragonów sieci.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `metric_date` | DATE | nie | PK | Dzień |
| `metric_key` | VARCHAR(60) | nie | PK | Wskaźnik: `revenue`, `transactions_count`, `items_sold`, `waste_value`, `tasks_done`, `tasks_total` |
| `dimension` | ENUM('shop','category','product') DEFAULT 'shop' | nie | PK | Cały sklep, kategoria lub produkt |
| `id_dimension` | INT UNSIGNED DEFAULT 0 | nie | PK | Numer kategorii lub produktu; 0 dla całego sklepu |
| `value` | DECIMAL(14,3) | nie |  | Suma z dnia |
| `is_final` | TINYINT(1) DEFAULT 0 | nie |  | Dzień jest zamknięty |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_metric_daily : id_shop
```

### Migracja SQL

```sql
CREATE TABLE shop_metric_daily (
  id_shop INT UNSIGNED NOT NULL,
  metric_date DATE NOT NULL,
  metric_key VARCHAR(60) NOT NULL,
  dimension ENUM('shop','category','product') NOT NULL DEFAULT 'shop',
  id_dimension INT UNSIGNED NOT NULL DEFAULT 0,
  value DECIMAL(14,3) NOT NULL,
  is_final TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,metric_date,metric_key,dimension,id_dimension),
  KEY idx_metric_network (metric_key, dimension, id_dimension, metric_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/network-comparison?from=&to=&metrics=` | Wartość, średnia i miejsce w okresie |
| GET | `/network-comparison/series?from=&to=&metric=&step=week` | To samo, tydzień po tygodniu |
| GET | `/network-comparison/products?from=&to=&product=` | Produkt na tle średniej |
| GET | `/network-comparison/products?from=&to=&category=` | Kategoria na tle średniej |

Odpowiedź `GET /network-comparison`:

```json
{
  "data": {
    "from": "2026-12-21",
    "to": "2026-12-27",
    "shop_count": 9,
    "metrics": {
      "avg_ticket": {"unit": "amount", "lower_is_better": false, "your_value": "11.42", "network_avg": "10.87", "your_rank": 3, "total_count": 9}
    }
  }
}
```

## Zasady

- Mniej niż trzy sklepy z danymi: odpowiedz 422, tak jak `insights`.
- Nie zwracaj nazwy, numeru ani wartości innego sklepu. Nie dodawaj wartości pierwszego sklepu.
- Średnią ze stosunku liczy się z sum: średni koszyk = sprzedaż sieci ÷ paragony sieci.
- Zachowaj te same nazwy pól i te same wskaźniki co w `insights`.
- Sklep zamknięty przez cały okres nie liczy się ani do średniej, ani do miejsca.
- Gdy paragon zostanie później poprawiony, przelicz jego dzień.

## Gotowe, gdy

- [ ] Dla pełnego miesiąca odpowiedź jest równa odpowiedzi `insights`.
- [ ] Przy dwóch aktywnych sklepach odpowiedź to 422.
- [ ] Szukanie nazw innych sklepów w odpowiedzi nie daje żadnego wyniku.
