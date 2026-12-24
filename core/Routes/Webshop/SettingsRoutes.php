<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Webshop\SettingsController;
return function(RouteCollector $r):void{
    $r->addRoute('GET','/webshop/settings',['controller'=>SettingsController::class,'method'=>'index']);
    $r->addRoute(['GET','POST'],'/ajax/webshop/settings',['controller'=>SettingsController::class,'method'=>'data']);
    $r->addRoute(['GET','POST'],'/ajax/webshop/pickup-cutoffs',['controller'=>SettingsController::class,'method'=>'pickupCutoffs']);
    $r->addRoute(['PUT','DELETE'],'/ajax/webshop/pickup-cutoffs/{id:\d+}',['controller'=>SettingsController::class,'method'=>'pickupCutoffs']);
    $r->addRoute('GET','/ajax/webshop/products',['controller'=>SettingsController::class,'method'=>'products']);
    $r->addRoute('PUT','/ajax/webshop/products/{id:\d+}',['controller'=>SettingsController::class,'method'=>'products']);
    $r->addRoute(['GET','PUT'],'/ajax/webshop/weekday-discounts',['controller'=>SettingsController::class,'method'=>'weekdayDiscounts']);
    $r->addRoute(['GET','POST','PUT'],'/ajax/webshop/mail-settings',['controller'=>SettingsController::class,'method'=>'mail']);
};
