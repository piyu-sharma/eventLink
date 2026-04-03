<?php

namespace App\Policies;

use App\Enums\OrganizationPermission;
use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use App\Services\OrganizationPermissionService;

class TeamPolicy
{
    /**
     * Determine whether the user can invite members to the team.
     */
    public function inviteMembers(User $user, Team $team, Organization $organization): bool
    {
        return OrganizationPermissionService::hasPermission(
            $user,
            $organization,
            OrganizationPermission::InviteMembers
        );
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Team $team): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Organization $organization): bool
    {
        return OrganizationPermissionService::hasPermission(
            $user,
            $organization,
            OrganizationPermission::CreateTeams
        );
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Team $team, Organization $organization): bool
    {
        // Core teams cannot be edited
        if ($team->is_core_team) {
            return false;
        }

        return OrganizationPermissionService::hasPermission(
            $user,
            $organization,
            OrganizationPermission::EditTeams
        );
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Team $team, Organization $organization): bool
    {
        // Core teams cannot be deleted
        if ($team->is_core_team) {
            return false;
        }

        return OrganizationPermissionService::hasPermission(
            $user,
            $organization,
            OrganizationPermission::DeleteTeams
        );
    }

    /**
     * Determine whether the user can assign members to teams.
     */
    public function assignMembers(User $user, Organization $organization): bool
    {
        return OrganizationPermissionService::hasPermission(
            $user,
            $organization,
            OrganizationPermission::AssignMembersToTeams
        );
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Team $team): bool
    {
        return true;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Team $team): bool
    {
        return true;
    }
}
