# Przykłady wykorzystania

Punktem odniesienia są fragmenty istniejących szablonów i skryptów TFB-Panel. Odnośniki pozwalają prześledzić aktualną implementację razem z etykietami, zależnościami i obsługą błędów. [Katalog komponentów](../COMPONENTS.md)

## Lista z filtrem i panelem szczegółów

W [katalogu produktów](../../../views/product/manage.twig) zacznij od `.catalog-toolbar`, tabeli w `.table-responsive` i `aside#catalog-preview`. Wiersze mają `data-catalog-row`, a łącze rekordu wskazuje panel przez `aria-controls`. Panel korzysta z `template` przypisanego do produktu. Sprawdź też funkcje `renderRows` i `closePreview`. Po zawężeniu danych skrypt ukrywa detal rekordu spoza wyników i aktualizuje licznik. Jako osobny przepływ [historia ruchów](../../../views/product-stock/movements.twig) pokazuje filtr GET z kursorem i rozwinięcie dodatkowego wiersza.

## Odczyt cen i szybki zapis

W [cenach produktów](../../../views/product/price/manage.twig) odszukaj `.table-responsive-sticky`, `.input-group-price`, `enableEdit()` i `saveEdit()`. Zobacz, gdzie po udanym zapisie aktualizowana jest marża. Do zmiany zapasu [edytor stanu](../../../views/product-stock/editor.twig) ma dwa wejścia renderowania. Katalog osadza sekcję w oknie szybkich ustawień, a [widok stanów](../../../views/product-stock/index.twig) otwiera natywny dialog. Przykład pokazuje blokadę przy zapisie, stan błędu i odświeżenie właściwego produktu.

## Zamówienia i formularz operacji

[Hub zamówień](../../../views/franchise/dashboard.twig) łączy daty i źródła, KPI działające jak filtr, tabelę i rozwijane szczegóły wiersza. Formularz operacji składa się z [pól edytora](../../../views/client/order/editor-fields.twig) i [jego skryptu](../../../public/assets/js/customer-order-editor.js). Testując analogiczny układ, sprawdź klawiaturę przy otwarciu edytora, zamknięcie i powrót do wcześniej wybranych filtrów.

## Zaznaczenie wielu wierszy

W [okresach dostępności](../../../views/product/availability_period/overview.twig) porównaj `visibleBoxes()`, `updateSelection()` i obsługę `downloadSelectedBtn`. Pasek pokazuje liczbę zaznaczeń, a checkbox nagłówka sygnalizuje stan częściowy. Kryteria zaznaczenia pozostają widoczne i własną rolę ma akcja eksportu PDF.

## Odpowiedź na operację i walidacja formularza

[Raport marży](../../../views/report/sale/margin.twig) waliduje zakres dat, blokuje oba przyciski na czas eksportu i ustawia komunikat obok nich. [Kreator kampanii](../../../views/franchise_campaign/form.twig) i [jego skrypt](../../../public/assets/js/campaign-wizard.js) pokazują walidację kroków, fokus i zapis sekcji. [Globalne alerty](../../../views/page_components/alerts.twig) pokazują mapowanie wiadomości renderowanych przez Twig.

## Propozycja układu faktury

[Maquettes faktury](facture-layout/index.html) zestawiają cztery układy dokumentu B2B obok stanu obecnego, a [dokument kompletny](facture-layout/complete.html) pokazuje wybrany wariant — jeden wiersz na paragon na stronie pierwszej, szczegóły paragonów w załączniku. Arkusz odtwarza [arkusz dokumentów Panelu](../../../services/ShopDashboard/documents.php) i jego tokeny `DOC_*`; wiersz grupy w załączniku odpowiada gałęzi `groupe` funkcji `dmTable`. Strony i kwoty wynikają z rzeczywistej faktury, natomiast strony umowy, numery VAT, dane bankowe i numery paragonów są fikcyjne. To propozycja przed akceptacją — nie opisuje wdrożonego widoku.
