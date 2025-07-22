<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/stockatings/manual', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'manual'
    ]);

    $r->addRoute('GET', '/stockatings/scanner', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'scanner'
    ]);

    $r->addRoute('GET', '/stockatings/history', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'history'
    ]);

    $r->addRoute('POST', '/ajax/materials/stocktaking/verify-codes', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'verifyCodes'
    ]);

    $r->addRoute('POST', '/ajax/materials/stocktaking/accept-stocktaking/scanner', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'acceptScannerStocktaking'
    ]);

    $r->addRoute('POST', '/ajax/materials/stocktaking/accept-stocktaking/manual', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'acceptManualStocktaking'
    ]);

    $r->addRoute('GET', '/ajax/materials/stocktaking/{idStocktaking:\d+}/document', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'getStocktakingDocument'
    ]);


};
