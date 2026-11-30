<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pages publiques du site. Elles ne dépendent d'aucun état serveur :
 * la recherche, les onglets, les portions et les étapes tournent en JavaScript
 * pour que l'export statique (php artisan site:export) se comporte comme le site local.
 */
class RecipeController extends Controller
{
    public function index(): View
    {
        $recipes = Recipe::query()
            ->published()
            ->with('category')
            ->orderBy('id')
            ->get();

        $categories = Category::query()->ordered()->get();

        $tabs = collect([['slug' => '', 'label' => 'Tout', 'count' => $recipes->count()]])
            ->concat($categories->map(fn (Category $category): array => [
                'slug' => $category->slug,
                'label' => $category->name,
                'count' => $recipes->where('category_id', $category->id)->count(),
            ]));

        return view('recipes.index', [
            'recipes' => $recipes->values()->map(fn (Recipe $recipe, int $index): array => [
                'recipe' => $recipe,
                'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'searchKey' => Str::of($recipe->title)->ascii()->lower()->squish()->toString(),
            ]),
            'tabs' => $tabs,
        ]);
    }

    public function show(Recipe $recipe): View
    {
        abort_unless($recipe->isPublished(), 404);

        $recipe->load(['category', 'ingredients', 'steps']);

        return view('recipes.show', [
            'recipe' => $recipe,
            'number' => $recipe->sequenceNumber(),
            'ingredients' => $recipe->ingredients->map(fn (Ingredient $ingredient): array => [
                'ingredient' => $ingredient,
                'step' => $ingredient->roundingStep(),
            ]),
        ]);
    }

    /**
     * Retire une fiche de la boîte (site local, membre connecté) : ses ingrédients et
     * ses étapes partent avec elle, et sa photo est effacée du disque.
     */
    public function destroy(Recipe $recipe): RedirectResponse
    {
        $recipe->delete();

        if ($recipe->image_path) {
            Storage::disk('public')->delete($recipe->image_path);
        }

        return to_route('home')->with('status', "« {$recipe->title} » a été retirée de la boîte.");
    }
}
