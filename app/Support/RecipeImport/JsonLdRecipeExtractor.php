<?php

namespace App\Support\RecipeImport;

use App\Support\Duration;

/**
 * Lit la fiche schema.org/Recipe (JSON-LD) que la plupart des sites de recettes
 * glissent dans leurs pages pour les moteurs de recherche.
 */
class JsonLdRecipeExtractor
{
    public function extract(string $html): ?ImportedRecipe
    {
        foreach (Html::load($html)->getElementsByTagName('script') as $script) {
            if (strtolower(trim($script->getAttribute('type'))) !== 'application/ld+json') {
                continue;
            }

            $data = json_decode(trim($script->textContent), true);

            if (is_array($data) && ($recipe = $this->findRecipe($data)) !== null) {
                return $this->toImportedRecipe($recipe);
            }
        }

        return null;
    }

    /**
     * Cherche l'objet Recipe, qu'il soit seul, dans une liste ou dans un « @graph ».
     *
     * @param  array<mixed>  $node
     * @return array<string, mixed>|null
     */
    private function findRecipe(array $node): ?array
    {
        if (in_array('Recipe', (array) ($node['@type'] ?? []), true)) {
            return $node;
        }

        foreach ($node as $value) {
            if (is_array($value) && ($recipe = $this->findRecipe($value)) !== null) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $recipe
     */
    private function toImportedRecipe(array $recipe): ImportedRecipe
    {
        return new ImportedRecipe(
            title: Html::text($recipe['name'] ?? ''),
            ingredients: $this->texts((array) ($recipe['recipeIngredient'] ?? $recipe['ingredients'] ?? [])),
            steps: $this->instructions($recipe['recipeInstructions'] ?? []),
            durationMinutes: $this->duration($recipe),
            servings: $this->servings($recipe['recipeYield'] ?? null),
            categoryHint: ($category = Html::text(implode(' ', array_filter((array) ($recipe['recipeCategory'] ?? []), is_string(...))))) !== '' ? $category : null,
            imageUrl: $this->imageUrl($recipe['image'] ?? null),
        );
    }

    /**
     * @param  array<mixed>  $values
     * @return list<string>
     */
    private function texts(array $values): array
    {
        return array_values(array_filter(array_map(Html::text(...), $values), fn (string $text): bool => $text !== ''));
    }

    /**
     * Étapes : simple texte, liste de HowToStep, ou sections HowToSection à aplatir.
     *
     * @return list<string>
     */
    private function instructions(mixed $instructions): array
    {
        if (is_string($instructions)) {
            $lines = preg_split('/\R|<br\s*\/?>|<\/p>|<\/li>/iu', $instructions) ?: [];

            return $this->texts(array_map(
                fn (string $line): string => preg_replace('/^\s*\d{1,2}\s*[.)]\s+/u', '', Html::text($line)) ?? '',
                $lines,
            ));
        }

        if (! is_array($instructions)) {
            return [];
        }

        if (isset($instructions['itemListElement'])) {
            return $this->instructions($instructions['itemListElement']);
        }

        if (isset($instructions['text']) || isset($instructions['name'])) {
            return $this->texts([$instructions['text'] ?? $instructions['name']]);
        }

        $steps = [];

        foreach ($instructions as $instruction) {
            array_push($steps, ...$this->instructions($instruction));
        }

        return $steps;
    }

    /**
     * Temps total, sinon préparation + cuisson.
     *
     * @param  array<string, mixed>  $recipe
     */
    private function duration(array $recipe): ?int
    {
        $minutes = fn (string $key): ?int => is_string($recipe[$key] ?? null) ? Duration::fromIso8601($recipe[$key]) : null;

        if (($total = $minutes('totalTime')) !== null) {
            return $total;
        }

        $sum = ($minutes('prepTime') ?? 0) + ($minutes('cookTime') ?? 0);

        return $sum > 0 ? $sum : null;
    }

    /**
     * « 6 », « 6 personnes », [« 4 », « 4 parts »] : on garde le premier nombre.
     */
    private function servings(mixed $yield): ?int
    {
        foreach ((array) $yield as $value) {
            if (is_scalar($value) && preg_match('/\d+/', (string) $value, $matches)) {
                return (int) $matches[0];
            }
        }

        return null;
    }

    /**
     * L'image peut être une adresse, un ImageObject ou une liste des deux.
     */
    private function imageUrl(mixed $image): ?string
    {
        if (is_string($image)) {
            return trim($image) !== '' ? trim($image) : null;
        }

        if (! is_array($image)) {
            return null;
        }

        if (isset($image['url'])) {
            return $this->imageUrl($image['url']);
        }

        foreach ($image as $candidate) {
            if (($url = $this->imageUrl($candidate)) !== null) {
                return $url;
            }
        }

        return null;
    }
}
