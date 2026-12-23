<?php

namespace App\User\Core;

/**
 * Les unités viennent de TF Buddy en polonais (« szt. », « opak. »…) : on les affiche dans la langue du Panel.
 * Les textes sont dans page_components.json (clés unit_*) ; kg, g, l, ml et toute unité inconnue restent tels quels.
 */
final class UnitLabel
{
    /** Écriture de TF Buddy (minuscules, sans point final) → clé de texte. */
    public const ALIASES = [
        'szt' => 'unit_szt', 'sztuk' => 'unit_szt', 'sztuka' => 'unit_szt', 'sztuki' => 'unit_szt',
        'opak' => 'unit_opak', 'op' => 'unit_opak', 'opakowanie' => 'unit_opak',
        'kpl' => 'unit_kpl', 'komplet' => 'unit_kpl',
        'para' => 'unit_para', 'par' => 'unit_para', 'pary' => 'unit_para',
        'but' => 'unit_but', 'butelka' => 'unit_but', 'butelki' => 'unit_but',
        'kart' => 'unit_kart', 'karton' => 'unit_kart', 'kartony' => 'unit_kart',
        'worek' => 'unit_worek', 'wor' => 'unit_worek', 'worki' => 'unit_worek',
        'rolka' => 'unit_rolka', 'rol' => 'unit_rolka', 'rolki' => 'unit_rolka',
        'szczypta' => 'unit_szczypta', 'plaster' => 'unit_plaster', 'plastry' => 'unit_plaster',
    ];

    /** Écriture de TF Buddy → libellé traduit, pour la page (Twig, PHP et window.panelUnits en JS). */
    public static function labels(array $translations): array
    {
        $labels = [];
        foreach (self::ALIASES as $alias => $key) {
            if (isset($translations[$key]) && is_string($translations[$key]) && $translations[$key] !== '') {
                $labels[$alias] = $translations[$key];
            }
        }
        return $labels;
    }

    public static function key(?string $unit): string
    {
        return rtrim(mb_strtolower(trim((string)$unit)), '.');
    }

    /** Le libellé d'une unité de TF Buddy dans la langue de la page ; inconnue, elle reste telle quelle. */
    public static function of(?string $unit, array $labels): string
    {
        return $labels[self::key($unit)] ?? (string)$unit;
    }
}
