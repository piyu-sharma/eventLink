<?php

namespace Database\Factories;

use App\Models\EventTaskAnnouncement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventTaskAnnouncementComment>
 */
class EventTaskAnnouncementCommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_task_announcement_id' => EventTaskAnnouncement::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'content' => fake()->paragraph(),
        ];
    }
}
