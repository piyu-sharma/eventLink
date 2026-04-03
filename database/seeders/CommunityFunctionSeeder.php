<?php

namespace Database\Seeders;

use App\Models\CommunityFunction;
use Illuminate\Database\Seeder;

class CommunityFunctionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $functions = [
            [
                'code' => 'chat',
                'name' => 'Chat',
                'description' => 'Real-time messaging between community members',
                'sequence' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'forum',
                'name' => 'Forum',
                'description' => 'Discussion forums and threads',
                'sequence' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'polls',
                'name' => 'Polls',
                'description' => 'Community polling and voting',
                'sequence' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'qa',
                'name' => 'Q&A',
                'description' => 'Question and answer sessions',
                'sequence' => 4,
                'is_active' => true,
            ],
            [
                'code' => 'announcements',
                'name' => 'Announcements',
                'description' => 'Official announcements and updates',
                'sequence' => 5,
                'is_active' => true,
            ],
            [
                'code' => 'networking',
                'name' => 'Networking',
                'description' => 'Professional networking features',
                'sequence' => 6,
                'is_active' => true,
            ],
            [
                'code' => 'resources',
                'name' => 'Resources',
                'description' => 'Shared resources and materials',
                'sequence' => 7,
                'is_active' => true,
            ],
        ];

        foreach ($functions as $function) {
            CommunityFunction::firstOrCreate(['code' => $function['code']], $function);
        }
    }
}
