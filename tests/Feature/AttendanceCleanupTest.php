<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Payroll;
use App\Models\PengaturanAplikasi;
use App\Support\DataMaintenanceSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class AttendanceCleanupTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow('2026-03-10 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_cleanup_removes_expired_rows_and_photos_but_protects_unpaid_payroll(): void
    {
        PengaturanAplikasi::setValue('work_schedule', [
            'attendance_retention_months' => 1,
        ]);

        $withoutPayroll = $this->makeEmployee();
        $expired = $this->makeAttendance($withoutPayroll, '2025-12-20', '09:00:00', [
            'jam_keluar' => '16:00:00',
        ]);
        $expired->update([
            'foto_masuk' => 'absensi/expired-in.jpg',
            'foto_keluar' => 'absensi/expired-out.jpg',
        ]);
        Storage::disk('local')->put($expired->foto_masuk, 'photo');
        Storage::disk('local')->put($expired->foto_keluar, 'photo');

        $recent = $this->makeAttendance($withoutPayroll, '2026-03-05', '09:00:00');
        $recent->update(['foto_masuk' => 'absensi/recent-in.jpg']);
        Storage::disk('local')->put($recent->foto_masuk, 'photo');

        $unpaidEmployee = $this->makeEmployee();
        $protected = $this->makeAttendance($unpaidEmployee, '2025-12-20', '09:00:00');
        $protected->update(['foto_masuk' => 'absensi/unpaid.jpg']);
        Storage::disk('local')->put($protected->foto_masuk, 'photo');
        Payroll::create([
            'id_karyawan' => $unpaidEmployee->id_karyawan,
            'bulan' => 12,
            'tahun' => 2025,
            'status' => 'pending_approval',
        ]);

        $paidEmployee = $this->makeEmployee();
        $paid = $this->makeAttendance($paidEmployee, '2025-12-20', '09:00:00');
        $paid->update(['foto_masuk' => 'absensi/paid.jpg']);
        Storage::disk('local')->put($paid->foto_masuk, 'photo');
        Payroll::create([
            'id_karyawan' => $paidEmployee->id_karyawan,
            'bulan' => 12,
            'tahun' => 2025,
            'status' => 'paid',
        ]);

        $this->artisan('attendance:clean-old')->assertSuccessful();

        $this->assertDatabaseMissing('tbl_absensi', ['id_absensi' => $expired->id_absensi]);
        $this->assertDatabaseMissing('tbl_absensi', ['id_absensi' => $paid->id_absensi]);
        $this->assertDatabaseHas('tbl_absensi', ['id_absensi' => $recent->id_absensi]);
        $this->assertDatabaseHas('tbl_absensi', ['id_absensi' => $protected->id_absensi]);
        Storage::disk('local')->assertMissing($expired->foto_masuk);
        Storage::disk('local')->assertMissing($expired->foto_keluar);
        Storage::disk('local')->assertMissing($paid->foto_masuk);
        Storage::disk('local')->assertExists($recent->foto_masuk);
        Storage::disk('local')->assertExists($protected->foto_masuk);
    }

    public function test_cleanup_uses_configured_retention_period(): void
    {
        PengaturanAplikasi::setValue('work_schedule', [
            'attendance_retention_months' => 2,
        ]);

        $employee = $this->makeEmployee();
        $withinRetention = $this->makeAttendance($employee, '2026-01-15', '09:00:00');
        $expired = $this->makeAttendance($employee, '2025-12-31', '09:00:00');

        $this->artisan('attendance:clean-old')->assertSuccessful();

        $this->assertDatabaseHas('tbl_absensi', ['id_absensi' => $withinRetention->id_absensi]);
        $this->assertDatabaseMissing('tbl_absensi', ['id_absensi' => $expired->id_absensi]);
    }

    public function test_cleanup_can_be_disabled_from_data_maintenance_settings(): void
    {
        DataMaintenanceSettings::save(['auto_cleanup_enabled' => false]);
        $employee = $this->makeEmployee();
        $expired = $this->makeAttendance($employee, '2025-12-20', '09:00:00');

        $this->artisan('attendance:clean-old')->expectsOutput('Penghapusan otomatis riwayat absensi sedang dinonaktifkan.')->assertSuccessful();

        $this->assertDatabaseHas('tbl_absensi', ['id_absensi' => $expired->id_absensi]);
    }
}
