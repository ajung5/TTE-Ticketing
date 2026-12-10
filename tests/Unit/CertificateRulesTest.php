<?php

use App\Services\CertificateServiceRecommendation;

it(
    'maps certificate states and detects expiry even when spreadsheet still says active',
    function () {
        $service = new CertificateServiceRecommendation();
        foreach (
            [
                // TTE_CERTIFICATE_SERVICE_FILTER_V2
                ['Issued', '2027-01-01', 'active', 'Reset Passphrase'],
                ['ISSUED', null, 'active', 'Reset Passphrase'],
                ['Issued', '29/11/2026', 'expired', 'Pembaruan'],
                ['Aktif', '2027-01-01', 'active', 'Reset Passphrase'],
                ['Aktif', '2026-11-30', 'active', 'Reset Passphrase'],
                ['Aktif', '29/11/2026', 'expired', 'Pembaruan'],
                ['Expired', '2026-11-29', 'expired', 'Pembaruan'],
                ['Belum Terbit', null, 'unissued', 'Pendaftaran'],
                ['Revoke', '2027-01-01', 'revoked', 'Pembaruan'],
                ['Revoked', null, 'revoked', 'Pembaruan'],
                ['', null, 'unknown', null],
                ['Belum Terbit', '2027-01-01', 'unknown', null],
            ]
            as [$status, $expiry, $state, $recommended]
        ) {
            $result = $service->evaluate($status, $expiry, '2026-11-30');
            expect($result['state'])
                ->toBe($state)
                ->and($result['recommended_service'])
                ->toBe($recommended);
            foreach (['Reset Passphrase', 'Pembaruan', 'Pendaftaran'] as $choice) {
                expect($service->mismatch($result, $choice) !== null)->toBe(
                    $recommended !== null && $recommended !== $choice,
                );
            }
        }
        expect(CertificateServiceRecommendation::normalizeDate('31/02/2026'))->toBeNull();
        expect(CertificateServiceRecommendation::normalizeDate('1/2/2027'))->toBe('2027-02-01');
    },
);

it(
    'normalizes spreadsheet and AMS expiry date formats without rolling invalid dates forward',
    function () {
        foreach (
            [
                '2027-11-25 09:35:02',
                '2027-11-25T09:35:02.123+07:00',
                '25/11/2027 09:35',
                '25 November 2027',
                '25-Nov-2027',
                'Nov 25, 2027',
                '11/25/2027',
                '2027/11/25',
                "25\u{00A0}November\u{00A0}2027",
                '2027-11-25',
            ]
            as $value
        ) {
            expect(CertificateServiceRecommendation::normalizeDate($value))->toBe('2027-11-25');
        }
        expect(CertificateServiceRecommendation::normalizeDate('46023.5'))->toBe('2026-01-01');
        foreach (
            ['31/02/2027', '2027-02-29', '2027-11-25 25:00:00', '2027', '', '-', 'not a date']
            as $value
        ) {
            expect(CertificateServiceRecommendation::normalizeDate($value))->toBeNull();
        }
    },
);

