<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {
    $r->addRoute('GET', '/ajax/search', [
        'controller' => \App\User\Controllers\Search\SearchController::class,
        'method'     => 'ajaxSearch'
    ]);
};
