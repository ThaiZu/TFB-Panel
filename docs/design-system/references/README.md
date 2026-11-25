# Materiały wizualne TFB-Panel

Sposób wyboru wzorca i powiązane źródła znajduje się w [katalogu widoków](../REFERENCE_VIEWS.md). Punktem odniesienia dla desktopu jest 1920 × 1080 px przy otwartej nawigacji. Przy porównaniu wąskiego widoku podaj szerokość i stan nawigacji.

## Zrzuty aplikacji z danymi przykładowymi

| Zrzut | Widok i źródło |
| --- | --- |
| [Katalog produktów — 1920 × 1080](products-1920.png) | `/products`, PL, rozwinięty sidebar, podgląd pierwszego produktu oraz dostępność i stan z przykładowych odpowiedzi. |
| [Katalog produktów — 1024 × 900](products-1024.png) | `/products`, PL, ten sam zestaw danych, zamknięta nawigacja i lista przed otwarciem podglądu produktu. |
| [Magazyn produktów — 1920 × 1080](product-stock-1920.png) | `/products/stock`, PL, rozwinięta nawigacja i przykładowe dane ze stanem fizycznym, rezerwacją oraz pozycją bez zinicjalizowanego stanu. |
| [Dzienne podsumowanie sprzedaży — 1920 × 1080](sales-dashboard-1920.png) | `/statistics/sales?date=2026-11-09`, PL, zakładka Przegląd dnia, rozwinięta nawigacja. Chromium wyświetlił powłokę i produkcyjny szablon Twig przez renderer Panelu. Żądania AJAX otrzymały lokalne przykładowe odpowiedzi. Logo współdzielone zastąpił plik `main_logo.jpg` z repozytorium. |

Katalog i magazyn uruchomiono w Chromium przez właściwe kontrolery oraz powłokę Panelu na lokalnym serwerze PHP. Sesja, dane API i logo współdzielone zostały zastąpione lokalnymi odpowiednikami. Materiały sprawdzają renderowanie i pracę kontrolek na próbkach. Produkcyjne połączenia, konfiguracja motywu i zapisy w docelowym API są poza zakresem tej weryfikacji.

W katalogu sprawdzono wyszukiwanie, pusty wynik, otwarcie podglądu i modala ceny. W magazynie sprawdzono otwarcie edytora oraz zamknięcie klawiszem Escape. Test układu sprawdził również tryb bocznej nawigacji przy 1200 i 1199 px oraz padding treści przy 768 i 767 px. Szczegóły pomiarów są w [układach](../LAYOUTS.md).

## Materiał istniejący w projekcie

| Materiał | Pochodzenie |
| --- | --- |
| [Wdrożony dashboard sprzedaży](../../design/sales-statistics/IMPLEMENTATION.md) | Opis rzeczywistego zachowania i sposobu lokalnego odtworzenia testu renderu. |
| [Trzy koncepcje dziennego podsumowania sprzedaży](../../design/sales-statistics/index.html) | Zachowane makiety HTML z fikcyjnymi danymi. Używaj ich, aby prześledzić ewolucję rozwiązania. Do projektu opartego na działającym Panelu pierwszeństwo mają szablony i opis wdrożenia. |

## Odtworzenie widoków na próbkach

- [Test renderowania dashboardu](../../../tests/contract/SalesDashboardRenderTest.php) generuje dokumenty z szablonu aplikacji i słowników w PL, EN, FR, NL i IT. [Test przeglądarkowy](../../../tests/browser/sales-dashboard.cjs) podstawia odpowiedzi API oraz sprawdza widok desktopowy i mobilny, porównanie danych i retry.
- [Render centrum dostaw](../../../tests/contract/DeliveryHubRenderTest.php) i [render zarządzania trasą](../../../tests/contract/DeliveryRouteManagementRenderTest.php) używają produkcyjnego szablonu na przykładowych danych. [Testy centrum dostaw](../../../tests/contract/delivery-hub-ui.cjs) i [testy edytora tras](../../../tests/contract/delivery-route-management-ui.cjs) odtwarzają zachowania przeglądarkowe.

Przy dołączaniu zrzutów zapisz obok nich adres widoku, rozdzielczość, język, użyty stan danych oraz źródło renderowania. Rozróżniaj działającą aplikację, szablon renderowany z lokalną próbką i makietę. Używaj wyłącznie danych przykładowych albo zanonimizowanych.
