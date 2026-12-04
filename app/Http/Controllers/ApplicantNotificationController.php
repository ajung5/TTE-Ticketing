<?php

namespace App\Http\Controllers;

use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Services\ApplicantNotifier;
use App\Services\AmsWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicantNotificationController extends Controller {
    public function retry(
        Request $request,
        Ticket $ticket,
        ApplicantNotification $notification,
        ApplicantNotifier $notifier,
    ): RedirectResponse {
        abort_unless(
            $request->user()->isAdmin() ||
                ($request->user()->isVerifier() && $ticket->claimed_by === $request->user()->id),
            403,
        );
        abort_unless(
            $notification->ticket_id === $ticket->id && $ticket->source !== 'simulated',
            404,
        );
        abort_unless($notifier->enabled($notification->channel), 422, 'Kanal belum diaktifkan.');
        DB::transaction(function () use ($request, $ticket, $notification, $notifier) {
            $record = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $request->user()->isAdmin() ||
                    ($request->user()->isVerifier() &&
                        $record->claimed_by === $request->user()->id),
                403,
            );
            if ($notification->event_type !== 'ticket_received') {
                $ams = app(AmsWhatsAppNotifier::class);
                abort_unless(
                    $ams->enabled() && $ams->isCurrent($notification, $record),
                    409,
                    'Notifikasi AMS sudah tidak berlaku atau kanal dinonaktifkan.',
                );
            }
            $updated = ApplicantNotification::whereKey($notification->id)
                ->whereIn('status', ['failed', 'disabled'])
                ->where('attempts', '<', 5)
                ->update([
                    'status' => 'queued',
                    'last_dispatched_at' => null,
                    'error_code' => null,
                ]);
            abort_unless(
                $updated,
                409,
                'Notifikasi tidak dapat dikirim ulang. Periksa status penyedia.',
            );
            TicketActivity::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $request->user()->id,
                'action' => 'applicant_notification_retry',
                'note' => 'Antre ulang notifikasi via ' . $notification->channel . '.',
            ]);
            DB::afterCommit(fn() => $notifier->dispatch($notification->id));
        });

        return back()->with('success', 'Notifikasi dimasukkan kembali ke antrean.');
    }
}
