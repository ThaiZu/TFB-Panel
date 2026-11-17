# Podgląd palet podczas przyjęcia całego zamówienia

W formularzu przyjęcia dostawy można wybrać numer palety, wszystkie pozycje albo wiersze bez przypisania. Numery pochodzą z WDT ERP, przez `products[].pallet_id` API. Nazwy palet są escapowane w HTML, a brak pola w starszych odpowiedziach jest obsługiwany jako brak przypisania.

Filtr nie usuwa wierszy, nie zeruje ilości i nie ogranicza zapisu. Suma nadal dotyczy całego zamówienia. Przycisk „Przyjmij całe zamówienie” wysyła wszystkie wiersze z ich kluczami i wersją deklaracji. Nie ma możliwości przyjęcia pojedynczej palety.

Do wyświetlania numerów potrzebne są API z migracją `2026_11_16_shipment_pallets.sql` oraz nowy eksport ERP. Stare deklaracje pozostają czytelne. Przypisanie zapisanej pozycji dostawy jest dostępne również w modelu `DeliveredOrderItemModel::getPalletId()`.

Test modeli: `php tests/shipment_models_test.php`.

Test przeglądarkowy, przy istniejącym Playwright i Chromium:

```sh
PHP_BIN=php CHROMIUM_PATH=/usr/bin/chromium node tests/browser/pallet_delivery.cjs
```

Gdy Playwright nie jest lokalną zależnością projektu, wskaż jego istniejącą instalację przez `NODE_PATH`. Test renderuje rzeczywisty formularz PHP, wybiera palety, przechwytuje żądanie przyjęcia i sprawdza zachowanie ukrytych wierszy. Nie łączy się z produkcją ani nie przyjmuje prawdziwej dostawy.
