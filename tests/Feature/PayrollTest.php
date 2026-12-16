<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use App\Models\Payroll;
use App\Models\PengaturanAplikasi;
use App\Services\PayrollService;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Penggajian: generate, kalkulasi, klaim "Ambil Gaji", persetujuan, pembayaran (AC-009, AC-010). */
class PayrollTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    private int $workDays;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-10 10:00:00'); // periode Mei 2026 sudah berakhir
        config(['payroll.holidays' => [], 'payroll.pph21_rate' => 0, 'payroll.bpjs_tk_rate' => 0, 'payroll.bpjs_kes_rate' => 0, 'payroll.tunjangan_tetap' => 0]);
        PengaturanAplikasi::setValue('payroll_settings', array_replace(PayrollService::defaultSettings(), [
            'components' => [],
            'meal_daily_amount' => 0,
            'attendance_bonus_amount' => 0,
            'late_premium' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'absence_premium' => [1 => 0, 2 => 0, 3 => 0],
        ]));
        $this->workDays = WorkCalendar::workingDaysBetween(CarbonImmutable::create(2026, 4, 26), CarbonImmutable::create(2026, 5, 25));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function staff(array $extra = [], string $role = 'karyawan'): Employee
    {
        return $this->makeEmployee($role, $extra + ['gaji_pokok' => 3100000, 'tanggal_masuk' => '2025-01-01']);
    }

    private function payroll(Employee $e, string $status = 'draft', array $extra = []): Payroll
    {
        return Payroll::create($extra + [
            'id_karyawan' => $e->id_karyawan, 'bulan' => 5, 'tahun' => 2026,
            'gaji_pokok' => 3100000, 'tunjangan' => 0, 'potongan_absensi' => 0, 'pph21' => 0, 'bpjs_tk' => 0, 'bpjs_kes' => 0,
            'gaji_bersih' => 3100000, 'status' => $status,
        ]);
    }

    private function sheetXml($response): string
    {
        $xml = $response->baseResponse->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $xml);

        return $xml;
    }

    /** Hadir semua hari kerja Mei 2026 kecuali yang disebut. */
    private function attendAllExcept(Employee $e, array $skip = []): void
    {
        for ($d = CarbonImmutable::create(2026, 4, 26); $d->lte(CarbonImmutable::create(2026, 5, 25)); $d = $d->addDay()) {
            if (WorkCalendar::isPayableWorkingDay($d) && ! in_array($d->toDateString(), $skip, true)) {
                $this->makeAttendance($e, $d->toDateString(), '08:30:00', ['jam_keluar' => '16:00:00']);
            }
        }
    }

    // ---------------- generate & kalkulasi ----------------

    public function test_hrd_generates_drafts_for_active_employees_with_salary(): void
    {
        $hrd = $this->staff([], 'hrd');
        $a = $this->staff();
        $noSalary = $this->makeEmployee('karyawan', ['gaji_pokok' => 0]);
        $inactive = $this->staff(['status' => 'nonaktif']);
        foreach ([$hrd, $a] as $e) {
            $this->attendAllExcept($e);
        }

        $this->actingAs($hrd->user)->post(route('payroll.generate'), ['periode' => '2026-05'])
            ->assertRedirect(route('payroll.index', ['periode' => '2026-05']))->assertSessionHas('status');

        $this->assertSame(2, Payroll::count());
        $this->assertSame('draft', Payroll::where('id_karyawan', $a->id_karyawan)->value('status'));
        $this->assertSame(0, Payroll::where('id_karyawan', $noSalary->id_karyawan)->count());
        $this->assertSame(0, Payroll::where('id_karyawan', $inactive->id_karyawan)->count());
        $this->assertEquals(3100000, Payroll::where('id_karyawan', $a->id_karyawan)->value('gaji_bersih'));
    }

    public function test_generate_is_idempotent_and_never_touches_non_draft_rows(): void
    {
        $hrd = $this->staff([], 'hrd');
        $claimed = $this->staff();
        $this->payroll($claimed, 'pending_approval', ['gaji_bersih' => 1]);

        $this->actingAs($hrd->user)->post(route('payroll.generate'), ['periode' => '2026-05']);
        $this->actingAs($hrd->user)->post(route('payroll.generate'), ['periode' => '2026-05']);

        $this->assertSame(2, Payroll::count()); // hrd + claimed, tanpa duplikat
        $this->assertEquals(1, Payroll::where('id_karyawan', $claimed->id_karyawan)->value('gaji_bersih'));
        $this->assertSame('pending_approval', Payroll::where('id_karyawan', $claimed->id_karyawan)->value('status'));
    }

    public function test_only_hrd_or_super_admin_can_generate_and_future_periods_are_refused(): void
    {
        $staff = $this->staff();
        $hrd = $this->staff([], 'hrd');

        $this->actingAs($staff->user)->post(route('payroll.generate'), ['periode' => '2026-05'])->assertForbidden();
        $this->actingAs($hrd->user)->post(route('payroll.generate'), ['periode' => '2026-09'])->assertSessionHas('error');
        $this->actingAs($hrd->user)->post(route('payroll.generate'), ['periode' => '2026-13'])->assertSessionHasErrors('periode');
        $this->assertSame(0, Payroll::count());
    }

    public function test_absence_deduction_uses_daily_rate_and_excuses_leave(): void
    {
        $service = app(PayrollService::class);
        $e = $this->staff(['gaji_pokok' => $this->workDays * 100000]);

        // Hadir semua kecuali 2 hari tanpa keterangan dan 1 hari cuti disetujui.
        $this->attendAllExcept($e, ['2026-05-04', '2026-05-05', '2026-05-06']);
        LeaveRequest::create(['id_karyawan' => $e->id_karyawan, 'jenis' => 'cuti', 'sub_jenis' => 'Cuti Tahunan', 'tanggal_mulai' => '2026-05-06', 'tanggal_selesai' => '2026-05-06', 'total_hari' => 1, 'alasan' => 'x', 'status' => 'approved']);

        $c = $service->calculate($e, 5, 2026);

        $leaveDeduction = round((float) $e->gaji_pokok / 23, 2);
        $this->assertEquals(round(200000 + $leaveDeduction, 2), $c['potongan_absensi']);
        $this->assertEquals(round($this->workDays * 100000 - 200000 - $leaveDeduction, 2), $c['gaji_bersih']);
    }

    public function test_configurable_cutoff_and_leave_divisor_are_applied(): void
    {
        PengaturanAplikasi::setValue('payroll_settings', [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
        ]);

        $employee = $this->staff(['gaji_pokok' => 2300000]);
        $this->attendAllExcept($employee);
        LeaveRequest::create([
            'id_karyawan' => $employee->id_karyawan,
            'jenis' => 'cuti',
            'tanggal_mulai' => '2026-05-26',
            'tanggal_selesai' => '2026-05-27',
            'total_hari' => 2,
            'alasan' => 'Cuti',
            'status' => 'approved',
        ]);

        $calculated = app(PayrollService::class)->calculate($employee, 5, 2026);
        $this->assertEquals(2300000 / 23 * 0, $calculated['potongan_absensi']);
    }

    public function test_new_attendance_rules_calculate_meal_premium_and_absence_deduction(): void
    {
        PengaturanAplikasi::setValue('payroll_settings', array_replace(PayrollService::settings(), [
            'components' => [],
            'meal_daily_amount' => 15000,
            'meal_late_deduction' => 5000,
            'meal_missing_punch_deduction' => 5000,
            'meal_half_day_deduction' => 7500,
            'meal_leave_deduction' => 15000,
            'attendance_bonus_amount' => 200000,
            'late_deduction' => [
                ['count' => 1, 'amount' => 0],
                ['count' => 2, 'amount' => 0],
                ['count' => 3, 'amount' => 15000],
                ['count' => 6, 'amount' => 50000],
            ],
            'late_premium' => [
                ['count' => 1, 'amount' => 200000],
                ['count' => 2, 'amount' => 200000],
                ['count' => 3, 'amount' => 100000],
                ['count' => 4, 'amount' => 50000],
                ['count' => 5, 'amount' => 0],
                ['count' => 6, 'amount' => 0],
            ],
            'absence_premium' => [
                ['count' => 1, 'amount' => 100000],
                ['count' => 2, 'amount' => 50000],
                ['count' => 3, 'amount' => 0],
            ],
        ]));
        $employee = $this->staff(['gaji_pokok' => $this->workDays * 100000]);
        $this->attendAllExcept($employee, ['2026-04-27']);
        foreach (['2026-04-28', '2026-04-29', '2026-04-30'] as $date) {
            Attendance::query()->where('id_karyawan', $employee->id_karyawan)
                ->where('tanggal', $date)->update(['status' => 'terlambat']);
        }

        $calculated = app(PayrollService::class)->calculate($employee, 5, 2026);
        $details = collect($calculated['component_details'])->keyBy('key');

        $this->assertEquals(100000, $details['premi_kehadiran']['amount']);
        $this->assertEquals(($this->workDays * 15000) - 30000, $details['uang_makan']['amount']);
        $this->assertEquals(15000, $details['potongan_keterlambatan']['amount']);
        $this->assertEquals(115000, $calculated['potongan_absensi']);
    }

    public function test_global_components_change_amount_at_configured_absence_thresholds(): void
    {
        PengaturanAplikasi::setValue('payroll_settings', array_replace(PayrollService::settings(), [
            'components' => [
                [
                    'key' => 'attendance_allowance',
                    'name' => 'Tunjangan kehadiran',
                    'category' => 'earning',
                    'amount' => 200000,
                    'absence_rules' => [
                        ['count' => 1, 'amount' => 100000],
                        ['count' => 2, 'amount' => 0],
                    ],
                ],
                [
                    'key' => 'absence_deduction',
                    'name' => 'Potongan ketidakhadiran',
                    'category' => 'deduction',
                    'amount' => 0,
                    'absence_rules' => [
                        ['count' => 1, 'amount' => 50000],
                        ['count' => 2, 'amount' => 100000],
                    ],
                ],
            ],
        ]));

        $staffWithAbsence = $this->staff();
        $this->attendAllExcept($staffWithAbsence, ['2026-04-27']);
        $withAbsence = collect(app(PayrollService::class)
            ->calculate($staffWithAbsence, 5, 2026)['component_details'])
            ->keyBy('key');

        $staffWithoutAbsence = $this->staff();
        $this->attendAllExcept($staffWithoutAbsence);
        $withoutAbsence = collect(app(PayrollService::class)
            ->calculate($staffWithoutAbsence, 5, 2026)['component_details'])
            ->keyBy('key');

        $this->assertEquals(100000, $withAbsence['attendance_allowance']['amount']);
        $this->assertEquals(50000, $withAbsence['absence_deduction']['amount']);
        $this->assertEquals(200000, $withoutAbsence['attendance_allowance']['amount']);
        $this->assertEquals(0, $withoutAbsence['absence_deduction']['amount']);
    }

    public function test_super_admin_can_edit_and_remove_payroll_components(): void
    {
        $admin = $this->staff([], 'super_admin');
        $employee = $this->staff();

        $this->actingAs($admin->user)->get(route('settings.payroll'))->assertOk()
            ->assertSee('Komponen Penggajian')
            ->assertSee('Premi / Tunjangan Tambahan')
            ->assertSee('Premi Kehadiran')
            ->assertSee('Potongan Keterlambatan')
            ->assertDontSee('Premi & Potongan Kehadiran')
            ->assertSee('Gaji Pokok per Karyawan')
            ->assertSee('payroll-detail-meal')
            ->assertSee('Aturan berdasarkan ketidakhadiran')
            ->assertSee('toggle-component-details', false)
            ->assertSee('Tambah komponen');
        $this->actingAs($employee->user)->get(route('settings.payroll'))->assertForbidden();

        $this->actingAs($admin->user)->put(route('settings.payroll.update'), [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
            'meal_daily_amount' => 15000,
            'meal_late_deduction' => 5000,
            'meal_missing_punch_deduction' => 5000,
            'meal_half_day_deduction' => 7500,
            'meal_leave_deduction' => 15000,
            'components' => [
                [
                    'key' => 'premi_kehadiran',
                    'name' => 'Premi Kehadiran',
                    'category' => 'earning',
                    'amount' => 200000,
                    'attendance_metric' => 'both',
                    'late_rules' => [
                        ['count' => 1, 'amount' => 200000],
                        ['count' => 2, 'amount' => 200000],
                        ['count' => 3, 'amount' => 100000],
                        ['count' => 4, 'amount' => 50000],
                        ['count' => 5, 'amount' => 0],
                        ['count' => 6, 'amount' => 0],
                    ],
                    'absence_rules' => [
                        ['count' => 1, 'amount' => 100000],
                        ['count' => 2, 'amount' => 50000],
                        ['count' => 3, 'amount' => 0],
                    ],
                ],
                [
                    'key' => 'potongan_keterlambatan',
                    'name' => 'Potongan Keterlambatan',
                    'category' => 'deduction',
                    'amount' => 0,
                    'attendance_metric' => 'late',
                    'late_rules' => [
                        ['count' => 1, 'amount' => 0],
                        ['count' => 3, 'amount' => 15000],
                        ['count' => 6, 'amount' => 50000],
                    ],
                ],
                [
                    'key' => 'bonus_makan',
                    'name' => 'Bonus makan',
                    'category' => 'earning',
                    'amount' => 125000,
                    'absence_rules' => [
                        ['count' => 1, 'amount' => 75000],
                        ['count' => 3, 'amount' => 0],
                    ],
                ],
            ],
        ])->assertSessionHas('success');

        $this->assertSame('Bonus makan', PayrollService::settings()['components'][0]['name']);
        $this->assertSame(125000, PayrollService::settings()['components'][0]['amount']);
        $this->assertSame([
            ['count' => 1, 'amount' => 75_000.0],
            ['count' => 3, 'amount' => 0.0],
        ], PayrollService::settings()['components'][0]['absence_rules']);
        $this->assertSame(6, count(PayrollService::settings()['late_premium']));
        $this->assertSame(3, count(PayrollService::settings()['late_deduction']));

        $this->actingAs($admin->user)->put(route('settings.payroll.update'), [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
            'meal_daily_amount' => 15000,
            'meal_late_deduction' => 5000,
            'meal_missing_punch_deduction' => 5000,
            'meal_half_day_deduction' => 7500,
            'meal_leave_deduction' => 15000,
        ])->assertSessionHas('success');
        $this->assertSame([], PayrollService::settings()['components']);
        $this->assertFalse(PayrollService::settings()['attendance_bonus_enabled']);
        $this->assertFalse(PayrollService::settings()['late_deduction_enabled']);
        $removedRules = collect(app(PayrollService::class)->calculate($employee, 5, 2026)['component_details'])->keyBy('key');
        $this->assertArrayNotHasKey('premi_kehadiran', $removedRules);
        $this->assertArrayNotHasKey('potongan_keterlambatan', $removedRules);
    }

    public function test_payroll_excel_export_includes_dynamic_component_breakdown(): void
    {
        $hrd = $this->staff([], 'hrd');
        $employee = $this->staff();
        $this->payroll($employee, 'paid', [
            'tunjangan' => 200000,
            'approved_by' => $hrd->id_pengguna,
            'approved_at' => '2026-06-05 10:30:00',
            'tanggal_bayar' => '2026-06-06',
            'component_details' => [
                ['key' => 'jabatan', 'name' => 'Tunjangan jabatan', 'category' => 'earning', 'amount' => 200000],
                ['key' => 'potongan_absensi', 'name' => 'Potongan cuti & absensi', 'category' => 'deduction', 'amount' => 0],
            ],
        ]);

        $response = $this->actingAs($hrd->user)->get(route('payroll.export.xlsx', ['periode' => '2026-05']));
        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $xml = $this->sheetXml($response);

        $this->assertStringContainsString('Tunjangan jabatan', $xml);
        $this->assertStringContainsString('200000', $xml);
        $this->assertStringContainsString('s="2"><v>200000', $xml, 'komponen gaji menggunakan format mata uang');
        $this->assertStringContainsString('s="3"><v>', $xml, 'tanggal pembayaran tersimpan sebagai tanggal Excel');
        $this->assertStringContainsString('s="6"><v>', $xml, 'waktu persetujuan tersimpan sebagai tanggal dan waktu Excel');
        $this->assertStringContainsString('Mei 2026', $xml);
        $this->assertStringContainsString('<autoFilter ref=', $xml);
        $this->assertStringContainsString($employee->nama_lengkap, $xml);
        $this->assertStringNotContainsString('PPh21', $xml);
        $this->assertStringNotContainsString('BPJS', $xml);

        $this->actingAs($hrd->user)->get(route('payroll.export.print', ['periode' => '2026-05']))
            ->assertOk()->assertSee('Laporan Penggajian')->assertSee('PT. Tinta Inspirasi Indonesia')
            ->assertSee('Periode: Mei 2026');
    }

    public function test_payroll_export_groups_employee_components_with_the_same_name(): void
    {
        $hrd = $this->staff([], 'hrd');
        $first = $this->staff();
        $second = $this->staff();
        $this->payroll($first, 'draft', [
            'component_details' => [
                ['key' => 'employee_unique_a', 'name' => 'Premi khusus', 'category' => 'earning', 'amount' => 100000, 'source' => 'employee'],
            ],
        ]);
        $this->payroll($second, 'draft', [
            'component_details' => [
                ['key' => 'employee_unique_b', 'name' => 'Premi khusus', 'category' => 'earning', 'amount' => 300000, 'source' => 'employee'],
            ],
        ]);

        $response = $this->actingAs($hrd->user)->get(route('payroll.export.xlsx', ['periode' => '2026-05']));
        $xml = $this->sheetXml($response);

        $this->assertSame(1, substr_count($xml, 'Premi khusus (Penerimaan)'));
        $this->assertStringContainsString('100000', $xml);
        $this->assertStringContainsString('300000', $xml);
    }

    public function test_rejected_attendance_and_pending_leave_count_as_absent_but_pending_attendance_does_not(): void
    {
        $e = $this->staff(['gaji_pokok' => $this->workDays * 100000]);
        $this->attendAllExcept($e, ['2026-05-04', '2026-05-05']);
        $this->makeAttendance($e, '2026-05-04', '08:30:00', ['status_persetujuan' => 'rejected']);
        $this->makeAttendance($e, '2026-05-05', '08:30:00', ['status_persetujuan' => 'pending']);
        LeaveRequest::create(['id_karyawan' => $e->id_karyawan, 'jenis' => 'izin', 'tanggal_mulai' => '2026-05-04', 'tanggal_selesai' => '2026-05-04', 'total_hari' => 1, 'alasan' => 'x', 'status' => 'pending']);

        $this->assertEquals(100000, app(PayrollService::class)->calculate($e, 5, 2026)['potongan_absensi']);
    }

    public function test_holidays_are_not_deducted(): void
    {
        $e = $this->staff(['gaji_pokok' => $this->workDays * 100000]);
        $this->attendAllExcept($e, ['2026-05-04']);
        config(['payroll.holidays' => ['2026-05-04']]);

        $c = app(PayrollService::class)->calculate($e, 5, 2026);
        $this->assertEquals(0, $c['potongan_absensi']);
    }

    public function test_mid_month_joiner_is_prorated_by_working_days(): void
    {
        $e = $this->staff(['gaji_pokok' => $this->workDays * 100000, 'tanggal_masuk' => '2026-05-18']);
        $employed = WorkCalendar::workingDaysBetween(CarbonImmutable::create(2026, 5, 18), CarbonImmutable::create(2026, 5, 25));
        for ($d = CarbonImmutable::create(2026, 5, 18); $d->lte(CarbonImmutable::create(2026, 5, 25)); $d = $d->addDay()) {
            if (WorkCalendar::isPayableWorkingDay($d)) {
                $this->makeAttendance($e, $d->toDateString(), '08:30:00', ['jam_keluar' => '16:00:00']);
            }
        }

        $c = app(PayrollService::class)->calculate($e, 5, 2026);

        $this->assertEquals($employed * 100000, $c['gaji_pokok']);
        $this->assertEquals(0, $c['potongan_absensi']);
    }

    public function test_payroll_rules_feed_net_salary_without_unlisted_statutory_deductions(): void
    {
        config(['payroll.tunjangan_tetap' => 0, 'payroll.pph21_rate' => 5, 'payroll.bpjs_tk_rate' => 2, 'payroll.bpjs_kes_rate' => 1]);
        PengaturanAplikasi::setValue('payroll_settings', array_replace(PayrollService::settings(), [
            'components' => [['key' => 'tunjangan_tetap', 'name' => 'Tunjangan tetap', 'category' => 'earning', 'amount' => 500000]],
        ]));
        $e = $this->staff(['gaji_pokok' => 3000000]);
        $this->attendAllExcept($e);

        $c = app(PayrollService::class)->calculate($e, 5, 2026);

        $this->assertEquals(0, $c['pph21']);
        $this->assertEquals(0, $c['bpjs_tk']);
        $this->assertEquals(0, $c['bpjs_kes']);
        $this->assertEquals(3000000 + 500000, $c['gaji_bersih']);

        $absent = $this->staff(['gaji_pokok' => 3000000]); // tidak pernah absen -> seluruh bulan alpha
        $c2 = app(PayrollService::class)->calculate($absent, 5, 2026);
        $cutoffAbsenceDays = WorkCalendar::workingDaysBetween(
            CarbonImmutable::create(2026, 4, 26),
            CarbonImmutable::create(2026, 5, 25),
        );
        $this->assertEquals(round(3000000 / $this->workDays * $cutoffAbsenceDays, 2), $c2['potongan_absensi']);
        $this->assertGreaterThanOrEqual(0, $c2['gaji_bersih']);
    }

    public function test_employee_specific_pay_components_support_fixed_manual_and_attendance_rules(): void
    {
        $employee = $this->staff([
            'gaji_pokok' => 3000000,
            'payroll_components' => [
                ['key' => 'special_monthly', 'name' => 'Tunjangan khusus', 'category' => 'earning', 'type' => 'monthly', 'amount' => 100000],
                ['key' => 'special_period', 'name' => 'Insentif periode ini', 'category' => 'earning', 'type' => 'per_period', 'period' => '2026-05', 'amount' => 50000],
                ['key' => 'attendance_reward', 'name' => 'Premi hadir khusus', 'category' => 'earning', 'type' => 'attendance', 'attendance_metric' => 'absence', 'rules' => [
                    ['count' => 1, 'amount' => 100000],
                    ['count' => 2, 'amount' => 60000],
                ]],
                ['key' => 'employee_deduction', 'name' => 'Potongan khusus', 'category' => 'deduction', 'type' => 'monthly', 'amount' => 20000],
            ],
        ]);
        $this->attendAllExcept($employee, ['2026-04-27', '2026-04-28']);

        $calculated = app(PayrollService::class)->calculate($employee, 5, 2026);
        $details = collect($calculated['component_details'])->keyBy('key');

        $this->assertEquals(100000, $details['employee_special_monthly']['amount']);
        $this->assertEquals(50000, $details['employee_special_period']['amount']);
        $this->assertEquals(60000, $details['employee_attendance_reward']['amount']);
        $this->assertEquals(20000, $details['employee_employee_deduction']['amount']);
        $this->assertEquals(210000, $calculated['tunjangan']);
        $this->assertEquals(round(2 * 3000000 / $this->workDays, 2) + 20000, $calculated['potongan_absensi']);
        $this->assertEquals(
            round($calculated['gaji_pokok'] + $calculated['tunjangan'] - $calculated['potongan_absensi'], 2),
            $calculated['gaji_bersih'],
        );
        $nextPeriodDetails = collect(app(PayrollService::class)->calculate($employee, 6, 2026)['component_details'])->keyBy('key');
        $this->assertArrayNotHasKey('employee_special_period', $nextPeriodDetails);

        $otherEmployee = $this->staff(['gaji_pokok' => 3000000]);
        $this->attendAllExcept($otherEmployee);
        $otherDetails = collect(app(PayrollService::class)->calculate($otherEmployee, 5, 2026)['component_details'])->keyBy('key');
        $this->assertArrayNotHasKey('employee_special_monthly', $otherDetails);
    }

    public function test_employee_specific_pay_components_can_be_edited_and_cleared_on_employee_profile(): void
    {
        $admin = $this->staff([], 'super_admin');
        $employee = $this->staff();

        $this->actingAs($admin->user)->get(route('employees.edit', $employee))
            ->assertOk()
            ->assertSee('Komponen Gaji Khusus')
            ->assertSee('Ambang kehadiran');

        $components = [
            ['key' => 'monthly_bonus', 'name' => 'Tunjangan khusus', 'category' => 'earning', 'type' => 'monthly', 'amount' => '100000'],
            ['key' => 'period_incentive', 'name' => 'Insentif periode', 'category' => 'earning', 'type' => 'per_period', 'period' => '2026-05', 'amount' => '50000'],
            ['key' => 'attendance_reward', 'name' => 'Premi telat', 'category' => 'deduction', 'type' => 'attendance', 'attendance_metric' => 'late', 'rules' => [
                ['count' => '1', 'amount' => '10000'],
                ['count' => '3', 'amount' => '30000'],
            ]],
        ];

        $this->actingAs($admin->user)->put(route('employees.update', $employee), [
            'nik' => $employee->nik,
            'nama_lengkap' => $employee->nama_lengkap,
            'status_kepegawaian' => 'tetap',
            'gaji_pokok' => '3100000',
            'payroll_components_present' => '1',
            'payroll_components' => $components,
        ])->assertRedirect(route('employees.show', $employee))->assertSessionHasNoErrors();

        $saved = $employee->fresh()->payroll_components;
        $this->assertSame('per_period', $saved[1]['type']);
        $this->assertSame('2026-05', $saved[1]['period']);
        $this->assertSame(1, (int) $saved[2]['rules'][0]['count']);

        $this->actingAs($admin->user)->put(route('employees.update', $employee), [
            'nik' => $employee->nik,
            'nama_lengkap' => $employee->nama_lengkap,
            'status_kepegawaian' => 'tetap',
            'payroll_components_present' => '1',
        ])->assertRedirect(route('employees.show', $employee))->assertSessionHasNoErrors();
        $this->assertSame([], $employee->fresh()->payroll_components);
    }

    // ---------------- klaim "Ambil Gaji" ----------------

    public function test_employee_claims_after_period_end_and_supervisor_is_notified(): void
    {
        $boss = $this->staff([], 'supervisor');
        $staff = $this->staff(['id_atasan' => $boss->id_karyawan]);
        $this->attendAllExcept($staff);
        $p = $this->payroll($staff, 'draft', ['gaji_bersih' => 999]); // draft basi

        $this->actingAs($staff->user)->post(route('payroll.claim', $p))->assertSessionHas('status');

        $p->refresh();
        $this->assertSame('pending_approval', $p->status);
        $this->assertEquals(3100000, $p->gaji_bersih); // dihitung ulang saat klaim
        $n = Notifikasi::where('id_pengguna', $boss->id_pengguna)->firstOrFail();
        $this->assertSame('gaji', $n->tipe);
    }

    public function test_cannot_claim_before_period_ends(): void
    {
        Carbon::setTestNow('2026-05-24 17:00:00');
        $staff = $this->staff();
        $p = $this->payroll($staff);

        $this->actingAs($staff->user)->post(route('payroll.claim', $p))->assertSessionHas('error');
        $this->assertSame('draft', $p->fresh()->status);
    }

    public function test_claim_opens_the_day_after_the_configured_cutoff(): void
    {
        $staff = $this->staff();
        $payroll = $this->payroll($staff);

        Carbon::setTestNow('2026-05-25 23:59:00');
        $this->assertFalse(app(PayrollService::class)->isClaimable($payroll));
        Carbon::setTestNow('2026-05-26 00:00:00');
        $this->assertTrue(app(PayrollService::class)->isClaimable($payroll));
    }

    public function test_cannot_claim_someone_elses_or_twice(): void
    {
        $a = $this->staff();
        $b = $this->staff();
        $pa = $this->payroll($a);

        $this->actingAs($b->user)->post(route('payroll.claim', $pa))->assertForbidden(); // bukan jangkauan lihat b
        $this->actingAs($a->user)->post(route('payroll.claim', $pa));
        $this->actingAs($a->user)->post(route('payroll.claim', $pa))->assertSessionHas('error');
        $this->assertSame('pending_approval', $pa->fresh()->status);
    }

    public function test_rejected_claim_can_be_resubmitted(): void
    {
        $staff = $this->staff();
        $this->attendAllExcept($staff);
        $p = $this->payroll($staff, 'rejected');

        $this->actingAs($staff->user)->post(route('payroll.claim', $p))->assertSessionHas('status');
        $this->assertSame('pending_approval', $p->fresh()->status);
    }

    // ---------------- persetujuan & pembayaran ----------------

    public function test_hrd_approves_notifies_then_marks_paid(): void
    {
        $hrd = $this->staff(['nama_lengkap' => 'Hana HRD'], 'hrd');
        $staff = $this->staff();
        $p = $this->payroll($staff, 'pending_approval');

        $this->actingAs($hrd->user)->patch(route('payroll.approve', $p))->assertSessionHas('status');
        $p->refresh();
        $this->assertSame('approved', $p->status);
        $this->assertSame($hrd->id_pengguna, $p->approved_by);
        $this->assertStringContainsString('disetujui', Notifikasi::where('id_pengguna', $staff->id_pengguna)->value('pesan'));

        $this->actingAs($hrd->user)->patch(route('payroll.pay', $p))->assertSessionHas('status');
        $p->refresh();
        $this->assertSame('paid', $p->status);
        $this->assertSame('2026-06-10', $p->tanggal_bayar->toDateString());
        $this->assertSame(2, Notifikasi::where('id_pengguna', $staff->id_pengguna)->count());
    }

    public function test_rejection_notice_includes_reason(): void
    {
        $hrd = $this->staff([], 'hrd');
        $staff = $this->staff();
        $p = $this->payroll($staff, 'pending_approval');

        $this->actingAs($hrd->user)->patch(route('payroll.reject', $p), ['catatan' => 'Absensi 4 Mei belum jelas'])->assertSessionHas('status');

        $this->assertSame('rejected', $p->fresh()->status);
        $this->assertStringContainsString('Absensi 4 Mei belum jelas', Notifikasi::where('id_pengguna', $staff->id_pengguna)->value('pesan'));
    }

    public function test_supervisor_approves_only_direct_reports_and_cannot_mark_paid(): void
    {
        $boss = $this->staff([], 'supervisor');
        $mine = $this->staff(['id_atasan' => $boss->id_karyawan]);
        $other = $this->staff();
        $pm = $this->payroll($mine, 'pending_approval');
        $po = $this->payroll($other, 'pending_approval');

        $this->actingAs($boss->user)->patch(route('payroll.approve', $po))->assertForbidden();
        $this->actingAs($boss->user)->patch(route('payroll.approve', $pm))->assertSessionHas('status');
        $this->actingAs($boss->user)->patch(route('payroll.pay', $pm))->assertForbidden();
        $this->assertSame('pending_approval', $po->fresh()->status);
    }

    public function test_self_approval_and_self_payment_are_blocked(): void
    {
        $hrd = $this->staff([], 'hrd');
        $own = $this->payroll($hrd, 'pending_approval');

        $this->actingAs($hrd->user)->patch(route('payroll.approve', $own))->assertSessionHas('error');
        $this->assertSame('pending_approval', $own->fresh()->status);

        $own->update(['status' => 'approved']);
        $this->actingAs($hrd->user)->patch(route('payroll.pay', $own))->assertSessionHas('error');
        $this->assertSame('approved', $own->fresh()->status);
    }

    public function test_cannot_skip_states(): void
    {
        $hrd = $this->staff([], 'hrd');
        $staff = $this->staff();
        $draft = $this->payroll($staff, 'draft');

        $this->actingAs($hrd->user)->patch(route('payroll.approve', $draft))->assertSessionHas('error');
        $this->actingAs($hrd->user)->patch(route('payroll.pay', $draft))->assertSessionHas('error');
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_regular_employee_cannot_approve_or_pay(): void
    {
        $a = $this->staff();
        $b = $this->staff();
        $p = $this->payroll($b, 'pending_approval');

        $this->actingAs($a->user)->patch(route('payroll.approve', $p))->assertForbidden();
        $this->actingAs($a->user)->patch(route('payroll.pay', $p))->assertForbidden();
    }

    // ---------------- tampilan ----------------

    public function test_index_shows_summary_to_hrd_but_not_to_employee_and_only_own_rows(): void
    {
        $hrd = $this->staff(['nama_lengkap' => 'Hana HRD'], 'hrd');
        $a = $this->staff(['nama_lengkap' => 'Ani Staf']);
        $b = $this->staff(['nama_lengkap' => 'Budi Staf']);
        $this->payroll($a, 'paid');
        $this->payroll($b);

        $this->actingAs($hrd->user)->get(route('payroll.index', ['periode' => '2026-05']))->assertOk()
            ->assertSee('Total Payroll')->assertSee('Ani Staf')->assertSee('Budi Staf');

        $this->actingAs($a->user)->get(route('payroll.index', ['periode' => '2026-05']))->assertOk()
            ->assertDontSee('Total Payroll')->assertSee('Ani Staf')->assertDontSee('Budi Staf')->assertSee('Gaji Saya');
    }

    public function test_index_survives_garbage_input(): void
    {
        $hrd = $this->staff([], 'hrd');

        $this->actingAs($hrd->user)->get(route('payroll.index', ['periode' => 'abc', 'status' => 'x', 'division' => '9999', 'q' => str_repeat('a', 500)]))->assertOk();
    }

    public function test_slip_is_visible_only_within_scope(): void
    {
        $hrd = $this->staff([], 'hrd');
        $a = $this->staff();
        $b = $this->staff();
        $p = $this->payroll($a);

        $this->actingAs($a->user)->get(route('payroll.show', $p))->assertOk()->assertSee('Gaji bersih');
        $this->actingAs($hrd->user)->get(route('payroll.show', $p))->assertOk();
        $this->actingAs($b->user)->get(route('payroll.show', $p))->assertForbidden();
    }

    public function test_history_lists_own_periods_only(): void
    {
        $a = $this->staff();
        $b = $this->staff();
        $this->payroll($a);
        $this->payroll($b, 'paid');

        $r = $this->actingAs($a->user)->get(route('payroll.history'))->assertOk();
        $r->assertSee('Mei 2026')->assertSee('Draft')->assertDontSee('Selesai');
    }
}
