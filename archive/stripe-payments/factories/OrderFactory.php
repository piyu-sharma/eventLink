<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 50, 5000);
        $discount = fake()->randomFloat(2, 0, $subtotal * 0.2);
        $tax = ($subtotal - $discount) * 0.07;
        $total = $subtotal - $discount + $tax;

        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'order_number' => 'ORD-'.strtoupper(Str::random(10)),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'currency' => 'THB',
            'status' => 'completed',
            'payment_method' => fake()->randomElement(['credit_card', 'bank_transfer', 'promptpay']),
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'paid_at' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    public function withStripe(): static
    {
        return $this->state(fn (array $attributes) => [
            'stripe_session_id' => 'cs_test_'.Str::random(24),
            'stripe_payment_intent' => 'pi_test_'.Str::random(24),
        ]);
    }
}
