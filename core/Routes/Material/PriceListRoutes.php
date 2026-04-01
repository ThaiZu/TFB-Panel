<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/material-suppliers/{idSupplier:\d+}/price-list', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'priceListBySupplier'
    ]);

    $r->addRoute('GET', '/material-suppliers/{idSupplier:\d+}/price-schedule', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'priceSchedule'
    ]);

    $r->addRoute('GET', '/ajax/material-suppliers/{idSupplier:\d+}/price-lists/pdf', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'ajaxGetPriceListBySupplier'
    ]);


    $r->addRoute('PATCH', '/ajax/materials/avg-price', [
        'controller' => \App\User\Controllers\Material\PriceListController::class,
        'method'     => 'recalcAvgPrice'
    ]);


};
