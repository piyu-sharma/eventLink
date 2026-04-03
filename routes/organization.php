<?php

use App\Http\Controllers\ApproverController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Organization Routes
|--------------------------------------------------------------------------
|
| These routes handle organization selection and org-scoped functionality.
| Organization context routes use the {organization:slug} parameter.
|
*/

// Organization Selection (before entering org context)
Route::middleware(['auth', 'onboarding.complete', 'throttle:web'])
    ->prefix('organizations')
    ->name('organizations.')
    ->group(function () {
        Route::get('/', [OrganizationController::class, 'index'])->name('index');
        Route::post('/', [OrganizationController::class, 'store'])->name('store');
        Route::post('/{organization:slug}/set-active', [OrganizationController::class, 'setActive'])->name('set-active');
    });

// Organization Context Routes
Route::middleware(['auth', 'onboarding.complete', 'org.member', 'org.bind', 'throttle:web'])
    ->prefix('org/{organization:slug}')
    ->name('org.')
    ->group(function () {
        // Organization Dashboard
        Route::get('/', [OrganizationController::class, 'dashboard'])->name('dashboard');

        // Organization Manage (all members can view, admin controls gated by canManage prop)
        Route::get('/manage', [OrganizationController::class, 'manage'])->name('manage');

        // Team Management
        Route::get('/team-management', [TeamManagementController::class, 'index'])->name('team-management');
        Route::post('/team-management/executors', [TeamManagementController::class, 'saveExecutors'])->name('team-management.executors');
        Route::post('/team-management/approver', [TeamManagementController::class, 'changeApprover'])->name('team-management.approver');

        // Approver Dashboard
        Route::get('/approver', [ApproverController::class, 'dashboard'])->name('approver.dashboard');
        Route::get('/approver/tasks', [ApproverController::class, 'getTasks'])->name('approver.tasks');
        Route::get('/approver/tasks/form-data', [ApproverController::class, 'getFormData'])->name('approver.tasks.form-data');
        Route::get('/approver/teams/{team}/members', [ApproverController::class, 'getTeamMembers'])->name('approver.teams.members');
        Route::post('/approver/tasks', [ApproverController::class, 'storeTask'])->name('approver.tasks.store');

        // Organization Events
        Route::prefix('events')
            ->name('events.')
            ->group(function () {
                Route::get('/', [OrganizationController::class, 'events'])->name('index');
                Route::get('/{event:slug}', [EventController::class, 'show'])->name('show');
            });

        // Organization Settings (admin only)
        Route::middleware('org.admin')
            ->prefix('settings')
            ->name('settings.')
            ->group(function () {
                Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
                Route::post('/teams/{team}/invite-members', [TeamController::class, 'inviteMembers'])->name('teams.invite-members');
                Route::post('/teams/move-members', [TeamController::class, 'moveMembers'])->name('teams.move-members');
                Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
                Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
                Route::post('/teams/invite-co-owner', [OrganizationController::class, 'inviteCoOwner'])->name('teams.invite-co-owner');
                Route::post('/teams/invite-admin', [OrganizationController::class, 'inviteAdmin'])->name('teams.invite-admin');
                Route::post('/invite-members', [OrganizationController::class, 'inviteMembers'])->name('invite-members');
                Route::get('/members/{user}/profile', [OrganizationController::class, 'getMemberProfile'])->name('members.profile');
                Route::get('/members/{user}/permissions', [OrganizationController::class, 'getMemberPermissions'])->name('members.permissions');
                Route::put('/members/{user}/permissions', [OrganizationController::class, 'updateMemberPermissions'])->name('members.permissions.update');

                // Team Management Collaboration
                Route::post('/collaborations/invite', [TeamManagementController::class, 'inviteCollaboration'])->name('collaborations.invite');
                Route::post('/collaborations/{collaboration}/accept', [TeamManagementController::class, 'acceptCollaboration'])->name('collaborations.accept');
                Route::post('/collaborations/{collaboration}/reject', [TeamManagementController::class, 'rejectCollaboration'])->name('collaborations.reject');
            });

        // Organization Management (owner only)
        Route::middleware('org.owner')
            ->group(function () {
                Route::delete('/', [OrganizationController::class, 'destroy'])->name('destroy');
            });
    });

// Invitation Acceptance (signed URL, optional auth)
Route::middleware(['signed', 'throttle:web'])
    ->get('/invitations/{token}/accept', [OrganizationController::class, 'acceptInvitation'])
    ->name('invitations.accept');

// All Events Page (events from all user's organizations)
Route::middleware(['auth', 'onboarding.complete', 'throttle:web'])
    ->prefix('events')
    ->name('events.')
    ->group(function () {
        Route::get('/', [EventController::class, 'index'])->name('index');
        Route::post('/', [EventController::class, 'store'])->name('store');
    });

// Legacy Redirects
Route::redirect('/organization', '/organizations')->name('organization.index.legacy');
Route::redirect('/organization/teams', '/organizations')->name('organization.teams.legacy');
Route::redirect('/organization/events', '/events')->name('organization.events.legacy');
