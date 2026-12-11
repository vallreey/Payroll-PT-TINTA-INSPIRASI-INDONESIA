<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveSetting;
use Illuminate\Support\Facades\DB;

class LeaveQuotaService
{
    public function resetForYear(?int $year = null): int
    {
        $year ??= now()->year;

        return DB::transaction(function () use ($year): int {
            $settings = LeaveSetting::current();
            $resetCount = 0;

            Employee::query()
                ->with('user:id_pengguna,role')
                ->where(fn ($query) => $query->whereNull('tahun_kuota_cuti')->orWhere('tahun_kuota_cuti', '<', $year))
                ->orderBy('id_karyawan')
                ->lockForUpdate()
                ->chunkById(200, function ($employees) use ($year, $settings, &$resetCount): void {
                    foreach ($employees as $employee) {
                        $employee->update([
                            'sisa_cuti' => $employee->kuota_cuti_tahunan ?? $settings->annualQuotaForRole($employee->user?->assignedRoleSlug()),
                            'tahun_kuota_cuti' => $year,
                        ]);
                        $resetCount++;
                    }
                }, 'id_karyawan');

            return $resetCount;
        });
    }
}
