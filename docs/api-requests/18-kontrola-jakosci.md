# 18 · Kontrola jakości

Sklep widzi ocenę każdego zdjęcia, uwagi na nim zaznaczone i punkty do poprawy z ostatnich 30 dni.

Ekran Panelu: `/panel/tasks/today`, karta „Contrôle qualité” (kontrola jakości) i ocena każdego zdjęcia; zakładka „Contrôle” na telefonie.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Konsultant ocenia zdjęcie przez `POST /consultant/shops/{shopId}/task-reviews` (`checklist_id`, `task_id`, `review_date`, `completion_id`, `is_accepted`, `rating` od 1 do 5, `comment`). Nie ma opisanego odczytu dla sklepu. Oceny są więc już zapisywane; brakuje ich odczytu, znaczników na zdjęciu i odpowiedzi sklepu.

## Tabele

### `task_review_mark`

Znacznik na zdjęciu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_review` | BIGINT UNSIGNED | nie | → task_review | Ocena (nazwa tabeli do potwierdzenia) |
| `position_x` | DECIMAL(5,2) | nie |  | W % szerokości, od lewej |
| `position_y` | DECIMAL(5,2) | nie |  | W % wysokości, od góry |
| `label` | VARCHAR(255) | nie |  | Uwaga |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### `task_review_correction`

Dalszy ciąg po odrzuceniu zdjęcia.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_review` | BIGINT UNSIGNED | nie | → task_review | Ocena |
| `status` | ENUM('open','answered','closed') DEFAULT 'open' | nie |  | Do poprawy, z odpowiedzią, załatwione |
| `answer` | TEXT | tak |  | Odpowiedź sklepu |
| `id_attachment` | INT UNSIGNED | tak | → attachment | Nowe zdjęcie |
| `answered_at` | DATETIME | tak |  | Kiedy sklep odpowiedział |
| `closed_at` | DATETIME | tak |  | Kiedy konsultant zamknął punkt |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ task_review_correction : id_shop
  task_review ||--o{ task_review_mark : id_review
  task_review ||--o{ task_review_correction : id_review
  attachment |o--o{ task_review_correction : id_attachment
```

### Migracja SQL

```sql
CREATE TABLE task_review_mark (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_review BIGINT UNSIGNED NOT NULL,
  position_x DECIMAL(5,2) NOT NULL,
  position_y DECIMAL(5,2) NOT NULL,
  label VARCHAR(255) NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_review_mark (id_review)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE task_review_correction (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_review BIGINT UNSIGNED NOT NULL,
  status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  answer TEXT NULL,
  id_attachment INT UNSIGNED NULL,
  answered_at DATETIME NULL,
  closed_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_correction (id_review),
  KEY idx_correction_open (id_shop, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/task-reviews?from=&to=&status=` | Oceny z okresu |
| GET | `/task-reviews/{id}` | Ocena, jej zdjęcie i znaczniki |
| GET | `/task-reviews/summary?days=30` | Średnia ocena i punkty nadal otwarte |
| POST | `/task-reviews/{id}/answer` | Odpowiedź sklepu, w razie potrzeby ze zdjęciem |
| POST | `/api/v1/consultant/shops/{shopId}/task-reviews` | Istnieje, pełny adres: przyjmować także `marks` |

Odpowiedź `GET /task-reviews/{id}`:

```json
{
  "data": {
    "id": 702,
    "task": {"id": 55, "name": "Poranna witryna"},
    "date": "2026-12-27",
    "completion": {"id": 9310, "completed_at": "2026-12-27T07:12:00+01:00", "completed_by": "Camille D."},
    "rating": 2,
    "is_accepted": false,
    "comment": "Brak etykiet",
    "photo": {"url": "https://example.com/photo", "expires_at": "2026-12-28T10:20:00+01:00"},
    "marks": [
      {"id": 1, "x": "42.50", "y": "61.00", "label": "Brak ceny"}
    ],
    "correction": {"status": "open", "answer": null}
  }
}
```

## Zasady

- Punkt do poprawy otwiera się sam, gdy `is_accepted` ma wartość 0. Zdjęcie bez oceny nie jest błędem.
- Sklep odpowiada, ale nie zmienia ani oceny, ani uwagi. Tylko konsultant zamyka punkt.
- Jeśli konsultant zmieni ocenę, zachowaj poprzednią w historii.
- Zdjęcie otwiera się przez krótkotrwały podpisany adres, wydawany po sprawdzeniu sklepu.
- Nazwisko konsultanta można zwrócić. Jego e-maila i numeru nie.
- Średnia liczy tylko ocenione zdjęcia i podaje ich liczbę.

## Gotowe, gdy

- [ ] Zdjęcie odrzucone przez konsultanta pojawia się w sklepie ze znacznikami we właściwych miejscach.
- [ ] Konsultant widzi odpowiedź sklepu.
- [ ] Ocena z innego sklepu odpowiada 404.
