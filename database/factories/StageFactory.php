<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Stage>
 */
class StageFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Planning', 'Active', 'Completed', 'Cancelled', 'On Hold', 'Draft']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'sequence' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
