<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasOrganization
{
    /**
     * Handle an incoming request.
     *
     * Ensures the authenticated user has an active organization before accessing protected routes.
     * Redirects users without an active organization to the organization selection page.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Check if user is authenticated and has onboarding completed
        if (! $user || ! $user->onboarding_completed) {
            return $next($request);
        }

        // Check if user has an active organization
        if (! $user->active_organization_id) {
            // Check if the user is already on the organization page to prevent redirect loop
            if ($request->routeIs('organizations.*') || $request->routeIs('org.*')) {
                return $next($request);
            }

            return redirect()->route('organizations.index');
        }

        return $next($request);
    }
}
