<?php

namespace Database\Factories;

use App\Models\EventMember;
use App\Models\EventRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventMemberRole>
 */
class EventMemberRoleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_member_id' => EventMember::factory(),
            'event_role_id' => EventRole::factory(),
            'assigned_at' => now(),
            'assigned_by' => null,
            'is_primary' => true,
        ];
    }

    public function secondary(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_primary' => false,
        ]);
    }
}
