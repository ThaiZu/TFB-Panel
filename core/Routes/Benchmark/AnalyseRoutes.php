<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {


    $r->addRoute('GET', '/benchmarks/analysis/my-products', [
        'controller' => \App\User\Controllers\Benchmark\AnalysisController::class,
        'method' => 'myProducts'
    ]);

    $r->addRoute('GET', '/benchmarks/analysis/categories', [
        'controller' => \App\User\Controllers\Benchmark\AnalysisController::class,
        'method' => 'categories'
    ]);

    $r->addRoute('GET', '/benchmarks/analysis/competitor-comparison', [
        'controller' => \App\User\Controllers\Benchmark\AnalysisController::class,
        'method' => 'competitorComparison'
    ]);

};