<?php

namespace App\Livewire\Forms;

use App\Actions\CreateRecipe;
use App\Actions\ImportRecipe;
use App\Actions\SaveRecipeTags;
use App\Actions\UpdateRecipe;
use App\Enums\Difficulty;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;
use App\Models\Tag;
use App\Support\Duration;
use App\Support\RecipeImport\ImportedRecipe;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;
use LogicException;
use RuntimeException;

class RecipeForm extends Form
{
    /**
     * Dossier du disque "public" où sont rangées les illustrations d'étapes.
     */
    public const string STEP_IMAGE_DIRECTORY = 'recipes/etapes';

    public string $title = '';

    public ?int $categoryId = null;

    public string $difficulty = 'easy';

    public string $duration = '';

    public ?int $servings = 4;

    public string $ingredients = '';

    public string $steps = '';

    public ?UploadedFile $photo = null;

    /**
     * Illustrations envoyées pour les étapes, rangées par numéro d'étape (0 pour la première).
     *
     * @var array<int, UploadedFile|null>
     */
    public array $stepPhotos = [];

    /**
     * Illustrations déjà rangées avec les étapes de la recette modifiée, par numéro d'étape.
     * Null : l'illustration est retirée.
     *
     * @var array<int, string|null>
     */
    public array $stepImagePaths = [];

    /**
     * Photos des pages lues à l'import, pour y découper les images des étapes.
     *
     * @var list<string>
     */
    public array $pagePhotoPaths = [];

    /**
     * Photos de pages envoyées dans le formulaire, seulement pour y découper les images des étapes :
     * elles ne sont jamais rangées avec la recette.
     *
     * @var array<int, UploadedFile>
     */
    public array $pageUploads = [];

    /**
     * Thèmes de la recette (« Harry Potter », « Noël »…).
     *
     * @var list<string>
     */
    public array $tags = [];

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
        $recipe->loadMissing(['ingredients', 'steps', 'tags']);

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
        $this->stepImagePaths = $recipe->steps->map(fn (Step $step): ?string => $step->image_path)->all();
        $this->tags = array_values($recipe->tags->map(fn (Tag $tag): string => $tag->name)->all());
    }

    /**
     * Étapes saisies, une par ligne non vide, dans l'ordre.
     *
     * @return list<string>
     */
    public function stepTexts(): array
    {
        return array_values(array_filter(
            array_map(trim(...), $this->lines($this->steps)),
            fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * Illustration déjà rangée pour l'étape, si elle appartient bien à la recette modifiée.
     */
    public function keptStepImage(int $index): ?string
    {
        $path = $this->stepImagePaths[$index] ?? null;

        if ($path === null || $this->recipe === null) {
            return null;
        }

        return $this->recipe->steps()->where('image_path', $path)->exists() ? $path : null;
    }

    /**
     * Thèmes choisis, nettoyés et sans doublon.
     *
     * @return list<string>
     */
    public function chosenTags(): array
    {
        return array_values(SaveRecipeTags::normalize($this->tags)->all());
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
        $this->pagePhotoPaths = $draft->pagePaths;
    }

    /**
     * Adresses des photos de pages où découper les images des étapes : celles de l'import
     * (seulement des fichiers rangés par l'import) puis celles envoyées dans le formulaire.
     *
     * @return list<string>
     */
    public function pagePhotoUrls(): array
    {
        $pattern = '#^'.preg_quote(ImportRecipe::PAGE_DIRECTORY, '#').'/[A-Za-z0-9]{40}\.(?:jpg|png|webp)$#';

        $importedPages = array_map(
            fn (string $path): string => Storage::disk('public')->url($path),
            array_values(array_filter($this->pagePhotoPaths, fn (string $path): bool => preg_match($pattern, $path) === 1)),
        );

        $uploadedPages = array_map(
            fn (UploadedFile $upload): string => $upload->temporaryUrl(),
            array_values(array_filter($this->pageUploads, fn (mixed $upload): bool => $upload instanceof TemporaryUploadedFile && $upload->isPreviewable())),
        );

        return [...$importedPages, ...$uploadedPages];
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
     * Recettes déjà rangées dont le nom ressemble à celui en cours de saisie, pour prévenir
     * d'un doublon sans l'interdire. Hors la recette qu'on modifie, trois au plus.
     *
     * @return Collection<int, Recipe>
     */
    public function similarRecipes(): Collection
    {
        $words = self::titleWords($this->title);

        if ($words === []) {
            return new Collection;
        }

        return Recipe::query()
            ->when($this->recipe !== null, fn ($query) => $query->whereKeyNot($this->recipe?->getKey()))
            ->get(['id', 'title', 'slug'])
            ->filter(function (Recipe $recipe) use ($words): bool {
                $otherWords = self::titleWords($recipe->title);
                $shared = count(array_intersect($words, $otherWords));
                $shortest = min(count($words), count($otherWords));

                // Même nom, nom d'un seul mot contenu dans l'autre, ou au moins la moitié des mots en commun (2 minimum).
                return $words === $otherWords
                    || ($shortest === 1 && $shared === 1)
                    || ($shared >= 2 && $shared / max(1, $shortest) >= 0.5);
            })
            ->take(3)
            ->values();
    }

    /**
     * Mots qui comptent dans un nom de recette : sans accents, majuscules, petits mots
     * ni pluriel (« Les Crêpes au chocolat » → crepe, chocolat).
     *
     * @return list<string>
     */
    private static function titleWords(string $title): array
    {
        $smallWords = ['les', 'des', 'aux', 'une', 'pour', 'avec', 'sans', 'sur', 'facile', 'maison', 'recette', 'meilleure', 'meilleur'];

        return array_values(collect(explode('-', Str::slug($title)))
            ->filter(fn (string $word): bool => mb_strlen($word) > 2 && ! in_array($word, $smallWords, true))
            ->map(fn (string $word): string => mb_strlen($word) > 3 ? rtrim($word, 'sx') : $word)
            ->unique()
            ->sort()
            ->all());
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
            'stepPhotos' => ['array'],
            'stepPhotos.*' => ['nullable', 'image', 'max:5120'],
            'pageUploads' => ['array', 'max:6'],
            'pageUploads.*' => ['image', 'max:10240'],
            'tags' => ['array', 'max:8'],
            'tags.*' => ['string', 'max:40'],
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
            'stepPhotos.*.image' => 'Une illustration d\'étape n\'est pas une image.',
            'stepPhotos.*.max' => 'Une illustration d\'étape est trop lourde : 5 Mo maximum.',
            'pageUploads.max' => 'Six photos de pages au plus.',
            'pageUploads.*.image' => 'Une photo de page n\'est pas une image.',
            'pageUploads.*.max' => 'Une photo de page est trop lourde : 10 Mo maximum.',
            'tags.max' => 'Pas plus de 8 thèmes par recette.',
            'tags.*.max' => 'Un nom de thème fait 40 caractères maximum.',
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
            $this->stepsWithImages(),
            $this->chosenTags(),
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
            $this->stepsWithImages(),
            $this->chosenTags(),
        );

        if ($previousImagePath !== null && $previousImagePath !== $imagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        $this->fillFromRecipe($recipe->refresh());
        $this->reset('photo', 'removePhoto', 'stepPhotos');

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
     * Étapes à ranger avec leur illustration : la nouvelle si on en a envoyé une,
     * sinon celle qui était déjà là.
     *
     * @return list<array{text: string, image_path: string|null}>
     */
    private function stepsWithImages(): array
    {
        return array_map(fn (string $text, int $index): array => [
            'text' => $text,
            'image_path' => ($this->stepPhotos[$index] ?? null) instanceof UploadedFile
                ? $this->storeStepPhoto($this->stepPhotos[$index])
                : $this->keptStepImage($index),
        ], $this->stepTexts(), array_keys($this->stepTexts()));
    }

    /**
     * Range l'illustration envoyée pour une étape et renvoie son chemin sur le disque "public".
     */
    private function storeStepPhoto(UploadedFile $photo): string
    {
        return $photo->store(self::STEP_IMAGE_DIRECTORY, 'public')
            ?: throw new RuntimeException('L\'image de l\'étape n\'a pas pu être rangée.');
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        return preg_split('/\R/u', $text) ?: [];
    }
}
