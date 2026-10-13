<?php
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    /**
     * GET /billing — strona subskrypcji (wymaga zalogowania).
     */
    $r->addRoute('GET', '/billing', [
        'controller' => \App\User\Controllers\Billing\BillingController::class,
        'method'     => 'index',
        'middleware' => ['auth'],
    ]);

    /**
     * POST /ajax/billing/checkout-session — tworzy sesję Stripe Checkout.
     */
    $r->addRoute('POST', '/ajax/billing/checkout-session', [
        'controller' => \App\User\Controllers\Billing\BillingController::class,
        'method'     => 'ajaxCheckoutSession',
        'middleware' => ['auth'],
    ]);

    /**
     * POST /ajax/billing/portal-session — tworzy sesję Stripe Customer Portal.
     */
    $r->addRoute('POST', '/ajax/billing/portal-session', [
        'controller' => \App\User\Controllers\Billing\BillingController::class,
        'method'     => 'ajaxPortalSession',
        'middleware' => ['auth'],
    ]);

    /**
     * GET /ajax/billing/status — lekki endpoint dla banera statusu licencji.
     */
    $r->addRoute('GET', '/ajax/billing/status', [
        'controller' => \App\User\Controllers\Billing\BillingController::class,
        'method'     => 'ajaxStatus',
        'middleware' => ['auth'],
    ]);
    /**
     * GET /billing/return — powrót z Stripe Checkout (reconcile + redirect).
     */
    $r->addRoute('GET', '/billing/return', [
        'controller' => \App\User\Controllers\Billing\BillingController::class,
        'method'     => 'return',
        'middleware' => ['auth'],
    ]);

};
