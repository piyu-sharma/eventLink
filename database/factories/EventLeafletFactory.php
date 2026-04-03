<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventLeaflet>
 */
class EventLeafletFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'event_id' => Event::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'content' => fake()->paragraphs(3, true),
            'image_url' => fake()->optional()->imageUrl(800, 600),
            'is_published' => true,
            'published_at' => now(),
            'sequence' => fake()->numberBetween(1, 10),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
