<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
$client=new class extends \App\User\Core\ApiClient { public function __construct() {} };
$container=require __DIR__.'/../../core/bootstrap.php';
$container->set(\App\User\Core\ApiClient::class,$client);
$controller=$container->get(\App\User\Controllers\Employee\TeamManagementController::class);
if (!$controller instanceof \App\User\Controllers\Controller) throw new RuntimeException('Real controller must resolve with cached classmap');
$dispatcher=FastRoute\simpleDispatcher(require __DIR__.'/../../core/Routes/routes.php');
foreach ([['GET','/team/manage','index'],['PUT','/ajax/team/employees/10/workstations','assign'],['GET','/employees','overview'],['GET','/ajax/employees/sections','sections'],['GET','/employees/schedule','show'],['PATCH','/ajax/employees/schedule/10','ajaxUpdate']] as [$verb,$url,$method]) {
    $match=$dispatcher->dispatch($verb,$url);
    if ($match[0]!==FastRoute\Dispatcher::FOUND || $match[1]['method']!==$method) throw new RuntimeException('Missing route '.$url);
}
if ($dispatcher->dispatch('GET','/ajax/team/employees/10/workstations')[0]!==FastRoute\Dispatcher::METHOD_NOT_ALLOWED) throw new RuntimeException('Read cannot mutate');
echo "PASS: team DI, new routes and legacy employee/schedule routes\n";
