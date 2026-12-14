<?php

namespace App\Services;

use App\Models\Ticket;

/** Public, non-personalized guides shared by the web routes and WA messages. */
class ServiceGuide {
    public const FILES = [
        'penerbitan' => 'penerbitan.html',
        'reset-passphrase' => 'reset-passphrase.html',
        'pembaruan' => 'pembaruan.html',
        'verifikasi-whatsapp' => 'verifikasi-whatsapp.html',
    ];

    public static function url(string $guide, string $fragment = ''): string {
        if (!isset(self::FILES[$guide])) {
            throw new \InvalidArgumentException('Panduan tidak tersedia.');
        }

        // Always use APP_URL, including in the queue worker; never take the host from the request.
        return rtrim((string) config('app.url'), '/') .
            route('public.guide.show', ['guide' => $guide], false) .
            $fragment;
    }

    public static function urlForService(?string $service): ?string {
        return match ($service) {
            'Pendaftaran' => self::url('penerbitan'),
            'Reset Passphrase' => self::url('reset-passphrase'),
            'Pembaruan' => self::url('pembaruan'),
            'Penerbitan Ulang' => self::url('penerbitan', '#penerbitan-sertifikat'),
            default => null,
        };
    }

    /** Append to rendered text, without reseeding or overwriting existing admin presets. */
    public static function append(string $message, string $event, Ticket $ticket): string {
        $issuance = self::url('penerbitan');
        $setPassphrase = self::url('penerbitan', '#penerbitan-sertifikat');
        $wa = self::url('verifikasi-whatsapp');
        $reset = self::url('reset-passphrase');
        $renewal = self::url('pembaruan');
        $activated = $ticket->activation_status === 'activated';
        $links = match ($event) {
            'registration' => [
                ($activated ? $setPassphrase : $issuance) =>
                    'Panduan penerbitan TTE (ikuti tahapan sesuai status akun)',
            ],
            'activation_required', 'activation_link' => [
                $issuance => 'Panduan aktivasi akun (mulai dari bagian Aktivasi Akun)',
            ],
            'unregistered' => [
                $issuance => 'Panduan setelah akun didaftarkan oleh petugas',
            ],
            'certificate_not_issued' => [
                $setPassphrase => 'Panduan pembuatan passphrase hingga Sertifikat Elektronik terbit',
            ],
            'unverified', 'wa_verify_link' => [
                $wa => 'Panduan verifikasi nomor WhatsApp',
            ],
            'reset', 'reset_resend' => [
                $reset => 'Panduan Reset Passphrase',
            ],
            'renewal', 'renewal_link' => [
                $renewal => 'Panduan pembaruan Sertifikat Elektronik',
            ],
            'certificate_revoked' => [
                $setPassphrase => 'Referensi tahap set passphrase setelah proses penerbitan ulang diarahkan petugas (bukan prosedur penerbitan ulang lengkap)',
            ],
            'issuance_required' => [
                ($activated ? $setPassphrase : $issuance) =>
                    'Panduan penerbitan TTE setelah permohonan baru diproses',
            ],
            'service_mismatch' => self::correctionLinks($ticket, $activated, $setPassphrase),
            'completed' => match ($ticket->service_outcome) {
                'registration_processed' => [($activated ? $setPassphrase : $issuance) =>
                    'Panduan tindak lanjut penerbitan (SE belum dikonfirmasi terbit)'],
                Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED => self::pendingClosureLinks($ticket),
                'passphrase_reset' => $ticket->closed_by_type === 'automatic'
                    ? [$reset => 'Panduan Reset Passphrase (bila masih diperlukan)'] : [],
                'certificate_renewed' => $ticket->closed_by_type === 'automatic'
                    ? [$renewal => 'Panduan pembaruan Sertifikat Elektronik (bila masih diperlukan)'] : [],
                default => [],
            },
            default => [],
        };
        if (
            in_array($event, ['certificate_not_issued', 'certificate_revoked'], true) &&
            $ticket->wa_verification_status === 'unverified'
        ) {
            $links[$wa] = 'Panduan verifikasi nomor WhatsApp';
        }

        foreach ($links as $url => $label) {
            if (!str_contains($message, $url)) {
                $message = rtrim($message) . "\n\n" . $label . ":\n" . $url;
            }
        }

        return $message;
    }

    /** Reference only: an administrative closure must not imply an AMS action was performed. */
    private static function pendingClosureLinks(Ticket $ticket): array {
        $url = match (true) {
            in_array($ticket->activation_status, ['not_registered', 'not_activated', 'registered_new'], true)
                => self::url('penerbitan'),
            $ticket->activation_status === 'activated' &&
                $ticket->certificate_issuance_status === 'not_issued'
                => self::url('penerbitan', '#penerbitan-sertifikat'),
            $ticket->certificate_validity_status === 'revoked'
                => self::url('penerbitan', '#penerbitan-sertifikat'),
            $ticket->certificate_validity_status === 'expired'
                => self::url('pembaruan'),
            default => self::urlForService($ticket->recommended_service ?: $ticket->layanan),
        };
        $links = $url === null ? [] : [
            $url => 'Referensi panduan (ikuti sesuai arahan petugas setelah status layanan dikonfirmasi)',
        ];
        if ($ticket->wa_verification_status === 'unverified') {
            $links[self::url('verifikasi-whatsapp')] = 'Panduan verifikasi nomor WhatsApp';
        }
        return $links;
    }

    private static function correctionLinks(Ticket $ticket, bool $activated, string $setPassphrase): array {
        $service = $ticket->recommended_service;
        $url = $service === 'Pendaftaran' && $activated
            ? $setPassphrase
            : self::urlForService($service);
        if ($url === null) {
            return [];
        }

        return [
            $url => $service === 'Penerbitan Ulang'
                ? 'Referensi tahap set passphrase setelah arahan petugas untuk penerbitan ulang'
                : 'Panduan layanan yang disarankan (ikuti setelah permohonan baru diproses)',
        ];
    }

    /** Example only: no ticket, user or identity is loaded from the database. */
    public static function sampleTicket(): Ticket {
        return new Ticket([
            'recommended_service' => 'Pembaruan',
            'wa_verification_status' => 'unverified',
        ]);
    }

    public static function sampleSuffix(string $event): string {
        return trim(self::append('', $event, self::sampleTicket()));
    }
}
