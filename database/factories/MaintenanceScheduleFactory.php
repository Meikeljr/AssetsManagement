<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Item;
use App\Models\MaintenanceSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceSchedule>
 */
class MaintenanceScheduleFactory extends Factory
{
    protected $model = MaintenanceSchedule::class;

    public function definition(): array
    {
        $planned = now()->addDays(fake()->numberBetween(1, 45));

        return [
            'employee_id' => Employee::factory(),
            'item_id' => Item::factory(),
            'year' => (int) $planned->format('Y'),
            'quarter' => (int) ceil($planned->month / 3),
            'planned_date' => $planned->toDateString(),
            'technician_id' => null,
            'status' => 'scheduled',
        ];
    }
}
