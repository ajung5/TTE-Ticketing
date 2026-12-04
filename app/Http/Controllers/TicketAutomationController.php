<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketAutomationSettings;
use App\Services\TicketCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketAutomationController extends Controller {
    public function index(Request $request, TicketAutomationSettings $settings, TicketCompletionService $completion) {
        abort_unless($request->user()->isAdmin(), 403);
        $policy = $settings->current();
        $base = Ticket::where('status', 'In Progress')->whereNotNull('auto_close_at');
        $stats = [
            'enrolled' => (clone $base)->count(),
            'due' => (clone $base)->where('auto_close_at', '<=', now())->count(),
            'blocked' => (clone $base)->where('auto_close_at', '<=', now())->whereNotNull('auto_close_blocked_reason')->count(),
            'closed' => Ticket::where('closed_by_type', 'automatic')->where('auto_closed_at', '>=', now('Asia/Jakarta')->startOfDay()->utc())->count(),
        ];
        $tickets = (clone $base)->orderBy('auto_close_at')->paginate(20);
        return view('admin.ticket-automation', compact('policy', 'stats', 'tickets', 'completion'));
    }
    public function update(Request $request, TicketAutomationSettings $settings) {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'hours' => ['required', Rule::in([12, 24, 48, 72])],
            'warning_hours' => ['required', Rule::in([1, 2, 4, 6])],
        ]);
        DB::transaction(function () use ($settings, $data, $request) {
            $settings->current(true);
            DB::table('ticket_automation_settings')->where('id', 1)->update($data + ['updated_at' => now()]);
            DB::table('audit_logs')->insert(['actor_id' => $request->user()->id,
                'action' => 'admin_updated_ticket_automation', 'target_type' => 'ticket_automation_settings',
                'target_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        });
        return back()->with('success', 'Pengaturan otomatisasi disimpan. Deadline tiket yang sudah terdaftar tetap.');
    }
}
