<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/clients/b2c', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'index',
    ]);

    // Keep the old list URL as a redirect so existing bookmarks continue to work.
    $r->addRoute('GET', '/Client/b2c', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'redirectLegacyIndex',
    ]);

    // Keep the old URL as a redirect so existing bookmarks continue to work.
    $r->addRoute('GET', '/Client/b2c/new', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'redirectLegacyCreate',
    ]);
    // A form loaded immediately before deployment must not fall back to the
    // legacy /clients write path. Redirect it to the new form instead.
    $r->addRoute('POST', '/Client/b2c/new', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'redirectLegacyCreate',
    ]);
    $r->addRoute('GET', '/clients/b2c/new', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'create',
    ]);
    $r->addRoute('POST', '/ajax/b2c/clients', [
        'controller' => \App\User\Controllers\B2C\ClientController::class,
        'method' => 'store',
    ]);
};
