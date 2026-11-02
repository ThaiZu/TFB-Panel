<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';require_once __DIR__.'/../../core/ApiClient.php';
$client=new class extends \App\User\Core\ApiClient{public function __construct(){}};
$container=require __DIR__.'/../../core/bootstrap.php';$container->set(\App\User\Core\ApiClient::class,$client);$checks=0;
foreach([\App\User\Repositories\Production\WeeklyTemplateRepository::class,\App\User\Controllers\Production\WeeklyTemplateController::class] as $class){if(!$container->get($class) instanceof $class)throw new RuntimeException('Cannot resolve '.$class);$checks++;}
$dispatcher=FastRoute\simpleDispatcher(require __DIR__.'/../../core/Routes/Production/WeeklyTemplateRoutes.php');
foreach([['GET','/production/weekly-template'],['GET','/production/weekly-template/statistics'],['POST','/production/weekly-template/products/101']] as [$method,$path]){if($dispatcher->dispatch($method,$path)[0]!==FastRoute\Dispatcher::FOUND)throw new RuntimeException('Route not found');$checks++;}
echo "Weekly template panel container/routes: $checks checks PASS\n";
