<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class FonnteClient {
    /** No HTTP retry: a timeout can happen after provider acceptance. */
    public function send(string $phone, string $message): array {
        if (!config('applicant_notifications.fonnte_token')) {
            return ['status' => 'failed', 'error_code' => 'missing_token'];
        }
        if (!preg_match('/\A628[0-9]{8,12}\z/', $phone)) {
            return ['status' => 'failed', 'error_code' => 'invalid_phone'];
        }
        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => config('applicant_notifications.fonnte_token')])
                ->connectTimeout(5)
                ->timeout(20)
                ->post('https://api.fonnte.com/send', [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => '62',
                    'preview' => false,
                    'connectOnly' => true,
                ]);
            if ($response->successful() && $response->json('status') === true) {
                return ['status' => 'provider_accepted', 'error_code' => null];
            }
            if ($response->successful() && $response->json('status') === false) {
                return ['status' => 'failed', 'error_code' => 'provider_rejected'];
            }
        } catch (Throwable) {
            /* Never persist provider bodies, exception text or credentials. */
        }

        return ['status' => 'unknown', 'error_code' => 'provider_result_unknown'];
    }
}
