<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/reports/sales/margin', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'margin'
    ]);
    $r->addRoute('GET', '/reports/sales/margin/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'marginCsv'
    ]);
    $r->addRoute('GET', '/Report/sales/marge', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'legacyMargin'
    ]);


    $r->addRoute('GET', '/reports/sales/daily', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'daily'
    ]);

    $r->addRoute('GET', '/reports/sales/range', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'range'
    ]);

    $r->addRoute('GET', '/reports/sales/monthly', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'monthly'
    ]);


    $r->addRoute('GET', '/ajax/reports/sales/daily/summary', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailySummary'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/summary', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlySummary'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/later-corrections', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyLaterCorrections'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/daily', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailyReport'
    ]);


    $r->addRoute('GET', '/ajax/reports/sales/daily/new', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailyReportNew'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/daily/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailyReportCSV'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyReport'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/new', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyReportNew'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getMonthlyReportCSV'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/daily/export', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailySalesExport'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/daily/export/day', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'readDailySalesExportDay'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/daily/cash-flow/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getDailyCashFlowCSV'
    ]);


    $r->addRoute('GET', '/ajax/reports/sales/cash-flow/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getCashFlowInDateRangeCSV'
    ]);



    $r->addRoute('GET', '/ajax/reports/sales/cash-flow/splitted/csv', [
        'controller' => \App\User\Controllers\Document\SalesReportController::class,
        'method' => 'getCashFlowInDateRangeCSVSplitted'
    ]);



};
