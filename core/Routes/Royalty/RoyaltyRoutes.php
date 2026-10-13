<?php
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/royalties', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'index',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('GET', '/royalties/invoices/{id:\d+}', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'show',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('GET', '/royalties/invoices/{id:\d+}/pdf', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'downloadPdf',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('POST', '/royalties/invoices/{id:\d+}/pay', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'pay',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('GET', '/royalties/invoices/{id:\d+}/return', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'paymentReturn',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('POST', '/royalties/invoices/{id:\d+}/refresh-payment', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyController::class,
        'method'     => 'refreshPaymentStatus',
        'middleware' => ['auth'],
    ]);

    $r->addRoute('GET', '/ajax/royalties/status', [
        'controller' => \App\User\Controllers\Royalty\RoyaltyStatusController::class,
        'method'     => 'ajaxStatus',
        'middleware' => ['auth'],
    ]);
};
