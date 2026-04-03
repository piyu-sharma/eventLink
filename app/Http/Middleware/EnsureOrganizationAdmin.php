<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\HasOrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationAdmin
{
    use HasOrganizationContext;

    private const ADMIN_ROLES = ['owner', 'co_owner', 'admin'];

    /**
     * Verify that the authenticated user is an admin (owner, co_owner, or admin) of the organization.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $this->getOrganization($request);
        $user = $this->getAuthenticatedUser($request);
        $membership = $this->getMembershipOrFail($user, $organization);

        if (! $this->hasRole($membership, self::ADMIN_ROLES)) {
            abort(403, 'You must be an administrator to access this page.');
        }

        return $next($request);
    }
}
