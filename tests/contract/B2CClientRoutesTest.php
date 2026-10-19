<?php

$root = dirname(__DIR__, 2);
$autoload = getenv('PANEL_VENDOR_AUTOLOAD') ?: $root . '/public/vendor/autoload.php';
require $autoload;

use FastRoute\Dispatcher;

function assertB2CRoute(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$dispatcher = FastRoute\simpleDispatcher(require $root . '/core/Routes/routes.php');
$controller = App\User\Controllers\B2C\ClientController::class;

foreach ([
    ['GET', '/clients/b2c', 'index'],
    ['GET', '/clients/b2c/new', 'create'],
    ['POST', '/ajax/b2c/clients', 'store'],
    ['GET', '/Client/b2c', 'redirectLegacyIndex'],
    ['GET', '/Client/b2c/new', 'redirectLegacyCreate'],
] as [$method, $path, $action]) {
    $route = $dispatcher->dispatch($method, $path);
    assertB2CRoute($route[0] === Dispatcher::FOUND, "$method $path should resolve");
    assertB2CRoute($route[1]['controller'] === $controller, "$method $path should use the B2C controller");
    assertB2CRoute($route[1]['method'] === $action, "$method $path should call $action");
}

$createView = file_get_contents($root . '/views/client/b2c-create.twig');
assertB2CRoute(!str_contains($createView, '/Client/b2c'), 'The create view must only link to the canonical B2C URL');
assertB2CRoute(str_contains($createView, "window.location.assign('{{ root }}/clients/b2c')"), 'Successful creation must return to the canonical list');

$navigation = file_get_contents($root . '/views/page_components/navigation_items.twig');
assertB2CRoute(str_contains($navigation, '"url": "/clients/b2c"'), 'Navigation must point to the canonical B2C list');

$legacyController = file_get_contents($root . '/controllers/Client.php');
preg_match('/public function b2c\(.*?\n    }/s', $legacyController, $legacyMethod);
assertB2CRoute(!str_contains($legacyMethod[0] ?? '', 'insertB2C'), 'Legacy controller must not create B2C clients');

echo "PASS: B2C client routes use the canonical controller and preserve legacy redirects\n";
