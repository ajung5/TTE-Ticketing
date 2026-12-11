<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders grouped WhatsApp presets with only the selected group open', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $html = $this->get(route('admin.templates.index', ['preset' => 'completed']))
        ->assertOk()
        ->assertSee('tte-preset-test-confirm', false)
        ->assertSee('name="confirm_test"', false)
        ->getContent();
    preg_match_all('/<details\b[^>]*\bdata-preset-nav-group="([^"]+)"[^>]*>/u', $html, $matches, PREG_SET_ORDER);
    expect($matches)->toHaveCount(4);
    $open = array_values(array_filter($matches, fn ($match) => preg_match('/\sopen\s*>$/', $match[0])));
    expect($open)->toHaveCount(1);
    expect($open[0][1])->toBe('Penyelesaian');
});

it('paginates filtered incoming tickets with a bounded page size without restricting CSV', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    for ($i = 1; $i <= 23; $i++) {
        Ticket::create([
            'nama_user' => 'Contoh Pemohon',
            'no_wa' => '6281212345678',
            'layanan' => 'Pendaftaran',
            'status' => 'Open',
            'source' => 'direct',
            'ticket_number' => 'TTE-PAGE-' . $i,
        ]);
    }
    $filters = ['mode' => 'month', 'month' => now('Asia/Jakarta')->format('Y-m'), 'status' => 'Open', 'q' => 'TTE-PAGE-', 'per_page' => 10];
    $this->get(route('admin.reports.tickets.index', $filters + ['page' => 2]))
        ->assertOk()
        ->assertViewHas('tickets', fn ($tickets) => $tickets->perPage() === 10
            && $tickets->total() === 23 && $tickets->currentPage() === 2
            && $tickets->count() === 10 && str_contains($tickets->nextPageUrl(), 'per_page=10')
            && str_contains($tickets->nextPageUrl(), 'q=TTE-PAGE-'))
        ->assertSee('Menampilkan 11–20 dari 23 tiket')
        ->assertSee('name="per_page" data-auto-page-size', false)
        ->assertDontSee('>Terapkan</button>', false);
    $this->get(route('admin.reports.tickets.index', array_replace($filters, ['per_page' => 100])))
        ->assertOk()->assertViewHas('tickets', fn ($tickets) => $tickets->perPage() === 100 && $tickets->count() === 23);
    $this->getJson(route('admin.reports.tickets.index', array_replace($filters, ['per_page' => 999])))
        ->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $csv = $this->get(route('admin.reports.tickets.csv', $filters))->assertOk()->streamedContent();
    expect(substr_count($csv, 'TTE-PAGE-'))->toBe(23);
});
