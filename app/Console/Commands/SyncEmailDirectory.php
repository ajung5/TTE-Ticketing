<?php

namespace App\Console\Commands;

use App\Services\EmailDirectorySync;
use App\Services\GoogleSheetDirectoryReader;
use Illuminate\Console\Command;

class SyncEmailDirectory extends Command {
    protected $signature = 'tte:sync-email-directory
        {--diagnose-expiry : Periksa kolom R dan database tanpa mengubah data}
        {--csv= : CSV lokal untuk uji/fallback}
        {--allow-large-removal : Izinkan penghapusan massal setelah pemeriksaan spreadsheet manual}';
    protected $description = 'Sinkronisasi inkremental direktori email Google Sheets atau CSV';

    public function handle(EmailDirectorySync $sync, GoogleSheetDirectoryReader $google): int {
        $started = hrtime(true);
        $source = $this->option('csv') ? 'csv' : 'sheets';
        try {
            if ($this->option('diagnose-expiry')) {
                if ($this->option('csv') || $this->option('allow-large-removal')) {
                    throw new \RuntimeException('Gunakan --diagnose-expiry tanpa opsi lain.');
                }
                $this->line('Diagnostik kolom R (read-only):');
                foreach ($google->diagnoseExpiry($google->rows()) as $key => $value) {
                    $this->line($key . ': ' . $value);
                }
                return self::SUCCESS;
            }
            $allowRemoval = (bool) $this->option('allow-large-removal');
            $count = $this->option('csv')
                ? $sync->fromCsv((string) $this->option('csv'), $allowRemoval)
                : $sync->import($google->rows(), $allowRemoval);
            $stats = $sync->stats();
            \App\Support\MonitoringTelemetry::sync('success', $source, (int) ((hrtime(true) - $started) / 1_000_000), $stats, $count);
            $this->info("Sinkronisasi berhasil: {$count} baris direktori email.");
            $this->line(
                "Baru: {$stats['created']} | Berubah: {$stats['updated']} | " .
                    "Tetap: {$stats['unchanged']} | Dihapus: {$stats['deleted']}",
            );
            return self::SUCCESS;
        } catch (\Throwable $e) {
            if (!$this->option('diagnose-expiry')) {
                \App\Support\MonitoringTelemetry::sync('failed', $source, (int) ((hrtime(true) - $started) / 1_000_000));
            }
            $this->error('Sinkronisasi gagal: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
