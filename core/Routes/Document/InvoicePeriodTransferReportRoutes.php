<?php
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/ajax/reports/sales/monthly/invoice-period-transfers', [
        'controller' => \App\User\Controllers\Document\InvoicePeriodTransferReportController::class,
        'method' => 'monthlySummary'
    ]);

    $r->addRoute('GET', '/ajax/reports/sales/monthly/invoice-period-transfers/document', [
        'controller' => \App\User\Controllers\Document\InvoicePeriodTransferReportController::class,
        'method' => 'monthlyDocument'
    ]);
};
