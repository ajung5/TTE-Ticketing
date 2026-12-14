<?php

use App\Jobs\SendApplicantNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WaMessageTemplate;
use App\Services\ApplicantNotifier;
use App\Services\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.url' => 'https://tte-ticket.my.id']);
});

function guideTestTicket(array $overrides = []): Ticket {
    return Ticket::create(array_replace([
        'nama_user' => 'Pemohon Contoh',
        'ticket_number' => 'TTE-PANDUAN-001',
        'no_wa' => '6281234567890',
        'email' => 'pegawai@example.test',
        'nik' => '3276010101010001',
        'layanan' => 'Pendaftaran',
        'status' => 'In Progress',
        'source' => 'direct',
    ], $overrides));
}

it('serves a standalone public illustrated guide without reflecting applicant data', function (string $slug, string $title) {
    $this->get('/panduan/' . $slug . '?email=private%40example.test&ticket=SECRET')
        ->assertOk()
        ->assertSee($title)
        ->assertSee('data:image/webp;base64,', false)
        ->assertDontSee('private@example.test')
        ->assertDontSee('SECRET')
        ->assertDontSee('{email}')
        ->assertDontSee('<input', false)
        ->assertHeader('Referrer-Policy', 'no-referrer');
})->with([
    ['penerbitan', 'Penerbitan TTE Baru'],
    ['reset-passphrase', 'Reset Passphrase'],
    ['pembaruan', 'Pembaruan Sertifikat Elektronik'],
    ['verifikasi-whatsapp', 'Verifikasi Nomor WhatsApp'],
]);

it('returns 404 for an unknown guide and exposes the issuance anchor', function () {
    $this->get('/panduan/tidak-ada')->assertNotFound();
    $this->get('/panduan/penerbitan')->assertOk()->assertSee('id="penerbitan-sertifikat"', false);
});

it('lets an authenticated leader open the public guide without expanding dashboard access', function () {
    $leader = User::factory()->create(['role' => 'leader']);
    $this->actingAs($leader)->get('/panduan/penerbitan')->assertOk();
    $this->get(route('tickets.index'))->assertForbidden();
});

it('appends the correct guide to each WA event', function (string $event, string $path, array $attributes) {
    $ticket = guideTestTicket($attributes);
    $message = app(WhatsAppMessage::class)->forServiceTicket($ticket, $event);
    expect($message)->toContain('https://tte-ticket.my.id/panduan/' . $path);
    expect(substr_count($message, 'https://tte-ticket.my.id/panduan/'))->toBe(1);
})->with([
    'registration' => ['registration', 'penerbitan', []],
    'registration already activated' => ['registration', 'penerbitan#penerbitan-sertifikat', ['activation_status' => 'activated']],
    'NEW' => ['activation_required', 'penerbitan', ['activation_status' => 'registered_new']],
    'not registered' => ['unregistered', 'penerbitan', ['activation_status' => 'not_registered']],
    'activation resend' => ['activation_link', 'penerbitan', []],
    'unverified' => ['unverified', 'verifikasi-whatsapp', []],
    'WA resend' => ['wa_verify_link', 'verifikasi-whatsapp', []],
    'reset' => ['reset', 'reset-passphrase', []],
    'reset resend' => ['reset_resend', 'reset-passphrase', []],
    'renewal' => ['renewal', 'pembaruan', []],
    'renewal resend' => ['renewal_link', 'pembaruan', []],
    'not issued' => ['certificate_not_issued', 'penerbitan#penerbitan-sertifikat', []],
    'revoked' => ['certificate_revoked', 'penerbitan#penerbitan-sertifikat', []],
    'issuance correction' => ['issuance_required', 'penerbitan#penerbitan-sertifikat', ['activation_status' => 'activated']],
    'wrong service to renewal' => ['service_mismatch', 'pembaruan', ['recommended_service' => 'Pembaruan']],
    'wrong service to reset' => ['service_mismatch', 'reset-passphrase', ['recommended_service' => 'Reset Passphrase']],
    'wrong service to issuance' => ['service_mismatch', 'penerbitan', ['recommended_service' => 'Pendaftaran']],
    'wrong service to reissuance' => ['service_mismatch', 'penerbitan#penerbitan-sertifikat', ['recommended_service' => 'Penerbitan Ulang']],
]);

it('includes both links when issuance or reissuance and WA verification remain pending', function (string $event) {
    $ticket = guideTestTicket(['wa_verification_status' => 'unverified']);
    $message = app(WhatsAppMessage::class)->forServiceTicket($ticket, $event);
    expect($message)->toContain(
        'https://tte-ticket.my.id/panduan/penerbitan#penerbitan-sertifikat',
        'https://tte-ticket.my.id/panduan/verifikasi-whatsapp',
    );
})->with(['certificate_not_issued', 'certificate_revoked']);

it('does not guess a guide for a correction without a recommended service', function () {
    $message = app(WhatsAppMessage::class)->forServiceTicket(guideTestTicket(), 'service_mismatch');
    expect($message)->not->toContain('/panduan/')->toContain('/permohonan');
});

it('keeps custom WA presets unchanged and avoids inserting an identical guide URL twice', function () {
    $preset = WaMessageTemplate::where('event_type', 'reset')->firstOrFail();
    $body = 'Yth. {nama_pemohon}, tiket {nomor_tiket}. Petugas {nama_verifikator}. https://tte-ticket.my.id/panduan/reset-passphrase';
    $preset->update(['body' => $body]);
    $message = app(WhatsAppMessage::class)->forServiceTicket(guideTestTicket(), 'reset');
    expect(substr_count($message, 'https://tte-ticket.my.id/panduan/reset-passphrase'))->toBe(1);
    expect($preset->fresh()->body)->toBe($body);
});

it('uses canonical app URL without exposing personal identifiers in guide URL', function () {
    config(['app.url' => 'https://example.test/tte']);
    $message = app(WhatsAppMessage::class)->forServiceTicket(guideTestTicket(), 'reset');
    expect($message)->toContain("https://example.test/tte/panduan/reset-passphrase");
    expect($message)->not->toContain('reset-passphrase?', 'reset-passphrase/pegawai');
});

it('keeps the signed survey and omits instructions for work already completed', function () {
    $ticket = guideTestTicket(['status' => 'Done', 'service_outcome' => 'certificate_issued', 'completed_at' => now()]);
    $message = app(WhatsAppMessage::class)->forCompletedTicket($ticket);
    expect($message)->toContain('/survei/', 'signature=')->not->toContain('/panduan/');
});

it('includes a follow-up guide only when registration was processed without confirmed issuance', function () {
    $ticket = guideTestTicket(['status' => 'Done', 'service_outcome' => 'registration_processed', 'completed_at' => now()]);
    expect(app(WhatsAppMessage::class)->forCompletedTicket($ticket))->toContain('/panduan/penerbitan', '/survei/');
});

it('adds the requested service guide to a new WA receipt only', function (string $service, string $slug) {
    Queue::fake();
    $ticket = guideTestTicket(['layanan' => $service]);
    DB::transaction(fn () => app(ApplicantNotifier::class)->record($ticket));
    $wa = $ticket->applicantNotifications()->where('channel', 'whatsapp')->firstOrFail();
    $email = $ticket->applicantNotifications()->where('channel', 'email')->firstOrFail();
    expect($wa->payload['guide_url'])->toBe('https://tte-ticket.my.id/panduan/' . $slug);
    expect($email->payload)->not->toHaveKey('guide_url');
    expect(SendApplicantNotification::message($wa->payload))->toContain($wa->payload['guide_url'], 'setelah petugas memproses');
    // Historical payloads remain usable without rewriting or resending existing notices.
    $legacy = $wa->payload;
    unset($legacy['guide_url']);
    expect(SendApplicantNotification::message($legacy))->not->toContain('/panduan/');
})->with([
    ['Pendaftaran', 'penerbitan'],
    ['Reset Passphrase', 'reset-passphrase'],
    ['Pembaruan', 'pembaruan'],
]);

it('shows a sample guide in the admin preset preview and sends it in an approved test message', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $preset = WaMessageTemplate::where('event_type', 'reset')->firstOrFail();
    $this->actingAs($admin)->get(route('admin.templates.index'))->assertOk()->assertSee('https://tte-ticket.my.id/panduan/reset-passphrase');
    config(['applicant_notifications.whatsapp_enabled' => true, 'applicant_notifications.fonnte_token' => 'test-token']);
    Http::preventStrayRequests();
    Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => [123]], 200)]);
    $this->post(route('admin.templates.test', $preset), ['to' => '6281234567890', 'confirm_test' => '1'])->assertRedirect();
    Http::assertSent(fn ($request) => str_contains($request['message'], 'PESAN UJI') &&
        str_contains($request['message'], 'https://tte-ticket.my.id/panduan/reset-passphrase'));
});
