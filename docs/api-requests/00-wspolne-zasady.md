# Wspólne zasady

Te zasady obowiązują dla wszystkich 26 kart. Karty ich nie powtarzają; jeśli karta mówi coś innego, liczy się karta.

## Skąd pochodzą te karty

Endpointy podane jako istniejące pochodzą z dokumentacji serwera testowego (`https://test.tfbuddy.com/docs/openapi.json`), odczytanej 28 grudnia 2026. Niczego nie sprawdzono na prawdziwym koncie sklepu.

Schemat bazy TF Buddy nie jest stąd widoczny. Tabele są więc propozycjami. Zanim napiszesz migrację:

1. Sprawdź, czy istniejąca tabela już przechowuje te dane. Jeśli tak, użyj jej i dostosuj kartę.
2. Zastąp założone nazwy (`shops`, `franchisee_employee`, `client`, `task_review`, `consultant_visit`…) prawdziwymi.
3. Przed dodaniem klucza obcego użyj dokładnie tego typu, który ma istniejący klucz, ze znakiem lub bez. SQL w kartach tworzy klucze obce tylko między nowymi tabelami.
4. Trzymaj się systemu migracji z repozytorium, razem z wycofaniem zmian.

W tabelach `→` wskazuje tabelę, do której odnosi się kolumna.

Nazwy ekranów i przycisków Panelu podano po francusku, tak jak je widać na ekranie, z polskim tłumaczeniem w nawiasie.

## Dostęp

Użyj tej samej kontroli co endpointy `/panel/shops/{shop}/webshop-weekday-discounts` i `/panel/shops/{shop}/franchise/campaigns`.

- Token jest tokenem dostępu Panelu z dodatnim `sub`.
- Sklep w adresie to sklep z tokena. W przeciwnym razie odpowiedz 404, tak jak dziś.
- Sam numer wiersza nigdy nie wystarcza: każde zapytanie SQL filtruje także po `id_shop`. Dla tabeli podrzędnej sprawdź to przez tabelę nadrzędną.
- Autor pochodzi z tokena. Autor lub sklep przesłany w treści jest odrzucany.

## Odpowiedzi

- Udane wywołanie zwraca `{"data": …}` z nagłówkiem `Cache-Control: private, no-store`. Istniejące endpointy zachowują swój format.
- Kwoty są tekstem z dwoma miejscami po kropce: `"1210.00"`. Bez liczb zmiennoprzecinkowych.
- Dni zapisuje się jako `RRRR-MM-DD`. Data z godziną zawiera strefę czasową: `2026-12-28T18:42:10+01:00`.
- Dzień to dzień sklepu, w jego strefie czasowej.
- Nieznana wartość to `null`. Zero znaczy zero.
- Lista zwraca 50 wierszy na stronę, najwyżej 200, chyba że karta mówi inaczej.

## Zapis

- Nieznane pole lub błędna wartość daje 422 z nazwą pola w `errors`.
- Zmiana wysyła odczytaną `version`. Jeśli wersja się zmieniła, odpowiedz 409 z aktualną wersją i niczego nie zapisuj. Gdy endpoint zastępuje całą listę, tę samą rolę pełni `revision`.
- Utworzenie wysyła `request_key` w formacie UUID. To samo żądanie wysłane ponownie daje tę samą odpowiedź i nie tworzy dwóch wierszy. Ten sam `request_key` z inną treścią daje 409.
- Trzymaj te klucze w istniejącej tabeli idempotencji, jeśli taka jest. W przeciwnym razie utwórz jedną dla wszystkich kart, ze sklepem, kluczem, skrótem treści i odpowiedzią.
- Wszystko, co należy do siebie, zapisuje się w jednej transakcji.

| Kod | Kiedy |
|---|---|
| 400 | Nie można odczytać treści lub okresu |
| 401 | Brak tokena lub token wygasł |
| 403 | Konto nie ma prawa do tej czynności |
| 404 | Wiersz nie istnieje albo należy do innego sklepu |
| 409 | Wersja się zmieniła albo czynność nie jest już możliwa |
| 422 | Pole zostało odrzucone |

## Baza danych

- MySQL lub MariaDB, InnoDB, `utf8mb4`.
- Puste `id_shop` oznacza całą sieć. Indeks unikalny przepuszcza wiele pustych wartości: sprawdź to także w kodzie.
- Pliki zostają w obecnym magazynie plików. Baza przechowuje numer załącznika.
- Dane osoby usuwa się lub anonimizuje według zasad już obowiązujących w TF Buddy. Jeśli dla danego rodzaju danych ich nie ma, zapytaj o okres przechowywania przed wydaniem.

## Wydanie

Zrób jeden pull request na kartę. W każdym:

- migracja i jej wycofanie;
- testy z karty oraz test z kontem innego sklepu i test nieaktualnej wersji;
- aktualna dokumentacja OpenAPI, ze szczegółami odpowiedzi, a nie samym `object`;
- próba na serwerze testowym przed produkcją.

Potem odpowiedz, podając prawdziwe nazwy tabel, różnice względem karty i datę wydania na serwerze testowym. Wtedy podłączymy Panel.
