<?php

use App\Models\Ticket;
use App\Services\ActiveTicketGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
function trackingTicket(array $attributes = []): Ticket {
    $hash = app(ActiveTicketGuard::class)->fingerprints('3273010101010001', '198901012020011001');

    return Ticket::create(
        array_merge(
            [
                'nama_user' => 'Identitas Tidak Boleh Bocor',
                'email' => 'pegawai@subang.go.id',
                'directory_email' => 'lama@subang.go.id',
                'nik' => '3273010101010001',
                'nip' => '198901012020011001',
                'applicant_nik_hash' => $hash['nik'],
                'applicant_nip_hash' => $hash['nip'],
                'no_wa' => '6281234567890',
                'layanan' => 'Pembaruan',
                'status' => 'Open',
                'source' => 'direct',
                'ticket_number' => 'TTE-20261204-000001',
                'keterangan' => 'Catatan privat',
                'resolution_note' => 'Catatan internal',
            ],
            $attributes,
        ),
    );
}
it('requires a matching email or trusted NIP or NIK and exposes only public status', function (
    $identity,
) {
    $ticket = trackingTicket();
    $response = $this->post(route('public.tracking.search'), [
        'ticket' => strtolower($ticket->ticket_number),
        'identity' => $identity,
    ])
        ->assertOk()
        ->assertSee('Permohonan diterima')
        ->assertSee($ticket->ticket_number)
        ->assertDontSee('Identitas Tidak Boleh Bocor')
        ->assertDontSee('Catatan privat')
        ->assertDontSee('Catatan internal')
        ->assertDontSee('3273010101010001')
        ->assertDontSee('6281234567890')
        ->assertDontSee('pegawai@subang.go.id')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect(session('_old_input.identity'))->toBeNull();
})->with([
    'pegawai@subang.go.id',
    ' PEGAWAI@SUBANG.GO.ID ',
    'lama@subang.go.id',
    '3273010101010001',
    '198901012020011001',
]);
it('never reveals ticket contents from a link alone or wrong identity', function () {
    $ticket = trackingTicket();
    $this->get(route('public.tracking', ['ticket' => $ticket->ticket_number]))
        ->assertOk()
        ->assertDontSee('Permohonan diterima');
    $bad = $this->post(route('public.tracking.search'), [
        'ticket' => $ticket->ticket_number,
        'identity' => 'wrong@subang.go.id',
    ])->assertStatus(422);
    $absent = $this->post(route('public.tracking.search'), [
        'ticket' => 'TTE-20261204-999999',
        'identity' => 'wrong@subang.go.id',
    ])->assertStatus(422);
    $bad->assertSee('Nomor tiket atau identitas belum cocok.');
    $absent->assertSee('Nomor tiket atau identitas belum cocok.');
    expect(session('_old_input'))->toBeNull();
});
it('does not trust legacy editable NIP and excludes simulation', function () {
    $ticket = trackingTicket(['applicant_nip_hash' => null]);
    $this->post(route('public.tracking.search'), [
        'ticket' => $ticket->ticket_number,
        'identity' => $ticket->nip,
    ])->assertStatus(422);
    $ticket->update(['source' => 'simulated']);
    $this->post(route('public.tracking.search'), [
        'ticket' => $ticket->ticket_number,
        'identity' => $ticket->email,
    ])->assertStatus(422);
});
it('limits brute force attempts without flashing sensitive input', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('public.tracking.search'), [
            'ticket' => 'TTE-20261204-000001',
            'identity' => '3273010101010001',
        ])->assertStatus(422);
    }
    $this->post(route('public.tracking.search'), [
        'ticket' => 'TTE-20261204-000001',
        'identity' => '3273010101010001',
    ])
        ->assertStatus(429)
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertDontSee('3273010101010001');
});
it('handles invalid input and returned tickets without claiming completion', function () {
    $this->post(route('public.tracking.search'), ['ticket' => [], 'identity' => []])->assertStatus(
        422,
    );
    $ticket = trackingTicket(['status' => 'Returned']);
    $this->post(route('public.tracking.search'), [
        'ticket' => $ticket->ticket_number,
        'identity' => $ticket->email,
    ])
        ->assertOk()
        ->assertSee('Perlu pengajuan ulang')
        ->assertDontSee('Layanan selesai');
});
