<?php
namespace App\User\Core;

use GlobalRegistry;
use Twig\TwigFunction;
use Twig\TwigFilter;

class AppExtension extends \Twig\Extension\AbstractExtension
{
    private $old;

    public function __construct(array $old)
    {
        $this->old = $old;

    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('old', [$this, 'getOld']),
            new TwigFunction('is_pwa', [$this, 'isPwaMode']),
        ];
    }
    public function getFilters(): array
    {
        return [
            new TwigFilter('array_unique', [$this, 'arrayUnique']),
            new TwigFilter('unit', [$this, 'unitLabel'], ['needs_context' => true]),
        ];
    }

    public function arrayUnique($array)
    {
        if (!is_array($array)) {
            return $array;
        }
        return array_unique($array);
    }

    /** {{ material.getUnitName()|unit }} : l'unité de TF Buddy dans la langue de la page (« szt. » → « pièces »). */
    public function unitLabel(array $context, $unit): string
    {
        return UnitLabel::of($unit === null ? null : (string)$unit, $context['unitLabels'] ?? []);
    }

    public function getOld(string $key, $default = '')
    {
        return $this->old[$key] ?? $default;
    }
    public function getGlobals(): array
    {
        return ['old' => $this->old];
    }

    function isPwaMode(): bool {
        return GlobalRegistry::get('appMode') === 'pwa';
    }
}