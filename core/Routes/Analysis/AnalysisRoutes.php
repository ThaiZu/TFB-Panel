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
    // Endpoint AJAX — targety roczne dla zalogowanego sklepu
    $r->addRoute('GET', '/ajax/analysis/revenue/yearly-targets', [
        'controller' => \App\User\Controllers\Analysis\RevenueController::class,
        'method'     => 'getYearlyTargets',
    ]);
    // Iteracja 7 — widok porównawczy target vs realizacja
    $r->addRoute('GET', '/analysis/targets', [
        'controller' => \App\User\Controllers\Analysis\EvaluationController::class,
        'method'     => 'index',
    ]);
    $r->addRoute('GET', '/ajax/analysis/targets/evaluation', [
        'controller' => \App\User\Controllers\Analysis\EvaluationController::class,
        'method'     => 'getEvaluationData',
    ]);
    // Iteracja 8 — wykres roczny klientów B2B (YoY)
    $r->addRoute('GET', '/ajax/analysis/b2b/yearly', [
        'controller' => \App\User\Controllers\Analysis\EvaluationController::class,
        'method'     => 'getB2BYearlyData',
    ]);
    // Iteracja 9 — benchmark sieci (insight)
    $r->addRoute('GET', '/analysis/insights', [
        'controller' => \App\User\Controllers\Analysis\InsightController::class,
        'method'     => 'index',
    ]);
    $r->addRoute('GET', '/ajax/analysis/insights', [
        'controller' => \App\User\Controllers\Analysis\InsightController::class,
        'method'     => 'getInsightData',
    ]);
    // Iteracja 10 — dedykowany panel B2B
    $r->addRoute('GET', '/analysis/b2b', [
        'controller' => \App\User\Controllers\Analysis\B2BController::class,
        'method'     => 'index',
    ]);
    $r->addRoute('GET', '/ajax/analysis/b2b/dashboard', [
        'controller' => \App\User\Controllers\Analysis\B2BController::class,
        'method'     => 'getDashboardData',
    ]);
};
