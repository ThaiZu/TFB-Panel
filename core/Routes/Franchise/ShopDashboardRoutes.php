<?php
use App\User\Controllers\Franchise\ShopDashboardController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/ajax/shop-dashboard/dashboard/{module:preparation|production}/document', ['controller' => ShopDashboardController::class, 'method' => 'document']);
    $r->addRoute(['GET', 'POST', 'PATCH', 'DELETE'], '/ajax/shop-dashboard/dashboard/{path:[a-z/-]+}', ['controller' => ShopDashboardController::class, 'method' => 'data']);
    $r->addRoute(['GET', 'POST', 'PATCH', 'DELETE'], '/ajax/shop-dashboard/exploitation/{path:[a-z/-]+}', ['controller' => ShopDashboardController::class, 'method' => 'offers']);
};
