<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/shops/me', [
        'controller' => \App\User\Controllers\Shop\ShopController::class,
        'method' => 'currentInformation'
    ]);

    $r->addRoute('GET', '/ajax/shops/{id:\d+}/evaluations', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxListByShop',
    ]);

};