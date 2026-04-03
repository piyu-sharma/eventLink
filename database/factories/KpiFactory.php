<?php

namespace Database\Factories;

use App\Models\KpiUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kpi>
 */
class KpiFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'kpi_unit_id' => KpiUnit::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'target_value' => fake()->optional()->randomFloat(2, 100, 10000),
            'is_active' => true,
        ];
    }
}
