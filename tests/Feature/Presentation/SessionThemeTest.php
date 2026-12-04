<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function assertSessionThemeRoot(
    \Illuminate\Testing\TestResponse $response,
    string $theme,
): \Illuminate\Testing\TestResponse {
    \PHPUnit\Framework\Assert::assertMatchesRegularExpression(
        '~<html\b(?=[^>]*\slang\s*=\s*"id")(?=[^>]*\sdata-theme\s*=\s*"' .
            preg_quote($theme, '~') . '")[^>]*>~',
        $response->getContent(),
    );

    return $response;
}


it('renders light on a fresh session and persists a guest selection across pages', function () {
    $this->get(route('public.form'))->assertOk()->assertSee('data-theme="light"', false);
    $this->postJson(route('theme.update'), ['theme' => 'dark'])
        ->assertOk()
        ->assertExactJson(['theme' => 'dark'])
        ->assertSessionHas('tte.theme', 'dark');
    $this->get(route('public.tracking'))->assertOk()->assertSee('data-theme="dark"', false);
    assertSessionThemeRoot($this->get(route('login'))
        ->assertOk(), 'dark')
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
    assertSessionThemeRoot($this->get(route('login'))->assertOk(), 'dark');
    assertSessionThemeRoot($this->get(route('public.tracking'))
        ->assertOk(), 'light');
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
    assertSessionThemeRoot($this->get(route('profile'))
        ->assertOk(), 'dark');
    $this->post(route('theme.update'), ['theme' => 'light'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertExactJson(['theme' => 'light'])
        ->assertSessionHas('tte.theme', 'light');
    assertSessionThemeRoot($this->get(route('profile'))
        ->assertOk(), 'light');
    if ($role === 'leader') {
        $this->get(route('tickets.index'))->assertForbidden();
    }
})->with(['admin', 'verifier', 'leader']);

it(
    'always renders the v1.5.3 login and CAPTCHA dark without discarding guest preference',
    function () {
        config()->set('tte.turnstile.site_key', 'test-site');
        config()->set('tte.turnstile.secret_key', 'test-secret');
        $response = assertSessionThemeRoot($this->withSession(['tte.theme' => 'dark'])
            ->get(route('login'))
            ->assertOk(), 'dark')
            ->assertDontSee('data-theme-toggle', false)
            ->assertSessionHas('tte.theme', 'dark');
        $this->assertMatchesRegularExpression(
            '~<meta\b(?=[^>]*\sname\s*=\s*"theme-color")(?=[^>]*\scontent\s*=\s*"#23272f")[^>]*>~',
            $response->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '~<div\b(?=[^>]*class="cf-turnstile")(?=[^>]*data-theme="dark")[^>]*>~',
            $response->getContent(),
        );
        assertSessionThemeRoot($this->get(route('public.tracking'))
            ->assertOk(), 'dark');
    },
);

it('does not persist the fixed dark login presentation into a fresh session', function () {
    assertSessionThemeRoot($this->get(route('login'))
        ->assertOk(), 'dark')
        ->assertSessionMissing('tte.theme');
    assertSessionThemeRoot($this->get(route('public.form'))
        ->assertOk(), 'light');
    assertSessionThemeRoot($this->withSession(['tte.theme' => 'light'])
        ->get(route('login'))
        ->assertOk(), 'dark')
        ->assertSessionHas('tte.theme', 'light');
    assertSessionThemeRoot($this->get(route('public.tracking'))
        ->assertOk(), 'light');
});
