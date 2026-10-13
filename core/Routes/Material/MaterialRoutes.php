<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/materials/price-list', [
        'controller' => \App\User\Controllers\Material\MaterialController::class,
        'method'     => 'priceList'
    ]);

    $r->addRoute('GET', '/materials/pricing', [
        'controller' => \App\User\Controllers\Material\MaterialController::class,
        'method'     => 'pricing'
    ]);

    $r->addRoute('GET', '/materials', [
        'controller' => \App\User\Controllers\Material\MaterialController::class,
        'method'     => 'manage'
    ]);

    $r->addRoute('GET', '/materials/{idMaterial:\d+}/price-history', [
        'controller' => \App\User\Controllers\Material\MaterialController::class,
        'method'     => 'priceHistory'
    ]);

    $r->addRoute('GET', '/ajax/materials/{idMaterial:\d+}/packs', [
        'controller' => \App\User\Controllers\Material\PackController::class,
        'method'     => 'getPacksPossibleToSaleInShopByMaterial'
    ]);


};
