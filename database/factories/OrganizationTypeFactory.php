<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrganizationType>
 */
class OrganizationTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Corporate', 'Non-profit', 'Government', 'Educational', 'Startup', 'Agency', 'Community']),
            'description' => fake()->optional()->sentence(),
            'sequence' => 0,
            'is_active' => true,
        ];
    }
}
