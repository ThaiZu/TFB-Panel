# 17 · Newsletter

Sklep pisze do klientów, którzy wyrazili zgodę, do wybranej grupy, i widzi, co dała wysyłka.

Ekran Panelu: `Vendre › Offres` (Sprzedaż › Oferty), zakładka Newsletter.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Klienci mają adres e-mail (`/shops/{shopId}/clients`). Dokumentacja nie pokazuje ani zgody klienta na reklamę, ani wysyłki grupowej.

## Tabele

### `client_marketing_consent`

Zgoda klienta, dla każdego kanału kontaktu.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_client` | INT UNSIGNED | nie | → client | Klient |
| `channel` | ENUM('email','sms') | nie |  | Sposób |
| `status` | ENUM('granted','withdrawn') | nie |  | Udzielona lub wycofana |
| `source` | ENUM('webshop','till','form','import') | nie |  | Gdzie jej udzielił |
| `wording_version` | VARCHAR(40) | nie |  | Treść, którą zaakceptował |
| `granted_at` | DATETIME | nie |  | Kiedy |
| `withdrawn_at` | DATETIME | tak |  | Kiedy ją wycofał |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `newsletter_segment`

Grupa klientów opisana regułami.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | tak |  | Sklep; puste: cała sieć |
| `name` | VARCHAR(120) | nie |  | Nazwa |
| `rules` | JSON | nie |  | Reguły: ostatni zakup, koszyk, produkty, język |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `newsletter_campaign`

Wysyłka.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `id_segment` | BIGINT UNSIGNED | nie | → `newsletter_segment` | Grupa |
| `name` | VARCHAR(160) | nie |  | Nazwa dla sklepu |
| `status` | ENUM('draft','scheduled','sending','sent','cancelled') DEFAULT 'draft' | nie |  | Obecny stan |
| `scheduled_at` | DATETIME | tak |  | Kiedy ma wyjść |
| `sent_at` | DATETIME | tak |  | Kiedy wyszło |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `newsletter_content`

Treść, dla każdego języka.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_campaign` | BIGINT UNSIGNED | nie | → `newsletter_campaign` | Wysyłka |
| `lang` | CHAR(2) | nie | PK | fr, nl lub en |
| `subject` | VARCHAR(200) | nie |  | Temat |
| `body` | MEDIUMTEXT | nie |  | Treść |

### `newsletter_delivery`

Jeden wiersz na klienta i wysyłkę.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_campaign` | BIGINT UNSIGNED | nie | → `newsletter_campaign` | Wysyłka |
| `id_client` | INT UNSIGNED | nie | → client | Klient |
| `status` | ENUM('queued','sent','bounced','failed') DEFAULT 'queued' | nie |  | Obecny stan |
| `token_hash` | CHAR(64) | nie | UK | Kod z linku rezygnacji, zahaszowany |
| `sent_at` | DATETIME | tak |  | Wysłano |
| `opened_at` | DATETIME | tak |  | Otwarto |
| `clicked_at` | DATETIME | tak |  | Kliknięto |
| `unsubscribed_at` | DATETIME | tak |  | Rezygnacja z tej wysyłki |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ newsletter_campaign : id_shop
  shops ||--o{ newsletter_segment : id_shop
  shops ||--o{ client_marketing_consent : id_shop
  client ||--o{ client_marketing_consent : id_client
  newsletter_segment ||--o{ newsletter_campaign : id_segment
  newsletter_campaign ||--o{ newsletter_content : id_campaign
  newsletter_campaign ||--o{ newsletter_delivery : id_campaign
  client ||--o{ newsletter_delivery : id_client
```

### Migracja SQL

```sql
CREATE TABLE client_marketing_consent (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  channel ENUM('email','sms') NOT NULL,
  status ENUM('granted','withdrawn') NOT NULL,
  source ENUM('webshop','till','form','import') NOT NULL,
  wording_version VARCHAR(40) NOT NULL,
  granted_at DATETIME NOT NULL,
  withdrawn_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_consent (id_shop, id_client, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_segment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  rules JSON NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_campaign (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  id_segment BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  status ENUM('draft','scheduled','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_at DATETIME NULL,
  sent_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_newsletter_plan (status, scheduled_at),
  KEY idx_newsletter_shop (id_shop, created_at),
  CONSTRAINT fk_newsletter_campaign_2 FOREIGN KEY (id_segment) REFERENCES newsletter_segment (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_content (
  id_campaign BIGINT UNSIGNED NOT NULL,
  lang CHAR(2) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  PRIMARY KEY (id_campaign,lang),
  CONSTRAINT fk_newsletter_content_0 FOREIGN KEY (id_campaign) REFERENCES newsletter_campaign (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_delivery (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_campaign BIGINT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  status ENUM('queued','sent','bounced','failed') NOT NULL DEFAULT 'queued',
  token_hash CHAR(64) NOT NULL,
  sent_at DATETIME NULL,
  opened_at DATETIME NULL,
  clicked_at DATETIME NULL,
  unsubscribed_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_newsletter_client (id_campaign, id_client),
  UNIQUE KEY uq_newsletter_token (token_hash),
  CONSTRAINT fk_newsletter_delivery_1 FOREIGN KEY (id_campaign) REFERENCES newsletter_campaign (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/newsletter/segments` | Grupy z liczbą klientów, do których można napisać |
| POST | `/newsletter/segments` | Tworzy grupę |
| GET | `/newsletter/campaigns` | Wysyłki i ich wyniki |
| POST | `/newsletter/campaigns` | Przygotowuje wysyłkę |
| PATCH | `/newsletter/campaigns/{id}` | Poprawia ją przed wysłaniem |
| POST | `/newsletter/campaigns/{id}/test` | Wysyła ją na adres sklepu |
| POST | `/newsletter/campaigns/{id}/schedule` | Ustawia termin wysyłki |
| POST | `/newsletter/campaigns/{id}/cancel` | Anuluje ją przed wysłaniem |
| PUT | `/clients/{client}/marketing-consent` | Zapisuje zgodę lub jej wycofanie |
| POST | `/api/v1/newsletter/unsubscribe` | Publiczny, pełny adres: wypisuje za pomocą kodu z linku |

Wysyłka na liście:

```json
{
  "id": 6,
  "name": "Ciasto Trzech Króli",
  "status": "sent",
  "segment": {"id": 2, "name": "Klienci z grudnia"},
  "sent_at": "2026-12-27T09:00:00+01:00",
  "results": {"sent": 412, "bounced": 6, "opened": 188, "clicked": 41, "unsubscribed": 2},
  "languages": ["fr", "nl"],
  "version": 5
}
```

## Zasady

- Żadnej wysyłki bez zapisanej zgody. To, że klient jest już znany, nie oznacza zgody.
- Sprawdź zgodę w chwili wysyłki, a nie tylko przy przygotowaniu.
- Każdy e-mail zawiera link rezygnacji, który działa bez logowania.
- Ten sam klient dostaje najwyżej jeden newsletter sklepu na tydzień.
- Sklep widzi sumy. Nie widzi, który klient otworzył wiadomość.
- Wysyłka wymaga najpierw udanego testu.
- Oczyść treść: żadnych skryptów ani formularzy w e-mailu.

## Gotowe, gdy

- [ ] Klient, który się wypisze, nie dostaje już niczego, nawet jeśli wysyłka jest zaplanowana.
- [ ] Awaria w trakcie wysyłki nie powoduje wysłania tego samego e-maila dwa razy.
- [ ] Nie można zaplanować wysyłki do grupy bez klientów, do których można napisać.
