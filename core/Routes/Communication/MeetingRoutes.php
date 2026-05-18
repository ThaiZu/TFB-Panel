<?php
use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/meetings/schedule', [
        'controller' => \App\User\Controllers\Communication\MeetingController::class,
        'method'     => 'schedule',
    ]);

    $r->addRoute('GET', '/ajax/meetings', [
        'controller' => \App\User\Controllers\Communication\MeetingController::class,
        'method'     => 'ajaxGetAll',
    ]);
};

