<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {
    $r->addRoute('GET', '/email-templates/invoice', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'invoice'
    ]);

    $r->addRoute('GET', '/email-templates/offer', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'offer'
    ]);
    $r->addRoute('GET', '/email-templates/material-order', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'materialOrder'
    ]);
    $r->addRoute('GET', '/email-templates/soft-payment-reminder', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'softPaymentReminder'
    ]);
    $r->addRoute('GET', '/email-templates/hard-payment-reminder', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'hardPaymentReminder'
    ]);


    $r->addRoute('PATCH', '/ajax/email-templates/{idTemplate:\d+}', [
        'controller' => \App\User\Controllers\Email\TemplateController::class,
        'method'     => 'updateTemplate'
    ]);
};
