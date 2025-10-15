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

};
