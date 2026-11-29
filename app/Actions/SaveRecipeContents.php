<?php

namespace App\Actions;

use App\Models\Ingredient;
use App\Models\Recipe;

/**
 * Écrit les ingrédients et les étapes d'une recette à partir de la saisie,
 * en remplaçant ceux qui existaient déjà.
 */
class SaveRecipeContents
{
    /**
     * @param  list<string>  $ingredientLines  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string|array{text: string, needs_adult?: bool}>  $steps  Étapes dans l'ordre.
     */
    public function save(Recipe $recipe, array $ingredientLines, array $steps): void
    {
        $recipe->ingredients()->delete();
        $recipe->steps()->delete();

        $recipe->ingredients()->createMany(
            collect($ingredientLines)
                ->map(fn (string $line): string => trim($line))
                ->filter()
                ->values()
                ->map(fn (string $line, int $index): array => [
                    'position' => $index + 1,
                    ...Ingredient::parseLine($line),
                ])
                ->all(),
        );

        $recipe->steps()->createMany(
            collect($steps)
                ->map(fn (string|array $step): array => is_string($step) ? ['text' => $step] : $step)
                ->map(fn (array $step): array => [...$step, 'text' => trim($step['text'])])
                ->filter(fn (array $step): bool => $step['text'] !== '')
                ->values()
                ->map(fn (array $step, int $index): array => [
                    'position' => $index + 1,
                    'text' => $step['text'],
                    'needs_adult' => $step['needs_adult'] ?? false,
                ])
                ->all(),
        );
    }
}
