<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\Organization;
use App\Models\Team;
use Illuminate\Console\Command;

class AssignMembersToTeamsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'event:assign-teams {event_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign event members to teams';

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

        $this->info("Assigning teams to members for event: {$event->name}");

        // Get or create teams for this organization
        $teams = Team::where('organization_id', $event->organization_id)
            ->where('is_active', true)
            ->get();

        if ($teams->isEmpty()) {
            $this->info('No teams found. Creating default teams...');

            $defaultTeams = ['Operations', 'Marketing', 'Logistics'];
            foreach ($defaultTeams as $teamName) {
                Team::create([
                    'organization_id' => $event->organization_id,
                    'name' => $teamName,
                    'is_active' => true,
                    'is_core_team' => true,
                ]);
            }

            $teams = Team::where('organization_id', $event->organization_id)->get();
        }

        $this->info("Found {$teams->count()} teams:");
        foreach ($teams as $team) {
            $this->line("  - {$team->name}");
        }

        // Get all event members without teams
        $members = EventMember::where('event_id', $event->id)
            ->whereNull('team_id')
            ->with('user')
            ->get();

        if ($members->isEmpty()) {
            $this->info('All members already have teams assigned.');
            return 0;
        }

        $this->newLine();
        $this->info("Assigning {$members->count()} members to teams...");

        $updated = 0;
        foreach ($members as $index => $member) {
            $team = $teams[$index % $teams->count()];
            $member->team_id = $team->id;
            $member->save();

            $userName = $member->user->display_name ?? $member->user->full_name ?? $member->user->email;
            $this->info("  ✓ Assigned {$userName} to {$team->name}");
            $updated++;
        }

        $this->newLine();
        $this->info("Successfully assigned {$updated} members to teams.");

        return 0;
    }
}
