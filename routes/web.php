<?php

use App\Http\Controllers\ImageProxyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Main entry point for web routes. Routes are organised into separate
| files for maintainability:
|
| - auth.php         Authentication (login, register, password reset)
| - onboarding.php   4-step onboarding flow
| - organization.php Organization selection and org-scoped routes
| - organiser.php    Organiser portal routes
| - settings.php     User settings
|
| ARCHIVED (moved to /archive):
| - events.php       Public event pages and checkout (archived)
| - attendee.php     My-events attendee portal (archived)
|
*/

// Home / Portal Selection
Route::get('/', function () {
    return inertia('Home');
})->middleware(['auth', 'onboarding.complete'])->name('home');

// Testing Routes (development only)
if (app()->environment('local', 'testing')) {
    Route::get('/testing', function () {
        return inertia('testing/Testing');
    })->name('testing');

    Route::get('/testing/event', function () {
        return inertia('testing/Event');
    })->name('testing.event');

    Route::get('/testing/hello', function () {
        return inertia('testing/Hello');
    })->name('testing.hello');
}

// ARCHIVED: Stripe Webhook (moved to archive/stripe-payments)
// Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
//     ->middleware('throttle.webhook')
//     ->name('stripe.webhook');

// Image Proxy (no auth - needed for downloading tickets)
Route::get('/proxy/image', [ImageProxyController::class, 'proxy'])->name('image.proxy');

/*
|--------------------------------------------------------------------------
| Include Route Files
|--------------------------------------------------------------------------
*/

require __DIR__.'/onboarding.php';
require __DIR__.'/organization.php';
require __DIR__.'/organiser.php';
require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

// ARCHIVED: Public events and attendee portal (moved to archive/)
// require __DIR__.'/events.php';
// require __DIR__.'/attendee.php';
