<?php

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use App\Services\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'applicant_notifications.whatsapp_enabled' => false,
        'applicant_notifications.ams_whatsapp_enabled' => false,
    ]);
});

function registrationCompletionTicket(User $verifier): Ticket {
    return Ticket::create([
        'nama_user' => 'Pemohon Uji Pendaftaran',
        'no_wa' => '6281212345678',
        'email' => 'registration-completion@example.test',
        'layanan' => 'Pendaftaran',
        'status' => 'In Progress',
        'source' => 'direct',
        'claimed_by' => $verifier->id,
    ]);
}

function registrationCompletionActiveInput(): array {
    return [
        'activation_status' => 'activated',
        'wa_verification_status' => 'verified',
        'certificate_issuance_status' => 'issued',
        'certificate_validity_status' => 'active',
    ];
}

it('completes registration from a recorded not registered state to active SE on the same ticket', function () {
    $verifier = User::factory()->create(['role' => 'verifier']);
    $ticket = registrationCompletionTicket($verifier);
    $this->actingAs($verifier)
        ->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'not_activated',
        ])->assertSessionHasNoErrors();

    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', 'registration')
        ->assertViewHas('completionReady', false);
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);

    // Verifikator mendaftar di AMS; pemohon aktivasi dan menerbitkan SE.
    // Tidak ada pemeriksaan antara NEW/not_issued atau konfirmasi Notifikasi 4.
    $this->post(route('tickets.verify-whatsapp', $ticket), registrationCompletionActiveInput())
        ->assertSessionHasNoErrors();

    $this->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertViewHas('serviceEvent', 'ready_for_completion')
        ->assertViewHas('completionReady', true)
        ->assertSee('Siap Ditandai Selesai')
        ->assertSee('Tandai Selesai')
        ->assertDontSee('id="tte-service-notification"', false);

    $record = $ticket->fresh();
    expect($record->status)->toBe('In Progress')
        ->and($record->actual_process)->toBe('certificate_issuance');
    expect(TicketActivity::where('ticket_id', $ticket->id)
        ->where('action', 'ams_checked')->count())->toBe(2);

    $this->post(route('tickets.complete', $ticket))->assertRedirect();
    $done = $ticket->fresh();
    expect($done->status)->toBe('Done')
        ->and($done->layanan)->toBe('Pendaftaran')
        ->and($done->actual_process)->toBe('certificate_issuance')
        ->and($done->service_outcome)->toBe('certificate_issued')
        ->and($done->completed_at)->not->toBeNull();
    expect(app(WhatsAppMessage::class)->forCompletedTicket($done))
        ->toContain('berhasil diterbitkan')
        ->toContain('survei');
    expect(TicketActivity::where('ticket_id', $ticket->id)
        ->where('action', 'completed')->count())->toBe(1);
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
});

it('supersedes a queued registration notice and queues the factual final notice after completion', function () {
    Queue::fake();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.ams_whatsapp_enabled' => true,
        'applicant_notifications.fonnte_token' => 'unit-test-token',
    ]);
    $verifier = User::factory()->create(['role' => 'verifier']);
    $ticket = registrationCompletionTicket($verifier);
    $this->actingAs($verifier)
        ->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'not_activated',
            'ams_action_confirmed' => '1',
        ])->assertSessionHasNoErrors();
    $oldNotice = $ticket->applicantNotifications()->where('event_type', 'like', 'ams:%')->sole();
    expect($oldNotice->payload['event'])->toBe('registration')
        ->and($oldNotice->status)->toBe('queued');

    $this->post(route('tickets.verify-whatsapp', $ticket), registrationCompletionActiveInput())
        ->assertSessionHasNoErrors();
    expect($oldNotice->fresh()->status)->toBe('superseded');
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('completionReady', true);
    $this->post(route('tickets.complete', $ticket))->assertRedirect();

    expect($ticket->fresh()->status)->toBe('Done')
        ->and($ticket->fresh()->service_outcome)->toBe('certificate_issued');
    $finalNotice = $ticket->applicantNotifications()->where('event_type', 'completed')->sole();
    expect($finalNotice->payload['message'])->toContain('berhasil diterbitkan')
        ->toContain('survei');
    expect($ticket->applicantNotifications()->where('event_type', 'like', 'ams:%')->count())->toBe(1);
});

it('requires verified WA and issued active SE even with recorded registration history', function (array $changes) {
    $verifier = User::factory()->create(['role' => 'verifier']);
    $ticket = registrationCompletionTicket($verifier);
    $this->actingAs($verifier)
        ->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'not_activated',
        ])->assertSessionHasNoErrors();

    $input = array_replace(registrationCompletionActiveInput(), $changes);
    if ($input['certificate_issuance_status'] === 'not_issued') {
        unset($input['certificate_validity_status']);
    }
    $this->post(route('tickets.verify-whatsapp', $ticket), $input)
        ->assertSessionHasNoErrors();
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('completionReady', false);
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
    expect($ticket->fresh()->status)->toBe('In Progress')
        ->and($ticket->fresh()->completed_at)->toBeNull();
})->with([
    'WA belum terverifikasi' => [['wa_verification_status' => 'unverified']],
    'SE belum terbit' => [['certificate_issuance_status' => 'not_issued']],
    'SE expired' => [['certificate_validity_status' => 'expired']],
    'SE revoked' => [['certificate_validity_status' => 'revoked']],
]);

it('does not infer registration success from an already active SE without prior onboarding history', function () {
    $verifier = User::factory()->create(['role' => 'verifier']);
    $ticket = registrationCompletionTicket($verifier);
    $this->actingAs($verifier)
        ->post(route('tickets.verify-whatsapp', $ticket), registrationCompletionActiveInput())
        ->assertSessionHasErrors('recommended_service');

    $this->post(route('tickets.verify-whatsapp', $ticket), registrationCompletionActiveInput() + [
        'recommended_service' => 'Reset Passphrase',
    ])->assertSessionHasNoErrors();
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', 'service_mismatch')
        ->assertViewHas('completionReady', false);
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
    expect($ticket->fresh()->status)->toBe('In Progress');
});
