<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    #region competitors
    $r->addRoute('GET', '/benchmarks/competitors', [
        'controller' => \App\User\Controllers\Benchmark\CompetitorController::class,
        'method'     => 'overview'
    ]);

    $r->addRoute('GET', '/benchmarks/competitors/{id:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\CompetitorController::class,
        'method'     => 'single'
    ]);

    $r->addRoute('POST', '/ajax/benchmarks/competitors', [
        'controller' => \App\User\Controllers\Benchmark\CompetitorController::class,
        'method'     => 'ajaxInsert'
    ]);

    $r->addRoute('PATCH', '/ajax/benchmarks/competitors/{id:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\CompetitorController::class,
        'method'     => 'ajaxUpdate'
    ]);

    $r->addRoute('DELETE', '/ajax/benchmarks/competitors/{id:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\CompetitorController::class,
        'method'     => 'ajaxDelete'
    ]);
    #endregion

    #region observations
    $r->addRoute('GET', '/benchmarks/competitors/{id:\d+}/observations', [
        'controller' => \App\User\Controllers\Benchmark\ObservationController::class,
        'method'     => 'observationByCompetitor'
    ]);
    $r->addRoute('POST', '/ajax/benchmarks/competitors/{competitorId:\d+}/observations', [
        'controller' => \App\User\Controllers\Benchmark\ObservationController::class,
        'method'     => 'ajaxInsert'
    ]);
    $r->addRoute('GET', '/ajax/benchmarks/competitors/{competitorId:\d+}/observations/last', [
        'controller' => \App\User\Controllers\Benchmark\ObservationController::class,
        'method'     => 'ajaxGetLast'
    ]);
    $r->addRoute('DELETE', '/ajax/benchmarks/observations/{id:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\ObservationController::class,
        'method'     => 'ajaxDelete'
    ]);

    #endregion


    #region observation items
    $r->addRoute('GET', '/benchmarks/observations/{id:\d+}/items', [
        'controller' => \App\User\Controllers\Benchmark\ObservationItemController::class,
        'method'     => 'itemsByObservationId'
    ]);

    $r->addRoute('POST', '/ajax/benchmarks/competitors/{competitorId:\d+}/observations/{observationId:\d+}/items', [
        'controller' => \App\User\Controllers\Benchmark\ObservationItemController::class,
        'method'     => 'ajaxInsert'
    ]);

    $r->addRoute('PATCH', '/ajax/benchmarks/observations/{observationId:\d+}/items/{itemId:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\ObservationItemController::class,
        'method'     => 'ajaxUpdate'
    ]);

    $r->addRoute('DELETE', '/ajax/benchmarks/observations/{observationId:\d+}/items/{itemId:\d+}', [
        'controller' => \App\User\Controllers\Benchmark\ObservationItemController::class,
        'method'     => 'ajaxDelete'
    ]);
    #endregion

};
