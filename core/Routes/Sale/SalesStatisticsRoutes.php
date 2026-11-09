<?php
use FastRoute\RouteCollector;
use App\User\Controllers\Statistics\SalesStatisticsController;

return function (RouteCollector $r) {
    $controller = SalesStatisticsController::class;
    $r->addRoute('GET', '/statistics/sales', ['controller'=>$controller, 'method'=>'index']);
    $r->addRoute('GET', '/Statistic/sales', ['controller'=>$controller, 'method'=>'legacy']);
    foreach (['products','comparison','employees','hourly','summary'] as $method) {
        $r->addRoute('GET', '/ajax/statistics/sales/{date:\d{4}-\d{2}-\d{2}}/' . $method, ['controller'=>$controller, 'method'=>$method]);
    }
    // Keep bookmarked legacy JSON URLs working through the same validated handlers.
    foreach (['getProductGroupSalesStats'=>'products','getGeneralSalesStats'=>'comparison','getEmployeeSalesStats'=>'employees','getHourlyDistribution'=>'hourly','getDailySummaryComparation'=>'summary'] as $legacy=>$method) {
        $r->addRoute('GET', '/Statistic/' . $legacy . '/{date:\d{4}-\d{2}-\d{2}}', ['controller'=>$controller, 'method'=>$method]);
    }
};
