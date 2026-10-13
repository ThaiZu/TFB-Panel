<?php
use FastRoute\RouteCollector;
return function (RouteCollector $r) {
    $r->addRoute("GET", "/analysis/revenue", [
        "controller" => \App\User\Controllers\Analysis\RevenueController::class,
        "method"     => "dashboard",
    ]);
    $r->addRoute("POST", "/ajax/analysis/revenue/monthly-data", [
        "controller" => \App\User\Controllers\Analysis\RevenueController::class,
        "method"     => "getMonthlyData",
    ]);
    $r->addRoute("GET", "/ajax/analysis/revenue/yearly-targets", [
        "controller" => \App\User\Controllers\Analysis\RevenueController::class,
        "method"     => "getYearlyTargets",
    ]);
    $r->addRoute("GET", "/analysis/targets", [
        "controller" => \App\User\Controllers\Analysis\EvaluationController::class,
        "method"     => "index",
    ]);
    $r->addRoute("GET", "/ajax/analysis/targets/evaluation", [
        "controller" => \App\User\Controllers\Analysis\EvaluationController::class,
        "method"     => "getEvaluationData",
    ]);
    $r->addRoute("GET", "/ajax/analysis/b2b/yearly", [
        "controller" => \App\User\Controllers\Analysis\EvaluationController::class,
        "method"     => "getB2BYearlyData",
    ]);
    $r->addRoute("GET", "/analysis/insights", [
        "controller" => \App\User\Controllers\Analysis\InsightController::class,
        "method"     => "index",
    ]);
    $r->addRoute("GET", "/ajax/analysis/insights", [
        "controller" => \App\User\Controllers\Analysis\InsightController::class,
        "method"     => "getInsightData",
    ]);
    $r->addRoute("GET", "/analysis/b2b", [
        "controller" => \App\User\Controllers\Analysis\B2BController::class,
        "method"     => "index",
    ]);
    $r->addRoute("GET", "/ajax/analysis/b2b/dashboard", [
        "controller" => \App\User\Controllers\Analysis\B2BController::class,
        "method"     => "getDashboardData",
    ]);
    $r->addRoute("GET", "/analysis/production-planning", [
        "controller" => \App\User\Controllers\Analysis\ProductionPlanningController::class,
        "method"     => "index",
    ]);
    $r->addRoute("GET", "/analysis/production-planning/products/pdf", [
        "controller" => \App\User\Controllers\Analysis\ProductionPlanningController::class,
        "method"     => "downloadProductsPdf",
    ]);
};
