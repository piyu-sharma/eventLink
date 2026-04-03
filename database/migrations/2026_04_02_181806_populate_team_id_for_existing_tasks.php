<?php

use App\Models\EventTask;
use App\Models\EventMember;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Populate team_id for existing tasks based on owner's team
        $tasks = EventTask::whereNull('team_id')
            ->whereNotNull('owner_id')
            ->get();

        foreach ($tasks as $task) {
            // Get the owner's team from event_members
            $eventMember = EventMember::where('event_id', $task->event_id)
                ->where('user_id', $task->owner_id)
                ->whereNotNull('team_id')
                ->first();

            if ($eventMember && $eventMember->team_id) {
                $task->update(['team_id' => $eventMember->team_id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse this data migration
    }
};
