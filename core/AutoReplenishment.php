<?php
namespace App\User\Core;

/**
 * Interrupteur de la commande automatique SL Food (réassort proposé à partir du stock, de la consommation et du minimum).
 *
 * Éteint sauf si PANEL_AUTO_REPLENISHMENT=1 ou si le fichier config/auto-replenishment.enabled existe. Le déploiement
 * TEST crée ce fichier, le déploiement de production non. PANEL_AUTO_REPLENISHMENT=0 l'éteint toujours.
 * Même principe que PanelDashboard.
 */
final class AutoReplenishment
{
    public const MARKER = 'config/auto-replenishment.enabled';

    public static function enabled(?string $appMode = 'panel', ?string $root = null): bool
    {
        if ($appMode !== 'panel') return false;
        $value = getenv('PANEL_AUTO_REPLENISHMENT');
        if ($value === false) $value = $_ENV['PANEL_AUTO_REPLENISHMENT'] ?? null;
        if ($value !== null && trim((string)$value) !== '') return trim((string)$value) === '1';
        return is_file(($root ?? dirname(__DIR__)) . '/' . self::MARKER);
    }
}
