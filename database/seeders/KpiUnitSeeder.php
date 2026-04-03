<?php

namespace Database\Seeders;

use App\Models\Kpi;
use App\Models\KpiUnit;
use Illuminate\Database\Seeder;

class KpiUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @var array<string, array<int, array{name: string, symbol: string|null}>>
     */
    public function run(): void
    {
        $unitsByCategory = [
            'Attendance & Reach' => [
                ['name' => 'Visitors', 'symbol' => null],
                ['name' => 'Attendees', 'symbol' => null],
                ['name' => 'Registrations', 'symbol' => null],
                ['name' => 'Booths', 'symbol' => null],
                ['name' => 'Delegates', 'symbol' => null],
                ['name' => 'Workshops', 'symbol' => null],
                ['name' => 'Countries Represented', 'symbol' => null],
            ],
            'Engagement' => [
                ['name' => 'Meetings Scheduled', 'symbol' => null],
                ['name' => 'Session Registration', 'symbol' => null],
                ['name' => 'Website Engagement', 'symbol' => null],
                ['name' => 'Connections Made', 'symbol' => null],
                ['name' => 'Successful Matching', 'symbol' => null],
            ],
            'Financial' => [
                ['name' => 'Total Revenue', 'symbol' => '฿'],
                ['name' => 'Sponsorship Value', 'symbol' => '฿'],
                ['name' => 'Booth Sales Value', 'symbol' => '฿'],
                ['name' => 'Visitor Ticketing Value', 'symbol' => '฿'],
                ['name' => 'ROI', 'symbol' => '%'],
            ],
            'Marketing & Branding' => [
                ['name' => 'Media Mentions', 'symbol' => null],
                ['name' => 'Social Media Reach', 'symbol' => null],
                ['name' => 'Engagements', 'symbol' => null],
                ['name' => 'Press Coverage Value', 'symbol' => '฿'],
            ],
            'Operations & Delivery' => [
                ['name' => 'Tasks Completed', 'symbol' => '%'],
                ['name' => 'Documents Approved', 'symbol' => null],
            ],
            'Satisfaction & Feedback' => [
                ['name' => 'NPS (Net Promoter Score)', 'symbol' => null],
                ['name' => 'Satisfaction Survey', 'symbol' => '%'],
                ['name' => 'Repeat Attendance', 'symbol' => '%'],
                ['name' => 'Exhibitor Retention Rate', 'symbol' => '%'],
            ],
        ];

        foreach ($unitsByCategory as $categoryName => $units) {
            $kpi = Kpi::where('name', $categoryName)->first();

            if (! $kpi) {
                continue;
            }

            foreach ($units as $unit) {
                KpiUnit::firstOrCreate(
                    ['kpi_id' => $kpi->id, 'name' => $unit['name']],
                    [
                        'kpi_id' => $kpi->id,
                        'name' => $unit['name'],
                        'symbol' => $unit['symbol'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
