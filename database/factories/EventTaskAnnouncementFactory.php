<?php

namespace Database\Factories;

use App\Models\EventTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventTaskAnnouncement>
 */
class EventTaskAnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_task_id' => EventTask::factory(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'content' => fake()->paragraphs(2, true),
            'is_pinned' => fake()->boolean(10),
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_pinned' => true,
        ]);
    }
}
