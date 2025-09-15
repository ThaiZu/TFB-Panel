<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/stocktakings/manual', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'manual'
    ]);

    $r->addRoute('GET', '/stocktakings/scanner', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'scanner'
    ]);

    $r->addRoute('GET', '/stocktakings/history', [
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


    $r->addRoute('POST', '/ajax/stocktakings/revert-last', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'ajaxRevertLastStocktaking'
    ]);

    $r->addRoute('GET', '/stocktakings/{idStocktaking:\d+}/edit/scanner', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'editStocktakingByScanner'
    ]);

    $r->addRoute('PATCH', '/ajax/stocktakings/{idStocktaking:\d+}/scanner', [
        'controller' => \App\User\Controllers\Material\StocktakingController::class,
        'method'     => 'ajaxEditStocktakingByScanner'
    ]);



};
