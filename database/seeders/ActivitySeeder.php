<?php

namespace Database\Seeders;

use App\Models\Activity;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $activities = [
            [
                'name' => '🤝 Networking',
                'color' => '#3082B5',
                'logo' => 'Network.png',
                'sequence' => 1,
                'is_active' => true,
            ],
            [
                'name' => '🎓 Education',
                'color' => '#4B2976',
                'logo' => 'Education.png',
                'sequence' => 2,
                'is_active' => true,
            ],
            [
                'name' => '🏬 Expos / Trade Shows',
                'color' => '#36C1AA',
                'logo' => 'Expos.png',
                'sequence' => 3,
                'is_active' => true,
            ],
            [
                'name' => '🏆 Competitions',
                'color' => '#F2B13A',
                'logo' => 'Competitions.png',
                'sequence' => 4,
                'is_active' => true,
            ],
            [
                'name' => '🥂 Social / Lifestyle',
                'color' => '#CA471E',
                'logo' => 'Lifestyle.png',
                'sequence' => 5,
                'is_active' => true,
            ],
            [
                'name' => '🌐 Hybrid / Digital',
                'color' => '#B53A70',
                'logo' => 'Hybrid.png',
                'sequence' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($activities as $activity) {
            Activity::firstOrCreate(['name' => $activity['name']], $activity);
        }
    }
}
