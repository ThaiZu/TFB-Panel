<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/ajax/invoices/{idInvoice:\d+}', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'getInvoiceDocument'
    ]);

    $r->addRoute('POST', '/ajax/invoices/deferrals', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'generateInvoiceFromDeferral'
    ]);

    $r->addRoute('PATCH', '/ajax/invoices/{id:\d+}', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxUpdateInvoice'
    ]);

    $r->addRoute('POST', '/ajax/client/{idClient:\d+}/invoices/reminders/soft', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'sendSoftPaymentReminder'
    ]);

    $r->addRoute('POST', '/ajax/client/{idClient:\d+}/invoices/reminders/hard', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'sendHardPaymentReminder'
    ]);

    $r->addRoute('GET', '/invoices/{idInvoice:\d+}/credit-note', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'creditNoteCreator'
    ]);

    $r->addRoute('GET', '/ajax/invoices/{idInvoice:\d+}/pdf', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGenerateInvoice'
    ]);

    $r->addRoute('POST', '/ajax/invoices/{idInvoice:\d+}/corrections', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxSaveInvoiceCorrection'
    ]);
};
