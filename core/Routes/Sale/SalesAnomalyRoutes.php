<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/sales-anomalies', [
        'controller' => \App\User\Controllers\Sale\SalesAnomalyController::class,
        'method' => 'index',
    ]);

    $r->addRoute('GET', '/ajax/sales-anomalies/report.pdf', [
        'controller' => \App\User\Controllers\Sale\SalesAnomalyController::class,
        'method' => 'downloadReportPdf',
    ]);

    $r->addRoute('GET', '/sales-anomalies/{id:\d+}', [
        'controller' => \App\User\Controllers\Sale\SalesAnomalyController::class,
        'method' => 'details',
    ]);

    $r->addRoute('POST', '/ajax/sales-anomalies/detect', [
        'controller' => \App\User\Controllers\Sale\SalesAnomalyController::class,
        'method' => 'detect',
    ]);

    $r->addRoute('PATCH', '/ajax/sales-anomalies/{id:\d+}/status', [
        'controller' => \App\User\Controllers\Sale\SalesAnomalyController::class,
        'method' => 'updateStatus',
    ]);
};
