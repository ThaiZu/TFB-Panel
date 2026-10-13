<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Webshop\DeliveryInterestController;
return function(RouteCollector $r):void {
    $r->addRoute('GET','/webshop/delivery-interests',['controller'=>DeliveryInterestController::class,'method'=>'index']);
    $r->addRoute(['GET','PATCH'],'/ajax/webshop/delivery-interests',['controller'=>DeliveryInterestController::class,'method'=>'data']);
};
