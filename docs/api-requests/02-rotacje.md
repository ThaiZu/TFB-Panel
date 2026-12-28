# 02 · Rotacje

Cztery rotacje, od A do D, na dwa tygodnie. Każda osoba dostaje literę i na tej podstawie wypełnia się grafik tygodnia.

Ekran Panelu: `/panel/team/rotations`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md). Dni nieobecności pochodzą z [karty 01](01-nieobecnosci.md); rotacje można wydać wcześniej.

## Co TF Buddy już ma

Grafik dzień po dniu już istnieje (`/schedule`, `/shops/{shopId}/schedule`). Nic nie przechowuje wzorcowego tygodnia.

## Tabele

### `shop_rotation_setting`

Ustawienia sklepu, jeden wiersz na sklep.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `first_monday` | DATE | nie |  | Poniedziałek, od którego zaczyna się tydzień 1 |
| `morning_start` | TIME | nie |  | Początek zmiany porannej |
| `morning_end` | TIME | nie |  | Koniec zmiany porannej |
| `afternoon_start` | TIME | nie |  | Początek zmiany popołudniowej |
| `afternoon_end` | TIME | nie |  | Koniec zmiany popołudniowej |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_rotation_slot`

Siatka: co robi każda litera w każdym dniu dwóch tygodni. 56 wierszy na sklep.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `letter` | CHAR(1) | nie | PK | A, B, C lub D |
| `week_number` | TINYINT UNSIGNED | nie | PK | 1 lub 2 |
| `weekday` | TINYINT UNSIGNED | nie | PK | 1 to poniedziałek, 7 to niedziela |
| `slot` | ENUM('off','morning','afternoon') DEFAULT 'off' | nie |  | Wolne, rano lub po południu |

### `shop_rotation_employee`

Litera każdej osoby.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `id_employee` | INT UNSIGNED | nie | → franchisee_employee | Osoba |
| `letter` | CHAR(1) | nie |  | A, B, C lub D |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_rotation_employee : id_shop
  shops ||--o{ shop_rotation_slot : id_shop
  shops ||--o{ shop_rotation_setting : id_shop
  franchisee_employee ||--o{ shop_rotation_employee : id_employee
```

### Migracja SQL

```sql
CREATE TABLE shop_rotation_setting (
  id_shop INT UNSIGNED NOT NULL,
  first_monday DATE NOT NULL,
  morning_start TIME NOT NULL,
  morning_end TIME NOT NULL,
  afternoon_start TIME NOT NULL,
  afternoon_end TIME NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rotation_slot (
  id_shop INT UNSIGNED NOT NULL,
  letter CHAR(1) NOT NULL,
  week_number TINYINT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  slot ENUM('off','morning','afternoon') NOT NULL DEFAULT 'off',
  PRIMARY KEY (id_shop,letter,week_number,weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rotation_employee (
  id_shop INT UNSIGNED NOT NULL,
  id_employee INT UNSIGNED NOT NULL,
  letter CHAR(1) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,id_employee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/rotations` | Ustawienia, siatka i litery |
| PUT | `/rotations` | Zastępuje ustawienia i całą siatkę |
| PUT | `/rotations/employees/{employee}` | Przypisuje osobie literę albo usuwa ją przez `null` |
| POST | `/rotations/apply` | Wypełnia tydzień w grafiku albo pokazuje, co zostałoby utworzone |

Treść `POST /rotations/apply`:

```json
{"request_key": "0f7a7f39-1d32-4b6e-8a41-9c0c3a1f22b7", "monday": "2027-01-04", "dry_run": true}
```

Odpowiedź:

```json
{
  "data": {
    "monday": "2027-01-04",
    "week_number": 2,
    "created": [
      {"id_employee": 41, "work_date": "2027-01-06", "start_hour": "07:00", "end_hour": "14:00", "id_schedule": null}
    ],
    "skipped": [
      {"id_employee": 38, "work_date": "2027-01-06", "reason": "ALREADY_PLANNED"}
    ],
    "without_letter": [52]
  }
}
```

## Zasady

- Tydzień 1 lub 2 oblicza się na podstawie `first_monday`. Odrzuć datę, która nie jest poniedziałkiem.
- Wypełnienie tygodnia nigdy nie usuwa ani nie zmienia już zaplanowanej zmiany. Takie dni trafiają do `skipped`.
- Pomiń osoby nieaktywne i dni nieobecności, z powodem `INACTIVE` lub `ABSENT`.
- `dry_run` równe true niczego nie zapisuje. Przy false wszystko powstaje w jednej transakcji.
- Utworzone zmiany są zwykłymi zmianami: sklep edytuje je potem jak wszystkie inne.

## Gotowe, gdy

- [ ] Dwa kolejne tygodnie dają siatkę 1, a potem siatkę 2.
- [ ] Ten sam `request_key` wysłany dwa razy nie tworzy zmian podwójnie.
- [ ] Zmiana wpisana ręcznie przed wypełnieniem jest po nim nietknięta.
