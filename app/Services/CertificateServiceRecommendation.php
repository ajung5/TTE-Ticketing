<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

class CertificateServiceRecommendation {
    /** Spreadsheet dates are day precision (valid through the stated date, WIB). */
    public static function normalizeDate(?string $raw): ?string {
        $raw = trim((string) $raw);
        if ($raw === '') return null;
        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'j/n/Y', 'd/n/Y', 'j/m/Y', 'd-m-Y', 'j-n-Y', 'd-n-Y', 'j-m-Y', 'd.m.Y', 'j.n.Y', 'd.n.Y', 'j.m.Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $raw, new DateTimeZone('Asia/Jakarta'));
            $errors = DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $date->format($format) === $raw && (int) $date->format('Y') >= 1900) {
                return $date->format('Y-m-d');
            }
        }
        return null;
    }

    /** Only directory values are trusted; an absent/ambiguous status is not "belum terbit". */
    public function evaluate(?string $rawStatus, ?string $rawExpiry, ?string $today = null): array {
        $status = strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $rawStatus)));
        $expiry = self::normalizeDate($rawExpiry);
        $today ??= (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $state = match ($status) {
            'aktif', 'active', 'valid', 'masih aktif' => 'active',
            'expired', 'expire', 'kedaluwarsa', 'kadaluarsa', 'habis masa berlaku', 'tidak berlaku' => 'expired',
            'belum terbit', 'belum diterbitkan', 'not issued', 'belum pernah terbit' => 'unissued',
            'revoke', 'revoked', 'dicabut', 'pencabutan' => 'revoked',
            default => 'unknown',
        };
        if ($state === 'active' && $expiry !== null && $expiry < $today) $state = 'expired';
        if ($state === 'unissued' && $expiry !== null) $state = 'unknown';
        $recommended = match ($state) {
            'active' => 'Reset Passphrase',
            'expired' => 'Pembaruan',
            'unissued', 'revoked' => 'Pendaftaran',
            default => null,
        };
        $label = match ($recommended) {
            'Reset Passphrase' => 'Reset Passphrase',
            'Pembaruan' => 'Pembaruan Sertifikat Elektronik',
            'Pendaftaran' => 'Penerbitan Sertifikat Elektronik',
            default => null,
        };
        $message = match ($state) {
            'active' => 'Sertifikat Elektronik Anda masih aktif.',
            'expired' => 'Sertifikat Elektronik Anda telah kedaluwarsa.',
            'unissued' => 'Sertifikat Elektronik Anda belum pernah terbit.',
            'revoked' => 'Sertifikat Elektronik Anda telah dicabut (revoke). Penerbitan ulang memerlukan pemeriksaan petugas.',
            default => 'Status Sertifikat Elektronik belum dapat dipastikan dari direktori. Petugas akan memeriksa melalui AMS.',
        };
        $display = null;
        if ($expiry !== null && $state !== 'unissued') {
            $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            $date = new DateTimeImmutable($expiry);
            $display = $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
        }
        return [
            'state' => $state,
            'expires_at' => $expiry,
            'expires_label' => $display,
            'recommended_service' => $recommended,
            'recommended_label' => $label,
            'message' => $message,
        ];
    }

    public function mismatch(array $result, string $service): ?string {
        if ($result['recommended_service'] === null || $result['recommended_service'] === $service) return null;
        $date = $result['expires_label'] !== null
            ? ' Tanggal berakhir SE: ' . $result['expires_label'] . '.'
            : (in_array($result['state'], ['active', 'expired', 'revoked'], true) ? ' Tanggal berakhir SE belum tersedia di direktori.' : '');
        return $result['message'] . $date . ' Silakan pilih layanan ' . $result['recommended_label'] . '.';
    }
}
