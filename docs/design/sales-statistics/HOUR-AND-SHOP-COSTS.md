# Godzinowe szczegóły i źródła kosztów

## Zmiany interfejsu

Słupek godzinowy jest przyciskiem. Kliknięcie, Enter lub Spacja otwierają modal
z danymi już pobranymi dla tej godziny: liczbą transakcji, sprzedażą brutto,
liczbą obsług na wynos/na miejscu/dostaw, kosztem surowców netto, kosztem
pracowników, liczbą pracowników, produktywnością i wynikiem przed kosztem sklepu.
Nie ma nowego żądania API. Wartości null pozostają kreskami; znane koszty są widoczne.

Usunięto globalny komunikat o kompletności kosztów surowców, dodatkową notę przy
produktach oraz sekcję „Korekty i zwroty” / „Corrections et remboursements”.
Nie zmieniono obliczeń sprzedaży po korektach. Diagnostyka na żądanie w szczegółowym
porównaniu kosztów pozostaje dostępna bez stałego komunikatu nad dashboardem.
Przy koszcie sklepu dodano objaśnienie sposobu liczenia i link `/Shop/maintenance`.

## Dlaczego godzinowy koszt materiału może być pusty

Panel zachowuje `material_cost` z odpowiedzi API; nie usuwa poprawnych wartości.
`TFB-Api/app/Services/Sales/StatisticsService.php::getHourlyDistribution` pobiera
koszt przez `TransactionRepository::getEconomicCostSummary`.

W repozytorium `material_cost` jest null, jeśli `cost_unknown` jest prawdziwe dla
choć jednej linii zakresu. `TransactionCostSql::expressions` oznacza brak wiarygodnego
kosztu m.in. dla niepełnego snapshotu, braku kosztu netto, starej sprzedaży produktu
dzielonego/dodatku bez pełnego snapshotu albo braku historycznej wyceny receptury.
Nie można wtedy zastąpić całej kwoty zerem.

Analiza ujawniła dodatkową niespójność API: sprzedaż jest grupowana według
`transaction.insert_timestamp` (`StatisticsRepository::getHourlyDistribution`),
a koszt zakresu jest odczytywany według `transaction.occurred_at_utc`.
Przy różnicy czasu zapisu i faktycznej sprzedaży lub konwencji stref czasowych mogą
być to inne transakcje. Ponadto wywołanie kosztu przekazuje `exclusive=false`,
więc koniec przedziału jest włączony (`<=`); linia dokładnie o pełnej godzinie może
wpłynąć również na poprzedni przedział. To potencjalne problemy zakresów po stronie
API, wymagające osobnej korekty i testów granic/stref. W tej zmianie nie modyfikowano API.

Dla konkretnego sklepu/dnia nie potwierdzano stanu bazy produkcyjnej. Ustalenia
opisują potwierdzone ścieżki kodu i możliwe przyczyny, nie analizę żywych transakcji.

## Skąd bierze się koszt sklepu i gdzie go ustawić

1. Panel: pozycja menu **Koszty sklepu**, URL `/Shop/maintenance`.
   `controllers/Shop.php::maintenance` wyświetla `views/shop/costs.twig`.
2. W widoku należy wybrać miesiąc analizowanej daty, dodać koszty lub skorzystać
   z istniejącego przycisku kopiowania z poprzedniego miesiąca. Strona konfiguracji
   domyślnie otwiera bieżący miesiąc, nie miesiąc daty dashboardu.
3. Panel zapisuje przez `/shops/{id}/costs`; API przechowuje wpisy w
   `shop_cost_connection` (id_shop, id_cost, date, amount, description).
4. `ShopCostRepository::getAVGDailyCost` wylicza
   `SUM(amount) / DAY(LAST_DAY(:date))` dla kosztów tego sklepu w tym miesiącu.
   Jest to średni dzienny udział miesięcznych kosztów, nie koszt wpisany danego dnia.
5. Gdy miesiąc nie ma wpisów, SQL zwraca wiersz z `avg_daily_cost = NULL`.
   `StatisticsService::getShopCostForDay` przyjmuje istniejący wiersz i przekazuje null
   dalej, mimo początkowego `$cost = 0`. `SalesStatisticsDailySummaryModel` zachowuje
   null, a dashboard wyświetla „—”. Poprawna wartość zero nadal jest wyświetlana jako zero.

Nie zmieniano kwot, receptur, wpisów kosztów, danych historycznych ani reguł
księgowania. Weryfikacja interfejsu korzysta z syntetycznych odpowiedzi API.
