<?php

namespace App\Providers;

use App\Models\Event as EventModel;
use App\Models\UserConnection;
use App\Observers\EventObserver;
use App\Observers\UserConnectionObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeApplicationServiceProvider::class)) {
            $this->app->register(\App\Providers\TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        // Register model observers for cache invalidation
        EventModel::observe(EventObserver::class);
        UserConnection::observe(UserConnectionObserver::class);

        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('linkedin', \SocialiteProviders\LinkedIn\Provider::class);
            $event->extendSocialite('microsoft', \SocialiteProviders\Microsoft\Provider::class);
            $event->extendSocialite('facebook', \SocialiteProviders\Facebook\Provider::class);
            $event->extendSocialite('line', \SocialiteProviders\Line\Provider::class);
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // Rate limiter for authentication endpoints (login, register, password reset, etc.)
        // Keyed by email+IP to prevent brute force attacks while allowing multiple users behind NAT
        RateLimiter::for('auth', function (Request $request) {
            $email = $request->input('email', '');

            return Limit::perMinute(5)->by($email.$request->ip());
        });

        // Rate limiter for authenticated web routes
        // Keyed by user ID so each authenticated user has their own bucket
        RateLimiter::for('web', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(60)->by($request->user()->id)
                : Limit::perMinute(60)->by($request->ip());
        });

        // Rate limiter for public endpoints
        // Keyed by IP address for unauthenticated access
        RateLimiter::for('public', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // Rate limiter for Stripe webhook endpoint
        // Protects against brute-force signature verification attempts
        // 60/min is well above Stripe's normal webhook frequency (~5-10/min for busy sites)
        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
