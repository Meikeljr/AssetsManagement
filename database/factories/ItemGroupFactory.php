<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItemGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemGroup>
 */
class ItemGroupFactory extends Factory
{
    protected $model = ItemGroup::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Laptop Lenovo ThinkPad E14', 'Laptop Asus A1404Z', 'PC Desktop HP ProDesk', 'Monitor Dell 24']).' '.fake()->unique()->numerify('##'),
            'department_id' => Department::factory(),
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
        ];
    }
}
