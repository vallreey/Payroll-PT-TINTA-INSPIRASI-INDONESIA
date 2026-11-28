<?php

namespace App\Console\Commands;

use App\Services\LeaveQuotaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('leave:reset-annual-quotas')]
#[Description('Reset annual leave balances according to configured entitlements')]
class ResetAnnualLeaveQuotas extends Command
{
    public function handle(LeaveQuotaService $quotas): int
    {
        $count = $quotas->resetForYear();
        $this->info("Kuota cuti tahunan diperbarui untuk {$count} karyawan.");

        return self::SUCCESS;
    }
}
