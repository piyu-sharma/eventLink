<?php

namespace Database\Seeders;

use App\Models\Channel;
use Illuminate\Database\Seeder;

class ChannelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $channels = [
            [
                'code' => 'linkedin',
                'name' => 'LinkedIn',
                'logo' => '/storage/icons/social/linkedin.svg',
                'is_active' => true,
            ],
            [
                'code' => 'google',
                'name' => 'Google',
                'logo' => '/storage/icons/social/google.svg',
                'is_active' => true,
            ],
            [
                'code' => 'microsoft',
                'name' => 'Microsoft',
                'logo' => '/storage/icons/social/microsoft.svg',
                'is_active' => true,
            ],
            [
                'code' => 'facebook',
                'name' => 'Facebook',
                'logo' => '/storage/icons/social/facebook-gradient.svg',
                'is_active' => true,
            ],
            [
                'code' => 'line',
                'name' => 'LINE',
                'logo' => '/storage/icons/social/line.svg',
                'is_active' => true,
            ],
            [
                'code' => 'twitter',
                'name' => 'Twitter',
                'logo' => '/storage/icons/social/x-gradient.svg',
                'is_active' => true,
            ],
            [
                'code' => 'instagram',
                'name' => 'Instagram',
                'logo' => '/storage/icons/social/instagram-gradient.svg',
                'is_active' => true,
            ],
        ];

        foreach ($channels as $channel) {
            Channel::firstOrCreate(
                ['code' => $channel['code']],
                $channel
            );
        }
    }
}
