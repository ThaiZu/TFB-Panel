<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('PATCH', '/ajax/materials/inventory/erase', [
        'controller' => \App\User\Controllers\Inventory::class,
        'method'     => 'eraseInventory'
    ]);

};
