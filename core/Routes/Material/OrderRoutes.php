<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/material-suppliers/{idSupplier:\d+}/orders', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'order'
    ]);


    $r->addRoute('GET', '/ajax/material-suppliers/{idSupplier:\d+}/orderable-items', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'getMaterialListToOrder'
    ]);

    $r->addRoute('POST', '/ajax/material-suppliers/{idSupplier:\d+}/orders', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'insertOrder'
    ]);

    $r->addRoute('GET', '/ajax/supplement-orders/{idOrder:\d+}/document', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'getSupplementDocument'
    ]);

    $r->addRoute('PATCH', '/ajax/supplement-orders/{idOrder:\d+}/archive', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'ajaxArchiveSupplementOrder'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/document', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'getOrderDocument'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/supplier-fulfillment', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'ajaxGetSupplierFulfillment'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/supplier-fulfillment/documents', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'ajaxGetSupplierFulfillmentDocuments'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/supplier-fulfillment/documents/cmr/status', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'ajaxGetSupplierFulfillmentCmrStatus'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/supplier-fulfillment/documents/{documentId:\d+}', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method'     => 'getSupplierFulfillmentDocument'
    ]);

    $r->addRoute('GET', '/material-orders/pending', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'pending'
    ]);

    $r->addRoute('GET', '/material-orders/manual-open-delivery', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'manualOpenDelivery'
    ]);

    $r->addRoute('POST', '/ajax/material-orders/manual-open-delivery', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'saveManualOpenDelivery'
    ]);

    $r->addRoute('POST', '/ajax/material-orders/manual-open-suppliers/vies', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'lookupManualOpenSupplierVies'
    ]);

    $r->addRoute('POST', '/ajax/material-orders/manual-open-suppliers', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'createManualOpenSupplier'
    ]);


    $r->addRoute('GET', '/material-orders/new', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'newOrder'
    ]);

    // Commande automatique SL Food : TEST seulement, le contrôleur répond 404 quand l'interrupteur est éteint.
    $r->addRoute('GET', '/material-orders/auto', [
        'controller' => \App\User\Controllers\Material\AutoReplenishmentController::class,
        'method' => 'index'
    ]);

    $r->addRoute('GET', '/material-orders/realised', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'realised'
    ]);

    $r->addRoute('GET', '/ajax/material-orders/realised/by-material', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'ajaxGetRealisedByMaterial'
    ]);

    $r->addRoute('GET', '/material-orders/{idOrder:\d+}/delivery', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'delivery'
    ]);

    $r->addRoute('POST', '/ajax/material-orders/{idOrder:\d+}/delivery', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'saveDelivery'
    ]);

    $r->addRoute('PATCH', '/ajax/material-orders/{idOrder:\d+}', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'update'
    ]);

    $r->addRoute('POST', '/ajax/material-orders/{idOrder:\d+}/email', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'sendEmail'
    ]);

//    $r->addRoute('POST', '/ajax/material-orders/{idOrder:\d+}/send-to-production', [
//        'controller' => \App\User\Controllers\Material\OrderController::class,
//        'method' => 'sendToProduction'
//    ]);

    $r->addRoute('GET', '/ajax/material-orders/{idOrder:\d+}/proforma/presigned-url', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'getOrderProformaPresignedURL'
    ]);


//    $r->addRoute('GET', '/material-orders/{idOrder:\d+}', [
//        'controller' => \App\User\Controllers\Material\OrderController::class,
//        'method'     => 'getMaterialListToOrder'
//    ]);



    $r->addRoute('GET', '/ajax/material-deliveries/{idOrder:\d+}', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'ajaxGetDeliveredOrderSummary'
    ]);


    // Widok wizarda (strona HTML, bez /ajax/)
    $r->addRoute('GET', '/material-suppliers/{id:\d+}/orders/new', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'orderBySupplierCreator'
    ]);

    // AJAX: dane Kroku 1 (stock-minimum przefiltrowane po dostawcy)
    $r->addRoute('GET', '/ajax/material-suppliers/{id:\d+}/orders/new/items', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'ajaxGetWizardStockItems'
    ]);

    // AJAX: złóż zamówienie (Krok 4)
    $r->addRoute('POST', '/ajax/material-suppliers/{id:\d+}/orders/new', [
        'controller' => \App\User\Controllers\Material\OrderController::class,
        'method' => 'ajaxSubmitOrder'
    ]);
};
