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

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $data['lang_code'] = $langCode;

        $data['root'] = ROOT;
        $data['shared_files_url'] = SHARED_FILES_URL;
        $data['currency_symbol'] = APP_CURRENCY_SYMBOL;


        $user = GlobalRegistry::get('user');

        $data['user'] = [
            'displayName' => $user ? $user->getDisplayName() : null,
            'role' => $user ? $user->getRole() : null,
            'idShop' => $user ? $user->getIdShop() : null,
        ];
        $data['permissions'] = $this->getCurrentUserPermissions();

        $themeConfigPath = THEME_CONFIG_PATH . "/panel-theme-config.json";
        $themeConfig = [];

        if (file_exists($themeConfigPath)) {
            $rawConfig = file_get_contents($themeConfigPath);
            $themeConfig = json_decode($rawConfig, true) ?? [];
        }

        $data['theme'] = $themeConfig;
        $data['theme']['background_color'] = $themeConfig['background_color'] ?? '#ffffff';
        $data['appMode'] = GlobalRegistry::get("appMode") ?? 'panel';

        // Jeśli istnieje plik .twig, renderuj przez Twig
        $twigTemplate = $name . ".twig";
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
            $errors[] = "Nieoczekiwany błąd: " . $e->getMessage();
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
