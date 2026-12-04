<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateLeader extends Command {
    protected $signature = 'tte:create-leader';

    protected $description = 'Create a monitoring-only leader account interactively';

    public function handle(): int {
        if (!$this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif; password tidak boleh melalui argumen shell.');

            return self::FAILURE;
        }
        $data = [
            'name' => $this->ask('Nama lengkap'),
            'email' => strtolower(trim((string) $this->ask('Email pimpinan'))),
            'password' => $this->secret(
                'Password (minimal 12 karakter, huruf besar/kecil dan angka)',
            ),
            'password_confirmation' => $this->secret('Ulangi password'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'leader',
        ]);
        $this->info('Akun pimpinan dibuat. Akses: dashboard dan profil.');

        return self::SUCCESS;
    }
}
