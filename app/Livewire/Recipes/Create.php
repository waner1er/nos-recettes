<?php

namespace App\Livewire\Recipes;

use App\Actions\CreateRecipe;
use App\Enums\Difficulty;
use App\Http\Controllers\RecipeImportController;
use App\Livewire\Forms\RecipeForm;
use App\Models\Category;
use App\Models\Recipe;
use App\Support\RecipeImport\ImportedRecipe;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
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

    /**
     * D'où vient la recette importée (adresse, nom de fichier), pour le bandeau de relecture.
     */
    public ?string $importedFrom = null;

    public function mount(): void
    {
        $draft = session()->pull(RecipeImportController::SESSION_KEY);

        if (is_array($draft)) {
            $importedRecipe = ImportedRecipe::fromArray($draft);

            $this->form->fillFromImport($importedRecipe);
            $this->importedFrom = $importedRecipe->source;
        }
    }

    public function save(CreateRecipe $createRecipe): void
    {
        try {
            $recipe = $this->form->store($createRecipe);
        } catch (ValidationException $exception) {
            // Le bouton « Ranger » est en bas : on remonte jusqu'à l'encadré qui liste ce qui manque.
            $this->dispatch('recipe-form-invalid');

            throw $exception;
        }

        $this->savedRecipeSlug = $recipe->slug;
        $this->importedFrom = null;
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
