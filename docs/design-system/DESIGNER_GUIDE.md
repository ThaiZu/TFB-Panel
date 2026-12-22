# Przewodnik projektanta TFB-Panel

TFB-Panel obsługuje codzienną pracę sklepów i franczyzobiorców. Użytkownik przegląda katalogi, kontroluje ceny i zapasy, obsługuje zamówienia oraz sprawdza dane finansowe. Projektuj dla osoby, która wykonuje te zadania wielokrotnie i porównuje wiele pozycji. Punktem odniesienia jest **1920 × 1080 px** z otwartą nawigacją. Sprawdź również 1024 px i szerokość poniżej 768 px. Zachowanie konkretnych modułów może mieć dodatkowe progi.

## Kolor i typografia

| Rola | Wartość |
| --- | --- |
| Główna akcja, aktywna nawigacja i akcent fokusu | `#8d1d2c` |
| Najazd na główną akcję | `#6f1622` |
| Brzoskwiniowy akcent, m.in. stan oczekujący | `#f6e7ce` |
| Tło obszaru roboczego | `#faf7f2` |
| Karty, formularze, sidebar | `#ffffff` |
| Ciche powierzchnie i nagłówki tabel | `#fbf9f5` |
| Tekst i tekst drugorzędny | `#1c1a17` i `#7a736a` |
| Ramka powierzchni i mocniejsza ramka kontrolki | `#e6e0d8` w obu przypadkach |
| Tekst powodzenia i ostrzeżenia | `#3f7a52` i `#7a5207` |
| Informacja i ostrzeżenie we wspólnej palecie | Tło `#fbefe0`, ramka `#e8c9a0` |
| Podświetlenie wiersza pod kursorem | `#fbf9f5` |

Używaj **FB Gotham** do interfejsu. Tekst roboczy ma 13 px, grubość 400 i interlinię 1,6. Są dwie grubości: 400 dla tekstu i 700 dla akcentu (bieżąca pozycja menu, liczba KPI). Tytuł strony ma 26 px i interlinię 1,2, H2 18 px, nagłówek sekcji H4 15 px, wszystkie w grubości 400. Zachowaj polskie znaki oraz różnicę między nagłówkiem strony, nazwą karty i etykietą pola.

Używaj liniowych ikon w tym samym stylu co aktualna nawigacja i akcje. W kodzie często występują Bootstrap Icons oraz starsze ikony Mazer lub Dripicons. Ikona przy opisie może wspierać skanowanie i jest szara, bez kolorowego tła. Kolor ma tylko ikona wyniku lub ostrzeżenia. Samodzielna ikona akcji wymaga dostępnej nazwy, a nieoczywista funkcja także widocznego opisu lub podpowiedzi.

## Rama widoku

- Na desktopie biały sidebar ma **246 px**. Logo, nazwa sklepu i wyszukiwanie stron są stale u góry, konto z wylogowaniem na dole, a przewijają się tylko sekcje w trzech grupach. Menu ma najwyżej dwa poziomy: sąsiednie strony są zakładkami pod nagłówkiem. W górnym pasku głównego obszaru jest przycisk menu, wyszukiwanie danych i powiadomienia zależnie od trybu. Pasek ma co najmniej **64 px** wysokości. Przy szerokości do 1199 px sidebar otwiera się jako nakładka.
- Przy 1920 px po otwarciu sidebara obszar roboczy ma 1674 px przed marginesami. Nagłówek, filtry i tabela zaczynają się przy tej samej lewej krawędzi. Typowy padding treści to **22 px od góry, 24 px po bokach, 40 px od dołu**. Standardowa treść ma maksymalnie **1460 px** razem z paddingiem. Widok szeroki przeznaczony do tabel operacyjnych zajmuje całą dostępną przestrzeń. W narrow do 767 px boczny padding treści wynosi **14 px**.
- Umieść tytuł i najważniejszą akcję na jednym poziomie, o ile szerokość na to pozwala. Wspólny odstęp pod nagłówkiem to **22 px**. Wąski układ powinien zachować kolejność tytułu, akcji, filtrów i danych. Rozbudowane tabele mogą przewijać się w swoim kontenerze.
- Biała karta ma **12 px** promienia, lekką ramkę i zwykle **20 px** paddingu. Karty operacyjne renderowane jako klasyczna karta Bootstrap mogą mieć **24 px**. Użyj karty dla jednej sekcji albo powiązanego zestawu informacji, a nie do obramowania każdego wiersza.

## Kontrolki i filtry

| Element | Rozmiar i zachowanie |
| --- | --- |
| Akcja główna | Bordowy przycisk z białym tekstem, promień 8 px, minimum 36 px, padding 8 × 15 px, etykieta Gotham 13 px / 400. Jedna akcja główna na ekran lub kartę. |
| Akcja pomocnicza | Biała z cienkim obramowaniem, ciemny tekst. Najazd przyciemnia obramowanie. Usunięcie ma tekst w kolorze `#b3261e` i opis skutku w odpowiednim momencie. |
| Akcja kompaktowa | Minimum 30 px, padding 5 × 11 px, tekst 12 px. Na małym ekranie wspólne przyciski mają minimum 40 px, a małe 36 px. Wielkość zależy od stylów strony. |
| Pole lub select | Minimum 36 px, promień 8 px, padding 7 × 10 px, tekst 13 px. Etykieta nad polem 12 px / 400. Wybór daty zachowuje wygląd właściwy typowi kontrolki i językowi. |
| Fokus i niedostępna akcja | Widoczny obrys 2 px w kolorze bordo. Wspólny stan przycisku wyłączonego ma krycie 45%. Pokaż przyczynę przy akcji, gdy bez niej trudno kontynuować. |
| Filtry nad danymi | Jedna zwarta grupa z krótkimi etykietami i odstępem 10 px. Wspólna etykieta filtra ma co najmniej 180 px. Na węższej stronie kontrolki zawijają się. W wynikach pokaż wybrane kryteria, liczbę pozycji i stan po zawężeniu, gdy dany wzorzec je obsługuje. |

Zachowaj rozróżnienie między filtrem zmieniającym zawartość bieżącej tabeli, wyszukiwaniem punktów nawigacji, wyszukiwaniem danych sklepu i zakładką przełączającą zakres ekranu. W formularzu daj użytkownikowi możliwość poprawy pól po błędzie. Odnośnik i przycisk dobieraj według działania. Zakładki, podpowiedzi i modale powinny mieć czytelną kolejność nawigowania klawiaturą i widoczny fokus.

## Tabele, liczby i stany

Nagłówek tabeli ma tło `#fbf9f5`, font 10,5 px / 400, interlinię 1,5 i odstęp między literami 0,06 em. Wspólny padding komórki nagłówka to 10 × 14 px, a wiersza 13 × 14 px. Tekst danych ma 13 px. **Wysokość wiersza wynika z treści.** Lokalne gęste tabele mogą stosować mniejsze odstępy. Zostaw miejsce na najdłuższą nazwę i krótkie, niedzielone etykiety akcji. Przy wielu kolumnach użyj scrolla w obrębie tabeli, a przy przewijaniu długiego arkusza sprawdź, czy referencyjny widok zatrzymuje nagłówek lub pierwszą kolumnę.

- Porównywalne liczby układaj w kolumnach o stałym wyrównaniu. Raport sprzedaży używa cyfr tabelarycznych i wyrównania kwot do prawej. Wiersz ceny obejmuje jednoznaczną jednostkę lub walutę. Marża ma jednostkę procentową. Daty, ceny i ilości pokazuj zgodnie z językiem i znaczeniem danych.
- Wyraźnie oznacz **brutto, netto, VAT, okres i zakres porównania**. Stan bez wyniku lub bez kompletnego kosztu może użyć kreski **—** z objaśnieniem. Zero pozostaje wartością liczbową. Kwota dzienna raportu i miara dla wybranej godziny mają osobne etykiety.
- Wspólny status to słowo, którego kolor oznacza stan: szary neutralny, ochra planowany, zieleń pozytywny, bordo ujemny. Bez pastylek i bez kolorowych pasków na krawędzi karty. Katalog, faktury, zgłoszenia i zespół stosują tę samą zasadę. Kolor trasy dostawy pokazuje mały kwadrat na karcie, bo łączy ją z linią na mapie. Przydzielaj kolor tylko wtedy, gdy jego znaczenie jest czytelne dla użytkownika.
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
