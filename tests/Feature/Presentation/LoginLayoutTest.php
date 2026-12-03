<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders a branded split login locked to dark mode without a theme switch', function () {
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
    $this->assertMatchesRegularExpression('~<div\b(?=[^>]*class="cf-turnstile")(?=[^>]*data-theme="dark")[^>]*>~', $response->getContent());
});

it('keeps theme preference and toggle on other guest pages', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('data-theme-toggle', false)
        ->assertSee("localStorage.getItem('tte-theme-v1')", false)
        ->assertDontSee('tte-login-brand', false);
});
