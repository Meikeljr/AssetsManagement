<?php

namespace Database\Factories;

use App\Enums\ItemStatus;
use App\Models\Color;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    public function definition(): array
    {
        return [
            'code' => 'ITM-MKIT'.fake()->unique()->numerify('########'),
            'name' => fake()->randomElement(['ThinkPad E14', 'Asus A1404Z', 'HP ProDesk 400 G7', 'Dell P2422H']).' '.fake()->numerify('###'),
            'item_group_id' => ItemGroup::factory(),
            'vendor_id' => Vendor::factory(),
            'color_id' => Color::factory(),
            'purchase_date' => fake()->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
            'specification' => fake()->sentence(6),
            'price' => fake()->numberBetween(3000000, 20000000),
            'quality' => 'Baik',
            'status' => ItemStatus::Available,
        ];
    }

    public function used(): static
    {
        return $this->state(fn () => ['status' => ItemStatus::Used]);
    }

    public function repair(): static
    {
        return $this->state(fn () => ['status' => ItemStatus::Repair]);
    }

    public function damaged(): static
    {
        return $this->state(fn () => ['quality' => 'Rusak']);
    }

    public function destroyed(): static
    {
        return $this->state(fn () => [
            'status' => ItemStatus::Destroyed,
            'disposed_at' => now(),
            'disposal_reason' => 'Tidak layak pakai',
        ]);
    }
}
