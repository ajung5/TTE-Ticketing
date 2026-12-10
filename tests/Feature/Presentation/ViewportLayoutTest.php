<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function assertViewportShellPlacement(\Illuminate\Testing\TestResponse $response, string $header): void
{
    $html = $response->getContent();
    expect(substr_count($html, 'data-tte-scroll-pane'))->toBe(1);
    expect(substr_count($html, 'class="tte-site-footer"'))->toBe(1);
    $headerPos = strpos($html, $header);
    $panePos = strpos($html, 'data-tte-scroll-pane');
    $footerPos = strpos($html, 'class="tte-site-footer"');
    expect($headerPos)->not->toBeFalse();
    expect($panePos)->toBeGreaterThan($headerPos);
    expect($footerPos)->toBeGreaterThan($panePos);
}

it('renders the viewport shell for every internal role without changing access', function (string $role, string $routeName) {
    $user = User::factory()->create(['role' => $role]);
    $response = $this->actingAs($user)->get(route($routeName))->assertOk();
    assertViewportShellPlacement($response, 'class="topbar tte-account-topbar"');
})->with([
    ['admin', 'admin.dashboard'],
    ['verifier', 'tickets.index'],
    ['leader', 'leader.dashboard'],
]);

it('renders the viewport shell for guest pages', function (string $routeName) {
    $response = $this->get(route($routeName))->assertOk();
    assertViewportShellPlacement($response, 'class="tte-guest-header"');
})->with(['public.form', 'public.tracking', 'login', 'password.request']);

it('retains the canonical asset bundles and scroll pane helper', function () {
    expect(file_get_contents(public_path('css/tte-app.css')))
        ->toContain('TTE_UIUX_WARM_OLIVE_V180')
        ->toContain('100dvh')
        ->toContain('overflow-y: auto');
    expect(file_get_contents(public_path('js/tte-app.js')))
        ->toContain('data-tte-scroll-pane')
        ->toContain('scrollTarget.scrollTo');
});
