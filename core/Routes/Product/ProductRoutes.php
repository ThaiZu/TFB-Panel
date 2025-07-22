<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/products', [
        'controller' => \App\User\Controllers\Product\ProductController::class,
        'method' => 'manage'
    ]);

    $r->addRoute('GET', '/ajax/products/allergens/document', [
        'controller' => \App\User\Controllers\Product\ProductController::class,
        'method' => 'getAllergensDocument'
    ]);


    $r->addRoute('POST', '/ajax/recipes/recalculate', [
        'controller' => \App\User\Controllers\Product\RecipeController::class,
        'method' => 'recalculateRecipes'
    ]);



};
