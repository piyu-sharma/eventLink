<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrganizationAuthorization>
 */
class OrganizationAuthorizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => User::factory(),
            'permission' => fake()->randomElement(['manage_events', 'manage_members', 'manage_settings', 'view_analytics', 'manage_billing']),
            'granted_by' => User::factory(),
            'granted_at' => now(),
            'expires_at' => fake()->optional(0.3)->dateTimeBetween('+1 month', '+1 year'),
            'is_active' => true,
        ];
    }
}
