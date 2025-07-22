<?php

namespace App\User\Controllers;

use App\User\Exceptions\DataNotFoundException;
use App\User\Exceptions\ProtectedResourceException;
use Exception;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class Controller
{
    public $errors = []; // krytyczne błędy, blokują działanie
    public $information = []; // informacje niezwiązane bezpośrednio z akcją
    public $warnings = []; // błędy operacji, nie blokują GUI
    public $successes = []; // sukcesy operacji
    public $ignored_messages = [];

    public function view($name, $data = [])
    {


        //        $translation = new Translation();
        //        $lang = $translation->translation_assoc;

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

        $data['translations'] = loadTranslations('page', GlobalRegistry::get('lang_code'), $moduleName);

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;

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
            return call_user_func($callback, $params);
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


    protected function getJson(Request $request): array
    {
        return json_decode($request->getContent(), true) ?? [];
    }

    protected function json($data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status);
    }
}