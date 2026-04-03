<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\OrganizationCollaboration;
use App\Models\OrganizationExecutor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamManagementController extends Controller
{
    public function index(Organization $organization): Response
    {
        $organization->load([
            'collaboratingOrganizations' => function ($query) {
                $query->where('organization_collaborations.status', 'accepted')
                    ->with(['organizationType', 'ownerUser']);
            },
            'teams' => function ($query) {
                $query->where('is_active', true)
                    ->with(['members']);
            },
            'users' => function ($query) {
                $query->whereIn('organization_user.role', ['admin', 'owner', 'co_owner']);
            },
        ]);

        // Get saved executors from database
        \Log::info('Loading executors for organization', ['organization_id' => $organization->id]);

        $executors = OrganizationExecutor::where('organization_id', $organization->id)
            ->with('user')
            ->get()
            ->groupBy('team_id');

        \Log::info('Found executors', ['count' => $executors->count(), 'data' => $executors->toArray()]);

        $savedExecutors = [];
        foreach ($executors as $teamId => $teamExecutors) {
            $savedExecutors[] = [
                'team_id' => $teamId,
                'member_ids' => $teamExecutors->pluck('user_id')->toArray(),
            ];
        }

        \Log::info('Prepared savedExecutors', ['savedExecutors' => $savedExecutors]);

        $savedApproverId = $organization->current_approver_id;
        \Log::info('Current approver', ['savedApproverId' => $savedApproverId]);

        return Inertia::render('organiser/TeamManagement', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'description' => $organization->description,
                'logo_url' => $organization->logo_url,
                'collaboratingOrganizations' => $organization->collaboratingOrganizations->map(fn ($org) => [
                    'id' => $org->id,
                    'name' => $org->name,
                    'slug' => $org->slug,
                    'logo_url' => $org->logo_url,
                    'organizationType' => $org->organizationType?->name,
                    'owner' => $org->ownerUser ? [
                        'name' => $org->ownerUser->full_name,
                        'avatar' => $org->ownerUser->profile_photo_url,
                    ] : null,
                ]),
                'teams' => $organization->teams->map(fn ($team) => [
                    'id' => $team->id,
                    'name' => $team->name,
                    'description' => $team->description,
                    'is_core_team' => $team->is_core_team,
                    'members_count' => $team->members->count(),
                    'members' => $team->members->map(fn ($member) => [
                        'id' => $member->id,
                        'name' => $member->full_name,
                        'email' => $member->email,
                        'avatar' => $member->profile_photo_url,
                        'role' => $member->pivot->role,
                    ]),
                ]),
                'approvers' => $organization->users->map(fn ($user) => [
                    'id' => $user->id,
                    'name' => $user->full_name,
                    'email' => $user->email,
                    'avatar' => $user->profile_photo_url,
                    'role' => $user->pivot->role,
                    'title' => $user->pivot->title,
                ]),
            ],
            'savedExecutors' => $savedExecutors,
            'savedApproverId' => $savedApproverId,
        ]);
    }

    public function inviteCollaboration(Request $request, Organization $organization): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|uuid|exists:organizations,id',
        ]);

        OrganizationCollaboration::create([
            'organization_id' => $organization->id,
            'collaborator_organization_id' => $validated['organization_id'],
            'invited_by' => auth()->id(),
            'status' => 'pending',
        ]);

        return back()->with('success', 'Collaboration invitation sent successfully.');
    }

    public function acceptCollaboration(Request $request, Organization $organization, OrganizationCollaboration $collaboration): \Illuminate\Http\RedirectResponse
    {
        $collaboration->update([
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        return back()->with('success', 'Collaboration accepted successfully.');
    }

    public function rejectCollaboration(Request $request, Organization $organization, OrganizationCollaboration $collaboration): \Illuminate\Http\RedirectResponse
    {
        $collaboration->update([
            'status' => 'rejected',
            'rejected_at' => now(),
        ]);

        return back()->with('success', 'Collaboration rejected.');
    }

    public function saveExecutors(Request $request, Organization $organization): \Illuminate\Http\RedirectResponse
    {
        \Log::info('saveExecutors called', [
            'organization_id' => $organization->id,
            'request_data' => $request->all(),
        ]);

        $validated = $request->validate([
            'executors' => 'required|array',
            'executors.*.team_id' => 'required|uuid|exists:teams,id',
            'executors.*.member_ids' => 'required|array',
            'executors.*.member_ids.*' => 'required|uuid|exists:users,id',
        ]);

        \Log::info('Validation passed', ['validated' => $validated]);

        // Delete existing executors for this organization
        $deletedCount = OrganizationExecutor::where('organization_id', $organization->id)->delete();
        \Log::info('Deleted existing executors', ['count' => $deletedCount]);

        // Create new executors
        $createdCount = 0;
        foreach ($validated['executors'] as $executor) {
            foreach ($executor['member_ids'] as $memberId) {
                OrganizationExecutor::create([
                    'organization_id' => $organization->id,
                    'team_id' => $executor['team_id'],
                    'user_id' => $memberId,
                ]);
                $createdCount++;
            }
        }

        \Log::info('Created new executors', ['count' => $createdCount]);

        return back();
    }

    public function changeApprover(Request $request, Organization $organization): \Illuminate\Http\RedirectResponse
    {
        \Log::info('changeApprover called', [
            'organization_id' => $organization->id,
            'request_data' => $request->all(),
        ]);

        $validated = $request->validate([
            'approver_id' => 'required|uuid|exists:users,id',
        ]);

        // Verify the user is part of the organization
        if (! $organization->users()->where('users.id', $validated['approver_id'])->exists()) {
            \Log::warning('User is not part of organization', ['approver_id' => $validated['approver_id']]);
            return back()->withErrors(['approver_id' => 'Selected user is not part of this organization.']);
        }

        // Update organization's current approver
        $organization->update([
            'current_approver_id' => $validated['approver_id'],
        ]);

        \Log::info('Approver updated successfully', [
            'new_approver_id' => $validated['approver_id'],
        ]);

        return back();
    }
}
