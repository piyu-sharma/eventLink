<?php

use App\Http\Middleware\AutoLoginDev;
use App\Http\Middleware\BindOrganizationContext;
use App\Http\Middleware\EnsureHasOrganization;
use App\Http\Middleware\EnsureOnboardingComplete;
use App\Http\Middleware\EnsureOnboardingIncomplete;
use App\Http\Middleware\EnsureOrganizationAdmin;
use App\Http\Middleware\EnsureOrganizationMember;
use App\Http\Middleware\EnsureOrganizationOwner;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPortalAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(prepend: [
            AutoLoginDev::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Register all middleware aliases in a single call
        // Note: In Laravel 12, multiple alias() calls overwrite instead of merge
        $middleware->alias([
            // Onboarding middleware
            'onboarding.complete' => EnsureOnboardingComplete::class,
            'onboarding.incomplete' => EnsureOnboardingIncomplete::class,
            'track.portal' => TrackPortalAccess::class,
            // Organization middleware
            'organization.required' => EnsureHasOrganization::class,
            'org.member' => EnsureOrganizationMember::class,
            'org.admin' => EnsureOrganizationAdmin::class,
            'org.owner' => EnsureOrganizationOwner::class,
            'org.bind' => BindOrganizationContext::class,
            // Rate limiting aliases (uses named rate limiters from AppServiceProvider::boot())
            'throttle.auth' => 'throttle:auth',       // 5 requests/min for auth endpoints
            'throttle.web' => 'throttle:web',         // 60 requests/min for authenticated routes
            'throttle.public' => 'throttle:public',   // 30 requests/min for public endpoints
            'throttle.webhook' => 'throttle:webhook', // 60 requests/min for webhook endpoints
        ]);

        // ARCHIVED: Stripe webhook CSRF exception removed (moved to archive/stripe-payments)
        // $middleware->validateCsrfTokens(except: [
        //     'stripe/webhook',
        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
