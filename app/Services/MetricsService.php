<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

use function Sentry\trace_metrics;

class MetricsService
{
    /**
     * Check if metrics should be recorded.
     */
    private static function shouldRecord(): bool
    {
        return ! app()->environment('local', 'testing');
    }

    /**
     * Increment a counter metric.
     *
     * @param  array<string, string|int|float|bool>  $attributes
     */
    public static function increment(string $name, array $attributes = [], int $value = 1): void
    {
        if (! self::shouldRecord()) {
            return;
        }

        try {
            trace_metrics()->count($name, $value, $attributes);
        } catch (\Throwable $e) {
            Log::warning('Failed to record metric', [
                'metric' => $name,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Record a timing metric (duration in seconds).
     *
     * @param  array<string, string|int|float|bool>  $attributes
     */
    public static function timing(string $name, float $durationSeconds, array $attributes = []): void
    {
        if (! self::shouldRecord()) {
            return;
        }

        try {
            trace_metrics()->distribution($name, $durationSeconds, $attributes);
        } catch (\Throwable $e) {
            Log::warning('Failed to record metric', [
                'metric' => $name,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Record a distribution metric.
     *
     * @param  array<string, string|int|float|bool>  $attributes
     */
    public static function distribution(string $name, float $value, array $attributes = []): void
    {
        if (! self::shouldRecord()) {
            return;
        }

        try {
            trace_metrics()->distribution($name, $value, $attributes);
        } catch (\Throwable $e) {
            Log::warning('Failed to record metric', [
                'metric' => $name,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
