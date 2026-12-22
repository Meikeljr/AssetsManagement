<?php

namespace Database\Factories;

use App\Models\Affiliation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Affiliation>
 */
class AffiliationFactory extends Factory
{
    protected $model = Affiliation::class;

    public function definition(): array
    {
        return [
            'code' => 'AFF-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['PT. Menumbar Kaltim (Sei Lais)', 'PT. Menumbar Kaltim (Jakarta)', 'PT. Nusantara Energi']),
            'is_active' => true,
        ];
    }
}
