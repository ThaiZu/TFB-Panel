<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/products/price-list', [
        'controller' => \App\User\Controllers\Product\PriceController::class,
        'method' => 'priceManage'
    ]);

    $r->addRoute('PATCH', '/ajax/products/{idProduct:\d+}/price', [
        'controller' => \App\User\Controllers\Product\PriceController::class,
        'method' => 'ajaxUpdatePrice'
    ]);

    $r->addRoute('PATCH', '/ajax/product-portions/{idProductPortion:\d+}/price', [
        'controller' => \App\User\Controllers\Product\PriceController::class,
        'method' => 'ajaxUpdatePortionPrice'
    ]);

    $r->addRoute('GET', '/ajax/products/{idProduct:\d+}/cost-breakdown', [
        'controller' => \App\User\Controllers\Product\PriceController::class,
        'method' => 'ajaxCostBreakdown'
    ]);

    $r->addRoute('POST', '/ajax/products/price-list/document', [
        'controller' => \App\User\Controllers\Product\PriceController::class,
        'method' => 'ajaxGeneratePriceListDocument'
    ]);

};
