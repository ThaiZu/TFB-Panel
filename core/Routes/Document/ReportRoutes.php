<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/reports/sales/daily', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'daily'
    ]);

    $r->addRoute('GET', '/reports/sales/monthly', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'monthly'
    ]);


    $r->addRoute('GET', '/ajax/reports/sales/daily', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailyReport'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyReport'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyReportCSV'
    ]);



};
