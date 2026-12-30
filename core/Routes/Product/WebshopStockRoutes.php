<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Product\WebshopStockController;
return function(RouteCollector $r): void {
    $r->addRoute('GET','/products/webshop-stock',['controller'=>WebshopStockController::class,'method'=>'index']);
    $r->addRoute('POST','/products/webshop-stock/{id:\d+}',['controller'=>WebshopStockController::class,'method'=>'save']);
    $r->addRoute('POST','/products/webshop-stock/{id:\d+}/threshold',['controller'=>WebshopStockController::class,'method'=>'threshold']);
};
