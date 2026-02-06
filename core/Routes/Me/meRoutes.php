<?php

use App\User\Controllers\Me\ProfileController;
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/me', [
        'controller' => ProfileController::class,
        'method'     => 'overview'
    ]);

};
