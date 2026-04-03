<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserDetail>
 */
class UserDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-5 years', '-1 year');

        return [
            'user_id' => User::factory(),
            'started_date' => $startDate,
            'end_date' => fake()->optional(0.3)->dateTimeBetween($startDate, 'now'),
            'organization' => fake()->company(),
            'based_location' => fake()->city().', '.fake()->country(),
            'job_title' => fake()->jobTitle(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that this is a current position (no end date).
     */
    public function current(): static
    {
        return $this->state(fn (array $attributes) => [
            'end_date' => null,
            'is_active' => true,
        ]);
    }

    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'end_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'is_active' => false,
        ]);
    }
}
