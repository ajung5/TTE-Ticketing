<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

class CertificateServiceRecommendation {
    /** Normalize the source header, including NBSP, line breaks and BOM. */
    public static function normalizeHeader(string $raw): string {
        return strtolower(
            trim(
                (string) preg_replace('/[\s\p{Z}]+/u', ' ', str_replace("\xEF\xBB\xBF", '', $raw)),
            ),
        );
    }

    /** Match a named expiry column, or physical R in the verified P/Q/R layout. */
    public static function expiryColumn(array $header): ?int {
        $aliases = [
            'tanggal berakhir',
            'tanggal berakhir se',
            'tanggal berakhir sertifikat',
            'tanggal berakhir sertifikat elektronik',
            'tanggal kedaluwarsa',
            'tanggal expired',
            'tanggal akhir',
            'masa berlaku sampai',
            'expiry date',
            'expiration date',
            'valid until',
            'valid to',
        ];
        $matches = array_keys(
            array_filter($header, static fn($name) => in_array($name, $aliases, true)),
        );
        if (count($matches) > 1) {
            throw new \RuntimeException(
                'Lebih dari satu kolom tanggal berakhir ditemukan. Periksa header spreadsheet.',
            );
        }
        if ($matches !== []) {
            return (int) $matches[0];
        }
        if (
            ($header[15] ?? null) === 'status sertifikat' &&
            ($header[16] ?? null) === 'tanggal terbit' &&
            array_key_exists(17, $header)
        ) {
            // User-confirmed physical R, but never guess a different nonempty header.
            if ($header[17] === '') {
                return 17;
            }
        }
        return null;
    }

    /** Spreadsheet dates use day precision, with day/month/year for ambiguous text. */
    public static function normalizeDate(?string $raw): ?string {
        $raw = trim((string) preg_replace('/[\s\p{Z}]+/u', ' ', (string) $raw));
        if ($raw === '') {
            return null;
        }
        $valid = static function (int $year, int $month, int $day): ?string {
            return $year >= 1900 && $year <= 9999 && checkdate($month, $day, $year)
                ? sprintf('%04d-%02d-%02d', $year, $month, $day)
                : null;
        };
        // Google Sheets serial day (fractional part = time of day). Reject small
        // numbers, years and oversized values rather than inventing a date.
        if (preg_match('/\A\d{5,7}(?:[.,]\d+)?\z/', $raw)) {
            $serial = (float) str_replace(',', '.', $raw);
            if ($serial >= 20000 && $serial < 2958466) {
                return (new DateTimeImmutable('1899-12-30', new DateTimeZone('Asia/Jakarta')))
                    ->modify('+' . (int) floor($serial) . ' days')
                    ->format('Y-m-d');
            }
            return null;
        }
        // A date/time printed by Sheets or AMS: retain the displayed calendar day.
        // Validate the time before stripping it; no permissive strtotime rollover.
        if (
            preg_match(
                '/\A(.+?)[ T](\d{1,2}):(\d{2})(?::(\d{2})(?:\.\d{1,9})?)?(?:\s*(AM|PM))?(?:\s*(Z|[+-]\d{2}:?\d{2}|WIB))?\z/i',
                $raw,
                $m,
            )
        ) {
            $hour = (int) $m[2];
            $ampm = $m[5] ?? '';
            if (
                (int) $m[3] > 59 ||
                (int) ($m[4] ?? 0) > 59 ||
                ($ampm !== '' ? $hour < 1 || $hour > 12 : $hour > 23)
            ) {
                return null;
            }
            $raw = trim($m[1]);
        }
        if (preg_match('/\A(\d{4})([-\/.])(\d{1,2})\2(\d{1,2})\z/', $raw, $m)) {
            return $valid((int) $m[1], (int) $m[3], (int) $m[4]);
        }
        if (preg_match('/\A(\d{1,2})([-\/.])(\d{1,2})\2(\d{4})\z/', $raw, $m)) {
            $first = (int) $m[1];
            $second = (int) $m[3];
            // DMY by existing Indonesian convention. Recognize unambiguous US MDY.
            return $first <= 12 && $second > 12
                ? $valid((int) $m[4], $first, $second)
                : $valid((int) $m[4], $second, $first);
        }
        $months = [
            'jan' => 1,
            'januari' => 1,
            'january' => 1,
            'feb' => 2,
            'februari' => 2,
            'february' => 2,
            'mar' => 3,
            'maret' => 3,
            'march' => 3,
            'apr' => 4,
            'april' => 4,
            'mei' => 5,
            'may' => 5,
            'jun' => 6,
            'juni' => 6,
            'june' => 6,
            'jul' => 7,
            'juli' => 7,
            'july' => 7,
            'agu' => 8,
            'ags' => 8,
            'agt' => 8,
            'agustus' => 8,
            'aug' => 8,
            'august' => 8,
            'sep' => 9,
            'sept' => 9,
            'september' => 9,
            'okt' => 10,
            'oktober' => 10,
            'oct' => 10,
            'october' => 10,
            'nov' => 11,
            'november' => 11,
            'des' => 12,
            'desember' => 12,
            'dec' => 12,
            'december' => 12,
        ];
        $text = strtolower($raw);
        if (preg_match('/\A(\d{1,2})[ .\/-]+([a-z]+)[ .\/-]+(\d{4})\z/', $text, $m)) {
            return $valid((int) $m[3], $months[$m[2]] ?? 0, (int) $m[1]);
        }
        if (preg_match('/\A([a-z]+)[ .\/-]+(\d{1,2}),?\s+(\d{4})\z/', $text, $m)) {
            return $valid((int) $m[3], $months[$m[1]] ?? 0, (int) $m[2]);
        }
        return null;
    }

    /** Only directory values are trusted; an absent/ambiguous status is not "belum terbit". */
    public function evaluate(?string $rawStatus, ?string $rawExpiry, ?string $today = null): array {
        // TTE_CERTIFICATE_SERVICE_FILTER_V2: use the same whitespace normalization as the spreadsheet header.
        $status = self::normalizeHeader((string) $rawStatus);
        $expiry = self::normalizeDate($rawExpiry);
        $today ??= (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format(
            'Y-m-d',
        );
        $state = match ($status) {
            'issued', 'terbit', 'sudah terbit', 'sudah diterbitkan', 'aktif', 'active', 'valid', 'masih aktif' => 'active',
            'expired',
            'expire',
            'kedaluwarsa',
            'kadaluarsa',
            'habis masa berlaku',
            'tidak berlaku'
                => 'expired',
            'belum terbit', 'belum diterbitkan', 'not issued', 'belum pernah terbit' => 'unissued',
            'revoke', 'revoked', 'dicabut', 'pencabutan' => 'revoked',
            default => 'unknown',
        };
        if ($state === 'active' && $expiry !== null && $expiry < $today) {
            $state = 'expired';
        }
        if ($state === 'unissued' && $expiry !== null) {
            $state = 'unknown';
        }
        $recommended = match ($state) {
            'active' => 'Reset Passphrase',
            'expired', 'revoked' => 'Pembaruan',
            'unissued' => 'Pendaftaran',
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
            'revoked'
                => 'Sertifikat Elektronik Anda telah dicabut (revoke). Petugas akan memeriksa kebutuhan penerbitan ulang melalui AMS BSrE.',
            default
                => 'Status Sertifikat Elektronik belum dapat dipastikan dari direktori. Petugas akan memeriksa melalui AMS.',
        };
        $display = null;
        if ($expiry !== null && $state !== 'unissued') {
            $months = [
                1 => 'Januari',
                'Februari',
                'Maret',
                'April',
                'Mei',
                'Juni',
                'Juli',
                'Agustus',
                'September',
                'Oktober',
                'November',
                'Desember',
            ];
            $date = new DateTimeImmutable($expiry);
            $display =
                $date->format('j') .
                ' ' .
                $months[(int) $date->format('n')] .
                ' ' .
                $date->format('Y');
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
        if (
            $result['recommended_service'] === null ||
            $result['recommended_service'] === $service
        ) {
            return null;
        }
        $date =
            $result['expires_label'] !== null
                ? ' Tanggal berakhir SE: ' . $result['expires_label'] . '.'
                : (in_array($result['state'], ['active', 'expired', 'revoked'], true)
                    ? ' Tanggal berakhir SE belum tersedia di direktori.'
                    : '');
        return $result['message'] .
            $date .
            ' Silakan pilih layanan ' .
            $result['recommended_label'] .
            '.';
    }
}
