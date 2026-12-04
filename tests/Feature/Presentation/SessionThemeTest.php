<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders light on a fresh session and persists a guest selection across pages', function () {
    $this->get(route('public.form'))->assertOk()->assertSee('data-theme="light"', false);
    $this->postJson(route('theme.update'), ['theme' => 'dark'])
        ->assertOk()->assertExactJson(['theme' => 'dark'])->assertSessionHas('tte.theme', 'dark');
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->get(route('login'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->postJson(route('theme.update'), ['theme' => 'light'])
        ->assertOk()->assertSessionHas('tte.theme', 'light');
    $this->get(route('public.form'))->assertOk()->assertSee('data-theme="light"', false);
});

it('rejects invalid theme values without overriding the existing preference', function () {
    $this->withSession(['tte.theme' => 'dark'])
        ->postJson(route('theme.update'), ['theme' => 'invalid'])
        ->assertUnprocessable()->assertJsonValidationErrors('theme')
        ->assertSessionHas('tte.theme', 'dark');
});

it('keeps the authenticated theme across navigation and resets it on logout', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()->assertSee('data-theme="light"', false);
    $this->postJson(route('theme.update'), ['theme' => 'dark'])
        ->assertOk()->assertSessionHas('tte.theme', 'dark');
    $this->get(route('profile'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('tte.theme');
    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee('data-theme="light"', false);
});

it('defaults to light when the old session has been invalidated', function () {
    $this->withSession(['tte.theme' => 'dark']);
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="dark"', false);
    $this->app['session.store']->invalidate();
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="light"', false);
});
