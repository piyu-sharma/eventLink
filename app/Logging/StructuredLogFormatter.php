<?php

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

class StructuredLogFormatter extends JsonFormatter
{
    /**
     * Format log record for Datadog-compatible JSON output.
     *
     * Adds standard fields that Datadog expects for proper log parsing:
     * - timestamp: ISO 8601 format
     * - service: Application name
     * - version: Application version
     * - env: Environment (production, staging, local)
     * - host: Server hostname
     */
    public function format(LogRecord $record): string
    {
        $data = [
            'timestamp' => $record->datetime->format('c'),
            'level' => $record->level->name,
            'message' => $record->message,
            'service' => config('app.name'),
            'version' => config('app.version', '1.0.0'),
            'env' => config('app.env'),
            'host' => gethostname(),
            'channel' => $record->channel,
        ];

        // Add context data
        if (! empty($record->context)) {
            $data['context'] = $record->context;
        }

        // Add extra data (user info, request info, etc.)
        if (! empty($record->extra)) {
            $data['extra'] = $record->extra;
        }

        // Add request context if available
        if (app()->runningInConsole() === false && request()) {
            $data['http'] = [
                'method' => request()->method(),
                'url' => request()->fullUrl(),
                'url_path' => request()->path(),
                'user_agent' => request()->userAgent(),
                'ip' => request()->ip(),
            ];

            // Add authenticated user ID if available
            if (auth()->check()) {
                $data['usr'] = [
                    'id' => auth()->id(),
                ];
            }
        }

        // Add trace ID for distributed tracing if available
        if (function_exists('Sentry\SentrySdk::getCurrentHub')) {
            $span = \Sentry\SentrySdk::getCurrentHub()->getSpan();
            if ($span !== null) {
                $data['dd'] = [
                    'trace_id' => $span->getTraceId(),
                    'span_id' => $span->getSpanId(),
                ];
            }
        }

        return $this->toJson($data)."\n";
    }
}
