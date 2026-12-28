# 20 · Przegląd wieczorny

Przed zamknięciem kilka pytań, jedno po drugim: czy zapisano straty, policzono stan, zamknięto zamówienia, które zadania nie są zrobione i dlaczego.

Ekran Panelu: `/panel/tasks/today`, przycisk „Revue du soir” (przegląd wieczorny).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Zadania, straty, stany magazynowe i zamówienia można odczytać. `GET /shops/{shopId}/task-reminders` zwraca spóźnione zadania z dnia. Nic nie przechowuje pytań ani odpowiedzi.

## Tabele

### `evening_review_question`

Pytanie. Wiersze bez sklepu należą do sieci.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | tak |  | Sklep; puste: cała sieć |
| `question_key` | VARCHAR(40) | nie |  | Stała nazwa: `waste`, `stock`, `orders`, `photos`… |
| `label` | VARCHAR(255) | nie |  | Pytanie |
| `check_kind` | ENUM('none','waste_entered','stock_counted','orders_closed','photos_done','tasks_done') DEFAULT 'none' | nie |  | Co TF Buddy sprawdza, zanim je zada |
| `check_value` | INT | tak |  | Próg: dni, liczba lub % |
| `position` | SMALLINT UNSIGNED | nie |  | Kolejność |
| `is_active` | TINYINT(1) DEFAULT 1 | nie |  | Zadawane lub nie |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `evening_review_choice`

Możliwe odpowiedzi na pytanie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_question` | BIGINT UNSIGNED | nie | → `evening_review_question` | Pytanie |
| `label` | VARCHAR(120) | nie |  | Tekst przycisku |
| `is_ok` | TINYINT(1) | nie |  | 1: wszystko w porządku |
| `position` | SMALLINT UNSIGNED | nie |  | Kolejność |

### `shop_evening_review`

Przegląd z jednego wieczoru.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `review_date` | DATE | nie |  | Dzień |
| `status` | ENUM('in_progress','closed') DEFAULT 'in_progress' | nie |  | W trakcie lub zakończony |
| `id_employee` | INT UNSIGNED | tak | → franchisee_employee | Kto go zrobił |
| `closed_at` | DATETIME | tak |  | Godzina zakończenia |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_evening_review_answer`

Odpowiedź. Treść pytania jest zachowana na wypadek, gdyby się zmieniło.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_review` | BIGINT UNSIGNED | nie | → `shop_evening_review` | Przegląd |
| `id_question` | BIGINT UNSIGNED | tak | → `evening_review_question` | Pytanie |
| `id_task` | INT UNSIGNED | tak | → task | Albo niezrobione zadanie |
| `question_text` | VARCHAR(255) | nie |  | Zadane pytanie |
| `answer_text` | VARCHAR(255) | nie |  | Wybrana odpowiedź |
| `is_ok` | TINYINT(1) | nie |  | Wszystko w porządku lub nie |
| `answered_by_check` | TINYINT(1) DEFAULT 0 | nie |  | 1: TF Buddy sprawdził, nikt nie odpowiadał |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_evening_review : id_shop
  shops ||--o{ evening_review_question : id_shop
  evening_review_question ||--o{ evening_review_choice : id_question
  franchisee_employee |o--o{ shop_evening_review : id_employee
  shop_evening_review ||--o{ shop_evening_review_answer : id_review
  evening_review_question |o--o{ shop_evening_review_answer : id_question
  task |o--o{ shop_evening_review_answer : id_task
```

### Migracja SQL

```sql
CREATE TABLE evening_review_question (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  question_key VARCHAR(40) NOT NULL,
  label VARCHAR(255) NOT NULL,
  check_kind ENUM('none','waste_entered','stock_counted','orders_closed','photos_done','tasks_done') NOT NULL DEFAULT 'none',
  check_value INT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_question (id_shop, question_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE evening_review_choice (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_question BIGINT UNSIGNED NOT NULL,
  label VARCHAR(120) NOT NULL,
  is_ok TINYINT(1) NOT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_review_choice (id_question),
  CONSTRAINT fk_evening_review_choice_1 FOREIGN KEY (id_question) REFERENCES evening_review_question (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_evening_review (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  review_date DATE NOT NULL,
  status ENUM('in_progress','closed') NOT NULL DEFAULT 'in_progress',
  id_employee INT UNSIGNED NULL,
  closed_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evening_review (id_shop, review_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_evening_review_answer (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_review BIGINT UNSIGNED NOT NULL,
  id_question BIGINT UNSIGNED NULL,
  id_task INT UNSIGNED NULL,
  question_text VARCHAR(255) NOT NULL,
  answer_text VARCHAR(255) NOT NULL,
  is_ok TINYINT(1) NOT NULL,
  answered_by_check TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_review_answer (id_review),
  CONSTRAINT fk_shop_evening_review_answer_1 FOREIGN KEY (id_review) REFERENCES shop_evening_review (id) ON DELETE CASCADE,
  CONSTRAINT fk_shop_evening_review_answer_2 FOREIGN KEY (id_question) REFERENCES evening_review_question (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/evening-reviews/{date}` | Pytania do zadania, punkty już w porządku i odpowiedzi |
| PUT | `/evening-reviews/{date}/answers` | Zapisuje jedną lub kilka odpowiedzi |
| POST | `/evening-reviews/{date}/close` | Kończy przegląd |
| GET | `/evening-reviews?from=&to=` | Historia |

Odpowiedź `GET /evening-reviews/2026-12-28`:

```json
{
  "data": {
    "date": "2026-12-28",
    "status": "in_progress",
    "checked": [
      {"question_key": "orders", "label": "Zamówienia zamknięte", "is_ok": true}
    ],
    "questions": [
      {
        "id": 1,
        "question_key": "waste",
        "label": "Dzisiejsze straty nie są zapisane.",
        "choices": [
          {"id": 1, "label": "Robię to teraz", "is_ok": true},
          {"id": 3, "label": "Zapomniane", "is_ok": false}
        ],
        "answer": null
      }
    ],
    "late_tasks": [
      {"id_task": 55, "name": "Umyć piec", "answer": null}
    ],
    "version": 1
  }
}
```

## Zasady

- Pytanie ze sprawdzeniem zadaje się tylko wtedy, gdy punkt nie jest w porządku.
- Liczy się dzień sklepu. Przegląd pozostaje otwarty do godziny 4 następnego dnia.
- Zakończonego przeglądu nie można już zmienić.
- Powód niezrobionego zadania zapisuje się też w notatce zadania, aby nie pytać o niego dwa razy.
- Nieudane sprawdzenie powoduje zadanie pytania, ale nie blokuje przeglądu.

## Gotowe, gdy

- [ ] Wieczór, w którym wszystko jest w porządku, nie zadaje żadnego pytania.
- [ ] Po wyjściu i powrocie przegląd rusza od następnego pytania.
- [ ] Zmiana pytania nie zmienia dawnych przeglądów.
