# 21 · Notatka dnia i wyzwania tygodnia

Jedna notatka dziennie, aby wyjaśnić liczby: deszcz, zepsuty piec, festyn. Do tego wyzwania tygodnia, drukowane na briefingu.

Ekran Panelu: `Les chiffres › La journée` (Liczby › Dzień) i poniedziałkowy briefing.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Notatki w TF Buddy należą do konsultanta (`/consultant/shops/{shopId}/notes`). Sklep nie ma własnych.

## Tabele

### `shop_day_note`

Jedna notatka na sklep i dzień.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `note_date` | DATE | nie |  | Dzień |
| `body` | VARCHAR(2000) | nie |  | Treść |
| `author_name` | VARCHAR(80) | tak |  | Imię, jeśli osoba je poda |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_week_challenge`

Wyzwanie tygodnia.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `monday` | DATE | nie |  | Tydzień, którego dotyczy |
| `position` | TINYINT UNSIGNED | nie |  | Kolejność, od 1 do 5 |
| `body` | VARCHAR(300) | nie |  | Wyzwanie |
| `target_value` | DECIMAL(10,2) | tak |  | Cel liczbowy |
| `target_unit` | VARCHAR(20) | tak |  | Sztuki, %, € |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_week_challenge : id_shop
  shops ||--o{ shop_day_note : id_shop
```

### Migracja SQL

```sql
CREATE TABLE shop_day_note (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  note_date DATE NOT NULL,
  body VARCHAR(2000) NOT NULL,
  author_name VARCHAR(80) NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_day_note (id_shop, note_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_week_challenge (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  monday DATE NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  body VARCHAR(300) NOT NULL,
  target_value DECIMAL(10,2) NULL,
  target_unit VARCHAR(20) NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_week_challenge (id_shop, monday, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/day-notes?from=&to=` | Notatki oraz notatki z tego samego dnia rok wcześniej |
| PUT | `/day-notes/{date}` | Zapisuje notatkę; pusty tekst ją usuwa |
| GET | `/week-challenges/{monday}` | Wyzwania danego tygodnia |
| PUT | `/week-challenges/{monday}` | Zastępuje wyzwania tygodnia |

Odpowiedź `GET /day-notes`:

```json
{
  "data": {
    "items": [
      {
        "date": "2026-12-28",
        "body": "Piec zepsuty do 10:00",
        "author_name": "Camille",
        "version": 1,
        "last_year": {"date": "2025-12-29", "body": "Jarmark bożonarodzeniowy na placu"}
      }
    ]
  }
}
```

Treść `PUT /week-challenges/2027-01-04`:

```json
{
  "revision": "3a91bc",
  "items": [
    {"body": "Zaproponować ciasto Trzech Króli każdemu klientowi", "target_value": "60.00", "target_unit": "sztuki"}
  ]
}
```

## Zasady

- Ten sam dzień rok wcześniej to 364 dni wstecz, aby porównać poniedziałek z poniedziałkiem.
- Dzień bez notatki nie ma wiersza. Nie zwracaj pustego tekstu.
- Przy wyzwaniach odrzuć datę, która nie jest poniedziałkiem.
- Tekst jest zwracany bez zmian, bez HTML.
- Konsultant sklepu może odczytać notatkę dnia. Inne sklepy nie.

## Gotowe, gdy

- [ ] Gdy dwie osoby zapisują notatkę jednocześnie, druga dostaje 409 i widzi tekst, który już tam jest.
- [ ] Usunięcie tekstu usuwa notatkę.
- [ ] Wyzwania tygodnia drukują się na briefingu.
