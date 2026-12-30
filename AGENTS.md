# Instrukcje dla agentów TFB-Panel

## Publikacja zmian

- Pracuj na `master-pending`. Przed edycją pobierz aktualny stan zdalny i sprawdź status. Jeśli gałąź robocza nie istnieje, utwórz ją z `origin/master`. Zachowaj istniejące zmiany i historię.
- Po zakończeniu zadania przetestuj zmiany, wykonaj commit i push wyłącznie na `master-pending`. Otwórz lub zaktualizuj PR do `master` do ręcznego przeglądu przez właściciela.
- Nie wykonuj commitów ani pushy na `main` lub `master`. Nie scalaj PR, nie włączaj automatycznego scalania i nie uruchamiaj wdrożenia. Decyzja o scaleniu i samo scalenie należą do właściciela.
- Zachowaj gałąź `master-pending` także po ręcznym scaleniu. Nie usuwaj jej i nie nadpisuj jej historii przez force push.

## Zmiany interfejsu

Przed zmianą UI przeczytaj [indeks design systemu](docs/design-system/README.md) i [reguły implementacji](docs/design-system/DESIGN_RULES.md). Dobierz [widok referencyjny](docs/design-system/REFERENCE_VIEWS.md) o podobnym przepływie i sprawdź istniejący [układ](docs/design-system/LAYOUTS.md) oraz [komponenty](docs/design-system/COMPONENTS.md). Wykorzystuj istniejące rozwiązania i [tokeny](docs/design-system/DESIGN_TOKENS.md) w ich właściwym zakresie. Zachowaj hierarchię, gęstość i zachowanie kontrolek używanych w Panelu. Ogranicz lokalne style do potrzeb widoku.

Gdy jest to możliwe, zweryfikuj wizualnie odpowiedni przepływ na danych testowych przy 1920 × 1080 i odpowiedniej węższej szerokości. Wskaż ograniczenia weryfikacji. Po zaakceptowanej zmianie design systemu zaktualizuj właściwy dokument i powiązane odnośniki.
