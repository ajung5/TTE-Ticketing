<?php

namespace App\Console\Commands;

use App\Models\ApplicantNotification;
use Illuminate\Console\Command;

class InspectApplicantNotifications extends Command {
    protected $signature = 'tte:notification-status {--id= : ID notifikasi} {--limit=10 : Maksimal 100 baris}';

    protected $description = 'Inspect notification metadata without sending messages or exposing personal data';

    public function handle(): int {
        $id = $this->option('id');
        if ($id !== null && (!ctype_digit((string) $id) || (int) $id < 1)) {
            $this->error('ID tidak valid.');
            return self::FAILURE;
        }
        $limit = max(1, min(100, (int) $this->option('limit')));
        $columns = [
            'id',
            'channel',
            'status',
            'error_code',
            'attempts',
            'provider_message_id',
            'provider_request_id',
            'provider_process',
            'provider_http_status',
            'attempted_at',
            'accepted_at',
        ];
        $query = ApplicantNotification::query()->select($columns)->orderByDesc('id');
        if ($id !== null) {
            $query->whereKey((int) $id);
        }
        $rows = $query
            ->limit($limit)
            ->get()
            ->map(
                fn($notice) => array_map(
                    fn($column) => in_array($column, ['attempted_at', 'accepted_at'], true)
                        ? $notice->{$column}?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ??
                            '-'
                        : $notice->{$column} ?? '-',
                    $columns,
                ),
            );
        $this->table($columns, $rows->all());
        $this->line(
            'Waktu WIB. provider_process adalah snapshot respons awal, bukan status delivery terkini.',
        );
        $this->line(
            'Cocokkan provider_message_id dengan Message History Fonnte. Tidak ada pesan yang dikirim.',
        );
        return self::SUCCESS;
    }
}
