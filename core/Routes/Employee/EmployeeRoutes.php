<?php

use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    // ─── Employee web pages ───────────────────────────────────────────────────

    $r->addRoute('GET', '/employees', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'overview',
    ]);

    $r->addRoute('GET', '/employees/new', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'create',
    ]);

    $r->addRoute('GET', '/employees/{id:\d+}', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'show',
    ]);

    $r->addRoute('GET', '/employees/{id:\d+}/edit', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'edit',
    ]);

    $r->addRoute('GET', '/employees/{id:\d+}/report', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'report',
    ]);

    $r->addRoute('GET', '/employees/{id:\d+}/report/pdf', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'reportPdf',
    ]);

    // ─── Employee competencies (read-only) ────────────────────────────────────

    $r->addRoute('GET', '/employees/{id:\d+}/competencies', [
        'controller' => \App\User\Controllers\Employee\CompetencyController::class,
        'method'     => 'employeeCompetenciesOverview',
    ]);

    // ─── Employee positions ───────────────────────────────────────────────────

    $r->addRoute('GET', '/employees/{id:\d+}/positions', [
        'controller' => \App\User\Controllers\Employee\PositionController::class,
        'method'     => 'overview',
    ]);

    $r->addRoute('GET', '/ajax/employees/phone-issues', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method' => 'phoneIssues',
    ]);

    $r->addRoute('GET', '/ajax/employees/sections', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'sections',
    ]);

    // ─── AJAX endpoints ───────────────────────────────────────────────────────

    $r->addRoute('POST', '/ajax/employees', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'ajaxInsert',
    ]);

    $r->addRoute('GET', '/ajax/employees', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'ajaxGet',
    ]);

    $r->addRoute('GET', '/ajax/employees/{id:\d+}/position-levels', [
        'controller' => \App\User\Controllers\Employee\PositionController::class,
        'method'     => 'ajaxGetPositionLevels',
    ]);

    $r->addRoute('PATCH', '/ajax/employees/{id:\d+}', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'ajaxUpdate',
    ]);

    // Zmiana statusu (soft_delete) – NIE DELETE, bo usuwanie jest wyłączone
    $r->addRoute('PATCH', '/ajax/employees/{id:\d+}/status', [
        'controller' => \App\User\Controllers\Employee\EmployeeController::class,
        'method'     => 'ajaxUpdateStatus',
    ]);

    $r->addRoute('PUT', '/ajax/employees/{id:\d+}/positions', [
        'controller' => \App\User\Controllers\Employee\PositionController::class,
        'method'     => 'ajaxAssign',
    ]);

    $r->addRoute('DELETE', '/ajax/employees/{id:\d+}/positions/{positionId:\d+}', [
        'controller' => \App\User\Controllers\Employee\PositionController::class,
        'method'     => 'ajaxUnassign',
    ]);




    $r->addRoute('GET', '/employees/schedule', [
        'controller' => \App\User\Controllers\Employee\ScheduleController::class,
        'method'     => 'show',
    ]);

    $r->addRoute('POST', '/ajax/employees/schedule', [
        'controller' => \App\User\Controllers\Employee\ScheduleController::class,
        'method'     => 'ajaxInsert',
    ]);

    $r->addRoute('PATCH', '/ajax/employees/schedule/{id:\d+}', [
        'controller' => \App\User\Controllers\Employee\ScheduleController::class,
        'method'     => 'ajaxUpdate',
    ]);

    $r->addRoute('DELETE', '/ajax/employees/schedule/{id:\d+}', [
        'controller' => \App\User\Controllers\Employee\ScheduleController::class,
        'method'     => 'ajaxDelete',
    ]);

    $r->addRoute('GET', '/ajax/employees/schedule', [
        'controller' => \App\User\Controllers\Employee\ScheduleController::class,
        'method'     => 'ajaxGet',
    ]);

    // ─── Employee evaluations (AJAX) ──────────────────────────────────────────

    $r->addRoute('GET', '/ajax/employees/evaluation-summary', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxSummaryByShop',
    ]);

    $r->addRoute('GET', '/ajax/employees/{id:\d+}/evaluations', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxListByEmployee',
    ]);

    $r->addRoute('GET', '/ajax/employees/schedule/{id:\d+}/evaluation', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxGetBySchedule',
    ]);

    $r->addRoute('POST', '/ajax/employees/schedule/{id:\d+}/evaluation', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxUpsert',
    ]);

    $r->addRoute('DELETE', '/ajax/evaluations/{id:\d+}', [
        'controller' => \App\User\Controllers\Employee\EmployeeEvaluationController::class,
        'method'     => 'ajaxDelete',
    ]);
};

