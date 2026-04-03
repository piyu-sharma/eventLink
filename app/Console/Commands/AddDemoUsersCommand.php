<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AddDemoUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:add-users {event_id?} {--count=15 : Number of demo users to create}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create demo users and add them as event members';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $eventId = $this->argument('event_id');
        $count = (int) $this->option('count');

        if (!$eventId) {
            $events = Event::orderBy('created_at', 'desc')->take(10)->get(['id', 'name']);

            if ($events->isEmpty()) {
                $this->error('No events found in the database.');
                return 1;
            }

            $this->info('Available events:');
            foreach ($events as $event) {
                $this->line("  - ID: {$event->id} | Name: {$event->name}");
            }

            $eventId = $this->ask('Enter the event ID');
        }

        $event = Event::with('organization')->find($eventId);

        if (!$event) {
            $this->error("Event with ID {$eventId} not found.");
            return 1;
        }

        $this->info("Creating {$count} demo users for event: {$event->name}");
        $this->newLine();

        // Get teams for this organization
        $teams = Team::where('organization_id', $event->organization_id)
            ->where('is_active', true)
            ->get();

        if ($teams->isEmpty()) {
            $this->warn('No teams found. Run: php artisan demo:create-teams first');
            return 1;
        }

        // Demo user data
        $demoUsers = [
            ['name' => 'Sarah Chen', 'email' => 'sarah.chen@demo.com', 'role' => 'Marketing Manager'],
            ['name' => 'Michael Rodriguez', 'email' => 'michael.r@demo.com', 'role' => 'Tech Lead'],
            ['name' => 'Emma Watson', 'email' => 'emma.watson@demo.com', 'role' => 'Content Director'],
            ['name' => 'David Kim', 'email' => 'david.kim@demo.com', 'role' => 'Operations Manager'],
            ['name' => 'Lisa Anderson', 'email' => 'lisa.a@demo.com', 'role' => 'Finance Officer'],
            ['name' => 'James Taylor', 'email' => 'james.t@demo.com', 'role' => 'Design Lead'],
            ['name' => 'Priya Patel', 'email' => 'priya.p@demo.com', 'role' => 'VIP Coordinator'],
            ['name' => 'Marcus Johnson', 'email' => 'marcus.j@demo.com', 'role' => 'Volunteer Manager'],
            ['name' => 'Sophie Martin', 'email' => 'sophie.m@demo.com', 'role' => 'Marketing Associate'],
            ['name' => 'Alex Zhang', 'email' => 'alex.zhang@demo.com', 'role' => 'Tech Support'],
            ['name' => 'Rachel Green', 'email' => 'rachel.g@demo.com', 'role' => 'Content Writer'],
            ['name' => 'Tom Wilson', 'email' => 'tom.w@demo.com', 'role' => 'Logistics Coordinator'],
            ['name' => 'Nina Patel', 'email' => 'nina.p@demo.com', 'role' => 'Accountant'],
            ['name' => 'Chris Lee', 'email' => 'chris.lee@demo.com', 'role' => 'Graphic Designer'],
            ['name' => 'Amy Brown', 'email' => 'amy.brown@demo.com', 'role' => 'Event Assistant'],
        ];

        $created = 0;
        $added = 0;

        foreach (array_slice($demoUsers, 0, $count) as $index => $userData) {
            // Create or get user
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'full_name' => $userData['name'],
                    'display_name' => explode(' ', $userData['name'])[0], // First name
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            if ($user->wasRecentlyCreated) {
                $this->info("  ✓ Created user: {$userData['name']}");
                $created++;
            }

            // Check if already a member
            $exists = EventMember::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->exists();

            if (!$exists) {
                // Assign to team (round-robin)
                $team = $teams[$index % $teams->count()];

                EventMember::create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                    'team_id' => $team->id,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);

                $this->line("    → Added to {$team->name}");
                $added++;
            } else {
                $this->line("  • {$userData['name']} already a member");
            }
        }

        $this->newLine();
        $this->info("✓ Created {$created} new users");
        $this->info("✓ Added {$added} event members");
        $this->newLine();

        // Display team summary
        $this->info('📊 Team Distribution:');
        $this->table(
            ['Team Name', 'Members'],
            $teams->map(function ($team) use ($event) {
                $memberCount = EventMember::where('event_id', $event->id)
                    ->where('team_id', $team->id)
                    ->count();

                return [$team->name, $memberCount];
            })
        );

        $this->newLine();
        $this->info('🎉 Demo setup complete! Your event now has multiple teams with members.');
        $this->info('💡 You can now create tasks and assign them to different team members.');

        return 0;
    }
}
