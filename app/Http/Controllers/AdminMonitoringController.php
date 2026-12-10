<?php

namespace App\Http\Controllers;

use App\Support\MonitoringLogReader;
use App\Services\TteSystemHealth;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class AdminMonitoringController extends Controller {
    private const TABS = [
        'health' => 'Kesehatan Sistem', 'errors' => 'Error Log', 'audit' => 'Audit Log',
        'notifications' => 'Log Notifikasi', 'sync' => 'Log Sinkronisasi',
        'queue' => 'Queue Monitoring', 'security' => 'Security Events',
    ];
    private const ERROR_COLUMNS = ['time' => 'Waktu (WIB)', 'http' => 'HTTP', 'code' => 'Kode / Event', 'level' => 'Level', 'module' => 'Route', 'method' => 'Method', 'request_id' => 'Request ID'];

    private function check(Request $request): void {
        abort_unless($request->user()?->isAdmin(), 403);
    }

    private function filters(Request $request): array {
        $data = $request->validate([
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'http' => ['nullable', 'integer', 'min:400', 'max:599'],
            'level' => ['nullable', Rule::in(['warning', 'error'])],
            'status' => ['nullable', 'string', 'regex:/\A[a-z_]{1,40}\z/D'],
            'source' => ['nullable', Rule::in(['audit', 'ticket', 'pending', 'failed'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $start = isset($data['from']) ? CarbonImmutable::parse($data['from'], 'Asia/Jakarta')->startOfDay() : $today->subDays(6);
        $end = isset($data['to']) ? CarbonImmutable::parse($data['to'], 'Asia/Jakarta')->startOfDay() : $today;
        abort_if($start->gt($end) || $end->gt($today) || $start->lt($end->subDays(89)), 422, 'Rentang tanggal tidak valid (maksimal 90 hari).');
        return [
            'tab' => $data['tab'] ?? 'errors', 'from' => $start->toDateString(), 'to' => $end->toDateString(),
            'q' => trim($data['q'] ?? ''), 'http' => $data['http'] ?? '', 'level' => $data['level'] ?? '',
            'status' => $data['status'] ?? '', 'source' => $data['source'] ?? '', 'page' => (int) ($data['page'] ?? 1),
        ];
    }

    public function index(Request $request, MonitoringLogReader $logs) {
        $this->check($request);
        $filters = $this->filters($request);
        $tabs = self::TABS;
        $result = $this->data($filters, $logs, false);
        return response()->view('admin.monitoring', compact('tabs', 'filters', 'result'))
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function export(Request $request, MonitoringLogReader $logs) {
        $this->check($request);
        $filters = $this->filters($request);
        abort_if($filters['tab'] === 'health', 422);
        $result = $this->data($filters, $logs, true);
        // Export is audited before returning bytes; never write raw filters or request IDs into the audit row.
        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id, 'action' => 'admin_exported_monitoring_' . $filters['tab'],
            'target_type' => 'monitoring', 'target_id' => $request->user()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, array_values($result['columns']), ',', '"', '');
            foreach ($result['rows'] as $row) {
                $cells = [];
                foreach (array_keys($result['columns']) as $key) {
                    $value = (string) ($row[$key] ?? '—');
                    // Spreadsheet formula injection guard.
                    $cells[] = preg_match('/\A[\s\x00-\x1F]*[=+\-@]/u', $value) ? "'" . $value : $value;
                }
                fputcsv($out, $cells, ',', '"', '');
            }
            fclose($out);
        }, 'tte-monitoring-' . $filters['tab'] . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function data(array $f, MonitoringLogReader $logs, bool $export): array {
        $tab = $f['tab'];
        $from = CarbonImmutable::parse($f['from'], 'Asia/Jakarta')->startOfDay()->utc();
        $until = CarbonImmutable::parse($f['to'], 'Asia/Jakarta')->addDay()->startOfDay()->utc();
        $result = ['columns' => [], 'rows' => [], 'stats' => [], 'trend' => [], 'notice' => '', 'health' => null];
        if ($tab === 'health') {
            $result['health'] = app(TteSystemHealth::class)->summary();
            return $result;
        }

        if (in_array($tab, ['errors', 'security', 'sync'], true)) {
            $snapshot = $logs->read($tab === 'sync' ? 'sync' : ($tab === 'security' ? 'security' : 'errors'), $from, $until);
            $rows = $snapshot['rows'];
            if ($tab === 'security') {
                $http = $logs->read('errors', $from, $until);
                $rows = array_merge($rows, array_filter($http['rows'], fn ($r) => in_array($r['http'], [401, 403, 419, 429], true)));
                usort($rows, fn ($a, $b) => strcmp($b['sort_time'], $a['sort_time']));
                $snapshot['limited'] = $snapshot['limited'] || $http['limited'];
                $snapshot['unreadable'] += $http['unreadable'];
            }
            $rows = array_values(array_filter($rows, function ($r) use ($f, $tab) {
                if ($tab === 'sync') {
                    return ($f['status'] === '' || $r['status'] === $f['status']);
                }
                return ($f['http'] === '' || (string) $r['http'] === (string) $f['http']) &&
                    ($f['level'] === '' || $r['level'] === $f['level']) &&
                    ($f['q'] === '' || stripos($r['request_id'], $f['q']) !== false ||
                        stripos($r['code'], $f['q']) !== false || stripos($r['module'], $f['q']) !== false);
            }));
            $result['columns'] = $tab === 'sync' ? [
                'time' => 'Waktu (WIB)', 'status' => 'Status', 'source' => 'Sumber', 'duration_ms' => 'Durasi (ms)',
                'row_count' => 'Baris', 'created' => 'Baru', 'updated' => 'Berubah', 'unchanged' => 'Tetap', 'deleted' => 'Dihapus',
            ] : self::ERROR_COLUMNS;
            $result['stats'] = ['Total dalam snapshot' => count($rows)];
            if ($tab === 'sync') {
                $result['stats']['Berhasil'] = count(array_filter($rows, fn ($r) => $r['status'] === 'success'));
                $result['stats']['Gagal'] = count(array_filter($rows, fn ($r) => $r['status'] === 'failed'));
                $result['health'] = app(TteSystemHealth::class)->summary();
            } else {
                $result['stats']['Error (5xx)'] = count(array_filter($rows, fn ($r) => $r['level'] === 'error'));
                $result['stats']['Warning'] = count(array_filter($rows, fn ($r) => $r['level'] === 'warning'));
                $days = [];
                foreach ($rows as $r) {
                    $day = substr($r['time'], 0, 10);
                    $days[$day] = ($days[$day] ?? 0) + 1;
                }
                $result['trend'] = array_slice($days, 0, 14, true);
            }
            $result['notice'] = 'Snapshot maksimum 14 file harian, 512 KiB terakhir per file, 3.000 event per sumber. Statistik bukan total seluruh trafik.';
            if ($snapshot['limited']) {
                $result['notice'] .= ' Batas pembacaan tercapai; sebagian data lama tidak ditampilkan.';
            }
            if ($snapshot['unreadable']) {
                $result['notice'] .= ' Ada file yang tidak dapat dibaca.';
            }
            if ($tab === 'errors' || $tab === 'security') {
                $result['notice'] .= ' HTTP 404/422 dan status 4xx lainnya di luar kebijakan v1.9.0 tidak selalu tercatat. Gunakan log server bila referensi tidak ditemukan.';
            }
            $result['rows'] = $export ? array_slice($rows, 0, 1000) : new LengthAwarePaginator(
                array_slice($rows, ($f['page'] - 1) * 25, 25), count($rows), 25, $f['page'],
                ['path' => route('admin.monitoring.index'), 'query' => array_diff_key($f, ['page' => true])],
            );
            return $result;
        }

        // Only metadata columns are selected from DB. Payloads, recipient, notes and exception text are never queried.
        if ($tab === 'audit') {
            $ticket = $f['source'] === 'ticket';
            $table = $ticket ? 'ticket_activities' : 'audit_logs';
            $result['columns'] = ['time' => 'Waktu (WIB)', 'actor_id' => 'ID aktor', 'action' => 'Aktivitas', 'target_type' => 'Target', 'target_id' => 'ID target'];
            $query = DB::table($table)->select($ticket ? ['id', 'created_at', 'actor_id', 'action', 'ticket_id'] : ['id', 'created_at', 'actor_id', 'action', 'target_type', 'target_id'])
                ->where('created_at', '>=', $from)->where('created_at', '<', $until);
            if ($f['q'] !== '') {
                $query->where(function ($q) use ($f, $ticket) {
                    $q->where('action', $f['q']);
                    if (ctype_digit($f['q']) && strlen($f['q']) <= 18) {
                        $q->orWhere('actor_id', $f['q'])->orWhere($ticket ? 'ticket_id' : 'target_id', $f['q']);
                    }
                });
            }
            $map = fn ($r) => ['time' => self::time($r->created_at), 'actor_id' => $r->actor_id ?? 'Sistem',
                'action' => MonitoringLogReader::safeToken($r->action), 'target_type' => $ticket ? 'ticket' : MonitoringLogReader::safeToken($r->target_type),
                'target_id' => ($ticket ? $r->ticket_id : $r->target_id) ?? '—'];
        } elseif ($tab === 'notifications') {
            $result['columns'] = ['time' => 'Waktu (WIB)', 'ticket_id' => 'ID tiket', 'channel' => 'Kanal', 'event_type' => 'Event', 'status' => 'Status', 'attempts' => 'Percobaan', 'http' => 'HTTP provider', 'provider_id' => 'ID pesan provider'];
            $query = DB::table('applicant_notifications')->select('id', 'created_at', 'ticket_id', 'channel', 'event_type', 'status', 'attempts', 'provider_http_status', 'provider_message_id')
                ->where('created_at', '>=', $from)->where('created_at', '<', $until);
            if ($f['status'] !== '') {
                $query->where('status', $f['status']);
            }
            if ($f['q'] !== '') {
                $query->where(function ($q) use ($f) {
                    $q->where('event_type', $f['q'])->orWhere('provider_message_id', $f['q']);
                    if (ctype_digit($f['q']) && strlen($f['q']) <= 18) {
                        $q->orWhere('ticket_id', $f['q']);
                    }
                });
            }
            $map = fn ($r) => ['time' => self::time($r->created_at), 'ticket_id' => $r->ticket_id,
                'channel' => MonitoringLogReader::safeToken($r->channel), 'event_type' => MonitoringLogReader::safeToken($r->event_type),
                'status' => MonitoringLogReader::safeToken($r->status), 'attempts' => (int) $r->attempts,
                'http' => $r->provider_http_status ?? '—', 'provider_id' => MonitoringLogReader::safeToken($r->provider_message_id === null ? null : (string) $r->provider_message_id)];
            $result['notice'] = 'Status provider_accepted/smtp_accepted bukan bukti pesan telah diterima pemohon. Tidak ada tombol retry di modul read-only ini.';
        } else {
            $pending = $f['source'] === 'pending';
            $table = $pending ? 'jobs' : 'failed_jobs';
            $result['health'] = app(TteSystemHealth::class)->summary();
            if (($pending && config('queue.default') !== 'database') || !Schema::hasTable($table)) {
                $result['notice'] = 'Detail hanya tersedia untuk penyimpanan queue database yang relevan.';
                return $result;
            }
            $result['columns'] = $pending
                ? ['time' => 'Dibuat (WIB)', 'id' => 'ID job', 'queue' => 'Queue', 'attempts' => 'Percobaan', 'state' => 'Status']
                : ['time' => 'Gagal (WIB)', 'id' => 'ID job', 'queue' => 'Queue', 'connection' => 'Koneksi'];
            $query = DB::table($table)->select($pending ? ['id', 'queue', 'attempts', 'created_at', 'reserved_at', 'available_at'] : ['id', 'queue', 'connection', 'failed_at']);
            $column = $pending ? 'created_at' : 'failed_at';
            $query->where($column, '>=', $pending ? $from->timestamp : $from)->where($column, '<', $pending ? $until->timestamp : $until);
            if ($f['q'] !== '') {
                $query->where(function ($q) use ($f) {
                    $q->where('queue', $f['q']);
                    if (ctype_digit($f['q']) && strlen($f['q']) <= 18) {
                        $q->orWhere('id', $f['q']);
                    }
                });
            }
            $map = $pending
                ? fn ($r) => ['time' => CarbonImmutable::createFromTimestamp((int) $r->created_at, 'UTC')->timezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
                    'id' => $r->id, 'queue' => MonitoringLogReader::safeToken($r->queue), 'attempts' => (int) $r->attempts,
                    'state' => $r->reserved_at ? 'reserved' : ((int) $r->available_at > time() ? 'scheduled' : 'pending')]
                : fn ($r) => ['time' => self::time($r->failed_at), 'id' => $r->id, 'queue' => MonitoringLogReader::safeToken($r->queue), 'connection' => MonitoringLogReader::safeToken($r->connection)];
            $result['notice'] = 'Payload dan exception mentah tidak ditampilkan. Tidak menyediakan retry, delete, atau restart worker.';
        }

        $query->orderByDesc('id');
        if ($export) {
            $result['rows'] = $query->limit(1000)->get()->map($map)->all();
        } else {
            $result['rows'] = $query->simplePaginate(25, ['*'], 'page', $f['page'])->appends(array_diff_key($f, ['page' => true]));
            $result['rows']->setCollection($result['rows']->getCollection()->map($map));
        }
        return $result;
    }

    private static function time(mixed $time): string {
        return $time ? CarbonImmutable::parse($time, 'UTC')->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') : '—';
    }
}
