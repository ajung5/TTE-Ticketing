<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\WaNotification;
use Illuminate\Support\Facades\DB;

/** The caller holds the ticket lock. Automatic close is deadline-based, not AMS-based. */
class TicketCompletionService {
    use TicketAmsDecision;

    /** Scope only: the scheduler enforces the deadline and enabled policy. */
    public function eligibility(Ticket $ticket): ?string {
        if ($ticket->status !== 'In Progress' || $ticket->source === 'simulated') {
            return 'not_eligible_ticket';
        }
        return $ticket->auto_close_at ? null : 'not_enrolled';
    }

    /** AMS evidence determines the reported outcome, never whether a ticket can auto-close. */
    private function hasConfirmedOutcome(Ticket $ticket, ?string $event): bool {
        if (!$ticket->wa_checked_at ||
            !in_array($event, ['reset', 'renewal', 'registration', 'ready_for_completion'], true)) {
            return false;
        }
        $administrative = $event === 'registration' && $ticket->layanan === 'Pendaftaran';
        if (!$administrative && ($ticket->activation_status !== 'activated' ||
            $ticket->wa_verification_status !== 'verified' ||
            $ticket->certificate_issuance_status !== 'issued' ||
            $ticket->certificate_validity_status !== 'active')) {
            return false;
        }
        // The decision already verifies both the current active certificate and the
        // documented prior state; a WA delivery is not required to establish issuance.
        if ($event === 'ready_for_completion') {
            return true;
        }
        $action = $ticket->claimed_by && $ticket->ams_action_confirmed_at &&
            (int) $ticket->ams_action_confirmed_revision === (int) $ticket->ams_notification_revision &&
            (int) $ticket->ams_action_confirmed_by === (int) $ticket->claimed_by;
        $manual = $ticket->claimed_by && WaNotification::where('ticket_id', $ticket->id)
            ->where('event_type', $event)->where('verifier_id', $ticket->claimed_by)
            ->whereNotNull('confirmed_at')->exists();

        return (bool) ($action || $manual);
    }

    public function reasonLabel(?string $reason): string {
        return match ($reason) {
            null => 'Akan ditutup saat deadline tercapai',
            'not_enrolled' => 'Tidak terdaftar auto-close',
            'not_eligible_ticket' => 'Tiket tidak memenuhi lingkup otomatisasi',
            'deadline_pending' => 'Deadline belum tercapai',
            default => 'Tiket di luar lingkup otomatisasi',
        };
    }

    /** Mutation is shared by the existing manual paths and scheduler. */
    public function finish(Ticket $ticket, ?string $event, ?int $actor, bool $automatic = false, bool $confirmed = true, bool $confirmedOutcome = true): void {
        if ($ticket->status !== 'In Progress') throw new \LogicException('Ticket is not in progress.');
        $administrative = $confirmedOutcome && $event === 'registration' && $ticket->layanan === 'Pendaftaran';
        $ticket->forceFill([
            'status' => 'Done', 'completed_at' => now(), 'resolution_note' => null,
            'actual_process' => $administrative ? 'registration_followup' : $this->actualProcess($ticket, $event),
            'service_outcome' => !$confirmedOutcome ? Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED :
                ($administrative ? 'registration_processed' : $this->actualOutcome($ticket, $event)),
            'awaiting_applicant_action' => false, 'closed_by_type' => $automatic ? 'automatic' : 'manual',
            'auto_closed_at' => $automatic ? now() : null, 'auto_close_blocked_reason' => null,
        ])->save();
        TicketActivity::create([
            'ticket_id' => $ticket->id, 'actor_id' => $actor, 'action' => 'completed',
            'note' => ($automatic ? 'Sistem: auto-close; ' : '') . 'Hasil aktual: ' . $ticket->service_outcome_label .
                '; Proses: ' . $ticket->actual_process_label .
                ($administrative ? '; penutupan administratif, bukan bukti penerbitan SE' : '') .
                (!$confirmedOutcome ? '; deadline terlampaui, hasil pelayanan belum terkonfirmasi' : '') .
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
        $ams->queueFinal($ticket, $automatic);
    }

    public function automatic(Ticket $ticket): ?string {
        $reason = $this->eligibility($ticket);
        if ($reason) return $reason;
        if ($ticket->auto_close_at->isFuture()) return 'deadline_pending';
        $event = $this->serviceEvent($ticket);
        $this->finish($ticket, $event, null, true, true, $this->hasConfirmedOutcome($ticket, $event));
        return null;
    }
}
