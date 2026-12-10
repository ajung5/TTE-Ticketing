<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/** Fixed sources only; bounded tail snapshots, never expose an arbitrary log file. */
final class MonitoringLogReader {
    private const BYTES_PER_FILE = 512 * 1024;
    private const MAX_FILES = 14;
    private const MAX_ROWS = 3000;

    public function read(string $kind, CarbonImmutable $from, CarbonImmutable $until): array {
        $prefix = match ($kind) {
            'errors' => 'tte-errors',
            'sync' => 'tte-sync',
            'security' => 'tte-security',
            default => throw new \InvalidArgumentException('Unknown monitoring source'),
        };
        $dir = storage_path('logs');
        $files = glob($dir . '/' . $prefix . '-????-??-??.log') ?: [];
        rsort($files, SORT_STRING);
        $rows = [];
        $limited = count($files) > self::MAX_FILES;
        $unreadable = 0;
        foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
            if (is_link($file) || !is_file($file) || !preg_match('/\A' . $prefix . '-\d{4}-\d{2}-\d{2}\.log\z/D', basename($file))) {
                $unreadable++;
                continue;
            }
            $handle = @fopen($file, 'rb');
            if (!$handle) {
                $unreadable++;
                continue;
            }
            try {
                $size = (int) (fstat($handle)['size'] ?? 0);
                $offset = max(0, $size - self::BYTES_PER_FILE);
                if ($offset) {
                    $limited = true;
                    if (fseek($handle, $offset) !== 0) {
                        $unreadable++;
                        continue;
                    }
                }
                $data = stream_get_contents($handle, self::BYTES_PER_FILE);
                if (!is_string($data)) {
                    $unreadable++;
                    continue;
                }
                $lines = explode("\n", $data);
                if ($offset) {
                    array_shift($lines); // first line may be partial
                }
                foreach (array_reverse($lines) as $line) {
                    if (strlen($line) > 16384 || $line === '') {
                        continue;
                    }
                    $entry = json_decode($line, true, 16, JSON_INVALID_UTF8_SUBSTITUTE);
                    if (!is_array($entry)) {
                        continue;
                    }
                    $row = $this->parse($kind, $entry, $from, $until);
                    if ($row !== null) {
                        $rows[] = $row;
                    }
                    if (count($rows) >= self::MAX_ROWS) {
                        $limited = true;
                        break 2;
                    }
                }
            } finally {
                fclose($handle);
            }
        }
        usort($rows, fn ($a, $b) => strcmp($b['sort_time'], $a['sort_time']));
        return ['rows' => $rows, 'limited' => $limited, 'unreadable' => $unreadable];
    }

    private function parse(string $kind, array $entry, CarbonImmutable $from, CarbonImmutable $until): ?array {
        $context = $entry['context'] ?? null;
        $raw = $entry['datetime'] ?? null;
        if (!is_array($context) || !is_string($raw) || strlen($raw) > 50 ||
            !preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})\z/D', $raw)) {
            return null;
        }
        try {
            $time = CarbonImmutable::parse($raw);
        } catch (Throwable) {
            return null;
        }
        if ($time->lt($from) || $time->gte($until)) {
            return null;
        }
        $row = ['time' => $time->timezone('Asia/Jakarta')->format('d/m/Y H:i:s'), 'sort_time' => $time->utc()->format('Y-m-d H:i:s.u')];
        if ($kind === 'errors' && ($entry['message'] ?? '') === 'tte_http_error') {
            $status = filter_var($context['http_status'] ?? null, FILTER_VALIDATE_INT);
            $code = self::safeToken($context['error_code'] ?? null);
            $id = $context['request_id'] ?? '';
            if ($status < 400 || $status > 599 || !preg_match('/\ATTE-[A-Z]+-[0-9]{3}\z/D', $code) ||
                !is_string($id) || !Str::isUuid($id)) {
                return null;
            }
            $method = $context['method'] ?? '';
            return $row + [
                'http' => $status, 'code' => $code, 'request_id' => strtolower($id),
                'level' => $status >= 500 ? 'error' : 'warning',
                'module' => self::safeToken($context['route'] ?? null),
                'method' => in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true) ? $method : '—',
            ];
        }
        if ($kind === 'security' && ($entry['message'] ?? '') === 'tte_security_event') {
            $id = $context['request_id'] ?? '';
            if (($context['event'] ?? '') !== 'login_failed' || !is_string($id) || !Str::isUuid($id) ||
                !in_array($context['reason'] ?? '', ['invalid_input', 'captcha_failed', 'invalid_credentials'], true)) {
                return null;
            }
            return $row + ['http' => '—', 'code' => $context['reason'], 'request_id' => strtolower($id), 'level' => 'warning', 'module' => 'login.submit', 'method' => 'POST'];
        }
        if ($kind === 'sync' && ($entry['message'] ?? '') === 'tte_sync_event' &&
            in_array($context['status'] ?? '', ['success', 'failed'], true) &&
            in_array($context['source'] ?? '', ['csv', 'sheets'], true)) {
            $row += ['status' => $context['status'], 'source' => $context['source']];
            foreach (['duration_ms', 'row_count', 'created', 'updated', 'unchanged', 'deleted'] as $key) {
                $n = $context[$key] ?? null;
                $row[$key] = is_int($n) && $n >= 0 ? $n : '—';
            }
            return $row;
        }
        return null;
    }

    public static function safeToken(mixed $value): string {
        return is_string($value) && preg_match('/\A[A-Za-z0-9_.:\-]{1,100}\z/D', $value) ? $value : '—';
    }
}
