<?php

namespace Database\Seeders;

use App\Models\EventRole;
use Illuminate\Database\Seeder;

class EventRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'code' => 'role_001',
                'name' => 'Organizer',
                'is_active' => true,
            ],
            [
                'code' => 'role_002',
                'name' => 'Visitor',
                'is_active' => true,
            ],
            [
                'code' => 'role_003',
                'name' => 'Exhibitor',
                'is_active' => true,
            ],
            [
                'code' => 'role_004',
                'name' => 'Client',
                'is_active' => true,
            ],
            [
                'code' => 'role_005',
                'name' => 'Partner',
                'is_active' => true,
            ],
            [
                'code' => 'role_006',
                'name' => 'Sponsor',
                'is_active' => true,
            ],
            [
                'code' => 'role_007',
                'name' => 'Speaker',
                'is_active' => true,
            ],
            [
                'code' => 'role_008',
                'name' => 'Crew',
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            EventRole::firstOrCreate(['code' => $role['code']], $role);
        }
    }
}
