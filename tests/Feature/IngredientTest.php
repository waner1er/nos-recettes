<?php

use App\Models\Ingredient;

test('a typed ingredient line is split into quantity, unit and name', function (string $line, ?float $quantity, ?string $unit, string $name) {
    expect(Ingredient::parseLine($line))->toBe(['quantity' => $quantity, 'unit' => $unit, 'name' => $name]);
})->with([
    'grams' => ['250 g de farine', 250.0, 'g', 'de farine'],
    'no unit' => ['4 œufs', 4.0, null, 'œufs'],
    'centilitres' => ['50 cl de lait', 50.0, 'cl', 'de lait'],
    'multi-word unit' => ['2 c. à soupe de sucre', 2.0, 'c. à soupe', 'de sucre'],
    'decimal comma' => ['0,5 l d\'eau', 0.5, 'l', 'd\'eau'],
    'fraction' => ['1/2 pot d\'huile', 0.5, null, 'pot d\'huile'],
    'no quantity' => ['sel et poivre', null, null, 'sel et poivre'],
    'unit glued to number' => ['200g de chocolat', 200.0, 'g', 'de chocolat'],
    'word starting like a unit' => ['3 gousses d\'ail', 3.0, null, 'gousses d\'ail'],
]);

test('quantities are rounded per unit when servings change', function (?float $quantity, ?string $unit, ?float $expectedStep) {
    $ingredient = Ingredient::factory()->make(['quantity' => $quantity, 'unit' => $unit]);

    expect($ingredient->roundingStep())->toBe($expectedStep);
})->with([
    'grams round to 5' => [250, 'g', 5.0],
    'small grams round to 1' => [18, 'g', 1.0],
    'a gram of yeast stays a gram' => [1, 'g', 1.0],
    'grams that are not a multiple of 5 round to 1' => [387, 'g', 1.0],
    'less than a gram rounds to a tenth' => [0.5, 'g', 0.1],
    'pieces round to 1' => [4, null, 1.0],
    'half a spoon rounds to a half' => [0.5, 'c. à café', 0.5],
    'a quarter spoon rounds to a quarter' => [0.25, 'c. à café', 0.25],
    'centilitres round to 1' => [50, 'cl', 1.0],
    'halves stay halves' => [0.5, null, 0.5],
    'a pinch never changes' => [1, 'pincée', null],
    'no quantity never changes' => [null, null, null],
]);

test('the quantity label drops useless decimals', function (?float $quantity, ?string $unit, string $expected) {
    $ingredient = Ingredient::factory()->make(['quantity' => $quantity, 'unit' => $unit]);

    expect($ingredient->quantityLabel())->toBe($expected);
})->with([
    'whole with unit' => [250, 'g', '250 g'],
    'whole without unit' => [4, null, '4'],
    'decimal' => [0.5, 'l', '0,5 l'],
    'no quantity' => [null, null, ''],
]);
