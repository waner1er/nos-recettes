<?php

namespace App\Actions;

use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

/**
 * Range une nouvelle recette dans la boîte avec ses ingrédients, ses étapes et ses thèmes.
 */
class CreateRecipe
{
    public function __construct(
        private SaveRecipeContents $saveRecipeContents,
        private SaveRecipeTags $saveRecipeTags,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  Colonnes de la table recipes.
     * @param  list<string>  $ingredientLines  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string|array{text: string, needs_adult?: bool, image_path?: string|null}>  $steps  Étapes dans l'ordre.
     * @param  list<string>  $tagNames  Thèmes de la recette (« Harry Potter »).
     */
    public function create(array $attributes, array $ingredientLines, array $steps, array $tagNames = []): Recipe
    {
        return DB::transaction(function () use ($attributes, $ingredientLines, $steps, $tagNames): Recipe {
            $recipe = Recipe::create($attributes);

            $this->saveRecipeContents->save($recipe, $ingredientLines, $steps);
            $this->saveRecipeTags->save($recipe, $tagNames);

            return $recipe;
        });
    }
}
