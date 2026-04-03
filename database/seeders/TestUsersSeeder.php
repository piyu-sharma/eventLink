<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class TestUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Seeds test users with ID names for testing uniqueness validation.
     */
    public function run(): void
    {
        // Create users with specific ID names for easy testing
        $specificIdNames = [
            'testuser',
            'johndoe',
            'janedoe',
            'admin',
            'user123',
            'eventlink',
            'demo',
            'sample',
            'test',
            'guest',
        ];

        foreach ($specificIdNames as $idName) {
            User::factory()->create([
                'display_name' => $idName,
                'full_name' => fake()->name(),
                'email' => $idName.'@test.com',
            ]);
        }

        // Create additional random users with generated ID names
        User::factory()
            ->count(20)
            ->sequence(fn ($sequence) => [
                'display_name' => fake()->unique()->userName(),
            ])
            ->create();

        $this->command->info('Created 30 test users with ID names.');
    }
}
