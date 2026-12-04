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
            'Hanya admin yang dapat menambahkan akun pimpinan.',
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
}
