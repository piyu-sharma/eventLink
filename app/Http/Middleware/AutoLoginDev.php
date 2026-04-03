<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginDev
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('dev.auto_login.enabled') && app()->environment('local') && ! Auth::check()) {
            $user = User::firstOrCreate(
                ['email' => config('dev.auto_login.email')],
                [
                    'full_name' => config('dev.auto_login.full_name'),
                    'display_name' => config('dev.auto_login.display_name'),
                    'password' => bcrypt('password'),
                    'email_verified_at' => now(),
                    'onboarding_completed' => false,
                ]
            );

            Auth::login($user);
        }

        return $next($request);
    }
}
