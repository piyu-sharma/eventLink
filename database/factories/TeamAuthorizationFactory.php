<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TeamAuthorization>
 */
class TeamAuthorizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'permission' => fake()->randomElement(['manage_tasks', 'manage_members', 'view_only', 'edit_content']),
            'granted_by' => User::factory(),
            'granted_at' => now(),
            'expires_at' => fake()->optional(0.3)->dateTimeBetween('+1 month', '+1 year'),
            'is_active' => true,
        ];
    }
}
