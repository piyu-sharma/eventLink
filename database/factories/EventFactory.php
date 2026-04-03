<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->sentence(3);

        return [
            'organization_id' => Organization::factory(),
            'stage_id' => Stage::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->paragraph(),
            'attendees' => fake()->numberBetween(0, 500),
            'exhibitors' => fake()->numberBetween(0, 50),
            'start_date' => now()->addDays(7),
            'end_date' => now()->addDays(8),
            'venue' => fake()->address(),
            'cover_image' => null,
            'status' => 'ongoing',
            'is_public' => true,
            'language' => fake()->randomElement(['en', 'th', null]),
            'involvement_types' => fake()->randomElements(['visitors', 'external_teams', 'sponsors', 'speakers', 'in_house_crew', 'external_crew'], fake()->numberBetween(0, 4)),
            'venue_type' => fake()->randomElement(['formal_professional', 'creative_casual', 'performance_entertainment', 'outdoor_unique', 'commercial_expos', 'social_lifestyle', null]),
            'capacity' => fake()->optional()->numberBetween(50, 5000),
            'location_details' => fake()->optional()->sentence(),
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => false,
        ]);
    }

    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'start_date' => now()->subDays(30),
            'end_date' => now()->subDays(29),
        ]);
    }

    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ongoing',
            'start_date' => now()->subDays(1),
            'end_date' => now()->addDays(3),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'start_date' => now()->subDays(30),
            'end_date' => now()->subDays(29),
        ]);
    }

    public function canceled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'canceled',
        ]);
    }
}
