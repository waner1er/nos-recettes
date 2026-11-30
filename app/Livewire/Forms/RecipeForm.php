<?php

namespace App\Livewire\Forms;

use App\Actions\CreateRecipe;
use App\Actions\ImportRecipe;
use App\Actions\UpdateRecipe;
use App\Enums\Difficulty;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;
use App\Support\Duration;
use App\Support\RecipeImport\ImportedRecipe;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;
use LogicException;

class RecipeForm extends Form
{
    public string $title = '';

    public ?int $categoryId = null;

    public string $difficulty = 'easy';

    public string $duration = '';

    public ?int $servings = 4;

    public string $ingredients = '';

    public string $steps = '';

    public ?UploadedFile $photo = null;

    /**
     * Recette en cours de modification (null quand on en crée une nouvelle).
     */
    public ?Recipe $recipe = null;

    /**
     * Demande de retirer la photo déjà rangée avec la recette.
     */
    public bool $removePhoto = false;

    /**
     * Photo téléchargée lors d'un import, utilisée si on n'en choisit pas d'autre.
     */
    public ?string $importedImagePath = null;

    /**
     * Remplit la fiche avec une recette existante pour la modifier.
     */
    public function fillFromRecipe(Recipe $recipe): void
    {
        $recipe->loadMissing(['ingredients', 'steps']);

        $this->recipe = $recipe;
        $this->title = $recipe->title;
        $this->categoryId = $recipe->category_id;
        $this->difficulty = $recipe->difficulty->value;
        $this->duration = $recipe->duration_minutes !== null ? Duration::format($recipe->duration_minutes) : '';
        $this->servings = $recipe->servings;
        $this->ingredients = $recipe->ingredients
            ->map(fn (Ingredient $ingredient): string => trim("{$ingredient->quantityLabel()} {$ingredient->name}"))
            ->implode("\n");
        $this->steps = $recipe->steps->map(fn (Step $step): string => $step->text)->implode("\n");
    }

    /**
     * Remplit la fiche avec une recette importée, à relire avant de la ranger.
     */
    public function fillFromImport(ImportedRecipe $draft): void
    {
        $this->title = Str::limit($draft->title, 120, '');
        $this->categoryId = $this->guessCategoryId($draft->categoryHint);
        $this->duration = $draft->durationMinutes !== null ? Duration::format($draft->durationMinutes) : '';
        $this->servings = $draft->servings !== null ? max(1, min(20, $draft->servings)) : $this->servings;
        $this->ingredients = implode("\n", $draft->ingredients);
        $this->steps = implode("\n", $draft->steps);
        $this->importedImagePath = $draft->imagePath;
    }

    /**
     * Photo importée encore valable : seulement un fichier rangé par l'import.
     */
    public function importedImage(): ?string
    {
        $pattern = '#^'.preg_quote(ImportRecipe::IMAGE_DIRECTORY, '#').'/[A-Za-z0-9]{40}\.(?:jpg|png|webp|gif)$#';

        return $this->importedImagePath !== null && ! $this->removePhoto && preg_match($pattern, $this->importedImagePath)
            ? $this->importedImagePath
            : null;
    }

    /**
     * Catégorie dont le nom ressemble à celle écrite par la source (« Dessert » → « Desserts »).
     */
    private function guessCategoryId(?string $hint): ?int
    {
        $normalize = fn (string $value): string => Str::of($value)->ascii()->lower()->squish()->toString();
        $words = collect(preg_split('/[^a-z]+/', $normalize((string) $hint)) ?: [])
            ->filter(fn (string $word): bool => strlen($word) > 2)
            ->map(fn (string $word): string => rtrim($word, 's'));

        if ($words->isEmpty()) {
            return null;
        }

        return Category::query()->ordered()->get()
            ->first(fn (Category $category): bool => $words->contains(rtrim($normalize($category->name), 's')))
            ?->id;
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'categoryId' => ['required', 'integer', Rule::exists('categories', 'id')],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'duration' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (Duration::parse((string) $value) === null) {
                    $fail('Écris le temps comme « 30 min » ou « 1 h 15 ».');
                }
            }],
            'servings' => ['required', 'integer', 'between:1,20'],
            'ingredients' => ['required', 'string', 'max:3000'],
            'steps' => ['required', 'string', 'max:6000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => 'Il manque le nom de la recette.',
            'title.max' => 'Le nom est un peu long : 120 caractères maximum.',
            'categoryId.required' => 'Choisis quand on la mange.',
            'categoryId.exists' => 'Choisis quand on la mange.',
            'difficulty.required' => 'Choisis si c\'est difficile.',
            'difficulty.enum' => 'Choisis si c\'est difficile.',
            'duration.required' => 'Combien de temps ça prend ?',
            'servings.required' => 'Pour combien de personnes ?',
            'servings.integer' => 'Écris un nombre de personnes.',
            'servings.between' => 'Entre 1 et 20 personnes.',
            'ingredients.required' => 'Ajoute au moins un ingrédient.',
            'ingredients.max' => 'La liste est trop longue.',
            'steps.required' => 'Ajoute au moins une étape.',
            'steps.max' => 'Les étapes sont trop longues.',
            'photo.image' => 'Ce fichier n\'est pas une photo.',
            'photo.max' => 'La photo est trop lourde : 5 Mo maximum.',
        ];
    }

    /**
     * Valide la fiche et range la recette dans la boîte (publiée tout de suite).
     */
    public function store(CreateRecipe $createRecipe): Recipe
    {
        $this->validate();

        $recipe = $createRecipe->create(
            [
                ...$this->recipeAttributes(),
                'image_path' => $this->photo?->store('recipes', 'public') ?? $this->importedImage(),
                'published_at' => now(),
            ],
            $this->lines($this->ingredients),
            $this->lines($this->steps),
        );

        $this->reset();

        return $recipe;
    }

    /**
     * Valide la fiche et enregistre les changements de la recette en cours de modification.
     */
    public function update(UpdateRecipe $updateRecipe): Recipe
    {
        $this->validate();

        $recipe = $this->recipe ?? throw new LogicException('Aucune recette à modifier.');
        $previousImagePath = $recipe->image_path;
        $imagePath = match (true) {
            $this->photo !== null => $this->photo->store('recipes', 'public'),
            $this->removePhoto => null,
            default => $previousImagePath,
        };

        $updateRecipe->update(
            $recipe,
            [
                ...$this->recipeAttributes(),
                'image_path' => $imagePath,
            ],
            $this->lines($this->ingredients),
            $this->lines($this->steps),
        );

        if ($previousImagePath !== null && $previousImagePath !== $imagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        $this->fillFromRecipe($recipe->refresh());
        $this->reset('photo', 'removePhoto');

        return $recipe;
    }

    /**
     * Colonnes communes à la création et à la modification.
     *
     * @return array<string, mixed>
     */
    private function recipeAttributes(): array
    {
        return [
            'category_id' => $this->categoryId,
            'title' => trim($this->title),
            'difficulty' => $this->difficulty,
            'duration_minutes' => Duration::parse($this->duration),
            'servings' => $this->servings,
        ];
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        return preg_split('/\R/u', $text) ?: [];
    }
}
