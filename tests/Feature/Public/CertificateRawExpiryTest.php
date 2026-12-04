<?php

use App\Models\EmailDirectory;
use App\Services\GoogleSheetDirectoryReader as Reader;
use App\Services\EmailDirectorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function rawExpiryGridFixture(): array {
    $header = [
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
        'Tanggal berakhir',
    ];
    $row = [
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
        'custom date display',
    ];
    $cells = static fn(array $values) => array_map(
        static fn($v) => ['formattedValue' => $v, 'effectiveValue' => ['stringValue' => $v]],
        $values,
    );
    $data = $cells($row);
    $data[17] = [
        'formattedValue' => 'custom date display',
        'effectiveValue' => ['numberValue' => 46023.75],
    ];
    return [
        'sheets' => [
            [
                'data' => [
                    [
                        'startColumn' => 0,
                        'rowData' => [['values' => $cells($header)], ['values' => $data]],
                    ],
                ],
            ],
        ],
    ];
}

it(
    'reads physical R raw serial while preserving formatted identities and row positions',
    function () {
        $rows = Reader::gridRows(rawExpiryGridFixture());
        expect($rows[1][2])
            ->toBe('3273010101010001')
            ->and($rows[1][3])
            ->toBe('198901012020011001')
            ->and($rows[1][17])
            ->toBe('46023');
        app(EmailDirectorySync::class)->import($rows);
        expect(EmailDirectory::firstOrFail()->certificate_expires_at)->toBe('2026-01-01');
        $this->postJson(route('public.lookup-nik'), ['nik' => '3273010101010001'])
            ->assertOk()
            ->assertJsonPath('certificate.expires_label', '1 Januari 2026');
    },
);

it(
    'uses raw text formula results, preserves blank rows and reports missing expiry header',
    function () {
        $fixture = rawExpiryGridFixture();
        $fixture['sheets'][0]['data'][0]['rowData'][1]['values'][17] = [
            'formattedValue' => 'other display',
            'effectiveValue' => ['stringValue' => '2027-11-25'],
        ];
        $fixture['sheets'][0]['data'][0]['rowData'][] = [];
        $rows = Reader::gridRows($fixture);
        expect($rows[1][17])->toBe('2027-11-25')->and($rows[2])->toBe([]);
        unset($fixture['sheets'][0]['data'][0]['rowData'][0]['values'][17]);
        expect(fn() => Reader::gridRows($fixture))->toThrow(\RuntimeException::class, 'kolom R');
    },
);

it(
    'diagnoses missing database dates and proves synchronization with aggregate counts only',
    function () {
        $rows = Reader::gridRows(rawExpiryGridFixture());
        $reader = app(Reader::class);
        $before = $reader->diagnoseExpiry($rows);
        expect($before['r_valid'])->toBe(1)->and($before['db_missing_valid_dates'])->toBe(1);
        app(EmailDirectorySync::class)->import($rows);
        $after = $reader->diagnoseExpiry($rows);
        expect($after['db_dates'])
            ->toBe(1)
            ->and($after['db_matched_valid_dates'])
            ->toBe(1)
            ->and($after['db_missing_valid_dates'])
            ->toBe(0);
    },
);
