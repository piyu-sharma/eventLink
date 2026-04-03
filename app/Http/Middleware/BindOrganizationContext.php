<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class BindOrganizationContext
{
    /**
     * Bind the organization context from the URL and update user's active organization.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');

        if ($organization instanceof Organization) {
            // Share organization with all views
            View::share('currentOrganization', $organization);

            // Update user's active organization if different
            $user = $request->user();
            if ($user && $user->active_organization_id !== $organization->id) {
                $user->update(['active_organization_id' => $organization->id]);
            }

            // Throttle last_accessed_at updates to once every 5 minutes
            if ($user) {
                $cacheKey = "org_access:{$user->id}:{$organization->id}";
                if (! Cache::has($cacheKey)) {
                    $user->organizations()
                        ->updateExistingPivot($organization->id, ['last_accessed_at' => now()]);
                    Cache::put($cacheKey, true, now()->addMinutes(5));
                }
            }
        }

        return $next($request);
    }
}
