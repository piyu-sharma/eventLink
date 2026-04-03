<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleTeamsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first organization (or you can specify a specific organization)
        $organization = Organization::first();

        if (! $organization) {
            $this->command->error('No organization found. Please create an organization first.');
            return;
        }

        $this->command->info("Creating teams for organization: {$organization->name}");

        // Get existing users from the organization
        $users = $organization->users()->get();

        if ($users->isEmpty()) {
            $this->command->warn('No users found in organization. Creating sample users...');

            // Create sample users if none exist
            $sampleUsers = [
                ['name' => 'John Smith', 'email' => 'john.smith@example.com'],
                ['name' => 'Sarah Johnson', 'email' => 'sarah.johnson@example.com'],
                ['name' => 'Mike Davis', 'email' => 'mike.davis@example.com'],
                ['name' => 'Emily Brown', 'email' => 'emily.brown@example.com'],
                ['name' => 'David Wilson', 'email' => 'david.wilson@example.com'],
                ['name' => 'Lisa Anderson', 'email' => 'lisa.anderson@example.com'],
            ];

            foreach ($sampleUsers as $userData) {
                $user = User::firstOrCreate(
                    ['email' => $userData['email']],
                    [
                        'full_name' => $userData['name'],
                        'display_name' => str_replace(' ', '_', strtolower($userData['name'])),
                        'password' => bcrypt('password123'),
                        'onboarding_completed' => true,
                    ]
                );

                // Attach user to organization if not already attached
                if (! $organization->users()->where('users.id', $user->id)->exists()) {
                    $organization->users()->attach($user->id, [
                        'role' => 'member',
                        'joined_at' => now(),
                    ]);
                }
            }

            $users = $organization->users()->get();
        }

        $this->command->info("Found {$users->count()} users in organization");

        // Define teams to create
        $teamsData = [
            [
                'name' => 'Marketing Team',
                'description' => 'Handles all marketing and promotional activities',
                'member_count' => 3,
            ],
            [
                'name' => 'Operations Team',
                'description' => 'Manages day-to-day operations and logistics',
                'member_count' => 4,
            ],
            [
                'name' => 'Technical Team',
                'description' => 'IT support, AV setup, and technical infrastructure',
                'member_count' => 2,
            ],
            [
                'name' => 'Content Team',
                'description' => 'Content creation, speakers, and program management',
                'member_count' => 3,
            ],
        ];

        $userIndex = 0;

        foreach ($teamsData as $teamData) {
            // Check if team already exists
            $team = Team::where('organization_id', $organization->id)
                ->where('name', $teamData['name'])
                ->first();

            if ($team) {
                $this->command->warn("Team '{$teamData['name']}' already exists. Skipping...");
                continue;
            }

            // Create the team
            $team = Team::create([
                'organization_id' => $organization->id,
                'name' => $teamData['name'],
                'description' => $teamData['description'],
                'is_core_team' => false,
                'is_active' => true,
            ]);

            $this->command->info("Created team: {$team->name}");

            // Add members to the team
            $memberCount = min($teamData['member_count'], $users->count());

            for ($i = 0; $i < $memberCount; $i++) {
                $user = $users[$userIndex % $users->count()];

                // Check if user is already in this team
                if (! $team->members()->where('users.id', $user->id)->exists()) {
                    $team->members()->attach($user->id, [
                        'role' => 'member',
                        'joined_at' => now(),
                    ]);

                    $this->command->info("  - Added {$user->full_name} to {$team->name}");
                }

                $userIndex++;
            }
        }

        $this->command->info('✅ Sample teams created successfully!');
        $this->command->info("Organization: {$organization->name}");
        $this->command->info("Teams created: " . Team::where('organization_id', $organization->id)->count());
    }
}
