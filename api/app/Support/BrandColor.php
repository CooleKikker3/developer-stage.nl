<?php

namespace App\Support;

use Filament\Support\Colors\Color;

/**
 * Accentkleur van de site (limoen #c8f169, zie --accent in web/src/assets/main.css) als kleurreeks voor Filament.
 *
 * Filament maakt knoppen van tint 600 met witte tekst, of tint 400 met donkere tekst als wit onleesbaar is.
 * Met Color::hex() werd de knop olijfgroen; daarom zijn 400 t/m 600 hier de felle limoen van de kaart,
 * zodat knoppen limoen worden met donkere tekst, net als op de kaart. De donkere tinten (700+) blijven
 * voor tekst op een lichte achtergrond.
 */
class BrandColor
{
    public static function palette(): array
    {
        // array_replace (niet ...): de tinten zijn sleutels (50, 100, ...) en moeten blijven staan
        return array_replace(Color::hex('#c8f169'), [
            300 => Color::convertToOklch('#e1f9b0'),
            400 => Color::convertToOklch('#d4f584'),
            500 => Color::convertToOklch('#c8f169'),
            600 => Color::convertToOklch('#bde55a'),
        ]);
    }
}
