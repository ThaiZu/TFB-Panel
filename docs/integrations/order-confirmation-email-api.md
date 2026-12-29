# API: e-mail z potwierdzeniem zamówienia ze sklepu online

Ten plik jest wiążący dla obu stron. Panel (`services/ShopDashboard/orders.php`, `pcoConfirmation()`) czyta dokładnie to pole i wywołuje dokładnie tę trasę. Dopóki pola nie ma, Panel niczego nie pokazuje; zacznie działać bez zmian w swoim kodzie, gdy pole się pojawi.

## Stan obecny

- TF Buddy wysyła potwierdzenia sam, przez kolejkę `webshop_order_email_outbox` i skrzynkę sklepu z ustawień sklepu online (`GET /panel/shops/{shopId}/webshop-mail-settings`).
- Sklep nie widzi, czy potwierdzenie wyszło, i nie może go wysłać ponownie.

## 1. Pole w liście zamówień

`GET /shops/{shopId}/client-orders`: każde zamówienie z `is_webshop` dostaje pole `confirmation_email`.

```json
{
  "id": 4101,
  "is_webshop": true,
  "confirmation_email": {
    "status": "failed",
    "to": "client@example.be",
    "sent_at": null,
    "attempts": 3,
    "last_error": "recipient_refused",
    "can_resend": true
  }
}
```

| Pole | Wartość |
|---|---|
| `status` | `sent`: serwer pocztowy przyjął e-mail. `pending`: czeka w kolejce lub na kolejną próbę. `failed`: nie będzie już próby. `none`: nic nie wysłano i nic nie czeka. |
| `to` | Adres, na który poszło lub ma pójść potwierdzenie; `null`, gdy klient nie ma adresu. |
| `sent_at` | UTC, `YYYY-MM-DDTHH:MM:SSZ`; ostatnia udana wysyłka, inaczej `null`. |
| `attempts` | Liczba prób ostatniej wysyłki. |
| `last_error` | Tylko przy `failed`: `recipient_refused` (adres klienta odrzucony), `mailbox_refused` (hasło skrzynki odrzucone), `mailbox_off` (skrzynka sklepu nieustawiona lub wyłączona), `server_unreachable` (serwer pocztowy nie odpowiada), inaczej `null`. |
| `can_resend` | `true`, gdy konto może wysłać ponownie: jest adres, a skrzynka sklepu działa. |

- `last_error` to zawsze kod z tej listy, nigdy surowa odpowiedź serwera pocztowego: może ona zawierać dane dostępu.
- Zamówienie spoza sklepu online: `confirmation_email` równe `null` albo brak pola.
- Stan pochodzi z jednego zapytania dla całej listy, nie z osobnego dla każdego zamówienia.
- `sent` oznacza przyjęcie przez serwer pocztowy, nie przeczytanie przez klienta. Panel tak to opisuje.

## 2. Ponowna wysyłka

`POST /panel/shops/{shopId}/franchise/orders/{orderId}/confirmation-email`, treść `[]`.

- Zwykły token konta sklepu i ta sama kontrola dostępu co w pozostałych trasach sklepu. Zamówienie musi należeć do `{shopId}`, inaczej `404` z polem `error`.
- Adres pochodzi z zamówienia w bazie, nigdy z żądania.
- Dodaje jeden wpis do istniejącej kolejki i nie wysyła w trakcie żądania.
- `200 {"confirmation_email": {…}}` w kształcie z punktu 1, zwykle ze stanem `pending`.
- Gdy wpis już czeka, zwraca jego stan i nie dodaje drugiego.
- Najwyżej jedna wysyłka na minutę dla zamówienia: `429 {"error": "too_many_requests", "retry_after": 42}` (sekundy).
- `422 {"error": "no_recipient"}` bez adresu klienta, `422 {"error": "mailbox_off"}` bez skrzynki, `422 {"error": "not_webshop"}` dla innego zamówienia.
- Ponowna wysyłka nie zmienia zamówienia ani jego stanu.

## 3. Do potwierdzenia przez TF Buddy

Co dzieje się z potwierdzeniem, gdy skrzynka sklepu jest wyłączona lub nieustawiona: czeka, wychodzi z innego adresu czy przepada? Odpowiedź dopisz tutaj. Jeśli przepada, stan to `failed` z `mailbox_off`, a nie `none`.

## Testy odbiorcze

1. Nowe zamówienie w sklepie online: `pending`, potem `sent` z godziną.
2. Nieistniejący adres klienta: `failed`, `recipient_refused`.
3. Błędne hasło skrzynki: `failed`, `mailbox_refused`; hasła ani odpowiedzi serwera nie ma w żadnym polu.
4. Skrzynka wyłączona: `failed`, `mailbox_off`, `can_resend` równe `false`.
5. Ponowna wysyłka: jeden wpis w kolejce, jeden e-mail u klienta. Druga w tej samej minucie: `429` z `retry_after`.
6. Zamówienie innego sklepu: `404`, nic nie trafia do kolejki.
7. Zamówienie spoza sklepu online: brak stanu, `POST` zwraca `422`.

Najpierw TEST, potem produkcja po zgodzie Sama.
