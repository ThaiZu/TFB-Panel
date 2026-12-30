# Stopka sklepu w Panelu

W **Réglages → Pied des e-mails** (`/settings/email-footer`) sklep wybiera logo, zdjęcia Ruby i Apricot oraz rodzaje wiadomości. Wybranie produktu może wczytać jego zdjęcie. Można je zastąpić plikiem lub usunąć przyciskiem „Retirer la photo”. „Rétablir” przywraca domyślne logo.

| Opcja | Gdzie powstaje wiadomość | Promocje |
| --- | --- | --- |
| Boîte mail | Panel, z podpisem pracownika | Tak |
| Confirmations de commande du webshop | API, także dla gości | Tak |
| Offres | API | Tak |
| Factures | API | Nie |
| Relances de paiement | API, oba rodzaje przypomnień | Nie |

Wszystkie cztery opcje wiadomości automatycznych są początkowo wyłączone. „Enregistrer” zmienia ustawienia dla kolejnych wiadomości. Zapis nie wysyła e-maila. „M’envoyer un e-mail de test” korzysta ze skrzynki Panelu i może najpierw zapisać zmiany. Podgląd obejmuje podpis osoby i promocje, więc może różnić się od faktury.

## Kolejność uruchomienia

1. Najpierw udostępnij API z obsługą `file_attachment` i migracją `2026_12_31_shop_email_footer.sql`. Jeżeli sklep używał wcześniejszych grafik R2 bez rejestracji, sprawdź instrukcję importu w `TFB-Api/docs/shop-email-footer/README.md`. Panel nie potrzebuje kluczy R2.
2. Zachowaj prywatny, zapisywalny katalog Panelu `storage/email-footers` lub istniejący `PANEL_FOOTER_FOLDER`. Plik `settings.json` zawiera podpisy pracowników oraz ostatnie ustawienia i dane sklepu na wypadek awarii. Nie umieszczaj katalogu w `public/`.
3. Otwórz edytor w kontekście właściwego sklepu. Jeśli API nie ma zapisanej konfiguracji, Panel pokazuje starsze lokalne ustawienia. Przy pierwszym zapisie przenosi lokalne grafiki do pustych miejsc w API. Zmiany użytkownika mają pierwszeństwo. Jeżeli API ma już konfigurację, obowiązują jej obrazy i ustawienia. Stare pliki pozostają na dysku i nie są odtwarzane po usunięciu obrazu w API.
4. Zanim włączysz którykolwiek kanał, przejrzyj własne szablony wiadomości sklepu (Ustawienia › Szablony wiadomości, pole `franchisee_additional_body`) i usuń z nich ręcznie wpisany podpis lub blok kontaktowy. Stopka automatyczna zastępuje dawny blok kontaktowy, więc pozostawiony podpis pojawi się w wiadomości dwa razy.
5. Sprawdź podgląd w obu językach, wybierz typy wiadomości i zapisz. Po ponownym otwarciu sprawdź zaznaczenia i grafiki. Aby wyłączyć stopkę w wybranym kanale, odznacz jego pole i zapisz.

## Obsługa błędów

Karty edytora przesyłają wersję ustawień przy zapisie. Gdy ktoś zmienił stopkę lub właśnie ją zapisuje, Panel zgłasza konflikt (HTTP 409). Przed odświeżeniem skopiuj niezapisany tekst. Sprawdź najnowsze ustawienia i wprowadź ponownie tylko potrzebne zmiany. Wszystkie instancje Panelu powinny korzystać z tego samego katalogu podpisów z obsługą blokady plików. Plik `.save.lock` pozostaje w katalogu sklepu także po zwolnieniu blokady.

Wyłączenie stopki skrzynki działa także podczas wysyłania z otwartej wcześniej karty. Wyjątkiem jest wiadomość testowa wysyłana wyłącznie na własny adres skrzynki. Linki do serwisów społecznościowych i opinii mogą mieć do 400 znaków po dodaniu protokołu.

Panel wywołuje API w sesji pracownika. Zmienia tylko wskazane obrazy. Każdy PUT lub DELETE obrazu jest osobną operacją, potem następuje PUT ustawień, a na końcu lokalny zapis podpisu. Jeśli zapis przerwie się w połowie, wcześniejsze zmiany mogą być widoczne od razu. Panel zachowuje formularz i informuje o błędzie. Przed ponowieniem sprawdź stan w nowej karcie. Nie ma automatycznego ponowienia zapisu ani wysyłki.

Podczas awarii R2 skrzynka może wysłać tekst z logo domyślnym i bez niedostępnych zdjęć. W razie braku odpowiedzi API skrzynka może skorzystać z ostatniego zapisu tekstu. Odmowa autoryzacji lub zmiana kontekstu sklepu nie uruchamia tego mechanizmu.

## Testy lokalne

Po przygotowaniu zależności Composer w `public/` uruchom z katalogu głównego Panelu poniższe polecenia. Test przeglądarkowy wymaga Playwright i Chromium. Opcja `--fake-imap` używa symulatora skrzynki i serwera SMTP nasłuchującego wyłącznie lokalnie. Odpowiedzi API w tych testach są przykładowe.

```sh
php tests/contract/EmailFooterTest.php
php tests/contract/PanelMailboxTest.php
php tests/contract/PanelMailboxSendingTest.php
node tests/browser/email-footer.cjs --fake-imap
```
