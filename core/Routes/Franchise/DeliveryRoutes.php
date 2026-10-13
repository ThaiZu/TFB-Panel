<?php
use App\User\Controllers\Franchise\DeliveryRouteController;
use FastRoute\RouteCollector;
return function(RouteCollector $r) {
    $r->addRoute('GET','/ajax/client-orders/delivery-routes/hub',['controller'=>DeliveryRouteController::class,'method'=>'hub']);
    $r->addRoute('GET','/ajax/client-orders/delivery-routes/google-settings',['controller'=>DeliveryRouteController::class,'method'=>'googleSettings']);
    $r->addRoute('GET','/ajax/client-orders/delivery-routes/postcodes',['controller'=>DeliveryRouteController::class,'method'=>'postcodes']);
    $r->addRoute('GET','/ajax/client-orders/delivery-routes',['controller'=>DeliveryRouteController::class,'method'=>'data']);
    $r->addRoute('POST','/ajax/client-orders/delivery-routes/{operation:wizard|preview|delete|site|site-delete|assignment|google-settings|schedule-save|schedule-delete|closure-save|closure-delete|office-site|membership|member-save}',['controller'=>DeliveryRouteController::class,'method'=>'mutate']);
    $r->addRoute('GET','/franchise/delivery-routes',['controller'=>DeliveryRouteController::class,'method'=>'index']);
    $r->addRoute('POST','/franchise/delivery-routes',['controller'=>DeliveryRouteController::class,'method'=>'save']);
    $r->addRoute('GET','/franchise/delivery-routes/print',['controller'=>DeliveryRouteController::class,'method'=>'printPlan']);
    $r->addRoute('GET','/client-orders/delivery-routes',['controller'=>DeliveryRouteController::class,'method'=>'index']);
    $r->addRoute('POST','/client-orders/delivery-routes',['controller'=>DeliveryRouteController::class,'method'=>'save']);
    $r->addRoute('GET','/client-orders/delivery-routes/print',['controller'=>DeliveryRouteController::class,'method'=>'printPlan']);
};
