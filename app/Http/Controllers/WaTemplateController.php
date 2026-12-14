<?php

namespace App\Http\Controllers;

use App\Models\WaMessageTemplate;
use App\Services\ServiceGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaTemplateController extends Controller {
    private function check(Request $request): void {
        abort_unless(
            $request->user()?->isAdmin(),
            403,
            'Hanya admin yang dapat mengelola preset WhatsApp.',
        );
    }

    public function index(Request $request) {
        $this->check($request);
        $templates = WaMessageTemplate::query()
            ->get()
            ->filter(function (WaMessageTemplate $template) {
                return (WaMessageTemplate::TEMPLATE_SERVICE_CODES[$template->event_type] ??
                    null) ===
                    $template->service_code;
            })
            ->keyBy('event_type');
        return view('admin.wa-templates', compact('templates'));
    }

    public function testSend(Request $request, WaMessageTemplate $template, \App\Services\FonnteClient $fonnte) {
        $this->check($request);
        abort_unless((WaMessageTemplate::TEMPLATE_SERVICE_CODES[$template->event_type] ?? null) === $template->service_code, 404);
        abort_unless(app(\App\Services\ApplicantNotifier::class)->enabled('whatsapp'), 409, 'Kanal WhatsApp nonaktif.');
        $data = $request->validate(['to' => ['required', 'string', 'regex:/\A628[0-9]{8,12}\z/'], 'confirm_test' => ['required', 'accepted']]);
        $values = array_fill_keys(WaMessageTemplate::PLACEHOLDERS, '[contoh]');
        $values = array_replace($values, [
            '{nama_pemohon}' => 'Pemohon Contoh', '{nomor_tiket}' => 'TTE-UJI-0001',
            '{nama_verifikator}' => 'Petugas Contoh', '{inisial_verifikator}' => 'UJI',
            '{email}' => 'pegawai@example.invalid', '{nik}' => '************0001',
            '{nip}' => '[NIP contoh]', '{nomor_wa}' => '6280000000000',
            '{survey_url}' => 'https://example.invalid/survei/contoh', '{form_url}' => 'https://example.invalid/permohonan',
        ]);
        $audit = ['actor_id' => $request->user()->id, 'target_type' => 'wa_message_template',
            'target_id' => $template->id, 'created_at' => now(), 'updated_at' => now()];
        DB::table('audit_logs')->insert($audit + ['action' => 'admin_wa_template_test_requested']);
        $message = ServiceGuide::append(strtr($template->body, $values), $template->event_type, ServiceGuide::sampleTicket());
        $result = $fonnte->send($data['to'], "[PESAN UJI — bukan permohonan nyata]\n\n" . $message);
        $status = $result['status'] ?? 'unknown';
        DB::table('audit_logs')->insert($audit + ['action' => 'admin_wa_template_test_' . (in_array($status, ['provider_accepted','failed','unknown'], true) ? $status : 'unknown')]);
        $message = $status === 'provider_accepted' ? 'Pesan uji diterima Fonnte; periksa delivery di perangkat.' : 'Hasil pesan uji: ' . $status . '. Periksa provider sebelum mengulang.';
        return redirect()->route('admin.templates.index', ['preset' => $template->event_type])->with($status === 'provider_accepted' ? 'success' : 'error', $message);
    }

    public function update(Request $request, WaMessageTemplate $template) {
        $this->check($request);
        abort_unless(
            (WaMessageTemplate::TEMPLATE_SERVICE_CODES[$template->event_type] ?? null) ===
                $template->service_code,
            404,
            'Preset tidak aktif.',
        );
        $data = $request->validate(['body' => ['required', 'string', 'min:40', 'max:3500']]);
        $body = trim($data['body']);
        foreach (['{nama_pemohon}', '{nomor_tiket}'] as $required) {
            if (!str_contains($body, $required)) {
                throw ValidationException::withMessages([
                    'body' => "Preset harus menyertakan {$required}.",
                ]);
            }
        }
        // Tanda tangan petugas boleh berupa nama lengkap atau inisial yang ditetapkan admin.
        if (
            !str_contains($body, '{nama_verifikator}') &&
            !str_contains($body, '{inisial_verifikator}')
        ) {
            throw ValidationException::withMessages([
                'body' => 'Preset harus menyertakan {nama_verifikator} atau {inisial_verifikator}.',
            ]);
        }
        preg_match_all('/\{[^{}]+\}/u', $body, $matches);
        $unknown = array_diff($matches[0], WaMessageTemplate::PLACEHOLDERS);
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'body' => 'Placeholder tidak dikenal: ' . implode(', ', array_unique($unknown)),
            ]);
        }
        DB::transaction(function () use ($template, $request, $body) {
            $template->update(['body' => $body, 'updated_by' => $request->user()->id]);
            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'action' => 'admin_updated_wa_template',
                'target_type' => 'wa_message_template',
                'target_id' => $template->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
        return redirect()
            ->route('admin.templates.index', $request->input('return_preset') === $template->event_type ? ['preset' => $template->event_type] : [])
            ->with('success', 'Preset WhatsApp berhasil disimpan.');
    }
}
