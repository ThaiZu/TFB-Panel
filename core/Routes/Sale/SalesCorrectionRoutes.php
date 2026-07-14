<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/sales-corrections', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'index',
    ]);

    $r->addRoute('GET', '/transactions/{id:\d+}/corrections/new', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'createForm',
    ]);

    $r->addRoute('GET', '/sales-corrections/{id:\d+}', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'details',
    ]);

    $r->addRoute('GET', '/ajax/transactions/{id:\d+}/correction-state', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'transactionState',
    ]);

    $r->addRoute('POST', '/ajax/transactions/{id:\d+}/corrections', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'create',
    ]);

    $r->addRoute('POST', '/ajax/sales-corrections/{id:\d+}/cancel', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'cancel',
    ]);

    $r->addRoute('GET', '/ajax/sales-corrections/{id:\d+}/document', [
        'controller' => \App\User\Controllers\Sale\SalesCorrectionController::class,
        'method' => 'document',
    ]);
};
