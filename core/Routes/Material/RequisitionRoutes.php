<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/materials/requisitions/new', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method' => 'newRequisition'
    ]);

    $r->addRoute('GET', '/ajax/materials/requisitions/data', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method' => 'getRequisitionData'
    ]);

    $r->addRoute('GET', '/ajax/materials/requisitions/{idRequisition:\d+}/document', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method' => 'getRequisitionDocument'
    ]);

    $r->addRoute('POST', '/ajax/materials/requisitions', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method' => 'insertRequisition'
    ]);

    $r->addRoute('GET', '/materials/requisitions/history', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method'     => 'history'
    ]);

    $r->addRoute('GET', '/materials/requisitions', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method'     => 'requisitions'
    ]);


    $r->addRoute('GET', '/materials/requisitions/{idRequisition:\d+}/convert', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method'     => 'convert'
    ]);


    $r->addRoute('GET', '/materials/requisitions/{idRequisition:\d+}/suppliers/{idSupplier:\d+}', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method'     => 'convertBySupplier'
    ]);

    $r->addRoute('POST', '/ajax/materials/requisitions/{idRequisition:\d+}/convert', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method'     => 'convertToOrder'
    ]);


    $r->addRoute('PATCH', '/ajax/materials/requisitions/{idRequisition:\d+}', [
        'controller' => \App\User\Controllers\Material\RequisitionController::class,
        'method' => 'updateRequisition'
    ]);
};