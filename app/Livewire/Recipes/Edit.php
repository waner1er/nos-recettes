<?php

namespace App\Livewire\Recipes;

use App\Actions\UpdateRecipe;
use App\Enums\Difficulty;
use App\Livewire\Forms\RecipeForm;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::site')]
class Edit extends Component
{
    use WithFileUploads;

    public RecipeForm $form;

    public function mount(Recipe $recipe): void
    {
        $this->form->fillFromRecipe($recipe);
    }

    public function save(UpdateRecipe $updateRecipe): void
    {
        try {
            $recipe = $this->form->update($updateRecipe);
        } catch (ValidationException $exception) {
            // Le bouton « Ranger » est en bas : on remonte jusqu'à l'encadré qui liste ce qui manque.
            $this->dispatch('recipe-form-invalid');

            throw $exception;
        }

        session()->flash('recipe-saved', 'updated');

        $this->redirectRoute('recipes.show', ['recipe' => $recipe]);
    }

    public function render(): View
    {
        $recipe = $this->form->recipe;

        return view('livewire.recipes.form', [
            'categories' => Category::query()->ordered()->get(),
            'difficulties' => Difficulty::cases(),
            'existingTags' => Tag::query()->ordered()->pluck('name')->all(),
            'ficheNumber' => $recipe?->sequenceNumber(),
            'isEditing' => true,
        ])->title("Modifier · {$recipe?->title}");
    }
}
