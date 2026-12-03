<?php

namespace App\Models;

use App\Concerns\HasSlug;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Thème libre qui regroupe des recettes au-delà des catégories (« Harry Potter », « Noël »…).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory, HasSlug;

    /**
     * @return BelongsToMany<Recipe, $this>
     */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class);
    }

    /**
     * Thèmes dans l'ordre alphabétique.
     *
     * @param  Builder<Tag>  $query
     * @return Builder<Tag>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    protected function slugSourceColumn(): string
    {
        return 'name';
    }
}
