# Panel: przypomnienia o zaległych zadaniach sklepu

## Zachowanie

Przy każdym otwarciu strony zalogowanego użytkownika sklepu wspólny shell pobiera aktualną listę zaległości. Dodatnia liczba otwiera pełnoekranowy, przewijalny dialog z nazwami, terminami i instrukcją wykonania zadań w Kitchen na tablecie. Przycisk „Potwierdź i kontynuuj” lub Escape zamyka dialog i przywraca pracę. Potwierdzenie nie wykonuje zadań, nie zapisuje wyciszenia i nie zmienia danych sklepu. Następna strona ponownie pobiera listę. Nie ma okresowego otwierania podczas pisania formularza.

Obsłużono desktop, mobilny/PWA shell, starsze widoki PHP, pełne przeładowanie, powrót z cache historii oraz rzeczywiste przejścia PJAX. Początek nawigacji anuluje poprzednie pobieranie; jej zakończenie uruchamia nowe. Spóźniona odpowiedź nie może otworzyć starego komunikatu na nowej stronie. Filtry/zakładki wewnątrz tej samej strony nie są traktowane jako nowa strona.

## Dane i autoryzacja

Nowy GET Panelu `/ajax/shops/task-reminders` korzysta z istniejącego AuthMiddleware. Sklep pochodzi wyłącznie z zalogowanego użytkownika; query/body nie wybierają sklepu. Serwer przekazuje aktualny token z CookieManager do tego samego co POS endpointu API: `/shops/{shop}/task-reminders`. Token nie trafia do JavaScriptu.

API już akceptuje tożsamość użytkownika Panelu w zakresie SHOP; nie wymaga tokena urządzenia ani nazwy aplikacji POS. Zachowuje weryfikację dostępu i zgodności sklepu. Nie zmieniono API ani zasad rozpoznawania tokenów. Walidator Panelu sprawdza sklep, liczbę/listę, terminy, statusy i ważność snapshotu. Wyświetla nazwy przez textContent, bez HTML.

Definicja zaległości pozostaje identyczna jak w POS: niewykonane zadania przypadające na bieżący dzień sklepu z przekroczonym terminem. Ten moduł nie rozszerza jej o historyczne dni, zadania ręczne ani przyszłe terminy. Czas prezentowany jest w strefie sklepu.

Zapytanie ma limit 5 sekund, przeglądarka 6,5 sekundy. Nieudane, obce, nieaktualne i niepoprawne odpowiedzi nie tworzą blokady ani nie pokazują starej listy. Odpowiedź jest private/no-store, brak localStorage/sessionStorage/cache listy; service worker pomija AJAX. Istniejące logowanie, ograniczenia licencji i royalties pozostają aktywne.

## Testy i cykle napraw

Cykl 1: 67 testów kontraktu/renderowania +57 sprawdzeń Chromium PASS. Niezależny przegląd znalazł brak ponownego otwierania po PJAX (pushState nie emituje popstate). Dodano jawne zdarzenia rozpoczęcia/zakończenia nawigacji. Podczas przeglądu przywrócono oryginalną sygnaturę współdzielonego ApiClient::get; limit czasu ma dedykowane taskReminders(), aby zachować kompatybilność dotychczasowych implementacji i testów.

Cykl 2: 67 kontrakt/renderowanie, 9 testów transportu/aktualnego tokena/zachowania GET, 57 przeglądarkowych i 16 niezależnych rzeczywistego PJAX — PASS. Zakres: PL/EN/FR/NL/IT, desktop1366, tablet768, telefon390, fullscreen, zamykanie/Escape, ponowienie po nawigacji, zero zadań, 100 pozycji, XSS, timeout, 401/403/503, wygasły snapshot i wyścig starej odpowiedzi.

Powtórzenie testu wyścigu wykazało niestabilne przygotowanie fixture: licznik odczytywano przed rozpoczęciem pierwszego pobrania. Test czeka teraz na faktyczne przechwycenie pierwszego zapytania, bez zmiany asercji ani kodu aplikacji. Cykl 3: regresja rzeczywistego PJAX 16/16 PASS. Niezależny audyt implementacji: PASS (dodatkowe 7 sprawdzeń PHP).

Regresje Panelu: Team28, persistent session21, drukarka etykiet60 — PASS. Istniejące testy API TaskReminders:38 testów/81 asercji PASS, w tym token Panelu SHOP i odmowa obcego zakresu. Składnia PHP/JS i git diff --check PASS.

Przeglądarkowe testy używają lokalnych fixtures i mockowanych odpowiedzi, rzeczywistego komponentu/JS/CSS oraz bloku PJAX. Nie wykonano logowania produkcyjnego, zmian zadań, migracji ani deploymentu. Pełny odbiór ze sklepem i rzeczywistym tokenem pozostaje na środowisku testowym.

```sh
php tests/contract/TaskReminderTest.php /tmp
php tests/contract/TaskReminderTransportTest.php
TASK_REMINDER_FIXTURE_DIR=/tmp node tests/contract/task-reminder-browser.cjs
node tests/contract/task-reminder-pjax.cjs
```

Testy Node wymagają Playwright i Chromium; `PLAYWRIGHT_MODULE` może wskazywać zewnętrzną instalację modułu. `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH` wskazuje przeglądarkę testu podstawowego, `CHROMIUM_PATH` testu PJAX. Lokalnie użyto izolowanego Playwright1.58.2 i `/usr/bin/chromium`, bez zmiany zależności produkcyjnych ani lockfile.

## Odbiór ręczny

1. Sklep z zaległościami: zaloguj się w Panelu. Sprawdź pełnoekranową listę i zgodność liczby/nazw z POS; widoczna instrukcja Kitchen/tablet.
2. Potwierdź: strona/formularze działają. Przejdź na inną stronę; komunikat wraca. Powtórz na telefonie/PWA i przy powrocie w historii.
3. Wykonaj zadania w Kitchen; przejdź na kolejną stronę Panelu. Zrealizowane zadania znikają; przy braku zaległości dialog się nie otwiera.
4. Sprawdź długą listę i mały ekran: lista przewija się, a potwierdzenie pozostaje dostępne. Escape również zamyka.
5. Sprawdź inny sklep oraz awarię API. Dane nie mieszają się pomiędzy sklepami; błąd przypomnienia nie uniemożliwia pracy.

Brak migracji. Wdrożenie dotyczy wyłącznie Panelu; API musi zawierać istniejący endpoint przypomnień wykorzystywany przez POS. Standardowe odświeżenie autoloadera jest zalecane; jawne require w bootstrap zapewniają dostępność nowych klas również przy starszej classmapie.
