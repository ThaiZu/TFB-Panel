<?php
use App\User\Controllers\Employee\TeamManagementController;
use FastRoute\RouteCollector;

return function (RouteCollector $routes): void {
    $routes->addRoute('GET','/team/schedule.pdf',['controller'=>TeamManagementController::class,'method'=>'schedulePdf']);
    $routes->addRoute('GET','/team/manage',['controller'=>TeamManagementController::class,'method'=>'index']);
    $routes->addRoute('PUT','/ajax/team/employees/{id:\d+}/workstations',['controller'=>TeamManagementController::class,'method'=>'assign']);
};
