<?php

namespace Database\Factories;

use App\Models\CommunityFunction;
use App\Models\EventCommunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventCommunityFunction>
 */
class EventCommunityFunctionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_community_id' => EventCommunity::factory(),
            'community_function_id' => CommunityFunction::factory(),
            'settings' => ['enabled' => true],
            'is_active' => true,
        ];
    }
}
