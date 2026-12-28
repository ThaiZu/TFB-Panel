# 09 · Automatyczne przypomnienia o płatności

TF Buddy sam przypomina firmom o zaległych fakturach, w terminach wybranych przez sklep, i zachowuje ślad każdej wysyłki.

Ekran Panelu: `Les chiffres › Factures › Impayés` (Liczby › Faktury › Niezapłacone).

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Wysyłka ręczna istnieje: `POST /client/{clientId}/invoices/reminders/soft` i `POST /client/{clientId}/invoices/reminders/hard`. Zaległości też: `GET /shops/{shopId}/unpaid-invoices/clients` i `GET /shops/{shopId}/clients/{clientId}/unpaid-invoices`. Brakuje ustawień, wysyłki według harmonogramu i historii.

## Tabele

### `payment_reminder_setting`

Ustawienia sklepu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `mode` | ENUM('off','prepare','automatic') DEFAULT 'off' | nie |  | Wyłączone, przygotowane i wysyłane przez sklep albo wysyłane automatycznie |
| `soft_after_days` | SMALLINT UNSIGNED DEFAULT 7 | nie |  | Łagodne przypomnienie, w dniach po terminie |
| `hard_after_days` | SMALLINT UNSIGNED DEFAULT 14 | nie |  | Stanowcze przypomnienie |
| `repeat_every_days` | SMALLINT UNSIGNED DEFAULT 7 | nie |  | Potem co ile dni |
| `sms_on_repeat` | TINYINT(1) DEFAULT 0 | nie |  | Dołączać SMS do kolejnych przypomnień |
| `send_at` | TIME DEFAULT '09:00:00' | nie |  | Godzina wysyłki, według czasu sklepu |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `payment_reminder`

Przygotowane lub wysłane przypomnienie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_client` | INT UNSIGNED | nie | → client | Firma |
| `step` | ENUM('soft','hard','repeat') | nie |  | Etap |
| `channel` | ENUM('email','sms') | nie |  | Sposób |
| `status` | ENUM('planned','sending','sent','failed','cancelled') DEFAULT 'planned' | nie |  | Obecny stan |
| `recipient` | VARCHAR(190) | nie |  | Adres lub numer |
| `subject` | VARCHAR(255) | tak |  | Temat |
| `body` | TEXT | nie |  | Wysłana treść |
| `planned_for` | DATETIME | nie |  | Kiedy ma wyjść |
| `sent_at` | DATETIME | tak |  | Kiedy wyszło |
| `error_code` | VARCHAR(60) | tak |  | Powód niepowodzenia |
| `dedupe_key` | VARCHAR(120) | nie |  | Klient, etap, kolejność i kanał: zapobiega duplikatom |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `payment_reminder_invoice`

Faktury wymienione w przypomnieniu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_reminder` | BIGINT UNSIGNED | nie | → `payment_reminder` | Przypomnienie |
| `id_invoice` | INT UNSIGNED | nie | → invoice | Faktura |
| `amount_due` | DECIMAL(12,2) | nie |  | Kwota należna w chwili wysyłki |

### `payment_reminder_pause`

Firma lub faktura, o której nie przypominamy.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_client` | INT UNSIGNED | nie | → client | Firma |
| `id_invoice` | INT UNSIGNED | tak | → invoice | Jedna faktura; puste: wszystkie |
| `reason` | ENUM('agreement','dispute','other') | nie |  | Ustalenia, spór, inne |
| `until_date` | DATE | tak |  | Do kiedy; puste: bez końca |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ payment_reminder_pause : id_shop
  shops ||--o{ payment_reminder : id_shop
  shops ||--o{ payment_reminder_setting : id_shop
  client ||--o{ payment_reminder : id_client
  payment_reminder ||--o{ payment_reminder_invoice : id_reminder
  invoice ||--o{ payment_reminder_invoice : id_invoice
  client ||--o{ payment_reminder_pause : id_client
  invoice |o--o{ payment_reminder_pause : id_invoice
```

### Migracja SQL

```sql
CREATE TABLE payment_reminder_setting (
  id_shop INT UNSIGNED NOT NULL,
  mode ENUM('off','prepare','automatic') NOT NULL DEFAULT 'off',
  soft_after_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  hard_after_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
  repeat_every_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  sms_on_repeat TINYINT(1) NOT NULL DEFAULT 0,
  send_at TIME NOT NULL DEFAULT '09:00:00',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  step ENUM('soft','hard','repeat') NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  status ENUM('planned','sending','sent','failed','cancelled') NOT NULL DEFAULT 'planned',
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NULL,
  body TEXT NOT NULL,
  planned_for DATETIME NOT NULL,
  sent_at DATETIME NULL,
  error_code VARCHAR(60) NULL,
  dedupe_key VARCHAR(120) NOT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reminder (id_shop, dedupe_key),
  KEY idx_reminder_plan (status, planned_for),
  KEY idx_reminder_client (id_shop, id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder_invoice (
  id_reminder BIGINT UNSIGNED NOT NULL,
  id_invoice INT UNSIGNED NOT NULL,
  amount_due DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_reminder,id_invoice),
  CONSTRAINT fk_payment_reminder_invoice_0 FOREIGN KEY (id_reminder) REFERENCES payment_reminder (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_reminder_pause (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  id_invoice INT UNSIGNED NULL,
  reason ENUM('agreement','dispute','other') NOT NULL,
  until_date DATE NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reminder_pause (id_shop, id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/payment-reminders/settings` | Ustawienia |
| PUT | `/payment-reminders/settings` | Zmienia ustawienia |
| GET | `/payment-reminders?status=&client=` | Planowane i wysłane przypomnienia |
| POST | `/payment-reminders/{id}/send` | Wysyła przygotowane przypomnienie |
| POST | `/payment-reminders/{id}/cancel` | Anuluje przypomnienie |
| POST | `/payment-reminders/pauses` | Wstrzymuje firmę lub fakturę |
| DELETE | `/payment-reminders/pauses/{id}` | Wznawia przypomnienia |

Odpowiedź `GET /payment-reminders`:

```json
{
  "data": {
    "items": [
      {
        "id": 31,
        "client": {"id": 204, "company_name": "Biuro Martin"},
        "step": "soft",
        "channel": "email",
        "status": "planned",
        "recipient": "compta@example.com",
        "planned_for": "2026-12-29T09:00:00+01:00",
        "sent_at": null,
        "invoices": [
          {"id": 3310, "due_date": "2026-12-22", "amount_due": "184.20"}
        ]
      }
    ]
  }
}
```

## Zasady

- Zadanie cykliczne codziennie przygotowuje przypomnienia, a potem wysyła te w trybie `automatic`.
- Tuż przed wysyłką odczytaj faktury ponownie. Usuń zapłacone; jeśli żadna nie zostanie, anuluj.
- Przypomnienie bez odpowiedzi serwera wysyłki dostaje `failed`. Nigdy nie wysyła się go ponownie automatycznie, bo mogło już wyjść.
- Przypomnienia dostają tylko firmy. Klient prywatny nie dostaje niczego.
- Ręczna wysyłka przez dawne endpointy też zapisuje się w `payment_reminder`, aby nie przypominać dwa razy.
- Włączenie trybu automatycznego nie nadrabia naraz starych etapów: pierwszego dnia jedno przypomnienie na firmę.

## Gotowe, gdy

- [ ] Faktura zapłacona między przygotowaniem a wysyłką nie dostaje przypomnienia.
- [ ] Zadanie uruchomione dwa razy tego samego dnia wysyła tylko raz.
- [ ] Wstrzymana firma nie dostaje niczego do wybranej daty.
