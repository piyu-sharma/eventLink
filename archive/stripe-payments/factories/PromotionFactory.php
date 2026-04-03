<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Promotion>
 */
class PromotionFactory extends Factory
{
    public function definition(): array
    {
        $discountType = fake()->randomElement(['percentage', 'fixed']);

        return [
            'event_id' => Event::factory(),
            'code' => strtoupper(Str::random(8)),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'discount_type' => $discountType,
            'discount_value' => $discountType === 'percentage'
                ? fake()->numberBetween(5, 50)
                : fake()->randomFloat(2, 50, 500),
            'max_uses' => fake()->optional()->numberBetween(10, 1000),
            'used_count' => 0,
            'min_order_amount' => fake()->optional()->randomFloat(2, 100, 1000),
            'max_discount_amount' => $discountType === 'percentage'
                ? fake()->optional()->randomFloat(2, 100, 500)
                : null,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'start_date' => now()->subDays(60),
            'end_date' => now()->subDays(30),
        ]);
    }

    public function percentage(): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => 'percentage',
            'discount_value' => fake()->numberBetween(5, 50),
        ]);
    }

    public function fixed(): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => 'fixed',
            'discount_value' => fake()->randomFloat(2, 50, 500),
            'max_discount_amount' => null,
        ]);
    }
}
