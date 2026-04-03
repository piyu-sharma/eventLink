<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->words(2, true).' Team',
            'description' => fake()->optional()->sentence(),
            'is_core_team' => false,
        ];
    }

    public function coreTeam(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_core_team' => true,
        ]);
    }
}
