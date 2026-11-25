# Rejestr decyzji i obserwacji

Wpisy z audytu z 25 listopada 2026 opisują dostępne źródła. Propozycje rozwoju mają osobny status.

| Status | Ustalenie i konsekwencja | Dowód |
| --- | --- | --- |
| Standard potwierdzony | Panel jest źródłem kanonicznego pliku tokenów Franchise UI. Słowo „kanoniczny” dotyczy tego pliku, a widoki i zasoby są dokumentowane dla konkretnej aplikacji. | [Komentarz i wartości w tokens.css](../../public/assets/css/franchise-ui/tokens.css) |
| Standard potwierdzony | Powłoka i motyw strony są osobnymi warstwami. Layout specjalizujący rozszerza bazę. Sidebar i navbar już są częścią powłoki. | [base.twig](../../views/layouts/base.twig) · [franchise_ui.twig](../../views/layouts/franchise_ui.twig) · [operations.twig](../../views/layouts/operations.twig) |
| Standard potwierdzony | Sposób ładowania assetów współdzielonych uwzględnia wersję wyliczaną z treści. Przy zmianie layoutu trzeba respektować istniejące mechanizmy cache i nawigacji. | [Controller.php](../../core/Controller.php) · [PanelNavigationRenderTest.php](../../tests/contract/PanelNavigationRenderTest.php) |
| Wzorzec lokalny | Dzienne statystyki sprzedaży mają trzy zakładki, wyniki dla pełnego dnia oraz osobny odczyt godzin. Brak pełnego kosztu pociąga za sobą pustą wartość wyniku. | [sales.twig](../../views/statistic/sales.twig) · [Dokumentacja implementacji](../design/sales-statistics/IMPLEMENTATION.md) |
| Wzorzec lokalny | Katalog ogranicza zmianę kontekstu przez podgląd produktu na desktopie. Magazyn ma własny ekran masowej pracy z asortymentem i współdzieli okno edycji stanu z katalogiem. | [Katalog](../../views/product/manage.twig) · [Magazyn](../../views/product-stock/index.twig) |
| Historyczne | Koncepcje statystyk sprzedaży w HTML służą za archiwum propozycji. Wdrożony ekran objaśniają działający Twig, JS i dokumentacja implementacji. | [Opis projektów](../design/sales-statistics/README.md) · [Implementacja](../design/sales-statistics/IMPLEMENTATION.md) |
| Niespójność | Globalne bazowe karty, klasyczne komponenty i lokalne tokeny mogą wyglądać inaczej mimo wspólnego sidebara. Ustal warstwę i kontekst, zanim przeniesiesz styl do innego modułu. | [Audyt](UI_AUDIT.md) |
| Rekomendacja | Dopiero po uzgodnieniu zachowania na podobnych ekranach można wydzielić ich wspólny wariant, np. dla konfiguracji filtrów lub klawiaturowych akcji. | [Audyt](UI_AUDIT.md) |
| Niezweryfikowane | W komentarzu tokenów widnieje synchronizacja z Adminem przez `docs/ui/sync-franchise-ui.py`. Tego skryptu nie ma w wersji Panelu użytej do audytu. Brakuje podstaw, by uznać go za dostępny w tym repozytorium. | [Komentarz w tokens.css](../../public/assets/css/franchise-ui/tokens.css) |
