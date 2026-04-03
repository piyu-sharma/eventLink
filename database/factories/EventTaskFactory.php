<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventTask>
 */
class EventTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'task_category_id' => TaskCategory::factory(),
            'parent_id' => null,
            'created_by' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'status' => 'waiting',
            'due_date' => fake()->optional()->dateTimeBetween('+1 day', '+30 days'),
            'completed_at' => null,
            'sequence' => fake()->numberBetween(1, 100),
        ];
    }

    public function doing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'doing',
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'done',
            'completed_at' => now(),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => 'high',
        ]);
    }
}
