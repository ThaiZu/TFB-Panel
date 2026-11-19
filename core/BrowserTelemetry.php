<?php
/** Frontend-only diagnostics configuration. No API calls, DB reads or user data. */
namespace App\User\Core;

final class BrowserTelemetry
{
    public static function configuration(string $view): ?array
    {
        if (self::env('PANEL_TELEMETRY_ENABLED', '0') !== '1') {
            return null;
        }
        $dsn = self::env('PANEL_TELEMETRY_DSN');
        $parsed = parse_url($dsn);
        $environment = self::env('PANEL_TELEMETRY_ENVIRONMENT', 'production');
        if (strlen($dsn) > 2048 || preg_match('/[\x00-\x20\x7f]/', $dsn) || !$parsed || !isset($parsed['scheme'], $parsed['host'], $parsed['user'], $parsed['path'])
            || isset($parsed['pass']) || isset($parsed['query']) || isset($parsed['fragment'])
            || !preg_match('/^[a-f0-9]{32}$/D', $parsed['user'])
            || !preg_match('~^/[0-9]+$~D', $parsed['path'])
            || !in_array($parsed['scheme'], ['http', 'https'], true)
            || ($parsed['scheme'] !== 'https' && !in_array($environment, ['local', 'test'], true))) {
            return null;
        }
        $release = self::env('PANEL_TELEMETRY_RELEASE');
        if (!preg_match('/^[a-zA-Z0-9._@+-]{1,100}$/D', $release)
            || !in_array($environment, ['production', 'staging', 'local', 'test'], true)) {
            return null;
        }
        $module = explode('/', strtolower($view))[0];
        $screens = [
            'dashboard'=>'dashboard', 'product'=>'products', 'product-stock'=>'products',
            'material'=>'products', 'material_order'=>'orders', 'order'=>'orders', 'client_order'=>'orders',
            'client'=>'clients', 'b2c'=>'clients', 'b2b'=>'clients',
            'report'=>'reports', 'statistic'=>'reports', 'statistics'=>'reports', 'analysis'=>'reports',
            'production'=>'production', 'production-planning'=>'production', 'shop-production'=>'production',
            'shop'=>'shop', 'settings'=>'settings', 'me'=>'settings',
            'login'=>'auth', 'auth'=>'auth', 'pwa'=>'shop',
        ];
        $sample = filter_var(self::env('PANEL_TELEMETRY_SAMPLE_RATE','1'), FILTER_VALIDATE_FLOAT);
        $maxEvents = filter_var(self::env('PANEL_TELEMETRY_MAX_EVENTS','5'), FILTER_VALIDATE_INT);
        return [
            'enabled'=>true, 'dsn'=>$dsn, 'environment'=>$environment, 'release'=>$release,
            'screen'=>$screens[$module] ?? 'other',
            'view'=>preg_match('~^[a-zA-Z0-9/_-]{1,100}$~D', $view) && (is_file(__DIR__.'/../views/'.$view.'.twig') || is_file(__DIR__.'/../views/'.$view.'.view.php')) ? $view : 'other',
            'sampleRate'=>$sample === false ? 1.0 : max(0.0, min(1.0, $sample)),
            'maxEvents'=>$maxEvents === false ? 5 : max(1, min(5, $maxEvents)),
        ];
    }

    public static function assetVersion(): string
    {
        // Build-generated manifest avoids hashing a large SDK on every request.
        $manifest = __DIR__ . '/../public/assets/js/panel-telemetry-manifest.json';
        $data = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
        $version = is_array($data) ? ($data['version'] ?? '') : '';
        return preg_match('/^[a-f0-9]{12,64}$/D', $version) ? $version : '1';
    }

    public static function json(array $config): string
    {
        return json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function env(string $name, string $default=''): string
    {
        $value = getenv($name);
        return $value !== false ? $value : (string)($_ENV[$name] ?? $default);
    }
}
