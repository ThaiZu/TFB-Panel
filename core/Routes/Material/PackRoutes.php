<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('POST', '/ajax/packs', [
        'controller' => \App\User\Controllers\Material\PackController::class,
        'method'     => 'newPack'
    ]);

};
