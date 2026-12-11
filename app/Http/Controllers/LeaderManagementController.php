<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class LeaderManagementController extends Controller {
    private function authorizeAdmin(Request $request): void {
        abort_unless(
            $request->user()?->isAdmin(),
            403,
            'Hanya admin yang dapat mengelola akun pimpinan.',
        );
    }

    public function index(Request $request): Response {
        $this->authorizeAdmin($request);

        return response()
            ->view('admin.leaders', [
                'leaders' => User::query()->where('role', 'leader')->orderBy('name')->paginate(15),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse {
        $this->authorizeAdmin($request);
        $request->merge([
            'name' => is_string($request->input('name'))
                ? trim($request->input('name'))
                : $request->input('name'),
            'email' => is_string($request->input('email'))
                ? Str::lower(trim($request->input('email')))
                : $request->input('email'),
        ]);
        $data = $request->validate(
            [
                'name' => ['required', 'string', 'min:3', 'max:160'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => [
                    'required',
                    'confirmed',
                    Password::min(12)->mixedCase()->numbers()->symbols(),
                ],
            ],
            [
                'email.unique' =>
                    'Email ini sudah digunakan akun lain, termasuk akun nonaktif. Gunakan email berbeda.',
            ],
        );

        DB::transaction(function () use ($request, $data): void {
            $leader = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'leader',
            ]);
            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'action' => 'admin_created_leader',
                'target_type' => 'user',
                'target_id' => $leader->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.leaders.index')
            ->with(
                'success',
                'Akun pimpinan berhasil ditambahkan. Pimpinan dapat login untuk melihat dashboard dan mengelola profilnya.',
            );
    }

    public function update(Request $request, User $leader): RedirectResponse {
        $this->authorizeAdmin($request);
        abort_unless($leader->isLeader(), 404, 'Akun pimpinan tidak ditemukan.');

        $request->merge([
            '_leader_edit_id' => $leader->id,
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email'),
        ]);
        if (is_string($request->input('initials'))) {
            $request->merge(['initials' => trim($request->input('initials')) ?: null]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($leader->id)],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
            'initials' => ['nullable', 'string', 'max:12', 'regex:/\A[^\p{C}\p{Zl}\p{Zp}]+\z/u'],
        ], [
            'email.unique' => 'Email ini sudah digunakan akun lain, termasuk akun nonaktif.',
            'initials.regex' => 'Inisial tidak boleh mengandung karakter kontrol atau baris baru.',
        ]);

        DB::transaction(function () use ($request, $leader, $data): void {
            $account = User::whereKey($leader->id)->where('role', 'leader')->lockForUpdate()->firstOrFail();
            $oldEmail = $account->email;
            $emailChanged = $oldEmail !== $data['email'];

            $passwordChanged = isset($data['password']) && $data['password'] !== '';
            // Explicit allowlist; role and other account attributes are never accepted.
            $account->fill(\Illuminate\Support\Arr::only($data, ['name', 'email', 'initials']));
            if ($passwordChanged) {
                $account->password = $data['password']; // hashed by the User model cast
            }
            if ($emailChanged) {
                $account->email_verified_at = null;
            }
            if ($emailChanged || $passwordChanged) {
                $account->remember_token = Str::random(60);
            }
            $account->save();

            if ($emailChanged || $passwordChanged) {
                DB::table('password_reset_tokens')->whereIn('email', [$oldEmail, $account->email])->delete();
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $account->id)->delete();
                }
            }

            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'action' => $passwordChanged ? 'admin_changed_leader_password' : 'admin_updated_leader',
                'target_type' => 'user',
                'target_id' => $account->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $page = max(1, $request->integer('page', 1));
        return redirect()
            ->route('admin.leaders.index', $page > 1 ? ['page' => $page] : [])
            ->with('success', !empty($data['password']) ? 'Profil pimpinan berhasil diperbarui dan password diganti.' : 'Profil pimpinan berhasil diperbarui.');
    }
}
