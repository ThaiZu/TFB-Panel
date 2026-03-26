<?php
use FastRoute\RouteCollector;
return function(RouteCollector $r) {
    $r->addRoute('GET', '/price-change-batches/{batchId:\d+}', [
        'controller' => \App\User\Controllers\Material\Price\PriceChangeController::class,
        'method'     => 'batchDetails'
    ]);
    $r->addRoute('POST', '/ajax/price-change-batches/{batchId:\d+}/confirm', [
        'controller' => \App\User\Controllers\Material\Price\PriceChangeController::class,
        'method'     => 'ajaxConfirmRead'
    ]);
};
