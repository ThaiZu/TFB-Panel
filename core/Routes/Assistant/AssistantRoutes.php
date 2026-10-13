<?php

use App\User\Controllers\Assistant\AssistantController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('POST', '/ajax/assistant/ask', [
        'controller' => AssistantController::class,
        'method' => 'ask',
    ]);
};
