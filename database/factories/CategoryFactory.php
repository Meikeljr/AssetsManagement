<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'code' => 'CAT-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Laptop', 'PC Desktop', 'Monitor', 'Printer', 'Scanner', 'Networking']),
            'is_active' => true,
        ];
    }
}
