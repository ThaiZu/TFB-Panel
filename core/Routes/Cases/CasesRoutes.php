<?php
use FastRoute\RouteCollector;
return function (RouteCollector $r) {
    /**
     * GET /cases  →  przekierowanie na /cases/team (główny landing helpdesk).
     */
    $r->addRoute('GET', '/cases', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'index',
    ]);
    /**
     * GET /cases/team
     * Dedykowana strona: zespół konsultantów z obszarami odpowiedzialności.
     */
    $r->addRoute('GET', '/cases/team', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'team',
    ]);
    /**
     * GET /cases/new
     * Formularz nowego zgłoszenia w module Cases.
     */
    $r->addRoute('GET', '/cases/new', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'newRequest',
    ]);
    /**
     * GET /cases/requests
     * Lista zgłoszeń bieżącego użytkownika (z modalem do podglądu szczegółów).
     */
    $r->addRoute('GET', '/cases/requests', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'requests',
    ]);
    /**
     * POST /ajax/cases — tworzy nowe zgłoszenie.
     */
    $r->addRoute('POST', '/ajax/cases', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'ajaxCreate',
    ]);
    /**
     * GET /ajax/cases — lista zgłoszeń (JSON, dla tabeli).
     */
    $r->addRoute('GET', '/ajax/cases', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'ajaxList',
    ]);
    /**
     * GET /ajax/cases/{id} — szczegóły do modala.
     */
    $r->addRoute('GET', '/ajax/cases/{id:\d+}', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'ajaxDetails',
    ]);
    /**
     * GET /ajax/cases/attachments/{id}/url — presigned URL do podglądu / pobrania pliku.
     */
    $r->addRoute('GET', '/ajax/cases/attachments/{id:\d+}/url', [
        'controller' => \App\User\Controllers\Cases\CasesController::class,
        'method'     => 'ajaxAttachmentUrl',
    ]);
};
