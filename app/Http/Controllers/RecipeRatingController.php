<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * « Notre note » : modifiable uniquement sur le site local, par un membre connecté.
 */
class RecipeRatingController extends Controller
{
    public function store(Request $request, Recipe $recipe): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,'.Recipe::MAX_RATING],
        ]);

        $recipe->update(['rating' => $validated['rating']]);

        return to_route('recipes.show', $recipe)->withFragment('note');
    }
}
