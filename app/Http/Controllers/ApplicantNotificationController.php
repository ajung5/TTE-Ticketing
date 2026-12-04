<?php

namespace App\Http\Controllers;

use App\Models\ApplicantNotification;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Services\ApplicantNotifier;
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
                'note' => 'Antre ulang tanda terima via ' . $notification->channel . '.',
            ]);
            DB::afterCommit(fn() => $notifier->dispatch($notification->id));
        });

        return back()->with('success', 'Notifikasi dimasukkan kembali ke antrean.');
    }
}
