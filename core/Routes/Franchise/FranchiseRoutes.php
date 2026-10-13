<?php
use App\User\Controllers\Franchise\PreparationController;
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    foreach (['/franchise/dashboard', '/franchise/preparation'] as $legacy) {
        $r->addRoute('GET', $legacy, ['controller' => PreparationController::class, 'method' => 'redirectToHub']);
    }

    $r->addRoute('GET', '/franchise/preparation/settings', [
        'controller' => PreparationController::class, 'method' => 'settings',
    ]);
    $r->addRoute('POST', '/franchise/preparation/settings', [
        'controller' => PreparationController::class, 'method' => 'saveSettings',
    ]);
    $r->addRoute('GET', '/franchise/preparation/completion-batch', [
        'controller' => PreparationController::class, 'method' => 'batchSheet',
    ]);
    $r->addRoute('POST', '/franchise/orders/{id:\d+}/preparation-status', [
        'controller' => PreparationController::class, 'method' => 'transition',
    ]);
    $r->addRoute('GET', '/franchise/preparation/production-sheet', [
        'controller' => PreparationController::class, 'method' => 'productionSheet',
    ]);
    $r->addRoute('GET', '/franchise/orders/{id:\d+}/completion-sheet', [
        'controller' => PreparationController::class, 'method' => 'completionSheet',
    ]);
    $r->addRoute('GET', '/client-orders/settings', [
        'controller' => PreparationController::class, 'method' => 'settings',
    ]);
    $r->addRoute('POST', '/client-orders/settings', [
        'controller' => PreparationController::class, 'method' => 'saveSettings',
    ]);
    $r->addRoute('GET', '/client-orders/completion-batch', [
        'controller' => PreparationController::class, 'method' => 'batchSheet',
    ]);
    $r->addRoute('POST', '/client-orders/{id:\d+}/preparation-status', [
        'controller' => PreparationController::class, 'method' => 'transition',
    ]);
    $r->addRoute('GET', '/client-orders/production-sheet', [
        'controller' => PreparationController::class, 'method' => 'productionSheet',
    ]);
    $r->addRoute('GET', '/client-orders/route-production-sheet', [
        'controller' => PreparationController::class, 'method' => 'routeProductionSheet',
    ]);
    $r->addRoute('GET', '/client-orders/route-production-sheet/pdf', [
        'controller' => PreparationController::class, 'method' => 'routeProductionSheetPdf',
    ]);
    $r->addRoute('GET', '/client-orders/route-office-production-sheet', [
        'controller' => PreparationController::class, 'method' => 'routeOfficeProductionSheet',
    ]);
    $r->addRoute('GET', '/client-orders/route-office-production-sheet/pdf', [
        'controller' => PreparationController::class, 'method' => 'routeOfficeProductionSheetPdf',
    ]);
    $r->addRoute('GET', '/client-orders/route-office-production-list', [
        'controller' => PreparationController::class, 'method' => 'routeOfficeProductionList',
    ]);
    $r->addRoute('GET', '/client-orders/route-office-production-list/pdf', [
        'controller' => PreparationController::class, 'method' => 'routeOfficeProductionListPdf',
    ]);
    $r->addRoute('GET', '/client-orders/{id:\d+}/completion-sheet', [
        'controller' => PreparationController::class, 'method' => 'completionSheet',
    ]);
};
