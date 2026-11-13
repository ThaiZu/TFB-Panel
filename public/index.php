<?php

use App\User\Core\App;
use App\User\Core\JwtService;
use App\User\Core\ServiceFactory;
use App\User\Middleware\AuthMiddleware;
//use Dotenv\Dotenv;


require "../core/init.php";

require_once 'vendor/autoload.php';

DEBUG ? ini_set('display_errors', 1) : ini_set('display_errors', 0);

$serviceFactory = new ServiceFactory();

$authMiddleware = new AuthMiddleware(
    $serviceFactory->createAuthService(),
    $serviceFactory->getApiClient()
);

// Zaladuj .env
//$dotenv = Dotenv::createImmutable(__DIR__ . '/../../', null, false);
//$dotenv->load();

GlobalRegistry::set('lang_code', getUserLanguage());
GlobalRegistry::set('tax_rates', explode(',', $_ENV['TAX_RATES']));
GlobalRegistry::set('currency', $_ENV['CURRENCY']);
GlobalRegistry::set('currency_symbol', $_ENV['CURRENCY_SYMBOL']);

// ── Detekcja trybu aplikacji ──────────────────────────────────────────────────
// Priorytet: 1) cookie app_mode (swiadomy wybor uzytkownika)
//            2) User-Agent (pierwsza wizyta - auto-detekcja urzadzenia)
function detectMobileDevice(): bool {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile|Tablet/i', $ua);
}

if (isset($_COOKIE['app_mode']) && in_array($_COOKIE['app_mode'], ['panel', 'pwa'])) {
    $appMode = $_COOKIE['app_mode'];
} else {
    // Brak cookie - ustaw na podstawie UA i zapisz cookie
    $appMode = detectMobileDevice() ? 'pwa' : 'panel';
    $secure  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
               || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    setcookie('app_mode', $appMode, [
        'expires'  => time() + (30 * 24 * 60 * 60),
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
}

// Jezeli URI to /pwa/*, wymus tryb pwa niezaleznie od cookie
// i zaktualizuj cookie, zeby kolejne requesty (np. redirect do Auth) tez wiedzialy o trybie
$_uri = '/' . trim($_GET['url'] ?? '', '/');
if (str_starts_with($_uri, '/pwa')) {
    $appMode = 'pwa';
    if (($_COOKIE['app_mode'] ?? '') !== 'pwa') {
        $_pwa_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                     || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        setcookie('app_mode', 'pwa', [
            'expires'  => time() + (30 * 24 * 60 * 60),
            'path'     => '/',
            'secure'   => $_pwa_secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['app_mode'] = 'pwa'; // zaktualizuj dla biezacego requestu
    }
}

GlobalRegistry::set('appMode', $appMode);

// Przechowywanie danych uzytkownika w GlobalRegistry
if (isset($_COOKIE['user_access_token'])) {
    $jwtService = new JwtService();

    $loggedUser = $jwtService->getLoggedUserObj();
    GlobalRegistry::set('user', $loggedUser);
    if ($loggedUser) GlobalRegistry::set('lang_code', $loggedUser->getLanguageCode());
}

$app = new App($authMiddleware);
$app->loadController();