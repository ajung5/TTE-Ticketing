<?php

use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('opens the separate admin overview and keeps system health in monitoring', function () {
    $url = route('admin.overview');
    $this->get($url)->assertRedirect(route('login'));
    foreach (['verifier', 'leader'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertForbidden();
    }
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get(route('dashboard'))->assertRedirect($url);
    $this->get($url)->assertOk()->assertViewIs('admin.overview')
        ->assertSee('id="tte-overview-trend"', false);
    $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard')
        ->assertDontSee('id="tte-health"', false);
    $this->get(route('admin.monitoring.index', ['tab' => 'health']))->assertOk()
        ->assertSee('Sinkronisasi terakhir');
});

it('uses WIB calendar days and separate submission and completion timestamps in the charts', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 02:00:00', 'Asia/Jakarta'));
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $make = function ($number, $created, $completed = null) {
        $ticket = Ticket::create([
            'nama_user' => 'Contoh Pemohon', 'no_wa' => '6281212345678',
            'layanan' => 'Pendaftaran', 'status' => $completed ? 'Done' : 'Open',
            'source' => 'direct', 'ticket_number' => $number,
        ]);
        $ticket->forceFill(['created_at' => $created, 'completed_at' => $completed])->saveQuietly();
    };
    // Midnight WIB is 17:00 UTC on the previous calendar date.
    $make('TTE-CHART-A', '2026-12-10 16:59:59', '2026-12-10 17:00:00');
    $make('TTE-CHART-B', '2026-12-10 17:00:00');
    $this->get(route('admin.overview'))->assertOk()
        ->assertViewHas('todayCounts', fn ($point) => $point['date'] === '2026-12-11'
            && $point['incoming'] === 1 && $point['completed'] === 1)
        ->assertViewHas('trend', fn ($trend) => count($trend) === 7
            && array_sum(array_column($trend, 'incoming')) === 2
            && array_sum(array_column($trend, 'completed')) === 1);
    $this->get(route('admin.overview', ['days' => 30]))->assertOk()
        ->assertViewHas('trend', fn ($trend) => count($trend) === 30);
    $this->travelBack();
});
