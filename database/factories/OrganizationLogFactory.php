<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrganizationLog>
 */
class OrganizationLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['created', 'updated', 'deleted', 'member_added', 'member_removed', 'settings_changed']),
            'description' => fake()->sentence(),
            'metadata' => ['ip' => fake()->ipv4(), 'user_agent' => fake()->userAgent()],
        ];
    }
}
