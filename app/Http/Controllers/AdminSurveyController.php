<?php

namespace App\Http\Controllers;

use App\Models\ServiceSurveyResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSurveyController extends Controller {
    public function index(Request $request) {
        abort_unless($request->user()?->isAdmin(), 403);
        $summary = ServiceSurveyResponse::query()
            ->selectRaw(
                'COUNT(*) as total, AVG(overall_rating) as overall, AVG(staff_rating) as staff, AVG(clarity_rating) as clarity, AVG(speed_rating) as speed',
            )
            ->first();
        $perService = ServiceSurveyResponse::query()
            ->join('tickets', 'tickets.id', '=', 'service_survey_responses.ticket_id')
            ->select('tickets.layanan')
            ->selectRaw('COUNT(*) as total, AVG(overall_rating) as average')
            ->groupBy('tickets.layanan')
            ->orderBy('tickets.layanan')
            ->get();
        $responses = ServiceSurveyResponse::query()
            ->with('ticket:id,ticket_number,layanan')
            ->latest()
            ->paginate(15);

        return response()
            ->view('admin.surveys', compact('summary', 'perService', 'responses'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function export(Request $request) {
        abort_unless($request->user()?->isAdmin(), 403);
        $lastId = ServiceSurveyResponse::query()->max('id') ?? 0;

        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'action' => 'admin_exported_survey_responses',
            'target_type' => 'survey',
            'target_id' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->streamDownload(function () use ($lastId) {
            $out = fopen('php://output', 'wb');
            // UTF-8 BOM for spreadsheet software; no manual concatenation of cells.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Waktu (WIB)', 'Nomor Tiket', 'Jenis Layanan', 'Nama Pengisi Survei',
                'Kepuasan Umum', 'Pelayanan Petugas', 'Kejelasan Informasi',
                'Kecepatan Penanganan', 'Saran / Masukan',
            ], ',', '"', '');
            $responses = ServiceSurveyResponse::query()
                ->with('ticket:id,ticket_number,layanan')
                ->where('id', '<=', $lastId)
                ->lazyById(500);
            foreach ($responses as $response) {
                fputcsv($out, [
                    $response->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '',
                    self::csvText($response->ticket?->ticket_number),
                    self::csvText($response->ticket?->layanan),
                    self::csvText($response->respondent_name),
                    $response->overall_rating,
                    $response->staff_rating,
                    $response->clarity_rating,
                    $response->speed_rating,
                    self::csvText($response->feedback),
                ], ',', '"', '');
            }
            fclose($out);
        }, 'tte-hasil-survei-' . now('Asia/Jakarta')->format('Y-m-d-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private static function csvText(?string $value): string {
        $value = $value ?? '';
        // Neutralize formulas and leading spreadsheet control characters.
        return preg_match('/\A(?:[\s\p{C}]*[=+\-@]|[\t\r\n])/u', $value)
            ? "'" . $value
            : $value;
    }
}
