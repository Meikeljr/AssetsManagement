<?php

namespace Database\Factories;

use App\Enums\MutationType;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Mutation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mutation>
 */
class MutationFactory extends Factory
{
    protected $model = Mutation::class;

    public function definition(): array
    {
        return [
            'transaction_no' => 'MUT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'item_id' => Item::factory(),
            'employee_id' => Employee::factory(),
            'affiliation_id' => fn (array $attributes) => Employee::find($attributes['employee_id'])?->affiliation_id,
            'type' => MutationType::Handover,
            'mutation_date' => now()->toDateString(),
            'notes' => null,
            'created_by' => null,
        ];
    }
}
