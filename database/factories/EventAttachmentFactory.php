<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventAttachment>
 */
class EventAttachmentFactory extends Factory
{
    public function definition(): array
    {
        $fileType = fake()->randomElement(['pdf', 'docx', 'xlsx', 'pptx', 'jpg', 'png']);

        return [
            'event_id' => Event::factory(),
            'name' => fake()->words(3, true),
            'file_path' => 'attachments/'.fake()->uuid().'.'.$fileType,
            'file_type' => $fileType,
            'file_size' => fake()->numberBetween(1024, 10485760),
            'description' => fake()->optional()->sentence(),
            'is_public' => fake()->boolean(70),
            'sequence' => fake()->numberBetween(1, 10),
        ];
    }
}
