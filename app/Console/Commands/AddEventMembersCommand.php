<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\User;
use Illuminate\Console\Command;

class AddEventMembersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'event:add-members {event_id? : The event ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add event members to an event for testing';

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

        $event = Event::find($eventId);

        if (!$event) {
            $this->error("Event with ID {$eventId} not found.");
            return 1;
        }

        $this->info("Adding members to event: {$event->name}");

        // Get all users
        $users = User::orderBy('created_at', 'desc')->take(5)->get();

        if ($users->isEmpty()) {
            $this->error('No users found in the database.');
            return 1;
        }

        $added = 0;
        foreach ($users as $user) {
            $exists = EventMember::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->exists();

            $userName = $user->display_name ?? $user->full_name ?? $user->nick_name ?? $user->email;

            if ($exists) {
                $this->line("  Skipping {$userName} - already a member");
                continue;
            }

            EventMember::create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $this->info("  ✓ Added {$userName} ({$user->email})");
            $added++;
        }

        $this->newLine();
        $this->info("Successfully added {$added} members to the event.");

        return 0;
    }
}
