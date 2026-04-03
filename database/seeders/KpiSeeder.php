<?php

namespace Database\Seeders;

use App\Models\Kpi;
use Illuminate\Database\Seeder;

class KpiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Attendance & Reach',
            'Engagement',
            'Financial',
            'Marketing & Branding',
            'Operations & Delivery',
            'Satisfaction & Feedback',
        ];

        foreach ($categories as $category) {
            Kpi::firstOrCreate(['name' => $category], [
                'name' => $category,
                'is_active' => true,
            ]);
        }
    }
}
