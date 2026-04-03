<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\SubActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventActivity>
 */
class EventActivityFactory extends Factory
{
    public function definition(): array
    {
        $startTime = fake()->dateTimeBetween('+1 day', '+30 days');

        return [
            'event_id' => Event::factory(),
            'sub_activity_id' => SubActivity::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'start_time' => $startTime,
            'end_time' => fake()->dateTimeBetween($startTime, '+2 hours'),
            'location' => fake()->optional()->address(),
            'capacity' => fake()->optional()->numberBetween(20, 200),
            'sequence' => fake()->numberBetween(1, 20),
            'is_active' => true,
        ];
    }
}
