<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventCommunity>
 */
class EventCommunityFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(2, true).' Community';

        return [
            'event_id' => Event::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->paragraph(),
            'is_private' => fake()->boolean(20),
            'is_active' => true,
        ];
    }
}
