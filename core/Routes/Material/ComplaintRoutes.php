<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/material-orders/{idOrder:\d+}/material/{idMaterial:\d+}/complaint', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'byOrderAndMaterial'
    ]);

    $r->addRoute('GET', '/material-complaints', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'overview'
    ]);

    $r->addRoute('GET', '/material-complaints/non-product', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'nonProduct'
    ]);

    $r->addRoute('GET', '/ajax/material-complaints/attachment/{id}/presigned-url', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'ajaxGetPresignedUrl'
    ]);

    $r->addRoute('POST', '/material-orders/{idOrder:\d+}/material/{idMaterial:\d+}/complaint', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'byOrderAndMaterial'
    ]);

    $r->addRoute('POST', '/material-complaints/non-product', [
        'controller' => \App\User\Controllers\Material\Complaint\ComplaintController::class,
        'method' => 'nonProduct'
    ]);


};
