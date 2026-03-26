<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/ajax/notifications', [
        'controller' => \App\User\Controllers\Communication\NotificationController::class,
        'method'     => 'ajaxGetNotifications'
    ]);

    $r->addRoute('POST', '/ajax/notifications/{id:\d+}/read', [
        'controller' => \App\User\Controllers\Communication\NotificationController::class,
        'method'     => 'ajaxMarkNotificationAsRead'
    ]);


    $r->addRoute('GET', '/notifications/history', [
        'controller' => \App\User\Controllers\Communication\NotificationController::class,
        'method'     => 'history'
    ]);
    $r->addRoute('GET', '/ajax/notifications/read', [
        'controller' => \App\User\Controllers\Communication\NotificationController::class,
        'method'     => 'ajaxGetReadNotifications'
    ]);

};