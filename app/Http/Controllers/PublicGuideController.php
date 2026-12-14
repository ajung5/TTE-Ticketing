<?php

namespace App\Http\Controllers;

use App\Services\ServiceGuide;
use Illuminate\Http\Response;

class PublicGuideController extends Controller {
    public function __invoke(string $guide): Response {
        $file = ServiceGuide::FILES[$guide] ?? null;
        abort_unless($file !== null, 404);
        $path = resource_path('guides/' . $file);
        abort_unless(is_file($path), 404);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}
