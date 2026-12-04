<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the v1.5.3 branded split login locked to dark without a theme switch', function () {
    config()->set('tte.turnstile.site_key', 'test-site');
    config()->set('tte.turnstile.secret_key', 'test-secret');
    $response = $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-theme="dark"', false)
        ->assertSee('tte-login-page')
        ->assertSee('tte-login-brand')
        ->assertSee('tte-login-panel')
        ->assertSee('Pemerintah Kabupaten Subang')
        ->assertSee(\App\Support\VersionedAsset::url('images/lambang-kabupaten-subang.webp'), false)
        ->assertSee('data-action="tte_login"', false)
        ->assertSee('autocomplete="off"', false)
        ->assertSee(route('password.request'), false)
        ->assertSee('aria-label="Versi aplikasi"', false)
        ->assertDontSee('data-theme-toggle', false)
        ->assertDontSee("localStorage.getItem('tte-theme-v1')", false);
    $this->assertMatchesRegularExpression(
        '~<div\b(?=[^>]*class="cf-turnstile")(?=[^>]*data-theme="dark")[^>]*>~',
        $response->getContent(),
    );
});

it('keeps theme preference and toggle on other guest pages', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('data-theme-toggle', false)
        ->assertSee('name="tte-theme-endpoint"', false)
        ->assertDontSee("localStorage.getItem('tte-theme-v1')", false)
        ->assertDontSee('tte-login-brand', false);
});

it('renders the letterhead and theme icons with a switch track but no visible label', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('class="tte-login-identity"', false)
        ->assertSee('class="tte-login-emblem"', false)
        ->assertSee('Pemerintah Kabupaten Subang')
        ->assertSee('<strong>Pemerintah Kabupaten Subang</strong>', false)
        ->assertSee('Dinas Komunikasi dan Informatika')
        ->assertDontSee('data-theme-toggle', false)
        ->assertDontSee('tte-theme-switch', false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('tte-theme-moon', false)
        ->assertSee('tte-theme-sun', false)
        ->assertSee('role="switch"', false)
        ->assertSee('aria-label="Tema gelap"', false)
        ->assertDontSee('tte-theme-label', false)
        ->assertSee('class="tte-theme-switch"', false);

    $admin = \App\Models\User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('tte-theme-moon', false)
        ->assertSee('tte-theme-sun', false)
        ->assertDontSee('tte-theme-label', false)
        ->assertSee('class="tte-theme-switch"', false);
});
