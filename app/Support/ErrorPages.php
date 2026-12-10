<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ErrorPages {
    private const PAGES = [
        400 => [
            'Bad Request',
            'Ups, permintaannya belum pas.',
            'Sepertinya ada data yang tidak sesuai. Coba kembali dan periksa isianmu.',
            'TTE-REQ-001',
            'alert',
        ],
        401 => [
            'Unauthorized',
            'Login dulu, yuk!',
            'Kamu perlu masuk ke akunmu untuk melanjutkan.',
            'TTE-AUTH-001',
            'lock',
        ],
        403 => [
            'Forbidden',
            'Oops, aksesnya terbatas.',
            'Kamu belum punya izin untuk membuka halaman ini. Kalau merasa seharusnya bisa, hubungi admin layanan.',
            'TTE-AUTH-002',
            'lock',
        ],
        404 => [
            'Not Found',
            'Oops, sepertinya kamu tersesat!',
            'Halaman yang kamu cari mungkin sudah pindah, dihapus, atau memang tidak pernah ada.\nYuk, kembali ke halaman utama.',
            'TTE-RES-001',
            'compass',
        ],
        405 => [
            'Method Not Allowed',
            'Jalur ini nggak bisa dipakai.',
            'Cara mengakses halaman ini belum sesuai. Gunakan tombol yang tersedia.',
            'TTE-REQ-002',
            'alert',
        ],
        409 => [
            'Conflict',
            'Ada perubahan, nih.',
            'Data atau status tiket mungkin baru saja berubah. Cek informasi terbaru sebelum melanjutkan.',
            'TTE-TKT-003',
            'refresh',
        ],
        419 => [
            'Page Expired',
            'Sesi kamu sudah habis.',
            'Demi keamanan, formulir ini sudah kedaluwarsa. Buka ulang halaman dan isi kembali data yang diperlukan.',
            'TTE-AUTH-003',
            'clock',
        ],
        422 => [
            'Unprocessable Content',
            'Sedikit lagi, kok!',
            'Ada data yang belum sesuai atau belum lengkap. Periksa kembali informasi yang kamu masukkan.',
            'TTE-VAL-001',
            'alert',
        ],
        429 => [
            'Too Many Requests',
            'Pelan-pelan dulu, ya.',
            'Kamu sudah melakukan terlalu banyak percobaan. Tunggu sebentar sebelum mencoba lagi.',
            'TTE-SEC-001',
            'clock',
        ],
        500 => [
            'Internal Server Error',
            'Waduh, sistem lagi bermasalah.',
            'Ada kendala di sisi kami. Tenang, coba lagi nanti atau sampaikan kode referensi ke admin layanan.',
            'TTE-SYS-001',
            'alert',
        ],
        502 => [
            'Bad Gateway',
            'Sistem belum nyambung.',
            'Koneksi antar-layanan sedang bermasalah. Coba akses kembali setelah beberapa saat.',
            'TTE-INF-001',
            'alert',
        ],
        503 => [
            'Service Unavailable',
            'Kami lagi siap-siap, nih.',
            'Layanan sedang tidak tersedia atau dalam pemeliharaan. Silakan kembali beberapa saat lagi.',
            'TTE-SYS-002',
            'tools',
        ],
        504 => [
            'Gateway Timeout',
            'Sistem butuh waktu lebih lama.',
            'Layanan belum merespons tepat waktu. Periksa status terakhir sebelum mengulangi pengajuan.',
            'TTE-INF-002',
            'clock',
        ],
    ];

    public static function requestId(Request $request): string {
        // Never trust a client-provided correlation ID.
        if (!$request->attributes->has('tte.request_id')) {
            $request->attributes->set('tte.request_id', (string) Str::uuid());
        }

        return $request->attributes->get('tte.request_id');
    }

    public static function details(int $status, ?string $route): array {
        [$name, $title, $description, $code, $icon] =
            self::PAGES[$status] ?? self::PAGES[$status >= 500 ? 500 : 400];

        $route ??= '';
        if ($status === 503 && $route === 'public.lookup-nik') {
            $code = 'TTE-DIR-001';
            $description = 'Direktori email dinas sedang tidak tersedia. Coba lagi nanti.';
        } elseif ($status === 409 && $route === 'tickets.claim') {
            $code = 'TTE-TKT-002';
            $description = 'Tiket mungkin sudah diambil verifikator lain. Cek antrean terbaru, ya.';
        } elseif (
            in_array($status, [409, 422], true) &&
            (str_starts_with($route, 'tickets.whatsapp') ||
                str_starts_with($route, 'tickets.applicant-notifications.') ||
                str_starts_with($route, 'tickets.reset-resends.') ||
                str_starts_with($route, 'admin.templates.'))
        ) {
            $code = $status === 409 ? 'TTE-WA-002' : 'TTE-WA-001';
            $description =
                'Notifikasi belum bisa diproses. Cek status pengiriman atau pengaturan kanal terlebih dahulu.';
        } elseif (
            in_array($status, [409, 422], true) &&
            (str_starts_with($route, 'tickets.ams-links.') || $route === 'tickets.verify-whatsapp')
        ) {
            $code = $status === 409 ? 'TTE-AMS-001' : 'TTE-AMS-002';
            $description =
                'Cek kembali hasil pemeriksaan AMS dan status tiket sebelum melanjutkan.';
        } elseif ($status === 404 && str_starts_with($route, 'tickets.')) {
            $code = 'TTE-TKT-001';
        }

        // Use only known, same-origin GET destinations; never replay a failed POST.
        $href = '/';
        $action = 'Ke halaman utama';
        if ($status === 401) {
            $href = '/login';
            $action = 'Masuk ke akun';
        } elseif ($status === 409 && str_starts_with($route, 'tickets.')) {
            $href = '/tickets';
            $action = 'Lihat antrean terbaru';
        } elseif ($status === 409 && str_starts_with($route, 'admin.transfers.')) {
            $href = '/admin/pengalihan-tiket';
            $action = 'Lihat status terbaru';
        } elseif ($status === 419 && str_starts_with($route, 'public.')) {
            $href = '/permohonan';
            $action = 'Buka formulir baru';
        }

        return compact('status', 'name', 'title', 'description', 'code', 'icon', 'href', 'action');
    }

    /** Render only framework exception responses; preserve deliberate form/survey/tracking responses. */
    public static function exception(
        Response $response,
        Request $request,
        ?Throwable $exception = null,
    ): Response {
        $status = $response->getStatusCode();
        if (
            $status < 400 ||
            !isset(self::PAGES[$status]) ||
            $exception instanceof \Illuminate\Http\Exceptions\HttpResponseException
        ) {
            return $response;
        }

        // Local debug pages remain available to developers, never in production.
        if (app()->environment('local') && config('app.debug') && $status >= 500) {
            return $response;
        }

        $page = self::details($status, $request->route()?->getName());
        // Only expose explicitly approved, constant domain messages, never arbitrary exception text.
        $message = $exception?->getMessage();
        if (
            in_array($status, [403, 409, 422], true) &&
            in_array(
                $message,
                [
                    'Tiket bukan milik Anda.',
                    'Tiket sudah diambil verifikator lain.',
                    'Tiket sudah mempunyai catatan tindak lanjut dan tidak dapat dilepas.',
                    'Hanya tiket yang sedang diproses dapat dialihkan.',
                    'Verifikator tujuan tidak aktif.',
                    'Tiket sudah ditangani oleh verifikator yang dipilih.',
                    'Fonnte AMS belum diaktifkan.',
                    'Hasil AMS berubah. Muat ulang dan periksa pesan terbaru.',
                    'Notifikasi AMS sudah tidak berlaku atau kanal dinonaktifkan.',
                    'Notifikasi tidak dapat dikirim ulang. Periksa status penyedia.',
                    'Pesan manual sudah pernah dibuka atau dikonfirmasi.',
                    'Lengkapi pemeriksaan AMS sebelum mengirim notifikasi.',
                    'Buka WhatsApp atau tunggu penerimaan Fonnte terlebih dahulu.',
                    'Tiket belum dapat diselesaikan. Tindak lanjuti hasil AMS atau pengajuan ulang.',
                    'Sertifikat harus aktif dan WA terverifikasi sebelum tiket diselesaikan.',
                    'Notifikasi layanan masih diproses. Tunggu hasil antrean sebelum menyelesaikan tiket.',
                    'Kanal belum diaktifkan.',
                    'Kanal WhatsApp nonaktif.',
                    'Pesan ini sudah dikonfirmasi.',
                    'Pesan sudah dikonfirmasi.',
                ],
                true,
            )
        ) {
            $page['description'] = $message;
            if ($message === 'Hasil AMS berubah. Muat ulang dan periksa pesan terbaru.') {
                $page['code'] = 'TTE-AMS-001';
            }
        }
        $id = self::requestId($request);
        $request->attributes->set('tte.error_code', $page['code']);
        $json =
            $request->is('api/*') ||
            $request->expectsJson() ||
            str_contains((string) $response->headers->get('Content-Type'), 'json');

        if ($json) {
            // Existing validation errors and business messages are left intact.
            // Never return stack traces or exception messages for 5xx.
            if ($status >= 500) {
                $replacement = response()->json(
                    [
                        'message' => $page['description'],
                        'error_code' => $page['code'],
                        'request_id' => $id,
                    ],
                    $status,
                );
                return self::copyHeaders($response, $replacement);
            }

            return self::decorateJson($response, $page['code'], $id, true);
        }

        try {
            $theme = $request->hasSession()
                ? $request->session()->get('tte.theme', 'light')
                : 'light';
            $replacement = response()->view(
                'errors.tte',
                [
                    'page' => $page,
                    'requestId' => $id,
                    'theme' => $theme === 'dark' ? 'dark' : 'light',
                ],
                $status,
            );
        } catch (Throwable) {
            // The error page itself must not cause another exception.
            $replacement = response(
                $page['title'] . "\n" . $page['description'] . "\n" . $page['code'] . ' / ' . $id,
                $status,
            )->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return self::copyHeaders($response, $replacement);
    }

    private static function copyHeaders(Response $original, Response $replacement): Response {
        foreach ($original->headers->all() as $name => $values) {
            if (
                !in_array(
                    strtolower($name),
                    [
                        'content-type',
                        'content-length',
                        'content-encoding',
                        'transfer-encoding',
                        'etag',
                        'last-modified',
                        'set-cookie',
                    ],
                    true,
                )
            ) {
                $replacement->headers->set($name, $values);
            }
        }
        foreach ($original->headers->getCookies() as $cookie) {
            $replacement->headers->setCookie($cookie);
        }

        return $replacement;
    }

    private static function decorateJson(
        Response $response,
        string $code,
        string $id,
        bool $stripDebug = false,
    ): Response {
        if (!str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return $response;
        }

        $body = json_decode((string) $response->getContent());
        if (!is_object($body)) {
            return $response;
        }

        if ($stripDebug && !app()->environment('local')) {
            unset($body->exception, $body->file, $body->line, $body->trace);
        }
        $body->error_code = $code;
        $body->request_id = $id;
        $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded !== false) {
            $response->setContent($encoded);
            $response->headers->remove('Content-Length');
            $response->headers->remove('ETag');
        }

        return $response;
    }

    /** Add diagnostics to both explicit responses and exception responses without altering their HTTP status. */
    public static function finish(Response $response, Request $request): Response {
        $id = self::requestId($request);
        $response->headers->set('X-Request-ID', $id);
        $status = $response->getStatusCode();
        if ($status < 400) {
            return $response;
        }

        $route = $request->route()?->getName();
        if (
            $status === 429 &&
            $route === 'public.tracking.search' &&
            !$request->expectsJson() &&
            !$request->attributes->has('tte.error_code')
        ) {
            $response = self::exception($response, $request);
            $response->headers->set('X-Request-ID', $id);
        }
        $code =
            $request->attributes->get('tte.error_code') ?? self::details($status, $route)['code'];
        $response->headers->set('X-Error-Code', $code);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response = self::decorateJson($response, $code, $id);

        // Avoid flood logging anonymous 404s/validation errors. No URL, payload,
        // headers, IP, NIK, token, SQL, exception message, or trace in this channel.
        if (
            !$request->attributes->has('tte.error_logged') &&
            !app()->runningUnitTests() &&
            ($status >= 500 || in_array($status, [401, 403, 409, 419, 429], true))
        ) {
            $request->attributes->set('tte.error_logged', true);
            try {
                Log::build([
                    'driver' => 'daily',
                    'path' => storage_path('logs/tte-errors.log'),
                    'level' => 'warning',
                    'days' => 14,
                    'formatter' => \Monolog\Formatter\JsonFormatter::class,
                ])->log($status >= 500 ? 'error' : 'warning', 'tte_http_error', [
                    'error_code' => $code,
                    'http_status' => $status,
                    'request_id' => $id,
                    'route' => $route,
                    'method' => $request->method(),
                ]);
            } catch (Throwable) {
                // Diagnostics must never interrupt the original response.
            }
        }

        return $response;
    }
}
