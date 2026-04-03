<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteTeamMembersRequest;
use App\Http\Requests\MoveMembersRequest;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Mail\TeamMemberInvitationMail;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\Team;
use App\Models\TeamUser;
use App\Services\MetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function store(StoreTeamRequest $request, Organization $organization): RedirectResponse
    {
        $team = Team::create([
            'organization_id' => $organization->id,
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'is_core_team' => false,
        ]);

        // Create module authorizations
        $modules = $request->validated('modules', []);
        foreach ($modules as $module) {
            $team->authorizations()->create([
                'authorization_id' => $module['authorization_id'],
                'permission_level' => $module['permission_level'],
            ]);
        }

        // Track team creation
        MetricsService::increment('team.created');

        return redirect()
            ->route('org.manage', $organization)
            ->with('success', 'Team created successfully!');
    }

    public function update(UpdateTeamRequest $request, Organization $organization, Team $team): RedirectResponse
    {
        if ($team->organization_id !== $organization->id) {
            abort(404);
        }

        // Prevent editing core teams
        if ($team->is_core_team) {
            return back()->withErrors(['team' => 'Cannot edit the core team.']);
        }

        $this->authorize('update', [$team, $organization]);

        DB::transaction(function () use ($request, $team) {
            // Update team details
            $team->update([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
            ]);

            // Sync authorizations - delete existing and create new
            $team->authorizations()->delete();

            $modules = $request->validated('modules', []);
            foreach ($modules as $module) {
                $team->authorizations()->create([
                    'authorization_id' => $module['authorization_id'],
                    'permission_level' => $module['permission_level'],
                ]);
            }
        });

        // Track team update
        MetricsService::increment('team.updated');

        return redirect()
            ->route('org.manage', $organization)
            ->with('success', 'Team updated successfully!');
    }

    public function moveMembers(MoveMembersRequest $request, Organization $organization): RedirectResponse
    {
        $moves = $request->validated('moves');
        $primaryOwnerId = $organization->owner_id;

        // Validate all teams belong to this organization
        $teamIds = collect($moves)->pluck('fromTeamId')
            ->merge(collect($moves)->pluck('toTeamId'))
            ->unique();

        $validTeams = Team::query()
            ->where('organization_id', $organization->id)
            ->whereIn('id', $teamIds)
            ->pluck('id');

        if ($validTeams->count() !== $teamIds->count()) {
            return redirect()
                ->back()
                ->withErrors(['moves' => 'One or more teams do not belong to this organization.']);
        }

        // Check if trying to move primary owner from core team
        $coreTeam = Team::query()
            ->where('organization_id', $organization->id)
            ->where('is_core_team', true)
            ->first();

        foreach ($moves as $move) {
            if ($move['userId'] === $primaryOwnerId && $coreTeam && $move['fromTeamId'] === $coreTeam->id) {
                return redirect()
                    ->back()
                    ->withErrors(['moves' => 'The primary owner cannot be moved from the core team.']);
            }
        }

        // Perform the moves in a transaction
        DB::transaction(function () use ($moves) {
            foreach ($moves as $move) {
                // Delete the record from the source team
                TeamUser::query()
                    ->where('user_id', $move['userId'])
                    ->where('team_id', $move['fromTeamId'])
                    ->delete();

                // Add to destination team if not already a member
                $existsInDestination = TeamUser::query()
                    ->where('user_id', $move['userId'])
                    ->where('team_id', $move['toTeamId'])
                    ->exists();

                if (! $existsInDestination) {
                    TeamUser::create([
                        'user_id' => $move['userId'],
                        'team_id' => $move['toTeamId'],
                        'joined_at' => now(),
                    ]);
                }
            }
        });

        // Track members moved
        $moveCount = count($moves);
        MetricsService::increment('team.members_moved', ['count' => (string) $moveCount]);

        return redirect()
            ->route('org.manage', $organization)
            ->with('success', 'Team members moved successfully!');
    }

    public function destroy(Organization $organization, Team $team): RedirectResponse
    {
        if ($team->organization_id !== $organization->id) {
            abort(404);
        }

        if ($team->is_core_team) {
            return back()->withErrors(['team' => 'Cannot delete the core team.']);
        }

        $team->delete();

        // Track team deletion
        MetricsService::increment('team.deleted');

        return back()->with('success', 'Team deleted successfully!');
    }

    public function inviteMembers(InviteTeamMembersRequest $request, Organization $organization, Team $team): RedirectResponse
    {
        // Return validation error instead of 404 for better UX
        if ($team->organization_id !== $organization->id) {
            return back()->withErrors(['team' => 'This team no longer exists or has been moved.']);
        }

        $this->authorize('inviteMembers', [$team, $organization]);

        $membersAdded = 0;
        $invitationsSent = 0;

        DB::transaction(function () use ($request, $organization, $team, &$membersAdded, &$invitationsSent) {
            // Handle existing members (add directly to team)
            foreach ($request->validated('existingMemberIds', []) as $memberId) {
                // Skip if already in team (idempotent)
                if (! $team->members()->where('users.id', $memberId)->exists()) {
                    $team->members()->attach($memberId, [
                        'joined_at' => now(),
                    ]);
                    $membersAdded++;
                }
            }

            // Handle new email invitations
            foreach ($request->validated('newEmails', []) as $email) {
                // Skip if already org member
                if ($organization->users()->where('email', $email)->exists()) {
                    continue;
                }

                // Skip if pending invitation already exists for this org
                $existingInvitation = OrganizationInvitation::query()
                    ->where('organization_id', $organization->id)
                    ->where('email', $email)
                    ->pending()
                    ->first();

                if ($existingInvitation) {
                    continue;
                }

                // Create invitation with team_id
                $invitation = OrganizationInvitation::create([
                    'organization_id' => $organization->id,
                    'invited_by' => auth()->id(),
                    'email' => $email,
                    'role' => 'member',
                    'team_id' => $team->id,
                    'token' => Str::uuid()->toString(),
                    'expires_at' => now()->addDays(7),
                ]);

                $acceptUrl = URL::temporarySignedRoute(
                    'invitations.accept',
                    $invitation->expires_at,
                    ['token' => $invitation->token]
                );

                // Queue email for reliability
                Mail::to($email)->queue(
                    new TeamMemberInvitationMail($invitation, $organization, $team, $acceptUrl)
                );
                $invitationsSent++;
            }
        });

        // Build dynamic success message
        $messages = [];
        if ($membersAdded > 0) {
            $messages[] = "{$membersAdded} member".($membersAdded > 1 ? 's' : '').' added';
        }
        if ($invitationsSent > 0) {
            $messages[] = "{$invitationsSent} invitation".($invitationsSent > 1 ? 's' : '').' sent';
        }

        $successMessage = count($messages) > 0
            ? implode(', ', $messages).'!'
            : 'No changes were made.';

        // Track team member invitations (includes both added and invited)
        $totalInvited = $membersAdded + $invitationsSent;
        if ($totalInvited > 0) {
            MetricsService::increment('team.members_invited', ['count' => (string) $totalInvited]);
        }

        return redirect()->back()->with('success', $successMessage);
    }
}
