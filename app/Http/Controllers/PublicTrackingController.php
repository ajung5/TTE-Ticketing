<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\ActiveTicketGuard;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class PublicTrackingController extends Controller {
    public function show(Request $request): Response {
        $number = $request->query('ticket', '');
        $number =
            is_string($number) && preg_match('/\ATTE-[0-9]{8}-[0-9]{1,8}\z/', $number)
                ? $number
                : '';

        return $this->render($number);
    }

    public function search(Request $request, ActiveTicketGuard $guard): Response {
        $input = $request->only(['ticket', 'identity']);
        $validator = Validator::make($input, [
            'ticket' => ['required', 'string', 'max:40'],
            'identity' => ['required', 'string', 'max:255'],
        ]);
        $number = is_string($input['ticket'] ?? null) ? strtoupper(trim($input['ticket'])) : '';
        $number = substr($number, 0, 40);
        if ($validator->fails()) {
            return $this->render($number, null, true);
        }
        $identity = trim($input['identity']);
        $ticket = Ticket::where('ticket_number', $number)
            ->where('source', '!=', 'simulated')
            ->first();
        $matched = false;
        if ($ticket) {
            if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
                foreach ([$ticket->email, $ticket->directory_email] as $email) {
                    if ($email && hash_equals(strtolower(trim($email)), strtolower($identity))) {
                        $matched = true;
                    }
                }
            } else {
                $fingerprints = $guard->fingerprints($identity, $identity);
                foreach (['nik', 'nip'] as $key) {
                    $stored = $ticket->{'applicant_' . $key . '_hash'};
                    if (
                        $stored &&
                        $fingerprints[$key] &&
                        hash_equals($stored, $fingerprints[$key])
                    ) {
                        $matched = true;
                    }
                }
            }
        }

        return $this->render($number, $matched ? $ticket : null, !$matched);
    }

    private function render(
        string $number,
        ?Ticket $ticket = null,
        bool $failed = false,
    ): Response {
        return response()
            ->view('public.tracking', compact('number', 'ticket', 'failed'), $failed ? 422 : 200)
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }
}
