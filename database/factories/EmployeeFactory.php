<?php

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('EMP#####'),
            'name' => fake()->name(),
            'department_id' => Department::factory(),
            'affiliation_id' => Affiliation::factory(),
            'location_id' => Location::factory(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'is_active' => true,
        ];
    }
}
