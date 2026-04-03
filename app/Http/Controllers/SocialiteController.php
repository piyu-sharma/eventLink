<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessUserAvatar;
use App\Models\Channel;
use App\Models\User;
use App\Models\UserChannel;
use App\Services\MetricsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    private const SUPPORTED_PROVIDERS = ['linkedin', 'google', 'microsoft', 'facebook', 'line'];

    public function redirect(string $provider)
    {
        $this->validateProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider)
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
            $channel = Channel::where('code', $provider)->firstOrFail();

            // Check if user already linked this provider
            $userChannel = UserChannel::where('channel_id', $channel->id)
                ->where('channel_key', $socialUser->id)
                ->first();

            if ($userChannel) {
                // Existing user - log them in
                Auth::login($userChannel->user);

                // Track OAuth login
                MetricsService::increment('auth.login', ['provider' => $provider]);

                return $this->handlePostLogin($userChannel->user, $provider, $socialUser);
            }

            // Check if email already exists
            $existingUser = User::where('email', $socialUser->email)->first();

            if ($existingUser) {
                // Link this provider to existing user
                $this->linkChannelToUser($existingUser, $channel, $socialUser->id);
                Auth::login($existingUser);

                // Track OAuth login (linking new provider to existing user)
                MetricsService::increment('auth.login', ['provider' => $provider]);

                return $this->handlePostLogin($existingUser, $provider, $socialUser);
            }

            // Create new user
            $newUser = $this->createUserFromSocial($socialUser, $channel);
            Auth::login($newUser);

            // Track OAuth registration
            MetricsService::increment('auth.registration', ['provider' => $provider]);

            return redirect()->route('onboarding.basic');

        } catch (\Exception $e) {
            Log::error('OAuth authentication failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return redirect('/login')->with('error', ucfirst($provider).' authentication failed.');
        }
    }

    private function validateProvider(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS)) {
            abort(404, 'Provider not supported');
        }
    }

    private function handlePostLogin(User $user, string $provider, $socialUser)
    {
        // Store social data in session for potential use
        session()->put("{$provider}_data", [
            'full_name' => $socialUser->name,
            'email' => $socialUser->email,
            'avatar' => $socialUser->avatar,
        ]);

        if (! $user->onboarding_completed) {
            return redirect()->route('onboarding.basic');
        }

        return redirect()->intended('/');
    }

    private function linkChannelToUser(User $user, Channel $channel, string $channelKey): void
    {
        UserChannel::create([
            'user_id' => $user->id,
            'channel_id' => $channel->id,
            'channel_key' => $channelKey,
        ]);
    }

    private function createUserFromSocial($socialUser, Channel $channel): User
    {
        $user = User::create([
            'full_name' => $socialUser->name ?? '',
            'display_name' => str_replace(' ', '_', $socialUser->nickname ?? $socialUser->name ?? ''),
            'email' => $socialUser->email,
            'password' => bcrypt(str()->random(32)),
            'onboarding_completed' => false,
        ]);

        // Queue avatar upload to avoid blocking registration
        if ($socialUser->avatar) {
            ProcessUserAvatar::dispatch($user, $socialUser->avatar);
        }

        $this->linkChannelToUser($user, $channel, $socialUser->id);

        session()->put("{$channel->code}_data", [
            'full_name' => $socialUser->name,
            'email' => $socialUser->email,
            'avatar' => $socialUser->avatar,
        ]);

        return $user;
    }
}
