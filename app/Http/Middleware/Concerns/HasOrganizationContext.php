<?php

namespace App\Http\Middleware\Concerns;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

trait HasOrganizationContext
{
    /**
     * Extract and validate the organization from the request.
     */
    protected function getOrganization(Request $request): Organization
    {
        $organization = $request->route('organization');

        if (! $organization instanceof Organization) {
            abort(404, 'Organization not found.');
        }

        return $organization;
    }

    /**
     * Get the authenticated user or abort.
     */
    protected function getAuthenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Authentication required.');
        }

        return $user;
    }

    /**
     * Get the user's membership in the organization, or abort if not a member.
     *
     * @return \App\Models\Organization The organization with pivot data
     */
    protected function getMembershipOrFail(User $user, Organization $organization): Organization
    {
        $membership = $user->organizations()
            ->where('organizations.id', $organization->id)
            ->first();

        if (! $membership) {
            abort(403, 'You are not a member of this organisation.');
        }

        return $membership;
    }

    /**
     * Check if user is a member of the organization (without aborting).
     */
    protected function isMember(User $user, Organization $organization): bool
    {
        return $user->organizations()
            ->where('organizations.id', $organization->id)
            ->exists();
    }

    /**
     * Check if the user has one of the specified roles in the organization.
     *
     * @param  array<string>  $roles
     */
    protected function hasRole(Organization $membership, array $roles): bool
    {
        return in_array($membership->pivot->role, $roles, true);
    }
}
