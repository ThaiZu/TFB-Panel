<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/subrecipes', [
        'controller' => \App\User\Controllers\Product\SubrecipeController::class,
        'method' => 'manage',
    ]);

    $r->addRoute('GET', '/subrecipes/{id:\d+}/technical-sheet', [
        'controller' => \App\User\Controllers\Product\SubrecipeController::class,
        'method' => 'downloadTechnicalSheet',
    ]);
};
