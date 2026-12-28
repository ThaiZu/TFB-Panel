# 01 · Nieobecności i urlopy

Sklep zapisuje, kogo nie ma, w które dni i dlaczego. Widzi, ile kosztuje nieobecność, i wybiera zastępstwo dzień po dniu.

Ekran Panelu: `/panel/team/absences` oraz przycisk „Absente ou en congé” (nieobecna lub na urlopie) w grafiku.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Grafik odczytuje się przez `GET /shops/{shopId}/schedule`, a zapisuje przez `POST /schedule`, `PATCH /schedule/{scheduleId}` i `PUT /shops/{shopId}/schedule`. Zmiana zawiera pracownika, dzień i godziny, nic więcej. Pracownik ma już `money_per_hour` i `employment_type`. Nie ma żadnego endpointu dla nieobecności.

## Tabele

### `shop_employee_absence`

Jeden wiersz na nieobecność, od pierwszego do ostatniego dnia.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_employee` | INT UNSIGNED | nie | → franchisee_employee | Nieobecna osoba |
| `date_from` | DATE | nie |  | Pierwszy dzień |
| `date_to` | DATE | nie |  | Ostatni dzień |
| `kind` | ENUM('sick','paid_leave','circumstantial','unpaid','unjustified') | nie |  | Choroba, urlop płatny, urlop okolicznościowy, urlop bezpłatny, nieobecność nieusprawiedliwiona |
| `is_paid` | TINYINT(1) | nie |  | 1: sklep nadal płaci |
| `certificate_received` | TINYINT(1) DEFAULT 0 | nie |  | Zaświadczenie dotarło |
| `status` | ENUM('active','cancelled') DEFAULT 'active' | nie |  | Anulowana nieobecność zostaje w historii |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_employee_absence_shift`

Jeden wiersz na każdą zmianę, której dotyczy nieobecność. Zachowuje godziny i stawkę z tego dnia, nawet jeśli zmiana zostanie później zmodyfikowana.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_absence` | BIGINT UNSIGNED | nie | → `shop_employee_absence` | Nieobecność |
| `id_schedule` | INT UNSIGNED | tak | → franchisee_employee_schedule | Zaplanowana zmiana; puste, jeśli usunięto ją z grafiku |
| `work_date` | DATE | nie |  | Dzień |
| `start_hour` | TIME | nie |  | Planowany początek |
| `end_hour` | TIME | nie |  | Planowany koniec |
| `hourly_cost` | DECIMAL(8,2) | nie |  | Koszt godziny tej osoby w tym dniu |
| `replacement_kind` | ENUM('none','employee','external') DEFAULT 'none' | nie |  | Nikt, ktoś z zespołu, ktoś z zewnątrz |
| `id_replacement_employee` | INT UNSIGNED | tak | → franchisee_employee | Zastępca z zespołu |
| `id_replacement_schedule` | INT UNSIGNED | tak | → franchisee_employee_schedule | Jego zmiana w grafiku |
| `external_name` | VARCHAR(80) | tak |  | Imię i nazwisko osoby z zewnątrz |
| `external_hourly_cost` | DECIMAL(8,2) | tak |  | Jej koszt godzinowy |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_employee_absence : id_shop
  franchisee_employee ||--o{ shop_employee_absence : id_employee
  shop_employee_absence ||--o{ shop_employee_absence_shift : id_absence
  franchisee_employee_schedule |o--o{ shop_employee_absence_shift : id_schedule
  franchisee_employee |o--o{ shop_employee_absence_shift : id_replacement_employee
  franchisee_employee_schedule |o--o{ shop_employee_absence_shift : id_replacement_schedule
```

### Migracja SQL

```sql
CREATE TABLE shop_employee_absence (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  kind ENUM('sick','paid_leave','circumstantial','unpaid','unjustified') NOT NULL,
  is_paid TINYINT(1) NOT NULL,
  certificate_received TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_absence_period (id_shop, date_from, date_to),
  KEY idx_absence_employee (id_employee, date_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_employee_absence_shift (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_absence BIGINT UNSIGNED NOT NULL,
  id_schedule INT UNSIGNED NULL,
  work_date DATE NOT NULL,
  start_hour TIME NOT NULL,
  end_hour TIME NOT NULL,
  hourly_cost DECIMAL(8,2) NOT NULL,
  replacement_kind ENUM('none','employee','external') NOT NULL DEFAULT 'none',
  id_replacement_employee INT UNSIGNED NULL,
  id_replacement_schedule INT UNSIGNED NULL,
  external_name VARCHAR(80) NULL,
  external_hourly_cost DECIMAL(8,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_absence_shift (id_absence, work_date, start_hour),
  CONSTRAINT fk_shop_employee_absence_shift_1 FOREIGN KEY (id_absence) REFERENCES shop_employee_absence (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/absences?from=&to=` | Nieobecności z okresu wraz ze zmianami |
| POST | `/absences/preview` | Oblicza zmiany, których to dotyczy, i koszty, bez zapisywania |
| POST | `/absences` | Zapisuje nieobecność |
| PATCH | `/absences/{id}` | Zmienia daty, powód lub zaświadczenie |
| POST | `/absences/{id}/cancel` | Anuluje nieobecność i przywraca usunięte zmiany |
| PUT | `/absences/{id}/shifts/{shift}/replacement` | Wybiera lub usuwa zastępcę na dany dzień |

Treść `POST /absences` (oraz `/preview`, bez `request_key`):

```json
{
  "request_key": "5b0c7c1e-6c0e-4c0e-9a55-0d3d1c0f7a10",
  "id_employee": 41,
  "date_from": "2026-12-28",
  "date_to": "2027-01-02",
  "kind": "sick",
  "is_paid": true
}
```

Odpowiedź `GET /absences`:

```json
{
  "data": {
    "items": [
      {
        "id": 12,
        "id_employee": 41,
        "display_name": "Camille D.",
        "date_from": "2026-12-28",
        "date_to": "2027-01-02",
        "kind": "sick",
        "is_paid": true,
        "certificate_received": false,
        "status": "active",
        "version": 1,
        "shifts": [
          {
            "id": 77,
            "id_schedule": 9041,
            "work_date": "2026-12-28",
            "start_hour": "06:30",
            "end_hour": "14:30",
            "hours": "8.00",
            "remaining_cost": "126.00",
            "extra_cost": "130.00",
            "replacement": {"kind": "employee", "id_employee": 38, "display_name": "Lucas L.", "id_schedule": 9102}
          }
        ]
      }
    ]
  }
}
```

## Zasady

- Nieobecność płatna: zmiana zostaje w grafiku, a jej koszt zostaje w wyniku. Osoba nie liczy się już jako obecna.
- Nieobecność bezpłatna: zmiana znika z grafiku, a jej koszt z wyniku. Anulowanie przywraca ją w tych samych godzinach.
- Zastępca z zespołu dostaje prawdziwą zmianę w grafiku. Odrzuć z 409 `SHIFT_OVERLAP`, jeśli już pracuje w tych godzinach.
- Osoba z zewnątrz nie jest zakładana jako pracownik. Jej koszt dolicza się do kosztów personelu z tego dnia.
- Odrzuć z 409 `ABSENCE_OVERLAP` dwie aktywne nieobecności tej samej osoby, które na siebie nachodzą.
- `GET /shops/{shopId}/schedule` zwraca dodatkowo `absence: {id, is_paid}` albo `null` przy każdej zmianie. Powodu tam nie ma.
- Nie dodawaj żadnego wolnego pola tekstowego dla choroby. Powód widać tylko z uprawnieniem do zarządzania personelem.

## Gotowe, gdy

- [ ] Tydzień płatnej choroby nie zmienia kosztu personelu i usuwa osobę z listy obecnych.
- [ ] Nieobecność bezpłatna obniża koszt personelu, a jej anulowanie przywraca go co do centa.
- [ ] Zastępstwo dodaje zmianę i koszt zastępcy tylko raz, nawet jeśli żądanie wysłano ponownie.
- [ ] Konto innego sklepu dostaje 404.
