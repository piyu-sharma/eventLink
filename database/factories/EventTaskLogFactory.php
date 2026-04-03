<?php

namespace Database\Factories;

use App\Models\EventTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventTaskLog>
 */
class EventTaskLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_task_id' => EventTask::factory(),
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['created', 'updated', 'assigned', 'status_changed', 'completed', 'commented']),
            'description' => fake()->sentence(),
            'old_value' => fake()->optional()->word(),
            'new_value' => fake()->optional()->word(),
            'metadata' => ['ip' => fake()->ipv4()],
        ];
    }
}
