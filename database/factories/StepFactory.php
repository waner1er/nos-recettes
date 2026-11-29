<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\Step;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Step>
 */
class StepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'position' => 0,
            'text' => fake()->sentence(12),
            'needs_adult' => false,
        ];
    }

    public function withAdult(): static
    {
        return $this->state(fn (): array => ['needs_adult' => true]);
    }
}
