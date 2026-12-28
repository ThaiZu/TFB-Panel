# 25 · Poczta i wiadomości automatyczne

Sklep czyta e-maile i odpowiada na nie w Panelu oraz ustawia, co wychodzi samo: przypomnienie o odbiorze, eksport sprzedaży, potwierdzenie otrzymania, karta promocji.

Ekran Panelu: `/panel/mailbox` i `/panel/settings/messages`.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Adres i hasło skrzynki sklepu są już przechowywane (`/admin/shop-mailboxes`). Webshop ma własny serwer wysyłki (`/panel/shops/{shop}/webshop-mail-settings`). Eksport sprzedaży z dnia istnieje jako CSV (`/shops/{id}/reports/sales/daily/csv`). Brakuje odczytu e-maili, szablonów i wysyłek według harmonogramu.

## Tabele

### `shop_mail_message`

Otrzymany lub wysłany e-mail: tylko dane potrzebne do listy. Treść i załączniki zostają na serwerze poczty.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `folder` | VARCHAR(120) | nie |  | Folder |
| `uid_validity` | BIGINT UNSIGNED | nie |  | Wersja folderu na serwerze |
| `uid` | BIGINT UNSIGNED | nie |  | Numer wiadomości |
| `message_id` | VARCHAR(255) | tak |  | Jej identyfikator, aby śledzić rozmowę |
| `direction` | ENUM('in','out') | nie |  | Otrzymany lub wysłany |
| `from_address` | VARCHAR(190) | nie |  | Nadawca |
| `from_name` | VARCHAR(160) | tak |  | Nazwa konta lub osoby |
| `subject` | VARCHAR(255) | nie |  | Temat |
| `received_at` | DATETIME | nie |  | Data |
| `detected_kind` | ENUM('order','offer','invoice','complaint','other') | tak |  | Rozpoznana prośba |
| `is_read` | TINYINT(1) DEFAULT 0 | nie |  | Przeczytany |
| `handled_at` | DATETIME | tak |  | Załatwiony |
| `id_client` | INT UNSIGNED | tak | → client | Rozpoznany klient |
| `id_offer` | INT UNSIGNED | tak | → offer | Oferta utworzona na podstawie tego e-maila |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_mail_template`

Szablon odpowiedzi.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `name` | VARCHAR(120) | nie |  | Nazwa |
| `lang` | CHAR(2) DEFAULT 'fr' | nie |  | Język |
| `subject` | VARCHAR(200) | nie |  | Temat |
| `body` | TEXT | nie |  | Treść, z polami takimi jak `{prenom}` (imię) |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_automation`

Ustawienie automatycznej wysyłki.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_shop` | INT UNSIGNED | nie | PK | Sklep |
| `kind` | ENUM('pickup_reminder','sales_export','auto_reply','promotion_sheet') | nie | PK | Rodzaj wysyłki |
| `is_active` | TINYINT(1) DEFAULT 0 | nie |  | Włączona lub nie |
| `channels` | SET('email','sms') DEFAULT 'email' | nie |  | Kanał |
| `send_at` | TIME | tak |  | Godzina, jeśli jest stała |
| `settings` | JSON | nie |  | Reszta: teksty, adresy, terminy |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_automation_log`

Co wyszło, a co nie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `kind` | VARCHAR(30) | nie |  | Rodzaj wysyłki |
| `channel` | ENUM('email','sms') | nie |  | Kanał |
| `recipient` | VARCHAR(190) | nie |  | Do kogo |
| `subject_ref` | VARCHAR(60) | nie |  | Czego dotyczy: `order:9912`, `day:2026-12-27` |
| `status` | ENUM('sending','sent','failed','unknown') | nie |  | Obecny stan |
| `error_code` | VARCHAR(60) | tak |  | Powód niepowodzenia |
| `dedupe_key` | VARCHAR(190) | nie |  | Zapobiega podwójnej wysyłce |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_automation_log : id_shop
  shops ||--o{ shop_automation : id_shop
  shops ||--o{ shop_mail_template : id_shop
  shops ||--o{ shop_mail_message : id_shop
  client |o--o{ shop_mail_message : id_client
  offer |o--o{ shop_mail_message : id_offer
```

### Migracja SQL

```sql
CREATE TABLE shop_mail_message (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  folder VARCHAR(120) NOT NULL,
  uid_validity BIGINT UNSIGNED NOT NULL,
  uid BIGINT UNSIGNED NOT NULL,
  message_id VARCHAR(255) NULL,
  direction ENUM('in','out') NOT NULL,
  from_address VARCHAR(190) NOT NULL,
  from_name VARCHAR(160) NULL,
  subject VARCHAR(255) NOT NULL,
  received_at DATETIME NOT NULL,
  detected_kind ENUM('order','offer','invoice','complaint','other') NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  handled_at DATETIME NULL,
  id_client INT UNSIGNED NULL,
  id_offer INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mail_uid (id_shop, folder, uid_validity, uid),
  KEY idx_mail_list (id_shop, handled_at, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_mail_template (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mail_template (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_automation (
  id_shop INT UNSIGNED NOT NULL,
  kind ENUM('pickup_reminder','sales_export','auto_reply','promotion_sheet') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  channels SET('email','sms') NOT NULL DEFAULT 'email',
  send_at TIME NULL,
  settings JSON NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_shop,kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_automation_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  kind VARCHAR(30) NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  recipient VARCHAR(190) NOT NULL,
  subject_ref VARCHAR(60) NOT NULL,
  status ENUM('sending','sent','failed','unknown') NOT NULL,
  error_code VARCHAR(60) NULL,
  dedupe_key VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_automation_log (id_shop, dedupe_key),
  KEY idx_automation_log (id_shop, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/mailbox/messages?filter=&cursor=` | Lista e-maili |
| GET | `/mailbox/messages/{id}` | E-mail, jego treść i załączniki |
| GET | `/mailbox/messages/{id}/attachments/{part}` | Załącznik |
| PATCH | `/mailbox/messages/{id}` | Oznacza jako przeczytany lub załatwiony albo łączy z klientem |
| POST | `/mailbox/messages` | Pisze lub odpowiada |
| GET | `/mailbox/templates` | Szablony |
| POST | `/mailbox/templates` | Dodaje szablon |
| PATCH | `/mailbox/templates/{id}` | Zmienia ustawienia |
| DELETE | `/mailbox/templates/{id}` | Usuwa go |
| GET | `/automations` | Automatyczne wysyłki i ich ustawienia |
| PUT | `/automations/{kind}` | Zmienia ustawienia jednej wysyłki |
| POST | `/automations/{kind}/test` | Wysyła ją próbnie do sklepu |
| GET | `/automations/log?kind=` | Co zostało wysłane |

Odpowiedź `GET /automations` (jedna wysyłka):

```json
{
  "data": {
    "items": [
      {
        "kind": "pickup_reminder",
        "is_active": true,
        "channels": ["email", "sms"],
        "send_at": "17:00",
        "settings": {
          "min_hours_before": 24,
          "texts": {
            "fr": "Bonjour {prenom}, votre commande vous attend demain à {heure}."
          }
        },
        "last_run": {"at": "2026-12-27T17:00:00+01:00", "sent": 14, "failed": 1},
        "version": 2
      }
    ]
  }
}
```

Treść `POST /mailbox/messages`:

```json
{
  "request_key": "e0d6a4b0-3c7d-4a4e-8b0a-5b2f8f9a1c33",
  "reply_to_id": 4410,
  "to": ["client@example.com"],
  "subject": "Re: Tort na sobotę",
  "body": "Dzień dobry, zapisane na sobotę na 10:00.",
  "attachments": []
}
```

## Zasady

- Hasło skrzynki jest zaszyfrowane i żaden endpoint go nie zwraca.
- HTML otrzymanego e-maila jest oczyszczany na serwerze. Zdalne obrazy nie ładują się bez zgody.
- Przypomnienie wychodzi dzień przed odbiorem, raz na zamówienie. Nie dla zamówienia anulowanego, już odebranego ani złożonego mniej niż 24 godziny wcześniej.
- Wysyłka bez odpowiedzi serwera dostaje `unknown` i nigdy nie jest automatycznie powtarzana.
- Potwierdzenie otrzymania nie odpowiada na wiadomość automatyczną ani dwa razy w ciągu 24 godzin na ten sam adres.
- Eksport sprzedaży wychodzi tylko na adresy potwierdzone przez sklep.
- SMS-y kosztują: pokaż liczbę wysłanych w miesiącu i przewidź limit.
- Wiadomości automatyczne można wydać przed skrzynką pocztową.

## Gotowe, gdy

- [ ] Zamówienie na sobotę dostaje jedno przypomnienie, w piątek o wybranej godzinie.
- [ ] Zamówienie anulowane w piątek w południe nie dostaje niczego.
- [ ] E-mail ze skryptem wyświetla się bez jego uruchomienia.
- [ ] Sklep A nie może otworzyć e-maila sklepu B.
