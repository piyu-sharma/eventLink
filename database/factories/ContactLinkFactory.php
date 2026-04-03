<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ContactLink>
 */
class ContactLinkFactory extends Factory
{
    public function definition(): array
    {
        $platform = fake()->randomElement(['facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'tiktok', 'website']);

        return [
            'linkable_id' => Organization::factory(),
            'linkable_type' => 'App\\Models\\Organization',
            'platform' => $platform,
            'url' => match ($platform) {
                'facebook' => 'https://facebook.com/'.fake()->userName(),
                'twitter' => 'https://twitter.com/'.fake()->userName(),
                'instagram' => 'https://instagram.com/'.fake()->userName(),
                'linkedin' => 'https://linkedin.com/company/'.fake()->slug(),
                'youtube' => 'https://youtube.com/@'.fake()->userName(),
                'tiktok' => 'https://tiktok.com/@'.fake()->userName(),
                'website' => fake()->url(),
            },
        ];
    }

    public function forUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'linkable_type' => 'App\\Models\\User',
        ]);
    }

    public function forEvent(): static
    {
        return $this->state(fn (array $attributes) => [
            'linkable_type' => 'App\\Models\\Event',
        ]);
    }
}
