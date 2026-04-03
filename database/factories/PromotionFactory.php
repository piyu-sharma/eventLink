<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Promotion>
 */
class PromotionFactory extends Factory
{
    protected $model = Promotion::class;

    public function definition(): array
    {
        $startsAt = $this->faker->dateTimeBetween('-2 weeks', '+2 weeks');
        $expiresAt = $this->faker->dateTimeBetween($startsAt, '+2 months');

        return [
            'event_id' => Event::factory(),
            'code' => strtoupper($this->faker->bothify('???###')),
            'description' => $this->faker->optional()->sentence(),
            'discount_type' => $this->faker->randomElement(['percentage', 'fixed']),
            'discount_value' => $this->faker->randomElement([10, 15, 20, 25, 50, 100, 200]),
            'max_uses' => $this->faker->optional()->numberBetween(10, 100),
            'uses_count' => 0,
            'min_purchase_amount' => $this->faker->optional()->randomFloat(2, 500, 2000),
            'is_active' => $this->faker->boolean(80),
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ];
    }

    public function percentage(): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => 'percentage',
            'discount_value' => $this->faker->randomElement([10, 15, 20, 25, 30]),
        ]);
    }

    public function fixed(): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => 'fixed',
            'discount_value' => $this->faker->randomElement([50, 100, 200, 500]),
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'starts_at' => now()->subDays(7),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subDays(60),
            'expires_at' => now()->subDays(1),
        ]);
    }
}
