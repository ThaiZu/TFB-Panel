<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('POST', '/ajax/material-suppliers/{idSupplier:\d+}/materials/{idMaterial:\d+}/packs', [
        'controller' => \App\User\Controllers\Material\SupplierController::class,
        'method'     => 'assignPack'
    ]);

    $r->addRoute('PATCH', '/ajax/material-suppliers/${idSupplier}/connection-token', [
        'controller' => \App\User\Controllers\Material\SupplierController::class,
        'method'     => 'reloadConnectionToken'
    ]);

};
