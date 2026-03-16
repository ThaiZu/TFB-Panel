<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    // Web pages
    $r->addRoute('GET', '/demands', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/demands/{id:\d+}', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'show',
    ]);

    // Form POST handlers
    $r->addRoute('POST', '/demands/social-media', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'createSocialMedia',
    ]);

    $r->addRoute('POST', '/demands/new-product', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'createNewProduct',
    ]);

    $r->addRoute('POST', '/demands/saas-dev', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'createSaasDev',
    ]);

    // AJAX endpoints
    $r->addRoute('GET', '/ajax/demands', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'ajaxList',
    ]);

    $r->addRoute('POST', '/ajax/demands/{id:\d+}/status', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'ajaxUpdateStatus',
    ]);

    $r->addRoute('POST', '/ajax/demands/{id:\d+}/comment', [
        'controller' => \App\User\Controllers\Demands\DemandController::class,
        'method'     => 'ajaxAddComment',
    ]);
};
