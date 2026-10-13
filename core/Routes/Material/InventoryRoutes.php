<?php
use App\User\Controllers\Material\InventoryController;
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/materials/inventory', [
        'controller' => InventoryController::class,
        'method' => 'overview',
    ]);
    $r->addRoute('GET', '/Inventory/material', [
        'controller' => InventoryController::class,
        'method' => 'legacyOverview',
    ]);
    $r->addRoute('PATCH', '/ajax/materials/inventory/{idMaterial:\d+}/minimum', [
        'controller' => InventoryController::class,
        'method' => 'updateMinimum',
    ]);
    $r->addRoute('PATCH', '/ajax/materials/inventory/erase', [
        'controller' => InventoryController::class,
        'method' => 'eraseInventory',
    ]);
};
