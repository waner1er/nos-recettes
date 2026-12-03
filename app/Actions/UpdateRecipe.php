<?php

namespace App\Actions;

use App\Models\Recipe;
use App\Models\Step;
use Illuminate\Support\Facades\DB;

/**
 * Met à jour une recette déjà rangée : ses informations, ses ingrédients, ses étapes et ses thèmes.
 * Le slug ne change pas, pour que les liens déjà partagés restent valables.
 */
class UpdateRecipe
{
    public function __construct(
        private SaveRecipeContents $saveRecipeContents,
        private SaveRecipeTags $saveRecipeTags,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  Colonnes de la table recipes.
     * @param  list<string>  $ingredientLines  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string|array{text: string, image_path?: string|null}>  $steps  Étapes dans l'ordre.
     * @param  list<string>  $tagNames  Thèmes de la recette (« Harry Potter »).
     */
    public function update(Recipe $recipe, array $attributes, array $ingredientLines, array $steps, array $tagNames): Recipe
    {
        return DB::transaction(function () use ($recipe, $attributes, $ingredientLines, $steps, $tagNames): Recipe {
            $recipe->update($attributes);

            $this->saveRecipeContents->save($recipe, $ingredientLines, $this->keepAdultFlags($recipe, $steps));
            $this->saveRecipeTags->save($recipe, $tagNames);

            return $recipe;
        });
    }

    /**
     * Garde la mention « avec un adulte » sur les étapes dont le texte n'a pas changé.
     *
     * @param  list<string|array{text: string, image_path?: string|null}>  $steps
     * @return list<array{text: string, needs_adult: bool, image_path?: string|null}>
     */
    private function keepAdultFlags(Recipe $recipe, array $steps): array
    {
        $adultSteps = $recipe->steps()
            ->where('needs_adult', true)
            ->get()
            ->map(fn (Step $step): string => trim($step->text))
            ->all();

        return array_map(function (string|array $step) use ($adultSteps): array {
            $step = is_string($step) ? ['text' => $step] : $step;

            return [...$step, 'needs_adult' => in_array(trim($step['text']), $adultSteps, true)];
        }, $steps);
    }
}
