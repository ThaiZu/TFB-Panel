# 19 · Plan działań

Działania ustalone z konsultantem, kto się nimi zajmuje i na kiedy. Obok: następna wizyta i sprawozdania.

Ekran Panelu: `/panel/tasks/action-plan`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Powiązanie z odrzuconym zdjęciem pochodzi z [karty 18](18-kontrola-jakosci.md).

## Co TF Buddy już ma

Wizyty istnieją po stronie konsultanta: `GET /consultant/visits`, `/consultant/visits/{id}/report`. Wizyta ma rzeczywistą datę rozpoczęcia, ale nie ma daty planowanej. Nie ma działań do śledzenia.

## Tabele

### `shop_action`

Działanie do wykonania.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `title` | VARCHAR(190) | nie |  | Co trzeba zrobić |
| `detail` | TEXT | tak |  | Szczegóły |
| `priority` | ENUM('high','normal','low') DEFAULT 'normal' | nie |  | Pilność |
| `assignee` | ENUM('shop','consultant','network') DEFAULT 'shop' | nie |  | Kto się tym zajmuje |
| `id_employee` | INT UNSIGNED | tak | → franchisee_employee | Osoba ze sklepu |
| `due_date` | DATE | tak |  | Termin |
| `status` | ENUM('open','in_progress','done','checked','cancelled') DEFAULT 'open' | nie |  | Obecny etap |
| `id_visit` | INT UNSIGNED | tak | → consultant_visit | Wizyta, z której pochodzi |
| `id_task_review` | BIGINT UNSIGNED | tak | → task_review | Albo odrzucone zdjęcie |
| `done_at` | DATETIME | tak |  | Kiedy je ukończono |
| `created_by` | INT UNSIGNED | nie |  | Konto, które je utworzyło |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_action_event`

Historia: każda zmiana, wiadomość lub zdjęcie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_action` | BIGINT UNSIGNED | nie | → `shop_action` | Działanie |
| `id_user` | INT UNSIGNED | nie | → user | Kto |
| `from_status` | VARCHAR(20) | tak |  | Poprzedni stan |
| `to_status` | VARCHAR(20) | tak |  | Następny stan |
| `comment` | TEXT | tak |  | Wiadomość |
| `id_attachment` | INT UNSIGNED | tak | → attachment | Zdjęcie |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### `consultant_visit` (istniejąca tabela, do uzupełnienia)

Tabela wizyt. Nazwa jest założona: użyj prawdziwej.

| Kolumna do dodania | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `planned_for` | DATETIME | tak |  | Planowana data |
| `shared_at` | DATETIME | tak |  | Kiedy sprawozdanie udostępniono sklepowi |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_action : id_shop
  franchisee_employee |o--o{ shop_action : id_employee
  consultant_visit |o--o{ shop_action : id_visit
  task_review |o--o{ shop_action : id_task_review
  shop_action ||--o{ shop_action_event : id_action
  user ||--o{ shop_action_event : id_user
  attachment |o--o{ shop_action_event : id_attachment
```

### Migracja SQL

```sql
CREATE TABLE shop_action (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  detail TEXT NULL,
  priority ENUM('high','normal','low') NOT NULL DEFAULT 'normal',
  assignee ENUM('shop','consultant','network') NOT NULL DEFAULT 'shop',
  id_employee INT UNSIGNED NULL,
  due_date DATE NULL,
  status ENUM('open','in_progress','done','checked','cancelled') NOT NULL DEFAULT 'open',
  id_visit INT UNSIGNED NULL,
  id_task_review BIGINT UNSIGNED NULL,
  done_at DATETIME NULL,
  created_by INT UNSIGNED NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_action_shop (id_shop, status, due_date),
  KEY idx_action_visit (id_visit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_action_event (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_action BIGINT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status VARCHAR(20) NULL,
  comment TEXT NULL,
  id_attachment INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_action_event (id_action, created_at),
  CONSTRAINT fk_shop_action_event_1 FOREIGN KEY (id_action) REFERENCES shop_action (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE consultant_visit
  ADD COLUMN planned_for DATETIME NULL,
  ADD COLUMN shared_at DATETIME NULL;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/actions?status=` | Działania, najbliższe jako pierwsze |
| POST | `/actions` | Dodaje działanie |
| PATCH | `/actions/{id}` | Zmienia stan, osobę lub datę |
| POST | `/actions/{id}/events` | Dodaje wiadomość lub zdjęcie |
| GET | `/actions/{id}/events` | Historia |
| GET | `/visits` | Następna wizyta i poprzednie |
| GET | `/visits/{id}/report` | Udostępnione sprawozdanie |

Odpowiedź `GET /actions`:

```json
{
  "data": {
    "summary": {"open": 3, "overdue": 1},
    "items": [
      {
        "id": 18,
        "title": "Zrobić nowe etykiety w witrynie",
        "priority": "high",
        "assignee": "shop",
        "employee": {"id": 41, "display_name": "Camille D."},
        "due_date": "2027-01-05",
        "overdue": false,
        "status": "in_progress",
        "source": {"kind": "visit", "id": 77, "date": "2026-12-17"},
        "comments": 2,
        "version": 3
      }
    ]
  }
}
```

## Zasady

- Sklep doprowadza działanie do `done`. Tylko konsultant i sieć ustawiają `checked`.
- Sklep nie usuwa działania konsultanta. Może odpowiedzieć.
- Każda zmiana stanu zapisuje wiersz historii w tej samej transakcji.
- Wizytę widać dopiero po udostępnieniu sprawozdania. Przy następnej wizycie widać tylko datę.
- Wewnętrzne notatki konsultanta (`/consultant/shops/{shopId}/notes`) nigdy się tu nie pojawiają.

## Gotowe, gdy

- [ ] Działanie utworzone przez konsultanta pojawia się w Panelu razem z wizytą.
- [ ] Spóźnione działanie trafia do `overdue`.
- [ ] Sprawozdanie jeszcze nieudostępnione odpowiada sklepowi 404.
