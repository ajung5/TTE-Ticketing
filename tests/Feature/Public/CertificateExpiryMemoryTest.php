<?php

use App\Services\GoogleSheetDirectoryReader as Reader;
use App\Services\CertificateServiceRecommendation;

function memoryExpiryRow(array $values): array {
    return [
        'values' => array_map(
            static fn($v) => ['formattedValue' => $v, 'effectiveValue' => ['stringValue' => $v]],
            $values,
        ),
    ];
}

it(
    'reads bounded batches with empty rows and physical raw R without changing NIK/NIP',
    function () {
        $header = memoryExpiryRow([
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
        ]);
        $first = memoryExpiryRow([
            '1',
            'Uji',
            '3273010101010001',
            '198901012020011001',
            'uji@subang.go.id',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            'Aktif',
            'Expired',
            '2019-01-01',
            'display',
        ]);
        $first['values'][17] = [
            'formattedValue' => 'unparseable',
            'effectiveValue' => ['numberValue' => 46023.75],
        ];
        $second = $first;
        $second['values'][2]['formattedValue'] = '3273010101010002';
        $second['values'][17] = [
            'formattedValue' => 'unparseable',
            'effectiveValue' => ['numberValue' => 46024.5],
        ];
        $ranges = [];
        $get = static function (array $query) use (&$ranges, $header, $first, $second): array {
            if (!isset($query['ranges'])) {
                return [
                    'sheets' => [
                        [
                            'properties' => [
                                'title' => 'Data Uji',
                                'index' => 0,
                                'gridProperties' => ['rowCount' => 7, 'columnCount' => 18],
                            ],
                        ],
                    ],
                ];
            }
            $ranges[] = $query['ranges'];
            [$start, $data] = match ($query['ranges']) {
                "'Data Uji'!A1:R3" => [0, [$header, $first]],
                "'Data Uji'!A4:R6" => [3, [[], $second]],
                "'Data Uji'!A7:R7" => [6, []],
            };
            return ['sheets' => [['data' => [['startRow' => $start, 'rowData' => $data]]]]];
        };
        $rows = Reader::readChunks("'Data Uji'!A1:R", $get, 3);
        expect($ranges)->toBe(["'Data Uji'!A1:R3", "'Data Uji'!A4:R6", "'Data Uji'!A7:R7"]);
        expect(count($rows))->toBe(5)->and($rows[2])->toBe([])->and($rows[3])->toBe([]);
        expect($rows[1][2])->toBe('3273010101010001')->and($rows[1][3])->toBe('198901012020011001');
        expect(CertificateServiceRecommendation::normalizeDate($rows[1][17]))->toBe('2026-01-01');
        expect(CertificateServiceRecommendation::normalizeDate($rows[4][17]))->toBe('2026-01-02');
    },
);

it('rejects a wrong physical batch offset rather than importing mixed rows', function () {
    $get = static fn(array $query) => isset($query['ranges'])
        ? ['sheets' => [['data' => [['startRow' => 99, 'rowData' => []]]]]]
        : [
            'sheets' => [
                [
                    'properties' => [
                        'title' => 'Data',
                        'index' => 0,
                        'gridProperties' => ['rowCount' => 2, 'columnCount' => 18],
                    ],
                ],
            ],
        ];
    expect(fn() => Reader::readChunks('Data!A1:R', $get))->toThrow(
        \RuntimeException::class,
        'Posisi batch',
    );
});
