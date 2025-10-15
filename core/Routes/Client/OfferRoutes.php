<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/ajax/offers/{idOffer:\d+}/document', [
        'controller' => \App\User\Controllers\Client\OfferController::class,
        'method'     => 'getOfferDocument'
    ]);

    $r->addRoute('GET', '/client-offers/new', [
        'controller' => \App\User\Controllers\Client\OfferController::class,
        'method'     => 'newOffer'
    ]);

    $r->addRoute('POST', '/ajax/client-offers/new', [
        'controller' => \App\User\Controllers\Client\OfferController::class,
        'method'     => 'insertOffer'
    ]);

    $r->addRoute('POST', '/ajax/client-offers/{idOffer:\d+}/convert-to-order', [
        'controller' => \App\User\Controllers\Client\OfferController::class,
        'method'     => 'convertToOrder'
    ]);


};
