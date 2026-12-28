# 23 · Google i media społecznościowe

Ocena i opinie Google sklepu, jego publikacje na Facebooku i Instagramie oraz komentarze, z możliwością odpowiedzi z Panelu.

Ekran Panelu: `/panel/marketing/social`, kody QR i ocena Google w widoku dnia.

Najpierw przeczytaj [wspólne zasady](00-wspolne-zasady.md).

## Co TF Buddy już ma

Nic. Karta sklepu nie ma ani adresu Google, ani konta w mediach społecznościowych. Potrzebny jest też dostęp do API Google Business Profile i API Meta: wniosek trwa i trzeba go złożyć przed rozpoczęciem prac.

## Tabele

### `shop_social_account`

Konto lub wizytówka połączona ze sklepem.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `platform` | ENUM('google','facebook','instagram') | nie |  | Serwis |
| `external_id` | VARCHAR(160) | nie |  | Numer wizytówki lub strony |
| `display_name` | VARCHAR(160) | nie |  | Nazwa konta lub osoby |
| `profile_url` | VARCHAR(400) | tak |  | Adres publiczny |
| `review_url` | VARCHAR(400) | tak |  | Adres „Zostaw opinię” |
| `token_encrypted` | VARBINARY(4096) | tak |  | Dostęp, zaszyfrowany |
| `token_expires_at` | DATETIME | tak |  | Data wygaśnięcia |
| `status` | ENUM('connected','expired','disconnected') DEFAULT 'connected' | nie |  | Stan połączenia |
| `last_synced_at` | DATETIME | tak |  | Ostatni odczyt |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_rating_daily`

Ocena z każdego dnia, aby widzieć jej zmiany.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_account` | BIGINT UNSIGNED | nie | → `shop_social_account` | Wizytówka |
| `rating_date` | DATE | nie | PK | Dzień |
| `rating_avg` | DECIMAL(3,2) | nie |  | Średnia ocena |
| `rating_count` | INT UNSIGNED | nie |  | Liczba opinii |

### `shop_review`

Opinia i odpowiedź na nią.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_account` | BIGINT UNSIGNED | nie | → `shop_social_account` | Wizytówka |
| `external_id` | VARCHAR(160) | nie |  | Jej numer w Google |
| `author_name` | VARCHAR(160) | tak |  | Autor |
| `rating` | TINYINT UNSIGNED | nie |  | Od 1 do 5 |
| `body` | TEXT | tak |  | Treść |
| `published_at` | DATETIME | nie |  | Data |
| `reply_body` | TEXT | tak |  | Odpowiedź |
| `replied_at` | DATETIME | tak |  | Data odpowiedzi |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_social_post`

Przygotowana publikacja.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_shop` | INT UNSIGNED | nie |  | Sklep |
| `body` | TEXT | nie |  | Treść |
| `link_url` | VARCHAR(400) | tak |  | Link |
| `status` | ENUM('draft','to_approve','to_fix','approved','published','failed') DEFAULT 'draft' | nie |  | Obecny etap |
| `review_comment` | VARCHAR(500) | tak |  | Co sieć prosi poprawić |
| `planned_at` | DATETIME | tak |  | Kiedy ma się ukazać |
| `version` | INT UNSIGNED DEFAULT 1 | nie |  | Rośnie przy każdej zmianie |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `created_at` | DATETIME | nie |  | Data utworzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_social_post_media`

Zdjęcia publikacji.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_post` | BIGINT UNSIGNED | nie | → `shop_social_post` | Publikacja |
| `id_media` | INT UNSIGNED | nie | → media_library | Zdjęcie z biblioteki mediów (nazwa tabeli do potwierdzenia) |
| `position` | TINYINT UNSIGNED | nie |  | Kolejność |

### `shop_social_post_target`

Publikacja na jednym koncie.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id_post` | BIGINT UNSIGNED | nie | → `shop_social_post` | Publikacja |
| `id_account` | BIGINT UNSIGNED | nie | → `shop_social_account` | Konto |
| `external_id` | VARCHAR(160) | tak |  | Jej numer po opublikowaniu |
| `published_at` | DATETIME | tak |  | Kiedy |
| `error_code` | VARCHAR(80) | tak |  | Powód niepowodzenia |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### `shop_social_comment`

Otrzymany komentarz.

| Kolumna | Typ | Może być puste | Klucz | Zawartość |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | nie | PK | Numer wiersza |
| `id_account` | BIGINT UNSIGNED | nie | → `shop_social_account` | Konto |
| `external_id` | VARCHAR(160) | nie |  | Jego numer |
| `external_post_id` | VARCHAR(160) | nie |  | Komentowana publikacja |
| `author_name` | VARCHAR(160) | tak |  | Autor |
| `body` | TEXT | tak |  | Treść |
| `published_at` | DATETIME | nie |  | Data |
| `status` | ENUM('to_answer','answered','hidden') DEFAULT 'to_answer' | nie |  | Obecny stan |
| `updated_by` | INT UNSIGNED | tak |  | Konto, które zapisało jako ostatnie, odczytane z tokena |
| `updated_at` | DATETIME | nie |  | Data ostatniej zmiany |

### Powiązania między tabelami

```mermaid
erDiagram
  shops ||--o{ shop_social_post : id_shop
  shops ||--o{ shop_social_account : id_shop
  shop_social_account ||--o{ shop_rating_daily : id_account
  shop_social_account ||--o{ shop_review : id_account
  shop_social_post ||--o{ shop_social_post_media : id_post
  media_library ||--o{ shop_social_post_media : id_media
  shop_social_post ||--o{ shop_social_post_target : id_post
  shop_social_account ||--o{ shop_social_post_target : id_account
  shop_social_account ||--o{ shop_social_comment : id_account
```

### Migracja SQL

```sql
CREATE TABLE shop_social_account (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  platform ENUM('google','facebook','instagram') NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  display_name VARCHAR(160) NOT NULL,
  profile_url VARCHAR(400) NULL,
  review_url VARCHAR(400) NULL,
  token_encrypted VARBINARY(4096) NULL,
  token_expires_at DATETIME NULL,
  status ENUM('connected','expired','disconnected') NOT NULL DEFAULT 'connected',
  last_synced_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_social_account (platform, external_id),
  KEY idx_social_shop (id_shop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_rating_daily (
  id_account BIGINT UNSIGNED NOT NULL,
  rating_date DATE NOT NULL,
  rating_avg DECIMAL(3,2) NOT NULL,
  rating_count INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_account,rating_date),
  CONSTRAINT fk_shop_rating_daily_0 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_review (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  author_name VARCHAR(160) NULL,
  rating TINYINT UNSIGNED NOT NULL,
  body TEXT NULL,
  published_at DATETIME NOT NULL,
  reply_body TEXT NULL,
  replied_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review (id_account, external_id),
  KEY idx_review_date (id_account, published_at),
  CONSTRAINT fk_shop_review_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_shop INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  link_url VARCHAR(400) NULL,
  status ENUM('draft','to_approve','to_fix','approved','published','failed') NOT NULL DEFAULT 'draft',
  review_comment VARCHAR(500) NULL,
  planned_at DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_post_plan (status, planned_at),
  KEY idx_post_shop (id_shop, planned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post_media (
  id_post BIGINT UNSIGNED NOT NULL,
  id_media INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_post,id_media),
  CONSTRAINT fk_shop_social_post_media_0 FOREIGN KEY (id_post) REFERENCES shop_social_post (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_post_target (
  id_post BIGINT UNSIGNED NOT NULL,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NULL,
  published_at DATETIME NULL,
  error_code VARCHAR(80) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_post,id_account),
  CONSTRAINT fk_shop_social_post_target_0 FOREIGN KEY (id_post) REFERENCES shop_social_post (id) ON DELETE CASCADE,
  CONSTRAINT fk_shop_social_post_target_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shop_social_comment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_account BIGINT UNSIGNED NOT NULL,
  external_id VARCHAR(160) NOT NULL,
  external_post_id VARCHAR(160) NOT NULL,
  author_name VARCHAR(160) NULL,
  body TEXT NULL,
  published_at DATETIME NOT NULL,
  status ENUM('to_answer','answered','hidden') NOT NULL DEFAULT 'to_answer',
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_comment (id_account, external_id),
  CONSTRAINT fk_shop_social_comment_1 FOREIGN KEY (id_account) REFERENCES shop_social_account (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API do utworzenia

Wszystkie adresy zaczynają się od `/api/v1/panel/shops/{shop}`.

| Metoda | Adres | Do czego służy |
|---|---|---|
| GET | `/social/accounts` | Połączone konta, bez danych dostępu |
| POST | `/social/accounts/{platform}/connect` | Zaczyna łączenie z Google lub Meta |
| DELETE | `/social/accounts/{id}` | Zrywa połączenie i usuwa dostęp |
| GET | `/social/ratings?from=&to=` | Ocena i jej zmiany |
| GET | `/social/reviews?answered=` | Opinie |
| PUT | `/social/reviews/{id}/reply` | Odpowiada lub zmienia odpowiedź |
| GET | `/social/posts?status=` | Publikacje |
| POST | `/social/posts` | Przygotowuje publikację |
| PATCH | `/social/posts/{id}` | Poprawia wpis |
| POST | `/social/posts/{id}/submit` | Wysyła ją do sieci do akceptacji |
| GET | `/social/comments?status=` | Komentarze |
| POST | `/social/comments/{id}/reply` | Odpowiada |
| PATCH | `/social/comments/{id}` | Ukrywa lub pokazuje |

Odpowiedź `GET /social/ratings`:

```json
{
  "data": {
    "account": {"id": 3, "platform": "google", "profile_url": "https://example.com/fiche", "review_url": "https://example.com/avis"},
    "rating_avg": "4.60",
    "rating_count": 214,
    "change_30_days": {"rating_avg": "0.10", "rating_count": 9},
    "last_synced_at": "2026-12-28T06:00:00+01:00"
  }
}
```

## Zasady

- Dostęp jest zaszyfrowany, API nigdy go nie zwraca i nie ma go w logach.
- Zadanie cykliczne odczytuje ocenę i opinie codziennie, a komentarze co godzinę.
- Odpowiedź oznacza się jako wysłaną dopiero po potwierdzeniu z Google lub Meta.
- Publikacja ukazuje się dopiero po akceptacji sieci.
- Opinia usunięta w Google znika także tutaj.
- Wygasły dostęp ustawia konto na `expired` i informuje o tym sklep.
- Najpierw można wydać samo Google: tego potrzebują briefing, kody QR i premie.

## Gotowe, gdy

- [ ] Wyświetlana ocena jest taka jak na publicznej wizytówce.
- [ ] Odpowiedź napisana w Panelu pojawia się w Google.
- [ ] Zerwanie połączenia usuwa dostęp z bazy.
