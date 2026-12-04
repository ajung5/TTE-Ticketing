<?php

use App\Jobs\SendApplicantNotification;
use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApplicantNotifier;
use App\Services\FonnteClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    Http::preventStrayRequests();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.ams_whatsapp_enabled' => true,
        'applicant_notifications.fonnte_token' => 'unit-test-token',
        'app.url' => 'https://tte-ticket.my.id',
    ]);
});

function amsFonnteTicket(
    User $user,
    string $service = 'Reset Passphrase',
    string $source = 'direct',
): Ticket {
    return Ticket::create([
        'nama_user' => 'Pemohon Uji',
        'no_wa' => '6281212345678',
        'email' => 'pegawai@example.test',
        'layanan' => $service,
        'status' => 'In Progress',
        'source' => $source,
        'claimed_by' => $user->id,
    ]);
}

function amsFonnteRun(ApplicantNotification $notice): void {
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
}

it('queues factual AMS results only once and retires obsolete queued revisions', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner);
    $url = route('tickets.verify-whatsapp', $ticket);
    $this->actingAs($owner)
        ->post($url, ['activation_status' => 'not_activated'])
        ->assertSessionHasNoErrors();
    $this->post($url, ['activation_status' => 'not_activated'])->assertSessionHasNoErrors();
    $old = $ticket->applicantNotifications()->sole();
    expect($old->payload['event'])->toBe('activation_required');
    $this->post($url, [
        'activation_status' => 'activated',
        'wa_verification_status' => 'unverified',
        'certificate_issuance_status' => 'issued',
        'certificate_validity_status' => 'active',
    ])->assertSessionHasNoErrors();
    expect($old->fresh()->status)->toBe('superseded');
    amsFonnteRun($old);
    Http::assertNothingSent();
    expect($ticket->applicantNotifications()->count())->toBe(2);
});

it(
    'sends snapshot from existing template once and separates API acceptance from confirmation',
    function () {
        $owner = User::factory()->create(['role' => 'verifier']);
        $ticket = amsFonnteTicket($owner);
        $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'not_activated',
        ]);
        $notice = $ticket->applicantNotifications()->sole();
        $this->post(route('tickets.whatsapp.service', $ticket))->assertStatus(409);
        $this->post(route('tickets.whatsapp.service.confirm', $ticket))->assertStatus(409);
        Http::fake([
            'api.fonnte.com/*' => Http::response(
                ['status' => true, 'process' => 'pending', 'id' => [123]],
                200,
            ),
        ]);
        amsFonnteRun($notice);
        amsFonnteRun($notice);
        Http::assertSentCount(1);
        Http::assertSent(fn($r) => $r['message'] === $notice->payload['message']);
        expect($notice->fresh()->status)->toBe('provider_accepted');
        expect($ticket->whatsappNotifications()->count())->toBe(0);
        $this->post(route('tickets.whatsapp.service.confirm', $ticket))->assertStatus(409);
        $this->post(route('tickets.whatsapp.service.confirm', $ticket), [
            'api_notification_id' => $notice->id,
        ])->assertRedirect();
        expect($ticket->whatsappNotifications()->sole()->confirmed_at)->not->toBeNull();
        expect($ticket->fresh()->status)->toBe('In Progress');
    },
);

it(
    'requires explicit processing action for registration and queues final survey only after acknowledgement',
    function () {
        $owner = User::factory()->create(['role' => 'verifier']);
        $ticket = amsFonnteTicket($owner, 'Pendaftaran');
        $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'not_activated',
        ]);
        expect($ticket->applicantNotifications()->count())->toBe(0);
        $params = [
            'kind' => 'service',
            'event' => 'registration',
            'revision' => (int) $ticket->fresh()->ams_notification_revision,
        ];
        $url = route('tickets.whatsapp.fonnte', $ticket);
        $this->post($url, $params)->assertRedirect();
        $this->post($url, $params)->assertRedirect();
        $notice = $ticket->applicantNotifications()->sole();
        expect($ticket->fresh()->status)->toBe('In Progress');
        Http::fake([
            'api.fonnte.com/*' => Http::response(
                ['status' => true, 'process' => 'pending', 'id' => [123]],
                200,
            ),
        ]);
        amsFonnteRun($notice);
        $this->post(route('tickets.whatsapp.service.confirm', $ticket), [
            'api_notification_id' => $notice->id,
        ])->assertRedirect();
        expect($ticket->fresh()->status)->toBe('Done');
        $final = $ticket->applicantNotifications()->where('event_type', 'completed')->sole();
        expect($final->payload['message'])->toContain('/survei/');
    },
);

it('blocks unauthorized and simulated API notification actions', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $other = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner, 'Reset Passphrase', 'simulated');
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'not_activated',
    ]);
    expect($ticket->applicantNotifications()->count())->toBe(0);
    $params = ['kind' => 'service', 'event' => 'activation_required', 'revision' => 1];
    $this->actingAs($other)
        ->post(route('tickets.whatsapp.fonnte', $ticket), $params)
        ->assertForbidden();
    $this->actingAs($owner)
        ->post(route('tickets.whatsapp.fonnte', $ticket), $params)
        ->assertForbidden();
    Http::assertNothingSent();
});

it('does not allow automatic retry after manual fallback is selected', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'not_activated',
    ]);
    $notice = $ticket->applicantNotifications()->sole();
    $notice->update(['status' => 'failed']);
    $this->post(route('tickets.whatsapp.service', $ticket))->assertRedirect();
    expect($notice->fresh()->status)->toBe('manual');
    $this->post(route('tickets.applicant-notifications.retry', [$ticket, $notice]))->assertStatus(
        409,
    );
    Http::assertNothingSent();
});

it('uses manual workflow when AMS feature is disabled', function () {
    config(['applicant_notifications.ams_whatsapp_enabled' => false]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner);
    $this->actingAs($owner)->post(route('tickets.verify-whatsapp', $ticket), [
        'activation_status' => 'not_activated',
    ]);
    expect($ticket->applicantNotifications()->count())->toBe(0);
    $this->post(route('tickets.whatsapp.service', $ticket))->assertRedirect();
    $this->post(route('tickets.whatsapp.service.confirm', $ticket))->assertRedirect();
    Http::assertNothingSent();
});

it('queues one notification for an explicitly recorded AMS link resend', function () {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner);
    $reason = array_key_first(\App\Models\TicketResetResend::REASONS);
    $this->actingAs($owner)
        ->post(route('tickets.ams-links.store', $ticket), [
            'link_type' => 'reset_link',
            'reason' => $reason,
            'ams_confirmed' => 'yes',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
    $attempt = $ticket->resetResends()->sole();
    $notice = $ticket->applicantNotifications()->sole();
    expect($notice->event_type)
        ->toBe('resend:' . $attempt->id)
        ->and($notice->payload['message'])
        ->toBe($attempt->message);
    $this->post(route('tickets.ams-links.whatsapp', [$ticket, $attempt]))->assertStatus(409);
    Http::fake([
        'api.fonnte.com/*' => Http::response(
            ['status' => true, 'process' => 'pending', 'id' => [456]],
            200,
        ),
    ]);
    amsFonnteRun($notice);
    $this->post(route('tickets.ams-links.confirm', [$ticket, $attempt]), [
        'api_notification_id' => $notice->id,
    ])->assertRedirect();
    expect($attempt->fresh()->wa_confirmed_at)->not->toBeNull();
});

// TTE_AMS_AUTO_TRIGGER_V2
it('queues explicitly confirmed service actions on AMS save without duplicate sends', function (
    string $service,
    array $inspection,
    string $event,
) {
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner, $service);
    $url = route('tickets.verify-whatsapp', $ticket);
    $this->actingAs($owner)->post($url, $inspection)->assertSessionHasNoErrors();
    expect($ticket->applicantNotifications()->count())->toBe(0);
    $this->post($url, $inspection + ['ams_action_confirmed' => '0'])->assertSessionHasErrors(
        'ams_action_confirmed',
    );
    expect($ticket->applicantNotifications()->count())->toBe(0);
    $this->post($url, $inspection + ['ams_action_confirmed' => '1'])->assertSessionHasNoErrors();
    $this->post($url, $inspection + ['ams_action_confirmed' => '1'])->assertSessionHasNoErrors();
    $notice = $ticket->applicantNotifications()->sole();
    expect($notice->payload['event'])
        ->toBe($event)
        ->and($notice->status)
        ->toBe('queued')
        ->and($ticket->fresh()->status)
        ->toBe('In Progress');
    $this->post(route('tickets.complete', $ticket))->assertStatus(409);
    Http::fake([
        'api.fonnte.com/*' => Http::response(
            ['status' => true, 'process' => 'pending', 'id' => [789]],
            200,
        ),
    ]);
    amsFonnteRun($notice);
    amsFonnteRun($notice);
    Http::assertSentCount(1);
    Http::assertSent(fn($request) => $request['message'] === $notice->payload['message']);
    expect($notice->fresh()->status)->toBe('provider_accepted');
    $this->post($url, $inspection + ['ams_action_confirmed' => '1'])->assertSessionHasNoErrors();
    expect($ticket->applicantNotifications()->count())->toBe(1);
})->with([
    'reset' => [
        'Reset Passphrase',
        [
            'activation_status' => 'activated',
            'wa_verification_status' => 'verified',
            'certificate_issuance_status' => 'issued',
            'certificate_validity_status' => 'active',
        ],
        'reset',
    ],
    'renewal active' => [
        'Pembaruan',
        [
            'activation_status' => 'activated',
            'wa_verification_status' => 'verified',
            'certificate_issuance_status' => 'issued',
            'certificate_validity_status' => 'active',
        ],
        'renewal',
    ],
    'renewal expired' => [
        'Pembaruan',
        [
            'activation_status' => 'activated',
            'wa_verification_status' => 'verified',
            'certificate_issuance_status' => 'issued',
            'certificate_validity_status' => 'expired',
        ],
        'renewal',
    ],
    'registration' => ['Pendaftaran', ['activation_status' => 'not_activated'], 'registration'],
]);

it(
    'does not skip intermediate action notification when closing a real reset ticket with Fonnte enabled',
    function () {
        $owner = User::factory()->create(['role' => 'verifier']);
        $ticket = amsFonnteTicket($owner);
        $inspection = [
            'activation_status' => 'activated',
            'wa_verification_status' => 'verified',
            'certificate_issuance_status' => 'issued',
            'certificate_validity_status' => 'active',
        ];
        $this->actingAs($owner)
            ->post(route('tickets.verify-whatsapp', $ticket), $inspection)
            ->assertSessionHasNoErrors();
        $this->post(route('tickets.complete', $ticket))->assertStatus(409);
        expect($ticket->fresh()->status)->toBe('In Progress');
        $this->post(
            route('tickets.verify-whatsapp', $ticket),
            $inspection + ['ams_action_confirmed' => '1'],
        )->assertSessionHasNoErrors();
        $notice = $ticket->applicantNotifications()->sole();
        Http::fake([
            'api.fonnte.com/*' => Http::response(
                ['status' => true, 'process' => 'pending', 'id' => [789]],
                200,
            ),
        ]);
        amsFonnteRun($notice);
        $this->post(route('tickets.complete', $ticket))->assertRedirect();
        expect($ticket->fresh()->status)->toBe('Done');
        expect($ticket->applicantNotifications()->where('event_type', 'completed')->count())->toBe(
            1,
        );
    },
);

it('never queues a confirmed action for simulated tickets or disabled AMS', function (
    string $source,
    bool $enabled,
) {
    config(['applicant_notifications.ams_whatsapp_enabled' => $enabled]);
    $owner = User::factory()->create(['role' => 'verifier']);
    $ticket = amsFonnteTicket($owner, 'Reset Passphrase', $source);
    $this->actingAs($owner)
        ->post(route('tickets.verify-whatsapp', $ticket), [
            'activation_status' => 'activated',
            'wa_verification_status' => 'verified',
            'certificate_issuance_status' => 'issued',
            'certificate_validity_status' => 'active',
            'ams_action_confirmed' => '1',
        ])
        ->assertSessionHasNoErrors();
    expect($ticket->applicantNotifications()->count())->toBe(0);
    Http::assertNothingSent();
})->with([['simulated', true], ['direct', false]]);
