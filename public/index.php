<?php

use App\User\Core\App;
use App\User\Core\JwtService;
use App\User\Core\ServiceFactory;
use App\User\Middleware\AuthMiddleware;
use Dotenv\Dotenv;

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require "../core/init.php";

require_once 'vendor/autoload.php';

DEBUG ? ini_set('display_errors', 1) : ini_set('display_errors', 0);

$serviceFactory = new ServiceFactory();

$authMiddleware = new AuthMiddleware(
    $serviceFactory->createAuthService()
);

// Załaduj .env
$dotenv = Dotenv::createImmutable(__DIR__ . '/../../', null, false);
$dotenv->load();

GlobalRegistry::set('lang_code', getUserLanguage());
GlobalRegistry::set('tax_rates', explode(',', $_ENV['TAX_RATES']));
GlobalRegistry::set('currency', $_ENV['CURRENCY']);
GlobalRegistry::set('currency_symbol', $_ENV['CURRENCY_SYMBOL']);

$appMode = $_COOKIE['app_mode'] ?? 'panel';

// sanity check
if (!in_array($appMode, ['panel', 'pwa'])) {
    $appMode = 'panel';
}

GlobalRegistry::set('appMode', $appMode);

// Przechowywanie danych użytkownika w GlobalRegistry
if (isset($_COOKIE['user_access_token'])) {
    $jwtService = new JwtService();

    $loggedUser = $jwtService->getLoggedUserObj();
    GlobalRegistry::set('user', $loggedUser);
    GlobalRegistry::set('lang_code', $loggedUser->getLanguageCode());
}


$app = new App($authMiddleware);
$app->loadController();