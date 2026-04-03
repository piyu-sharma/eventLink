<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\Organization;
use App\Models\Team;
use Illuminate\Console\Command;

class CreateDemoTeamsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:create-teams {event_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create demo teams and assign event members to them';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $eventId = $this->argument('event_id');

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

        $this->info("Creating demo teams for event: {$event->name}");
        $this->info("Organization: {$event->organization->name}");
        $this->newLine();

        // Define demo teams
        $demoTeams = [
            [
                'name' => 'Operations Team',
                'description' => 'Handles day-to-day event operations and logistics',
                'is_core_team' => true,
            ],
            [
                'name' => 'Marketing Team',
                'description' => 'Manages event promotion, social media, and PR',
                'is_core_team' => true,
            ],
            [
                'name' => 'Technical Team',
                'description' => 'Handles AV, IT infrastructure, and technical setup',
                'is_core_team' => false,
            ],
            [
                'name' => 'Content Team',
                'description' => 'Manages speaker coordination and content creation',
                'is_core_team' => false,
            ],
            [
                'name' => 'Finance Team',
                'description' => 'Handles budgeting, payments, and financial tracking',
                'is_core_team' => false,
            ],
            [
                'name' => 'Design Team',
                'description' => 'Creates visual assets, branding, and event materials',
                'is_core_team' => false,
            ],
            [
                'name' => 'VIP Management',
                'description' => 'Manages VIP guests, speakers, and special attendees',
                'is_core_team' => false,
            ],
            [
                'name' => 'Volunteer Coordination',
                'description' => 'Recruits, trains, and manages event volunteers',
                'is_core_team' => false,
            ],
        ];

        // Create teams
        $createdTeams = [];
        foreach ($demoTeams as $teamData) {
            $team = Team::firstOrCreate(
                [
                    'organization_id' => $event->organization_id,
                    'name' => $teamData['name'],
                ],
                [
                    'description' => $teamData['description'],
                    'is_core_team' => $teamData['is_core_team'],
                    'is_active' => true,
                ]
            );

            $createdTeams[] = $team;
            $status = $team->wasRecentlyCreated ? '✓ Created' : '• Already exists';
            $this->info("{$status}: {$team->name}");
        }

        $this->newLine();
        $this->info('Assigning event members to teams...');
        $this->newLine();

        // Get all event members
        $eventMembers = EventMember::where('event_id', $event->id)
            ->with('user')
            ->get();

        if ($eventMembers->isEmpty()) {
            $this->warn('No event members found. Please add members first using: php artisan event:add-members');
            return 1;
        }

        // Distribute members across teams
        $assigned = 0;
        foreach ($eventMembers as $index => $member) {
            $team = $createdTeams[$index % count($createdTeams)];

            $userName = $member->user->display_name ?? $member->user->full_name ?? $member->user->email;
            $previousTeamId = $member->team_id;

            $member->team_id = $team->id;
            $member->save();

            if ($previousTeamId) {
                $this->line("  ↻ Reassigned {$userName} to {$team->name}");
            } else {
                $this->info("  ✓ Assigned {$userName} to {$team->name}");
            }

            $assigned++;
        }

        $this->newLine();
        $this->info("Successfully assigned {$assigned} members across " . count($createdTeams) . " teams!");
        $this->newLine();

        // Display summary
        $this->info('📊 Team Summary:');
        $this->table(
            ['Team Name', 'Members', 'Type'],
            collect($createdTeams)->map(function ($team) use ($event) {
                $memberCount = EventMember::where('event_id', $event->id)
                    ->where('team_id', $team->id)
                    ->count();

                return [
                    $team->name,
                    $memberCount,
                    $team->is_core_team ? 'Core Team' : 'Support Team',
                ];
            })
        );

        return 0;
    }
}
