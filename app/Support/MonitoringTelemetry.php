<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/** New operational events contain only fixed categories and numeric counters. */
final class MonitoringTelemetry {
    public static function sync(string $status, string $source, int $durationMs, array $stats = [], ?int $count = null): void {
        self::write('sync', $status === 'failed' ? 'warning' : 'info', 'tte_sync_event', [
            'status' => $status === 'failed' ? 'failed' : 'success',
            'source' => $source === 'csv' ? 'csv' : 'sheets',
            'duration_ms' => max(0, $durationMs),
            'row_count' => $count,
            'created' => isset($stats['created']) ? (int) $stats['created'] : null,
            'updated' => isset($stats['updated']) ? (int) $stats['updated'] : null,
            'unchanged' => isset($stats['unchanged']) ? (int) $stats['unchanged'] : null,
            'deleted' => isset($stats['deleted']) ? (int) $stats['deleted'] : null,
        ]);
    }

    public static function loginFailure(string $reason): void {
        if (!in_array($reason, ['invalid_input', 'captcha_failed', 'invalid_credentials'], true)) {
            return;
        }
        try {
            self::write('security', 'warning', 'tte_security_event', [
                'event' => 'login_failed', 'reason' => $reason,
                'request_id' => ErrorPages::requestId(request()),
            ]);
        } catch (Throwable) {
            // Authentication must continue even if diagnostics are unavailable.
        }
    }

    private static function write(string $kind, string $level, string $message, array $context): void {
        if (app()->runningUnitTests()) {
            return;
        }
        try {
            Log::build([
                'driver' => 'daily', 'path' => storage_path('logs/tte-' . $kind . '.log'),
                'level' => 'info', 'days' => 14, 'formatter' => \Monolog\Formatter\JsonFormatter::class,
            ])->log($level, $message, $context);
        } catch (Throwable) {
            // Logging must not interrupt sign-in or sync.
        }
    }
}
