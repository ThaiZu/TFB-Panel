<?php

namespace App\User\Controllers;

use App\User\Core\ApiClient;
use App\User\Exceptions\DataNotFoundException;
use App\User\Exceptions\ProtectedResourceException;
use App\User\Repositories\Communication\NotificationRepository;
use App\User\Services\Communication\NotificationService;
use DI\Attribute\Inject;
use Exception;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class Controller
{
    // Temporary switch: set to true to restore unfinished-task reminders.
    private const TASK_REMINDERS_ENABLED = false;


    public $errors = []; // krytyczne błędy, blokują działanie
    public $information = []; // informacje niezwiązane bezpośrednio z akcją
    public $warnings = []; // błędy operacji, nie blokują GUI
    public $successes = []; // sukcesy operacji
    public $ignored_messages = [];

    public function view($name, $data = [])
    {
        $reflector = new \ReflectionClass($this);
        $namespace = $reflector->getNamespaceName();

        $baseViewPath = "../";
        if (strpos($namespace, 'App\\User\\Controllers') !== false) {
            $baseViewPath .= "views/";
        }

        $filename = $baseViewPath . $name . ".view.php";

        $moduleName = "login";
        $splittedPathElems = explode("/", $name);
        //nazwą modułu jest katalog w którym znajdują się pliki otwierane przez Controller/view
        if(isset($splittedPathElems[0])){
            $moduleName = $splittedPathElems[0];
        }

        $langCode = GlobalRegistry::get('lang_code');

        $globalTranslations = loadTranslations('page', $langCode, 'page_components');
        $moduleTranslations = loadTranslations('page', $langCode, $moduleName);

        $data['translations'] = array_merge($globalTranslations, $moduleTranslations);

        // Use the same locale and dictionary as assistant answers, including regional locales.
        $assistantLanguage = explode('-', strtolower(str_replace('_', '-', (string)$langCode)))[0];
        if (!in_array($assistantLanguage, ['pl', 'en', 'fr', 'nl'], true)) $assistantLanguage = 'en';
        $assistantTranslations = loadTranslations('page', $assistantLanguage, 'assistant');
        $data['translations']['assistant_searching'] = $assistantTranslations['searching']
            ?? 'Finding the right place in the app…';


        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $data['lang_code'] = $langCode;

        $data['panel_session_deadline'] = (int)($_COOKIE['panel_session_deadline'] ?? 0);
        $data['root'] = ROOT;
        require_once __DIR__ . '/BrowserTelemetry.php';
        $telemetry = \App\User\Core\BrowserTelemetry::configuration($name);
        $data['panelTelemetryJson'] = $telemetry ? \App\User\Core\BrowserTelemetry::json($telemetry) : null;
        $data['panelTelemetryVersion'] = $telemetry ? \App\User\Core\BrowserTelemetry::assetVersion() : null;
        $data['shared_files_url'] = SHARED_FILES_URL;
        $data['currency_symbol'] = APP_CURRENCY_SYMBOL;


        $user = GlobalRegistry::get('user');

        $data['user'] = [
            'displayName' => $user ? $user->getDisplayName() : null,
            'role' => $user ? $user->getRole() : null,
            'idShop' => $user ? $user->getIdShop() : null,
        ];
        $data['shopContext'] = GlobalRegistry::get('panel_shop_context');
        if ($data['shopContext'] && ($data['shopContext']['is_supervisor'] || $data['shopContext']['context_version'] > 1)) {
            $data['shopContextScript'] = substr(hash_file('sha256', __DIR__.'/../public/assets/js/shop-context.js'), 0, 12);
            $data['shopContextHome'] = GlobalRegistry::get('appMode') === 'pwa' ? 'pwa' : 'statistics/sales';
            if ($data['shopContext']['is_supervisor']) $data['shopContextCsrf'] = \App\User\Core\FranchiseCsrf::token();
        }
        $data['permissions'] = $this->getCurrentUserPermissions();
        $data['task_reminder_enabled'] = self::TASK_REMINDERS_ENABLED && $user && (int)$user->getIdShop() > 0 && $moduleName !== 'login';

        $themeConfigPath = THEME_CONFIG_PATH . "/panel-theme-config.json";
        $themeConfig = [];

        if (file_exists($themeConfigPath)) {
            $rawConfig = file_get_contents($themeConfigPath);
            $themeConfig = json_decode($rawConfig, true) ?? [];
        }

        $data['task_reminder_asset'] = substr(hash('sha256', file_get_contents(__DIR__.'/../public/assets/js/task-reminders.js').file_get_contents(__DIR__.'/../public/assets/css/task-reminders.css')), 0, 12);
        $data['theme'] = $themeConfig;
        $data['theme']['background_color'] = $themeConfig['background_color'] ?? '#ffffff';
        $data['appMode'] = GlobalRegistry::get("appMode") ?? 'panel';
        $data['dashboardShell'] = \App\User\Core\PanelDashboard::enabled($data['appMode']);
        // Icône « Programme » de la barre du haut : la date de la dernière livraison (core/version.php).
        $data['panelUpdatedAt'] = function_exists('panelDerniereMiseAJourTexte') ? panelDerniereMiseAJourTexte() : null;
        $data['phoneShell'] = \App\User\Core\PanelDashboard::phoneFor($data['appMode'], $langCode, $user ? (int)$user->getIdShop() : 0);
        // Unités de TF Buddy (polonais) traduites dans la langue de la page : filtre Twig « unit », window.panelUnit en JS.
        $data['unitLabels'] = \App\User\Core\UnitLabel::labels($data['translations'] ?? []);
        $data['autoReplenishment'] = class_exists(\App\User\Core\AutoReplenishment::class) && \App\User\Core\AutoReplenishment::enabled($data['appMode']);
        // Content versions also invalidate cache-first service-worker assets.
        foreach (['tokens' => 'css/franchise-ui/tokens.css', 'ui' => 'css/franchise-ui/ui.css', 'navigation' => 'js/franchise-ui.js', 'assistantCss' => 'css/franchise-ui/assistant.css', 'assistantJs' => 'js/assistant.js', 'analysis' => 'css/franchise-ui/analysis.css', 'salesReports' => 'css/franchise-ui/sales-reports.css', 'operations' => 'css/franchise-ui/operations.css', 'clients' => 'css/franchise-ui/clients.css', 'benchmark' => 'css/franchise-ui/benchmark.css', 'communication' => 'css/franchise-ui/communication.css', 'shopOperations' => 'css/franchise-ui/shop-operations.css', 'materialOrders' => 'css/franchise-ui/material-orders.css', 'dashboardCss' => 'css/franchise-ui/dashboard-shell.css', 'dashboardJs' => 'js/dashboard-shell.js'] as $key => $asset) {
            $data['shellAssetVersions'][$key] = substr(hash_file('sha256', __DIR__ . '/../public/assets/' . $asset), 0, 12);
        }

        // Jeśli istnieje plik .twig, renderuj przez Twig
        $twigTemplate = $name . ".twig";

        // Reviewed PHP fragments retain their rendering and validation in the shared Twig shell.
        $materialOrderFragments = ['order/pending', 'order/new', 'order/delivery', 'order/manual_open_delivery'];
        $data['materialOrderView'] = $name;
        if (in_array($name, array_merge(['sale/transaction', 'client/b2c', 'document/invoice', 'document/deferral', 'client/offer'], $materialOrderFragments), true)) {
            $renderFragment = function ($path, $variables) {
                extract($variables, EXTR_SKIP);
                ob_start();
                try {
                    require $path;
                    return ob_get_contents();
                } finally {
                    ob_end_clean();
                }
            };
            $content = $renderFragment($filename, $data);
            preg_match_all('~<script\b[^>]*>.*?</script>~is', $content, $scripts);
            $content = preg_replace('~<script\b[^>]*>.*?</script>~is', '', $content);
            preg_match_all('~<style\b[^>]*>.*?</style>~is', $content, $styles);
            $content = preg_replace('~<style\b[^>]*>.*?</style>~is', '', $content);
            $data['legacyClientContent'] = $content;
            $data['legacyClientScripts'] = implode("\n", $scripts[0]);
            $data['legacyClientStyles'] = implode("\n", $styles[0]);
            $twigTemplate = in_array($name, $materialOrderFragments, true)
                ? 'layouts/material_orders_legacy.twig'
                : 'layouts/clients_legacy.twig';
        }

        if (file_exists($baseViewPath . $twigTemplate)) {
            $loader = new FilesystemLoader($baseViewPath);
            $twig = new Environment($loader, [
                'cache' => false, // Możesz zmienić na ścieżkę do cache w produkcji
                'autoescape' => 'html',
                'debug' => true, // Włącz debugowanie, jeśli potrzebujesz
            ]);
            $twig->addExtension(new \Twig\Extension\DebugExtension());
            $twig->addExtension(new \App\User\Core\AppExtension($_POST));
            $twig->addGlobal('appMode', GlobalRegistry::get("appMode") ?? 'panel');

            echo $twig->render($twigTemplate, $data);
            return;
        }

        $reminderTwig = new Environment(new FilesystemLoader($baseViewPath), ['autoescape'=>'html']);
        $data['shopContextHead'] = $reminderTwig->render('page_components/shop_context_head.twig', $data);
        $data['shopContextSelector'] = $reminderTwig->render('page_components/shop_context_selector.twig', $data);
        $data['task_reminder_markup'] = $reminderTwig->render('page_components/task_reminder.twig', $data);

        // Fallback: klasyczny widok .view.php
        if (!empty($data)) {
            extract($data);
        }

        if (file_exists($filename)) {
            require $filename;
        } else {
            require "../views/404.view.php";
        }
    }

    /**
     * Bezpieczne pobieranie danych z serwisu z obsługą wyjątków.
     * @param callable $callback - Funkcja zwracająca dane.
     * @param array &$errors - Tablica błędów do zapisu komunikatów.
     * @param mixed $default - Wartość domyślna w przypadku błędu (np. pusta tablica).
     * @return mixed - Zwraca wynik funkcji lub wartość domyślną.
     */
    protected function safeFetch(callable $callback, array &$errors, mixed $params = null, $default = []) {
        try {
            if ($params === null) {
                return call_user_func($callback);
            } elseif (is_array($params)) {
                return call_user_func_array($callback, $params);
            } else {
                return call_user_func($callback, $params);
            }
        } catch (DataNotFoundException $e) {
            $errors[] = $e->getMessage();
            return $default;
        } catch (ProtectedResourceException $e) {
            $errors[] = $e->getMessage();
            return $default;
        } catch (Exception $e) {
            $errors[] = panelMessage('unexpected_error') . $e->getMessage();
            error_log($e->getMessage());
            return $default;
        }
    }



    public function getInternalData()
    {
        header('Content-Type: application/json');
        echo json_encode([
            'lang' => GlobalRegistry::get('lang_code'),
            'tax_rates' => GlobalRegistry::get('tax_rates'),
            'currency' => GlobalRegistry::get('currency'),
            'currency_symbol' => GlobalRegistry::get('currency_symbol')
        ]);
    }


    protected function getCurrentUserPermissions(): array
    {
        $user = GlobalRegistry::get('user');
        $permissions = $user && method_exists($user, 'getPermissions') ? ($user->getPermissions() ?? []) : [];
        $flatPermissions = [];
        if (is_array($permissions)) {
            foreach ($permissions as $value) {
                if (is_array($value)) {
                    foreach ($value as $permission) {
                        $flatPermissions[] = (string)$permission;
                    }
                } else {
                    $flatPermissions[] = (string)$value;
                }
            }
        }

        return array_values(array_unique($flatPermissions));
    }

    protected function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->getCurrentUserPermissions(), true);
    }

    protected function forbiddenResponse(): Response
    {
        return new Response('Forbidden', 403);
    }

    protected function getJson(Request $request): array
    {
        return json_decode($request->getContent(), true) ?? [];
    }

    protected function json($data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status);
    }
}
