<?php

use App\User\Controllers\Me\ProfileController;
use FastRoute\RouteCollector;

return function(RouteCollector $r) {
    $r->addRoute('POST', '/me/settings', ['controller'=>ProfileController::class,'method'=>'saveSettings']);
    $r->addRoute('POST', '/me/pin', ['controller'=>ProfileController::class,'method'=>'changePin']);
    $r->addRoute('POST', '/ajax/me/pin', ['controller'=>ProfileController::class,'method'=>'changePinJson']);

    $r->addRoute('GET', '/me', [
        'controller' => ProfileController::class,
        'method'     => 'overview'
    ]);

};
