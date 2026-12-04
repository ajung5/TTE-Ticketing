<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketAutomationSettings;
use App\Services\TicketCompletionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoCloseTickets extends Command {
    protected $signature = 'tte:auto-close-tickets {--dry-run : Evaluate without mutation or sending messages}';
    protected $description = 'Evaluate enrolled tickets at their 24-hour or configured deadline';

    public function handle(TicketAutomationSettings $settings, TicketCompletionService $completion): int {
        $dry = (bool) $this->option('dry-run');
        if (!$settings->current()->enabled && !$dry) {
            $this->info('Auto-close disabled.');
            return self::SUCCESS;
        }
        $counts = ['eligible_or_closed' => 0, 'blocked' => 0, 'skipped' => 0];
        Ticket::query()->where('status', 'In Progress')->whereNotNull('auto_close_at')
            ->where('auto_close_at', '<=', now())->select('id')->chunkById(100, function ($rows) use ($settings, $completion, $dry, &$counts) {
                foreach ($rows as $row) {
                    $result = DB::transaction(function () use ($row, $settings, $completion, $dry) {
                        // Serialize policy changes with closing; lock ticket and recheck eligibility.
                        $policy = $settings->current(true);
                        if (!$policy->enabled && !$dry) return ['skip', null];
                        $ticket = Ticket::whereKey($row->id)->lockForUpdate()->first();
                        if (!$ticket || $ticket->status !== 'In Progress' || !$ticket->auto_close_at ||
                            $ticket->auto_close_at->isFuture()) return ['skip', null];
                        $reason = $dry ? $completion->eligibility($ticket) : $completion->automatic($ticket);
                        if (!$dry && $reason && $ticket->auto_close_blocked_reason !== $reason) {
                            $ticket->forceFill(['auto_close_blocked_reason' => $reason])->save();
                        }
                        return [$reason ? 'blocked' : 'eligible', $reason];
                    }, 3);
                    if ($result[0] === 'skip') { $counts['skipped']++; continue; }
                    $counts[$result[0] === 'eligible' ? 'eligible_or_closed' : 'blocked']++;
                    if ($dry) $this->line('#' . $row->id . ': ' . $completion->reasonLabel($result[1]));
                }
            });
        $this->line(($dry ? 'Dry run: no changes. ' : '') . json_encode($counts));
        return self::SUCCESS;
    }
}
