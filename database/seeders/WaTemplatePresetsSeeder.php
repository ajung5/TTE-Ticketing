<?php

namespace Database\Seeders;

use App\Models\WaMessageTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Preset yang dibutuhkan aplikasi, bukan data pemohon. Aman dijalankan ulang. */
class WaTemplatePresetsSeeder extends Seeder {
    public function run(): void {
        $messages = WaMessageTemplate::defaultLinkNotices() + [
            'unverified' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nNomor WhatsApp Anda belum terverifikasi pada AMS BSrE. Silakan lakukan verifikasi sebelum melanjutkan layanan.\nTiket: {nomor_tiket}\nPetugas: {nama_verifikator}",
            'reset' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nPermohonan Reset Passphrase nomor tiket {nomor_tiket} telah diproses. Periksa inbox/spam email dinas {email} untuk instruksi BSrE. Jangan bagikan passphrase.\nPetugas: {nama_verifikator}",
            'reset_resend' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nTautan Reset Passphrase telah diminta dikirim ulang melalui AMS BSrE ke email dinas {email} oleh verifikator. Silakan periksa Inbox, Spam/Junk, dan folder lain. Jika email belum diterima, hubungi petugas pada tiket yang sama.\n\nNomor tiket: {nomor_tiket}\nPetugas: {nama_verifikator}\n\nJangan membagikan OTP, password, atau passphrase.",
            'renewal' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nPermohonan Pembaruan Sertifikat Elektronik nomor tiket {nomor_tiket} telah diproses. Pantau email dinas {email} untuk informasi resmi BSrE.\nPetugas: {nama_verifikator}",
            'registration' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nPendaftaran Sertifikat Elektronik nomor tiket {nomor_tiket} sedang diproses. Mohon pantau email dinas untuk tahapan berikutnya.\nPetugas: {nama_verifikator}",
            'completed' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nPenanganan nomor tiket {nomor_tiket} telah selesai. Hasil pelayanan: {hasil_aktual}. Mohon isi survei kepuasan layanan: {survey_url}\nPetugas: {nama_verifikator}",
            'unregistered' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nHasil pemeriksaan AMS BSrE: akun Anda belum pernah didaftarkan. Mohon hubungi petugas untuk pendaftaran akun pertama kali pada tiket ini.\nTiket: {nomor_tiket}\nPetugas: {nama_verifikator}",
            'activation_required' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nAkun AMS BSrE Anda sudah terdaftar tetapi belum diaktivasi. Mohon lakukan aktivasi akun sesuai petunjuk BSrE, lalu hubungi petugas untuk pemeriksaan ulang pada nomor tiket {nomor_tiket}.\n\nStatus WhatsApp dan Sertifikat Elektronik akan diperiksa setelah aktivasi. Tidak perlu membuat pengajuan baru hanya karena aktivasi belum selesai.\n\nPetugas: {nama_verifikator}\n{nama_instansi}\n\nJangan membagikan OTP, password, atau passphrase.",
            'certificate_not_issued' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nAkun AMS BSrE telah diaktivasi, tetapi Sertifikat Elektronik belum terbit. Periksa inbox/spam email dinas {email}, lakukan set passphrase melalui petunjuk resmi BSrE, lalu hubungi petugas untuk pemeriksaan ulang.\nTiket: {nomor_tiket}\nPetugas: {nama_verifikator}\nJangan pernah membagikan passphrase atau OTP.",
            'certificate_revoked' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nSertifikat Elektronik Anda berstatus Revoke (dicabut). Silakan lanjutkan proses Penerbitan Ulang sesuai petunjuk resmi BSrE. Setelah penerbitan ulang, hubungi petugas untuk pemeriksaan AMS ulang pada nomor tiket yang sama: {nomor_tiket}.\n\nLayanan diajukan: {layanan_diajukan}\nProses aktual: {proses_aktual}\nPetugas: {nama_verifikator}\n\nJangan membagikan OTP, password, atau passphrase.",
            'issuance_required' => 'Yth. Bapak/Ibu {nama_pemohon},

Berdasarkan pemeriksaan AMS BSrE, Sertifikat Elektronik Anda belum pernah terbit, meskipun akun sudah diaktivasi atau nomor WhatsApp sudah terverifikasi. Layanan Reset Passphrase atau Pembaruan belum sesuai untuk kondisi ini.

Layanan diajukan: {layanan_diajukan}
Layanan disarankan: {layanan_disarankan}

Mohon ajukan permohonan Penerbitan Sertifikat Elektronik melalui: {form_url}
Petugas akan mengembalikan tiket ini dengan status Perlu Pengajuan Ulang setelah konfirmasi pesan. Tiket ini tidak dihitung sebagai layanan selesai.

Nomor tiket: {nomor_tiket}
Petugas: {nama_verifikator}
{nama_instansi}

Jangan membagikan passphrase, OTP, atau password.',
            'service_mismatch' =>
                "Yth. Bapak/Ibu {nama_pemohon},\n\nJenis layanan {layanan_diajukan} belum sesuai dengan kondisi akun. Setelah klarifikasi, layanan yang disarankan: {layanan_disarankan}. Ajukan melalui {form_url}.\nTiket: {nomor_tiket}\nPetugas: {nama_verifikator}",
        ];

        // Validasi seluruh preset SEBELUM ada perubahan database.
        foreach (WaMessageTemplate::TEMPLATE_SERVICE_CODES as $event => $serviceCode) {
            if (!array_key_exists($event, $messages) || trim($messages[$event]) === '') {
                throw new RuntimeException('Preset wajib tidak tersedia: ' . $event);
            }
        }

        // Seeder ini juga bisa dipanggil langsung, bukan hanya dari baseline.
        DB::transaction(function () use ($messages): void {
            $this->refreshOriginalLinkNotices($messages);
            foreach (WaMessageTemplate::TEMPLATE_SERVICE_CODES as $event => $serviceCode) {
                DB::table('wa_message_templates')->insertOrIgnore([
                    'service_code' => $serviceCode,
                    'event_type' => $event,
                    'body' => $messages[$event],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function refreshOriginalLinkNotices(array $messages): void {
        // Match the shipped text byte for byte, including on case-insensitive databases.
        $oldInstructions = [
            'activation_link' =>
                'Aktivasi akun melalui AMS BSrE. Ikuti petunjuk BSrE untuk mengaktifkan akun Anda.',
            'renewal_link' =>
                'Pembaruan sertifikat melalui AMS BSrE. Ikuti petunjuk BSrE untuk melanjutkan pembaruan Sertifikat Elektronik Anda.',
            'wa_verify_link' =>
                'Verifikasi nomor WhatsApp melalui AMS BSrE. Ikuti petunjuk BSrE untuk memverifikasi nomor WhatsApp Anda.',
        ];
        $rows = DB::table('wa_message_templates')
            ->where('service_code', '*')
            ->whereIn('event_type', array_keys($oldInstructions))
            ->whereNull('updated_by')
            ->lockForUpdate()
            ->get(['id', 'event_type', 'body']);
        foreach ($rows as $row) {
            $oldBody = "Yth. Bapak/Ibu {nama_pemohon},\n\nPetugas telah melakukan pengiriman tautan {$oldInstructions[$row->event_type]} Jika tautan belum diterima, hubungi petugas dengan menyebut nomor tiket {nomor_tiket}.\n\nPetugas: {nama_verifikator}\nJangan membagikan tautan pribadi, OTP, password, atau passphrase.";
            if ($row->body === $oldBody) {
                DB::table('wa_message_templates')
                    ->where('id', $row->id)
                    ->update([
                        'body' => $messages[$row->event_type],
                        'updated_at' => now(),
                    ]);
            }
        }
    }
}
