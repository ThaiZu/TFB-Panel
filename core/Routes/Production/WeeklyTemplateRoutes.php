<?php
use App\User\Controllers\Production\WeeklyTemplateController;
use FastRoute\RouteCollector;
return function(RouteCollector $r):void {
    $r->addRoute('GET','/production/weekly-template',['controller'=>WeeklyTemplateController::class,'method'=>'index']);
    $r->addRoute('GET','/production/weekly-template/pdf',['controller'=>WeeklyTemplateController::class,'method'=>'pdf']);
    $r->addRoute('GET','/production/weekly-template/statistics',['controller'=>WeeklyTemplateController::class,'method'=>'statistics']);
    $r->addRoute('POST','/production/weekly-template/products/{product:\d+}',['controller'=>WeeklyTemplateController::class,'method'=>'save']);
};
