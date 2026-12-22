# Wdrożony dashboard sprzedaży

Domyślny widok `/statistics/sales` korzysta z wariantu „Przegląd dnia” i istniejącej
powłoki Panelu. Podział uzgodniony w trakcie implementacji:

1. `?tab=overview` (domyślnie, parametr można pominąć): KPI, wykres godzinowy,
   przejście brutto → VAT → netto → koszty → wynik, ranking kategorii, typy obsługi,
   szczegółowe porównanie finansowe. Kliknięcie słupka otwiera szczegóły godziny.
2. `?tab=products`: pełna tabela produktów/porcji, wyszukiwanie, filtry grupy
   i zależnej kategorii. Ekwiwalenty całości, sprzedaż i koszty brutto, udział kosztu.
3. `?tab=operations`: godziny, koszty i produktywność, sprzedaż pracowników oraz
   oryginalne porównanie paragonów w zakresie czasu zwracanym przez API.

Data, waluta i tłumaczenia pochodzą z Panelu. Formularz zmiany daty zachowuje zakładkę.
Nawigacja ma role tab/tabpanel i obsługę strzałek, Home i End. Przełączanie zakładek
nie pobiera danych ponownie. Wykonywanych jest tych samych pięć zapytań, równolegle.
Odświeżenie pobiera komplet; retry powtarza tylko nieudaną sekcję. Przestarzałe żądania
są anulowane i nie mogą nadpisać nowszej odpowiedzi; timeout wynosi 30 sekund.

## Spójność finansowa i zakres czasu

Główne KPI używają wyłącznie aktualnej i poprzedniej odpowiedzi daily-summary.
Średni paragon to sprzedaż po korektach / transakcje w tym samym zakresie dnia.
API porównania paragonów obecnie ogranicza dane do godziny zwracanej w day_date,
także dla dat historycznych; nie mieszamy tych wartości z pełnym podsumowaniem.
Daty/godziny tego porównania są pokazane osobno w trzeciej zakładce. Nie zmieniono
algorytmów API ani jego sposobu wyznaczania godzin.

Nagłówek wyniku i koszty produktów nie pokazują pełnych wartości, jeżeli nie ma
potwierdzonej kompletności dziennego kosztu materiałów. Odpowiedź produktowa Panelu
nie udostępnia wiarygodności kosztu per wiersz, dlatego ukrywamy wtedy także udziały
kosztu produktu. Szczegóły finansowe zachowują istniejący mechanizm
SalesCostWarnings: wartości częściowe są jawnie oznaczone, a modal pokazuje braki.
Karta ekonomii używa tego samego mechanizmu dla kosztu materiałów: gdy brakuje kosztu
choć jednego produktu, pokazuje znaną kwotę z oznaczeniem „koszt częściowy”.
Wynik pozostaje wtedy ukryty.
Braki nie są zamieniane na zera; wiarygodne zero pozostaje zerem. Nie ma wzrostu
procentowego przy zerowej/nieznanej podstawie ani średniego paragonu przy zerowej
liczbie transakcji. Typy obsługi są liczbą transakcji, nie udziałem kanałów sprzedaży.
Grupy i kategorie mogą się nakładać; KPI nie są sumą rankingu grup.

Nazwy z API są renderowane jako tekst. Puste odpowiedzi i błędy sekcji mają odrębne
stany; pozostałe dane pozostają dostępne. Wykresy są lokalnym HTML/CSS, bez CDN,
nowych bibliotek ani zmian bazy. Nowe etykiety są w PL/EN/FR/NL/IT. Wersja zasobów
jest hashem CSS/JS i odświeża cache po kolejnych zmianach.

Nie podłączano w tym zadaniu nowych źródeł B2B/WebShop, kasy ani strat; ich propozycje
pozostają w README.md. Statyczne makiety nadal są materiałem porównawczym i zawierają
fikcyjne dane; widok aplikacji nie korzysta z żadnych wartości z makiet.

## Weryfikacja lokalna

- `php tests/contract/SalesStatisticsRoutesTest.php`
- `php tests/contract/SalesDashboardRenderTest.php /tmp/dashboard-fixtures`
- `php tests/contract/PartialSalesCostTest.php /tmp/sales-cost.html`
- `php tests/contract/PanelNavigationRenderTest.php`
- `php tests/contract/SalesMarginReportTest.php`
- `node tests/browser/sales-dashboard.cjs /tmp/dashboard-fixtures`
- `node tests/browser/statistic-cost-warnings.cjs /tmp/sales-cost.html`

Render i przeglądarka obejmują pięć języków, desktop/mobile, zakresy KPI, zakładki,
filtry, porcje, zera i braki, diagnostykę, częściową awarię i retry oraz bezpieczne
nazwy produktów/pracowników. Używane są lokalne fixture i atrapy API, bez produkcji.
