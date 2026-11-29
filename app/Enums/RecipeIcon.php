<?php

namespace App\Enums;

/**
 * Pictogramme au trait dessiné dans la vignette « collage » d'une recette.
 */
enum RecipeIcon: string
{
    case Stack = 'stack';
    case Cake = 'cake';
    case Bowl = 'bowl';
    case Cookie = 'cookie';
    case Cup = 'cup';

    public function label(): string
    {
        return match ($this) {
            self::Stack => 'Pile (crêpes, pancakes)',
            self::Cake => 'Gâteau',
            self::Bowl => 'Bol (plats)',
            self::Cookie => 'Biscuit',
            self::Cup => 'Verrine',
        };
    }
}
