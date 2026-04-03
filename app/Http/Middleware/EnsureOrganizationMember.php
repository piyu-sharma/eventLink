<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\HasOrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationMember
{
    use HasOrganizationContext;

    /**
     * Verify that the authenticated user is a member of the organization in the URL.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $this->getOrganization($request);
        $user = $this->getAuthenticatedUser($request);

        if (! $this->isMember($user, $organization)) {
            abort(403, 'You are not a member of this organisation.');
        }

        return $next($request);
    }
}
