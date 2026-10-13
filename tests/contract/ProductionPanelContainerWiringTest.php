<?php
declare(strict_types=1);

require_once __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../core/ApiClient.php';

// The container receives a no-network client. No runtime environment or login is loaded.
$client=new class extends \App\User\Core\ApiClient { public function __construct() {} };
$container=require __DIR__.'/../../core/bootstrap.php';
$container->set(\App\User\Core\ApiClient::class,$client);
$checks=0;
foreach ([\App\User\Repositories\Production\ProductionRepository::class,
    \App\User\Services\Production\ProductionService::class,
    \App\User\Controllers\Production\ProductionController::class] as $class) {
    if (!$container->get($class) instanceof $class) throw new RuntimeException('Production class cannot be built.');
    $checks++;
}
$repository=$container->get(\App\User\Repositories\Production\ProductionRepository::class);
if ((new ReflectionProperty($repository,'apiClient'))->getValue($repository)!==$client) throw new RuntimeException('Production uses another API client.');
$checks++;
$service=$container->get(\App\User\Services\Production\ProductionService::class);
if ((new ReflectionProperty($service,'repository'))->getValue($service)!==$repository) throw new RuntimeException('Production uses another repository.');
$checks++;
$controller=$container->get(\App\User\Controllers\Production\ProductionController::class);
if ((new ReflectionProperty($controller,'production'))->getValue($controller)!==$service) throw new RuntimeException('Production uses another service.');
$checks++;
if (!$controller instanceof \App\User\Controllers\Controller) throw new RuntimeException('Actual panel controller parent was not loaded.');
$checks++;
$dispatcher=\FastRoute\simpleDispatcher(function(\FastRoute\RouteCollector $routes): void {
    (require __DIR__.'/../../core/Routes/Production/ShopProductionRoutes.php')($routes);
});
foreach ([['GET','/production','index'],['POST','/production/settings','saveSettings'],['POST','/production/resources','saveResources']] as [$verb,$path,$method]) {
    $match=$dispatcher->dispatch($verb,$path);
    if ($match[0]!==\FastRoute\Dispatcher::FOUND || $match[1]!==['controller'=>get_class($controller),'method'=>$method]) throw new RuntimeException('Production route is not dispatched to actual controller.');
    $checks++;
}
echo "Production panel container/routes: $checks checks PASS (construction/dispatch only; no network/HTTP/CSRF proof)\n";
