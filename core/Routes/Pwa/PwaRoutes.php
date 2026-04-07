<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    // ── PWA page views ─────────────────────────────────────────────────────────

    $r->addRoute('GET', '/pwa', [
        'controller' => \App\User\Controllers\Pwa\DashboardController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/schedule', [
        'controller' => \App\User\Controllers\Pwa\ScheduleController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/tasks', [
        'controller' => \App\User\Controllers\Pwa\TasksController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/shop', [
        'controller' => \App\User\Controllers\Pwa\ShopController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/me', [
        'controller' => \App\User\Controllers\Pwa\MeController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/employees', [
        'controller' => \App\User\Controllers\Pwa\EmployeesController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/pwa/employees/{id:\d+}/competencies', [
        'controller' => \App\User\Controllers\Pwa\EmployeesController::class,
        'method'     => 'competencies',
    ]);

    // ── PWA AJAX endpoints ─────────────────────────────────────────────────────

    $r->addRoute('GET', '/ajax/pwa/employees/{id:\d+}/competencies', [
        'controller' => \App\User\Controllers\Pwa\EmployeesController::class,
        'method'     => 'ajaxCompetencies',
    ]);

};
