# 16 · Profile lojalnościowe

Panel dzieli klientów według częstotliwości wizyt. Progi są zapisane w jego kodzie; każdy sklep powinien móc je ustawić.

Ekran Panelu: `/panel/clients/loyalty`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Klientów i ich paragony można odczytać. Nie ma żadnego ustawienia profili. Wartości początkowe są w stałej `LOYALTY_PROFILES` w `services/ShopDashboard/loyalty.php`, w repozytorium Panelu.

## Tabele

### `loyalty_profile`

Profil. Wiersze bez sklepu należą do sieci i są używane domyślnie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | tak |  | Sklep; puste: cała sieć |
| `name` | VARCHAR(40) | nie |  | Nazwa |
| `visits` | TINYINT UNSIGNED DEFAULT 0 | nie |  | Liczba wizyt |
| `per_unit` | ENUM('week','month','base') | nie |  | Na tydzień, na miesiąc albo najniższy profil bez warunku |
| `color` | CHAR(7) | nie |  | Kolor, #rrggbb |
| `position` | TINYINT UNSIGNED | nie |  | Kolejność, 1 to najwierniejszy |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ loyalty_profile : id_shop
```

### Migracja SQL

```sql
CREATE TABLE loyalty_profile (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  name VARCHAR(40) NOT NULL,
  visits TINYINT UNSIGNED NOT NULL DEFAULT 0,
  per_unit ENUM('week','month','base') NOT NULL,
  color CHAR(7) NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_loyalty_profile (id_shop, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/loyalty/profiles` | Profile sklepu albo profile sieci |
| PUT | `/loyalty/profiles` | Zastępuje całą listę |
| DELETE | `/loyalty/profiles` | Wraca do profili sieci |

Odpowiedź `GET /loyalty/profiles`, z obecnymi wartościami Panelu (nazwy po francusku, tak jak na ekranie):

```json
{
  "data": {
    "source": "network",
    "revision": "9f2c4e",
    "items": [
      {"id": 1, "name": "Fanbase", "visits": 3, "per_unit": "week", "color": "#8d1d2c", "position": 1},
      {"id": 2, "name": "Fidèle", "visits": 2, "per_unit": "week", "color": "#b03048", "position": 2},
      {"id": 3, "name": "Hebdo", "visits": 1, "per_unit": "week", "color": "#b0792a", "position": 3},
      {"id": 4, "name": "Régulier", "visits": 2, "per_unit": "month", "color": "#3f7a52", "position": 4},
      {"id": 5, "name": "Occasionnel", "visits": 1, "per_unit": "month", "color": "#1b6fa8", "position": 5},
      {"id": 6, "name": "Découverte", "visits": 0, "per_unit": "base", "color": "#9a948b", "position": 6}
    ]
  }
}
```

## Zasady

- Od dwóch do sześciu profili, w tym jeden `base`, zawsze ostatni.
- Progi maleją. Tydzień liczy się jako cztery razy w miesiącu: 1 raz w tygodniu = 4 w miesiącu.
- Dwa równe progi są odrzucane z 422 `THRESHOLDS_NOT_ORDERED`.
- Migracja tworzy profile sieci z obecnymi wartościami Panelu, aby nic się nie zmieniło.
- `PUT` wysyła odczytaną `revision`. Jeśli się zmieniła, odpowiedz 409.

## Gotowe, gdy

- [ ] Sklep bez ustawień dostaje profile sieci.
- [ ] Zmiana w jednym sklepie nie wpływa na pozostałe.
- [ ] `DELETE` ponownie daje `source: network`.
