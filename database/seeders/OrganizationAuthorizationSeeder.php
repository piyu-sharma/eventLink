<?php

namespace Database\Seeders;

use App\Models\OrganizationAuthorization;
use Illuminate\Database\Seeder;

class OrganizationAuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            [
                'code' => 'eventiq',
                'name' => 'EventIQ',
                'description' => 'Task management module for organizing and tracking event tasks',
                'sequence' => 1,
            ],
            [
                'code' => 'agendaflow',
                'name' => 'AgendaFlow',
                'description' => 'Agenda builder for creating and managing event schedules',
                'sequence' => 2,
            ],
            [
                'code' => 'floorgrid',
                'name' => 'FloorGrid',
                'description' => 'Floor plan and layout builder for venue design',
                'sequence' => 3,
            ],
            [
                'code' => 'webcore',
                'name' => 'WebCore',
                'description' => 'Website builder and registration management',
                'sequence' => 4,
            ],
            [
                'code' => 'insightx',
                'name' => 'InsightX',
                'description' => 'Analytics and reporting dashboard',
                'sequence' => 5,
            ],
            [
                'code' => 'external_user_data',
                'name' => 'External user data',
                'description' => 'Access to crew, speaker, sponsor, and visitor data',
                'sequence' => 6,
            ],
            [
                'code' => 'external_communication',
                'name' => 'External Communication & Shared Files',
                'description' => 'External communication tools and shared file management',
                'sequence' => 7,
            ],
        ];

        foreach ($modules as $module) {
            OrganizationAuthorization::updateOrCreate(
                ['code' => $module['code']],
                $module
            );
        }
    }
}
