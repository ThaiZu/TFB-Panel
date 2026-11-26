# Tożsamość i warstwy interfejsu

**Standard potwierdzony.** Panel jest aplikacją operacyjną dla sklepów i franczyzobiorców. Rozbudowane listy, ceny, magazyn, obsługa zamówień, faktury i statystyki zajmują większość obszaru roboczego. Ciepłe beżowe tło oddziela powierzchnie, białe karty porządkują informacje, a bordo akcentuje akcje, bieżącą nawigację i aktywne wybory. Gotham obsługuje tekst roboczy, Vank nadaje charakter dużym tytułom w zakresie dostępnych glifów. Układ ma osobną powłokę nawigacyjną oraz wariant szeroki dla stron operacyjnych. [Tokeny](../../public/assets/css/franchise-ui/tokens.css) · [UI](../../public/assets/css/franchise-ui/ui.css) · [Operations](../../views/layouts/operations.twig)

| Warstwa | Rola | Źródło |
| --- | --- | --- |
| Powłoka | Jeden sidebar i navbar, dostęp do wyszukiwania, powiadomień i profilu. Bazowy layout wybiera także pasek właściwy trybowi pracy oraz obsługuje wspólne komunikaty. | [base.twig](../../views/layouts/base.twig), [sidebar.twig](../../views/page_components/sidebar.twig), [franchise-ui.js](../../public/assets/js/franchise-ui.js) |
| Fundament Mazer i Bootstrap | Reset, siatka, utility, legacy shell oraz renderowanie i zachowania m.in. modali, toastów i dropdownów. Panel nadpisuje wygląd w zasięgu odpowiedniej powłoki. | [bootstrap.css](../../public/assets/css/bootstrap.css), [app.css](../../public/assets/css/app.css), [custom.css](../../public/assets/css/custom.css), [base.twig](../../views/layouts/base.twig) |
| Franchise UI właściwe Panelowi | Tokeny, powłoka, karty i interakcje podstawowe osadzone w klasach `.fb-shell` i `.fb-ui`. Opt-in treści przez layout lub blok `ui_class`. | [franchise_ui.twig](../../views/layouts/franchise_ui.twig), [tokens.css](../../public/assets/css/franchise-ui/tokens.css), [ui.css](../../public/assets/css/franchise-ui/ui.css) |
| Layouty dziedzinowe | Operations, Analysis, Sales Reports i Clients składają istniejącą bazę z szerszym układem i regułami obszaru. Style dla produkcji, komunikacji i zamówień są ładowane w odpowiednim module. | [layouts](../../views/layouts/), [franchise-ui CSS](../../public/assets/css/franchise-ui/) |
| Widoki i skrypty | Twig buduje HTML na podstawie danych PHP i słowników. Schematy karty, filtrów i tabel współdziałają z modułowym JS lub prostym formularzem HTTP. Nazwy klas i selektory `data-*` mogą być częścią kontraktu widoku. | [Controller.php](../../core/Controller.php), [views](../../views/), [JS](../../public/assets/js/), [słowniki](../../public/resources/lang/page/) |
| Komunikacja i zachowanie sesji | Mechanizmy nawigacji, diagnostyki i sesji znajdują się w powłoce. Obsługa asynchroniczna nie jest wspólnym frameworkiem do tworzenia ekranów. | [base.twig](../../views/layouts/base.twig), [App.php](../../core/App.php), [diagnostyka](../browser-diagnostics.md), [sesja](../panel-session-resume.md) |

## Rzeczywiste warianty

- **Standard potwierdzony.** Na 1920 px wariant zwykły ma obszar z treścią ograniczony do 1460 px razem z paddingiem, a wariant operacyjny korzysta z dostępnej szerokości. Wybór zależy od wzorca ekranu i ilości kolumn. [Układy](LAYOUTS.md)
- **Wzorzec lokalny.** Produkty, cenniki, dostawy, produkcja i sprzedaż mają własne rozwiązania na dużą liczbę danych. Różnią się sposobem szukania, przewijania i zachowania kontekstu. [Wzorce](UI_PATTERNS.md)
- **Historyczne.** Część ekranów nadal używa klasycznej warstwy lub PHP w powłoce Twig. Sam sidebar jest zbyt mało precyzyjną wskazówką, by odtworzyć wnętrze strony. [Controller.php](../../core/Controller.php) · [Audyt](UI_AUDIT.md)
- **Niezweryfikowane.** `THEME_CONFIG_PATH` może wczytać współdzielony plik `panel-theme-config.json` spoza repozytorium. Udokumentowane wartości pochodzą z repozytorium i kontrolowanego renderowania. [core/config.php](../../core/config.php) · [Controller.php](../../core/Controller.php)

Wersja aplikacji dla terminala sprzedażowego jest osobnym produktem. Tryb PWA w Panelu korzysta z własnej nawigacji i trasy wejścia, a szerokość ekranu i tryb aplikacji są niezależnymi warunkami. [public/index.php](../../public/index.php) · [Układy](LAYOUTS.md)
