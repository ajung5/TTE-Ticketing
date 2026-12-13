<?php

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function registeredNewActivationTicket(User $owner, string $service = 'Pendaftaran'): Ticket {
    return Ticket::create([
        'nama_user' => 'Pemohon Uji NEW',
        'no_wa' => '6281212345678',
        'email' => 'ams-new@example.test',
        'layanan' => $service,
        'status' => 'In Progress',
        'source' => 'direct',
        'claimed_by' => $owner->id,
    ]);
}

it('keeps an already registered NEW account on the same ticket until AMS confirms active certificate', function () {
    config(['applicant_notifications.whatsapp_enabled' => false, 'applicant_notifications.ams_whatsapp_enabled' => false]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner);
    $this->actingAs($owner)
        ->get(route('tickets.show', $ticket))
        ->assertSee('data-ams-choice-label="Sudah Aktivasi"', false)
        ->assertSee('data-ams-choice-label="Belum Daftar"', false)
        ->assertSee('data-ams-choice-label="NEW"', false)
        ->assertSee('menunggu aktivasi');
    $this->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'registered_new'])
        ->assertSessionHasNoErrors();
    expect($ticket->fresh()->activation_status)->toBe('registered_new')
        ->and($ticket->fresh()->actual_process)->toBe('account_activation')
        ->and($ticket->fresh()->wa_verification_status)->toBe('unchecked')
        ->and($ticket->fresh()->certificate_issuance_status)->toBeNull()
        ->and($ticket->fresh()->status)->toBe('In Progress');
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', 'activation_required')
        ->assertSee('Pendaftaran ulang tidak diperlukan')
        ->assertSee('ams-new@example.test');
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
    $this->post(route('tickets.whatsapp.service', $ticket))->assertRedirect();
    $this->post(route('tickets.whatsapp.service.confirm', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('In Progress')
        ->and($ticket->fresh()->awaiting_applicant_action)->toBeTrue()
        ->and($ticket->fresh()->completed_at)->toBeNull();
    expect($ticket->whatsappNotifications()->sole()->event_type)->toBe('activation_required');
    $this->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'activated',
        'wa_verification_status' => 'verified',
        'certificate_issuance_status' => 'issued',
        'certificate_validity_status' => 'active',
    ])->assertSessionHasNoErrors();
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', 'ready_for_completion');
    $this->post(route('tickets.complete', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('Done')
        ->and($ticket->fresh()->service_outcome)->toBe('certificate_issued');
});

it('rejects downstream certificate claims for registered NEW across services', function (string $service) {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, $service);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'registered_new',
        'wa_verification_status' => 'verified',
        'certificate_issuance_status' => 'issued',
        'certificate_validity_status' => 'active',
    ])->assertSessionHasErrors('activation_status');
    expect($ticket->fresh()->wa_checked_at)->toBeNull();
})->with(['Pendaftaran', 'Reset Passphrase', 'Pembaruan']);

it('queues the factual activation notice only once through Fonnte and blocks auto-close while NEW', function (string $service) {
    Queue::fake();
    Http::preventStrayRequests();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.ams_whatsapp_enabled' => true,
        'applicant_notifications.fonnte_token' => 'unit-test-token',
    ]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, $service);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $url = route('tickets.verify-whatsapp', $ticket);
    $this->actingAs($owner)->post($url, ['activation_status' => 'registered_new'])
        ->assertSessionHasNoErrors();
    $this->post($url, ['activation_status' => 'registered_new'])->assertSessionHasNoErrors();
    $notice = $ticket->applicantNotifications()->sole();
    expect($notice->payload['event'])->toBe('activation_required')
        ->and($notice->payload['message'])->toContain('NEW', 'ams-new@example.test')
        ->and($ticket->fresh()->ams_action_confirmed_at)->toBeNull();
    expect(app(TicketCompletionService::class)->eligibility($ticket->fresh()))->toBe('ams_requires_followup');
    Http::assertNothingSent();
})->with(['Pendaftaran', 'Reset Passphrase', 'Pembaruan']);

it('shows the same three account options and accepts NEW on every service', function (string $service) {
    config(['applicant_notifications.whatsapp_enabled' => false, 'applicant_notifications.ams_whatsapp_enabled' => false]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, $service);
    $this->actingAs($owner)->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertSee('data-ams-choice-label="Sudah Aktivasi"', false)
        ->assertSee('data-ams-choice-label="NEW"', false)
        ->assertSee('data-ams-choice-label="Belum Daftar"', false);
    $this->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'registered_new'])
        ->assertSessionHasNoErrors();
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', 'activation_required')
        ->assertViewHas('completionReady', false)
        ->assertSee('Pendaftaran ulang tidak diperlukan');
    expect($ticket->fresh()->activation_status)->toBe('registered_new')
        ->and($ticket->fresh()->actual_process)->toBe('account_activation');
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
})->with(['Pendaftaran', 'Reset Passphrase', 'Pembaruan']);

it('records explicit Belum Daftar and uses the correct follow-up for each service', function (string $service, string $event) {
    config(['applicant_notifications.whatsapp_enabled' => false, 'applicant_notifications.ams_whatsapp_enabled' => false]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, $service);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'not_registered',
        'wa_verification_status' => 'unverified',
    ])->assertSessionHasErrors('activation_status');
    $this->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'not_registered'])
        ->assertSessionHasNoErrors();
    expect($ticket->fresh()->activation_status)->toBe('not_registered')
        ->and($ticket->fresh()->activation_label)->toBe('Belum Daftar')
        ->and($ticket->fresh()->actual_process)->toBe('account_registration')
        ->and($ticket->fresh()->wa_verification_status)->toBe('unchecked')
        ->and($ticket->fresh()->certificate_issuance_status)->toBeNull();
    $this->get(route('tickets.show', $ticket))
        ->assertViewHas('serviceEvent', $event)
        ->assertViewHas('completionReady', false);
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
    if ($event === 'unregistered') {
        $this->post(route('tickets.whatsapp.service', $ticket))->assertRedirect();
        $this->post(route('tickets.whatsapp.service.confirm', $ticket))->assertRedirect();
        expect($ticket->fresh()->status)->toBe('In Progress');
        expect($ticket->whatsappNotifications()->sole()->message)->toContain('belum pernah didaftarkan');
    }
    $this->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'activated',
        'wa_verification_status' => 'verified',
        'certificate_issuance_status' => 'issued',
        'certificate_validity_status' => 'active',
    ])->assertSessionHasNoErrors();
    $this->get(route('tickets.show', $ticket))->assertViewHas('completionReady', true);
    $this->post(route('tickets.complete', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('Done')
        ->and($ticket->fresh()->service_outcome)->toBe('certificate_issued');
})->with([
    'Pendaftaran' => ['Pendaftaran', 'registration'],
    'Reset Passphrase' => ['Reset Passphrase', 'unregistered'],
    'Pembaruan' => ['Pembaruan', 'unregistered'],
]);

it('does not silently reinterpret a historical ambiguous activation result', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, 'Reset Passphrase');
    $ticket->forceFill(['activation_status' => 'not_activated', 'wa_checked_at' => now()])->save();
    $this->actingAs($owner)->get(route('tickets.show', $ticket))
        ->assertOk()->assertSee('Status lama belum membedakan NEW dan Belum Daftar');
    expect($ticket->fresh()->activation_status)->toBe('not_activated');
});

it('queues only factual unregistered notice for Reset or Pembaruan without claiming registration', function (string $service) {
    Queue::fake();
    Http::preventStrayRequests();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.ams_whatsapp_enabled' => true,
        'applicant_notifications.fonnte_token' => 'unit-test-token',
    ]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = registeredNewActivationTicket($owner, $service);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $url = route('tickets.verify-whatsapp', $ticket);
    $this->actingAs($owner)->post($url, ['activation_status' => 'not_registered'])->assertSessionHasNoErrors();
    $this->post($url, ['activation_status' => 'not_registered'])->assertSessionHasNoErrors();
    $notice = $ticket->applicantNotifications()->sole();
    expect($notice->payload['event'])->toBe('unregistered')
        ->and($notice->payload['message'])->toContain('belum pernah didaftarkan')
        ->and($ticket->fresh()->status)->toBe('In Progress');
    expect(app(TicketCompletionService::class)->eligibility($ticket->fresh()))->toBe('ams_requires_followup');
    Http::assertNothingSent();
})->with(['Reset Passphrase', 'Pembaruan']);
