<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrganizationCollaboration>
 */
class OrganizationCollaborationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(['pending', 'accepted', 'rejected']);

        return [
            'organization_id' => \App\Models\Organization::factory(),
            'collaborator_organization_id' => \App\Models\Organization::factory(),
            'status' => $status,
            'invited_by' => \App\Models\User::factory(),
            'accepted_at' => $status === 'accepted' ? fake()->dateTimeBetween('-1 month', 'now') : null,
            'rejected_at' => $status === 'rejected' ? fake()->dateTimeBetween('-1 month', 'now') : null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'accepted_at' => null,
            'rejected_at' => null,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'accepted',
            'accepted_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'rejected_at' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'accepted_at' => null,
            'rejected_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
