<?php

use App\User\Controllers\Production\ProductionReconciliationController;
use FastRoute\RouteCollector;

return static function (RouteCollector $routes): void {
    $path = '/production/reconciliation';
    $routes->addRoute('GET', $path, ['controller' => ProductionReconciliationController::class, 'method' => 'index']);
    $routes->addRoute('GET', '/ajax' . $path, ['controller' => ProductionReconciliationController::class, 'method' => 'data']);
    $routes->addRoute('POST', '/ajax' . $path . '/approve', ['controller' => ProductionReconciliationController::class, 'method' => 'approve']);
};
