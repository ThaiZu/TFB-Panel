<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/client-orders', [
        'controller' => \App\User\Controllers\Franchise\PreparationController::class,
        'method' => 'dashboard'
    ]);

    $r->addRoute('GET', '/client-orders/manage', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'manage'
    ]);

    $r->addRoute('GET', '/client-orders/new', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'newOrder'
    ]);

    $r->addRoute('GET', '/client-orders/print/clients', ['controller' => \App\User\Controllers\Client\OrderListController::class, 'method' => 'clients']);
    $r->addRoute('GET', '/client-orders/print/products', ['controller' => \App\User\Controllers\Client\OrderListController::class, 'method' => 'products']);
    $r->addRoute('GET', '/client-orders/print/production', ['controller' => \App\User\Controllers\Client\OrderListController::class, 'method' => 'production']);

    $r->addRoute('GET', '/ajax/client-orders/{idOrder:\d+}/editor', ['controller' => \App\User\Controllers\Client\OrderController::class, 'method' => 'getEditorById']);

    $r->addRoute('GET', '/ajax/client-orders/editor-options', ['controller' => \App\User\Controllers\Client\OrderController::class, 'method' => 'editorOptions']);

    $r->addRoute('GET', '/ajax/client-orders/{idOrder:\d+}', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'getById'
    ]);

    $r->addRoute('PATCH', '/ajax/client-orders/{idOrder:\d+}', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'update'
    ]);


    $r->addRoute('DELETE', '/ajax/client-orders/{idOrder:\d+}', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'delete'
    ]);


    $r->addRoute('POST', '/ajax/client-orders', [
        'controller' => \App\User\Controllers\Client\OrderController::class,
        'method'     => 'insertOrder'
    ]);


};
