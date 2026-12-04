<?php

namespace App\Console\Commands;

use App\Mail\ApplicantTicketReceived;
use App\Services\FonnteClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestApplicantNotification extends Command {
    protected $signature = 'tte:notification-test {channel : whatsapp atau email} {--to= : Nomor 628... atau email uji} {--send : Kirim satu pesan uji nyata}';

    protected $description = 'Check notification configuration; sending requires --send';

    public function handle(FonnteClient $fonnte): int {
        $channel = $this->argument('channel');
        $to = (string) $this->option('to');
        if (!in_array($channel, ['whatsapp', 'email'], true)) {
            $this->error('Kanal harus whatsapp atau email.');

            return self::FAILURE;
        }
        $mailer = (string) config('applicant_notifications.mailer');
        $ready =
            $channel === 'whatsapp'
                ? (bool) config('applicant_notifications.fonnte_token')
                : config('mail.mailers.' . $mailer . '.transport') === 'smtp';
        $this->line(
            'Konfigurasi ' .
                ($ready ? 'tersedia' : 'belum lengkap') .
                '. Kredensial tidak ditampilkan.',
        );
        if (!$this->option('send')) {
            $this->line('Tidak mengirim pesan. Gunakan --to dan --send untuk pengujian nyata.');

            return $ready ? self::SUCCESS : self::FAILURE;
        }
        if (!$ready || ($channel === 'email' && !filter_var($to, FILTER_VALIDATE_EMAIL))) {
            $this->error('Konfigurasi atau penerima belum valid.');

            return self::FAILURE;
        }
        try {
            if ($channel === 'whatsapp') {
                $result = $fonnte->send(
                    $to,
                    'Pesan uji TTE Ticketing. Integrasi Fonnte Kabupaten Subang. Tidak ada permohonan baru.',
                );
                $status = $result['status'];
                foreach (
                    [
                        'error_code',
                        'provider_message_id',
                        'provider_request_id',
                        'provider_process',
                        'provider_http_status',
                    ]
                    as $key
                ) {
                    if (isset($result[$key])) {
                        $this->line($key . ': ' . $result[$key]);
                    }
                }
            } else {
                Mail::mailer($mailer)->to($to)->send(
                    new ApplicantTicketReceived([
                        'ticket_number' => 'UJI-KONFIGURASI',
                        'service' => 'Uji SMTP; bukan permohonan baru',
                        'tracking_url' => rtrim(config('app.url'), '/') . '/tracking',
                    ]),
                );
                $status = 'smtp_accepted';
            }
        } catch (Throwable) {
            $status = 'unknown';
        }
        $this->line('Hasil: ' . $status . '. Diterima penyedia belum berarti sampai ke penerima.');

        return in_array($status, ['provider_accepted', 'smtp_accepted'], true)
            ? self::SUCCESS
            : self::FAILURE;
    }
}
