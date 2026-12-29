<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/**
 * What was already read from TF Buddy for a shop, so that a month or a year is not read day by day again.
 *
 * Private files of the server: figures only, never a client's name. A file that cannot be written is only a slower page.
 */
final class ReadingStore
{
    private const LIFETIME = 40 * 86400;

    public static function get(string $key, int $maxAge): mixed
    {
        $file = self::file($key);
        clearstatcache(true, $file);
        $written = @filemtime($file);
        if ($written === false || $written < time() - $maxAge) return null;
        $bytes = @file_get_contents($file);
        $kept = is_string($bytes) ? json_decode((string) @gzuncompress($bytes), true) : null;
        return is_array($kept) ? $kept['v'] ?? null : null;
    }

    public static function put(string $key, mixed $value): void
    {
        $directory = self::directory();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) return;
        if (random_int(1, 400) === 1) self::purge($directory);
        // tempnam() creates the file readable by its owner only; the rename is atomic for the readers.
        $temporary = @tempnam($directory, 'new');
        if ($temporary === false) return;
        $bytes = gzcompress((string) json_encode(['v' => $value], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION));
        if (@file_put_contents($temporary, $bytes) !== strlen($bytes) || !@rename($temporary, self::file($key))) @unlink($temporary);
    }

    /** Recheck the cache inside the lock. A slow or unwritable cache must not block a request indefinitely. */
    public static function sharedRead(string $key, callable $read, ?int $waitSeconds = null): array
    {
        $directory = self::directory();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) return $read();
        // A bounded set of stable locks, independent of the number of reporting periods.
        $file = $directory . '/' . substr(basename(self::file($key)), 0, 3) . '.lock';
        $lock = @fopen($file, 'c');
        if (!$lock) return $read();
        try {
            $until = microtime(true) + ($waitSeconds ?? 8);
            while (!flock($lock, LOCK_EX | LOCK_NB)) {
                // A bounded monthly read must not start a duplicate export after a timeout.
                if (microtime(true) >= $until) return $waitSeconds === null ? $read() : [];
                usleep(50000);
            }
            return $read();
        } finally {
            fclose($lock);
        }
    }

    private static function purge(string $directory): void
    {
        foreach (glob($directory . '/*') ?: [] as $file) {
            if (!str_ends_with($file, '.lock') && is_file($file) && (int) @filemtime($file) < time() - self::LIFETIME) @unlink($file);
        }
    }

    private static function directory(): string { return sys_get_temp_dir() . '/tfb-panel-shop-readings'; }

    /** One account never sees what another one read; the test server and production never share a reading. */
    private static function file(string $key): string
    {
        // The attempts at a password are counted whatever the language of the page.
        $language = class_exists(\GlobalRegistry::class) && !str_starts_with($key, 'mailbox-attempts:') ? \GlobalRegistry::get('lang_code') : '';
        return self::directory() . '/' . hash('sha256', API_BASE_URL . '|' . ShopDashboard::employee() . '|' . $language . '|' . $key);
    }
}
