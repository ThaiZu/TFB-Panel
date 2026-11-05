<?php
namespace App\User\Core;

use RuntimeException;

/**
 * Cookie-backed CSRF proof: the random signing key stays in a host-only,
 * HttpOnly cookie; only its HMAC is embedded in forms or AJAX requests.
 * Login/logout discard the key. Access/refresh token rotation does not.
 * No PHP session, server-side storage or JWT secret is needed.
 */
final class FranchiseCsrf
{
    private const COOKIE = '__Host-panel_csrf';
    private const CONTEXT = 'panel.franchise.csrf.v1';
    private const COOKIE_TTL = 60 * 24 * 60 * 60;

    public static function token(): string
    {
        header('Cache-Control: private, no-store');
        $key = $_COOKIE[self::COOKIE] ?? null;
        if (!self::validKey($key)) {
            $key = bin2hex(random_bytes(32));
        }
        // Renew the cookie lifetime without changing tokens in other tabs.
        if (headers_sent() || !setcookie(self::COOKIE, $key, self::options(time() + self::COOKIE_TTL))) {
            throw new RuntimeException('Unable to set form protection cookie');
        }
        $_COOKIE[self::COOKIE] = $key;
        return self::proof($key);
    }

    public static function validate(mixed $token): bool
    {
        $key = $_COOKIE[self::COOKIE] ?? null;
        // Validation must never issue a replacement for a missing cookie.
        return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1
            && self::validKey($key) && hash_equals(self::proof($key), $token);
    }

    public static function clear(): void
    {
        if (!setcookie(self::COOKIE, '', self::options(time() - 3600))) {
            throw new RuntimeException('Unable to clear form protection cookie');
        }
        unset($_COOKIE[self::COOKIE]);
    }

    private static function validKey(mixed $key): bool
    {
        return is_string($key) && preg_match('/\A[a-f0-9]{64}\z/D', $key) === 1;
    }

    private static function proof(string $key): string
    {
        return hash_hmac('sha256', self::CONTEXT, hex2bin($key));
    }

    private static function options(int $expires): array
    {
        // __Host- requires Secure, Path=/ and no Domain. This prevents a sibling
        // subdomain from planting a known key to forge a matching form proof.
        return ['expires'=>$expires, 'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax'];
    }
}
