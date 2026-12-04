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
    expect($ticket->applicantNotifications()->where('event_type','completed')->count())->toBe(1);
    expect($ticket->activities()->where('action','completed')->sole()->actor_id)->toBeNull();
    Http::assertSentCount(1);
});

it('keeps unresolved and ambiguous tickets in progress', function (string $state) {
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
    expect($ticket->fresh()->status)->toBe('In Progress')->and($ticket->fresh()->auto_close_blocked_reason)->not->toBeNull();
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

it('does not auto-close a service action without confirmation of its current revision', function () {
    autoCloseEnable();
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = autoCloseTestTicket($owner);
    $ticket->forceFill(['auto_close_at' => now()->subMinute()])->save();
    $data = autoCloseInspection(); unset($data['ams_action_confirmed']);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), $data)->assertSessionHasNoErrors();
    $this->artisan('tte:auto-close-tickets')->assertSuccessful();
    expect($ticket->fresh()->status)->toBe('In Progress')->and($ticket->fresh()->auto_close_blocked_reason)->toBe('action_unconfirmed');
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
    expect($ticket->fresh()->status)->toBe('In Progress');
});

it('automatically closes renewal only after verified active status and relevant notification evidence', function () {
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
