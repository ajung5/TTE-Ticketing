<?php

use App\Models\EmailDirectory;
use App\Models\Ticket;
use App\Services\CertificateServiceRecommendation;
use App\Services\EmailDirectorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it(
    'maps certificate states and detects expiry even when spreadsheet still says active',
    function () {
        $service = app(CertificateServiceRecommendation::class);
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

function certificatePatchRows(string $status, string $date): array {
    return [
        [
            'NIK',
            'NIP',
            'Email Gov',
            'NAMA',
            'JABATAN',
            'UNIT KERJA',
            'Status Sertifikat',
            'Tanggal berakhir',
        ],
        [
            '3273010101010001',
            '198901012020011001',
            'sertifikat@subang.go.id',
            'Pemohon Uji',
            'Analis',
            'Diskominfo',
            $status,
            $date,
        ],
    ];
}

it(
    'syncs normalized expiry, returns guidance by NIK and NIP, and updates changed dates',
    function () {
        $sync = app(EmailDirectorySync::class);
        $sync->import(certificatePatchRows('Expired', '25/11/2020'));
        expect(EmailDirectory::firstOrFail()->certificate_expires_at)->toBe('2020-11-25');
        foreach (['3273010101010001', '198901012020011001'] as $identifier) {
            $this->postJson(route('public.lookup-nik'), ['nik' => $identifier])
                ->assertOk()
                ->assertJsonPath('certificate.state', 'expired')
                ->assertJsonPath('certificate.recommended_service', 'Pembaruan')
                ->assertJsonPath('certificate.expires_label', '25 November 2020');
        }
        $sync->import(certificatePatchRows('Expired', '2020-11-26'));
        expect($sync->stats()['updated'])->toBe(1);
        $sync->import(certificatePatchRows('Expired', '26/11/2020'));
        expect($sync->stats()['unchanged'])->toBe(1);
    },
);

it(
    'blocks mismatched direct submissions on the server and permits a corrected request',
    function () {
        Storage::fake('local');
        $sync = app(EmailDirectorySync::class);
        $sync->import(certificatePatchRows('Expired', '2020-11-25'));
        $payload = [
            'layanan' => 'Reset Passphrase',
            'nama_user' => 'Pemohon Uji',
            'nik' => '3273010101010001',
            'no_wa' => '85812341234',
            'opd' => 'Diskominfo',
            'jabatan' => 'Analis',
            'persetujuan' => '1',
            'submission_token' => (string) Str::uuid(),
            'signature_data' =>
                'data:image/png;base64,' .
                base64_encode(file_get_contents(base_path('tests/Fixtures/signature-test.png'))),
            'certificate_status' => 'active',
        ];
        $this->postJson(route('public.submit'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('layanan');
        expect(Ticket::count())->toBe(0);
        $payload['layanan'] = 'Pembaruan';
        $sync->import(certificatePatchRows('Aktif', '2099-01-01'));
        $this->postJson(route('public.submit'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('layanan');
        $sync->import(certificatePatchRows('Belum Terbit', ''));
        $this->postJson(route('public.submit'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('layanan');
        $payload['layanan'] = 'Pendaftaran';
        $this->post(route('public.submit'), $payload)->assertRedirect(route('public.success'));
        expect(Ticket::count())->toBe(1);
        expect(Ticket::firstOrFail()->nip)->toBe('198901012020011001');
    },
);


it('enforces the public certificate policy for every service choice and includes the expiry in errors', function (
    string $status, string $date, string $state, string $allowed,
) {
    Storage::fake('local');
    config(['applicant_notifications.whatsapp_enabled' => false, 'applicant_notifications.email_enabled' => false]);
    app(EmailDirectorySync::class)->import(certificatePatchRows($status, $date));
    $this->postJson(route('public.lookup-nik'), ['nik' => '3273010101010001'])
        ->assertOk()
        ->assertJsonPath('certificate.state', $state)
        ->assertJsonPath('certificate.recommended_service', $allowed)
        ->assertJsonPath('certificate.expires_label', '1 Januari 2099');
    $payload = [
        'nama_user' => 'Pemohon Uji',
        'nik' => '3273010101010001',
        'no_wa' => '85812341234',
        'opd' => 'Diskominfo',
        'jabatan' => 'Analis',
        'persetujuan' => '1',
        'submission_token' => (string) Str::uuid(),
        'signature_data' => 'data:image/png;base64,' . base64_encode(file_get_contents(base_path('tests/Fixtures/signature-test.png'))),
        // The client cannot override the trusted directory status.
        'certificate_status' => 'active',
    ];
    foreach (['Reset Passphrase', 'Pembaruan', 'Pendaftaran'] as $choice) {
        if ($choice === $allowed) continue;
        $response = $this->postJson(route('public.submit'), $payload + ['layanan' => $choice]);
        $response->assertUnprocessable()->assertJsonValidationErrors('layanan');
        expect($response->json('errors.layanan.0'))->toContain('1 Januari 2099');
        expect(Ticket::count())->toBe(0);
    }
    $this->post(route('public.submit'), $payload + ['layanan' => $allowed])
        ->assertRedirect(route('public.success'));
    expect(Ticket::sole()->layanan)->toBe($allowed);
})->with([
    'issued' => ['Issued', '2099-01-01', 'active', 'Reset Passphrase'],
    'expired' => ['Expired', '2099-01-01', 'expired', 'Pembaruan'],
    'revoke' => ['Revoke', '2099-01-01', 'revoked', 'Pembaruan'],
]);

it('retains the real certificate expiry warning even when the date is missing', function () {
    $policy = app(CertificateServiceRecommendation::class);
    foreach (['Issued', 'Expired', 'Revoke'] as $status) {
        $result = $policy->evaluate($status, null, '2026-12-04');
        expect($policy->mismatch($result, 'Pendaftaran'))->toContain('Tanggal berakhir SE belum tersedia di direktori');
    }
});
