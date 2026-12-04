<?php

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use App\Services\LeaderPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);
function monitorTicket(array $attributes = []): Ticket {
    return Ticket::create(
        array_merge(
            [
                'nama_user' => 'Pemohon Rahasia',
                'no_wa' => '6281234567890',
                'layanan' => 'Reset Passphrase',
                'status' => 'Open',
                'source' => 'direct',
                'ticket_number' =>
                    'TTE-20261204-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'email' => 'pemohon@subang.go.id',
            ],
            $attributes,
        ),
    );
}
it('restricts leader to dashboard and own profile including direct URLs', function () {
    $leader = User::factory()->create(['role' => 'leader']);
    $this->actingAs($leader)->get('/dashboard')->assertRedirect(route('leader.dashboard'));
    $this->get(route('leader.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Pimpinan')
        ->assertDontSee('Manajemen Verifikator')
        ->assertDontSee('Formulir Publik')
        ->assertDontSee('Antrean Tiket');
    $this->get(route('profile'))->assertOk()->assertSee('Pimpinan');
    foreach (['/tickets', '/admin', '/permohonan', '/tracking'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post(route('public.submit'), [])->assertForbidden();
    $this->patch(route('profile'), [
        'name' => 'Pimpinan Baru',
        'email' => $leader->email,
        'initials' => 'PB',
        'role' => 'admin',
    ])->assertRedirect(route('profile'));
    expect($leader->fresh()->role)->toBe('leader');
    $this->post(route('profile.password'), [
        'current_password' => 'password',
        'password' => 'BaruYangKuat1234',
        'password_confirmation' => 'BaruYangKuat1234',
    ])->assertSessionHasNoErrors();
    $this->post(route('logout'))->assertRedirect();
});
it('rejects guest admin and verifier access to leader dashboard', function () {
    $this->get(route('leader.dashboard'))->assertRedirect(route('login'));
    foreach (['admin', 'verifier'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('leader.dashboard'))
            ->assertForbidden();
    }
});
it('separates period intake completion cross-period work and active workload in WIB', function () {
    $this->travelTo(now()->setDate(2026, 12, 4));
    $leader = User::factory()->create(['role' => 'leader']);
    $verifier = User::factory()->create(['role' => 'verifier']);
    // 4 Dec midnight WIB is 3 Dec 17:00 UTC. A completed older ticket belongs to output, not intake.
    $old = monitorTicket([
        'status' => 'Done',
        'claimed_by' => $verifier->id,
        'claimed_at' => '2026-12-02 17:00:00',
        'completed_at' => '2026-12-03 18:00:00',
    ]);
    $old->forceFill(['created_at' => '2026-12-01 00:00:00'])->save();
    $first = monitorTicket([
        'status' => 'In Progress',
        'claimed_by' => $verifier->id,
        'claimed_at' => '2026-12-03 17:00:00',
    ]);
    $first->forceFill(['created_at' => '2026-12-03 17:00:00'])->save();
    $outside = monitorTicket();
    $outside->forceFill(['created_at' => '2026-12-04 17:00:00'])->save();
    $fake = monitorTicket([
        'source' => 'simulated',
        'status' => 'Done',
        'completed_at' => '2026-12-03 19:00:00',
    ]);
    $fake->forceFill(['created_at' => '2026-12-03 19:00:00'])->save();
    TicketActivity::create([
        'ticket_id' => $old->id,
        'actor_id' => $verifier->id,
        'action' => 'returned_for_correction',
        'created_at' => '2026-12-03 20:00:00',
    ]);
    $response = $this->actingAs($leader)
        ->get(route('leader.dashboard', ['period' => 'day', 'date' => '2026-12-04']))
        ->assertOk()
        ->assertDontSee('Pemohon Rahasia')
        ->assertDontSee('pemohon@subang.go.id');
    $response->assertViewHas(
        'summary',
        fn($s) => $s['incoming'] === 1 && $s['completed'] === 1 && $s['active_now'] === 2,
    );
    $response->assertViewHas(
        'performance',
        fn($p) => $p[$verifier->id]['completed'] === 1 &&
            $p[$verifier->id]['active'] === 1 &&
            $p[$verifier->id]['seconds'] == 90000,
    );
    $response->assertViewHas('trend', fn($t) => $t['00:00'] === 1 && array_sum($t) === 1);
});
it('calculates each supported calendar period and rejects invalid ranges', function (
    string $type,
    array $args,
    string $start,
    string $end,
) {
    $period = app(LeaderPeriod::class)->resolve(
        Request::create('/', 'GET', ['period' => $type] + $args),
    );
    expect($period['start']->format('Y-m-d'))
        ->toBe($start)
        ->and($period['end']->format('Y-m-d'))
        ->toBe($end);
})->with([
    ['day', ['date' => '2026-12-04'], '2026-12-04', '2026-12-05'],
    ['week', ['date' => '2026-12-04'], '2026-11-30', '2026-12-07'],
    ['month', ['month' => '2024-02'], '2024-02-01', '2024-03-01'],
    ['year', ['year' => 2024], '2024-01-01', '2025-01-01'],
    ['custom', ['from' => '2026-11-30', 'to' => '2026-12-04'], '2026-11-30', '2026-12-05'],
]);
it('validates custom dates and retains inactive verifiers with zero data', function () {
    $leader = User::factory()->create(['role' => 'leader']);
    $v = User::factory()->create(['role' => 'verifier', 'name' => 'Petugas Lama']);
    $v->delete();
    $this->actingAs($leader)
        ->get(
            route('leader.dashboard', [
                'period' => 'custom',
                'from' => '2024-01-01',
                'to' => '2026-12-04',
            ]),
        )
        ->assertSessionHasErrors('to');
    $this->get(
        route('leader.dashboard', [
            'period' => 'custom',
            'from' => '2026-12-04',
            'to' => '2026-11-30',
        ]),
    )->assertSessionHasErrors('to');
    $this->get(route('leader.dashboard', ['period' => 'custom']))->assertSessionHasErrors([
        'from',
        'to',
    ]);
    $this->get(route('leader.dashboard'))
        ->assertOk()
        ->assertSee('Petugas Lama')
        ->assertSee('Nonaktif');
});
it('creates leader accounts with strong passwords without promoting existing users', function () {
    $this->artisan('tte:create-leader')
        ->expectsQuestion('Nama lengkap', 'Kepala Dinas')
        ->expectsQuestion('Email pimpinan', 'kepala@subang.go.id')
        ->expectsQuestion(
            'Password (minimal 12 karakter, huruf besar/kecil dan angka)',
            'RahasiaKuat1234',
        )
        ->expectsQuestion('Ulangi password', 'RahasiaKuat1234')
        ->assertSuccessful();
    expect(User::where('email', 'kepala@subang.go.id')->first()->role)->toBe('leader');
});
