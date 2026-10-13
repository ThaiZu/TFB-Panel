<?php
namespace App\User\Core;

use RuntimeException;

/** CSRF protection limited to the new franchise forms, without changing legacy middleware. */
final class FranchiseCsrf
{
    private static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (headers_sent() || !session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax',
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'])) {
                throw new RuntimeException('Unable to start form session');
            }
        }
    }

    public static function token(): string
    {
        self::start();
        if (!isset($_SESSION['franchise_csrf']) || !is_string($_SESSION['franchise_csrf'])) {
            $_SESSION['franchise_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['franchise_csrf'];
    }

    public static function validate(mixed $token): bool
    {
        self::start();
        return is_string($token) && isset($_SESSION['franchise_csrf'])
            && is_string($_SESSION['franchise_csrf']) && hash_equals($_SESSION['franchise_csrf'], $token);
    }
}
