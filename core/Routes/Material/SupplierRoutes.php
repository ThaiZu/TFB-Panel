<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/ajax/material-suppliers/{idSupplier:\d+}/materials/{idMaterial:\d+}/packagings', [
        'controller' => \App\User\Controllers\Material\PackController::class,
        'method'     => 'getBySupplierAndMaterial'
    ]);

    $r->addRoute('PATCH', '/ajax/material-suppliers/{idSupplier:\d+}/packagings/{idPackaging:\d+}/price', [
        'controller' => \App\User\Controllers\Material\PackController::class,
        'method'     => 'updatePrice'
    ]);

    $r->addRoute('GET', '/ajax/material-suppliers/materials/{idMaterial:\d+}', [
        'controller' => \App\User\Controllers\Material\SupplierController::class,
        'method'     => 'getByMaterial'
    ]);

    $r->addRoute('PATCH', '/ajax/supplier/{idSupplier:\d+}/packs/{idPack:\d+}', [
        'controller' => \App\User\Controllers\Material\PackController::class,
        'method'     => 'editPackSupplierConnection'
    ]);

    $r->addRoute('GET', '/material-suppliers', [
        'controller' => \App\User\Controllers\Material\SupplierController::class,
        'method'     => 'manage'
    ]);

    $r->addRoute('GET', '/material-suppliers/{idSupplier:\d+}/contacts', [
        'controller' => \App\User\Controllers\Material\SupplierContactController::class,
        'method'     => 'manage'
    ]);

    $r->addRoute('GET', '/ajax/material-suppliers/{idSupplier:\d+}/contacts', [
        'controller' => \App\User\Controllers\Material\SupplierContactController::class,
        'method'     => 'getBySupplier'
    ]);

    $r->addRoute('POST', '/ajax/material-supplier-contacts', [
        'controller' => \App\User\Controllers\Material\SupplierContactController::class,
        'method'     => 'insert'
    ]);

    $r->addRoute('PATCH', '/ajax/material-supplier-contacts/{idContact:\d+}', [
        'controller' => \App\User\Controllers\Material\SupplierContactController::class,
        'method'     => 'update'
    ]);

    $r->addRoute('DELETE', '/ajax/material-supplier-contacts/{idContact:\d+}', [
        'controller' => \App\User\Controllers\Material\SupplierContactController::class,
        'method'     => 'delete'
    ]);
};
