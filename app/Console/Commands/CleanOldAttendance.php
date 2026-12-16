<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Payroll;
use App\Services\PayrollService;
use App\Support\DataMaintenanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('attendance:clean-old')]
#[Description('Remove expired attendance records and their evidence photos')]
class CleanOldAttendance extends Command
{
    public function handle(): int
    {
        $settings = DataMaintenanceSettings::settings();
        if (! $settings['auto_cleanup_enabled']) {
            $this->info('Penghapusan otomatis riwayat absensi sedang dinonaktifkan.');

            return self::SUCCESS;
        }

        $retentionMonths = $settings['attendance_retention_months'];
        $cutoffDate = CarbonImmutable::now()->subMonthsNoOverflow($retentionMonths)->toDateString();
        $payrollCutoffDay = (int) PayrollService::settings()['cutoff_day'];
        $payrollProtectionCache = [];
        $deleted = 0;
        $protected = 0;
        $failedPhotos = 0;

        Attendance::query()
            ->where('tanggal', '<', $cutoffDate)
            ->orderBy('id_absensi')
            ->chunkById(200, function ($attendances) use (&$deleted, &$protected, &$failedPhotos, &$payrollProtectionCache, $payrollCutoffDay): void {
                foreach ($attendances as $attendance) {
                    $date = CarbonImmutable::parse($attendance->tanggal);
                    $payrollPeriod = $date->day <= $payrollCutoffDay
                        ? $date
                        : $date->addMonthNoOverflow();
                    $periodKey = $attendance->id_karyawan.':'.$payrollPeriod->year.':'.$payrollPeriod->month;

                    if (! array_key_exists($periodKey, $payrollProtectionCache)) {
                        $payrollProtectionCache[$periodKey] = Payroll::query()
                            ->where('id_karyawan', $attendance->id_karyawan)
                            ->where('tahun', $payrollPeriod->year)
                            ->where('bulan', $payrollPeriod->month)
                            ->where('status', '!=', 'paid')
                            ->exists();
                    }

                    if ($payrollProtectionCache[$periodKey]) {
                        $protected++;

                        continue;
                    }

                    $photos = array_values(array_unique(array_filter([
                        $attendance->foto_masuk,
                        $attendance->foto_keluar,
                    ])));

                    if ($photos !== [] && ! Storage::disk('local')->delete($photos)) {
                        $failedPhotos++;
                        $this->warn("Bukti foto absensi {$attendance->id_absensi} gagal dihapus; baris absensi dipertahankan.");

                        continue;
                    }

                    $attendance->delete();
                    $deleted++;
                }
            }, 'id_absensi');

        $this->info("{$deleted} riwayat absensi kedaluwarsa dihapus; {$protected} dipertahankan karena payroll belum dibayar.");

        if ($failedPhotos > 0) {
            $this->error("{$failedPhotos} riwayat tidak dihapus karena bukti fotonya gagal dibersihkan.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
