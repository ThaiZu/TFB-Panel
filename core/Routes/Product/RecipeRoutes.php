<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/recipes', [
        'controller' => \App\User\Controllers\Product\RecipeController::class,
        'method' => 'manage'
    ]);



};
