<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'code' => 'DEPT-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['IT', 'Keuangan', 'SDM', 'Operasional', 'Gudang']),
            'is_active' => true,
        ];
    }
}
