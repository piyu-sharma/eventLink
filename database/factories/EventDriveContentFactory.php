<?php

namespace Database\Factories;

use App\Models\EventDrive;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventDriveContent>
 */
class EventDriveContentFactory extends Factory
{
    public function definition(): array
    {
        $fileType = fake()->randomElement(['pdf', 'docx', 'xlsx', 'pptx', 'jpg', 'png', 'mp4']);

        return [
            'event_drive_id' => EventDrive::factory(),
            'uploaded_by' => User::factory(),
            'name' => fake()->words(3, true),
            'file_path' => 'drives/'.fake()->uuid().'.'.$fileType,
            'file_type' => $fileType,
            'file_size' => fake()->numberBetween(1024, 52428800),
            'description' => fake()->optional()->sentence(),
            'download_count' => fake()->numberBetween(0, 100),
        ];
    }
}
