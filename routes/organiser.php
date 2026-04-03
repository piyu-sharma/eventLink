<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\EventTaskController;
use App\Http\Controllers\TaskDetailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Organiser Portal Routes
|--------------------------------------------------------------------------
|
| These routes handle the organiser portal for event management.
| All routes are org-scoped and track portal access.
|
*/

Route::middleware(['auth', 'onboarding.complete', 'org.member', 'org.bind', 'track.portal:organizer', 'throttle:web'])
    ->prefix('org/{organization:slug}/organiser')
    ->name('organiser.')
    ->group(function () {
        // Organiser Dashboard
        Route::get('/{event:slug}', [EventController::class, 'show'])->scopeBindings()->name('dashboard');

        // Events Management (old Event.vue replaced by Dashboard workspace)
        Route::redirect('/events', '.')->name('events');

        // Event Tasks
        Route::prefix('{event:slug}/tasks')
            ->scopeBindings()
            ->name('tasks.')
            ->group(function () {
                Route::get('/', [EventTaskController::class, 'index'])->name('index');
                Route::get('/form-data', [EventTaskController::class, 'getFormData'])->name('form-data');
                Route::post('/', [EventTaskController::class, 'store'])->name('store');

                // Task Details
                Route::get('/{task}', [TaskDetailController::class, 'show'])->name('show');
                Route::patch('/{task}', [TaskDetailController::class, 'update'])->name('update');
                Route::post('/{task}/comments', [TaskDetailController::class, 'addComment'])->name('comments.store');

                // Task Folders
                Route::post('/{task}/folders', [TaskDetailController::class, 'createFolder'])->name('folders.store');
                Route::get('/{task}/folders/{folder}', [TaskDetailController::class, 'getFolderDocuments'])->name('folders.documents');

                // Task Documents
                Route::post('/{task}/folders/{folder}/documents', [TaskDetailController::class, 'uploadDocument'])->name('folders.documents.upload');
                Route::get('/{task}/folders/{folder}/documents/{document}', [TaskDetailController::class, 'downloadDocument'])->name('folders.documents.download');
                Route::delete('/{task}/folders/{folder}/documents/{document}', [TaskDetailController::class, 'deleteDocument'])->name('folders.documents.delete');
            });

        // Future: Event-specific management routes
        // Route::prefix('events/{event:slug}')
        //     ->name('events.')
        //     ->group(function () {
        //         Route::get('/', [EventManagementController::class, 'show'])->name('show');
        //         Route::get('/tasks', [TaskController::class, 'index'])->name('tasks');
        //         Route::get('/tickets', [TicketController::class, 'index'])->name('tickets');
        //         Route::get('/attendees', [AttendeeController::class, 'index'])->name('attendees');
        //     });
    });

// Legacy Redirects
Route::redirect('/organiser/dashboard', '/organizations')->name('organiser.dashboard.legacy');
Route::redirect('/organiser/event', '/organizations')->name('organiser.event.legacy');
