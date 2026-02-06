<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('POST', '/app-context/mode', [
        'controller' => \App\User\Controllers\Helpers\AppController::class,
        'method' => 'setAppMode'
    ]);

};