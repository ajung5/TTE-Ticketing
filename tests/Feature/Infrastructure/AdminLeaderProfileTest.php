<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('allows administrators to edit leader profile only and records an audit event', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $leader = User::factory()->create(['role' => 'leader', 'initials' => 'OLD', 'email_verified_at' => now(), 'remember_token' => 'old-token']);
    $oldEmail = $leader->email;
    $oldPassword = $leader->password;
    DB::table('password_reset_tokens')->insert(['email' => $oldEmail, 'token' => 'old-reset-token', 'created_at' => now()]);

    $this->actingAs($admin)->get(route('admin.leaders.index'))->assertOk()
        ->assertSee('Edit Profil')->assertSee('tte-edit-leader-' . $leader->id);
    $this->put(route('admin.leaders.update', $leader), [
        'name' => ' Pimpinan Baru ', 'email' => 'UPPER@example.test', 'initials' => 'PB',
        'role' => 'admin', 'password' => null, 'password_confirmation' => null,
    ])->assertRedirect(route('admin.leaders.index'));

    $leader->refresh();
    expect($leader->name)->toBe('Pimpinan Baru')
        ->and($leader->email)->toBe('upper@example.test')
        ->and($leader->initials)->toBe('PB')
        ->and($leader->role)->toBe('leader')
        ->and($leader->password)->toBe($oldPassword)
        ->and($leader->email_verified_at)->toBeNull()
        ->and($leader->remember_token)->not->toBe('old-token');
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $oldEmail]);
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id, 'action' => 'admin_updated_leader', 'target_type' => 'user', 'target_id' => $leader->id,
    ]);
});

it('rejects unauthorized edits, non-leader targets, and emails used by inactive accounts', function () {
    $leader = User::factory()->create(['role' => 'leader']);
    $other = User::factory()->create(['role' => 'verifier']);
    $inactive = User::factory()->create(['role' => 'leader']);
    $inactive->delete();
    $admin = User::factory()->create(['role' => 'admin']);
    $url = route('admin.leaders.update', $leader);
    $data = ['name' => 'Nama Baru', 'email' => $inactive->email];
    $this->put($url, $data)->assertRedirect(route('login'));
    $this->actingAs($leader)->put($url, $data)->assertForbidden();
    $this->actingAs($other)->put($url, $data)->assertForbidden();
    $this->actingAs($admin)->put(route('admin.leaders.update', $other), $data)->assertNotFound();
    $this->from(route('admin.leaders.index'))->put($url, $data)
        ->assertRedirect(route('admin.leaders.index'))->assertSessionHasErrors('email');
    $this->assertDatabaseHas('users', ['id' => $leader->id, 'email' => $leader->email]);
});

it('allows admin to replace a leader password with confirmation and invalidates old reset tokens', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $leader = User::factory()->create(['role' => 'leader', 'remember_token' => 'old-token']);
    $oldHash = $leader->password;
    $url = route('admin.leaders.update', $leader);
    $data = ['name' => $leader->name, 'email' => $leader->email];
    DB::table('password_reset_tokens')->insert(['email' => $leader->email, 'token' => 'reset-token', 'created_at' => now()]);
    $this->actingAs($admin)->from(route('admin.leaders.index'))
        ->put($url, $data + ['password' => 'Weak', 'password_confirmation' => 'Weak'])
        ->assertSessionHasErrors('password');
    $this->put($url, $data + ['password' => 'StrongExample123!', 'password_confirmation' => 'Different123!'])
        ->assertSessionHasErrors('password');
    $this->put($url, $data + ['password_confirmation' => 'StrongExample123!'])
        ->assertSessionHasErrors('password');
    expect($leader->fresh()->password)->toBe($oldHash);
    $this->put($url, $data + ['password' => 'StrongExample123!', 'password_confirmation' => 'StrongExample123!'])
        ->assertRedirect(route('admin.leaders.index'));
    $leader->refresh();
    expect(Hash::check('StrongExample123!', $leader->password))->toBeTrue()
        ->and($leader->password)->not->toBe($oldHash)
        ->and($leader->remember_token)->not->toBe('old-token')
        ->and($leader->role)->toBe('leader');
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $leader->email]);
    $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'admin_changed_leader_password', 'target_id' => $leader->id]);
});
