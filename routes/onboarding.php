<?php

use App\Http\Controllers\OnboardingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Onboarding Routes
|--------------------------------------------------------------------------
|
| These routes handle the 4-step onboarding flow for new users.
| All routes are protected by auth and onboarding.incomplete middleware.
|
*/

Route::middleware(['auth', 'onboarding.incomplete', 'throttle:web'])
    ->prefix('onboarding')
    ->name('onboarding.')
    ->group(function () {
        // Step 1: Basic Information
        Route::get('/', [OnboardingController::class, 'showBasic'])->name('basic');
        Route::post('/', [OnboardingController::class, 'storeBasic'])->name('basic.store');

        // Step 2: Position Information
        Route::get('/position', [OnboardingController::class, 'showPosition'])->name('position');
        Route::post('/position', [OnboardingController::class, 'storePosition'])->name('position.store');

        // Step 3: Design Selection
        Route::get('/design', [OnboardingController::class, 'showDesign'])->name('design');
        Route::post('/design', [OnboardingController::class, 'storeDesign'])->name('design.store');

        // Step 4: Completion
        Route::get('/complete', [OnboardingController::class, 'showComplete'])->name('complete');
        Route::post('/complete', [OnboardingController::class, 'completeOnboarding'])->name('complete.store');

        // Utility Routes
        Route::post('/check-id-name', [OnboardingController::class, 'checkIdName'])
            ->middleware('throttle:30,1')
            ->name('check-id-name');

        Route::post('/avatar', [OnboardingController::class, 'uploadAvatar'])->name('avatar.upload');
        Route::delete('/avatar', [OnboardingController::class, 'deleteAvatar'])->name('avatar.delete');

        Route::get('/locations/search', [OnboardingController::class, 'searchLocations'])
            ->middleware('throttle:60,1')
            ->name('locations.search');
    });
