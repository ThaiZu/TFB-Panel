<?php
use App\User\Controllers\Production\ProductionController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/production', ['controller'=>ProductionController::class, 'method'=>'index']);
    $r->addRoute('GET', '/production/weekly-plan.pdf', ['controller'=>ProductionController::class, 'method'=>'weeklyPlanPdf']);
    $r->addRoute('POST', '/production/settings', ['controller'=>ProductionController::class, 'method'=>'saveSettings']);
    $r->addRoute('POST', '/production/resources', ['controller'=>ProductionController::class, 'method'=>'saveResources']);
    $r->addRoute('GET', '/production/events', ['controller'=>ProductionController::class, 'method'=>'events']);
    $r->addRoute('GET', '/production/physical-returns/sales', ['controller'=>ProductionController::class, 'method'=>'returnSales']);
    foreach (['plans'=>'savePlan','receipts'=>'receipt','receipts/cycle'=>'cycleReceipt','sales/retry'=>'retrySales','physical-returns'=>'physicalReturn','waste'=>'waste','closing'=>'closeDay','simulate'=>'simulate','schedule'=>'saveSchedule',
        'plans/{id:\d+}/recalculate'=>'recalculate','plans/{id:\d+}/regenerate'=>'regenerate','receipts/{id:\d+}/corrections'=>'correctReceipt','receipts/{id:\d+}/assignment'=>'assignReceipt',
        'closing/{id:\d+}/corrections'=>'correctClosing'] as $path=>$method) {
        $r->addRoute('POST','/production/'.$path,['controller'=>ProductionController::class,'method'=>$method]);
    }
};
