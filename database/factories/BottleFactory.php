<?php

namespace Database\Factories;

use App\Enum\Bottle\Icon;
use App\Models\Bottle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bottle>
 */
class BottleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => collect(['Party Keg', '0.5L bottle', 'Corny keg'])->random(),
            'volume' => fake()->randomFloat(2, 0.5, 10),
            'icon' => fake()->randomElement(Icon::cases()),
        ];
    }
}
