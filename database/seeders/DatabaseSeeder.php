<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed lookup/reference tables first
        $this->call([
            // Base lookup tables
            RoleSeeder::class,
            ChannelSeeder::class,
            OrganizationTypeSeeder::class,
            OrganizationAuthorizationSeeder::class,
            StageSeeder::class,
            ActivitySeeder::class,
            EventRoleSeeder::class,
            KpiSeeder::class,
            KpiUnitSeeder::class,
            TaskCategorySeeder::class,
            CommunityFunctionSeeder::class,
        ]);

        // Create test admin user
        User::create([
            'full_name' => 'Admin User',
            'display_name' => 'admin',
            'email' => 'admin@eventlink.com',
            'password' => bcrypt('password'),
            'onboarding_completed' => true,
            'is_active' => true,
        ]);

        // Optionally seed comprehensive demo data
        // Uncomment the line below to populate with realistic test data
        $this->call(DemoDataSeeder::class);
    }
}
