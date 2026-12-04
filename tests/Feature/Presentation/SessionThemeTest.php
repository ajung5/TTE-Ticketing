<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders light on a fresh session and persists a guest selection across pages', function () {
    $this->get(route('public.form'))->assertOk()->assertSee('data-theme="light"', false);
    $this->postJson(route('theme.update'), ['theme' => 'dark'])
        ->assertOk()
        ->assertExactJson(['theme' => 'dark'])
        ->assertSessionHas('tte.theme', 'dark');
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="dark">', false)
        ->assertSessionHas('tte.theme', 'dark');
    $this->postJson(route('theme.update'), ['theme' => 'light'])
        ->assertOk()
        ->assertSessionHas('tte.theme', 'light');
    $this->get(route('public.form'))->assertOk()->assertSee('data-theme="light"', false);
});

it('rejects invalid theme values without overriding the existing preference', function () {
    $this->withSession(['tte.theme' => 'dark'])
        ->postJson(route('theme.update'), ['theme' => 'invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('theme')
        ->assertSessionHas('tte.theme', 'dark');
});

it('keeps the authenticated theme across navigation and resets it on logout', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-theme="light"', false);
    $this->postJson(route('theme.update'), ['theme' => 'dark'])
        ->assertOk()
        ->assertSessionHas('tte.theme', 'dark');
    $this->get(route('profile'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('tte.theme');
    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee('<html lang="id" data-theme="dark">', false);
    $this->get(route('public.tracking'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="light">', false);
});

it('defaults to light when the old session has been invalidated', function () {
    $this->withSession(['tte.theme' => 'dark']);
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->app['session.store']->invalidate();
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="light"', false);
});

it('allows every authenticated role to save the theme using the browser form payload', function (
    string $role,
) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)
        ->post(route('theme.update'), ['theme' => 'dark'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertExactJson(['theme' => 'dark'])
        ->assertSessionHas('tte.theme', 'dark');
    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="dark">', false);
    $this->post(route('theme.update'), ['theme' => 'light'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertExactJson(['theme' => 'light'])
        ->assertSessionHas('tte.theme', 'light');
    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="light">', false);
    if ($role === 'leader') {
        $this->get(route('tickets.index'))->assertForbidden();
    }
})->with(['admin', 'verifier', 'leader']);

it(
    'always renders the v1.5.3 login and CAPTCHA dark without discarding guest preference',
    function () {
        config()->set('tte.turnstile.site_key', 'test-site');
        config()->set('tte.turnstile.secret_key', 'test-secret');
        $response = $this->withSession(['tte.theme' => 'dark'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="id" data-theme="dark">', false)
            ->assertSee('name="theme-color" content="#23272f"', false)
            ->assertDontSee('data-theme-toggle', false)
            ->assertSessionHas('tte.theme', 'dark');
        $this->assertMatchesRegularExpression(
            '~<div\b(?=[^>]*class="cf-turnstile")(?=[^>]*data-theme="dark")[^>]*>~',
            $response->getContent(),
        );
        $this->get(route('public.tracking'))
            ->assertOk()
            ->assertSee('<html lang="id" data-theme="dark">', false);
    },
);

it('does not persist the fixed dark login presentation into a fresh session', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="dark">', false)
        ->assertSessionMissing('tte.theme');
    $this->get(route('public.form'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="light">', false);
    $this->withSession(['tte.theme' => 'light'])
        ->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="dark">', false)
        ->assertSessionHas('tte.theme', 'light');
    $this->get(route('public.tracking'))
        ->assertOk()
        ->assertSee('<html lang="id" data-theme="light">', false);
});
