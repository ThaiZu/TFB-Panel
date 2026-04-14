<?php
use FastRoute\RouteCollector;
return function (RouteCollector $r) {
    // Widok główny dashboardu przychodów
    $r->addRoute('GET', '/analysis/revenue', [
        'controller' => \App\User\Controllers\Analysis\RevenueController::class,
        'method'     => 'dashboard',
    ]);
    // Endpoint AJAX — dane miesięczne (bieżący zakres + N-1)
    $r->addRoute('POST', '/ajax/analysis/revenue/monthly-data', [
        'controller' => \App\User\Controllers\Analysis\RevenueController::class,
        'method'     => 'getMonthlyData',
    ]);
};
