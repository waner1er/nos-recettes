<?php

namespace App\Livewire\Recipes;

use App\Actions\CreateRecipe;
use App\Enums\Difficulty;
use App\Http\Controllers\RecipeImportController;
use App\Livewire\Forms\RecipeForm;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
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
            $this->dispatch('recipe-form-invalid');

            throw $exception;
        }

        session()->flash('recipe-saved', 'created');

        $this->redirectRoute('recipes.show', ['recipe' => $recipe]);
    }

    public function render(): View
    {
        return view('livewire.recipes.form', [
            'categories' => Category::query()->ordered()->get(),
            'difficulties' => Difficulty::cases(),
            'existingTags' => Tag::query()->ordered()->pluck('name')->all(),
            'ficheNumber' => str_pad((string) (Recipe::query()->published()->count() + 1), 2, '0', STR_PAD_LEFT),
            'isEditing' => false,
        ]);
    }
}
