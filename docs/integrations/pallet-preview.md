# Przyjęcie dostawy

## Dostawy powiązane z dokumentem WDT lub fakturą

Po migracji API `2026_12_22_grouped_deliveries.sql` odpowiedź zamówienia może zawierać obiekt `grouped`. Każde powiązane zamówienie prowadzi do tej samej dostawy. Na liście zrealizowanych zamówień przycisk szczegółów otwiera również historię palet z pracownikiem, czasem i uwagami.

W formularzu wybierz pojedynczą paletę albo wszystkie oczekujące. Sprawdź liczbę kartonów i wpisz, ile z nich jest uszkodzonych. Formularz porównuje wynik z dokumentem wysyłki. Przed zapisem można zaznaczyć wybrane rozbieżności do reklamacji. Niezaznaczone różnice także są zapisywane. Produkty spoza dokumentu i potwierdzone pozycje bez powiązania z surowcem pozostają poza stanem magazynowym.

Zgłoszenie braku całej palety wymaga potwierdzenia i tworzy reklamację. Odnalezioną paletę można przyjąć do czasu rozpatrzenia reklamacji. Po zmianie dostawy przez drugiego użytkownika odśwież formularz i sprawdź stan palet.

Test formularza na danych lokalnych uruchom poleceniem `PHP_BIN=php CHROMIUM_PATH=/usr/bin/chromium node tests/browser/grouped_delivery.cjs`.

## Starsze zamówienia bez obiektu `grouped`

W formularzu przyjęcia dostawy można wybrać numer palety, wszystkie pozycje albo wiersze bez przypisania. Numery pochodzą z WDT ERP, przez `products[].pallet_id` API. Nazwy palet są escapowane w HTML, a brak pola w starszych odpowiedziach jest obsługiwany jako brak przypisania.

Filtr nie usuwa wierszy, nie zeruje ilości i nie ogranicza zapisu. Suma nadal dotyczy całego zamówienia. Przycisk „Przyjmij całe zamówienie” wysyła wszystkie wiersze z ich kluczami i wersją deklaracji. Nie ma możliwości przyjęcia pojedynczej palety.

Do wyświetlania numerów potrzebne są API z migracją `2026_11_16_shipment_pallets.sql` oraz nowy eksport ERP. Stare deklaracje pozostają czytelne. Przypisanie zapisanej pozycji dostawy jest dostępne również w modelu `DeliveredOrderItemModel::getPalletId()`.

Test modeli: `php tests/shipment_models_test.php`.

Test przeglądarkowy, przy istniejącym Playwright i Chromium:

```sh
PHP_BIN=php CHROMIUM_PATH=/usr/bin/chromium node tests/browser/pallet_delivery.cjs
```

Gdy Playwright nie jest lokalną zależnością projektu, wskaż jego istniejącą instalację przez `NODE_PATH`. Test renderuje rzeczywisty formularz PHP, wybiera palety, przechwytuje żądanie przyjęcia i sprawdza zachowanie ukrytych wierszy. Nie łączy się z produkcją ani nie przyjmuje prawdziwej dostawy.
