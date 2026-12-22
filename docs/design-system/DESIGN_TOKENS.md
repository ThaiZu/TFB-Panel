# Design tokens TFB-Panel

Wartości pochodzą z kodu Panelu. [DESIGN_TOKENS.json](DESIGN_TOKENS.json) przechowuje wartości CSS, zakres, selektor oraz odwołanie do pliku i linii. `sources` mapuje identyfikator pliku na ścieżkę względem katalogu głównego repozytorium. Plik JSON służy do odczytu przez narzędzia. Przeglądarka ładuje oryginalne arkusze.

## Zakres obowiązywania

| Zakres w JSON | Znaczenie | Przykład |
|---|---|---|
| `global` | Potwierdzona deklaracja w globalnym arkuszu | `--fb-primary`, `--fb-rail`, deklaracje fontów |
| `shared` | Potwierdzony styl współdzielony w zakresie danego selektora lub layoutu | Przyciski `.fb-ui .btn`, karty `.fb-operations .card` |
| `local` | Wariant działającego widoku lub funkcji | Proporcje katalogu, rozmiary wydruku |
| `historical` | Starsza powłoka lub wartości bazowe używanych bibliotek | Bootstrap, Nunito, konfigurowalne tło layoutu bazowego |
| `inconsistent` | Lokalna deklaracja odstająca od wspólnego stylu | Zieleń tygodniowego planu, osobny odcień bordo katalogu |

`base.twig` ładuje Bootstrap, `app.css`, `custom.css` i biblioteki pomocnicze. Blok `head` pojawia się przed `tokens.css` oraz `ui.css`. Blok `page_styles` pojawia się po nich. `fb-shell` aktywuje powłokę w layoucie bazowym, a `fb-ui` aktywuje stylowanie treści w odpowiednich layoutach potomnych. Arkusze modułów mogą nadpisać geometrię i style elementów. [Kolejność ładowania](../../views/layouts/base.twig#L11-L24) · [Bloki i klasy powłoki](../../views/layouts/base.twig#L330-L338) · [Layout Franchise UI](../../views/layouts/franchise_ui.twig) · [Layout Operations](../../views/layouts/operations.twig)

Historyczne tło `body` w layoucie bazowym pochodzi z `theme.background_color`. Kontroler czyta `panel-theme-config.json` z katalogu wskazanego przez `THEME_CONFIG_PATH` i ustawia domyślne `#ffffff`. Dla `body.fb-ui` reguła z `ui.css` ustawia `--fb-bg`. Zawartość konfiguracji używanej przez poszczególne wdrożenia jest nieweryfikowalna na podstawie repozytorium. [Kontroler](../../core/Controller.php#L91-L101) · [Tło bazowe](../../views/layouts/base.twig#L26-L33) · [Reguła Franchise UI](../../public/assets/css/franchise-ui/ui.css#L51-L54)

## Paleta wspólna

| Zmienna | Wartość | Rola widoczna w kodzie |
|---|---|---|
| `--fb-primary` | `#8d1d2c` | Bordowa akcja główna, link, fokus i zaznaczenie |
| `--fb-primary-hover` | `#6f1622` | Ciemniejsze bordo w hover i focus akcji głównej |
| `--fb-secondary` | `#f6e7ce` | Brzoskwiniowa powierzchnia m.in. dla statusu planowanego lub otwartego |
| `--fb-bg` | `#faf7f2` | Papierowe tło przestrzeni roboczej |
| `--fb-surface` | `#fff` | Białe karty, pola, powierzchnia nawigacji |
| `--fb-soft` | `#fbf9f5` | Jasna powierzchnia filtrów, nagłówków tabel, pustych stanów |
| `--fb-text` | `#1c1a17` | Tekst podstawowy |
| `--fb-muted` | `#6b645c` | Tekst pomocniczy, etykiety, neutralne statusy |
| `--fb-border` | `#e6e0d8` | Granice powierzchni i separatory |
| `--fb-control-border` | `#e6e0d8` | Obramowanie kontrolek |
| `--fb-success` | `#3f7a52` | Pozytywny status i komunikat |
| `--fb-warning` | `#7a5207` | Tekst komunikatu ostrzegawczego i części statusów |
| `--fb-danger` | `#b3261e` | Błąd i akcja usuwająca |
| `--fb-text-2` | `#5c5852` | Pozycje menu, tekst niewybranych filtrów |
| `--fb-primary-soft` / `--fb-primary-tint` | `rgba(141,29,44,.05)` / `.08` | Tło wybranego filtra / bieżącej pozycji menu |
| `--fb-row-border` | `rgba(34,34,34,.06)` | Linia między wierszami tabeli |
| `--fb-radius-control` | `8px` | Promień przycisków i pól |
| `--fb-shadow-float` | `0 6px 18px rgba(28,26,23,.12)` | Jedyny cień: menu rozwijane i asystent |

Deklaracje palety znajdują się w `tokens.css`. Role wynikają z jej zastosowania przez linki, przyciski, komunikaty, tabele, filtry i znaczniki. [Zmienne](../../public/assets/css/franchise-ui/tokens.css#L6) · [Zastosowanie](../../public/assets/css/franchise-ui/ui.css#L66-L120)

| Stan | Potwierdzony mechanizm | Źródło |
|---|---|---|
| Akcja główna | Biały tekst na `--fb-primary`. Hover i focus otrzymują `--fb-primary-hover`. | [Przyciski](../../public/assets/css/franchise-ui/ui.css#L77-L84) |
| Akcja drugorzędna | Biała powierzchnia, podstawowy tekst i obramowanie kontrolki. Hover przyciemnia samo obramowanie. | [Przyciski](../../public/assets/css/franchise-ui/ui.css#L80-L84) |
| Fokus klawiatury | Kontur `2px solid var(--fb-primary)`, odsunięcie `2px`. Pola i selecty przy :focus mają bordowe obramowanie, bez cienia. | [Kontrolki](../../public/assets/css/franchise-ui/ui.css#L86-L95) |
| Zaznaczenie | Wybrany filtr `[aria-current=page]` lub `[aria-pressed=true]` ma bordowy tekst i obramowanie na `--fb-primary-soft`. Link bieżący w menu ma `--fb-primary-tint` i akcent Gotham, bez paska. | [Pasek](../../public/assets/css/franchise-ui/ui.css#L118-L120) · [Menu](../../public/assets/css/franchise-ui/ui.css#L9-L10) |
| Disabled | `.fb-ui .btn:disabled` deklaruje krycie `.45` i `cursor:not-allowed`. Starsza klasa Bootstrap `.disabled` ma osobną regułę `.65`. | [UI](../../public/assets/css/franchise-ui/ui.css#L86) · [Bootstrap](../../public/assets/css/bootstrap.css#L7) |
| Alert | Błąd używa `--fb-danger` na `rgba(179,38,30,.07)`. Ostrzeżenie i informacja mają tło `#fbefe0` i obramowanie `#e8c9a0`. Sukces używa `--fb-success` na `rgba(63,122,82,.12)`. | [Alerty](../../public/assets/css/franchise-ui/ui.css#L106-L109) |
| Status | `.fb-badge[data-status]` to kolorowe słowo, bez tła. Identyfikatory liczbowe w selektorach dotyczą kontraktu danego komponentu. | [Znaczniki](../../public/assets/css/franchise-ui/ui.css#L110-L117) |
| Walidacja | Bundle Bootstrap deklaruje bordowoczerwone obramowanie `#dc3545` dla `.form-control.is-invalid` i `.was-validated .form-control:invalid`. Tygodniowy plan ma własną regułę `[aria-invalid=true]` z `#b4232c` i jasnym tłem `#fff5f5`. | [Bootstrap](../../public/assets/css/bootstrap.css#L7) · [Tygodniowy plan](../../public/assets/css/production-weekly-template.css#L3) |

## Typografia i ikony

- `--fb-font` rozwija się do `'FB Gotham', system-ui, sans-serif`. Są dwie grubości: tekst (300–600, plik `Gotham_Medium.otf`) i akcent (700–900, plik `Gotham_Regular.otf`). Każda deklaracja używa `font-display:swap`. [Fonty](../../public/assets/css/franchise-ui/tokens.css#L4-L6)
- `--fb-display` ma tę samą wartość co `--fb-font`. Dokumenty do druku (`print.css`) używają tego samego fontu. [Deklaracje fontów](../../public/assets/css/franchise-ui/tokens.css#L4-L6)
- Starszy Bootstrap i odrębny `mobile_base.twig` korzystają z Nunito. `base.twig` ładuje Nunito w wagach 300, 400, 600, 700 i 800 przez Google Fonts. [Bootstrap](../../public/assets/css/bootstrap.css#L7) · [Import fontu](../../views/layouts/base.twig#L11-L16) · [Layout mobilny](../../views/layouts/mobile_base.twig#L10-L39)
- Bootstrap Icons występują w nawigacji, przy przyciskach i akcjach, np. `bi-list`, `bi-search`, `bi-receipt`. Layout bazowy ładuje też Dripicons. Logo belki bocznej korzysta ze wspólnych zasobów pod `franchise-images/sidebar-logo.jpg`. [Importy ikon](../../views/layouts/base.twig#L13-L20) · [Użycie w nawigacji](../../views/page_components/navbar.twig#L1-L15) · [Logo](../../views/page_components/sidebar.twig#L5-L10)

| Rola | Deklaracja w `.fb-ui` | Źródło |
|---|---|---|
| Tekst bazowy | Gotham 400, 13 px / 1.6 | [Body](../../public/assets/css/franchise-ui/ui.css#L52) |
| Tytuł strony | Gotham 400, 26 px / 1.2 dla `h1` i `.fb-page-header h3`. Na małym ekranie `h1` ma 23 px. | [Desktop](../../public/assets/css/franchise-ui/ui.css#L59) · [Mały ekran](../../public/assets/css/franchise-ui/ui.css#L168) |
| `h2` | Gotham 400, 18 px / 1.35 | [Nagłówki](../../public/assets/css/franchise-ui/ui.css#L61-L65) |
| `h4` / `h5` | Gotham 400, 15 / 14 px i wspólna interlinia 1.4 | [Nagłówki](../../public/assets/css/franchise-ui/ui.css#L64-L65) |
| Etykieta | Gotham 400, 12 px / 1.5, `--fb-muted`, dolny margines 7 px | [Formularze](../../public/assets/css/franchise-ui/ui.css#L88-L95) |
| Nagłówek grupy nawigacji | Gotham 400, 10 px / 1.4, wersaliki, tracking `.14em`, `--fb-muted` | [Nawigacja](../../public/assets/css/franchise-ui/ui.css#L209) |
| Liczba KPI | 24 px / 1.15, waga 700, cyfry tabelaryczne. Dashboard sprzedaży ma lokalną skalę `clamp(22px,2.1vw,32px)` i progi opisane niżej. | [KPI współdzielone](../../public/assets/css/franchise-ui/ui.css#L121-L124) · [Dashboard sprzedaży](../../public/assets/css/statistic/sales-dashboard.css#L1) |

## Geometria i gęstość

Rozdzielczość 1920 × 1080 jest punktem odniesienia audytu. Arkusze ustawiają szerokości graniczne, minimalne wymiary i paddingi. Wysokość tabeli lub wiersza zależy od zawijania, zawartości i użytych akcji. Wspólny arkusz ustala wartości per komponent.

| Element | Deklaracje wspólne | Źródło |
|---|---|---|
| Sidebar i belka górna | Sidebar 246 px, logo 176 px, pozycje główne min. 34 px, podmenu min. 32 px, wyszukiwarka 36 px. Przycisk menu 38 × 38 px. Górna belka min. 64 px, padding 10 × 24 px i dynamiczna wysokość. | [Sidebar](../../public/assets/css/franchise-ui/tokens.css#L6) · [Nawigacja](../../public/assets/css/franchise-ui/ui.css#L2-L41) · [Belka](../../public/assets/css/franchise-ui/ui.css#L53-L58) · [Wysokość](../../public/assets/css/franchise-ui/ui.css#L206) |
| Treść i nagłówek strony | `max-width:1460px`, padding `22px 24px 40px`, margines 0. Nagłówek gap 16 px i dolny margines 22 px. Operations znosi limit szerokości. | [Treść i tytuł](../../public/assets/css/franchise-ui/ui.css#L58-L60) · [Operations](../../public/assets/css/franchise-ui/operations.css#L2) |
| Karta | Promień 12 px, obramowanie 1 px, odstęp pod kartą 14 px, treść 20 px, nagłówek `14px 20px`. `.fb-operations .card` używa obramowania 1 px, nagłówka `20px 24px` i `.card-body` z paddingiem 24 px. | [Zmienna promienia](../../public/assets/css/franchise-ui/tokens.css#L6) · [Karta](../../public/assets/css/franchise-ui/ui.css#L70-L72) · [Wariant Operations](../../public/assets/css/franchise-ui/operations.css#L5-L8) |
| Przycisk i znacznik | Przycisk Gotham 400, 13 px / 1.4, padding `8px 15px`, min. 36 px i promień 8 px. Mały wariant 12 px, `5px 11px`, min. 30 px. Znacznik ma promień 6 px i `3px 8px`. | [Przyciski](../../public/assets/css/franchise-ui/ui.css#L77-L87) · [Znaczniki](../../public/assets/css/franchise-ui/ui.css#L110) |
| Pole i select | Gotham 400, 13 px / 1.5, obramowanie 1 px, promień 8 px, min. 36 px, padding `7px 10px`, dla selecta 32 px po prawej. Textarea min. 90 px. Checkbox i radio 16 × 16 px. | [Kontrolki](../../public/assets/css/franchise-ui/ui.css#L90-L95) |
| Pasek filtrów | Gap 10 px, dolny margines 18 px, etykieta min. 180 px. Operations zawiera modułowy wariant z tłem `--fb-soft` i paddingiem 16 px. | [Wspólne filtry](../../public/assets/css/franchise-ui/ui.css#L118-L119) · [Filtry Operations](../../public/assets/css/franchise-ui/operations.css#L9-L10) |
| Tabela | Nagłówek 10.5 px / 1.5, wersaliki, padding `10px 14px`. Komórka 13 px z paddingiem `13px 14px`. Obramowany wrapper ma promień 12 px oraz tabelę min. 580 px. | [Tabela](../../public/assets/css/franchise-ui/ui.css#L96-L105) |
| Siatki formularza | Dwie równe kolumny z gap `14px 18px`. Współdzielona siatka edytora stosuje `minmax(0,1.5fr) minmax(280px,1fr)` i gap 14 px. Widok ustawień ma maks. 720 px. | [Siatki](../../public/assets/css/franchise-ui/ui.css#L145-L159) |
| Modal Bootstrap | Promień 12 px, bez cienia, body 20 px i nagłówek/stopka `16px 20px`. Operations podnosi promień do 16 px, body do 24 px i nagłówek/stopkę do `18px 24px`. | [Modal](../../public/assets/css/franchise-ui/ui.css#L134-L137) · [Wariant Operations](../../public/assets/css/franchise-ui/operations.css#L29-L37) |

## Rozdzielczości i warstwy

| Próg | Zachowanie | Źródło |
|---|---|---|
| Od 1200 px | Sidebar desktopowy i widoczny toggle. | [Desktop](../../public/assets/css/franchise-ui/ui.css#L166) |
| Do 1199 px | Sidebar jako nakładka, bez marginesu treści. Maksymalna szerokość szyny `calc(100vw - 48px)`. Kontener treści 24 px, navbar `10px 24px`, edytor jednokolumnowy. | [Nakładka](../../public/assets/css/franchise-ui/ui.css#L167) |
| Do 1023 px | Współdzielony wariant kontaktu przechodzi do jednej kolumny. | [Układ kontaktu](../../public/assets/css/franchise-ui/ui.css#L203-L205) |
| Do 767 px | Treść `20px 14px 40px`, belka `10px 14px`, body karty 16 px, jednokolumnowy formularz, przyciski min. 40 px i małe min. 36 px. Filtry mogą zająć pełny rząd. | [Mobilna treść](../../public/assets/css/franchise-ui/ui.css#L168) · [Mobilna belka](../../public/assets/css/franchise-ui/ui.css#L191-L201) |
| Do 575 px | Operations używa paddingu 16 px dla karty i modalu. Pola wyszukiwania DataTables mogą zająć całą szerokość. | [Operations](../../public/assets/css/franchise-ui/operations.css#L36-L42) |
| Breakpointy gridu Bootstrapa | `sm` 576 px, `md` 768 px, `lg` 992 px, `xl` 1200 px, `xxl` 1400 px. Progi poszczególnych layoutów i widoków pozostają odrębnymi regułami. | [Grid Bootstrapa](../../public/assets/css/bootstrap.css#L7) |

Sidebar ma `z-index:1040`, a jego mobilne tło `1039`. Użyty Bootstrap deklaruje `1000` dla dropdownów, `1020` dla `.sticky-top`, `1040` dla tła modalu, `1050` dla modalu, `1060` dla popovera i `1070` dla tooltipa. Wspólny snackbar ma `1060`, asystent `1500`, a panel wyników wyszukiwania `2010`. Wartości pochodzą z selektorów danego kontekstu. O kolejności renderowania decyduje również kontekst stosu rodzica i tryb wyświetlania natywnego `dialog`. [Sidebar i tło](../../public/assets/css/franchise-ui/ui.css#L2) · [Nakładka](../../public/assets/css/franchise-ui/ui.css#L167) · [Bootstrap](../../public/assets/css/bootstrap.css#L7) · [Snackbar](../../public/assets/css/snackbarStyle.css#L2-L15) · [Asystent](../../public/assets/css/franchise-ui/assistant.css#L1-L5) · [Wyszukiwanie](../../views/page_components/navbar.twig#L32-L39)

## Lokalne wartości do zachowania w kontekście

| Widok lub warstwa | Wartości źródłowe i granice zastosowania | Źródło |
|---|---|---|
| Katalog produktów | Proporcja paneli `2.1fr : 1fr` przy otwartym szczególe od 1200 px, prawa część min. 19 rem, gap 1 rem. Nagłówki i akcje mają lokalne bordo `#86192a`. Status sprzedaży używa lokalnych kolorów, a wybrany wiersz ma jasne `#f5e8eb`. | [Katalog](../../views/product/manage.twig#L12-L36) |
| Stany bieżące | Widok znosi limit 1460 px. Wspólny edytor widoku stanów może renderować sekcję w katalogu lub natywny dialog o maks. 560 px z promieniem 16 px. Osobny snackbar ma `z-index:2000`. | [Stany](../../views/product-stock/index.twig#L1-L10) · [Edytor](../../views/product-stock/editor.twig#L1-L18) |
| Ceny produktów | Lokalny sticky header ma `z-index:2`, kontener przewijany maks. `calc(100vh - 220px)`. Tabela ma zadeklarowane minimum 950 px w widoku, padding komórek 12 px i min. 31 px dla linii wartości. Podkład Operations deklaruje 1050 px dla własnego selektora tabeli cen. | [Przewijanie](../../views/product/price/manage.twig#L100-L113) · [Wymiary strony](../../views/product/price/manage.twig#L204-L230) · [Operations](../../public/assets/css/franchise-ui/operations.css#L60-L61) |
| Plan tygodniowy | Lokalny akcent `#205d4a`. Obszar tabeli do 72 vh, nagłówki i pierwsza kolumna sticky, pierwsza kolumna min. 225 px i 160 px do 700 px. To odmienna paleta w istniejącym module. | [Plan tygodniowy](../../public/assets/css/production-weekly-template.css#L1-L3) |
| Dashboard sprzedaży | Własne progi 1150, 700 i 600 px. Główna siatka `1.8fr : 1fr` z prawym minimum 280 px. Tabele kompaktowe, cyfry tabelaryczne i padding komórek `11px 9px`. | [Style dashboardu](../../public/assets/css/statistic/sales-dashboard.css#L1-L3) |
| Wydruk | Szablon korzysta z `fb-print`. Dokument ma maks. 1050 px, margines `28px auto`, padding 32 px i promień 12 px. Tekst ma 12 px, tytuł 18 px, a nagłówek zamyka bordowa linia 2 px. Strony są numerowane w stopce. Reguły `@media print` pozostają lokalne. | [Layout](../../views/layouts/franchise_print.twig#L7-L12) · [Arkusz wydruku](../../public/assets/css/franchise-ui/print.css) |
| Odrębny layout mobilny | Nunito, tło `#f4f6f9`, lokalny błękit `#435ebe`, belka 56 px, dolna nawigacja 64 px przed uwzględnieniem safe area i zmienna promienia karty 16 px. Dotyczy `mobile_base.twig`. | [Layout mobilny](../../views/layouts/mobile_base.twig#L20-L27) · [Tło i belka](../../views/layouts/mobile_base.twig#L34-L57) · [Akcent i dolna nawigacja](../../views/layouts/mobile_base.twig#L81-L112) |

Zrzut ekranu konkretnego widoku uzupełnia dane o wynik kaskady i zawijaniu. Przy porównaniu odwołuj się równocześnie do właściwego layoutu i stylów widoku. Wspólne zmienne i deklaracje CSS pozostają punktem odniesienia dla projektu.
