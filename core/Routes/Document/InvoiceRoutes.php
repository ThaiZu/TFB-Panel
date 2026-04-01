<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/ajax/invoices', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetAllInvoices'
    ]);

    $r->addRoute('GET', '/ajax/invoices/{idInvoice:\d+}', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetInvoiceData'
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



    $r->addRoute('GET', '/invoices/generated', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'generated'
    ]);
    $r->addRoute('GET', '/ajax/invoices/{idInvoice:\d+}/issued-documents', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetIssuedDocuments'
    ]);

    $r->addRoute('GET', '/ajax/clients/{idClient:\d+}/invoices', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetClientInvoices'
    ]);

    $r->addRoute('GET', '/ajax/clients/unpaid', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetClientsWithUnpaidInvoices'
    ]);

    $r->addRoute('GET', '/ajax/corrections/{id:\d+}/pdf', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGenerateCorrection'
    ]);

    $r->addRoute('GET', '/ajax/invoices/by-date', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetB2BInvoicesByDate'
    ]);

    $r->addRoute('GET', '/invoices/peppol-status', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'peppolStatusOverview'
    ]);

    $r->addRoute('GET', '/ajax/invoices/{id:\d+}/transactions', [
        'controller' => \App\User\Controllers\Document\InvoiceController::class,
        'method' => 'ajaxGetTransactions'
    ]);
};
