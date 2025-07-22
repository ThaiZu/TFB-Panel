<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/material-suppliers/{idSupplier:\d+}/price-list', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'priceListBySupplier'
    ]);


    $r->addRoute('PATCH', '/ajax/materials/avg-price', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'recalcAvgPrice'
    ]);


};
