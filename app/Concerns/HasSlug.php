<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Génère automatiquement un slug unique à partir d'une colonne source
 * lorsque le slug n'est pas renseigné à l'enregistrement.
 *
 * @mixin Model
 *
 * @method static void saving(\Closure|string|array<mixed> $callback)
 * @method static \Illuminate\Database\Eloquent\Builder<static> query()
 * @method mixed getAttribute(string $key)
 * @method mixed setAttribute(string $key, mixed $value)
 */
trait HasSlug
{
    /**
     * Colonne à partir de laquelle le slug est généré.
     */
    abstract protected function slugSourceColumn(): string;

    protected static function bootHasSlug(): void
    {
        static::saving(function (self $model): void {
            if (blank($model->getAttribute('slug'))) {
                $model->setAttribute('slug', $model->uniqueSlugFrom((string) $model->getAttribute($model->slugSourceColumn())));
            }
        });
    }

    /**
     * Construit un slug unique en ajoutant un suffixe numérique en cas de doublon.
     */
    protected function uniqueSlugFrom(string $value): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
