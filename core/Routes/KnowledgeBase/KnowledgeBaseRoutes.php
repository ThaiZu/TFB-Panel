<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/knowledge-base/resources', [
        'controller' => \App\User\Controllers\KnowledgeBase\KnowledgeBaseResourceController::class,
        'method'     => 'overview'
    ]);

};
