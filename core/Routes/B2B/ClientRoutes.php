<?php
use FastRoute\RouteCollector;

return function(RouteCollector $r) {

    // ── Widok szczegółów klienta B2B ─────────────────────────────
    $r->addRoute('GET', '/clients/{clientId:\d+}', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'details'
    ]);

    // ── Widok listy klientów B2B ────────────────────────────────
    $r->addRoute('GET', '/b2b/clients', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'index'
    ]);

    // ── AJAX: lista klientów (do lazy-load / filtrowania) ───────
    $r->addRoute('GET', '/ajax/b2b/clients', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'list'
    ]);

    // ── AJAX: klient B2B ───────
    $r->addRoute('GET', '/ajax/b2b/clients/{clientId:\d+}', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'getById'
    ]);

    // ── AJAX: pobierz profil per-sklep ──────────────────────────
    $r->addRoute('GET', '/ajax/b2b/clients/{clientId:\d+}/profile', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'getProfile'
    ]);

    // ── AJAX: upsert profilu per-sklep ──────────────────────────
    $r->addRoute('POST', '/ajax/b2b/clients/{clientId:\d+}/profile', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'saveProfile'
    ]);

    // ── AJAX: historia zamówień klienta w kontekście sklepu ──────
    // Zwraca statystyki (orders_12m, ca_12m, avg_ticket, last_order_at)
    // oraz listę ostatnich zamówień. Dane live — brak cache.
    $r->addRoute('GET', '/ajax/b2b/clients/{clientId:\d+}/orders', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'getOrders'
    ]);

    // ── AJAX: pobierz dane WYŁĄCZNIE z VIES (bez bazy lokalnej) ─────────────
    $r->addRoute('POST', '/ajax/b2b/clients/vies-fetch', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'viesFetch'
    ]);

    // ── AJAX: weryfikacja VAT w VIES ─────────────────────────────────────────
    $r->addRoute('POST', '/ajax/b2b/clients/vat-lookup', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'vatLookup'
    ]);

    // ── AJAX: utwórz nowego klienta B2B z numeru VAT ────────────────────────
    $r->addRoute('POST', '/ajax/b2b/clients', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'createFromVat'
    ]);

    // ── AJAX: aktualizacja danych podstawowych klienta B2B ───────────────────
    $r->addRoute('PATCH', '/ajax/b2b/clients/{clientId:\d+}', [
        'controller' => \App\User\Controllers\B2B\ClientController::class,
        'method'     => 'updateBasicData'
    ]);

    // ── AJAX: słowniki atrybutów (types, sectors, interests, departments) ─────
    $r->addRoute('GET', '/ajax/b2b/dictionaries', [
        'controller' => \App\User\Controllers\B2B\ClientAttributesController::class,
        'method'     => 'getDictionaries'
    ]);

    // ── AJAX: odczyt atrybutów klienta per-sklep ──────────────────────────────
    $r->addRoute('GET', '/ajax/b2b/clients/{clientId:\d+}/attributes', [
        'controller' => \App\User\Controllers\B2B\ClientAttributesController::class,
        'method'     => 'getAttributes'
    ]);

    // ── AJAX: zapis atrybutów klienta per-sklep ───────────────────────────────
    $r->addRoute('POST', '/ajax/b2b/clients/{clientId:\d+}/attributes', [
        'controller' => \App\User\Controllers\B2B\ClientAttributesController::class,
        'method'     => 'saveAttributes'
    ]);

};
