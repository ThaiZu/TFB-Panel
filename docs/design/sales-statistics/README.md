# Dzienne podsumowanie sprzedaży — propozycje

Opis działającego układu jest w [dokumentacji implementacji](IMPLEMENTATION.md). Zasady wspólne dla Panelu i zrzut aktualnego dashboardu są w [design systemie](../../design-system/README.md) oraz jego [materiałach wizualnych](../../design-system/references/README.md).

Otwórz `index.html`, a następnie jedną z trzech makiet. Są to projekty do oceny,
nie wdrożone warianty strony. Dane są fikcyjne, wspólne dla wariantów, bez połączeń
z API. Działają filtry produktów, wyszukiwanie, sekcje szczegółów i symulacja
brakujących kosztów. Data i boczna nawigacja są elementami poglądowymi.

1. **Przegląd dnia — rekomendowany domyślny.** Cztery KPI, rozkład godzinowy,
   przejście od sprzedaży do wyniku, kategorie, typy obsługi, produkty i pracownicy.
2. **Centrum operacyjne.** Priorytetem są obciążenie w godzinach i koszt pracy,
   następnie pracownicy; wynik i typy obsługi stanowią panel boczny.
3. **Produkty i wynik.** Sprzedaż i wynik na pierwszym planie, potem struktura
   kosztów, kategorie i wyszukiwalna lista produktów. Operacyjne detale rozwijane.

## Dane potwierdzone w obecnym panelu

Źródła: `services/SalesStatisticsService.php`, `repositories/SalesStatisticsRepository.php`,
`models/SalesStatistics*Model.php`, `views/statistic/sales.twig`.

| Sekcja | Obecne dane | Zastosowanie w projekcie |
|---|---|---|
| Porównanie dnia | transakcje, sprzedaż, liczba produktów, średni paragon i produkty/paragon; tydzień wcześniej | KPI oraz zmiany procentowe liczone z tych samych miar |
| Podsumowanie dnia | income, tax, employee_cost, material_cost, shop_cost, profit, profit_margin | osobne etykiety brutto, VAT, netto i wynik po kosztach |
| Wiarygodność kosztów | cost_complete, cost_details, partial_economics | brak pełnego kosztu oznacza brak pełnego wyniku; nie zero |
| Produkt / porcja | grupa, kategoria, produkt, sprzedane porcje, ekwiwalent całości, sprzedaż, koszt brutto | ranking, filtry i kontrola asortymentu |
| Godziny | transakcje, typy obsługi, przychód, koszt materiału, koszt i liczba pracowników, produktywność, marża | wykres i tabela godzinowa |
| Pracownik | wartość sprzedaży, transakcje, średni paragon, pierwsza i ostatnia sprzedaż | zestawienie sprzedaży, bez utożsamiania godzin sprzedaży z czasem pracy |
| Typ obsługi | eat_in, take_away, delivery — liczby transakcji | udział typów obsługi; to nie jest podział kanałów POS/WebShop |

Wartości przykładowe: sprzedaż przed korektami 2 510,00 €, korekty −29,40 €,
odwrócenia +5,80 €, sprzedaż po korektach 2 486,40 €, VAT 186,40 €, netto 2 300,00 €.
Koszty: materiały 610,00 €, pracownicy 382,00 €, sklep 182,00 €, wynik 1 126,00 €.
Nie jest to zysk księgowy. Warianty nie mieszają kosztu brutto produktu z wynikiem
netto dnia. Produktowe tabele pokazują fragment katalogu. Godziny, kategorie i
pracownicy mają bazę 2 510,00 € przed osobnymi korektami. Nie wolno przedstawiać
tej różnicy jako brakujących transakcji. Szczegóły wpływu korekt na koszty wymagają
weryfikacji semantyki API przed wdrożeniem nowego widoku.

## Dodatkowe informacje warte wykorzystania

| Priorytet | Dane i dowód dostępności | Co pokazać / czego brakuje |
|---|---|---|
| 1 | `SalesStatisticsDailySummaryModel` już zachowuje sales_before_corrections, corrections_created, corrections_cancelled_reversals, corrections_net_effect, liczniki i podział zwrotów wg płatności | osobna karta „Korekty i zwroty”, sprzedaż przed/po korektach; bez nowego pobierania |
| 1 | cost_details oraz partial_economics są już w odpowiedzi dziennej | stały wskaźnik kompletności i lista pozycji wymagających kosztów; nie publikować częściowego wyniku jako pełnego |
| 1 | `/shops/{id}/statistics/sales/kpis` (API: `v1/Routes/Sales/salesRoutes.php`, `StatisticsController::getSalesKpis`) przyjmuje date albo date_from/date_to; service zwraca b2b_total_sales, b2b_transactions_count, b2b_unique_clients_count, webshop_pickup_sales/count, webshop_delivery_sales/count | podział B2B i WebShop może znacząco zmienić obraz dnia; dodać repozytorium/model w Panelu i zweryfikować brak podwójnego liczenia przy zapłacie/odbiorze. Zbiory B2B i WebShop mogą się nakładać — nie rysować wspólnego koła „100%” |
| 2 | godziny sprzedaży i dzienne porównanie już istnieją, ale brak porównania z ubiegłym tygodniem uciętego do tej samej godziny | dla trwającego dnia „do teraz vs do tej samej godziny tydzień temu”; wymaga wsparcia API i czasu sklepu, a nie porównania do pełnego dnia |
| 2 | `core/Routes/Sale/SalesAnomalyRoutes.php` i istniejące `/sales-anomalies`; backend `/panel/sales-anomalies` | liczba i wartość otwartych anomalii z odnośnikiem do szczegółów; dodatkowy ograniczony odczyt, bez automatycznego uruchamiania detekcji |
| 2 | API ma `/shops/{id}/owner/daily-shifts?date=...` i endpointy zmian dziennych | osobno sprzedaż i rzeczywiste rozliczenie kasy / płatności; najpierw sprawdzić uprawnienia Panelu i definicje wpłat, odroczeń oraz zwrotów. To nie jest gotowy endpoint dziennego dashboardu Panelu |
| 3 | projekt ma moduł produkcji i strat, ale ten panel nie pobiera ich podsumowania | docelowo koszt strat i relacja produkcja–sprzedaż; potrzebna uzgodniona agregacja zdarzeń, jednostek i dat, nie odejmowanie ilości bezpośrednio od przychodu |

Nie dodawano fikcyjnych celów sprzedażowych, prognoz ani wskaźników konwersji.
Aktualny zakres prac to routing i trzy makiety; dodatkowe źródła wymagają decyzji
przed implementacją nowego dashboardu. Bez nowych zapytań na działającej stronie.

## Routing po migracji

- GET `/statistics/sales?date=YYYY-MM-DD` — dotychczasowy widok i dane.
- GET `/ajax/statistics/sales/{date}/products?grouping=portion`
- GET `/ajax/statistics/sales/{date}/comparison`
- GET `/ajax/statistics/sales/{date}/employees`
- GET `/ajax/statistics/sales/{date}/hourly`
- GET `/ajax/statistics/sales/{date}/summary`

Stara strona `/Statistic/sales` przekierowuje z zachowaniem query string.
Stare JSON URL pozostają aliasami nowych, walidowanych handlerów. Autoryzacja
pozostaje we wspólnym middleware; sklep nadal pochodzi z zalogowanego użytkownika.
Wszystkie operacje pozostają tylko do odczytu. Nie zmieniano semantyki finansowej,
źródeł API, liczby pobieranych sekcji ani ostrzeżeń kosztowych.
