# Design system TFB-Panel

Baza opisuje interfejs operacyjny TFB-Panel na podstawie `origin/master` (`9adcc3e`, audyt 25 listopada 2026). Rozdzielczość referencyjna to **1920 × 1080 px**. Wartości i przykłady odnoszą się do Panelu.

## Od czego zacząć

| Zadanie | Lektura |
| --- | --- |
| Projektowanie poza repozytorium | [Przewodnik projektanta](DESIGNER_GUIDE.md) i [materiały wizualne](references/README.md). |
| Projektowanie nowej strony lub przebudowa widoku | [Tożsamość i warstwy](DESIGN_SYSTEM.md), [układy](LAYOUTS.md), [reguły](DESIGN_RULES.md), [widoki referencyjne](REFERENCE_VIEWS.md). |
| Praca nad tabelą, edycją, zamówieniami lub raportem | [Wzorce](UI_PATTERNS.md), [komponenty](COMPONENTS.md), [przykłady](examples/README.md). |
| Dobór stylów lub eksport wartości do narzędzia | [Źródła tokenów](DESIGN_TOKENS.md), [JSON](DESIGN_TOKENS.json). |
| Ocena odstępstwa albo proponowanej zmiany | [Decyzje](DESIGN_DECISIONS.md) i [audyt niespójności](UI_AUDIT.md). |

## Jak czytać ustalenia

- **Standard potwierdzony** — współdzielona reguła Panelu, udokumentowana przez kod i przykłady użycia.
- **Wzorzec lokalny** — reguła mająca sens w przypisanym widoku albo rodzinie widoków.
- **Historyczne** — starszy mechanizm lub dokument zachowany ze względu na kompatybilność albo kontekst.
- **Niespójność** — obserwowalna różnica w podobnych sytuacjach lub odstępstwo od wspólnej reguły.
- **Rekomendacja** — propozycja wymagająca akceptacji.
- **Niezweryfikowane** — materiał lub zachowanie, dla którego brakuje bezpośredniego potwierdzenia.

Wybierz najbliższy funkcjonalnie ekran referencyjny, sprawdź jego layout i rzeczywisty przepływ, a potem dobierz współdzielone komponenty. Przy rozbieżnościach odwiedź źródło przytoczone w dokumentacji i sprawdź zakres selektora, kolejność stylów oraz kontekst danego modułu.

## Materiały powiązane

- [Dzienne statystyki sprzedaży](../design/sales-statistics/README.md) pozostają dokumentacją modułu. [Implementacja](../design/sales-statistics/IMPLEMENTATION.md) opisuje działający ekran, a [warianty](../design/sales-statistics/index.html) są prototypami.
- [Diagnostyka przeglądarkowa](../browser-diagnostics.md), [przywracanie sesji](../panel-session-resume.md), [cenniki centralne](../central-open-material-prices.md) i [diagnostyka dostępności sprzedaży](../product-sale-diagnostics.md) uzupełniają opis zachowania odpowiednich modułów.

Pakiet dla ChatGPT Work obejmuje `DESIGNER_GUIDE.md`, `DESIGN_TOKENS.json` i realne zrzuty z `references/` wraz z opisem danych. Jeśli projekt dotyczy konkretnego przepływu, dołącz odpowiednią część `UI_PATTERNS.md` i opis ekranu z `REFERENCE_VIEWS.md`.
