<?php
use App\User\Controllers\Office\OfficeController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/offices', ['controller' => OfficeController::class, 'method' => 'index']);
    $r->addRoute('GET', '/offices/{id:\d+}/catalog', ['controller' => OfficeController::class, 'method' => 'catalog']);
    $r->addRoute('GET', '/offices/{id:\d+}/offers', ['controller' => OfficeController::class, 'method' => 'offers']);
    $r->addRoute('GET', '/offices/{id:\d+}/members', ['controller' => OfficeController::class, 'method' => 'members']);
    $r->addRoute(['GET','POST'], '/ajax/offices', ['controller' => OfficeController::class, 'method' => 'data']);
    $r->addRoute('GET', '/ajax/offices/{id:\d+}/print-batches/{batch:[1-9][0-9]{0,19}}/pdf', ['controller' => OfficeController::class, 'method' => 'savedPrint']);
    foreach (['poster','cards'] as $kind) $r->addRoute('POST', '/ajax/offices/{id:\d+}/'.$kind, ['controller' => OfficeController::class, 'method' => $kind]);
    $r->addRoute('POST', '/ajax/offices/{id:\d+}/brochure', ['controller' => OfficeController::class, 'method' => 'brochure']);
    $r->addRoute(['GET','POST','PATCH','PUT','DELETE'], '/ajax/offices{path:/.*}', ['controller' => OfficeController::class, 'method' => 'data']);
};
