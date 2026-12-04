<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\WaNotification;
use Illuminate\Support\Facades\DB;

/** The caller holds the ticket lock. The same AMS decision rules are used by manual and automatic close. */
class TicketCompletionService {
    use TicketAmsDecision;

    public function eligibility(Ticket $ticket): ?string {
        if ($ticket->status !== 'In Progress' || !$ticket->claimed_by || $ticket->source === 'simulated') {
            return 'not_eligible_ticket';
        }
        if (!$ticket->auto_close_at) return 'not_enrolled';
        if (!app(AmsWhatsAppNotifier::class)->enabled()) return 'fonnte_disabled';
        if (!$ticket->wa_checked_at) return 'ams_unchecked';
        $event = $this->serviceEvent($ticket);
        if (!in_array($event, ['reset', 'renewal', 'registration', 'ready_for_completion'], true)) {
            return 'ams_requires_followup';
        }
        $administrative = $event === 'registration' && $ticket->layanan === 'Pendaftaran';
        if (!$administrative && ($ticket->activation_status !== 'activated' ||
            $ticket->wa_verification_status !== 'verified' ||
            $ticket->certificate_issuance_status !== 'issued' ||
            $ticket->certificate_validity_status !== 'active')) return 'ams_requires_followup';

        $ams = app(AmsWhatsAppNotifier::class);
        $current = $ams->find($ticket, $ams->serviceKey($ticket));
        if ($current && in_array($current->status, ['queued', 'sending', 'unknown'], true)) {
            return 'notification_' . $current->status;
        }
        // Resend in flight or ambiguous must not be ignored by the automatic closer.
        if ($ticket->applicantNotifications()->where('event_type', 'like', 'resend:%')
            ->whereIn('status', ['queued', 'sending', 'unknown'])->exists()) return 'resend_unresolved';
        if ($event === 'ready_for_completion') {
            // A fresh active/verified AMS result plus a historical follow-up notice is required.
            $evidence = $ticket->applicantNotifications()->where('event_type', 'like', 'ams:%')
                ->where('status', 'provider_accepted')->get()->contains(fn($n) => in_array(
                    $n->payload['event'] ?? null,
                    ['activation_required', 'certificate_not_issued', 'certificate_revoked', 'renewal'], true));
            $manual = WaNotification::where('ticket_id', $ticket->id)
                ->whereIn('event_type', ['activation_required', 'certificate_not_issued', 'certificate_revoked', 'renewal'])
                ->whereNotNull('confirmed_at')->exists();
            if (!$evidence && !$manual) return 'followup_notice_missing';
            return null;
        }
        // A confirmed current revision (or real manual send acknowledgement) proves action,
        // not delivery. Never infer Reset/Pembaruan from an already active certificate alone.
        $manual = WaNotification::where('ticket_id', $ticket->id)->where('event_type', $event)
            ->where('verifier_id', $ticket->claimed_by)->whereNotNull('confirmed_at')->exists();
        $action = $ticket->ams_action_confirmed_at &&
            (int) $ticket->ams_action_confirmed_revision === (int) $ticket->ams_notification_revision &&
            (int) $ticket->ams_action_confirmed_by === (int) $ticket->claimed_by;
        if (!$action && !$manual) return 'action_unconfirmed';
        if ($current && $current->status === 'provider_accepted' && ($current->payload['event'] ?? null) === $event) return null;
        if ($manual && (!$current || $current->status === 'manual')) return null;
        return $current ? 'notification_' . $current->status : 'notification_missing';
    }

    public function reasonLabel(?string $reason): string {
        return match ($reason) {
            null => 'Memenuhi syarat',
            'not_enrolled' => 'Tidak terdaftar auto-close',
            'not_eligible_ticket' => 'Tiket tidak memenuhi lingkup otomatisasi',
            'fonnte_disabled' => 'Kanal Fonnte AMS nonaktif',
            'ams_unchecked' => 'Belum diperiksa AMS',
            'ams_requires_followup' => 'Hasil AMS masih memerlukan tindak lanjut',
            'action_unconfirmed' => 'Tindakan AMS belum dikonfirmasi untuk revisi/petugas saat ini',
            'followup_notice_missing' => 'Bukti notifikasi tindak lanjut belum tersedia',
            'notification_missing' => 'Notifikasi layanan belum dibuat',
            'resend_unresolved' => 'Pengiriman ulang masih berlangsung atau tidak pasti',
            'notification_queued', 'notification_sending' => 'Notifikasi masih diproses',
            'notification_unknown' => 'Status pengiriman tidak pasti; periksa provider',
            'notification_failed', 'notification_disabled' => 'Notifikasi gagal atau nonaktif',
            default => 'Perlu pemeriksaan status notifikasi',
        };
    }

    /** Mutation is shared by the existing manual paths and scheduler. */
    public function finish(Ticket $ticket, string $event, ?int $actor, bool $automatic = false, bool $confirmed = true): void {
        if ($ticket->status !== 'In Progress') throw new \LogicException('Ticket is not in progress.');
        $administrative = $event === 'registration' && $ticket->layanan === 'Pendaftaran';
        $ticket->forceFill([
            'status' => 'Done', 'completed_at' => now(), 'resolution_note' => null,
            'actual_process' => $administrative ? 'registration_followup' : $this->actualProcess($ticket, $event),
            'service_outcome' => $administrative ? 'registration_processed' : $this->actualOutcome($ticket, $event),
            'awaiting_applicant_action' => false, 'closed_by_type' => $automatic ? 'automatic' : 'manual',
            'auto_closed_at' => $automatic ? now() : null, 'auto_close_blocked_reason' => null,
        ])->save();
        TicketActivity::create([
            'ticket_id' => $ticket->id, 'actor_id' => $actor, 'action' => 'completed',
            'note' => ($automatic ? 'Sistem: auto-close; ' : '') . 'Hasil aktual: ' . $ticket->service_outcome_label .
                '; Proses: ' . $ticket->actual_process_label .
                ($administrative ? '; penutupan administratif, bukan bukti penerbitan SE' : '') .
                ($confirmed ? '' : '; konfirmasi notifikasi layanan belum tercatat'),
        ]);
        if ($automatic) {
            DB::table('audit_logs')->insert([
                'actor_id' => null, 'action' => 'ticket_auto_closed', 'target_type' => 'ticket',
                'target_id' => $ticket->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $ams = app(AmsWhatsAppNotifier::class);
        $ams->retireService($ticket);
        $ams->queueFinal($ticket);
    }

    public function automatic(Ticket $ticket): ?string {
        $reason = $this->eligibility($ticket);
        if ($reason) return $reason;
        $event = $this->serviceEvent($ticket);
        $this->finish($ticket, $event, null, true);
        return null;
    }
}
