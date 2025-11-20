<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/products/waste', [
        'controller' => \App\User\Controllers\Product\Evidence\WasteController::class,
        'method' => 'overview'
    ]);


    $r->addRoute('GET', '/ajax/products/waste-evidence/general/pdf', [
        'controller' => \App\User\Controllers\Product\Evidence\WasteController::class,
        'method' => 'ajaxGetGeneralSummaryPDF'
    ]);

    $r->addRoute('GET', '/ajax/products/waste-evidence/full/pdf', [
        'controller' => \App\User\Controllers\Product\Evidence\WasteController::class,
        'method' => 'ajaxGetFullSummaryPDF'
    ]);


};
