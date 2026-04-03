<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class VCTeamSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🌱 Seeding VC organization teams...');

        // Find or create VC organization
        $vcOrg = Organization::where('slug', '5wv0mxem')->first();

        if (!$vcOrg) {
            $this->command->error('VC organization not found!');
            return;
        }

        $organizerRole = Role::where('code', 'organizer')->first();

        // Create demo users with organization roles and titles
        $usersData = [
            [
                'full_name' => 'Arvaz Sangaitharaaeb',
                'display_name' => 'arvaz',
                'email' => 'arvaz@vc.com',
                'org_role' => 'owner',
                'title' => 'Project Manager',
            ],
            [
                'full_name' => 'Sharda Kamavancert',
                'display_name' => 'sharda',
                'email' => 'sharda@vc.com',
                'org_role' => 'owner',
                'title' => 'Chief Executive Officer',
            ],
            [
                'full_name' => 'Raymond Pushfavins',
                'display_name' => 'raymond',
                'email' => 'raymond@vc.com',
                'org_role' => 'admin',
                'title' => 'Accounting and Regulations',
            ],
            [
                'full_name' => 'Joshy Juckhand',
                'display_name' => 'joshy',
                'email' => 'joshy@vc.com',
                'org_role' => 'admin',
                'title' => 'System Administrator',
            ],
            [
                'full_name' => 'Christopher Nolan',
                'display_name' => 'cnolan',
                'email' => 'christopher@vc.com',
                'org_role' => 'co_owner',
                'title' => 'System Supervisor',
            ],
            [
                'full_name' => 'Mitsosine Kemmenvloops',
                'display_name' => 'mkemmen',
                'email' => 'mitsosine@vc.com',
                'org_role' => 'co_owner',
                'title' => 'Operations Manager',
            ],
            [
                'full_name' => 'Captain America',
                'display_name' => 'captamerica',
                'email' => 'captain@vc.com',
                'org_role' => 'member',
                'title' => 'Chief of HR',
            ],
            [
                'full_name' => 'Prakaua Rugmarab',
                'display_name' => 'prugmarab',
                'email' => 'prakaua@vc.com',
                'org_role' => 'member',
                'title' => 'Event Leader',
            ],
            [
                'full_name' => 'Andrew Rustamov',
                'display_name' => 'arustamov',
                'email' => 'andrew@vc.com',
                'org_role' => 'member',
                'title' => 'Marketing Specialist',
            ],
        ];

        $users = [];
        foreach ($usersData as $userData) {
            $orgRole = $userData['org_role'];
            $title = $userData['title'];
            unset($userData['org_role'], $userData['title']);

            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => bcrypt('password'),
                    'onboarding_completed' => true,
                    'is_active' => true,
                ])
            );

            // Attach organizer role
            if (!$user->roles()->where('roles.id', $organizerRole->id)->exists()) {
                $user->roles()->attach($organizerRole->id);
            }

            // Attach to VC organization with specific role and title
            if (!$vcOrg->users()->where('users.id', $user->id)->exists()) {
                $vcOrg->users()->attach($user->id, [
                    'role' => $orgRole,
                    'title' => $title,
                    'joined_at' => now()
                ]);
            } else {
                // Update role and title if user already exists
                $vcOrg->users()->updateExistingPivot($user->id, [
                    'role' => $orgRole,
                    'title' => $title,
                ]);
            }

            $users[] = $user;
        }

        // Get Core Team
        $coreTeam = Team::firstOrCreate(
            [
                'organization_id' => $vcOrg->id,
                'name' => 'Core Team',
            ],
            [
                'description' => 'Core team members',
                'is_core_team' => true,
                'is_active' => true,
            ]
        );

        // Create Operations Team
        $operationsTeam = Team::firstOrCreate(
            [
                'organization_id' => $vcOrg->id,
                'name' => 'Operations Team',
            ],
            [
                'description' => 'Operations team members',
                'is_core_team' => false,
                'is_active' => true,
            ]
        );

        // Add all users to Core Team
        $allOrgUsers = $vcOrg->users()->get();
        foreach ($allOrgUsers as $orgUser) {
            if (!$coreTeam->members()->where('users.id', $orgUser->id)->exists()) {
                $coreTeam->members()->attach($orgUser->id, [
                    'role' => $orgUser->pivot->role === 'owner' ? 'lead' : 'member',
                    'joined_at' => now()->subDays(rand(10, 60)),
                ]);
            }
        }

        // Add specific members to Operations Team with roles
        $operationsMembers = [
            ['user' => $users[0], 'role' => 'Project Manager'],
            ['user' => $users[1], 'role' => 'Project Manager'],
            ['user' => $users[2], 'role' => 'Chief of HR'],
            ['user' => $users[3], 'role' => 'Event Leader'],
        ];

        foreach ($operationsMembers as $member) {
            if (!$operationsTeam->members()->where('users.id', $member['user']->id)->exists()) {
                $operationsTeam->members()->attach($member['user']->id, [
                    'role' => $member['role'],
                    'joined_at' => now()->subDays(rand(5, 30)),
                ]);
            }
        }

        $this->command->info('✅ VC organization teams seeded successfully!');
        $this->command->info("   Core Team: {$coreTeam->members()->count()} members");
        $this->command->info("   Operations Team: {$operationsTeam->members()->count()} members");
    }
}
