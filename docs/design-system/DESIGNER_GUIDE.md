# Przewodnik projektanta TFB-Panel

TFB-Panel obsługuje codzienną pracę sklepów i franczyzobiorców. Użytkownik przegląda katalogi, kontroluje ceny i zapasy, obsługuje zamówienia oraz sprawdza dane finansowe. Projektuj dla osoby, która wykonuje te zadania wielokrotnie i porównuje wiele pozycji. Punktem odniesienia jest **1920 × 1080 px** z otwartą nawigacją. Sprawdź również 1024 px i szerokość poniżej 768 px. Zachowanie konkretnych modułów może mieć dodatkowe progi.

## Kolor i typografia

| Rola | Wartość |
| --- | --- |
| Główna akcja, aktywna nawigacja i akcent fokusu | `#8d1d2c` |
| Najazd na główną akcję | `#6d1622` |
| Brzoskwiniowy akcent, m.in. stan oczekujący | `#f2c9a0` |
| Tło obszaru roboczego | `#eae4dc` |
| Karty, formularze, sidebar | `#ffffff` |
| Ciche powierzchnie i nagłówki tabel | `#f4efe8` |
| Tekst i tekst drugorzędny | `#222222` i `#666666` |
| Ramka powierzchni i mocniejsza ramka kontrolki | `rgba(34,34,34,.10)` i `rgba(34,34,34,.18)` |
| Tekst powodzenia i ostrzeżenia | `#2d7a3e` i `#6b4420` |
| Informacja i ostrzeżenie we wspólnej palecie | Tło `#fbefe0`, ramka `#e8c9a0` |
| Podświetlenie wiersza pod kursorem | `#faf8f5` |

Używaj **FB Gotham** do interfejsu. Tekst roboczy ma 13 px, grubość 400 i interlinię 1,6. Menu używa m.in. grubości 300 i 500, a etykiety formularza 500. Tytuł strony to **FB Vank** 30 px, grubość 400 i interlinia 1,15. H2 w bazie ma 24 px i interlinię 1,2. Vank obsługuje zakres ASCII, a dla pozostałych znaków wchodzi Gotham. Fallbackiem całego systemu jest Arial, potem bezszeryfowy. Wspólny styl nagłówka sekcji H4 to Gotham 16 px i 500. Zachowaj polskie znaki oraz różnicę między nagłówkiem strony, nazwą karty i etykietą pola.

Używaj liniowych ikon w tym samym stylu co aktualna nawigacja i akcje. W kodzie często występują Bootstrap Icons oraz starsze ikony Mazer lub Dripicons. Ikona przy opisie może wspierać skanowanie. Samodzielna ikona akcji wymaga dostępnej nazwy, a nieoczywista funkcja także widocznego opisu lub podpowiedzi.

## Rama widoku

- Na desktopie biały sidebar ma **236 px** i własne przewijanie. Zostaw w nim logo, wyszukiwanie stron oraz hierarchię sekcji. W górnym pasku głównego obszaru jest przycisk menu, wyszukiwanie danych, powiadomienia i profil zależnie od trybu. Pasek ma co najmniej **64 px** wysokości. Przy szerokości do 1199 px sidebar otwiera się jako nakładka.
- Przy 1920 px po otwarciu sidebara obszar roboczy ma 1684 px przed marginesami. Nagłówek, filtry i tabela zaczynają się przy tej samej lewej krawędzi. Typowy padding treści to **26 px od góry, 32 px po bokach, 60 px od dołu**. Standardowa treść ma maksymalnie **1460 px** razem z paddingiem. Widok szeroki przeznaczony do tabel operacyjnych zajmuje całą dostępną przestrzeń. W narrow do 767 px boczny padding treści wynosi **14 px**.
- Umieść tytuł i najważniejszą akcję na jednym poziomie, o ile szerokość na to pozwala. Wspólny odstęp pod nagłówkiem to **22 px**. Wąski układ powinien zachować kolejność tytułu, akcji, filtrów i danych. Rozbudowane tabele mogą przewijać się w swoim kontenerze.
- Biała karta ma **12 px** promienia, lekką ramkę i zwykle **20 px** paddingu. Karty operacyjne renderowane jako klasyczna karta Bootstrap mogą mieć **24 px**. Użyj karty dla jednej sekcji albo powiązanego zestawu informacji, a nie do obramowania każdego wiersza.

## Kontrolki i filtry

| Element | Rozmiar i zachowanie |
| --- | --- |
| Akcja główna | Bordowy przycisk z białym tekstem, pełne zaokrąglenie, minimum 33 px, padding 8 × 15 px, etykieta Gotham 12 px / 500. |
| Akcja pomocnicza | Biała z cienkim obramowaniem, ciemny tekst. Najazd ociepla tło i zmienia tekst na bordo. Odwrócenie lub usunięcie wprowadza wariant obrysowy w bordo i opis skutku w odpowiednim momencie. |
| Akcja kompaktowa | Minimum 28 px, padding 5 × 11 px, tekst 11 px. Na małym ekranie wspólne przyciski mają minimum 40 px, a małe 36 px. Wielkość zależy od stylów strony. |
| Pole lub select | Minimum 36 px, promień 8 px, padding 7 × 10 px, tekst 13 px. Etykieta nad polem 12 px / 500. Wybór daty zachowuje wygląd właściwy typowi kontrolki i językowi. |
| Fokus i niedostępna akcja | Widoczny obrys 2 px w kolorze bordo. Wspólny stan przycisku wyłączonego ma krycie 45%. Pokaż przyczynę przy akcji, gdy bez niej trudno kontynuować. |
| Filtry nad danymi | Jedna zwarta grupa z krótkimi etykietami i odstępem 10 px. Wspólna etykieta filtra ma co najmniej 180 px. Na węższej stronie kontrolki zawijają się. W wynikach pokaż wybrane kryteria, liczbę pozycji i stan po zawężeniu, gdy dany wzorzec je obsługuje. |

Zachowaj rozróżnienie między filtrem zmieniającym zawartość bieżącej tabeli, wyszukiwaniem punktów nawigacji, wyszukiwaniem danych sklepu i zakładką przełączającą zakres ekranu. W formularzu daj użytkownikowi możliwość poprawy pól po błędzie. Odnośnik i przycisk dobieraj według działania. Zakładki, podpowiedzi i modale powinny mieć czytelną kolejność nawigowania klawiaturą i widoczny fokus.

## Tabele, liczby i stany

Nagłówek tabeli ma tło `#f4efe8`, font 11 px / 500, interlinię 1,5 i odstęp między literami 0,06 em. Wspólny padding komórki nagłówka to 12 × 14 px, a wiersza 13 × 14 px. Tekst danych ma 12,5 px. **Wysokość wiersza wynika z treści.** Lokalne gęste tabele mogą stosować mniejsze odstępy. Zostaw miejsce na najdłuższą nazwę i krótkie, niedzielone etykiety akcji. Przy wielu kolumnach użyj scrolla w obrębie tabeli, a przy przewijaniu długiego arkusza sprawdź, czy referencyjny widok zatrzymuje nagłówek lub pierwszą kolumnę.

- Porównywalne liczby układaj w kolumnach o stałym wyrównaniu. Raport sprzedaży używa cyfr tabelarycznych i wyrównania kwot do prawej. Wiersz ceny obejmuje jednoznaczną jednostkę lub walutę. Marża ma jednostkę procentową. Daty, ceny i ilości pokazuj zgodnie z językiem i znaczeniem danych.
- Wyraźnie oznacz **brutto, netto, VAT, okres i zakres porównania**. Stan bez wyniku lub bez kompletnego kosztu może użyć kreski **—** z objaśnieniem. Zero pozostaje wartością liczbową. Kwota dzienna raportu i miara dla wybranej godziny mają osobne etykiety.
- Wspólny status to kompaktowa pastylka z tekstem (11 px, padding 4 × 10 px). Neutralne etykiety leżą na delikatnym beżu, planowane na brzoskwini, stan pozytywny na jasnej zieleni, stan ujemny na jasnym bordowym tle. Miejscowe statusy katalogu i magazynu zachowują własne reguły. Przydzielaj kolor tylko wtedy, gdy jego znaczenie jest czytelne dla użytkownika.
- Ostrzeżenie, błąd i pusty wynik mają różne znaczenia. Umieść błąd przy obszarze, którego dotyczy, i udostępnij ponowienie, jeśli wzorzec je wspiera. Komunikat po zawężeniu powinien ułatwiać powrót do listy. Podczas zapisu blokuj ponowne wysłanie tej samej akcji, zachowując kontekst strony.

## Układy do odtworzenia

| Potrzeba | Układ referencyjny |
| --- | --- |
| Przegląd katalogu produktów i porównanie pozycji | U góry zwiń zbędne działania w grupę. Pod filtrami umieść listę po lewej i podgląd wybranej pozycji po prawej. Katalog przy ≥1200 px używa proporcji **2,1:1**, szczeliny **16 px** i minimum **19 rem** dla podglądu. W węższym oknie podgląd trafia pod listę. Szybkie akcje otwierają formularz w kontekście produktu. |
| Korekta stanu lub ceny | Katalog i magazyn pokazują bieżącą wartość przed edycją i używają małego zestawu pól. Cena i zapas mają różne wymagania walidacji. Gęsty cennik obsługuje przewijanie nagłówka, sortowanie i edycję w kontekście wiersza. Zachowaj informację o wyniku zapisu oraz możliwość powrotu do rekordu. |
| Szczegóły zamówienia | Widoczne streszczenie i status. Grupuj dane klienta, płatnika, realizacji, zapłaty oraz pozycje. Długie adresy i wartości w podsumowaniu wymagają własnych kolumn lub bloków. Dane bieżące i stan utrwalony w zamówieniu mają opis źródła. |
| Wieloetapowy formularz | Korzystaj z jednego ekranu lub okna wtedy, gdy akcja korzysta z aktualnego kontekstu. Dłuższy kreator ma czytelny bieżący krok i akcje nawigacji przy dolnej krawędzi tam, gdzie istnieje ten wzorzec. Potwierdzenie destrukcyjne wskazuje obiekt i efekt. |
| Dashboard operacyjny lub raport | Najpierw zakres i najważniejsze wskaźniki, potem wykresy, tabele i wyjaśnienia. Dzienne statystyki sprzedaży mają widoki przeglądu, produktów i operacji. Godzina na wykresie prowadzi do szczegółów konkretnego przedziału. |

Paski nawigacji, modale, dane oraz lokalne rozwiązania przewijania mogą działać inaczej w różnych modułach. Przy przenoszeniu układu do innego celu zachowaj wspólną hierarchię. Unikaj przejmowania lokalnej palety ze starszych ekranów, zbędnych kart i odznak, skracania najważniejszych nazw oraz domyślnego zagęszczania interfejsu dla terminala sprzedażowego.

## Lista kontrolna przed przekazaniem projektu

1. Pokaż ten sam ekran przy **1920 × 1080** i w węższym widoku. Uwzględnij otwarte menu i długą nazwę.
2. Przygotuj zwykły wynik, pusty wynik po filtrowaniu, brak danych i błąd istotnej operacji.
3. Zaznacz, jakie dane użytkownik widzi podczas edycji i do czego wraca po zapisie lub anulowaniu.
4. Do layoutu przypisz jeden istniejący punkt odniesienia. Nową regułę wyraźnie nazwij propozycją.
5. Do makiety wstaw dane przykładowe. Materiały wizualne z aplikacji są opisane osobno od prototypów i makiet.
