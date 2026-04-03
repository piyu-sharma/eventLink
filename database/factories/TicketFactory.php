<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        $salesStart = $this->faker->dateTimeBetween('-1 month', '+1 month');
        $salesEnd = $this->faker->dateTimeBetween($salesStart, '+3 months');

        return [
            'event_id' => Event::factory(),
            'name' => $this->faker->randomElement([
                'Early Bird',
                'General Admission',
                'VIP Pass',
                'Student Ticket',
                'Group Pass',
                'Premium Access',
                'Standard Entry',
            ]),
            'description' => $this->faker->optional()->sentence(),
            'price' => $this->faker->randomFloat(2, 0, 5000),
            'quantity' => $this->faker->optional(0.8)->numberBetween(50, 500),
            'max_per_user' => $this->faker->optional()->numberBetween(1, 10),
            'quantity_sold' => 0,
            'is_active' => $this->faker->boolean(90),
            'sales_start_at' => $salesStart,
            'sales_end_at' => $salesEnd,
        ];
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => 0,
            'name' => 'Free Entry',
        ]);
    }

    public function earlyBird(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Early Bird',
            'price' => $this->faker->randomFloat(2, 500, 2000),
        ]);
    }

    public function vip(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'VIP Pass',
            'price' => $this->faker->randomFloat(2, 3000, 10000),
        ]);
    }

    public function soldOut(): static
    {
        return $this->state(function (array $attributes) {
            $quantity = $this->faker->numberBetween(100, 300);

            return [
                'quantity' => $quantity,
                'quantity_sold' => $quantity,
            ];
        });
    }
}
