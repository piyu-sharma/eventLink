<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Kpi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventMeasure>
 */
class EventMeasureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'kpi_id' => Kpi::factory(),
            'target_value' => fake()->randomFloat(2, 100, 10000),
            'actual_value' => fake()->optional()->randomFloat(2, 50, 12000),
            'notes' => fake()->optional()->sentence(),
            'measured_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
