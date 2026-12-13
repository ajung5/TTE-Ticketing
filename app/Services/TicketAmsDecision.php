<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\WaMessageTemplate;

trait TicketAmsDecision {
    /** Pilih notifikasi dari hasil AMS aktual, bukan hanya layanan awal. */
    private function serviceEvent(Ticket $ticket): ?string {
        if (
            !$ticket->wa_checked_at ||
            !in_array($ticket->activation_status, [...array_keys(Ticket::AMS_ACCOUNT_STATUSES), 'not_activated'], true)
        ) {
            return null;
        }
        if ($ticket->activation_status === 'registered_new') {
            // Akun sudah terdaftar, tetapi belum diaktivasi. Tidak perlu pendaftaran ulang.
            return 'activation_required';
        }
        if ($ticket->activation_status === 'not_registered') {
            // Notifikasi 4 is reserved for a confirmed registration action on a registration ticket.
            return $ticket->layanan === 'Pendaftaran' ? 'registration' : 'unregistered';
        }
        if ($ticket->activation_status === 'not_activated') {
            // Pendaftaran pertama mempertahankan alur administratif yang sudah ada.
            return $ticket->layanan === 'Pendaftaran' ? 'registration' : 'activation_required';
        }
        if (!in_array($ticket->wa_verification_status, ['verified', 'unverified'], true)) {
            return null;
        }
        if ($ticket->certificate_issuance_status === 'not_issued') {
            return 'certificate_not_issued';
        }
        if (
            $ticket->certificate_issuance_status !== 'issued' ||
            !in_array($ticket->certificate_validity_status, ['active', 'expired', 'revoked'], true)
        ) {
            return null;
        }
        // Revoke harus diarahkan ke penerbitan ulang sekalipun WA juga belum verified.
        if ($ticket->certificate_validity_status === 'revoked') {
            return 'certificate_revoked';
        }
        if ($ticket->wa_verification_status === 'unverified') {
            return 'unverified';
        }
        if ($ticket->certificate_validity_status === 'expired') {
            return $ticket->layanan === 'Pembaruan' ? 'renewal' : 'service_mismatch';
        }
        if (
            in_array($ticket->recommended_service, ['Reset Passphrase', 'Pembaruan'], true) &&
            $ticket->recommended_service !== $ticket->layanan
        ) {
            return 'service_mismatch';
        }
        if ($this->readyAfterCertificateIssuance($ticket)) {
            return 'ready_for_completion';
        }
        if ($ticket->layanan === 'Pendaftaran') {
            return $this->hasOnboardingHistory($ticket) ? 'registration' : 'service_mismatch';
        }
        return match ($ticket->layanan) {
            'Reset Passphrase' => 'reset',
            'Pembaruan' => 'renewal',
            default => null,
        };
    }

    /** Notifikasi ditindaklanjuti, kemudian status sertifikat diverifikasi aktif di AMS. */
    private function readyAfterCertificateIssuance(Ticket $ticket): bool {
        if (
            $ticket->activation_status !== 'activated' ||
            $ticket->wa_verification_status !== 'verified' ||
            $ticket->certificate_issuance_status !== 'issued' ||
            $ticket->certificate_validity_status !== 'active'
        ) {
            return false;
        }
        $notes = [
            WaMessageTemplate::EVENTS['certificate_not_issued'],
            WaMessageTemplate::EVENTS['certificate_revoked'],
        ];
        if ($ticket->layanan === 'Pembaruan') {
            $notes[] = WaMessageTemplate::EVENTS['renewal'];
        }
        if (
            TicketActivity::query()
                ->where('ticket_id', $ticket->id)
                ->where('action', 'wa_service_confirmed')
                ->whereIn('note', $notes)
                ->exists()
        ) {
            return true;
        }
        // Bukti pemeriksaan AMS yang tercatat tetap sah walaupun notifikasi antara
        // tidak dikirim melalui aplikasi (misalnya petugas menindaklanjuti secara luring).
        return $this->hadCertificateState($ticket, 'revoked') ||
            $this->hadCertificateState($ticket, 'not_issued') ||
            ($ticket->layanan === 'Pembaruan' && $this->hadCertificateState($ticket, 'expired')) ||
            // Riwayat Belum Daftar/NEW/belum aktivasi pada tiket yang sama,
            // lalu akun aktif, WA verified dan SE aktif: selesaikan hasil aktual.
            // Jangan lagi arahkan ke penutupan administratif Pendaftaran.
            (in_array($ticket->layanan, ['Pendaftaran', 'Reset Passphrase', 'Pembaruan'], true) &&
                $this->hadActivationFollowUp($ticket));
    }

    /** Riwayat aktivasi nyata pada tiket yang sama; bukan inferensi dari SE aktif. */
    private function hadActivationFollowUp(Ticket $ticket): bool {
        return $this->hadRegisteredNew($ticket) ||
            $this->hasConfirmedNotice($ticket, 'activation_required') ||
            TicketActivity::query()
                ->where('ticket_id', $ticket->id)
                ->where('action', 'ams_checked')
                ->where(fn ($query) => $query
                    ->where('note', 'like', 'Pemeriksaan awal; Aktivasi: not_activated;%')
                    ->orWhere('note', 'like', 'Pemeriksaan ulang; Aktivasi: not_activated;%')
                    ->orWhere('note', 'like', 'Pemeriksaan awal; Aktivasi: not_registered;%')
                    ->orWhere('note', 'like', 'Pemeriksaan ulang; Aktivasi: not_registered;%'))
                ->exists();
    }

    /** Bukti status NEW pada pemeriksaan sebelum/selama penanganan tiket yang sama. */
    private function hadRegisteredNew(Ticket $ticket): bool {
        return TicketActivity::query()
            ->where('ticket_id', $ticket->id)
            ->where('action', 'ams_checked')
            ->where(fn ($query) => $query
                ->where('note', 'like', 'Pemeriksaan awal; Aktivasi: registered_new;%')
                ->orWhere('note', 'like', 'Pemeriksaan ulang; Aktivasi: registered_new;%'))
            ->exists();
    }

    private function hadCertificateState(Ticket $ticket, string $status): bool {
        $needle = $status === 'not_issued' ? 'Penerbitan SE: not_issued' : 'Status SE: ' . $status;
        return TicketActivity::query()
            ->where('ticket_id', $ticket->id)
            ->where('action', 'ams_checked')
            ->where('note', 'like', '%' . $needle . '%')
            ->exists();
    }

    private function continuesPreviousMismatch(Ticket $ticket): bool {
        return $ticket->service_alignment_status === 'unsuitable' &&
            ($this->hadCertificateState($ticket, 'revoked') ||
                $this->hadCertificateState($ticket, 'not_issued'));
    }

    private function hasConfirmedNotice(Ticket $ticket, string $event): bool {
        return TicketActivity::query()
            ->where('ticket_id', $ticket->id)
            ->where('action', 'wa_service_confirmed')
            ->where('note', WaMessageTemplate::EVENTS[$event])
            ->exists();
    }

    private function hasOnboardingHistory(Ticket $ticket): bool {
        if ($this->hadRegisteredNew($ticket)) {
            return true;
        }
        if (
            TicketActivity::query()
                ->where('ticket_id', $ticket->id)
                ->where('action', 'wa_service_confirmed')
                ->whereIn('note', [
                    WaMessageTemplate::EVENTS['unregistered'],
                    WaMessageTemplate::EVENTS['activation_required'],
                    WaMessageTemplate::EVENTS['registration'],
                    WaMessageTemplate::EVENTS['certificate_not_issued'],
                    WaMessageTemplate::EVENTS['certificate_revoked'],
                ])
                ->exists()
        ) {
            return true;
        }
        // Pemeriksaan sebelumnya adalah bukti bahwa status penerbitan berubah
        // selama tiket yang sama ditangani, meski notifikasi antara tidak dikonfirmasi.
        return $this->hadCertificateState($ticket, 'not_issued') ||
            $this->hadCertificateState($ticket, 'revoked') ||
            // Perubahan dari belum aktivasi ke SE aktif juga bagian dari onboarding satu tiket.
            TicketActivity::query()
                ->where('ticket_id', $ticket->id)
                ->where('action', 'ams_checked')
                ->where(fn ($query) => $query
                    ->where('note', 'like', 'Pemeriksaan awal; Aktivasi: not_activated;%')
                    ->orWhere('note', 'like', 'Pemeriksaan ulang; Aktivasi: not_activated;%')
                    ->orWhere('note', 'like', 'Pemeriksaan awal; Aktivasi: not_registered;%')
                    ->orWhere('note', 'like', 'Pemeriksaan ulang; Aktivasi: not_registered;%'))
                ->exists();
    }

    private function actualProcess(Ticket $ticket, ?string $event): ?string {
        // Nama notifikasi Pendaftaran Diproses tidak berarti penerbitan sudah dilakukan.
        if ($ticket->activation_status === 'not_registered') {
            return 'account_registration';
        }
        if (in_array($ticket->activation_status, ['not_activated', 'registered_new'], true)) {
            return 'account_activation';
        }
        return match ($event) {
            'activation_required' => 'account_activation',
            'unverified' => 'whatsapp_verification',
            'certificate_not_issued' => 'set_passphrase',
            'certificate_revoked' => 'certificate_reissuance',
            'service_mismatch', 'issuance_required' => 'service_correction',
            'reset' => 'reset_passphrase',
            'renewal' => 'certificate_renewal',
            'registration' => 'certificate_issuance',
            'ready_for_completion' => $this->hasConfirmedNotice($ticket, 'certificate_revoked') ||
            $this->hadCertificateState($ticket, 'revoked')
                ? 'certificate_reissuance'
                : ($this->hasConfirmedNotice($ticket, 'certificate_not_issued') ||
                $this->hadCertificateState($ticket, 'not_issued') ||
                // Pembaruan yang memang pernah expired tetap dilaporkan sebagai pembaruan.
                ($this->hadActivationFollowUp($ticket) &&
                    !$this->hasConfirmedNotice($ticket, 'renewal') &&
                    !$this->hadCertificateState($ticket, 'expired'))
                    ? 'certificate_issuance'
                    : 'certificate_renewal'),
            default => null,
        };
    }

    private function actualOutcome(Ticket $ticket, string $event): string {
        if ($event === 'ready_for_completion') {
            if (
                $this->hasConfirmedNotice($ticket, 'certificate_revoked') ||
                $this->hadCertificateState($ticket, 'revoked')
            ) {
                return 'certificate_reissued';
            }
            if (
                $this->hasConfirmedNotice($ticket, 'certificate_not_issued') ||
                $this->hadCertificateState($ticket, 'not_issued')
            ) {
                return 'certificate_issued';
            }
            if (
                $this->hasConfirmedNotice($ticket, 'renewal') ||
                $this->hadCertificateState($ticket, 'expired')
            ) {
                return 'certificate_renewed';
            }
            if ($this->hadActivationFollowUp($ticket)) {
                // SE aktif pada pemeriksaan ulang setelah proses aktivasi.
                return 'certificate_issued';
            }
        }
        return match ($event) {
            'reset' => 'passphrase_reset',
            'renewal' => 'certificate_renewed',
            'registration' => 'certificate_issued',
            default => 'certificate_issued',
        };
    }
}
