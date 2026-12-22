<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'code' => 'LOC-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Site Sei Lais', 'Site Menumbar', 'Jakarta Office']),
            'is_active' => true,
        ];
    }
}
