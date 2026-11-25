# Reguły projektowania i implementacji

Reguły wynikają z potwierdzonych wzorców Panelu. Niejednoznaczności mają odnośniki do konkretnych implementacji.

1. Otwórz [widok referencyjny](REFERENCE_VIEWS.md) o podobnej funkcji. Skopiuj strukturę powłoki przez właściwy layout, np. `franchise_ui.twig` dla treści w standardowej szerokości, `operations.twig` dla udokumentowanego widoku szerokiego.
2. Stosuj [udokumentowane tokeny](DESIGN_TOKENS.md) w ich faktycznym zakresie. Używaj klas współdzielonych w tej samej hierarchii DOM. Styl modułowy stosuj do jego uzasadnionej struktury, np. harmonogramu albo przewijanego bloku hurtowej edycji.
3. Umieść w nagłówku cel strony i główną akcję. Umieść filtry przy wynikach i akcje kontekstowe przy danych, których dotyczą. Przy wielu akcjach lub widokach użyj istniejącego wzorca menu, grupy lub zakładek. [Komponenty](COMPONENTS.md)
4. Tnij powtarzalny tekst, a kolumny dobieraj według zadań użytkownika. W gęstym widoku zapewnij jednoznaczne jednostki, widoczne statusy i miejsce na długą nazwę. Nie zakładaj jednakowej wysokości każdego wiersza. Wyznacz granicę poziomego przewijania tabeli wewnątrz jej kontenera. [Układy](LAYOUTS.md) · [Wzorce](UI_PATTERNS.md)
5. Sprawdź zakres filtrów, reset, wynik pusty, błąd i ponowną próbę. Gdy wyświetlasz datę, cenę lub ilość, zachowaj znaczenie wartości, precyzję i format odpowiedni dla języka. Zero, brak danych i wartość niedostępna wymagają odrębnego przedstawienia. [Wzorce](UI_PATTERNS.md)
6. Pokaż widoczny fokus i przypisz etykiety kontrolkom oraz dostępną nazwę akcjom ikonowym. W modalu sprawdź klawiaturę, zamykanie i powrót fokusu. Kształt przycisku, słowny stan i miejsce operacji powinny wspólnie wskazywać akcję.
7. Zachowuj kontrakty akcji i danych w danym module. Przy edycji w kontekście sprawdź zaznaczenie, filtry, wartości formularza, błędy przy polach, ponowny odczyt i zachowanie URL po powrocie. Rozróżniaj potwierdzone zachowania od [luk w obecnych widokach](UI_AUDIT.md).
8. Weryfikuj na danych przykładowych przy 1920 × 1080 oraz po obu stronach breakpointu właściwego dla danego układu. Sprawdź menu, filtr, wiersz długiej treści, pusty wynik i akcję klawiaturą. Zapisz zakres fixture, jeśli pełna integracja nie jest dostępna.
9. Po zaakceptowanej zmianie aktualizuj odpowiedni dokument źródłowy i odnośniki. Gdy zmienia się wartość stylistyczna, aktualizuj także wpis JSON oraz przykład w przewodniku, jeśli z niego korzysta.
