<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AvatarService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessUserAvatar implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public User $user,
        public string $avatarUrl
    ) {}

    public function handle(AvatarService $avatarService): void
    {
        // Skip if user already has an avatar (may have been set by another process)
        if ($this->user->avatar_path) {
            Log::info('User already has avatar, skipping upload', [
                'user_id' => $this->user->id,
            ]);

            return;
        }

        $avatarPath = $avatarService->uploadFromUrl($this->avatarUrl, $this->user->id);

        if ($avatarPath) {
            $this->user->update(['avatar_path' => $avatarPath]);

            Log::info('Avatar processed successfully via queue', [
                'user_id' => $this->user->id,
                'avatar_path' => $avatarPath,
            ]);
        }
    }
}
