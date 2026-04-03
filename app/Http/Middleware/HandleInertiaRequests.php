<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $user = $request->user();

        // Eager load relationships to avoid N+1 queries
        if ($user) {
            $user->load(['currentPosition']);
            if ($user->onboarding_completed) {
                $user->load(['roles', 'activeOrganization']);
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'roles' => $user->onboarding_completed ? $user->roles : [],
                    'active_organization' => $user->onboarding_completed ? $user->activeOrganization : null,
                ] : null,
            ],
            // Deferred props - loaded after initial page render for better perceived performance
            'userCounts' => $user && $user->onboarding_completed
                ? Inertia::defer(fn () => [
                    'events_count' => Cache::remember("user:{$user->id}:events_count", 3600, fn () => $user->events_count),
                    'connections_count' => Cache::remember("user:{$user->id}:connections_count", 3600, fn () => $user->connections_count),
                ])
                : fn () => ['events_count' => 0, 'connections_count' => 0],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
