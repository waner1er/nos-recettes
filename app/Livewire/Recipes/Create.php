<?php

namespace App\Livewire\Recipes;

use App\Actions\CreateRecipe;
use App\Enums\Difficulty;
use App\Livewire\Forms\RecipeForm;
use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::site')]
#[Title('Ajouter une recette')]
class Create extends Component
{
    use WithFileUploads;

    public RecipeForm $form;

    public ?string $savedRecipeSlug = null;

    public function save(CreateRecipe $createRecipe): void
    {
        $recipe = $this->form->store($createRecipe);

        $this->savedRecipeSlug = $recipe->slug;
    }

    public function render(): View
    {
        return view('livewire.recipes.form', [
            'categories' => Category::query()->ordered()->get(),
            'difficulties' => Difficulty::cases(),
            'ficheNumber' => str_pad((string) (Recipe::query()->published()->count() + 1), 2, '0', STR_PAD_LEFT),
            'isEditing' => false,
        ]);
    }
}
