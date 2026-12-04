<?php

namespace App\Console\Commands;

use App\Models\ApplicantNotification;
use App\Services\ApplicantNotifier;
use Illuminate\Console\Command;

class DispatchApplicantNotifications extends Command {
    protected $signature = 'tte:dispatch-applicant-notifications';

    protected $description = 'Recover pending applicant notification queue dispatches';

    public function handle(ApplicantNotifier $notifier): int {
        // A crashed worker might already have sent the message. Never resend blindly.
        ApplicantNotification::where('status', 'sending')
            ->where('attempted_at', '<', now()->subMinutes(5))
            ->update(['status' => 'unknown', 'error_code' => 'worker_interrupted']);
        ApplicantNotification::where('status', 'queued')
            ->where(
                fn($q) => $q
                    ->whereNull('last_dispatched_at')
                    ->orWhere('last_dispatched_at', '<', now()->subMinutes(5)),
            )
            ->orderBy('id')
            ->limit(100)
            ->pluck('id')
            ->each(fn($id) => $notifier->dispatch($id));

        return self::SUCCESS;
    }
}
