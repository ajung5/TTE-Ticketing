<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function leaderAccountPayload(array $overrides = []): array {
    return array_merge(
        [
            'name' => 'Pimpinan Pengujian',
            'email' => 'pimpinan@example.test',
            'password' => 'PasswordKuat123!',
            'password_confirmation' => 'PasswordKuat123!',
        ],
        $overrides,
    );
}

it('allows admin to create a leader with a hashed password and audit record', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->post(
            route('admin.leaders.store'),
            leaderAccountPayload([
                'email' => ' PIMPINAN@example.test ',
                'role' => 'admin',
            ]),
        )
        ->assertRedirect(route('admin.leaders.index'))
        ->assertSessionHasNoErrors();

    $leader = User::where('email', 'pimpinan@example.test')->firstOrFail();
    expect($leader->role)->toBe('leader');
    expect(Hash::check('PasswordKuat123!', $leader->password))->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id,
        'target_id' => $leader->id,
        'action' => 'admin_created_leader',
    ]);
    $this->get(route('admin.leaders.index'))
        ->assertOk()
        ->assertSee($leader->name)
        ->assertSee($leader->email);
    $this->actingAs($leader)->get(route('dashboard'))->assertRedirect(route('leader.dashboard'));
    $this->get(route('tickets.index'))->assertForbidden();
});

it('requires login to view or create leader accounts', function () {
    $this->get(route('admin.leaders.index'))->assertRedirect(route('login'));
    $this->post(route('admin.leaders.store'), leaderAccountPayload())->assertRedirect(
        route('login'),
    );
    $this->assertDatabaseMissing('users', ['email' => 'pimpinan@example.test']);
});

it('denies non admin roles access to leader management', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)->get(route('admin.leaders.index'))->assertForbidden();
    $this->post(route('admin.leaders.store'), leaderAccountPayload())->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => 'pimpinan@example.test']);
    $this->assertDatabaseMissing('audit_logs', ['action' => 'admin_created_leader']);
})->with(['verifier', 'leader']);

it(
    'rejects emails belonging to existing or deleted accounts without changing their role',
    function (bool $deleted) {
        $existing = User::factory()->create([
            'role' => 'verifier',
            'email' => 'pimpinan@example.test',
        ]);
        if ($deleted) {
            $existing->delete();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.leaders.store'), leaderAccountPayload())
            ->assertSessionHasErrors([
                'email' =>
                    'Email ini sudah digunakan akun lain, termasuk akun nonaktif. Gunakan email berbeda.',
            ]);
        expect($existing->fresh()->role)->toBe('verifier');
        expect($existing->fresh()->trashed())->toBe($deleted);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'admin_created_leader']);
    },
)->with(['active' => false, 'deleted' => true]);

it('rejects invalid leader account input', function (array $input, array $errors) {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('admin.leaders.store'), $input)
        ->assertSessionHasErrors($errors);
    $this->assertDatabaseMissing('users', ['role' => 'leader']);
})->with([
    'required' => [[], ['name', 'email', 'password']],
    'weak password' => [
        leaderAccountPayload(['password' => 'short', 'password_confirmation' => 'short']),
        ['password'],
    ],
    'confirmation mismatch' => [
        leaderAccountPayload(['password_confirmation' => 'Different123!']),
        ['password'],
    ],
    'array name' => [leaderAccountPayload(['name' => ['invalid']]), ['name']],
    'array email' => [leaderAccountPayload(['email' => ['invalid']]), ['email']],
    'invalid email' => [leaderAccountPayload(['email' => 'not-an-email']), ['email']],
]);

it('escapes leader names and lists only leader accounts', function () {
    User::factory()->create(['role' => 'leader', 'name' => '<script>alert(1)</script>']);
    User::factory()->create(['role' => 'verifier', 'name' => 'Petugas Rahasia']);
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.leaders.index'))
        ->assertOk()
        ->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('Petugas Rahasia');
});
