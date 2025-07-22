<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/client-orders', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'manage'
    ]);


};
