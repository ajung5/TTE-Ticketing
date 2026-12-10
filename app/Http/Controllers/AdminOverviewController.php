<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AdminOverviewController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Akses khusus admin.');
        $days = $request->query('days') === '30' ? 30 : 7;
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $start = $today->subDays($days - 1);
        $end = $today->addDay();
        $trend = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->addDays($i);
            $trend[] = ['date' => $date->format('Y-m-d'), 'label' => $date->format('d/m')];
        }

        // Two bounded aggregate queries, independent of ticket volume and DB date functions.
        foreach (['incoming' => 'created_at', 'completed' => 'completed_at'] as $metric => $column) {
            $clauses = [];
            $bindings = [];
            for ($i = 0; $i < $days; $i++) {
                $date = $start->addDays($i);
                $clauses[] = "COUNT(CASE WHEN {$column} >= ? AND {$column} < ? THEN 1 END) AS d{$i}";
                $bindings[] = $date->utc()->toDateTimeString();
                $bindings[] = $date->addDay()->utc()->toDateTimeString();
            }
            $query = Ticket::query()->where($column, '>=', $start->utc())
                ->where($column, '<', $end->utc());
            if ($metric === 'completed') {
                $query->where('status', 'Done');
            }
            $row = $query->selectRaw(implode(', ', $clauses), $bindings)->first();
            foreach ($trend as $i => $point) {
                $trend[$i][$metric] = (int) $row->{'d'.$i};
            }
        }

        $counts = Ticket::query()->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $statuses = [];
        foreach (['Open' => 'Belum diambil', 'In Progress' => 'Diproses', 'Done' => 'Selesai', 'Returned' => 'Perlu pengajuan ulang'] as $key => $label) {
            $statuses[] = ['label' => $label, 'count' => (int) ($counts[$key] ?? 0)];
        }
        $total = (int) $counts->sum();
        $other = $total - array_sum(array_column($statuses, 'count'));
        if ($other > 0) {
            $statuses[] = ['label' => 'Lainnya', 'count' => $other];
        }
        $hours = max(1, (int) config('tte.ticket_attention_hours', 24));
        $cutoff = now()->subHours($hours);
        $attention = [
            'hours' => $hours,
            'waiting' => Ticket::where('status', 'Open')->where('created_at', '<', $cutoff)->count(),
            'idle' => Ticket::where('status', 'In Progress')->where('updated_at', '<', $cutoff)->count(),
        ];
        $waitingApplicant = Ticket::where('status', 'In Progress')->where('awaiting_applicant_action', true)->count();
        $peak = max(1, max(array_column($trend, 'incoming')), max(array_column($trend, 'completed')));
        $todayCounts = $trend[$days - 1];

        return view('admin.overview', compact('days', 'trend', 'statuses', 'total', 'attention', 'waitingApplicant', 'peak', 'todayCounts'));
    }
}
