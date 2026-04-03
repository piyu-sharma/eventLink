<?php

namespace App\Observers;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;

class EventObserver
{
    /**
     * Handle the Event "created" event.
     */
    public function created(Event $event): void
    {
        $this->invalidateOrganizationMembersEventsCount($event);
    }

    /**
     * Handle the Event "deleted" event.
     */
    public function deleted(Event $event): void
    {
        $this->invalidateOrganizationMembersEventsCount($event);
    }

    /**
     * Handle the Event "force deleted" event.
     */
    public function forceDeleted(Event $event): void
    {
        $this->invalidateOrganizationMembersEventsCount($event);
    }

    /**
     * Invalidate the events_count cache for all organization members.
     */
    private function invalidateOrganizationMembersEventsCount(Event $event): void
    {
        if (! $event->organization_id) {
            return;
        }

        $event->organization?->users()
            ->select('users.id')
            ->cursor()
            ->each(function ($user) {
                Cache::forget("user:{$user->id}:events_count");
            });
    }
}
