<?php

use App\Http\Controllers\CheckoutController;
use App\Models\Event;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Event Routes
|--------------------------------------------------------------------------
|
| These routes handle public event pages and ticket purchasing.
| Short URLs (/e/{slug}) provide a concise way to access events.
|
*/

// Shorthand Event URL (rate limited for public access)
// TODO: Create generic event landing page to replace BizSeed-specific page
Route::get('/e/{event:slug}', function (Event $event) {
    // Placeholder - event pages need to be rebuilt
    abort(404, 'Event page coming soon');
})->middleware('throttle:60,1')->name('events.shorthand');

// Public Event Routes (rate limited)
Route::prefix('events')
    ->name('events.')
    ->middleware('throttle:60,1')
    ->group(function () {
        // Event Landing Page
        // TODO: Create generic event landing page to replace BizSeed-specific page
        Route::get('/{event:slug}', function (Event $event) {
            // Placeholder - event pages need to be rebuilt
            abort(404, 'Event page coming soon');
        })->name('show');

        // Ticket Purchase (requires auth)
        // TODO: Create generic ticket purchase page to replace BizSeed-specific page
        Route::middleware(['auth', 'onboarding.complete'])
            ->group(function () {
                Route::get('/{event:slug}/ticket', function (Event $event) {
                    // Placeholder - ticket pages need to be rebuilt
                    abort(404, 'Ticket page coming soon');
                })->name('ticket');
            });
    });

// Checkout Routes (stricter rate limiting for payment endpoints)
Route::middleware(['auth', 'onboarding.complete'])
    ->prefix('checkout')
    ->name('checkout.')
    ->group(function () {
        Route::post('/create-session', [CheckoutController::class, 'createSession'])
            ->middleware('throttle:10,1')
            ->name('create-session');
        Route::get('/success', [CheckoutController::class, 'success'])->name('success');
        Route::get('/cancel', [CheckoutController::class, 'cancel'])->name('cancel');
    });

// Legacy Redirects (BizSeed archived)
// Route::redirect('/events/bizseed', '/events/bizseed')->name('events.bizseed.legacy');
// Route::redirect('/events/bizseed/ticket', '/events/bizseed/ticket')->name('events.bizseed.ticket.legacy');
