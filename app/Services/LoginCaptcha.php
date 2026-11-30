<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LoginCaptcha {
    private const TEST_SITE_KEYS = [
        '1x00000000000000000000AA',
        '2x00000000000000000000AB',
        '1x00000000000000000000BB',
        '2x00000000000000000000BB',
        '3x00000000000000000000FF',
    ];

    private const TEST_SECRET_KEYS = [
        '1x0000000000000000000000000000000AA',
        '2x0000000000000000000000000000000AA',
        '3x0000000000000000000000000000000AA',
    ];

    private function usingTestKeys(): bool {
        return in_array(config('tte.turnstile.site_key'), self::TEST_SITE_KEYS, true) ||
            in_array(config('tte.turnstile.secret_key'), self::TEST_SECRET_KEYS, true);
    }

    public function configured(): bool {
        if (
            blank(config('tte.turnstile.site_key')) ||
            blank(config('tte.turnstile.secret_key')) ||
            blank(config('tte.turnstile.hostname'))
        ) {
            return false;
        }

        if ($this->usingTestKeys()) {
            return app()->environment('local') &&
                in_array(config('tte.turnstile.site_key'), self::TEST_SITE_KEYS, true) &&
                in_array(config('tte.turnstile.secret_key'), self::TEST_SECRET_KEYS, true);
        }

        return true;
    }

    public function verify(string $token): bool {
        if (!$this->configured() || trim($token) === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('tte.turnstile.secret_key'),
                    'response' => $token,
                ]);

            if (!$response->successful()) {
                return false;
            }

            $result = $response->json();

            if (!is_array($result) || ($result['success'] ?? false) !== true) {
                return false;
            }

            // Testing keys are permitted only in local development.
            // Siteverify still must return a successful response.
            if (app()->environment('local') && $this->usingTestKeys()) {
                return true;
            }

            // Strict validation for real Turnstile credentials.
            return ($result['action'] ?? null) === 'tte_login' &&
                is_string($result['hostname'] ?? null) &&
                strtolower($result['hostname']) ===
                    strtolower((string) config('tte.turnstile.hostname'));
        } catch (\Throwable $exception) {
            Log::warning('Validasi CAPTCHA login tidak tersedia.', [
                'exception_class' => get_class($exception),
            ]);

            return false;
        }
    }
}
