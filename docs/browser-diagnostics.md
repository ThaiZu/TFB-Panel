# Diagnostyka przeglądarki Panelu

Opcjonalna integracja z osobnym projektem **TFB Panel** w GlitchTip. Domyślnie wyłączona. Raportuje błędy JavaScript, odrzucone obietnice, wybrane `console.error` i nieudane fetch/XHR, z ograniczonym śladem wcześniejszych działań. Nie nagrywa sesji, formularzy ani wszystkich wizyt. Bez SDK PHP i bez zmian biznesowych baz.

Pełna instrukcja serwera, prywatnego uploadu map, konfiguracji HTTPS/CSP/CORS, limitów i rollbacku znajduje się w repozytorium `ThaiZu/TFB-Ops`: `docs/panel-diagnostics-deployment.md`. Koszt/limity: `docs/panel-diagnostics-load.md`, wykonane testy: `docs/panel-diagnostics-test-report.md`.

## Build i konfiguracja

`npm ci && npm run build:telemetry` tworzy lokalny `public/assets/js/panel-telemetry.js`, manifest i licencję MIT zależności Sentry. Prywatny dokładny bundle/mapa powstają w ignorowanym `build/telemetry/`; nigdy nie publikuj tego katalogu ani `.map`. Gotowe zasoby są wersjonowane z kodem, dlatego serwer produkcyjny nie musi wykonywać npm przy żądaniach.

Przekaż zmienne do środowiska PHP/Compose:

```dotenv
PANEL_TELEMETRY_ENABLED=0
PANEL_TELEMETRY_DSN=
PANEL_TELEMETRY_ENVIRONMENT=production
PANEL_TELEMETRY_RELEASE=tfb-panel@COMMIT_SHA
PANEL_TELEMETRY_SAMPLE_RATE=1
PANEL_TELEMETRY_MAX_EVENTS=5
```

Włącz dopiero po podaniu prawidłowego przeglądarkowego DSN HTTPS z projektu GlitchTip i weryfikacji na stagingu. DSN zawiera publiczny klucz projektu (32 znaki hex), a nie token API operatora. Release musi odpowiadać uploadowi map. Przy `ENABLED=0` nie ma konfiguracji ani pobierania SDK. Zmienne są odczytywane przez `getenv`/`$_ENV`; sprawdź przekazywanie ich przez PHP-FPM/Apache.

## Ograniczenie kosztu i danych

- Brak tracingu, replay, profilowania, monitoringu bazy i cyklicznego odpytywania API.
- Bezpieczny bufor 20 zdarzeń; maks. 5 raportów/10 minut/kartę, deduplikacja miejsc przez 60 s w dokumencie, 24 KiB/raport, maks. 2 wysyłki jednocześnie, timeout 2,5 s i circuit breaker po awarii kolektora.
- Przy zablokowanym sessionStorage budżet/bufor działają tylko w bieżącym dokumencie; limit po stronie serwera musi chronić ingest niezależnie.
- SDK wysyła bezpośrednio do GlitchTip, bez serwera PHP/API Panelu. Serwer dostarcza tylko lokalny zasób i konfigurację; właściwe cache i gzip/Brotli ustawia operator.
- Bez danych osobowych, treści DOM/inputów, argumentów konsoli, wiadomości wyjątków, tokenów, cookies, nagłówków, request/response body, query/fragmentów i rzeczywistych identyfikatorów w ścieżkach.
- Nazwy widoków i etykiety endpointów pochodzą wyłącznie z katalogu źródłowego; nieznane adresy to `api.request`. Dla inline zachowany jest bezpieczny identyfikator szablonu i linia HTML, nie surowy adres ani linia PHP/Twig.
- Inicjalizacja `defer` nie blokuje parsowania, ale nie obejmie błędów sprzed inicjalizacji SDK. Nie ma gwarancji dostarczenia w trybie offline.

## Testy

```sh
npm run test:telemetry
npm run test:telemetry:browser
php tests/Telemetry/configuration.php
php tests/Telemetry/render.php
```

Render wymaga istniejących zależności Twig Panelu. Chromium: domyślnie `/usr/bin/chromium` lub `CHROMIUM_PATH`. Test przeglądarki używa lokalnego HTTP i własnego transportu testowego; rzeczywisty zapis do GlitchTip sprawdzono osobno przez `tests/Telemetry/integration.py` w środowisku lokalnym, z testowym routerem PHP na 8094 i lokalnym GlitchTip 8091. Router `tests/Telemetry/router.php` nie jest produkcyjnym entrypointem; nie wystawiaj katalogu `tests/` przez serwer.
