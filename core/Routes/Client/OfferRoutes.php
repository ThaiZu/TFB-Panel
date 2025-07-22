<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/ajax/offers/{idOffer:\d+}/document', [
        'controller' => \App\User\Controllers\Client\OfferController::class,
        'method'     => 'getOfferDocument'
    ]);


};
