<?php

namespace Database\Seeders;

use App\Models\OrganizationType;
use Illuminate\Database\Seeder;

class OrganizationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Corporate',
                'description' => 'Business corporations and enterprises',
                'sequence' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Non-profit',
                'description' => 'Non-profit organizations and charities',
                'sequence' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Government',
                'description' => 'Government agencies and institutions',
                'sequence' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Educational',
                'description' => 'Schools, universities, and educational institutions',
                'sequence' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Startup',
                'description' => 'Startups and new ventures',
                'sequence' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Agency',
                'description' => 'Event agencies and service providers',
                'sequence' => 6,
                'is_active' => true,
            ],
            [
                'name' => 'Community',
                'description' => 'Community groups and associations',
                'sequence' => 7,
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            OrganizationType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
