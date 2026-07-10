<?php
namespace App\User\Core;
use App\User\Controllers\Auth;
use App\User\Controllers\Pwa\PwaAuthController;
use App\User\Core\ServiceFactory;
use App\User\Middleware\AuthMiddleware;
use FastRoute\Dispatcher;
use Symfony\Component\HttpFoundation\Response;


class App {
    private $namespace = '';
    private $controller = 'Auth';
    private $method = 'index';
    private $middleware;

    public function __construct(AuthMiddleware $middleware) {
        $this->middleware = $middleware;
    }

    private function splitURL() {

        $URL = $_GET['url'] ?? 'auth';
        $URL = explode("/", trim($URL, "/"));
        return $URL;
    }

    public function loadController() {

        $container = require __DIR__ . '/bootstrap.php';

        $uri    = '/' . trim($_GET['url'] ?? 'auth', '/');
        $method = $_SERVER['REQUEST_METHOD'];

        // 1) Ustaw dispatcher
        $dispatcher = \FastRoute\simpleDispatcher(
            require __DIR__ . '/Routes/routes.php'
        );

        // 2) Spróbuj dopasować przez router
        $routeInfo = $dispatcher->dispatch($method, $uri);

        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                break; // idziemy do fallbacku
            case Dispatcher::METHOD_NOT_ALLOWED:
                header('HTTP/1.1 405 Method Not Allowed');
                exit;
            case Dispatcher::FOUND:
                [$_, $handler, $vars] = $routeInfo;
                // $handler to ['controller'=>..., 'method'=>...]
                $controllerFQCN = $handler['controller'];
                $action         = $handler['method'];
                // Wciąż możesz wstrzyknąć ServiceFactory
                $serviceFactory = new ServiceFactory();

                try {
                    // $container zawiera zarówno ServiceFactory jak i wszystkie nowe serwisy
                    $controller = $container->get($controllerFQCN);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo "Błąd DI: " . $e->getMessage();
                    exit;
                }

//                $controller     = new $controllerFQCN($serviceFactory);
                // jeżeli potrzebujesz middleware:
                if (!in_array($controllerFQCN, [Auth::class, PwaAuthController::class])) {
                    $this->middleware->handle();
                }
                // wywołaj z parametrami z {shopId}, {supplierId}
                $result = call_user_func_array([$controller, $action], $vars);
                if ($result instanceof Response) {
                    $result->send();
                    exit;
                }

                return;
        }








        $URL = $this->splitURL();
            if (!isset($URL[0])) {
            $URL[0] = 'auth';
        }

        $controllerPart = ucfirst($URL[0]); // Przykład: Login

        $filename = "../controllers/" . $controllerPart . ".php";

        if(!file_exists($filename)){
            $this->namespace = "App\\User\\Controllers";
            $this->controller = "_404";
            $controllerName = $this->namespace . '\\' . $this->controller;
            $controller = new $controllerName();
            $controller->index();
            return;
        }
        if($controllerPart != "Auth"){
            $this->middleware->handle();
        }

        require $filename;
        $this->namespace = "App\User\Controllers";
        $this->controller = $controllerPart;


        $controllerName = $this->namespace . '\\' . $this->controller;

        $serviceFactoryClass = "App\User\Core\ServiceFactory";
        $serviceFactory = new $serviceFactoryClass();

        $controller = new $controllerName($serviceFactory);

        if (!empty($URL[1])) {
            if (method_exists($controller, $URL[1])) {
                $this->method = $URL[1];
                unset($URL[1]);
            }
        }

        if (!empty($URL[2])) {
            $URL[0] = $URL[2];
            unset($URL[2]);
        }

        if (!empty($URL[3])) {
            $URL[1] = $URL[3];
            unset($URL[3]);
        } else {
            $URL[1] = null;
        }

        call_user_func_array([$controller, $this->method], $URL);

    }
}

