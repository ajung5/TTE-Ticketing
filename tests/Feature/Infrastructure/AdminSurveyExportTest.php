<?php

use App\Models\ServiceSurveyResponse;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('restricts survey CSV to admin and keeps the statistics controls available', function () {
    $url = route('admin.surveys.export');
    $this->post($url)->assertRedirect(route('login'));
    foreach (['verifier', 'leader'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->post($url)->assertForbidden();
    }
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get($url)->assertStatus(405);
    $this->get(route('admin.surveys.index'))->assertOk()->assertSee('Unduh CSV');
    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSee('PUSAT PENGATURAN')
        ->assertSee('Komposisi Jenis Layanan')
        ->assertSee('Kelola Pengalihan Tiket Aktif');
});

it('exports every survey response including beyond the first page and escapes spreadsheet formulas', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    for ($i = 1; $i <= 16; $i++) {
        $ticket = Ticket::create([
            'nama_user' => 'Pemohon Contoh',
            'no_wa' => '6281212345678',
            'layanan' => 'Pendaftaran',
            'status' => 'Done',
            'source' => 'direct',
            'ticket_number' => 'TTE-SURVEY-CSV-' . $i,
        ]);
        ServiceSurveyResponse::create([
            'ticket_id' => $ticket->id,
            'respondent_name' => $i === 1 ? '=1+1' : 'Responden ' . $i,
            'overall_rating' => 5,
            'staff_rating' => 4,
            'clarity_rating' => 3,
            'speed_rating' => 2,
            'feedback' => $i === 1 ? "  @SUM(1,2)" : "Baik, terima kasih.\nBaris kedua.",
        ]);
    }
    $response = $this->actingAs($admin)->post(route('admin.surveys.export'))
        ->assertOk()->assertDownload()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $csv = $response->streamedContent();
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
    $file = fopen('php://temp', 'w+');
    fwrite($file, substr($csv, 3));
    rewind($file);
    $rows = [];
    while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
        $rows[] = $row;
    }
    fclose($file);
    expect($rows)->toHaveCount(17);
    expect($rows[0])->toContain('Nama Pengisi Survei', 'Kecepatan Penanganan');
    expect($rows[1][3])->toBe("'=1+1");
    expect($rows[1][8])->toBe("'  @SUM(1,2)");
    expect($rows[16][1])->toBe('TTE-SURVEY-CSV-16');
    expect($rows[16][8])->toBe("Baik, terima kasih.\nBaris kedua.");
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id,
        'action' => 'admin_exported_survey_responses',
    ]);
});

it('exports a header-only CSV when no survey responses exist', function () {
    $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('admin.surveys.export'))->assertOk()->assertDownload();
    $csv = $response->streamedContent();
    expect(trim($csv))->not->toContain("\n");
    expect($csv)->toContain('Nama Pengisi Survei');
});
