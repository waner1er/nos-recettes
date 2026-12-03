<?php

namespace App\Models;

use App\Concerns\HasSlug;
use App\Enums\Difficulty;
use App\Enums\RecipeIcon;
use App\Support\Duration;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $category_id
 * @property string $title
 * @property string $slug
 * @property string|null $tip
 * @property string|null $image_path
 * @property RecipeIcon $icon
 * @property int|null $duration_minutes
 * @property int|null $rest_minutes
 * @property int $servings
 * @property Difficulty $difficulty
 * @property bool $is_favorite
 * @property int $rating
 * @property Carbon|null $published_at
 * @property-read string|null $image_url
 * @property-read string|null $duration_label
 * @property-read string|null $rest_label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'category_id',
    'title',
    'slug',
    'tip',
    'image_path',
    'icon',
    'duration_minutes',
    'rest_minutes',
    'servings',
    'difficulty',
    'is_favorite',
    'rating',
    'published_at',
])]
#[RouteKey('slug')]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory, HasSlug;

    public const int MAX_RATING = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'servings' => 4,
        'difficulty' => 'easy',
        'icon' => 'bowl',
        'is_favorite' => false,
        'rating' => 0,
    ];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('position');
    }

    /**
     * @return HasMany<Step, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('position');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * Indique si la recette est visible sur le site public.
     */
    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /**
     * Numéro de la fiche dans la boîte (ordre d'ajout parmi les recettes publiées), sur 2 chiffres.
     */
    public function sequenceNumber(): string
    {
        $position = static::query()->published()->where('id', '<=', $this->id)->count();

        return str_pad((string) max(1, $position), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Petit mot associé à la note, de « pas encore notée » à « on a adoré ! ».
     */
    public function ratingLabel(): string
    {
        return ['pas encore notée', 'bof', 'pas mal', 'bon', 'très bon', 'on a adoré !'][$this->rating] ?? '';
    }

    /**
     * Recettes visibles sur le site : date de publication renseignée et atteinte.
     *
     * @param  Builder<Recipe>  $query
     * @return Builder<Recipe>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Recettes « Coup de cœur ».
     *
     * @param  Builder<Recipe>  $query
     * @return Builder<Recipe>
     */
    #[Scope]
    protected function favorite(Builder $query): Builder
    {
        return $query->where('is_favorite', true);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->duration_minutes ? Duration::format($this->duration_minutes) : null);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function restLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->rest_minutes ? Duration::format($this->rest_minutes) : null);
    }

    /**
     * URL publique de l'image stockée sur le disque "public".
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path
            ? $this->imageDisk()->url($this->image_path)
            : null);
    }

    /**
     * Disque sur lequel sont stockées les images des recettes.
     */
    private function imageDisk(): FilesystemAdapter
    {
        return Storage::disk('public');
    }

    protected function slugSourceColumn(): string
    {
        return 'title';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'icon' => RecipeIcon::class,
            'difficulty' => Difficulty::class,
            'is_favorite' => 'boolean',
            'published_at' => 'datetime',
            'duration_minutes' => 'integer',
            'rest_minutes' => 'integer',
            'servings' => 'integer',
            'rating' => 'integer',
        ];
    }
}
