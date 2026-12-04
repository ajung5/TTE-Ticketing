<?php

use Illuminate\Foundation\FileBasedMaintenanceMode;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('isolates test requests from a file maintenance flag without changing that flag', function () {
    $originalStorage = $this->app->storagePath();
    $temporary = sys_get_temp_dir() . '/tte-maintenance-' . bin2hex(random_bytes(8));
    mkdir($temporary . '/framework', 0700, true);
    $flag = $temporary . '/framework/down';
    $payload = json_encode(['status' => 503, 'retry' => 60]);
    file_put_contents($flag, $payload);

    try {
        $this->app->useStoragePath($temporary);
        expect((new FileBasedMaintenanceMode())->active())->toBeTrue();
        expect(config('app.maintenance.driver'))->toBe('cache');
        expect(config('app.maintenance.store'))->toBe('array');
        expect($this->app->maintenanceMode()->active())->toBeFalse();
        $this->get(route('public.form'))->assertOk();
        expect(file_get_contents($flag))->toBe($payload);
    } finally {
        $this->app->useStoragePath($originalStorage);
        unlink($flag);
        rmdir($temporary . '/framework');
        rmdir($temporary);
    }
});

it('still enforces maintenance middleware when a test activates its isolated driver', function () {
    $maintenance = $this->app->maintenanceMode();
    expect($maintenance->active())->toBeFalse();
    $maintenance->activate(['status' => 503]);
    try {
        $this->get(route('public.form'))->assertStatus(503);
    } finally {
        $maintenance->deactivate();
    }
    $this->get(route('public.form'))->assertOk();
});
