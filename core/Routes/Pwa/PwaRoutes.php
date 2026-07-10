<?php
use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    // ── PWA auth ─────────────────────────────────────────────────────────────
    $r->addRoute(['GET', 'POST'], '/pwa/login', [
        'controller' => \App\User\Controllers\Pwa\PwaAuthController::class,
        'method'     => 'index',
    ]);

    // ── PWA page views ────────────────────────────────────────────────────────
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

    $r->addRoute('GET', '/pwa/employees/{id:\\d+}/competencies', [
        'controller' => \App\User\Controllers\Pwa\EmployeesController::class,
        'method'     => 'competencies',
    ]);

    $r->addRoute('GET', '/pwa/notifications', [
        'controller' => \App\User\Controllers\Pwa\NotificationsController::class,
        'method'     => 'index',
    ]);

    // ── PWA AJAX endpoints ────────────────────────────────────────────────────
    $r->addRoute('GET', '/ajax/pwa/dashboard/summary', [
        'controller' => \App\User\Controllers\Pwa\DashboardController::class,
        'method'     => 'ajaxSummary',
    ]);

    $r->addRoute('GET', '/ajax/pwa/dashboard/alerts', [
        'controller' => \App\User\Controllers\Pwa\DashboardController::class,
        'method'     => 'ajaxAlerts',
    ]);

    $r->addRoute('GET', '/ajax/pwa/tasks', [
        'controller' => \App\User\Controllers\Pwa\TasksController::class,
        'method'     => 'ajaxTasks',
    ]);

    $r->addRoute('GET', '/ajax/pwa/employees/{id:\\d+}/competencies', [
        'controller' => \App\User\Controllers\Pwa\EmployeesController::class,
        'method'     => 'ajaxCompetencies',
    ]);


    $r->addRoute('GET', '/pwa/insight', [
        'controller' => \App\User\Controllers\Pwa\InsightController::class,
        'method'     => 'index',
    ]);
};