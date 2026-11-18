<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Product\StockController;
return function(RouteCollector $r): void {
    $r->addRoute('GET','/products/stock/movements/export',['controller'=>StockController::class,'method'=>'exportMovements']);
    $r->addRoute('GET','/products/stock/movements',['controller'=>StockController::class,'method'=>'movements']);
    $r->addRoute('GET','/products/stock',['controller'=>StockController::class,'method'=>'index']);
    $r->addRoute('POST','/products/stock/{id:\d+}',['controller'=>StockController::class,'method'=>'save']);
    $r->addRoute('GET','/products/stock/{id:\d+}',['controller'=>StockController::class,'method'=>'read']);
};
