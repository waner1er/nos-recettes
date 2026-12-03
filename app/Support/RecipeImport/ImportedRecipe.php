<?php

namespace App\Support\RecipeImport;

/**
 * Brouillon de recette lu dans une source extérieure (page web, texte, PDF, photo).
 * Il sert seulement à préremplir le formulaire : rien n'est rangé sans relecture.
 */
final readonly class ImportedRecipe
{
    /**
     * @param  list<string>  $ingredients  Un ingrédient par ligne (« 250 g de farine »).
     * @param  list<string>  $steps  Les étapes, dans l'ordre.
     * @param  string|null  $categoryHint  Catégorie telle que la source l'écrit (« Dessert »).
     * @param  string|null  $imagePath  Photo téléchargée sur le disque "public".
     * @param  string|null  $source  Adresse ou nom du fichier d'origine.
     * @param  list<string>  $pagePaths  Photos des pages lues, sur le disque "public", pour y découper les images des étapes.
     */
    public function __construct(
        public string $title = '',
        public array $ingredients = [],
        public array $steps = [],
        public ?int $durationMinutes = null,
        public ?int $servings = null,
        public ?string $categoryHint = null,
        public ?string $imageUrl = null,
        public ?string $imagePath = null,
        public ?string $source = null,
        public array $pagePaths = [],
    ) {}

    /**
     * Il faut au moins des ingrédients ou des étapes pour que l'import serve à quelque chose :
     * un titre seul, toutes les pages en ont un.
     */
    public function isUsable(): bool
    {
        return $this->ingredients !== [] || $this->steps !== [];
    }

    /**
     * Copie du brouillon avec quelques champs changés.
     *
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): self
    {
        return self::fromArray([...$this->toArray(), ...$changes]);
    }

    /**
     * @return array{title: string, ingredients: list<string>, steps: list<string>, durationMinutes: int|null, servings: int|null, categoryHint: string|null, imageUrl: string|null, imagePath: string|null, source: string|null, pagePaths: list<string>}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'ingredients' => $this->ingredients,
            'steps' => $this->steps,
            'durationMinutes' => $this->durationMinutes,
            'servings' => $this->servings,
            'categoryHint' => $this->categoryHint,
            'imageUrl' => $this->imageUrl,
            'imagePath' => $this->imagePath,
            'source' => $this->source,
            'pagePaths' => $this->pagePaths,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: (string) ($data['title'] ?? ''),
            ingredients: array_values(array_map(strval(...), (array) ($data['ingredients'] ?? []))),
            steps: array_values(array_map(strval(...), (array) ($data['steps'] ?? []))),
            durationMinutes: isset($data['durationMinutes']) ? (int) $data['durationMinutes'] : null,
            servings: isset($data['servings']) ? (int) $data['servings'] : null,
            categoryHint: $data['categoryHint'] ?? null,
            imageUrl: $data['imageUrl'] ?? null,
            imagePath: $data['imagePath'] ?? null,
            source: $data['source'] ?? null,
            pagePaths: array_values(array_map(strval(...), (array) ($data['pagePaths'] ?? []))),
        );
    }
}
