<?php


use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('POST', '/ajax/tracking', [
        'controller' => \App\User\Controllers\Infrastructure\Tracking\TrackingController::class,
        'method' => 'saveTrackingLogToFile'
    ]);


};