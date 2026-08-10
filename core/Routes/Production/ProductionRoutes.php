<?php


use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/ajax/production/planogram/raw/csv', [
        'controller' => \App\User\Controllers\Analysis\ProductionPlanningController::class,
        'method' => 'getRawPlanogramCSV'
    ]);
};
