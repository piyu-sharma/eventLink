<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Attendee Routes
|--------------------------------------------------------------------------
|
| These routes handle the attendee portal for viewing registered events,
| tickets, and schedules. Routes are user-scoped (not org-scoped).
|
*/

Route::middleware(['auth', 'onboarding.complete', 'throttle:web'])
    ->prefix('my-events')
    ->name('my-events.')
    ->group(function () {
        // List User's Registered Events
        Route::get('/', function () {
            $user = auth()->user();

            $registeredEvents = $user->orders()
                ->with(['event', 'orderItems.ticket'])
                ->where('status', 'completed')
                ->get()
                ->pluck('event')
                ->unique('id')
                ->values();

            return inertia('attendee/MyEvents', [
                'events' => $registeredEvents,
            ]);
        })->name('index');

        // View Specific Event Details
        Route::get('/{event:slug}', function (\App\Models\Event $event) {
            $user = auth()->user();

            $userOrders = $user->orders()
                ->with(['orderItems.ticket'])
                ->where('event_id', $event->id)
                ->where('status', 'completed')
                ->get();

            return inertia('attendee/EventDetails', [
                'event' => $event,
                'orders' => $userOrders,
            ]);
        })->name('show');

        // View/Download Ticket
        Route::get('/{event:slug}/ticket', function (\App\Models\Event $event) {
            $user = auth()->user();

            $userOrders = $user->orders()
                ->with(['orderItems.ticket'])
                ->where('event_id', $event->id)
                ->where('status', 'completed')
                ->get();

            return inertia('attendee/Ticket', [
                'event' => $event,
                'orders' => $userOrders,
            ]);
        })->name('ticket');

        // View Event Schedule
        Route::get('/{event:slug}/schedule', function (\App\Models\Event $event) {
            return inertia('attendee/Schedule', [
                'event' => $event->load('activities'),
            ]);
        })->name('schedule');
    });
