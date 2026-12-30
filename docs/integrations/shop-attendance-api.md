# API: rejestr czasu pracy sklepu

Ten plik jest wiążący dla obu stron. Panel (`services/ShopDashboard/attendance.php`) wywołuje dokładnie te trasy i te pola. Gdy tras nie ma, Panel pokazuje sam grafik; zacznie działać bez zmian w swoim kodzie, gdy trasy odpowiedzą.

## Stan implementacji

Pięć tras zaimplementowano na `master-pending` API. Uruchomienie wymaga dwóch migracji, zastosowanych w tej kolejności: `database/migrations/20261230_shop_attendance.sql`, następnie `database/migrations/20261231_attendance_timezone.sql`. Druga dodaje kolumnę `attendance_timezone`, na której opierają się korekty i podgląd w Panelu. Brak migracji zwraca 503. Dostępność na serwerze należy sprawdzić po wydaniu.

Panel używa strefy sklepu z pola `timezone` dla nowych wpisów. Korekty i podgląd stosują `attendance_timezone` z sesji, również po zmianie konfiguracji sklepu. Przy starszym API obowiązuje strefa z nagłówka okresu. Oblicza rzeczywisty czas, zachowuje sekundy niezmienionych godzin i odrzuca czas nieistniejący przy zmianie zegara. Dla zatwierdzonego dnia zmiana grafiku zgłasza `review_reason=schedule_changed`, a konflikt godzin z synchronizacją ostatniej kasy zgłasza `close_conflict`. Dodatkowy wpis można wprowadzić dla osoby spoza grafiku. Korekta istniejącego wpisu zachowuje lokalną datę wejścia. Stare odbicia bez `attendance_timezone` czyta się w bieżącej strefie sklepu: wyświetlana godzina może się przesunąć, a starszy wpis trafić do innego dnia pracy, więc dawne zestawienia dzienne i tygodniowe mogą się zmienić; długość sesji pozostaje ta sama. Skryptu odtwarzającego historyczne strefy nie uruchamiamy — decyzja właściciela zapisana w raporcie przekazania z 30 grudnia 2026, zastępująca wcześniejsze zalecenie odtwarzania tych stref.

Gdy godzina lokalna występuje dwa razy, Panel pozwala wybrać pierwsze lub drugie wystąpienie osobno dla wejścia i wyjścia. Przykładowo 25 października 2026 w Brukseli od pierwszej 02:50 do drugiej 02:15 upływa 25 minut. Przy korekcie minut Panel zachowuje wystąpienie oryginalnego wpisu. Przy dodawaniu domyślnie podpowiada drugie wystąpienie, a dla malejącej pary powtórzonych godzin pierwsze wejście i drugie wyjście. Wybór trafia tylko do usługi Panelu, która przekazuje do API czas UTC.

## Zasady wspólne

1. Prefiks `/api/v1`. JSON bez opakowania `data`. Nagłówek `Cache-Control: no-store, private`. Błędy według `AttendanceError`: `{"error": "<kod>", "motif": "<kod>"}`.
2. Uwierzytelnienie: zwykły token użytkownika Panelu (konto sklepu). Każda trasa sprawdza dostęp do sklepu tak jak pozostałe trasy sklepu (`requireShopAccess`). Dla `PATCH /attendance/{id}` sklep pochodzi z zapisu w bazie, nigdy z żądania.
3. Panel dopisuje do każdego adresu `shop_id=<id>`. Ten parametr nie zastępuje kontroli dostępu.
4. `404` zawsze ma treść JSON z polem `error`. Pusta odpowiedź `404` oznacza dla Panelu, że trasy jeszcze nie ma.
5. Znaczniki czasu: UTC, `YYYY-MM-DDTHH:MM:SSZ`. Dzień (`date`, `work_date`) to lokalny dzień wejścia w zapisanej strefie sesji `attendance_timezone`, także gdy wyjście wypada po północy.
6. Każdy zapis ma `operation_id` (`^[A-Za-z0-9_-]{32,64}$`). To samo `operation_id` z tą samą treścią zwraca pierwszy wynik i niczego nie zapisuje drugi raz, także gdy dzień jest już zatwierdzony. To samo `operation_id` z inną treścią: `409 operation_conflict`. Powtórkę sprawdzaj przed wersją i przed blokadą dnia.
7. `version` to nieprzezroczysty napis. Zmienia się po każdej zmianie odbicia lub dnia. Nieaktualna wersja: `409 state_changed`.
8. Zapis, historia i zmiana wersji dnia są w jednej transakcji. Dzień jest blokowany na czas zapisu, żeby zatwierdzenie i korekta nie minęły się.
9. Brak migracji: `503`, tak jak w istniejących trasach.

## 1. Odczyt odbić sklepu

`GET /shops/{shopId}/attendance?from=2026-12-14&to=2026-12-20`

`from` i `to` włącznie, najwyżej 31 dni, inaczej `422 invalid_period`. Zakres bez odbić zwraca `200` z pustymi listami i pełną listą `days`.

```json
{
  "shop_id": 3,
  "from": "2026-12-14",
  "to": "2026-12-20",
  "timezone": "Europe/Brussels",
  "permissions": {"correct": true, "validate": true},
  "days": [
    {"date": "2026-12-14", "status": "validated", "version": "d-41", "validated_at": "2026-12-15T08:02:11Z", "validated_by": "Jan Test"},
    {"date": "2026-12-18", "status": "open", "version": "d-57", "validated_at": null, "validated_by": null}
  ],
  "sessions": [
    {
      "id": 901, "employee_id": 12, "employee_name": "Jan Test", "shop_id": 3,
      "work_date": "2026-12-18",
      "clocked_in_at": "2026-12-18T05:17:00Z", "clocked_out_at": "2026-12-18T12:02:00Z",
      "state": "closed", "arrival_status": "retard", "late_minutes": 17, "duration_minutes": 405,
      "entry_method": "pin", "exit_method": "qr",
      "version": "s-3",
      "correction": null
    }
  ],
  "absences": [
    {"id": 7, "employee_id": 15, "employee_name": "Anna Test", "date": "2026-12-18", "noted_at": "2026-12-18T17:40:00Z", "noted_by": "Jan Test"}
  ]
}
```

- `days` zawiera każdy dzień zakresu (w przykładzie skrócone). `status`: `open` albo `validated`.
- `sessions` ma pola istniejącego `AttendanceSession` z tymi samymi znaczeniami oraz `employee_name`, `work_date`, `version`, `correction`. Odbicia tylko z tego sklepu, także osób już nieaktywnych.
- `correction` po poprawce lub dodaniu: `{"reason": "oubli", "corrected_at": "…Z", "corrected_by": "…", "original_clocked_in_at": "…Z", "original_clocked_out_at": null}`. Dla dodanego odbicia obie wartości `original_*` są `null`.
- `entry_method` i `exit_method` mają dodatkową wartość `manager` dla godziny wpisanej w Panelu.
- `permissions` opisuje uprawnienia zalogowanego konta w tym sklepie. Panel ukrywa akcje bez uprawnienia; API i tak sprawdza je przy zapisie (`403 forbidden`).

## 2. Poprawa godzin

`PATCH /attendance/{id}`

```json
{"operation_id": "6f1c…", "version": "s-3", "clocked_in_at": "2026-12-18T05:17:00Z", "clocked_out_at": "2026-12-18T12:02:00Z", "reason": "oubli"}
```

- `reason`: `oubli` (zapomniane), `panne` (awaria), `erreur` (pomyłka).
- Obie godziny są wymagane. Po zapisie `state` to `closed`, a `duration_minutes`, `arrival_status` i `late_minutes` są przeliczone.
- Pierwsze wartości, autor, czas i powód każdej poprawki zostają w historii. Niczego nie nadpisuj bez śladu.
- `200 {"attendance": {…}, "day": {…}}` w kształcie z trasy 1.

## 3. Dodanie zapomnianego odbicia

`POST /shops/{shopId}/attendance`

```json
{"operation_id": "9b2e…", "employee_id": 15, "date": "2026-12-18", "clocked_in_at": "2026-12-18T12:00:00Z", "clocked_out_at": "2026-12-18T17:30:00Z", "reason": "oubli"}
```

- Pracownik musi należeć do sklepu albo mieć w tym sklepie zmianę tego dnia: inaczej `422 employee_not_in_shop`.
- `date` musi być lokalnym dniem wejścia: inaczej `422 invalid_hours`.
- `201 {"attendance": {…}, "day": {…}}`.

## 4. Zapisanie nieobecności

`POST /shops/{shopId}/absences`

```json
{"operation_id": "1d77…", "employee_id": 15, "date": "2026-12-18"}
```

- To tylko informacja, że zaplanowana osoba nie przyszła. Bez typu urlopu, choroby i bez danych medycznych. Grafik się nie zmienia.
- Gdy osoba ma tego dnia odbicie w tym sklepie: `409 attendance_exists`. Odbicie w innym sklepie nie przeszkadza: tutaj osoba nie pracowała. Gdy nieobecność już jest: `409 absence_exists`. Późniejsze prawdziwe odbicie w tym sklepie albo dodanie z trasy 3 usuwa nieobecność i zostawia ślad w historii.
- `201 {"absence": {…}, "day": {…}}`.

## 5. Zatwierdzenie i ponowne otwarcie dnia

`PUT /shops/{shopId}/attendance/days/{date}`

```json
{"operation_id": "c04a…", "version": "d-57", "status": "validated"}
```

- `status`: `validated` albo `open`. `200 {"day": {…}}`.
- Zatwierdzenie dnia przyszłego: `422 invalid_date`.
- Zatwierdzenie jest odrzucane kodem `409 day_incomplete`, gdy istnieje odbicie bez wyjścia (`open` lub `missed_exit`) albo osoba zaplanowana w tym sklepie bez odbicia w tym sklepie i bez nieobecności. Spóźnienie i praca poza grafikiem nie blokują.
- „Zaplanowana” znaczy: ma w grafiku zmianę, która zaczyna się tego dnia, także nocną (koniec wcześniejszy niż początek to następny dzień). Zmianę o równym początku i końcu pomiń. Jeśli dzisiejsza zmiana jeszcze się nie zaczęła, dnia też nie można zatwierdzić.
- Przy kilku zmianach tej samej osoby wystarczy jedno zamknięte odbicie na dzień, jeśli nie ma otwartych odbić i wszystkie zmiany już się rozpoczęły. Panel sygnalizuje możliwy brak godzin. Kierownik może zatwierdzić faktycznie przepracowaną część dnia.
- Zatwierdzony dzień blokuje trasy 2, 3 i 4: `409 day_validated`. Najpierw trzeba go otworzyć.
- Kto i kiedy zatwierdził lub otworzył, zostaje w historii.
- Prawdziwe odbicie pracownika w zatwierdzonym dniu nie może przepaść: zapisz je i otwórz dzień z powrotem (`open`, nowa `version`).

## Kontrola godzin (trasy 2 i 3)

| Przypadek | Odpowiedź |
| --- | --- |
| Wyjście nie później niż wejście, czas ponad 16 godzin, godzina w przyszłości | `422 invalid_hours` |
| Nachodzi na inne odbicie tej osoby, także w innym sklepie | `409 attendance_overlap` |
| Nieznane `reason`, brak pola, zły format | `422 invalid_request` |
| Odbicie nie istnieje albo należy do innego sklepu | `404 attendance_not_found` |

Czas zajęty przy kontroli nachodzenia:

- odbicie zamknięte: od wejścia do wyjścia; wyjście równe następnemu wejściu nie jest nachodzeniem;
- `open` młodsze niż 16 godzin: od wejścia do teraz;
- `missed_exit` albo `open` starsze niż 16 godzin: tylko sama chwila wejścia. Jedno zapomniane wyjście, także w innym sklepie, nie może blokować poprawek z następnych dni;
- poprawiane odbicie nie koliduje samo ze sobą.

## Swagger

Opisz pięć tras w `docs/openapi.json` na TEST i na produkcji. Produkcja odpowiada już na `/attendance/me`, ale jej Swagger nie zawiera tras `/attendance/*`: uzupełnij go.

`GET /shops/{shopId}/schedule` jest już zabezpieczona: raport przekazania z 30 grudnia 2026 podaje, że odczyty grafiku i listy pracowników do zadań zabezpieczono z zachowaniem dostępu kas POS i aplikacji Kitchen. Panel czyta tę trasę z tokenem sesji, więc zmiana go nie dotyczy. Pozostaje uzupełnić jej opis w `docs/openapi.json` na produkcji.

## Testy odbioru

1. Konto sklepu A nie czyta i nie zmienia niczego w sklepie B (pięć tras, także `PATCH` cudzego `id`).
2. Powtórzony zapis z tym samym `operation_id` daje ten sam wynik i jeden zapis w historii; z inną treścią `409 operation_conflict`.
3. Dwie korekty z tą samą `version`: druga dostaje `409 state_changed`.
4. Dzień z brakującym wyjściem lub brakującą osobą: `409 day_incomplete`. Po poprawce i nieobecności: `200`.
5. Zatwierdzony dzień odrzuca trasy 2, 3 i 4, a po otwarciu je przyjmuje.
6. Zmiana nocna 22:00–06:00 należy do dnia wejścia. Zmiana czasu letni/zimowy liczy prawdziwe minuty.
7. Odbicie na kasie w zatwierdzonym dniu zostaje zapisane, a dzień wraca do `open`.
8. Osoba zaplanowana w sklepie A, która odbiła się w sklepie B: w A można zapisać nieobecność i zatwierdzić dzień.
9. `missed_exit` z poniedziałku nie blokuje poprawki wtorku tej samej osoby, także między sklepami.
10. Po poprawce pierwsze godziny, autor i powód są w `correction` i w historii.
11. `/attendance/me`, `/attendance/me/confirm` i `/attendance/pos/*` działają bez zmian.

## Kolejność

Najpierw TEST, potem produkcja po zgodzie Sama. Nie zmieniaj istniejących tras w sposób, który zepsuje kasę lub webshop.
