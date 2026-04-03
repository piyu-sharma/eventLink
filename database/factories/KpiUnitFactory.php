<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\KpiUnit>
 */
class KpiUnitFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Count', 'Percentage', 'Currency', 'Hours', 'Days', 'Score', 'Rating']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'symbol' => match ($name) {
                'Percentage' => '%',
                'Currency' => '฿',
                'Hours' => 'hrs',
                'Days' => 'days',
                default => null,
            },
            'is_active' => true,
        ];
    }
}
