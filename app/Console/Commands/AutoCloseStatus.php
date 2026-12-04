<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketAutomationSettings;
use Illuminate\Console\Command;

class AutoCloseStatus extends Command {
    protected $signature = 'tte:auto-close-status';
    protected $description = 'Inspect auto-close policy and aggregate status without modifying tickets';
    public function handle(TicketAutomationSettings $settings): int {
        $policy = $settings->current();
        $this->line('Enabled: ' . ($policy->enabled ? 'yes' : 'no') . '; hours: ' . $policy->hours . '; warning hours: ' . $policy->warning_hours);
        $base = Ticket::where('status', 'In Progress')->whereNotNull('auto_close_at');
        $this->line('Enrolled: ' . (clone $base)->count());
        $this->line('Due: ' . (clone $base)->where('auto_close_at', '<=', now())->count());
        $this->line('Automatic closes today (WIB): ' . Ticket::where('closed_by_type', 'automatic')->where('auto_closed_at', '>=', now('Asia/Jakarta')->startOfDay()->utc())->count());
        $this->table(['Reason', 'Count'], (clone $base)->whereNotNull('auto_close_blocked_reason')->selectRaw('auto_close_blocked_reason, count(*) as total')->groupBy('auto_close_blocked_reason')->get()->map(fn($t) => [$t->auto_close_blocked_reason, $t->total])->all());
        return self::SUCCESS;
    }
}
