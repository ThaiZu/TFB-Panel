<?php
use App\User\Controllers\Rental\EquipmentRentalController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/equipment-rentals', ['controller'=>EquipmentRentalController::class, 'method'=>'index']);
    $r->addRoute(['GET','POST'], '/equipment-rentals/new', ['controller'=>EquipmentRentalController::class, 'method'=>'edit']);
    $r->addRoute(['GET','POST'], '/equipment-rentals/{id:\d+}/edit', ['controller'=>EquipmentRentalController::class, 'method'=>'edit']);
    $r->addRoute('POST', '/equipment-rentals/{id:\d+}/release-inspection', ['controller'=>EquipmentRentalController::class, 'method'=>'releaseInspection']);
};
