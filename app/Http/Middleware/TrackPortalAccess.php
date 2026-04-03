<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackPortalAccess
{
    /**
     * Handle an incoming request.
     *
     * Tracks when a user accesses a role-specific portal by updating the last_accessed_at timestamp.
     */
    public function handle(Request $request, Closure $next, string $roleName): Response
    {
        if ($request->user()) {
            $request->user()->updateLastAccessedRole($roleName);
        }

        return $next($request);
    }
}
