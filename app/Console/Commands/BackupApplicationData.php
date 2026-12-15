<?php

namespace App\Console\Commands;

use App\Services\DataBackupService;
use App\Support\DataMaintenanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:backup-data {--force : Create a backup even when automatic backup is disabled or not due}')]
#[Description('Back up application database rows and uploaded files')]
class BackupApplicationData extends Command
{
    public function handle(DataBackupService $backups): int
    {
        $settings = DataMaintenanceSettings::settings();

        if (! $this->option('force')) {
            if (! $settings['automatic_backup_enabled']) {
                $this->info('Backup otomatis sedang dinonaktifkan.');

                return self::SUCCESS;
            }

            if ($settings['last_backup_at'] !== null) {
                $lastBackup = CarbonImmutable::parse($settings['last_backup_at']);
                $nextBackup = $lastBackup->addMonthsNoOverflow($settings['backup_interval_months']);
                if ($nextBackup->isFuture()) {
                    $this->info('Backup belum jatuh tempo; berikutnya setelah '.$nextBackup->locale('id')->translatedFormat('j F Y H.i').'.');

                    return self::SUCCESS;
                }
            }
        }

        try {
            $backup = $backups->create();
            DataMaintenanceSettings::markBackupCompleted(CarbonImmutable::now());
            $removed = $backups->deleteExpired($settings['backup_retention_months']);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup selesai: {$backup['path']} ({$backup['tables']} tabel, {$backup['rows']} baris, {$backup['files']} file).");
        if ($removed > 0) {
            $this->info("{$removed} backup kedaluwarsa dihapus sesuai masa simpan.");
        }

        return self::SUCCESS;
    }
}
