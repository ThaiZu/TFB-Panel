<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/shops/me', [
        'controller' => \App\User\Controllers\Shop\ShopController::class,
        'method' => 'currentInformation'
    ]);





};