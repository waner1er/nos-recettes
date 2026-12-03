<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $recipe_id
 * @property int $position
 * @property float|null $quantity
 * @property string|null $unit
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['position', 'quantity', 'unit', 'name'])]
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    /**
     * Unités reconnues à la saisie, de la plus longue à la plus courte
     * pour que « c. à soupe » soit trouvée avant « c. ».
     *
     * @var list<string>
     */
    public const array UNITS = [
        'c. à soupe', 'c. à café', 'pincées', 'pincée', 'sachets', 'sachet',
        'tranches', 'tranche', 'verres', 'verre', 'kg', 'cl', 'ml', 'g', 'l',
    ];

    /**
     * Unités dont la quantité ne change pas avec le nombre de portions.
     *
     * @var list<string>
     */
    private const array FIXED_UNITS = ['pincée', 'pincées'];

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * Découpe une ligne saisie (« 250 g de farine », « 4 œufs », « sel »)
     * en quantité, unité et nom.
     *
     * @return array{quantity: float|null, unit: string|null, name: string}
     */
    public static function parseLine(string $line): array
    {
        $line = Str::squish($line);
        $units = implode('|', array_map(fn (string $unit): string => preg_quote($unit, '/'), self::UNITS));

        if (! preg_match('/^(\d+\/\d+|\d+(?:[.,]\d+)?)\s*(?:('.$units.')(?=\s|$))?\s*(.*)$/iu', $line, $matches)) {
            return ['quantity' => null, 'unit' => null, 'name' => $line];
        }

        return [
            'quantity' => self::parseQuantity($matches[1]),
            'unit' => filled($matches[2]) ? mb_strtolower($matches[2]) : null,
            'name' => trim($matches[3]),
        ];
    }

    /**
     * Lit « 250 », « 0,5 » ou « 1/2 ».
     */
    private static function parseQuantity(string $value): float
    {
        if (str_contains($value, '/')) {
            [$numerator, $denominator] = array_map(intval(...), explode('/', $value));

            return $denominator > 0 ? $numerator / $denominator : (float) $numerator;
        }

        return (float) str_replace(',', '.', $value);
    }

    /**
     * Pas d'arrondi appliqué quand on recalcule la quantité pour un autre nombre
     * de portions (grammes à 5 près, œufs à l'unité…). Null : quantité fixe.
     * Les petites quantités en grammes (levure, sel) s'arrondissent au gramme, voire
     * au dixième : arrondir 1 g de levure à 5 g ruinerait la recette.
     */
    public function roundingStep(): ?float
    {
        if ($this->quantity === null || in_array($this->unit, self::FIXED_UNITS, true)) {
            return null;
        }

        return match ($this->unit) {
            'g', 'ml' => match (true) {
                $this->quantity < 1 => 0.1,
                $this->quantity < 50 || fmod($this->quantity, 5.0) !== 0.0 => 1.0,
                default => 5.0,
            },
            'kg', 'l' => 0.1,
            default => match (true) {
                fmod($this->quantity, 1.0) === 0.0 => 1.0,
                fmod($this->quantity * 2, 1.0) === 0.0 => 0.5,
                default => 0.25,
            },
        };
    }

    /**
     * Quantité et unité telles qu'affichées pour le nombre de portions de base.
     */
    public function quantityLabel(): string
    {
        if ($this->quantity === null) {
            return '';
        }

        $quantity = rtrim(rtrim(number_format($this->quantity, 2, ',', ''), '0'), ',');

        return trim("{$quantity} {$this->unit}");
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'quantity' => 'float',
        ];
    }
}
