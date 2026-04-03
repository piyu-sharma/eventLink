<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class AddMoreTeamMembersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first organization
        $organization = Organization::first();

        if (! $organization) {
            $this->command->error('No organization found.');
            return;
        }

        $this->command->info("Adding members to organization: {$organization->name}");

        // Create sample users
        $sampleUsers = [
            ['name' => 'John Smith', 'email' => 'john.smith@eventlink.com'],
            ['name' => 'Sarah Johnson', 'email' => 'sarah.johnson@eventlink.com'],
            ['name' => 'Mike Davis', 'email' => 'mike.davis@eventlink.com'],
            ['name' => 'Emily Brown', 'email' => 'emily.brown@eventlink.com'],
            ['name' => 'David Wilson', 'email' => 'david.wilson@eventlink.com'],
            ['name' => 'Lisa Anderson', 'email' => 'lisa.anderson@eventlink.com'],
            ['name' => 'James Martinez', 'email' => 'james.martinez@eventlink.com'],
            ['name' => 'Maria Garcia', 'email' => 'maria.garcia@eventlink.com'],
        ];

        $users = [];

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
                $this->command->info("Added {$user->full_name} to organization");
            }

            $users[] = $user;
        }

        // Get teams
        $teams = Team::where('organization_id', $organization->id)
            ->where('is_core_team', false)
            ->get();

        if ($teams->isEmpty()) {
            $this->command->warn('No teams found. Run SampleTeamsSeeder first.');
            return;
        }

        // Distribute users across teams
        $teamAssignments = [
            'Marketing Team' => [0, 1, 2], // John, Sarah, Mike
            'Operations Team' => [3, 4, 5, 6], // Emily, David, Lisa, James
            'Technical Team' => [7, 0], // Maria, John
            'Content Team' => [1, 3, 5], // Sarah, Emily, Lisa
        ];

        foreach ($teams as $team) {
            if (! isset($teamAssignments[$team->name])) {
                continue;
            }

            foreach ($teamAssignments[$team->name] as $userIndex) {
                if (! isset($users[$userIndex])) {
                    continue;
                }

                $user = $users[$userIndex];

                // Check if user is already in this team
                if (! $team->members()->where('users.id', $user->id)->exists()) {
                    $team->members()->attach($user->id, [
                        'role' => 'member',
                        'joined_at' => now(),
                    ]);

                    $this->command->info("  - Added {$user->full_name} to {$team->name}");
                } else {
                    $this->command->info("  - {$user->full_name} already in {$team->name}");
                }
            }
        }

        $this->command->info('✅ Team members added successfully!');
    }
}
