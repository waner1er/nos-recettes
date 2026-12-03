<?php

namespace App\Actions;

use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Range une recette dans ses thèmes (« Harry Potter », « Noël »…) : les thèmes inconnus
 * sont créés, ceux qui ne regroupent plus aucune recette disparaissent.
 */
class SaveRecipeTags
{
    /**
     * @param  list<string>  $tagNames  Noms des thèmes, tels que saisis.
     */
    public function save(Recipe $recipe, array $tagNames): void
    {
        $tagIds = self::normalize($tagNames)
            ->map(fn (string $name): int => Tag::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id)
            ->all();

        $recipe->tags()->sync($tagIds);

        Tag::query()->doesntHave('recipes')->delete();
    }

    /**
     * Noms nettoyés, sans doublon (« noël » et « Noël » comptent pour un seul thème).
     *
     * @param  list<string>  $tagNames
     * @return Collection<int, string>
     */
    public static function normalize(array $tagNames): Collection
    {
        return collect($tagNames)
            ->map(fn (string $name): string => Str::squish($name))
            ->filter(fn (string $name): bool => Str::slug($name) !== '')
            ->unique(fn (string $name): string => Str::slug($name))
            ->values();
    }
}
