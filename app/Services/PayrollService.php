<?php

namespace App\Services;

use App\Exceptions\PayrollException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * SDD "PayrollService". Alur status tbl_penggajian:
 *
 *   draft --(karyawan "Ambil Gaji")--> pending_approval --(atasan setuju)--> approved --(HRD/Super Admin bayar)--> paid
 *                                              \--(atasan tolak)--> rejected --(karyawan ajukan ulang)--> pending_approval
 *
 * Tarif pajak/BPJS memakai persentase di config/payroll.php (bawaan 0) — bukan tarif resmi.
 */
class PayrollService
{
    public function __construct(private ApprovalService $approvals, private NotificationService $notifications) {}

    public static function periodStart(int $bulan, int $tahun): CarbonImmutable
    {
        return CarbonImmutable::create($tahun, $bulan, 1)->startOfDay();
    }

    public static function periodLabel(int $bulan, int $tahun): string
    {
        return self::periodStart($bulan, $tahun)->locale('id')->translatedFormat('F Y');
    }

    public function canManage(User $user): bool
    {
        return $user->hasPermission('payroll.generate');
    }

    /** Karyawan baru boleh mengklaim setelah bulan periode berakhir, agar potongan absensi sudah final. */
    public function isClaimable(Payroll $payroll, ?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::now()->startOfDay();
        $periodEnd = self::periodStart($payroll->bulan, $payroll->tahun)->endOfMonth()->startOfDay();

        return in_array($payroll->status, ['draft', 'rejected'], true) && $today->gt($periodEnd);
    }

    public function canApprove(User $approver, Payroll $payroll): bool
    {
        $payroll->loadMissing('employee');

        return $payroll->status === 'pending_approval'
            && $payroll->employee !== null
            && $this->approvals->canApproveFor($approver, $payroll->employee, 'payroll.approve');
    }

    public function canPay(User $user, Payroll $payroll): bool
    {
        $payroll->loadMissing('employee');

        return $payroll->status === 'approved'
            && $user->hasPermission('payroll.pay')
            && Employee::query()->visibleTo($user)->whereKey($payroll->id_karyawan)->exists()
            && $payroll->employee?->id_pengguna !== $user->id_pengguna;
    }

    /**
     * Buat/perbarui draft gaji karyawan aktif dalam cakupan pengguna untuk satu periode. Baris yang sudah diklaim,
     * disetujui, atau dibayar tidak disentuh.
     *
     * @return array{created: int, updated: int, locked: int, no_salary: int}
     */
    public function generate(int $bulan, int $tahun, User $actor): array
    {
        if (! $this->canManage($actor)) {
            throw new PayrollException('Anda tidak memiliki izin untuk membuat penggajian.');
        }

        $start = self::periodStart($bulan, $tahun);
        if ($start->gt(CarbonImmutable::now())) {
            throw new PayrollException('Periode penggajian belum dimulai.');
        }

        $result = ['created' => 0, 'updated' => 0, 'locked' => 0, 'no_salary' => 0];

        $employees = Employee::query()
            ->visibleTo($actor)
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn ($q) => $q->where('status', 'aktif')->where('status_persetujuan', 'approved'))
            ->where(fn ($q) => $q->whereNull('tanggal_masuk')->orWhere('tanggal_masuk', '<=', $start->endOfMonth()->toDateString()))
            ->orderBy('id_karyawan')
            ->get();

        DB::transaction(function () use ($employees, $bulan, $tahun, &$result) {
            foreach ($employees as $employee) {
                if ((float) $employee->gaji_pokok <= 0) {
                    $result['no_salary']++;

                    continue;
                }

                $existing = Payroll::query()
                    ->where('id_karyawan', $employee->id_karyawan)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status !== 'draft') {
                    $result['locked']++;

                    continue;
                }

                $components = $this->calculate($employee, $bulan, $tahun);

                if ($existing) {
                    $existing->fill($components)->save();
                    $result['updated']++;
                } else {
                    Payroll::create(['id_karyawan' => $employee->id_karyawan, 'bulan' => $bulan, 'tahun' => $tahun, 'status' => 'draft'] + $components);
                    $result['created']++;
                }
            }
        });

        return $result;
    }

    /**
     * Komponen gaji satu karyawan untuk satu periode.
     *
     * @return array{gaji_pokok: float, tunjangan: float, potongan_absensi: float, pph21: float, bpjs_tk: float, bpjs_kes: float, gaji_bersih: float}
     */
    public function calculate(Employee $employee, int $bulan, int $tahun): array
    {
        $start = self::periodStart($bulan, $tahun);
        $end = $start->endOfMonth()->startOfDay();
        $payrollSettings = PengaturanAplikasi::getValue('payroll_settings', [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
        ]);
        $cutoffDay = max(1, min(28, (int) ($payrollSettings['cutoff_day'] ?? 25)));
        $leaveWorkdays = max(1, (int) ($payrollSettings['leave_workdays'] ?? 23));
        $cutoff = $start->day(min($cutoffDay, $start->daysInMonth))->endOfDay();

        $workDaysInMonth = WorkCalendar::workingDaysBetween($start, $end);
        $joined = $employee->tanggal_masuk ? CarbonImmutable::parse($employee->tanggal_masuk)->startOfDay() : null;
        $from = $joined && $joined->gt($start) ? $joined : $start;

        $workDaysEmployed = $from->gt($end) ? 0 : WorkCalendar::workingDaysBetween($from, $end);
        $dailyRate = $workDaysInMonth > 0 ? (float) $employee->gaji_pokok / $workDaysInMonth : 0.0;

        // Karyawan yang masuk di tengah bulan menerima gaji pokok sebanding hari kerjanya.
        $gajiPokok = $workDaysInMonth > 0
            ? round((float) $employee->gaji_pokok * ($workDaysEmployed / $workDaysInMonth), 2)
            : 0.0;

        $observationEnd = $end;
        if ($cutoff->lt($observationEnd)) {
            $observationEnd = $cutoff;
        }
        $today = CarbonImmutable::now()->startOfDay();
        if ($today->lt($observationEnd)) {
            $observationEnd = $today;
        }
        $alphaDays = $this->alphaDays($employee, $from, $observationEnd);
        $absenceDeduction = round($alphaDays * $dailyRate, 2);
        $leaveDeduction = $this->approvedLeaveDeduction(
            $employee,
            $from,
            $observationEnd,
            (float) $employee->gaji_pokok,
            $leaveWorkdays,
        );
        $potongan = min($gajiPokok, round($absenceDeduction + $leaveDeduction, 2));

        $rate = fn (string $key) => round($gajiPokok * ((float) config("payroll.{$key}", 0)) / 100, 2);

        $payroll = new Payroll([
            'gaji_pokok' => $gajiPokok,
            'tunjangan' => round((float) config('payroll.tunjangan_tetap', 0), 2),
            'potongan_absensi' => $potongan,
            'pph21' => $rate('pph21_rate'),
            'bpjs_tk' => $rate('bpjs_tk_rate'),
            'bpjs_kes' => $rate('bpjs_kes_rate'),
        ]);
        $payroll->recalculate();

        return [
            'gaji_pokok' => $gajiPokok,
            'tunjangan' => (float) $payroll->tunjangan,
            'potongan_absensi' => $potongan,
            'pph21' => (float) $payroll->pph21,
            'bpjs_tk' => (float) $payroll->bpjs_tk,
            'bpjs_kes' => (float) $payroll->bpjs_kes,
            'gaji_bersih' => max(0.0, (float) $payroll->gaji_bersih),
        ];
    }

    /**
     * Jumlah hari kerja tanpa absensi yang sah dan tanpa izin/cuti/sakit yang disetujui.
     * Absensi yang menunggu persetujuan dianggap hadir; yang ditolak atau berstatus alpha dianggap tidak hadir.
     */
    public function alphaDays(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): int
    {
        if ($from->gt($to)) {
            return 0;
        }

        $present = Attendance::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->whereBetween('tanggal', [$from->toDateString(), $to->toDateString()])
            ->where('status_persetujuan', '!=', 'rejected')
            ->where('status', '!=', 'alpha')
            ->pluck('tanggal')
            ->map(fn ($d) => CarbonImmutable::parse($d)->toDateString())
            ->flip();

        $excusedKinds = array_values(array_diff(['cuti', 'izin', 'sakit'], (array) config('payroll.deduct_leave_types', [])));

        $excused = [];
        LeaveRequest::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('status', 'approved')
            ->whereIn('jenis', $excusedKinds)
            ->whereDate('tanggal_mulai', '<=', $to->toDateString())
            ->whereDate('tanggal_selesai', '>=', $from->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai'])
            ->each(function (LeaveRequest $leave) use (&$excused) {
                for ($d = $leave->tanggal_mulai->toImmutable(); $d->lte($leave->tanggal_selesai); $d = $d->addDay()) {
                    $excused[$d->toDateString()] = true;
                }
            });

        $alpha = 0;
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            if (! WorkCalendar::isPayableWorkingDay($day)) {
                continue;
            }
            $key = $day->toDateString();
            if (! isset($present[$key]) && ! isset($excused[$key])) {
                $alpha++;
            }
        }

        return $alpha;
    }

    private function approvedLeaveDeduction(
        Employee $employee,
        CarbonImmutable $from,
        CarbonImmutable $to,
        float $baseSalary,
        int $leaveWorkdays,
    ): float {
        if ($from->gt($to) || $baseSalary <= 0 || $leaveWorkdays <= 0) {
            return 0.0;
        }

        $leaveDays = LeaveRequest::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('jenis', 'cuti')
            ->where('status', 'approved')
            ->whereDate('tanggal_mulai', '<=', $to->toDateString())
            ->whereDate('tanggal_selesai', '>=', $from->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai'])
            ->flatMap(function (LeaveRequest $leave) use ($from, $to): array {
                $days = [];
                $start = $leave->tanggal_mulai->toImmutable();
                if ($start->lt($from)) {
                    $start = $from;
                }
                for ($day = $start;
                    $day->lte($leave->tanggal_selesai) && $day->lte($to);
                    $day = $day->addDay()) {
                    $days[$day->toDateString()] = true;
                }

                return array_keys($days);
            })
            ->unique()
            ->filter(fn (string $date) => WorkCalendar::isPayableWorkingDay(CarbonImmutable::parse($date)))
            ->count();

        return round(($baseSalary / $leaveWorkdays) * $leaveDays, 2);
    }

    /** "Ambil Gaji": karyawan mengajukan klaim ke atasan. Komponen dihitung ulang agar potongan absensi final. */
    public function claim(Payroll $payroll, User $user): void
    {
        $payroll->loadMissing('employee.user');

        if (! $payroll->employee || $payroll->employee->id_pengguna !== $user->id_pengguna) {
            throw new PayrollException('Anda hanya dapat mengambil gaji milik sendiri.');
        }

        if (! $this->isClaimable($payroll)) {
            throw new PayrollException(in_array($payroll->status, ['draft', 'rejected'], true)
                ? 'Gaji periode ini baru dapat diambil setelah periode berakhir.'
                : 'Gaji periode ini sudah diajukan atau diproses.');
        }

        DB::transaction(function () use ($payroll) {
            $row = Payroll::query()->whereKey($payroll->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($row->status, ['draft', 'rejected'], true)) {
                throw new PayrollException('Gaji periode ini sudah diajukan atau diproses.');
            }

            $row->fill($this->calculate($payroll->employee, $row->bulan, $row->tahun));
            $row->status = 'pending_approval';
            $row->approved_by = null;
            $row->approved_at = null;
            $row->save();
        });

        $payroll->refresh();

        $recipients = $this->approvals->approversFor($payroll->employee, 'payroll.approve')
            ->reject(fn (User $u) => $u->id_pengguna === $user->id_pengguna);

        if ($recipients->isNotEmpty()) {
            $period = self::periodLabel($payroll->bulan, $payroll->tahun);
            $this->notifications->send(
                $recipients,
                'Pengajuan pengambilan gaji',
                "{$payroll->employee->nama_lengkap} mengajukan pengambilan gaji periode {$period}. Menunggu persetujuan Anda.",
                'gaji',
            );
        }
    }

    public function approve(Payroll $payroll, User $approver): void
    {
        $this->decide($payroll, $approver, 'approved', null);
    }

    public function reject(Payroll $payroll, User $approver, ?string $note = null): void
    {
        $this->decide($payroll, $approver, 'rejected', $note);
    }

    private function decide(Payroll $payroll, User $approver, string $decision, ?string $note): void
    {
        $payroll->loadMissing('employee.user');

        if (! $this->canApprove($approver, $payroll)) {
            throw new PayrollException('Penggajian ini tidak dapat Anda proses.');
        }

        // Update bersyarat: jika dua penyetuju menekan bersamaan, hanya satu yang berhasil.
        $affected = Payroll::query()
            ->whereKey($payroll->getKey())
            ->where('status', 'pending_approval')
            ->update(['status' => $decision, 'approved_by' => $approver->id_pengguna, 'approved_at' => now()]);

        if ($affected === 0) {
            throw new PayrollException('Penggajian ini sudah diproses oleh penyetuju lain.');
        }

        if ($owner = $payroll->employee?->user) {
            $period = self::periodLabel($payroll->bulan, $payroll->tahun);
            $kata = $decision === 'approved' ? 'disetujui' : 'ditolak';
            $message = "Pengambilan gaji periode {$period} telah {$kata} oleh {$approver->nama_tampil}.";
            if ($decision === 'rejected' && $note !== null && trim($note) !== '') {
                $message .= ' Catatan: '.trim($note);
            }

            $this->notifications->send($owner, 'Gaji '.$kata, $message, 'gaji');
        }
    }

    /** Super Admin/HRD menandai gaji yang sudah disetujui sebagai sudah ditransfer. */
    public function markPaid(Payroll $payroll, User $actor): void
    {
        $payroll->loadMissing('employee.user');

        if (! $this->canPay($actor, $payroll)) {
            throw new PayrollException('Gaji ini tidak dapat ditandai dibayar oleh Anda.');
        }

        $affected = Payroll::query()
            ->whereKey($payroll->getKey())
            ->where('status', 'approved')
            ->update(['status' => 'paid', 'tanggal_bayar' => now()->toDateString()]);

        if ($affected === 0) {
            throw new PayrollException('Gaji ini sudah diproses.');
        }

        if ($owner = $payroll->employee?->user) {
            $period = self::periodLabel($payroll->bulan, $payroll->tahun);
            $this->notifications->send($owner, 'Gaji dibayarkan', "Gaji periode {$period} telah dibayarkan.", 'gaji');
        }
    }
}
