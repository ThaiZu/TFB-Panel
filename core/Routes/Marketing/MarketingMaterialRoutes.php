<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/marketing-materials', [
        'controller' => \App\User\Controllers\Marketing\MarketingMaterialController::class,
        'method'     => 'overview'
    ]);

};
