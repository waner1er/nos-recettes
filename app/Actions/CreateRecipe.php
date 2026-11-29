<?php

namespace App\Actions;

use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

/**
 * Range une nouvelle recette dans la boîte avec ses ingrédients et ses étapes.
 */
class CreateRecipe
{
    /**
     * @param  array<string, mixed>  $attributes  Colonnes de la table recipes.
     * @param  list<string>  $ingredientLines  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string|array{text: string, needs_adult?: bool}>  $steps  Étapes dans l'ordre.
     */
    public function create(array $attributes, array $ingredientLines, array $steps): Recipe
    {
        return DB::transaction(function () use ($attributes, $ingredientLines, $steps): Recipe {
            $recipe = Recipe::create($attributes);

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

            return $recipe;
        });
    }
}
