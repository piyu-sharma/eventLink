<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBasicOnboardingRequest;
use App\Http\Requests\StoreDesignOnboardingRequest;
use App\Http\Requests\StorePositionOnboardingRequest;
use App\Http\Requests\UploadAvatarRequest;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function __construct(private AvatarService $avatarService) {}

    /**
     * Display Step 1: Basic information
     */
    public function showBasic(): Response
    {
        $user = request()->user();
        $linkedinData = session()->get('linkedin_data', []);
        $googleData = session()->get('google_data', []);

        // Combine OAuth data - prioritize the most recent login
        $oauthData = $googleData ?: $linkedinData;

        // Load existing user data if available
        $userData = [
            'full_name' => $user->full_name ?? $oauthData['full_name'] ?? '',
            'nick_name' => $user->nick_name ?? '',
            'id_name' => $user->display_name ?? '',
            'email' => $oauthData['email'] ?? '',
            'avatar' => $user->avatar_path ?? $oauthData['avatar'] ?? null,
            'data_consent' => $user->data_consent ?? false,
            'marketing_consent' => $user->marketing_consent ?? false,
        ];

        // Load existing contact channels
        $contactChannels = $user->contactLinks()
            ->get()
            ->map(fn ($contactLink) => [
                'type' => $contactLink->platform,
                'value' => $contactLink->url,
            ])
            ->toArray();

        return Inertia::render('onboarding/basic', [
            'linkedinData' => $linkedinData,
            'googleData' => $googleData,
            'userData' => $userData,
            'existingContactChannels' => $contactChannels,
        ]);
    }

    /**
     * Store Step 1: Basic information
     */
    public function storeBasic(StoreBasicOnboardingRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Update user basic info (DO NOT set onboarding_completed yet)
        $user->update([
            'full_name' => $request->validated('full_name'),
            'nick_name' => $request->validated('nick_name'),
            'display_name' => $request->validated('id_name'),
            'data_consent' => $request->validated('data_consent'),
            'marketing_consent' => $request->validated('marketing_consent') ?? false,
        ]);

        // Clear existing contact channels to avoid duplicates
        $user->contactLinks()->delete();

        // Store contact channels
        foreach ($request->validated('contact_channels') as $channel) {
            $user->contactLinks()->create([
                'platform' => $channel['type'],
                'url' => $channel['value'],
            ]);
        }

        // Track progress
        session(['onboarding_step' => 2]);
        session(['onboarding_step1_completed_at' => now()]);

        // Track step 1 completion
        MetricsService::increment('onboarding.step_completed', ['step' => '1']);

        // Go to position step (Step 2)
        return redirect()->route('onboarding.position');
    }

    /**
     * Check if ID name is available (real-time validation)
     */
    public function checkIdName(Request $request): JsonResponse
    {
        $request->validate([
            'id_name' => ['required', 'string', 'max:255'],
        ]);

        $idName = $request->input('id_name');
        $userId = $request->user()->id;

        // Validate format: only letters, numbers, and underscores
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $idName)) {
            return response()->json([
                'available' => false,
                'invalid_format' => true,
                'message' => 'ID name can only contain letters, numbers, and underscores.',
            ]);
        }

        // Check if id_name exists for another user (checking display_name column)
        $exists = User::where('display_name', $idName)
            ->where('id', '!=', $userId)
            ->exists();

        return response()->json([
            'available' => ! $exists,
        ]);
    }

    /**
     * Display Step 2: Position information
     */
    public function showPosition(): Response
    {
        $user = request()->user();
        $user->load('currentPosition');

        // Load existing position data if available
        $positionData = [
            'job_title' => $user->currentPosition?->job_title,
            'organization' => $user->currentPosition?->organization,
            'based_location' => $user->currentPosition?->based_location,
            'gender' => $user->gender,
            'birthday' => $user->birthday?->format('Y-m-d'),
        ];

        return Inertia::render('onboarding/position', [
            'positionData' => $positionData,
        ]);
    }

    /**
     * Store Step 2: Position information
     */
    public function storePosition(StorePositionOnboardingRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Update gender and birthday on users table
        $user->update([
            'gender' => $request->validated('gender'),
            'birthday' => $request->validated('birthday'),
        ]);

        // Store position information in user_details
        $user->employmentHistory()->updateOrCreate(
            ['is_active' => true],
            [
                'job_title' => $request->validated('job_title'),
                'organization' => $request->validated('organization'),
                'based_location' => $request->validated('based_location'),
                'started_date' => now(),
                'is_active' => true,
            ]
        );

        session(['onboarding_step' => 3]);
        session(['onboarding_step2_completed_at' => now()]);

        // Track step 2 completion
        MetricsService::increment('onboarding.step_completed', ['step' => '2']);

        // Track duration from step 1 to step 2
        $step1CompletedAt = session('onboarding_step1_completed_at');
        if ($step1CompletedAt) {
            $duration = now()->diffInSeconds($step1CompletedAt);
            MetricsService::timing('onboarding.step_duration', $duration, ['step' => '2']);
        }

        return redirect()->route('onboarding.design');
    }

    /**
     * Display Step 3: Design selection
     */
    public function showDesign(): Response
    {
        $user = request()->user();

        // Load roles, contactLinks, and currentPosition for ContactCard preview
        $user->load(['roles', 'contactLinks', 'currentPosition']);

        $userData = [
            'full_name' => $user->full_name,
            'display_name' => $user->display_name,
            'job_title' => $user->job_title,
            'organization' => $user->organization,
            'based_location' => $user->based_location,
            'avatar_path' => $user->avatar_path ?? null,
            'roles' => $user->roles->map(fn ($role) => [
                'name' => $role->name,
                'requires_verification' => $role->requires_verification,
            ])->toArray(),
            'card_variant' => $user->card_variant,
            'card_color' => $user->card_color,
            'contactLinks' => $user->contactLinks->map(fn ($contactLink) => [
                'platform' => $contactLink->platform,
                'url' => $contactLink->url,
            ])->toArray(),
        ];

        return Inertia::render('onboarding/design', [
            'userData' => $userData,
        ]);
    }

    /**
     * Store Step 3: Design selection
     */
    public function storeDesign(StoreDesignOnboardingRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'card_variant' => $request->validated('selected_variant'),
            'card_color' => $request->validated('selected_color'),
        ]);

        session(['onboarding_step' => 4]);
        session(['onboarding_step3_completed_at' => now()]);

        // Track step 3 completion
        MetricsService::increment('onboarding.step_completed', ['step' => '3']);

        // Track duration from step 2 to step 3
        $step2CompletedAt = session('onboarding_step2_completed_at');
        if ($step2CompletedAt) {
            $duration = now()->diffInSeconds($step2CompletedAt);
            MetricsService::timing('onboarding.step_duration', $duration, ['step' => '3']);
        }

        return redirect()->route('onboarding.complete');
    }

    /**
     * Display Step 4: Completion page
     */
    public function showComplete(): Response
    {
        $user = request()->user();

        // Load roles, contactLinks, and currentPosition for ContactCard preview
        $user->load(['roles', 'contactLinks', 'currentPosition']);

        $userData = [
            'full_name' => $user->full_name,
            'nick_name' => $user->nick_name,
            'display_name' => $user->display_name,
            'job_title' => $user->job_title,
            'organization' => $user->organization,
            'based_location' => $user->based_location,
            'avatar_path' => $user->avatar_path ?? null,
            'roles' => $user->roles->map(fn ($role) => [
                'name' => $role->name,
                'requires_verification' => $role->requires_verification,
            ])->toArray(),
            'card_variant' => $user->card_variant,
            'card_color' => $user->card_color,
            'contactLinks' => $user->contactLinks->map(fn ($contactLink) => [
                'platform' => $contactLink->platform,
                'url' => $contactLink->url,
            ])->toArray(),
        ];

        return Inertia::render('onboarding/complete', [
            'userData' => $userData,
        ]);
    }

    /**
     * Complete onboarding and redirect to dashboard
     */
    public function completeOnboarding(): RedirectResponse
    {
        $user = request()->user();

        $user->update(['onboarding_completed' => true]);

        // Track step 4 completion
        MetricsService::increment('onboarding.step_completed', ['step' => '4']);

        // Track duration from step 3 to step 4
        $step3CompletedAt = session('onboarding_step3_completed_at');
        if ($step3CompletedAt) {
            $duration = now()->diffInSeconds($step3CompletedAt);
            MetricsService::timing('onboarding.step_duration', $duration, ['step' => '4']);
        }

        // Track total onboarding duration (from user creation)
        $totalDuration = now()->diffInSeconds($user->created_at);
        MetricsService::timing('onboarding.total_duration', $totalDuration);

        session()->forget(['onboarding_step', 'linkedin_data', 'google_data', 'onboarding_step1_completed_at', 'onboarding_step2_completed_at', 'onboarding_step3_completed_at']);

        return redirect()->to(route('home'));
    }

    /**
     * Upload user avatar to Cloudflare R2
     */
    public function uploadAvatar(UploadAvatarRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            $publicUrl = $this->avatarService->uploadFromFile($request->file('avatar'), $user);
            $user->update(['avatar_path' => $publicUrl]);

            // Track avatar upload
            MetricsService::increment('onboarding.avatar_uploaded');

            return response()->json([
                'success' => true,
                'avatar_url' => $publicUrl,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to upload avatar during onboarding', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload avatar. Please try again.',
            ], 500);
        }
    }

    /**
     * Remove user avatar
     */
    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $this->avatarService->deleteForUser($user);

            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete avatar during onboarding', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to remove avatar. Please try again.',
            ], 500);
        }
    }

    /**
     * Search for locations using Mapbox Geocoding API
     */
    public function searchLocations(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $query = $request->input('q');
        $token = config('services.mapbox.token');

        if (! $token) {
            return response()->json([
                'error' => 'Mapbox token not configured',
            ], 500);
        }

        try {
            // Cache Mapbox results for 1 hour to reduce API calls
            $cacheKey = 'mapbox_search:'.md5($query);
            $locations = Cache::remember($cacheKey, 3600, function () use ($query, $token) {
                $response = \Illuminate\Support\Facades\Http::get('https://api.mapbox.com/geocoding/v5/mapbox.places/'.urlencode($query).'.json', [
                    'access_token' => $token,
                    'types' => 'place',
                    'limit' => 5,
                ]);

                if (! $response->successful()) {
                    return null;
                }

                return collect($response->json('features'))->map(function ($feature) {
                    $country = collect($feature['context'] ?? [])->first(function ($ctx) {
                        return str_starts_with($ctx['id'], 'country');
                    });

                    return [
                        'id' => $feature['id'],
                        'name' => $feature['place_name'],
                        'city' => $feature['text'],
                        'country' => $country['text'] ?? null,
                    ];
                })->toArray();
            });

            if ($locations === null) {
                return response()->json([
                    'error' => 'Failed to fetch locations',
                ], 500);
            }

            return response()->json($locations);
        } catch (\Exception $e) {
            Log::error('Failed to search locations', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to search locations',
            ], 500);
        }
    }
}
