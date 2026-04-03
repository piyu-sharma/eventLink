<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventRole>
 */
class EventRoleFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Organizer', 'Speaker', 'Volunteer', 'Moderator', 'Panelist', 'Sponsor Rep', 'Staff']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
