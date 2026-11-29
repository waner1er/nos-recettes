<?php

namespace App\Actions;

use App\Models\Recipe;
use App\Models\Step;
use Illuminate\Support\Facades\DB;

/**
 * Met à jour une recette déjà rangée : ses informations, ses ingrédients et ses étapes.
 * Le slug ne change pas, pour que les liens déjà partagés restent valables.
 */
class UpdateRecipe
{
    public function __construct(private SaveRecipeContents $saveRecipeContents) {}

    /**
     * @param  array<string, mixed>  $attributes  Colonnes de la table recipes.
     * @param  list<string>  $ingredientLines  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string>  $stepLines  Une étape par ligne, dans l'ordre.
     */
    public function update(Recipe $recipe, array $attributes, array $ingredientLines, array $stepLines): Recipe
    {
        return DB::transaction(function () use ($recipe, $attributes, $ingredientLines, $stepLines): Recipe {
            $recipe->update($attributes);

            $this->saveRecipeContents->save($recipe, $ingredientLines, $this->keepAdultFlags($recipe, $stepLines));

            return $recipe;
        });
    }

    /**
     * Garde la mention « avec un adulte » sur les étapes dont le texte n'a pas changé.
     *
     * @param  list<string>  $stepLines
     * @return list<array{text: string, needs_adult: bool}>
     */
    private function keepAdultFlags(Recipe $recipe, array $stepLines): array
    {
        $adultSteps = $recipe->steps()
            ->where('needs_adult', true)
            ->get()
            ->map(fn (Step $step): string => trim($step->text))
            ->all();

        return array_map(fn (string $line): array => [
            'text' => $line,
            'needs_adult' => in_array(trim($line), $adultSteps, true),
        ], $stepLines);
    }
}
