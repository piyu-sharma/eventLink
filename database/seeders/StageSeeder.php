<?php

namespace Database\Seeders;

use App\Models\Stage;
use Illuminate\Database\Seeder;

class StageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stages = [
            [
                'name' => 'Pre-Event',
                'color' => '#4B2976',
                'sequence' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Mid-Event',
                'color' => '#6D2976',
                'sequence' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Post-Event',
                'color' => '#903481',
                'sequence' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($stages as $stage) {
            Stage::firstOrCreate(['name' => $stage['name']], $stage);
        }
    }
}
