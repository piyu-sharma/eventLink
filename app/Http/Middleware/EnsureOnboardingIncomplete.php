<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingIncomplete
{
    /**
     * Handle an incoming request.
     *
     * Ensures the authenticated user has NOT completed onboarding before accessing onboarding routes.
     * Redirects completed users to dashboard.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->onboarding_completed) {
            return redirect('/dashboard');
        }

        return $next($request);
    }
}
