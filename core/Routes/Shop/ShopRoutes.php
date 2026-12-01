<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/ajax/shops/task-reminders', ['controller'=>\App\User\Controllers\Shop\TaskReminderController::class,'method'=>'data']);
    $r->addRoute('GET', '/shops/product-label-printer', ['controller'=>\App\User\Controllers\Shop\LabelPrinterController::class,'method'=>'index']);
    $r->addRoute(['GET','PUT'], '/ajax/shops/product-label-printer', ['controller'=>\App\User\Controllers\Shop\LabelPrinterController::class,'method'=>'data']);
    $r->addRoute('GET', '/shops/devices', ['controller' => \App\User\Controllers\Shop\DeviceManagementController::class, 'method' => 'index']);
    $r->addRoute(['GET', 'PUT'], '/ajax/shops/devices', ['controller' => \App\User\Controllers\Shop\DeviceManagementController::class, 'method' => 'data']);


    $r->addRoute(['GET', 'PUT'], '/ajax/shops/product-menu-availability', [
        'controller' => \App\User\Controllers\Shop\MenuAvailabilityController::class,
        'method' => 'data',
    ]);
    $r->addRoute(['GET', 'PUT'], '/ajax/shops/combined-product-settings', [
        'controller' => \App\User\Controllers\Shop\CombinedProductSettingsController::class,
        'method' => 'data',
    ]);
    $r->addRoute('GET', '/shops/me', [
        'controller' => \App\User\Controllers\Shop\ShopController::class,
        'method' => 'currentInformation'
    ]);
    $r->addRoute('GET', '/sales/settings', [
        'controller' => \App\User\Controllers\Shop\ShopController::class,
        'method' => 'salesSettings',
    ]);

    $r->addRoute('GET', '/ajax/shops/{id:\d+}/evaluations', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxListByShop',
    ]);

};
