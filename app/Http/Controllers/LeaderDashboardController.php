<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\LeaderPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class LeaderDashboardController extends Controller {
    public function index(Request $request, LeaderPeriod $periods): Response {
        abort_unless($request->user()->isLeader(), 403);
        $period = $periods->resolve($request);
        $base = Ticket::query()->where('source', '!=', 'simulated');
        $inPeriod = fn($q, $column) => $q
            ->where($column, '>=', $period['startUtc'])
            ->where($column, '<', $period['endUtc']);
        $incoming = $inPeriod(clone $base, 'created_at');
        $counts = (clone $incoming)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $summary = [
            'incoming' => (int) $counts->sum(),
            'completed' => $inPeriod(clone $base, 'completed_at')->where('status', 'Done')->count(),
            'active_now' => (clone $base)->whereIn('status', ['Open', 'In Progress'])->count(),
            'open' => (int) ($counts['Open'] ?? 0),
            'progress' => (int) ($counts['In Progress'] ?? 0),
            'done' => (int) ($counts['Done'] ?? 0),
            'returned' => (int) ($counts['Returned'] ?? 0),
        ];
        $services = (clone $incoming)
            ->selectRaw('layanan, COUNT(*) AS total')
            ->groupBy('layanan')
            ->orderBy('layanan')
            ->get();
        $trend = [];
        for (
            $day = $period['start'];
            $day < $period['end'];
            $day = match ($period['bucket']) {
                'H:00' => $day->addHour(),
                'Y-m' => $day->addMonth(),
                default => $day->addDay(),
            }
        ) {
            $trend[$day->format($period['bucket'])] = 0;
        }
        foreach ((clone $incoming)->select('id', 'created_at')->lazyById(500) as $ticket) {
            $key = $ticket->created_at->timezone('Asia/Jakarta')->format($period['bucket']);
            $trend[$key] = ($trend[$key] ?? 0) + 1;
        }
        // Include deactivated staff for historical attribution; no applicant identities are loaded.
        $performance = User::withTrashed()
            ->where('role', 'verifier')
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at'])
            ->mapWithKeys(
                fn($u) => [
                    $u->id => [
                        'name' => $u->name,
                        'inactive' => $u->deleted_at !== null,
                        'claimed' => 0,
                        'completed' => 0,
                        'returned' => 0,
                        'active' => 0,
                        'seconds' => 0,
                        'timed' => 0,
                    ],
                ],
            )
            ->all();
        $claimed = $inPeriod(clone $base, 'claimed_at')
            ->whereNotNull('claimed_by')
            ->selectRaw('claimed_by, COUNT(*) AS total')
            ->groupBy('claimed_by')
            ->pluck('total', 'claimed_by');
        $active = (clone $base)
            ->whereIn('status', ['Open', 'In Progress'])
            ->whereNotNull('claimed_by')
            ->selectRaw('claimed_by, COUNT(*) AS total')
            ->groupBy('claimed_by')
            ->pluck('total', 'claimed_by');
        $returned = DB::table('ticket_activities')
            ->join('tickets', 'tickets.id', '=', 'ticket_activities.ticket_id')
            ->where('tickets.source', '!=', 'simulated')
            ->where('ticket_activities.action', 'returned_for_correction')
            ->where('ticket_activities.created_at', '>=', $period['startUtc'])
            ->where('ticket_activities.created_at', '<', $period['endUtc'])
            ->selectRaw('actor_id, COUNT(DISTINCT ticket_id) AS total')
            ->groupBy('actor_id')
            ->pluck('total', 'actor_id');
        foreach ($performance as $id => &$row) {
            $row['claimed'] = (int) ($claimed[$id] ?? 0);
            $row['active'] = (int) ($active[$id] ?? 0);
            $row['returned'] = (int) ($returned[$id] ?? 0);
        }
        unset($row);
        foreach (
            $inPeriod(clone $base, 'completed_at')
                ->where('status', 'Done')
                ->select('id', 'claimed_by', 'claimed_at', 'completed_at')
                ->lazyById(500)
            as $ticket
        ) {
            $id = $ticket->claimed_by;
            if (!isset($performance[$id])) {
                continue;
            }
            $performance[$id]['completed']++;
            if ($ticket->claimed_at && $ticket->claimed_at <= $ticket->completed_at) {
                $performance[$id]['seconds'] += $ticket->claimed_at->diffInSeconds(
                    $ticket->completed_at,
                );
                $performance[$id]['timed']++;
            }
        }

        return response()
            ->view(
                'leader.dashboard',
                compact('period', 'summary', 'services', 'trend', 'performance'),
            )
            ->header('Cache-Control', 'private, no-store');
    }
}
