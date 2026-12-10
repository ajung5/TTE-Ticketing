<?php

use App\Support\ErrorPages;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('renders a branded 404 with a server generated request reference', function () {
    $response = $this->withHeader('X-Request-ID', 'untrusted-client-value')
        ->get('/_qa/nonexistent-error-page')
        ->assertNotFound()
        ->assertSee('id="tte-error-title"', false)
        ->assertSee('Diskominfo Kabupaten Subang')
        ->assertHeader('X-Error-Code', 'TTE-RES-001')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $id = $response->headers->get('X-Request-ID');
    expect(Str::isUuid($id))->toBeTrue();
    $response->assertSee($id)->assertDontSee('untrusted-client-value');
    expect($this->get('/_qa/nonexistent-error-page')->headers->get('X-Request-ID'))->not->toBe($id);
});

it('preserves method and authentication statuses and important headers', function () {
    Route::get('/_qa/only-get', fn () => 'OK');
    Route::get('/_qa/limited', fn () => abort(429, '', ['Retry-After' => '42']));
    Route::get('/_qa/forbidden', fn () => abort(403));
    $method = $this->post('/_qa/only-get')->assertStatus(405);
    expect($method->headers->get('Allow'))->toContain('GET');
    $this->get('/_qa/limited')->assertStatus(429)->assertHeader('Retry-After', '42')
        ->assertSee('Pelan-pelan dulu, ya.');
    $this->get('/_qa/forbidden')->assertForbidden()->assertSee('Oops, aksesnya terbatas.');
    $this->patchJson(route('profile.update'), [])->assertUnauthorized()
        ->assertJsonPath('error_code', 'TTE-AUTH-001');
});

it('keeps JSON validation shape and regular browser redirects', function () {
    Route::post('/_qa/validate', function (\Illuminate\Http\Request $request) {
        return $request->validate(['field' => 'required']);
    })->middleware('web');
    $this->postJson('/_qa/validate', [])->assertUnprocessable()
        ->assertJsonValidationErrors('field')
        ->assertJsonPath('error_code', 'TTE-VAL-001');
    $this->from('/permohonan')->post('/_qa/validate', [])
        ->assertRedirect('/permohonan')->assertSessionHasErrors('field');
});

it('keeps the specialized directory response contract', function () {
    Route::get('/_qa/directory-unavailable', fn () => response()->json([
        'status' => 'service_unavailable', 'message' => 'Direktori belum tersedia.',
    ], 503));
    $response = $this->getJson('/_qa/directory-unavailable')->assertStatus(503)
        ->assertJsonPath('status', 'service_unavailable')
        ->assertJsonPath('message', 'Direktori belum tersedia.')
        ->assertJsonPath('error_code', 'TTE-SYS-002');
    expect($response->json('request_id'))->toBe($response->headers->get('X-Request-ID'));
});

it('hides server exception details for html and json in testing', function () {
    config(['app.debug' => false]);
    Route::get('/_qa/failure', fn () => throw new \RuntimeException('internal-secret-test-marker'));
    $this->get('/_qa/failure')->assertServerError()
        ->assertSee('Waduh, sistem lagi bermasalah.')
        ->assertDontSee('internal-secret-test-marker')
        ->assertHeader('X-Error-Code', 'TTE-SYS-001');
    $this->getJson('/_qa/failure')->assertServerError()
        ->assertJsonPath('error_code', 'TTE-SYS-001')
        ->assertDontSee('internal-secret-test-marker');
});

it('returns a module-specific error code without using resource identifiers', function () {
    expect(ErrorPages::details(409, 'tickets.claim')['code'])->toBe('TTE-TKT-002')
        ->and(ErrorPages::details(409, 'tickets.ams-links.store')['code'])->toBe('TTE-AMS-001')
        ->and(ErrorPages::details(503, 'public.lookup-nik')['code'])->toBe('TTE-DIR-001')
        ->and(ErrorPages::details(422, 'tickets.whatsapp.service')['code'])->toBe('TTE-WA-001');
});

it('renders the expired form page and does not replay submissions', function () {
    Route::post('/_qa/expired', fn () => abort(419));
    $this->post('/_qa/expired')->assertStatus(419)
        ->assertSee('Sesi kamu sudah habis.')
        ->assertHeader('X-Error-Code', 'TTE-AUTH-003')
        ->assertDontSee('<form', false);
});
