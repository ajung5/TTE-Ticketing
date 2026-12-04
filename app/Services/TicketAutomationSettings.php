<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class TicketAutomationSettings {
    public function current(bool $lock = false): object {
        $query = DB::table('ticket_automation_settings')->where('id', 1);
        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    /** Enrollment is explicit at claim/reassignment; never backfill active tickets. */
    public function enrollment(Ticket $ticket): array {
        $settings = $this->current();
        return [
            'auto_close_at' => $settings->enabled && $ticket->source !== 'simulated'
                ? now()->addHours((int) $settings->hours) : null,
            'auto_close_warning_hours' => $settings->enabled && $ticket->source !== 'simulated'
                ? (int) $settings->warning_hours : null,
            'auto_close_blocked_reason' => null,
        ];
    }

    public function confirmAction(Ticket $ticket, int $actor): void {
        $ticket->forceFill([
            'ams_action_confirmed_at' => now(),
            'ams_action_confirmed_by' => $actor,
            'ams_action_confirmed_revision' => (int) $ticket->ams_notification_revision,
        ])->save();
    }
}
