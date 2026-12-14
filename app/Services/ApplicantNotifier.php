<?php

namespace App\Services;

use App\Jobs\SendApplicantNotification;
use App\Models\ApplicantNotification;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApplicantNotifier {
    public function enabled(string $channel): bool {
        return (bool) config(
            'applicant_notifications.' .
                ($channel === 'whatsapp' ? 'whatsapp' : 'email') .
                '_enabled',
        );
    }

    /** Must run inside the ticket transaction with trusted directory contact values. */
    public function record(Ticket $ticket): void {
        if ($ticket->source === 'simulated') {
            return;
        }
        foreach (
            ['whatsapp' => $ticket->no_wa, 'email' => $ticket->email]
            as $channel => $recipient
        ) {
            $notice = ApplicantNotification::firstOrCreate(
                [
                    'ticket_id' => $ticket->id,
                    'event_type' => 'ticket_received',
                    'channel' => $channel,
                ],
                [
                    'recipient' => $recipient,
                    'payload' => [
                        'ticket_number' => $ticket->ticket_number,
                        'service' => $ticket->service_label,
                        'tracking_url' =>
                            rtrim((string) config('app.url'), '/') .
                            '/tracking?ticket=' .
                            rawurlencode($ticket->ticket_number),
                    ] + ($channel === 'whatsapp' ? [
                        'guide_url' => ServiceGuide::urlForService($ticket->layanan),
                    ] : []),
                    'status' => $this->enabled($channel) ? 'queued' : 'disabled',
                ],
            );
            $id = $notice->id;
            DB::afterCommit(fn() => $this->dispatch($id));
        }
    }

    public function dispatch(int $id): void {
        $reserved = ApplicantNotification::whereKey($id)
            ->where('status', 'queued')
            ->where(
                fn($q) => $q
                    ->whereNull('last_dispatched_at')
                    ->orWhere('last_dispatched_at', '<', now()->subMinutes(5)),
            )
            ->update(['last_dispatched_at' => now()]);
        if (!$reserved) {
            return;
        }
        try {
            SendApplicantNotification::dispatch($id)->onQueue(
                config('applicant_notifications.queue'),
            );
        } catch (Throwable) {
            Log::warning('Applicant notification queue unavailable', ['notification_id' => $id]);
        }
    }
}
