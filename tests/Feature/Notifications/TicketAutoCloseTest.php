<?php

use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApplicantNotifier;
use App\Services\FonnteClient;
use App\Jobs\SendApplicantNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake(); Http::preventStrayRequests();
    config(['applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.ams_whatsapp_enabled' => true,
        'applicant_notifications.fonnte_token' => 'test-token', 'app.url' => 'https://example.test']);
});

function autoCloseTestTicket(User $owner, string $service = 'Reset Passphrase', string $source = 'direct'): Ticket {
    return Ticket::create(['nama_user' => 'Uji Auto Close', 'no_wa' => '6281212345678', 'email' => 'uji@example.test',
        'layanan' => $service, 'status' => 'In Progress', 'source' => $source, 'claimed_by' => $owner->id, 'claimed_at' => now()->subDay()]);
}
function autoCloseEnable(): void { DB::table('ticket_automation_settings')->where('id', 1)->update(['enabled' => true]); }
function autoCloseInspection(): array { return ['activation_status' => 'activated', 'wa_verification_status' => 'verified', 'certificate_issuance_status' => 'issued', 'certificate_validity_status' => 'active', 'ams_action_confirmed' => '1']; }
function autoCloseAccept(ApplicantNotification $notice): void {
    Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'process' => 'pending', 'id' => [123]], 200)]);
    (new SendApplicantNotification($notice->id))->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
}

it('is disabled by default and excludes historical tickets without a deadline', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    expect(DB::table('ticket_automation_settings')->where('id', 1)->value('enabled'))->toBeFalsy();
    autoCloseEnable();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('In Progress');
});

it('enrolls new claims only when enabled', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['status' => 'Open', 'claimed_by' => null, 'claimed_at' => null])->save();
    $this->actingAs($owner)->post(route('tickets.claim', $ticket))->assertRedirect();
    expect($ticket->fresh()->auto_close_at)->not->toBeNull();
    expect(abs($ticket->fresh()->auto_close_at->timestamp - now()->addDay()->timestamp))->toBeLessThan(5);
});

it('closes only after the deadline and creates exactly one final notice', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->addMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), autoCloseInspection())->assertSessionHasNoErrors();
    autoCloseAccept($ticket->applicantNotifications()->sole());
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('In Progress');
    $ticket->forceFill(['auto_close_at' => now()->subSecond()])->save();
    $this->artisan('tte:auto-close-tickets', ['--dry-run' => true])->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('In Progress');
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($ticket->fresh()->closed_by_type)->toBe('automatic')
        ->and($ticket->fresh()->service_outcome)->toBe('passphrase_reset');
    $final = $ticket->applicantNotifications()->where('event_type','completed')->sole();
    expect($final->payload['message'])->toContain('/panduan/reset-passphrase', '/survei/');
    expect($ticket->activities()->where('action','completed')->sole()->actor_id)->toBeNull();
    Http::assertSentCount(1);
});

it('closes due tickets regardless of missing AMS or notification status, without inventing outcomes', function (string $state) {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    if ($state !== 'unchecked') {
        $data = $state === 'revoked' ? array_replace(autoCloseInspection(), ['certificate_validity_status' => 'revoked']) : autoCloseInspection();
        $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), $data)->assertSessionHasNoErrors();
        $notice = $ticket->applicantNotifications()->sole();
        if (in_array($state, ['unknown','failed'], true)) $notice->update(['status' => $state]);
    }
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $record = $ticket->fresh();
    expect($record->status)->toBe('Done')->and($record->closed_by_type)->toBe('automatic')
        ->and($record->auto_close_blocked_reason)->toBeNull()
        ->and($record->service_outcome)->toBe(in_array($state, ['unchecked', 'revoked'], true)
            ? Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED : 'passphrase_reset');
    $final = $record->applicantNotifications()->where('event_type', 'completed')->sole();
    expect($final->payload['message'])->toContain('/survei/');
    if (in_array($state, ['unchecked', 'revoked'], true)) {
        expect($final->payload['message'])->toContain('bukan konfirmasi bahwa layanan TTE berhasil', '/panduan/');
    }
    Http::assertNothingSent();
})->with(['unchecked','revoked','queued','unknown','failed']);

it('records administrative registration without claiming a certificate has been issued', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner, 'Pendaftaran');
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'not_activated','ams_action_confirmed' => '1'])->assertSessionHasNoErrors();
    autoCloseAccept($ticket->applicantNotifications()->sole());
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($ticket->fresh()->service_outcome)->toBe('registration_processed')->and($ticket->fresh()->certificate_issuance_status)->toBeNull();
});

it('restricts automation settings to administrators and validates values', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $admin = User::factory()->create(['role' => 'admin']);
    $data = ['enabled' => '1','hours' => 24,'warning_hours' => 4];
    $this->actingAs($owner)->put(route('admin.automation.update'), $data)->assertForbidden();
    $this->actingAs($admin)->get(route('admin.automation.index'))->assertOk();
    $this->put(route('admin.automation.update'), array_replace($data,['hours'=>0]))->assertSessionHasErrors('hours');
    $this->put(route('admin.automation.update'), $data)->assertSessionHasNoErrors();
    expect(DB::table('ticket_automation_settings')->where('id',1)->value('enabled'))->toBeTruthy();
});

it('closes without action confirmation but records an unconfirmed outcome rather than successful reset', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $data = autoCloseInspection(); unset($data['ams_action_confirmed']);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), $data)->assertSessionHasNoErrors();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($ticket->fresh()->service_outcome)->toBe(Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED);
    Http::assertNothingSent();
});

it('clears action evidence when the AMS revision changes', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), autoCloseInspection())->assertSessionHasNoErrors();
    expect($ticket->fresh()->ams_action_confirmed_at)->not->toBeNull();
    $this->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'not_activated'])->assertSessionHasNoErrors();
    expect($ticket->fresh()->ams_action_confirmed_at)->toBeNull();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($ticket->fresh()->service_outcome)->toBe(Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED);
});

it('automatically closes renewal with verified active status and confirmed outcome', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner, 'Pembaruan');
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), autoCloseInspection())->assertSessionHasNoErrors();
    autoCloseAccept($ticket->applicantNotifications()->sole());
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($ticket->fresh()->service_outcome)->toBe('certificate_renewed');
});

it('prevents simulated and paused automation from closing tickets', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $sim = autoCloseTestTicket($owner, 'Reset Passphrase', 'simulated');
    $sim->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $sim), autoCloseInspection())->assertSessionHasNoErrors();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    autoCloseEnable();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($sim->fresh()->status)->toBe('In Progress');
    Http::assertNothingSent();
});

it('requires explicit admin consent for a test send and uses fictitious template values', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $verifier = User::factory()->create(['role' => 'verifier']);
    $template = \App\Models\WaMessageTemplate::where('event_type','reset')->where('service_code','Reset Passphrase')->firstOrFail();
    $url = route('admin.templates.test',$template);
    $data = ['to' => '6281212345678', 'confirm_test' => '1'];
    $this->actingAs($verifier)->post($url,$data)->assertForbidden();
    $this->actingAs($admin)->post($url,['to'=>'6281212345678'])->assertSessionHasErrors('confirm_test');
    Http::assertNothingSent();
    Http::fake(['api.fonnte.com/*' => Http::response(['status'=>true,'id'=>[123],'process'=>'pending'],200)]);
    $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
    Http::assertSentCount(1);
    Http::assertSent(fn($r) => str_contains($r['message'],'PESAN UJI') && str_contains($r['message'],'Pemohon Contoh'));
    $this->assertDatabaseHas('audit_logs',['action'=>'admin_wa_template_test_provider_accepted','actor_id'=>$admin->id]);
    expect(ApplicantNotification::count())->toBe(0);
});

it('never lets disabled Fonnte prevent a due auto-close and retains one disabled final record', function () {
    autoCloseEnable();
    config(['applicant_notifications.whatsapp_enabled' => false, 'applicant_notifications.ams_whatsapp_enabled' => false]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute(), 'auto_close_blocked_reason' => 'fonnte_disabled'])->save();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $record = $ticket->fresh();
    expect($record->status)->toBe('Done')->and($record->service_outcome)->toBe(Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED)
        ->and($record->auto_close_blocked_reason)->toBeNull();
    $final = $record->applicantNotifications()->where('event_type', 'completed')->sole();
    expect($final->status)->toBe('disabled');
    expect($final->payload['message'])->toContain('/survei/', '/panduan/reset-passphrase');
    Http::assertNothingSent();
});

it('closes registered NEW without implying registration or issuance and includes the activation guide', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner, 'Pendaftaran');
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), ['activation_status' => 'registered_new'])
        ->assertSessionHasNoErrors();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $record = $ticket->fresh();
    expect($record->status)->toBe('Done')->and($record->activation_status)->toBe('registered_new')
        ->and($record->service_outcome)->toBe(Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED);
    expect($record->applicantNotifications()->where('event_type', 'completed')->sole()->payload['message'])
        ->toContain('/panduan/penerbitan', 'ditutup otomatis', '/survei/');
    expect($record->applicantNotifications()->where('event_type', 'like', 'ams:%')->sole()->status)->toBe('superseded');
});

it('ignores an in-flight resend for closure without modifying ambiguous delivery evidence', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $notice = ApplicantNotification::create([
        'ticket_id' => $ticket->id, 'event_type' => 'resend:99', 'channel' => 'whatsapp',
        'recipient' => $ticket->no_wa, 'status' => 'unknown', 'payload' => ['event' => 'reset_resend', 'message' => 'uji'],
    ]);
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('Done')->and($notice->fresh()->status)->toBe('unknown');
});

it('does not use a misleading custom success preset when the auto-closed service outcome is unconfirmed', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $preset = \App\Models\WaMessageTemplate::where('event_type', 'completed')->firstOrFail();
    $body = 'SELAMAT: SERTIFIKAT BERHASIL DITERBITKAN';
    $preset->update(['body' => $body]);
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $final = $ticket->fresh()->applicantNotifications()->where('event_type', 'completed')->sole();
    expect($final->payload['message'])->not->toContain($body)->toContain('Penutupan administratif', '/survei/');
    expect($preset->fresh()->body)->toBe($body);
});

it('still excludes open, returned and completed tickets despite a past deadline', function (string $state) {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['status' => $state, 'auto_close_at' => now()->subMinute()])->save();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe($state);
    expect($ticket->applicantNotifications()->count())->toBe(0);
})->with(['Open','Returned','Done']);

it('sends the final administrative notice through the existing Fonnte job exactly once', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner, 'Pembaruan');
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    $final = $ticket->fresh()->applicantNotifications()->where('event_type', 'completed')->sole();
    autoCloseAccept($final);
    (new SendApplicantNotification($final->id))->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
    Http::assertSentCount(1);
    Http::assertSent(fn($request) => str_contains($request['message'], 'Penutupan administratif') &&
        str_contains($request['message'], '/panduan/pembaruan') && str_contains($request['message'], '/survei/'));
    expect($final->fresh()->status)->toBe('provider_accepted');
});
