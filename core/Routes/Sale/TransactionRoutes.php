<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/transactions', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'manage'
    ]);

    $r->addRoute('GET', '/transactions/{id:\d+}', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'details'
    ]);

    $r->addRoute('GET', '/ajax/transactions', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'getTransactions'
    ]);

    $r->addRoute('PATCH', '/ajax/transactions/{id:\d+}', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'updateTransaction'
    ]);

    $r->addRoute('GET', '/ajax/transactions/{id:\d+}', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'getById'
    ]);

    $r->addRoute('GET', '/ajax/transactions/{id:\d+}/receipt', [
        'controller' => \App\User\Controllers\Sale\TransactionController::class,
        'method' => 'getReceiptPdf'
    ]);

};
