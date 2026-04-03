<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestOrganizationUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organization = Organization::where('name', 'Test')->first();

        if (! $organization) {
            $this->command->error('Test organization not found. Please ensure it exists before running this seeder.');

            return;
        }

        $team = Team::where('organization_id', $organization->id)
            ->where('name', 'Test')
            ->first();

        if (! $team) {
            $this->command->error('Test team not found in the organization. Please ensure it exists before running this seeder.');

            return;
        }

        $testUsers = [
            ['full_name' => 'Sarah Johnson', 'email' => 'sarah@test.com', 'display_name' => 'sarah'],
            ['full_name' => 'Mike Chen', 'email' => 'mike@test.com', 'display_name' => 'mike'],
            ['full_name' => 'Emily Davis', 'email' => 'emily@test.com', 'display_name' => 'emily'],
            ['full_name' => 'Alex Thompson', 'email' => 'alex@test.com', 'display_name' => 'alex'],
            ['full_name' => 'Jordan Lee', 'email' => 'jordan@test.com', 'display_name' => 'jordan'],
            ['full_name' => 'Casey Wilson', 'email' => 'casey@test.com', 'display_name' => 'casey'],
            ['full_name' => 'Taylor Brown', 'email' => 'taylor@test.com', 'display_name' => 'taylor'],
            ['full_name' => 'Morgan Garcia', 'email' => 'morgan@test.com', 'display_name' => 'morgan'],
        ];

        $count = 0;
        foreach ($testUsers as $userData) {
            $user = User::where('email', $userData['email'])->first();

            if (! $user) {
                $user = User::factory()->create($userData);
                $count++;
            }

            if (! $organization->users()->where('user_id', $user->id)->exists()) {
                $organization->users()->attach($user->id, [
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            if (! $team->members()->where('user_id', $user->id)->exists()) {
                $team->members()->attach($user->id, [
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }
        }

        $this->command->info("Created {$count} test users and added them to '{$organization->name}' organization and '{$team->name}' team as members.");
    }
}
