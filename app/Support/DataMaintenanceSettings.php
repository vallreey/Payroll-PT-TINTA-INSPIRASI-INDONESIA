<?php

namespace App\Support;

use App\Models\PengaturanAplikasi;
use Carbon\CarbonImmutable;

final class DataMaintenanceSettings
{
    /**
     * @return array{
     *     automatic_backup_enabled: bool,
     *     backup_interval_months: int,
     *     backup_retention_months: int,
     *     auto_cleanup_enabled: bool,
     *     attendance_retention_months: int,
     *     last_backup_at: ?string
     * }
     */
    public static function settings(): array
    {
        $workSettings = PengaturanAplikasi::getValue('work_schedule', []);
        $workSettings = is_array($workSettings) ? $workSettings : [];
        $saved = PengaturanAplikasi::getValue('data_maintenance', []);
        $saved = is_array($saved) ? $saved : [];

        $settings = array_replace([
            'automatic_backup_enabled' => true,
            'backup_interval_months' => 1,
            'backup_retention_months' => 12,
            'auto_cleanup_enabled' => true,
            'attendance_retention_months' => $workSettings['attendance_retention_months'] ?? 1,
            'last_backup_at' => null,
        ], $saved);

        $settings['automatic_backup_enabled'] = (bool) $settings['automatic_backup_enabled'];
        $settings['backup_interval_months'] = max(1, min(60, (int) $settings['backup_interval_months']));
        $settings['backup_retention_months'] = max(1, min(60, (int) $settings['backup_retention_months']));
        $settings['auto_cleanup_enabled'] = (bool) $settings['auto_cleanup_enabled'];
        $settings['attendance_retention_months'] = max(1, min(60, (int) $settings['attendance_retention_months']));
        $settings['last_backup_at'] = is_string($settings['last_backup_at']) && $settings['last_backup_at'] !== ''
            ? $settings['last_backup_at']
            : null;

        return $settings;
    }

    /**
     * @param  array<string, bool|int|string|null>  $values
     */
    public static function save(array $values): void
    {
        PengaturanAplikasi::setValue('data_maintenance', array_replace(self::settings(), $values));
    }

    public static function markBackupCompleted(CarbonImmutable $completedAt): void
    {
        self::save(['last_backup_at' => $completedAt->toIso8601String()]);
    }
}
