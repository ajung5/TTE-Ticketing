<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it(
    'updates own profile through a modal and returns the current csrf token without changing role',
    function (string $role) {
        $user = User::factory()->create(['role' => $role, 'initials' => 'AB']);
        $oldToken = 'before-profile-save';
        $response = $this->actingAs($user)
            ->withSession(['_token' => $oldToken])
            ->patchJson(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'initials' => 'Nb',
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Profil berhasil diperbarui.')
            ->assertJsonPath('user.name', 'Nama Baru')
            ->assertJsonPath('user.avatar', 'NB');
        expect($response->json('csrf_token'))->toBe(session()->token())->not->toBe($oldToken);
        expect(array_keys($response->json('user')))->toBe(['name', 'email', 'initials', 'avatar']);
        expect($user->fresh()->role)->toBe($role);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'initials' => 'Nb',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'target_id' => $user->id,
            'action' => $role . '_updated_own_profile',
        ]);
    },
)->with(['admin', 'verifier', 'leader']);

it('returns inline validation when changing email without the current password', function () {
    $user = User::factory()->create(['role' => 'verifier']);
    $this->actingAs($user)
        ->patchJson(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'initials' => 'NB',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password'])
        ->assertJsonPath(
            'errors.current_password.0',
            'Password saat ini wajib diisi untuk mengubah email.',
        );
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => $user->email,
        'name' => $user->name,
    ]);
});

it('changes password from the modal and returns a refreshed token', function () {
    $user = User::factory()->create(['role' => 'leader']);
    $response = $this->actingAs($user)
        ->withSession(['_token' => 'old-token'])
        ->postJson(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru1234',
            'password_confirmation' => 'PasswordBaru1234',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Password Anda telah diperbarui.');
    expect($response->json('csrf_token'))->toBe(session()->token())->not->toBe('old-token');
    expect(Hash::check('PasswordBaru1234', $user->fresh()->password))->toBeTrue();
    expect(array_keys($response->json()))->toBe(['message', 'csrf_token']);
});

it('rejects an incorrect current password from the modal', function () {
    $user = User::factory()->create(['role' => 'verifier']);
    $hash = $user->password;
    $this->actingAs($user)
        ->postJson(route('profile.password'), [
            'current_password' => 'wrong',
            'password' => 'PasswordBaru1234',
            'password_confirmation' => 'PasswordBaru1234',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password']);
    expect($user->fresh()->password)->toBe($hash);
});

it('keeps account controls in the header and renders unique modal field ids', function (
    string $role,
    string $route,
) {
    $user = User::factory()->create(['role' => $role]);
    $response = $this->actingAs($user)->get(route($route))->assertOk();
    $dom = new DOMDocument();
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//header//a[@data-account-open="tte-profile-dialog"]')->length)->toBe(1);
    expect($xpath->query('//header//button[@data-theme-toggle]')->length)->toBe(1);
    expect($xpath->query('//header//form[@data-account-logout]')->length)->toBe(1);
    expect($xpath->query('//aside//form')->length)->toBe(0);
    expect($xpath->query('//aside//*[@data-theme-toggle]')->length)->toBe(0);
    expect(
        $xpath->query('//dialog[@id="tte-profile-dialog"]//form[@data-account-form]')->length,
    )->toBe(2);
    expect(
        $xpath->query('//dialog[@id="tte-logout-dialog"]//form/input[@name="_token"]')->length,
    )->toBe(1);
    $ids = [];
    foreach ($xpath->query('//*[@id]') as $element) {
        $ids[] = $element->getAttribute('id');
    }
    expect(count($ids))->toBe(count(array_unique($ids)));
})->with([
    'admin dashboard' => ['admin', 'admin.dashboard'],
    'verifier queue' => ['verifier', 'tickets.index'],
    'leader dashboard' => ['leader', 'leader.dashboard'],
    'profile fallback' => ['verifier', 'profile'],
]);

it('requires authentication for modal updates', function () {
    $this->patchJson(route('profile.update'), [])->assertUnauthorized();
    $this->postJson(route('profile.password'), [])->assertUnauthorized();
});

it('keeps the session until logout is confirmed and invalidates it on post', function () {
    $user = User::factory()->create(['role' => 'leader']);
    $this->actingAs($user)->get(route('leader.dashboard'))->assertOk()->assertSee('Ya, Keluar');
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});
