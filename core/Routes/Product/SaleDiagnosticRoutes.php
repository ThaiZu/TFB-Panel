<?php
return function(\FastRoute\RouteCollector $r):void{
    $r->addRoute('GET','/products/sale-diagnostics',['controller'=>\App\User\Controllers\Product\SaleDiagnosticController::class,'method'=>'index']);
    $r->addRoute('GET','/ajax/products/{id:\d+}/sale-diagnostics',['controller'=>\App\User\Controllers\Product\SaleDiagnosticController::class,'method'=>'detail']);
};
