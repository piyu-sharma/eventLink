<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\HasOrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationOwner
{
    use HasOrganizationContext;

    /**
     * Verify that the authenticated user is the owner of the organization.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $this->getOrganization($request);
        $user = $this->getAuthenticatedUser($request);
        $membership = $this->getMembershipOrFail($user, $organization);

        if (! $this->hasRole($membership, ['owner'])) {
            abort(403, 'Only the organisation owner can perform this action.');
        }

        return $next($request);
    }
}
