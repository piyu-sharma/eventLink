<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AvatarService
{
    private const DISK = 'r2';

    private const PATH_PREFIX = 'avatars/';

    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private const MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5MB

    /**
     * Upload an avatar from a file upload.
     */
    public function uploadFromFile(UploadedFile $file, User $user): string
    {
        // Delete existing avatar if present
        if ($user->avatar_path) {
            $this->delete($user->avatar_path);
        }

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = $this->generateFilename($user->id, $extension);
        $path = self::PATH_PREFIX.$filename;

        Storage::disk(self::DISK)->put($path, file_get_contents($file), [
            'visibility' => 'public',
            'CacheControl' => 'max-age=31536000, public',
            'ContentType' => $file->getMimeType(),
        ]);

        $publicUrl = Storage::disk(self::DISK)->url($path);

        Log::info('Successfully uploaded avatar from file', [
            'user_id' => $user->id,
            'path' => $path,
        ]);

        return $publicUrl;
    }

    /**
     * Download an avatar from a URL and upload to storage.
     */
    public function uploadFromUrl(string $avatarUrl, string $userId): ?string
    {
        try {
            $response = Http::timeout(10)
                ->retry(3, 100)
                ->get($avatarUrl);

            if (! $response->successful()) {
                Log::warning('Failed to download avatar from URL', [
                    'user_id' => $userId,
                    'status_code' => $response->status(),
                    'avatar_url' => $avatarUrl,
                ]);

                return null;
            }

            $imageData = $response->body();

            if (empty($imageData)) {
                Log::warning('Avatar download returned empty data', [
                    'user_id' => $userId,
                    'avatar_url' => $avatarUrl,
                ]);

                return null;
            }

            // Validate mime type
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($imageData);

            if (! in_array($mimeType, self::ALLOWED_MIME_TYPES)) {
                Log::warning('Invalid avatar image type', [
                    'user_id' => $userId,
                    'mime_type' => $mimeType,
                    'avatar_url' => $avatarUrl,
                ]);

                return null;
            }

            // Validate size
            $sizeInBytes = strlen($imageData);

            if ($sizeInBytes > self::MAX_SIZE_BYTES) {
                Log::warning('Avatar image too large', [
                    'user_id' => $userId,
                    'size_bytes' => $sizeInBytes,
                    'max_size_bytes' => self::MAX_SIZE_BYTES,
                ]);

                return null;
            }

            $extension = $this->getExtensionFromMimeType($mimeType);
            $filename = $this->generateFilename($userId, $extension);
            $path = self::PATH_PREFIX.$filename;

            Storage::disk(self::DISK)->put($path, $imageData, [
                'visibility' => 'public',
                'CacheControl' => 'max-age=31536000, public',
                'ContentType' => $mimeType,
            ]);

            $publicUrl = Storage::disk(self::DISK)->url($path);

            Log::info('Successfully uploaded avatar from URL', [
                'user_id' => $userId,
                'path' => $path,
                'size_bytes' => $sizeInBytes,
                'mime_type' => $mimeType,
            ]);

            return $publicUrl;
        } catch (\Exception $e) {
            Log::error('Failed to upload avatar from URL', [
                'user_id' => $userId,
                'avatar_url' => $avatarUrl,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Delete an avatar from storage.
     */
    public function delete(string $avatarUrl): bool
    {
        try {
            $path = $this->extractPathFromUrl($avatarUrl);

            if ($path && Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);

                Log::info('Successfully deleted avatar', [
                    'path' => $path,
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::warning('Failed to delete avatar', [
                'url' => $avatarUrl,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Delete the user's avatar and update their record.
     */
    public function deleteForUser(User $user): bool
    {
        if (! $user->avatar_path) {
            return true;
        }

        $deleted = $this->delete($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return $deleted;
    }

    /**
     * Generate a unique filename for the avatar.
     */
    private function generateFilename(string $userId, string $extension): string
    {
        return sprintf('avatar_%s_%d.%s', $userId, time(), $extension);
    }

    /**
     * Extract the storage path from a full URL.
     */
    private function extractPathFromUrl(string $avatarUrl): ?string
    {
        $baseUrl = config('filesystems.disks.r2.url');

        if ($baseUrl && str_starts_with($avatarUrl, $baseUrl)) {
            return str_replace($baseUrl.'/', '', $avatarUrl);
        }

        return null;
    }

    /**
     * Get file extension from mime type.
     */
    private function getExtensionFromMimeType(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };
    }
}
