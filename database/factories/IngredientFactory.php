<?php

namespace Database\Factories;

use App\Enum\Ingredient\Unit;
use App\Models\Ingredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'current_quantity' => fake()->randomFloat(2, 0, 50),
            'current_unit_price' => fake()->randomFloat(2, 1, 30),
            'unit' => fake()->randomElement(array_column(Unit::cases(), 'name')),
        ];
    }
}
