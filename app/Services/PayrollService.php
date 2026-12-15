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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SDD "PayrollService". Alur status tbl_penggajian:
 *
 *   draft --(karyawan "Ambil Gaji")--> pending_approval --(atasan setuju)--> approved --(HRD/Super Admin bayar)--> paid
 *                                              \--(atasan tolak)--> rejected --(karyawan ajukan ulang)--> pending_approval
 *
 * Komponen dan aturan SOP dibaca dari tbl_pengaturan_aplikasi; PPh21 dan BPJS tidak termasuk perhitungan SOP ini.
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

    public static function defaultSettings(): array
    {
        $components = [
            ['key' => 'jabatan', 'name' => 'Tunjangan jabatan', 'category' => 'earning', 'amount' => 200000],
            ['key' => 'perawatan_motor', 'name' => 'Perawatan motor', 'category' => 'earning', 'amount' => 150000],
            ['key' => 'luar_kota', 'name' => 'Tunjangan luar kota', 'category' => 'earning', 'amount' => 150000],
        ];
        $legacyAllowance = (float) config('payroll.tunjangan_tetap', 0);
        if ($legacyAllowance > 0) {
            array_unshift($components, [
                'key' => 'tunjangan_tetap',
                'name' => 'Tunjangan tetap',
                'category' => 'earning',
                'amount' => $legacyAllowance,
            ]);
        }

        return [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
            'meal_daily_amount' => 15000,
            'meal_late_deduction' => 5000,
            'meal_missing_punch_deduction' => 5000,
            'meal_half_day_deduction' => 7500,
            'meal_leave_deduction' => 15000,
            'attendance_bonus_amount' => 200000,
            'attendance_bonus_enabled' => true,
            'attendance_bonus_name' => 'Premi Kehadiran',
            'late_deduction_enabled' => true,
            'late_deduction_name' => 'Potongan Keterlambatan',
            'late_deduction' => [
                ['count' => 1, 'amount' => 0],
                ['count' => 2, 'amount' => 0],
                ['count' => 3, 'amount' => 0],
                ['count' => 4, 'amount' => 0],
                ['count' => 5, 'amount' => 0],
            ],
            'late_premium' => [
                ['count' => 1, 'amount' => 200000],
                ['count' => 2, 'amount' => 200000],
                ['count' => 3, 'amount' => 100000],
                ['count' => 4, 'amount' => 50000],
                ['count' => 5, 'amount' => 0],
            ],
            'absence_premium' => [
                ['count' => 1, 'amount' => 100000],
                ['count' => 2, 'amount' => 50000],
                ['count' => 3, 'amount' => 0],
            ],
            'components' => $components,
        ];
    }

    public static function settings(): array
    {
        $defaults = self::defaultSettings();
        $saved = (array) PengaturanAplikasi::getValue('payroll_settings', []);
        $settings = array_replace($defaults, $saved);
        $settings['late_premium'] = self::normalizePremiumRules($saved['late_premium'] ?? null, $defaults['late_premium']);
        $settings['late_deduction'] = self::normalizePremiumRules($saved['late_deduction'] ?? null, $defaults['late_deduction']);
        $settings['absence_premium'] = self::normalizePremiumRules($saved['absence_premium'] ?? null, $defaults['absence_premium']);
        $settings['components'] = array_values(array_map(function (array $component): array {
            $component['absence_rules'] = self::normalizeComponentAbsenceRules($component['absence_rules'] ?? []);
            $component['late_rules'] = self::normalizeComponentAbsenceRules($component['late_rules'] ?? []);
            $component['attendance_metric'] ??= $component['absence_rules'] !== []
                ? 'absence'
                : ($component['late_rules'] !== [] ? 'late' : 'fixed');

            return $component;
        }, (array) ($saved['components'] ?? $defaults['components'])));

        return $settings;
    }

    private static function normalizePremiumRules(mixed $saved, array $defaults): array
    {
        $rules = [];
        foreach ((array) $saved as $threshold => $rule) {
            if (is_array($rule) && isset($rule['count'], $rule['amount'])) {
                $rules[] = ['count' => (int) $rule['count'], 'amount' => (float) $rule['amount']];
            } elseif (is_numeric($threshold) && is_numeric($rule)) {
                $rules[] = ['count' => (int) $threshold, 'amount' => (float) $rule];
            }
        }

        if ($rules === []) {
            return $defaults;
        }

        usort($rules, fn (array $a, array $b) => $a['count'] <=> $b['count']);

        return $rules;
    }

    private static function normalizeComponentAbsenceRules(mixed $saved): array
    {
        $rules = [];
        foreach ((array) $saved as $rule) {
            if (is_array($rule) && isset($rule['count'], $rule['amount'])) {
                $rules[] = ['count' => (int) $rule['count'], 'amount' => (float) $rule['amount']];
            }
        }

        usort($rules, fn (array $a, array $b) => $a['count'] <=> $b['count']);

        return $rules;
    }

    public function canManage(User $user): bool
    {
        return $user->hasPermission('payroll.generate');
    }

    /** Karyawan baru boleh mengklaim sehari setelah cutoff periode, agar potongan absensi sudah final. */
    public function isClaimable(Payroll $payroll, ?CarbonImmutable $today = null): bool
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $periodEnd = $this->periodRange($payroll->bulan, $payroll->tahun)[1];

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
        [, $periodEnd] = $this->periodRange($bulan, $tahun);

        $result = ['created' => 0, 'updated' => 0, 'locked' => 0, 'no_salary' => 0];

        $employees = Employee::query()
            ->visibleTo($actor)
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn ($q) => $q->where('status', 'aktif')->where('status_persetujuan', 'approved'))
            ->where(fn ($q) => $q->whereNull('tanggal_masuk')->orWhere('tanggal_masuk', '<=', $periodEnd->toDateString()))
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
     * @return array{gaji_pokok: float, tunjangan: float, potongan_absensi: float, pph21: float, bpjs_tk: float, bpjs_kes: float, gaji_bersih: float, component_details: list<array{key: string, name: string, category: string, amount: float, source?: string}>}
     */
    public function calculate(Employee $employee, int $bulan, int $tahun): array
    {
        $settings = self::settings();
        [$start, $end] = $this->periodRange($bulan, $tahun);
        $leaveWorkdays = max(1, (int) $settings['leave_workdays']);
        $workDaysInPeriod = WorkCalendar::workingDaysBetween($start, $end);
        $joined = $employee->tanggal_masuk ? CarbonImmutable::parse($employee->tanggal_masuk)->startOfDay() : null;
        $from = $joined && $joined->gt($start) ? $joined : $start;

        $today = CarbonImmutable::now()->startOfDay();
        $observationEnd = $end->lt($today) ? $end : $today;
        $workDaysEmployed = $from->gt($observationEnd) ? 0 : WorkCalendar::workingDaysBetween($from, $observationEnd);
        $dailyRate = $workDaysInPeriod > 0 ? (float) $employee->gaji_pokok / $workDaysInPeriod : 0.0;

        // Periode berjalan dari sehari setelah cutoff sebelumnya sampai cutoff bulan ini.
        $gajiPokok = $workDaysInPeriod > 0
            ? round((float) $employee->gaji_pokok * ($workDaysEmployed / $workDaysInPeriod), 2)
            : 0.0;

        $alphaDays = $this->alphaDays($employee, $from, $observationEnd);
        $absenceDeduction = round($alphaDays * $dailyRate, 2);
        $leaveDeduction = $this->approvedLeaveDeduction(
            $employee,
            $from,
            $observationEnd,
            (float) $employee->gaji_pokok,
            $leaveWorkdays,
        );
        $attendance = $from->gt($observationEnd) ? collect() : Attendance::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->whereBetween('tanggal', [$from->toDateString(), $observationEnd->toDateString()])
            ->where('status_persetujuan', '!=', 'rejected')
            ->get(['tanggal', 'jam_keluar', 'status'])
            ->filter(fn (Attendance $row) => WorkCalendar::isPayableWorkingDay(CarbonImmutable::parse($row->tanggal)))
            ->groupBy('tanggal');

        $presentDates = $attendance->filter(fn ($rows) => $rows->contains(fn (Attendance $row) => $row->status !== 'alpha'))->keys()->flip();
        $lateDays = $attendance->filter(fn ($rows) => $rows->contains(fn (Attendance $row) => $row->status === 'terlambat' || $row->jam_keluar === null))->count();
        $missingPunches = $attendance->sum(fn ($rows) => $rows->sum(fn (Attendance $row) => $row->jam_keluar === null ? 1 : 0));
        $halfDays = $attendance->filter(fn ($rows) => $rows->contains(fn (Attendance $row) => $this->isHalfDay($row)))->count();
        $protectedLeaveDates = $this->protectedLeaveDates($employee, $from, $observationEnd);
        $observedWorkDays = $from->gt($observationEnd) ? 0 : WorkCalendar::workingDaysBetween($from, $observationEnd);
        $missedDays = max(0, $observedWorkDays - $presentDates->count());
        $protectedAbsenceDates = $protectedLeaveDates->reject(fn ($value, $date) => isset($presentDates[$date]));
        $protectedLeaveCount = $protectedAbsenceDates->count();
        $mealDeduction = ($missedDays - $protectedLeaveCount) * (float) $settings['meal_daily_amount']
            + $protectedLeaveCount * (float) $settings['meal_leave_deduction']
            + $lateDays * (float) $settings['meal_late_deduction']
            + $missingPunches * (float) $settings['meal_missing_punch_deduction']
            + $halfDays * (float) $settings['meal_half_day_deduction'];
        $mealAllowance = max(0, round(
            $observedWorkDays * (float) $settings['meal_daily_amount'] - $mealDeduction,
            2,
        ));
        $absenceDaysForBonus = $this->premiumAbsenceDays($from, $observationEnd, $presentDates, $protectedLeaveDates);
        $attendanceBonus = $settings['attendance_bonus_enabled']
            ? $this->attendanceBonus($settings, $lateDays, $absenceDaysForBonus)
            : null;
        $lateDeduction = $settings['late_deduction_enabled']
            ? $this->premiumForCount($settings['late_deduction'], $lateDays, 0)
            : null;

        $employeeComponents = $this->employeePayComponents($employee, $bulan, $tahun, $lateDays, $absenceDaysForBonus);
        $componentDetails = [
            ['key' => 'uang_makan', 'name' => 'Uang makan', 'category' => 'earning', 'amount' => $mealAllowance],
            [
                'key' => 'potongan_absensi',
                'name' => 'Potongan cuti & absensi',
                'category' => 'deduction',
                'amount' => round($absenceDeduction + $leaveDeduction + ($halfDays * $dailyRate / 2), 2),
            ],
        ];
        $tunjangan = $mealAllowance;
        $componentDeductions = $componentDetails[1]['amount'];
        if ($attendanceBonus !== null) {
            $componentDetails[] = [
                'key' => 'premi_kehadiran',
                'name' => (string) $settings['attendance_bonus_name'],
                'category' => 'earning',
                'amount' => $attendanceBonus,
            ];
            $tunjangan += $attendanceBonus;
        }
        if ($lateDeduction !== null) {
            $componentDetails[] = [
                'key' => 'potongan_keterlambatan',
                'name' => (string) $settings['late_deduction_name'],
                'category' => 'deduction',
                'amount' => $lateDeduction,
            ];
            $componentDeductions += $lateDeduction;
        }
        foreach ($settings['components'] as $component) {
            $metric = $component['attendance_metric'] ?? 'fixed';
            $baseAmount = (float) ($component['amount'] ?? 0);
            $lateAmount = $this->premiumForCount((array) ($component['late_rules'] ?? []), $lateDays, $baseAmount);
            $absenceAmount = $this->premiumForCount((array) ($component['absence_rules'] ?? []), $absenceDaysForBonus, $baseAmount);
            $amount = match ($metric) {
                'late' => $lateAmount,
                'absence' => $absenceAmount,
                'both' => ($component['category'] ?? 'earning') === 'deduction'
                    ? max($lateAmount, $absenceAmount)
                    : min($lateAmount, $absenceAmount),
                default => $baseAmount,
            };
            $amount = round($amount, 2);
            $category = ($component['category'] ?? 'earning') === 'deduction' ? 'deduction' : 'earning';
            $componentDetails[] = [
                'key' => (string) $component['key'],
                'name' => (string) $component['name'],
                'category' => $category,
                'amount' => $amount,
            ];
            if ($category === 'earning') {
                $tunjangan += $amount;
            } else {
                $componentDeductions += $amount;
            }
        }
        foreach ($employeeComponents as $component) {
            $componentDetails[] = $component;
            if ($component['category'] === 'earning') {
                $tunjangan += $component['amount'];
            } else {
                $componentDeductions += $component['amount'];
            }
        }
        $potongan = round($componentDeductions, 2);

        $payroll = new Payroll([
            'gaji_pokok' => $gajiPokok,
            'tunjangan' => round($tunjangan, 2),
            'potongan_absensi' => $potongan,
            'pph21' => 0,
            'bpjs_tk' => 0,
            'bpjs_kes' => 0,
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
            'component_details' => $componentDetails,
        ];
    }

    /**
     * Hitung komponen khusus yang dikonfigurasi untuk satu karyawan.
     *
     * @return list<array{key: string, name: string, category: string, amount: float}>
     */
    private function employeePayComponents(Employee $employee, int $bulan, int $tahun, int $lateDays, int $absenceDays): array
    {
        $components = [];
        $period = sprintf('%04d-%02d', $tahun, $bulan);
        foreach ((array) $employee->payroll_components as $component) {
            if (! is_array($component) || empty($component['key']) || empty($component['name'])) {
                continue;
            }

            $category = ($component['category'] ?? 'earning') === 'deduction' ? 'deduction' : 'earning';
            $type = $component['type'] ?? 'monthly';
            if ($type === 'attendance') {
                $count = ($component['attendance_metric'] ?? 'late') === 'absence' ? $absenceDays : $lateDays;
                $amount = $this->premiumForCount((array) ($component['rules'] ?? []), $count, 0);
            } elseif ($type === 'per_period') {
                if (($component['period'] ?? null) !== $period) {
                    continue;
                }
                $amount = (float) ($component['amount'] ?? 0);
            } else {
                $amount = (float) ($component['amount'] ?? 0);
            }

            $components[] = [
                'key' => 'employee_'.$component['key'],
                'name' => (string) $component['name'],
                'category' => $category,
                'amount' => round(max(0, $amount), 2),
                'source' => 'employee',
            ];
        }

        return $components;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function periodRange(int $bulan, int $tahun): array
    {
        $cutoffDay = max(1, min(28, (int) self::settings()['cutoff_day']));
        $month = self::periodStart($bulan, $tahun);
        $end = $month->day(min($cutoffDay, $month->daysInMonth))->startOfDay();
        $previousMonth = $end->subMonthNoOverflow();
        $start = $previousMonth->day(min($cutoffDay, $previousMonth->daysInMonth))->addDay();

        return [$start, $end];
    }

    private function isHalfDay(Attendance $attendance): bool
    {
        if ($attendance->jam_keluar === null) {
            return false;
        }

        $date = CarbonImmutable::parse($attendance->tanggal);
        $start = WorkCalendar::workStart($date);
        $end = WorkCalendar::workEnd($date);
        $halfDayCutoff = $start->addSeconds((int) ($end->diffInSeconds($start) / 2));

        return CarbonImmutable::parse($attendance->tanggal.' '.$attendance->jam_keluar)->lt($halfDayCutoff);
    }

    private function attendanceBonus(array $settings, int $lateDays, int $absenceDays): float
    {
        $lateAmount = $this->premiumForCount($settings['late_premium'], $lateDays, (float) $settings['attendance_bonus_amount']);
        $absenceAmount = $this->premiumForCount($settings['absence_premium'], $absenceDays, (float) $settings['attendance_bonus_amount']);

        return max(0, min($lateAmount, $absenceAmount));
    }

    private function premiumForCount(array $rules, int $count, float $default): float
    {
        $amount = $default;
        foreach ($rules as $rule) {
            if ($count < (int) $rule['count']) {
                break;
            }
            $amount = (float) $rule['amount'];
        }

        return $amount;
    }

    private function protectedLeaveDates(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($from->gt($to)) {
            return collect();
        }

        $dates = [];
        LeaveRequest::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('status', 'approved')
            ->whereDate('tanggal_mulai', '<=', $to->toDateString())
            ->whereDate('tanggal_selesai', '>=', $from->toDateString())
            ->get(['jenis', 'sub_jenis', 'tanggal_mulai', 'tanggal_selesai'])
            ->each(function (LeaveRequest $leave) use (&$dates, $from, $to) {
                $name = mb_strtolower((string) $leave->sub_jenis);
                if (! str_contains($name, 'tahunan') && ! str_contains($name, 'khusus')) {
                    return;
                }

                $start = $leave->tanggal_mulai->toImmutable()->max($from);
                $end = $leave->tanggal_selesai->toImmutable()->min($to);
                for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                    if (WorkCalendar::isPayableWorkingDay($day)) {
                        $dates[$day->toDateString()] = true;
                    }
                }
            });

        return collect(array_keys($dates))->flip();
    }

    private function premiumAbsenceDays(
        CarbonImmutable $from,
        CarbonImmutable $to,
        Collection $presentDates,
        Collection $protectedLeaveDates,
    ): int {
        if ($from->gt($to)) {
            return 0;
        }

        $absences = 0;
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            if (! WorkCalendar::isPayableWorkingDay($day)) {
                continue;
            }
            $date = $day->toDateString();
            if (! isset($presentDates[$date]) && ! isset($protectedLeaveDates[$date])) {
                $absences++;
            }
        }

        return $absences;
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
