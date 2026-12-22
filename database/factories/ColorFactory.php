<?php

namespace Database\Factories;

use App\Models\Color;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Color>
 */
class ColorFactory extends Factory
{
    protected $model = Color::class;

    public function definition(): array
    {
        return [
            'code' => 'CLR-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Hitam', 'Silver', 'Putih', 'Abu-abu']),
            'is_active' => true,
        ];
    }
}
