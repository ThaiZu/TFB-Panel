<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Webshop\PaymentsController;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/webshop/payments', ['controller' => PaymentsController::class, 'method' => 'index']);
    $r->addRoute('GET', '/ajax/webshop/payments/{action:status}', ['controller' => PaymentsController::class, 'method' => 'data']);
    $r->addRoute('POST', '/ajax/webshop/payments/{action:onboarding|refresh}', ['controller' => PaymentsController::class, 'method' => 'data']);
};
