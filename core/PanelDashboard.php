<?php
namespace App\User\Core;

/**
 * Switch of the new Panel shell (menu, top bar, sign-in taken from the shop dashboard).
 *
 * Off unless PANEL_NEW_DASHBOARD=1 or config/new-dashboard.enabled is present. The TEST deployment
 * creates that file; the production deployment does not. PANEL_NEW_DASHBOARD=0 always switches it off.
 */
final class PanelDashboard
{
    public const MARKER = 'config/new-dashboard.enabled';

    public static function enabled(?string $appMode = 'panel', ?string $root = null): bool
    {
        if ($appMode !== 'panel') return false;
        $value = getenv('PANEL_NEW_DASHBOARD');
        if ($value === false) $value = $_ENV['PANEL_NEW_DASHBOARD'] ?? null;
        if ($value !== null && trim((string)$value) !== '') return trim((string)$value) === '1';
        return is_file(($root ?? dirname(__DIR__)) . '/' . self::MARKER);
    }
}
