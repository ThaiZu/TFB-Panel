<?php
namespace App\User\Core;

/**
 * Switch of the new Panel shell (menu, top bar, sign-in taken from the shop dashboard).
 *
 * Off unless PANEL_NEW_DASHBOARD=1 or config/new-dashboard.enabled is present. Both deployments
 * (TEST and production) create that file. PANEL_NEW_DASHBOARD=0 always switches it off.
 */
final class PanelDashboard
{
    public const MARKER = 'config/new-dashboard.enabled';

    public static function enabled(?string $appMode = 'panel', ?string $root = null): bool
    {
        return $appMode === 'panel' && self::switchedOn($root);
    }

    /** The same screens on a phone: the application (appMode "pwa") follows the switch with its own shell. */
    public static function phone(?string $appMode, ?string $root = null): bool
    {
        return $appMode === 'pwa' && self::switchedOn($root);
    }

    /** What the phone shows instead of its previous pages: the new shell is written in French only, for one shop. */
    public static function phoneFor(?string $appMode, ?string $language, int $shop): bool
    {
        return $shop > 0 && str_starts_with(strtolower((string)$language), 'fr') && self::phone($appMode);
    }

    private static function switchedOn(?string $root): bool
    {
        $value = getenv('PANEL_NEW_DASHBOARD');
        if ($value === false) $value = $_ENV['PANEL_NEW_DASHBOARD'] ?? null;
        if ($value !== null && trim((string)$value) !== '') return trim((string)$value) === '1';
        return is_file(($root ?? dirname(__DIR__)) . '/' . self::MARKER);
    }
}
