# Brakujące API dla nowego pulpitu sklepu

Dzień dobry. Te karty są przeznaczone dla agenta kodującego, który pracuje nad TF Buddy dla Szymona.

W nowym pulpicie Panelu są ekrany, które pokazują jeszcze przykładowe dane albo tylko część liczb, bo TF Buddy nie ma dla nich API. Jest ich 26. Każda karta opisuje, czego potrzebuje ekran, co już istnieje, tabele, SQL, adresy, zasady i co trzeba sprawdzić.

Przeczytaj najpierw [wspólne zasady](00-wspolne-zasady.md), a potem bierz karty po kolei. Tabele są propozycjami do porównania z prawdziwym schematem. Jeśli pasuje istniejąca tabela, użyj jej.

## 26 kart

| Nr | Karta | Praca | Tabele | Endpointy |
|---|---|---|---|---|
| 1 | [Nieobecności i urlopy](01-nieobecnosci.md) | Utworzyć | 2 | 6 |
| 2 | [Rotacje](02-rotacje.md) | Utworzyć | 3 | 4 |
| 3 | [Premie](03-premie.md) | Utworzyć | 3 | 5 |
| 4 | [Szkolenia](04-szkolenia.md) | Utworzyć | 1 | 4 |
| 5 | [VAT kosztów](05-vat-kosztow.md) | Dodać pola | 2 | 6 |
| 6 | [Płynność finansowa](06-plynnosc-finansowa.md) | Utworzyć | 4 | 8 |
| 7 | [Dostawcy i płatności](07-dostawcy-i-platnosci.md) | Utworzyć | 2 | 6 |
| 8 | [Budżet roczny](08-budzet-roczny.md) | Utworzyć | 3 | 4 |
| 9 | [Automatyczne przypomnienia o płatności](09-przypomnienia-o-platnosci.md) | Uzupełnić | 4 | 7 |
| 10 | [Sejf](10-sejf.md) | Utworzyć | 4 | 7 |
| 11 | [Porównanie z siecią](11-porownanie-z-siecia.md) | Uzupełnić | 1 | 4 |
| 12 | [Promocja w każdej pozycji paragonu](12-promocja-na-paragonie.md) | Dodać pole | 1 | 3 |
| 13 | [Odczyt wszystkich promocji](13-odczyt-promocji.md) | Udostępnić sklepowi | brak | 2 |
| 14 | [Uruchomienie zestawu](14-uruchomienie-zestawu.md) | Udostępnić sklepowi | 1 | 4 |
| 15 | [Zasady lojalnościowe i Bingo](15-zasady-lojalnosciowe.md) | Udostępnić sklepowi | brak | 2 |
| 16 | [Profile lojalnościowe](16-profile-lojalnosciowe.md) | Utworzyć | 1 | 3 |
| 17 | [Newsletter](17-newsletter.md) | Utworzyć | 5 | 10 |
| 18 | [Kontrola jakości](18-kontrola-jakosci.md) | Uzupełnić | 2 | 5 |
| 19 | [Plan działań](19-plan-dzialan.md) | Utworzyć | 3 | 7 |
| 20 | [Przegląd wieczorny](20-przeglad-wieczorny.md) | Utworzyć | 4 | 4 |
| 21 | [Notatka dnia i wyzwania tygodnia](21-notatka-dnia-i-wyzwania.md) | Utworzyć | 2 | 4 |
| 22 | [Dziennik strat](22-dziennik-strat.md) | Udostępnić sklepowi | 1 | 1 |
| 23 | [Google i media społecznościowe](23-google-i-media-spolecznosciowe.md) | Utworzyć | 7 | 13 |
| 24 | [Katalog sklepu](24-katalog.md) | Utworzyć | 3 | 8 |
| 25 | [Poczta i wiadomości automatyczne](25-poczta-i-wiadomosci-automatyczne.md) | Utworzyć | 4 | 13 |
| 26 | [Zapytania ofertowe](26-zapytania-ofertowe.md) | Utworzyć | 4 | 9 |

Liczba tabel obejmuje tabele do utworzenia i do uzupełnienia. Liczba endpointów obejmuje też istniejące, które się zmieniają.

## Proponowana kolejność

1. Szybkie, dane w większości już istnieją: [Promocja w każdej pozycji paragonu](12-promocja-na-paragonie.md), [Odczyt wszystkich promocji](13-odczyt-promocji.md), [Zasady lojalnościowe i Bingo](15-zasady-lojalnosciowe.md), [Dziennik strat](22-dziennik-strat.md), [VAT kosztów](05-vat-kosztow.md), [Kontrola jakości](18-kontrola-jakosci.md).
2. Przydatne na co dzień: [Nieobecności i urlopy](01-nieobecnosci.md), [Rotacje](02-rotacje.md), [Notatka dnia i wyzwania tygodnia](21-notatka-dnia-i-wyzwania.md), [Przegląd wieczorny](20-przeglad-wieczorny.md), [Automatyczne przypomnienia o płatności](09-przypomnienia-o-platnosci.md), [Uruchomienie zestawu](14-uruchomienie-zestawu.md), [Plan działań](19-plan-dzialan.md).
3. Zarządzanie i kontrola: [Budżet roczny](08-budzet-roczny.md), [Dostawcy i płatności](07-dostawcy-i-platnosci.md), [Płynność finansowa](06-plynnosc-finansowa.md), [Sejf](10-sejf.md), [Szkolenia](04-szkolenia.md), [Profile lojalnościowe](16-profile-lojalnosciowe.md), [Porównanie z siecią](11-porownanie-z-siecia.md), [Premie](03-premie.md).
4. Dłuższe projekty: [Poczta i wiadomości automatyczne](25-poczta-i-wiadomosci-automatyczne.md), [Google i media społecznościowe](23-google-i-media-spolecznosciowe.md), [Newsletter](17-newsletter.md), [Katalog sklepu](24-katalog.md), [Zapytania ofertowe](26-zapytania-ofertowe.md).

Karta 7 wymaga odpowiedzi przed kodowaniem: zawartość stron „Fournisseurs” (dostawcy) i „Paiements” (płatności) nie jest jeszcze ustalona. Dla karty 23 wniosek o dostęp do Google i Meta można złożyć od razu, bo to trwa.
