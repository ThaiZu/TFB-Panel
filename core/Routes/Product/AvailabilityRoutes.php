<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/product-availability-periods', [
        'controller' => \App\User\Controllers\Product\AvailabilityPeriodController::class,
        'method' => 'overview'
    ]);

    $r->addRoute('GET', '/ajax/product-availability-periods/{idPeriod:\d+}/products/document', [
        'controller' => \App\User\Controllers\Product\AvailabilityPeriodController::class,
        'method'     => 'ajaxGenerateDocumentForProductsByPeriod'
    ]);

    $r->addRoute('POST', '/ajax/product-availability-periods/products/document', [
        'controller' => \App\User\Controllers\Product\AvailabilityPeriodController::class,
        'method'     => 'ajaxGenerateBulkDocumentForProductsByPeriod'
    ]);
};
