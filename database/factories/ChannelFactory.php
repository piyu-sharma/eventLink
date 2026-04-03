<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Channel>
 */
class ChannelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Google', 'Facebook', 'Line', 'LinkedIn', 'Twitter', 'Instagram', 'Email', 'WhatsApp']),
            'icon' => 'mdi:'.fake()->word(),
            'is_active' => true,
        ];
    }
}
