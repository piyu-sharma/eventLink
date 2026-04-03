<?php

namespace Database\Seeders;

use App\Models\TaskCategory;
use Illuminate\Database\Seeder;

class TaskCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Logistics',
                'description' => 'Venue, transport, and equipment setup',
                'color' => '#3B82F6',
                'icon' => 'mdi:truck',
                'sequence' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Marketing',
                'description' => 'Promotion and outreach activities',
                'color' => '#EC4899',
                'icon' => 'mdi:bullhorn',
                'sequence' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Technical',
                'description' => 'AV, IT, and technical setup',
                'color' => '#10B981',
                'icon' => 'mdi:cog',
                'sequence' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Content',
                'description' => 'Speaker coordination and content preparation',
                'color' => '#F59E0B',
                'icon' => 'mdi:file-document',
                'sequence' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Design',
                'description' => 'Visual design and branding',
                'color' => '#8B5CF6',
                'icon' => 'mdi:palette',
                'sequence' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Finance',
                'description' => 'Budget and payment management',
                'color' => '#EF4444',
                'icon' => 'mdi:cash',
                'sequence' => 6,
                'is_active' => true,
            ],
            [
                'name' => 'Operations',
                'description' => 'Day-of event operations',
                'color' => '#6366F1',
                'icon' => 'mdi:clipboard-check',
                'sequence' => 7,
                'is_active' => true,
            ],
            [
                'name' => 'Communications',
                'description' => 'Attendee and stakeholder communications',
                'color' => '#14B8A6',
                'icon' => 'mdi:email',
                'sequence' => 8,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            TaskCategory::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}
