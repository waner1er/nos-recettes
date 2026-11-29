<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\RecipeIcon;
use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'found_by' => fake()->firstName(),
            'source' => fake()->randomElement(['le carnet de Mamie', 'un livre', 'un site']),
            'tip' => null,
            'icon' => fake()->randomElement(RecipeIcon::cases()),
            'duration_minutes' => fake()->randomElement([15, 20, 30, 45, 60]),
            'rest_minutes' => null,
            'servings' => 4,
            'difficulty' => fake()->randomElement(Difficulty::cases()),
            'is_favorite' => false,
            'rating' => 0,
            'published_at' => fake()->dateTimeBetween('-1 year', '-1 day'),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => ['published_at' => now()->addWeek()]);
    }

    public function favorite(): static
    {
        return $this->state(fn (): array => ['is_favorite' => true]);
    }
}
