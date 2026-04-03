<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 100, 5000);
        $discount = $this->faker->randomFloat(2, 0, $subtotal * 0.3);
        $tax = ($subtotal - $discount) * 0.07;
        $total = $subtotal - $discount + $tax;

        return [
            'order_number' => Order::generateOrderNumber(),
            'user_id' => User::factory(),
            'event_id' => Event::factory(),
            'promotion_id' => $this->faker->optional(0.3)->randomElement([null, Promotion::factory()]),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'currency' => 'THB',
            'status' => $this->faker->randomElement(['pending', 'paid', 'cancelled', 'refunded']),
            'payment_method' => $this->faker->randomElement(['card', 'promptpay']),
            'stripe_session_id' => $this->faker->optional()->bothify('cs_test_#######################'),
            'stripe_payment_intent' => $this->faker->optional()->bothify('pi_#######################'),
            'paid_at' => $this->faker->optional(0.7)->dateTimeThisYear(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'paid_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'paid_at' => $this->faker->dateTimeThisYear(),
            'stripe_payment_intent' => $this->faker->bothify('pi_#######################'),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'paid_at' => null,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'refunded',
            'paid_at' => $this->faker->dateTimeThisMonth(),
        ]);
    }

    public function withPromotion(): static
    {
        return $this->state(fn (array $attributes) => [
            'promotion_id' => Promotion::factory(),
            'discount' => $this->faker->randomFloat(2, 50, 500),
        ]);
    }
}
