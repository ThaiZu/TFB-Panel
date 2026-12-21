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

    $r->addRoute('GET', '/ajax/invoices/{id:\d+}/delivery-channel', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxInvoiceDeliveryChannel'
    ]);

    $r->addRoute('GET', '/ajax/invoices/{id:\d+}/peppol-history', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxPeppolHistory'
    ]);
    $r->addRoute('GET', '/ajax/invoices/{id:\d+}/peppol-history/{attempt:\d+}/xml', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'downloadPeppolXml'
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