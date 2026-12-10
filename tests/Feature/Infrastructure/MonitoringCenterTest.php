<?php

use App\Models\User;
use App\Support\MonitoringLogReader;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('restricts the monitoring and export endpoints to administrators', function () {
    $url = route('admin.monitoring.index');
    $this->get($url)->assertRedirect(route('login'));
    foreach (['verifier', 'leader'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get($url)->assertForbidden();
        $this->post(route('admin.monitoring.export'), ['tab' => 'errors'])->assertForbidden();
    }
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get($url)->assertOk()->assertSee('Monitoring & Audit Center');
});

it('searches sanitized error metadata by request id and audits CSV exports', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $id = (string) Str::uuid();
    $other = (string) Str::uuid();
    $rows = [
        ['time' => '10/12/2026 15:00:00', 'sort_time' => '2026-12-10 08:00:00', 'http' => 500, 'code' => 'TTE-SYS-001', 'request_id' => $id, 'level' => 'error', 'module' => 'dashboard', 'method' => 'GET'],
        ['time' => '10/12/2026 14:00:00', 'sort_time' => '2026-12-10 07:00:00', 'http' => 403, 'code' => 'TTE-AUTH-002', 'request_id' => $other, 'level' => 'warning', 'module' => 'dashboard', 'method' => 'GET'],
    ];
    // The reader itself is tested against real JSON below; the controller test
    // uses an isolated temporary storage path, never touches runtime logs.
    $dir = sys_get_temp_dir() . '/tte-monitor-test-' . Str::uuid();
    $original = app()->storagePath();
    File::makeDirectory($dir . '/logs', 0700, true);
    $file = $dir . '/logs/tte-errors-' . now()->format('Y-m-d') . '.log';
    $now = now()->utc()->format('Y-m-d\TH:i:s.uP');
    foreach ($rows as $row) {
        File::append($file, json_encode(['datetime' => $now, 'message' => 'tte_http_error', 'context' => [
            'http_status' => $row['http'], 'error_code' => $row['code'], 'request_id' => $row['request_id'],
            'route' => $row['module'], 'method' => $row['method'], 'token' => 'SECRET-NEVER-EXPOSE',
        ]]) . "\n");
    }
    try {
        app()->useStoragePath($dir);
        $this->actingAs($admin)->get(route('admin.monitoring.index', ['tab' => 'errors', 'q' => $id]))
            ->assertOk()->assertSee($id)->assertDontSee($other)->assertDontSee('SECRET-NEVER-EXPOSE');
        $export = $this->post(route('admin.monitoring.export'), ['tab' => 'errors', 'q' => $id])->assertOk();
        expect($export->streamedContent())->toContain($id)->not->toContain($other)->not->toContain('SECRET-NEVER-EXPOSE');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'admin_exported_monitoring_errors']);
    } finally {
        app()->useStoragePath($original);
        File::deleteDirectory($dir);
    }
});

it('opens all monitoring tabs with no operational payloads', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    foreach (['health', 'audit', 'notifications', 'sync', 'queue', 'security'] as $tab) {
        $this->get(route('admin.monitoring.index', ['tab' => $tab]))->assertOk();
    }
    $this->get(route('admin.monitoring.index', ['tab' => 'audit', 'source' => 'ticket']))->assertOk();
    $this->get(route('admin.monitoring.index', ['tab' => 'queue', 'source' => 'pending']))->assertOk();
});

it('rejects oversized periods and forbids exporting over GET', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get(route('admin.monitoring.index', ['tab' => 'errors', 'from' => '2000-01-01']))
        ->assertStatus(422);
    $this->get(route('admin.monitoring.export'))->assertStatus(405);
});

it('rejects arbitrary log sources and ignores corrupted or injected log metadata', function () {
    $dir = sys_get_temp_dir() . '/tte-monitor-reader-' . Str::uuid();
    $original = app()->storagePath();
    File::makeDirectory($dir . '/logs', 0700, true);
    $id = (string) Str::uuid();
    $line = ['datetime' => '2026-12-10T05:00:00.000000+00:00', 'message' => 'tte_http_error', 'context' => [
        'http_status' => 409, 'error_code' => 'TTE-TKT-002', 'request_id' => $id, 'route' => '<script>alert(1)</script>',
        'method' => 'POST', 'payload' => 'SECRET-NEVER-EXPOSE',
    ]];
    File::put($dir . '/logs/tte-errors-2026-12-10.log', "broken-json\n" . json_encode($line) . "\n");
    try {
        app()->useStoragePath($dir);
        $reader = app(MonitoringLogReader::class);
        $from = CarbonImmutable::parse('2026-12-10', 'Asia/Jakarta');
        $until = $from->addDay();
        $result = $reader->read('errors', $from, $until);
        expect($result['rows'])->toHaveCount(1);
        expect($result['rows'][0]['request_id'])->toBe($id)
            ->and($result['rows'][0]['module'])->toBe('—')
            ->and(json_encode($result))->not->toContain('SECRET-NEVER-EXPOSE');
        expect(fn () => $reader->read('../laravel', $from, $until))->toThrow(InvalidArgumentException::class);
    } finally {
        app()->useStoragePath($original);
        File::deleteDirectory($dir);
    }
});
