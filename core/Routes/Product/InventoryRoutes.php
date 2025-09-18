<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('PATCH', '/ajax/products/{idProduct:\d+}/inventory', [
        'controller' => \App\User\Controllers\Product\InventoryController::class,
        'method' => 'ajaxUpdateInventory'
    ]);



};
