<?php

namespace App\Jobs;

use App\Mail\ApplicantTicketReceived;
use App\Models\ApplicantNotification;
use App\Services\ApplicantNotifier;
use App\Services\AmsWhatsAppNotifier;
use App\Models\Ticket;
use App\Services\FonnteClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendApplicantNotification implements ShouldQueue {
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public int $notificationId) {}

    public function handle(ApplicantNotifier $notifier, FonnteClient $fonnte): void {
        $notice = ApplicantNotification::find($this->notificationId);
        if (!$notice || $notice->status !== 'queued') {
            return;
        }
        $ams = app(AmsWhatsAppNotifier::class);
        if (
            !$notifier->enabled($notice->channel) ||
            ($notice->event_type !== 'ticket_received' && !$ams->enabled())
        ) {
            ApplicantNotification::whereKey($notice->id)
                ->where('status', 'queued')
                ->update(['status' => 'disabled']);

            return;
        }
        $claimed = DB::transaction(function () use ($notice, $ams) {
            if ($notice->event_type !== 'ticket_received') {
                $ticket = Ticket::whereKey($notice->ticket_id)->lockForUpdate()->first();
                if (!$ticket || !$ams->isCurrent($notice, $ticket)) {
                    ApplicantNotification::whereKey($notice->id)
                        ->where('status', 'queued')
                        ->update(['status' => 'superseded', 'error_code' => 'stale_notification']);
                    return false;
                }
            }
            return ApplicantNotification::whereKey($notice->id)
                ->where('status', 'queued')
                ->update([
                    'status' => 'sending',
                    'attempted_at' => now(),
                    'attempts' => DB::raw('attempts + 1'),
                    'provider_message_id' => null,
                    'provider_request_id' => null,
                    'provider_process' => null,
                    'provider_http_status' => null,
                    'error_code' => null,
                    'accepted_at' => null,
                ]);
        });
        if (!$claimed) {
            return;
        }
        try {
            $payload = $notice->payload;
            if ($notice->channel === 'whatsapp') {
                $message =
                    $notice->event_type === 'ticket_received'
                        ? self::message($payload)
                        : (string) ($payload['message'] ?? '');
                $result =
                    trim($message) === ''
                        ? ['status' => 'failed', 'error_code' => 'empty_message']
                        : $fonnte->send($notice->recipient, $message);
            } else {
                $mailer = (string) config('applicant_notifications.mailer');
                if (config('mail.mailers.' . $mailer . '.transport') !== 'smtp') {
                    $result = ['status' => 'failed', 'error_code' => 'smtp_not_configured'];
                } else {
                    Mail::mailer($mailer)
                        ->to($notice->recipient)
                        ->send(new ApplicantTicketReceived($payload));
                    $result = ['status' => 'smtp_accepted', 'error_code' => null];
                }
            }
        } catch (Throwable) {
            $result = ['status' => 'unknown', 'error_code' => 'transport_result_unknown'];
        }
        ApplicantNotification::whereKey($notice->id)
            ->where('status', 'sending')
            ->update(
                $result + [
                    'accepted_at' => in_array(
                        $result['status'],
                        ['smtp_accepted', 'provider_accepted'],
                        true,
                    )
                        ? now()
                        : null,
                ],
            );

        if (in_array($result['status'], ['failed', 'unknown'], true)) {
            Log::warning('Applicant notification not confirmed', [
                'notification_id' => $notice->id,
                'channel' => $notice->channel,
                'status' => $result['status'],
                'error_code' => $result['error_code'] ?? null,
                'provider_http_status' => $result['provider_http_status'] ?? null,
            ]);
        }
    }

    public static function message(array $payload): string {
        return "Permohonan Layanan TTE Anda telah tercatat.\n\n" .
            "Nomor tiket: *{$payload['ticket_number']}*\n" .
            "Layanan: *{$payload['service']}*\n" .
            "Lacak tiket: {$payload['tracking_url']}\n" .
            "Masukkan *nomor tiket dan email/NIP/NIK pemohon* untuk melihat status Tiket.\n\n" .
            (!empty($payload['guide_url'])
                ? "Panduan layanan (ikuti setelah petugas memproses permohonan):\n{$payload['guide_url']}\n\n"
                : '') .
            "Terima Kasih,\n" .
            "Diskominfo Kabupaten Subang.\n\n" .
            "_*Jangan bagikan passphrase, OTP, atau password kepada siapa pun.*_\n" .
            '*#AmanBikinNyaman*';
    }
}
