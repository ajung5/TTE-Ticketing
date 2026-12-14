<?php

namespace App\Services;

use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\TicketResetResend;
use App\Models\WaNotification;
use Illuminate\Support\Facades\DB;

/** TTE_AMS_FONNTE_V1. Call mutating methods while holding the ticket row lock. */
class AmsWhatsAppNotifier {
    public const FACT_EVENTS = [
        'activation_required',
        'unverified',
        'certificate_not_issued',
        'certificate_revoked',
        'service_mismatch',
        'issuance_required',
        'unregistered',
    ];

    // TTE_AMS_AUTO_TRIGGER_V2: these messages claim a service action was performed.
    public const ACTION_EVENTS = ['reset', 'renewal', 'registration'];

    public function shouldQueueAfterInspection(?string $event, bool $actionConfirmed): bool {
        return in_array($event, self::FACT_EVENTS, true) ||
            ($actionConfirmed && in_array($event, self::ACTION_EVENTS, true));
    }

    public function enabled(): bool {
        return (bool) config('applicant_notifications.ams_whatsapp_enabled') &&
            app(ApplicantNotifier::class)->enabled('whatsapp');
    }

    public function serviceKey(Ticket $ticket): string {
        return 'ams:' . (int) $ticket->ams_notification_revision;
    }

    public function resendKey(TicketResetResend $attempt): string {
        return 'resend:' . $attempt->id;
    }

    public function find(Ticket $ticket, string $key): ?ApplicantNotification {
        return $ticket
            ->applicantNotifications()
            ->where('channel', 'whatsapp')
            ->where('event_type', $key)
            ->first();
    }

    public function advance(Ticket $ticket): void {
        $this->retireService($ticket);
        $ticket
            ->forceFill([
                'ams_notification_revision' => (int) $ticket->ams_notification_revision + 1,
                'ams_action_confirmed_at' => null,
                'ams_action_confirmed_by' => null,
                'ams_action_confirmed_revision' => null,
                'auto_close_blocked_reason' => null,
            ])
            ->save();
    }

    public function retireService(Ticket $ticket): void {
        $ticket
            ->applicantNotifications()
            ->where('channel', 'whatsapp')
            ->where('event_type', 'like', 'ams:%')
            ->whereIn('status', ['queued', 'failed', 'disabled'])
            ->update(['status' => 'superseded', 'error_code' => 'ams_revision_changed']);
    }

    public function manualEvidence(Ticket $ticket, string $event): bool {
        return WaNotification::where('ticket_id', $ticket->id)
            ->where('event_type', $event)
            ->where(fn($q) => $q->whereNotNull('opened_at')->orWhereNotNull('confirmed_at'))
            ->exists();
    }

    public function queueService(
        Ticket $ticket,
        string $event,
        string $message,
    ): ?ApplicantNotification {
        if ($this->manualEvidence($ticket, $event)) {
            return null;
        }
        return $this->queue($ticket, $this->serviceKey($ticket), $event, $message);
    }

    public function queueFinal(Ticket $ticket, bool $keepDisabled = false): ?ApplicantNotification {
        if (
            (!$this->enabled() && !$keepDisabled) ||
            $ticket->source === 'simulated' ||
            $this->manualEvidence($ticket, 'completed')
        ) {
            return null;
        }
        return $this->queue(
            $ticket,
            'completed',
            'completed',
            app(WhatsAppMessage::class)->forCompletedTicket($ticket->load('claimant')),
            $keepDisabled,
        );
    }

    public function queueResend(
        Ticket $ticket,
        TicketResetResend $attempt,
        string $event,
    ): ?ApplicantNotification {
        if ($attempt->wa_opened_at || $attempt->wa_confirmed_at) {
            return null;
        }
        return $this->queue(
            $ticket,
            $this->resendKey($attempt),
            $event,
            (string) $attempt->message,
        );
    }

    private function queue(
        Ticket $ticket,
        string $key,
        string $event,
        string $message,
        bool $keepDisabled = false,
    ): ?ApplicantNotification {
        $enabled = $this->enabled();
        if ((!$enabled && !$keepDisabled) || $ticket->source === 'simulated') {
            return null;
        }
        $notice = ApplicantNotification::firstOrCreate(
            [
                'ticket_id' => $ticket->id,
                'event_type' => $key,
                'channel' => 'whatsapp',
            ],
            [
                'recipient' => (string) $ticket->no_wa,
                'payload' => ['event' => $event, 'message' => $message],
                'status' => $enabled ? 'queued' : 'disabled',
            ],
        );
        if ($notice->status === 'queued') {
            $id = $notice->id;
            DB::afterCommit(fn() => app(ApplicantNotifier::class)->dispatch($id));
        }
        return $notice;
    }

    public function isCurrent(ApplicantNotification $notice, Ticket $ticket): bool {
        if ($ticket->source === 'simulated') {
            return false;
        }
        $key = $notice->event_type;
        if (str_starts_with($key, 'ams:')) {
            return $ticket->status === 'In Progress' && $key === $this->serviceKey($ticket);
        }
        if ($key === 'completed') {
            return $ticket->status === 'Done';
        }
        if (str_starts_with($key, 'resend:')) {
            return in_array($ticket->status, ['In Progress', 'Done'], true) &&
                $ticket->resetResends()->whereKey(substr($key, 7))->exists();
        }
        return $key === 'ticket_received';
    }

    /** Manual fallback must not race with an active or ambiguous API send. */
    public function prepareManual(Ticket $ticket, string $key): void {
        $notice = $this->find($ticket, $key);
        if (!$notice || $notice->status === 'manual') {
            return;
        }
        abort_unless(
            in_array($notice->status, ['failed', 'disabled'], true),
            409,
            'Notifikasi API masih aktif atau sudah diterima. Periksa status penyedia sebelum mengirim manual.',
        );
        $updated = ApplicantNotification::whereKey($notice->id)
            ->whereIn('status', ['failed', 'disabled'])
            ->update([
                'status' => 'manual',
                'error_code' => 'manual_fallback_selected',
            ]);
        abort_unless($updated, 409, 'Status pengiriman berubah. Muat ulang halaman.');
    }

    public function accepted(Ticket $ticket, string $key): ?ApplicantNotification {
        $notice = $this->find($ticket, $key);
        return $notice?->status === 'provider_accepted' ? $notice : null;
    }

    public function checkConfirmation(?ApplicantNotification $accepted, mixed $submittedId): void {
        // A stale browser must not acknowledge a newer notification, or fall through to a manual confirmation.
        if ($accepted || $submittedId !== null) {
            abort_unless(
                $accepted &&
                    is_scalar($submittedId) &&
                    (string) $submittedId === (string) $accepted->id,
                409,
                'Notifikasi berubah. Muat ulang halaman dan periksa status terbaru.',
            );
        }
    }

    /** Explicit verifier acknowledgement, not delivery evidence and not a fake WA-open timestamp. */
    public function evidence(
        Ticket $ticket,
        string $event,
        ApplicantNotification $notice,
        int $verifier,
    ): WaNotification {
        return WaNotification::firstOrCreate(
            [
                'ticket_id' => $ticket->id,
                'event_type' => $event,
            ],
            ['verifier_id' => $verifier, 'message' => (string) $notice->payload['message']],
        );
    }
}
