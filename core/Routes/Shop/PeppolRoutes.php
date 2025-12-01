<?php

use App\User\Controllers\Shop\ShopController;
use FastRoute\RouteCollector;

return function (RouteCollector $r) {


    $r->addRoute('GET', '/ajax/peppol-participants', [
        'controller' => ShopController::class,
        'method' => 'ajaxGetPeppolParticipants'
    ]);

    $r->addRoute('POST', '/ajax/peppol-participants/generate', [
        'controller' => ShopController::class,
        'method' => 'ajaxGeneratePeppolParticipants'
    ]);

    $r->addRoute('POST', '/ajax/invoices/{id:\d+}/send-by-peppol', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxSendInvoiceByPeppol'
    ]);

    $r->addRoute('POST', '/ajax/corrections/{id:\d+}/send-by-peppol', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxSendCorrectionByPeppol'
    ]);

};