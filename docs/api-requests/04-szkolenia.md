# 04 · Szkolenia

Dla każdej osoby: szkolenia do odbycia, postęp, termin i informacja, czy punkt jest krytyczny.

Ekran Panelu: `/panel/training`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Istnieją szkolenia sieci (`/operational-framework/trainings`) i sesje kursów (`/franchisee-shop/{id}/course-commissions`, `/franchisee-employee/{id}/courses`). Dokumentacja podaje, że `GET /course-commission/{id_commission}/participants` kończy się błędem: wywoływana metoda nie istnieje w kontrolerze. Zanim utworzysz tabelę, sprawdź, czy sesje kursów mogą przechowywać postęp.

## Tabele

### `employee_training_assignment`

Szkolenie przypisane osobie. Postęp to część wykonanych etapów z trzech.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_employee` | INT UNSIGNED | nie | → franchisee_employee | Osoba |
| `id_training` | INT UNSIGNED | nie | → operational_training | Szkolenie sieci (nazwa tabeli do potwierdzenia) |
| `is_critical` | TINYINT(1) DEFAULT 0 | nie |  | Punkt krytyczny: higiena, alergeny… |
| `due_date` | DATE | tak |  | Termin |
| `read_at` | DATETIME | tak |  | Etap 1: karta przeczytana |
| `quiz_passed_at` | DATETIME | tak |  | Etap 2: test zaliczony |
| `observed_at` | DATETIME | tak |  | Etap 3: czynność sprawdzona w sklepie |
| `observed_by` | INT UNSIGNED | tak |  | Konto, które to sprawdziło |
| `status` | ENUM('todo','in_progress','done','cancelled') DEFAULT 'todo' | nie |  | Stan szkolenia |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ employee_training_assignment : id_shop
  franchisee_employee ||--o{ employee_training_assignment : id_employee
  operational_training ||--o{ employee_training_assignment : id_training
```

### Migracja SQL

```sql
CREATE TABLE employee_training_assignment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  id_training INT UNSIGNED NOT NULL,
  is_critical TINYINT(1) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  read_at DATETIME NULL,
  quiz_passed_at DATETIME NULL,
  observed_at DATETIME NULL,
  observed_by INT UNSIGNED NULL,
  status ENUM('todo','in_progress','done','cancelled') NOT NULL DEFAULT 'todo',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_training_employee (id_shop, id_employee, id_training),
  KEY idx_training_due (id_shop, status, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/trainings?status=&employee=` | Zespół i jego szkolenia |
| POST | `/trainings/assignments` | Przypisuje szkolenie jednej lub kilku osobom |
| PATCH | `/trainings/assignments/{id}` | Zmienia termin lub zaznacza etap |
| POST | `/trainings/assignments/{id}/cancel` | Wycofuje szkolenie |

Treść `POST /trainings/assignments`:

```json
{
  "request_key": "c5b0f0a4-9f1c-4a63-8a53-2a4a7a2f9d01",
  "id_training": 8,
  "employee_ids": [41, 38],
  "due_date": "2027-01-15",
  "is_critical": true
}
```

Odpowiedź `GET /trainings`:

```json
{
  "data": {
    "summary": {"todo": 1, "in_progress": 1, "done": 1, "overdue": 0},
    "items": [
      {
        "id": 21,
        "id_employee": 38,
        "display_name": "Lucas L.",
        "training": {"id": 8, "name": "Higiena i alergeny"},
        "is_critical": true,
        "due_date": "2027-01-15",
        "progress_percent": 67,
        "status": "in_progress",
        "overdue": false,
        "version": 2
      }
    ]
  }
}
```

## Zasady

- `progress_percent` i `overdue` są obliczane, Panel nigdy ich nie wysyła.
- Status zmienia się na `done`, gdy wykonano wszystkie trzy etapy.
- Dwukrotne przypisanie tego samego szkolenia tej samej osobie nie tworzy duplikatu: zwróć istniejący wiersz.
- Osoba, która odeszła, zachowuje historię, ale domyślnie nie ma jej na liście.
- Popraw też endpoint uczestników albo usuń go z dokumentacji.

## Gotowe, gdy

- [ ] Szkolenie z dwoma etapami z trzech pokazuje 67%.
- [ ] Szkolenie nieukończone po terminie trafia do `overdue`.
- [ ] Endpoint uczestników odpowiada albo już nie istnieje.
