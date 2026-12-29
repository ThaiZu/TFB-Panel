<?php
declare(strict_types=1);

namespace App\User\Core;

use RuntimeException;
use SensitiveParameter;

/**
 * The address and the password of the shop mailbox, sealed in a cookie of this device for 30 days. The server keeps neither.
 *
 * Bound to one account and one shop: a colleague who signs in on the same computer types the password again.
 * It outlives the session of the Panel, which ends every twelve hours; signing out clears it.
 * The key (32 random bytes in base64) is PANEL_MAILBOX_KEY, else the file the deployment makes on the server
 * (scripts/mailbox-key.sh); without it the mailbox does not open.
 */
final class MailboxCookie
{
    private const COOKIE = '__Secure-panel_mailbox';
    private const CONTEXT = 'panel.mailbox.v1';
    private const LIFETIME = 30 * 24 * 60 * 60;
    private const CIPHER = 'aes-256-gcm';

    /** Returns the key; never in the repository. */
    public static string $file = __DIR__ . '/../config/mailbox-key.php';
    private static bool $said = false;

    public static function available(): bool { return self::key() !== null; }

    public static function write(int $shop, int $employee, string $address, #[SensitiveParameter] string $password): void
    {
        $key = self::key() ?? throw new RuntimeException('The mailbox key is missing');
        $expires = time() + self::LIFETIME;
        $iv = random_bytes(12);
        $sealed = openssl_encrypt(json_encode([$address, $password, $expires], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, self::owner($shop, $employee), 16);
        if (!is_string($sealed)) throw new RuntimeException('Unable to seal the mailbox cookie');
        $value = rtrim(strtr(base64_encode($iv . $tag . $sealed), '+/', '-_'), '=');
        if (headers_sent() || !setcookie(self::COOKIE, $value, self::options($expires))) throw new RuntimeException('Unable to set the mailbox cookie');
        $_COOKIE[self::COOKIE] = $value;
    }

    /** @return array{address: string, password: string}|null */
    public static function read(int $shop, int $employee): ?array
    {
        $key = self::key();
        $value = $_COOKIE[self::COOKIE] ?? null;
        $bytes = $key !== null && is_string($value) ? base64_decode(strtr($value, '-_', '+/'), true) : false;
        if (!is_string($bytes) || strlen($bytes) <= 28) return null;
        $plain = openssl_decrypt(substr($bytes, 28), self::CIPHER, $key, OPENSSL_RAW_DATA, substr($bytes, 0, 12), substr($bytes, 12, 16), self::owner($shop, $employee));
        $kept = is_string($plain) ? json_decode($plain, true) : null;
        if (!is_array($kept) || count($kept) !== 3 || $kept[2] < time()) return null;
        return ['address' => $kept[0], 'password' => $kept[1]];
    }

    public static function clear(): void
    {
        setcookie(self::COOKIE, '', self::options(time() - 3600));
        unset($_COOKIE[self::COOKIE]);
    }

    private static function key(): ?string
    {
        $value = getenv('PANEL_MAILBOX_KEY');
        if ($value === false) $value = $_ENV['PANEL_MAILBOX_KEY'] ?? '';
        if (trim((string)$value) === '' && is_readable(self::$file)) $value = include self::$file;
        if (!is_scalar($value)) return null;
        $key = base64_decode(trim((string)$value), true);
        if (is_string($key) && strlen($key) === 32) return $key;
        if (trim((string)$value) !== '' && !self::$said) { self::$said = true; error_log('PANEL_MAILBOX_KEY is not 32 bytes in base64: the shop mailbox stays closed'); }
        return null;
    }

    private static function owner(int $shop, int $employee): string { return self::CONTEXT . '|' . $shop . '|' . $employee; }

    /** Only the addresses of the mailbox receive it. */
    private static function options(int $expires): array
    {
        $root = defined('ROOT') ? (string)parse_url((string)ROOT, PHP_URL_PATH) : '';
        return ['expires' => $expires, 'path' => rtrim($root, '/') . '/ajax/shop-dashboard/dashboard/boite', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict'];
    }
}
