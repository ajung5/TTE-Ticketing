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
                return [
                    'status' => 'provider_accepted',
                    'error_code' => null,
                    'provider_message_id' => self::providerId($response->json('id.0')),
                    'provider_request_id' => self::providerId($response->json('requestid')),
                    'provider_process' => self::providerProcess($response->json('process')),
                    'provider_http_status' => $response->status(),
                ];
            }
            if ($response->successful() && $response->json('status') === false) {
                return [
                    'status' => 'failed',
                    'error_code' => self::rejectionCode($response->json('reason')),
                    'provider_request_id' => self::providerId($response->json('requestid')),
                    'provider_http_status' => $response->status(),
                ];
            }

            return [
                'status' => 'unknown',
                'error_code' => 'provider_result_unknown',
                'provider_http_status' => $response->status(),
            ];
        } catch (Throwable) {
            /* Never persist provider bodies, exception text or credentials. */
        }

        return ['status' => 'unknown', 'error_code' => 'provider_result_unknown'];
    }

    private static function providerId(mixed $value): ?string {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }
        $id = (string) $value;

        return preg_match('/\A[0-9]{1,32}\z/', $id) ? $id : null;
    }

    private static function providerProcess(mixed $value): ?string {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));

        return in_array(
            $value,
            [
                'pending',
                'processing',
                'waiting',
                'sent',
                'invalid',
                'failed',
                'expired',
                'url unreachable',
            ],
            true,
        )
            ? $value
            : null;
    }

    private static function rejectionCode(mixed $reason): string {
        // Only predefined codes: never store arbitrary response text or PII.
        return match (is_string($reason) ? strtolower(trim($reason)) : null) {
            'token invalid', 'invalid token' => 'provider_token_invalid',
            'insufficient quota' => 'provider_insufficient_quota',
            'target invalid' => 'provider_target_invalid',
            'input invalid' => 'provider_input_invalid',
            'device disconnected',
            'device not connected',
            'device disconnect'
                => 'provider_device_disconnected',
            default => 'provider_rejected',
        };
    }
}
