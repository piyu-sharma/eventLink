<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'code' => 'organizer',
                'name' => 'Organizer',
                'label' => 'Organizer',
                'sequence' => 1,
                'requires_verification' => false,
                'is_public' => false,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'partner',
                'name' => 'Partner',
                'label' => 'Partner',
                'sequence' => 2,
                'requires_verification' => false,
                'is_public' => false,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'visitor',
                'name' => 'Visitor',
                'label' => 'Visitor',
                'sequence' => 3,
                'requires_verification' => false,
                'is_public' => false,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'sponsor',
                'name' => 'Sponsor',
                'label' => 'Sponsor',
                'sequence' => 4,
                'requires_verification' => true,
                'is_public' => true,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'exhibitor',
                'name' => 'Exhibitor',
                'label' => 'Exhibitor',
                'sequence' => 5,
                'requires_verification' => true,
                'is_public' => true,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'speaker',
                'name' => 'Speaker',
                'label' => 'Speaker',
                'sequence' => 6,
                'requires_verification' => true,
                'is_public' => true,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
            [
                'code' => 'client',
                'name' => 'Client',
                'label' => 'Client',
                'sequence' => 7,
                'requires_verification' => false,
                'is_public' => false,
                'can_be_reviewed' => false,
                'is_active' => true,
            ],
            [
                'code' => 'crew',
                'name' => 'Crew',
                'label' => 'Crew',
                'sequence' => 8,
                'requires_verification' => false,
                'is_public' => false,
                'can_be_reviewed' => true,
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['code' => $role['code']], $role);
        }
    }
}
