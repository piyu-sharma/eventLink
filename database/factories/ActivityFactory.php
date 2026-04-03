<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Activity>
 */
class ActivityFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Conference', 'Workshop', 'Networking', 'Exhibition', 'Seminar', 'Webinar', 'Meetup', 'Training']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'icon' => 'mdi:'.fake()->word(),
            'is_active' => true,
        ];
    }
}
