<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    $r->addRoute('GET', '/email', [
        'controller' => \App\User\Controllers\Email\EmailController::class,
        'method'     => 'email'
    ]);

};
