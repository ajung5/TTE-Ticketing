<?php

use App\Jobs\SendApplicantNotification;
use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Services\ApplicantNotifier;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(DatabaseMigrations::class);

it('dispatches each committed receipt once and sends nothing before commit', function () {
    Queue::fake();
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.email_enabled' => true,
    ]);
    DB::beginTransaction();
    $ticket = Ticket::create([
        'nama_user' => 'Pemohon',
        'email' => 'uji@example.test',
        'no_wa' => '6281234567890',
        'layanan' => 'Pendaftaran',
        'status' => 'Open',
        'source' => 'direct',
        'ticket_number' => 'TTE-20261204-000001',
    ]);
    app(ApplicantNotifier::class)->record($ticket);
    Queue::assertNothingPushed();
    DB::commit();
    Queue::assertPushed(SendApplicantNotification::class, 2);
    app(ApplicantNotifier::class)->record($ticket);
    Queue::assertPushed(SendApplicantNotification::class, 2);
    expect(ApplicantNotification::count())->toBe(2);
});

it('keeps ticket and outbox committed when the queue backend is unavailable', function () {
    config([
        'applicant_notifications.whatsapp_enabled' => true,
        'applicant_notifications.email_enabled' => false,
    ]);
    Queue::shouldReceive('connection')->andThrow(new RuntimeException('Queue offline'));
    $ticket = DB::transaction(function () {
        $ticket = Ticket::create([
            'nama_user' => 'Pemohon',
            'email' => 'uji@example.test',
            'no_wa' => '6281234567890',
            'layanan' => 'Pendaftaran',
            'status' => 'Open',
            'source' => 'direct',
            'ticket_number' => 'TTE-20261204-000001',
        ]);
        app(ApplicantNotifier::class)->record($ticket);
        return $ticket;
    });
    expect($ticket->exists)->toBeTrue()->and(Ticket::count())->toBe(1);
    expect(ApplicantNotification::where('channel', 'whatsapp')->first()->status)->toBe('queued');
});
