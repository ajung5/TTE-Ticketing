<?php

use App\Jobs\SendApplicantNotification;
use App\Mail\ApplicantTicketReceived;
use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApplicantNotifier;
use App\Services\FonnteClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);
function noticeTicket(): Ticket {
    return Ticket::create([
        'nama_user' => 'Pemohon',
        'no_wa' => '6281234567890',
        'email' => 'pegawai@subang.go.id',
        'layanan' => 'Pendaftaran',
        'status' => 'Open',
        'source' => 'direct',
        'ticket_number' => 'TTE-20261204-000001',
    ]);
}
function noticeRecord(string $channel = 'whatsapp'): ApplicantNotification {
    $ticket = noticeTicket();
    DB::transaction(fn() => app(ApplicantNotifier::class)->record($ticket));

    return $ticket->applicantNotifications()->where('channel', $channel)->first();
}
beforeEach(function () {
    Queue::fake();
    Mail::fake();
    Http::preventStrayRequests();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.email_enabled' => true,
        'applicant_notifications.fonnte_token' => 'unit-test-token',
        'app.url' => 'https://tte-ticket.my.id',
        'mail.mailers.smtp.transport' => 'smtp',
    ]);
});
it(
    'records exactly one receipt per channel with encrypted recipient and safe tracking URL',
    function () {
        $notice = noticeRecord();
        $ticket = $notice->ticket;
        DB::transaction(fn() => app(ApplicantNotifier::class)->record($ticket));
        expect(ApplicantNotification::count())
            ->toBe(2)
            ->and(DB::table('applicant_notifications')->first()->recipient)
            ->not->toContain('6281234567890');
        expect($notice->payload['tracking_url'])->toBe(
            'https://tte-ticket.my.id/tracking?ticket=TTE-20261204-000001',
        );
        expect($notice->toArray())->not->toHaveKey('recipient');
    },
);
it('rolls back outbox together with ticket transaction', function () {
    try {
        DB::transaction(function () {
            app(ApplicantNotifier::class)->record(noticeTicket());
            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }
    expect(Ticket::count())->toBe(0)->and(ApplicantNotification::count())->toBe(0);
    Queue::assertNothingPushed();
});
it(
    'sends Fonnte once using server credentials and distinguishes acceptance from delivery',
    function () {
        Http::fake([
            'api.fonnte.com/*' => Http::response(
                [
                    'status' => true,
                    'process' => 'pending',
                    'id' => [123456789],
                    'requestid' => 987654321,
                ],
                200,
            ),
        ]);
        $notice = noticeRecord();
        $job = new SendApplicantNotification($notice->id);
        $job->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
        $job->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
        Http::assertSentCount(1);
        Http::assertSent(
            fn($request) => $request->hasHeader('Authorization', 'unit-test-token') &&
                $request['target'] === '6281234567890' &&
                str_contains($request['message'], 'TTE-20261204-000001') &&
                str_contains($request['message'], 'https://tte-ticket.my.id/tracking?ticket=') &&
                !str_contains($request['message'], 'NIK:'),
        );
        expect($notice->fresh()->status)
            ->toBe('provider_accepted')
            ->and($notice->fresh()->attempts)
            ->toBe(1)
            ->and($notice->fresh()->provider_message_id)
            ->toBe('123456789')
            ->and($notice->fresh()->provider_request_id)
            ->toBe('987654321')
            ->and($notice->fresh()->provider_process)
            ->toBe('pending')
            ->and((int) $notice->fresh()->provider_http_status)
            ->toBe(200);
    },
);
it('does not retry ambiguous transport failures or provider failures automatically', function (
    $response,
    $expected,
) {
    Http::fake(['api.fonnte.com/*' => $response]);
    $notice = noticeRecord();
    $job = new SendApplicantNotification($notice->id);
    $job->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
    $job->handle(app(ApplicantNotifier::class), app(FonnteClient::class));
    expect($notice->fresh()->status)->toBe($expected);
    Http::assertSentCount(1);
})->with([
    'rejected' => [
        fn() => Http::response(['status' => false, 'reason' => 'secret raw provider detail'], 200),
        'failed',
    ],
    'server error' => [fn() => Http::response('provider internal body', 500), 'unknown'],
    'invalid response' => [fn() => Http::response('invalid', 200), 'unknown'],
]);
it('stores only allowlisted rejection information', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(
            [
                'status' => false,
                'reason' => 'token invalid',
                'requestid' => 123456,
            ],
            200,
        ),
    ]);
    $notice = noticeRecord();
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    expect($notice->fresh()->status)
        ->toBe('failed')
        ->and($notice->fresh()->error_code)
        ->toBe('provider_token_invalid')
        ->and($notice->fresh()->provider_request_id)
        ->toBe('123456');
    Http::assertSentCount(1);
});
it('does not persist arbitrary provider metadata or rejection text', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(
            [
                'status' => false,
                'reason' => 'private provider text',
                'requestid' => 'secret text',
            ],
            200,
        ),
    ]);
    $notice = noticeRecord();
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    expect($notice->fresh()->error_code)
        ->toBe('provider_rejected')
        ->and($notice->fresh()->provider_request_id)
        ->toBeNull();
});
it('records network timeout as unknown and hides provider secrets', function () {
    Http::fake(['api.fonnte.com/*' => Http::failedConnection()]);
    $notice = noticeRecord();
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    expect($notice->fresh()->status)
        ->toBe('unknown')
        ->and($notice->fresh()->error_code)
        ->toBe('provider_result_unknown');
});
it('sends email through existing SMTP and refuses a log transport', function () {
    $notice = noticeRecord('email');
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    Mail::assertSent(
        ApplicantTicketReceived::class,
        fn($mail) => $mail->hasTo('pegawai@subang.go.id') &&
            $mail->receipt['ticket_number'] === 'TTE-20261204-000001',
    );
    expect($notice->fresh()->status)->toBe('smtp_accepted');
    $notice->refresh()->update(['status' => 'queued']);
    config(['mail.mailers.smtp.transport' => 'log']);
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    expect($notice->fresh()->status)->toBe('failed');
    Mail::assertSentCount(1);
});
it('honors channel disable switches and never dispatches simulation', function () {
    config([
        'applicant_notifications.whatsapp_enabled' => false,
        'applicant_notifications.email_enabled' => false,
    ]);
    $notice = noticeRecord();
    expect($notice->status)->toBe('disabled');
    (new SendApplicantNotification($notice->id))->handle(
        app(ApplicantNotifier::class),
        app(FonnteClient::class),
    );
    Http::assertNothingSent();
    Mail::assertNothingSent();
    $ticket = $notice->ticket;
    ApplicantNotification::query()->delete();
    $ticket->update(['source' => 'simulated']);
    app(ApplicantNotifier::class)->record($ticket);
    expect(ApplicantNotification::count())->toBe(0);
});
it('recovers undispatched queue rows and marks interrupted sends unknown', function () {
    $notice = noticeRecord();
    $notice->update(['last_dispatched_at' => now()->subMinutes(10)]);
    $email = $notice->ticket->applicantNotifications()->where('channel', 'email')->first();
    $email->update(['status' => 'sending', 'attempted_at' => now()->subMinutes(10)]);
    $this->artisan('tte:dispatch-applicant-notifications')->assertSuccessful();
    Queue::assertPushed(
        SendApplicantNotification::class,
        fn($job) => $job->notificationId === $notice->id,
    );
    expect($email->fresh()->status)->toBe('unknown');
});
it(
    'authorizes retry only for owning verifier or admin and blocks unknown accepted or foreign records',
    function () {
        $notice = noticeRecord();
        $notice->update(['status' => 'failed']);
        $owner = User::factory()->create(['role' => 'verifier']);
        $other = User::factory()->create(['role' => 'verifier']);
        $leader = User::factory()->create(['role' => 'leader']);
        $ticket = $notice->ticket;
        $ticket->update(['claimed_by' => $owner->id, 'status' => 'In Progress']);
        $url = route('tickets.applicant-notifications.retry', [$ticket, $notice]);
        $this->actingAs($other)->post($url)->assertForbidden();
        $this->actingAs($leader)->post($url)->assertForbidden();
        $this->actingAs($owner)->post($url)->assertRedirect();
        expect($notice->fresh()->status)->toBe('queued');
        foreach (['unknown', 'provider_accepted'] as $status) {
            $notice->update(['status' => $status]);
            $this->post($url)->assertStatus(409);
        }
        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'action' => 'applicant_notification_retry',
        ]);
    },
);
it('renders escaped email content with the tracking link', function () {
    $mail = new ApplicantTicketReceived([
        'ticket_number' => 'TTE-20261204-000001',
        'service' => '<script>bad</script>',
        'tracking_url' => 'https://tte-ticket.my.id/tracking?ticket=TTE-20261204-000001',
    ]);
    expect($mail->render())->toContain('&lt;script&gt;')->not->toContain('<script>bad');
});
it('requires explicit send for diagnostic command', function () {
    $this->artisan('tte:notification-test whatsapp')->assertSuccessful();
    Http::assertNothingSent();
    Mail::assertNothingSent();
});
