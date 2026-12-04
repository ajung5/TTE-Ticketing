<?php

use App\Models\EmailDirectory;
use App\Services\CertificateServiceRecommendation as Certificate;
use App\Services\EmailDirectorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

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
            expect(Certificate::normalizeDate($value))->toBe('2027-11-25');
        }
        expect(Certificate::normalizeDate('46023.5'))->toBe('2026-01-01');
        foreach (
            ['31/02/2027', '2027-02-29', '2027-11-25 25:00:00', '2027', '', '-', 'not a date']
            as $value
        ) {
            expect(Certificate::normalizeDate($value))->toBeNull();
        }
    },
);

function expiryColumnRRows(string $header, string $date): array {
    return [
        [
            'No',
            'NAMA',
            'NIK',
            'NIP',
            'Email Gov',
            'JABATAN',
            'JENIS JABATAN',
            'RUMPUN JABATAN',
            'STATUS PEGAWAI',
            'STATUS KEPEGAWAIAN',
            'NAMA UNOR',
            'Jenis Instansi',
            'UPTD',
            'UNIT KERJA',
            'Status Pengguna',
            'Status Sertifikat',
            'Tanggal terbit',
            $header,
        ],
        [
            '1',
            'Pemohon Uji',
            '3273010101010001',
            '198901012020011001',
            'uji@subang.go.id',
            'Analis',
            '',
            '',
            '',
            '',
            'Sekretariat',
            '',
            '',
            'Diskominfo',
            'Aktif',
            'Expired',
            '2019-01-01',
            $date,
        ],
    ];
}

it(
    'imports physical R with normalized headers and returns the expiry label on NIK lookup',
    function () {
        $sync = app(EmailDirectorySync::class);
        $sync->import(
            expiryColumnRRows(" Tanggal\nBerakhir\u{00A0}SE ", '25 November 2027 10:30:00'),
        );
        expect(EmailDirectory::firstOrFail()->certificate_expires_at)->toBe('2027-11-25');
        $this->postJson(route('public.lookup-nik'), ['nik' => '3273010101010001'])
            ->assertOk()
            ->assertJsonPath('certificate.expires_label', '25 November 2027');
        $sync->import(expiryColumnRRows('Tanggal berakhir', '2027-11-25T08:00:00+07:00'));
        expect($sync->stats()['unchanged'])->toBe(1);
        $sync->import(expiryColumnRRows('', '26/11/2027'));
        expect($sync->stats()['updated'])->toBe(1);
        expect(EmailDirectory::firstOrFail()->certificate_expires_at)->toBe('2027-11-26');
    },
);

it(
    'reports malformed expiry counts without storing a fabricated date or logging personal data',
    function () {
        Log::spy();
        app(EmailDirectorySync::class)->import(expiryColumnRRows('Tanggal berakhir', '31/02/2027'));
        expect(EmailDirectory::firstOrFail()->certificate_expires_at)->toBeNull();
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Direktori SE: tanggal berakhir tidak dapat dibaca.', ['invalid_count' => 1]);
    },
);

it('rejects duplicate expiry headers instead of picking the wrong column', function () {
    $rows = expiryColumnRRows('Tanggal berakhir', '2027-11-25');
    $rows[0][] = 'Expiry Date';
    expect(fn() => app(EmailDirectorySync::class)->import($rows))->toThrow(
        \RuntimeException::class,
        'Lebih dari satu kolom',
    );
});
