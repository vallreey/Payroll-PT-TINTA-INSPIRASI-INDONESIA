<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Notifikasi;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_edit_check_in_and_check_out_and_status_is_recalculated(): void
    {
        $this->setWorkSchedule();
        $superAdmin = User::factory()->approved()->create(['role' => 'super_admin']);
        $attendance = $this->createAttendance();

        $this->actingAs($superAdmin)
            ->get(route('attendance.index', ['date' => '2026-06-22']))
            ->assertOk()
            ->assertSee(route('attendance.edit', $attendance), false)
            ->assertSee('Edit Absensi');

        $this->actingAs($superAdmin)
            ->get(route('attendance.edit', $attendance))
            ->assertOk()
            ->assertSee('name="jam_masuk"', false)
            ->assertSee('name="jam_keluar"', false)
            ->assertSee('name="status_persetujuan"', false)
            ->assertSee('Diterima')
            ->assertSee('Ditolak');

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '09:06',
                'jam_keluar' => '17:00',
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-06-22']));

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'jam_masuk' => '09:06:00',
            'jam_keluar' => '17:00:00',
            'status' => 'terlambat',
            'status_persetujuan' => 'approved',
        ]);

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '09:05',
                'jam_keluar' => '',
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-06-22']));

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'jam_masuk' => '09:05:00',
            'jam_keluar' => null,
            'status' => 'hadir',
            'status_persetujuan' => 'approved',
        ]);
    }

    public function test_only_super_admin_can_open_or_update_attendance(): void
    {
        $hrd = User::factory()->approved()->create(['role' => 'hrd']);
        $attendance = $this->createAttendance();

        $this->actingAs($hrd)
            ->get(route('attendance.index', ['date' => '2026-06-22']))
            ->assertOk()
            ->assertDontSee(route('attendance.edit', $attendance), false)
            ->assertDontSee('Edit Absensi');

        $this->actingAs($hrd)
            ->get(route('attendance.edit', $attendance))
            ->assertForbidden();

        $this->actingAs($hrd)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '09:06',
                'jam_keluar' => '17:00',
                'status_persetujuan' => 'rejected',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'jam_masuk' => '08:50:00',
            'status' => 'hadir',
            'status_persetujuan' => 'approved',
        ]);
    }

    public function test_super_admin_can_change_approval_decision_and_employee_is_notified(): void
    {
        $superAdmin = User::factory()->approved()->create(['role' => 'super_admin']);
        $attendance = $this->createAttendance();
        $attendance->update(['status_persetujuan' => 'rejected']);
        $employeeUserId = $attendance->employee->id_pengguna;

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '08:50',
                'jam_keluar' => '',
                'status_persetujuan' => 'approved',
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-06-22']));

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'status_persetujuan' => 'approved',
            'approved_by' => $superAdmin->id_pengguna,
        ]);
        $this->assertDatabaseHas('tbl_notifikasi', [
            'id_pengguna' => $employeeUserId,
            'judul' => 'Absensi disetujui',
        ]);

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '08:50',
                'jam_keluar' => '',
                'status_persetujuan' => 'rejected',
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-06-22']));

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'status_persetujuan' => 'rejected',
            'approved_by' => $superAdmin->id_pengguna,
        ]);
        $this->assertSame(2, Notifikasi::where('id_pengguna', $employeeUserId)
            ->where('tipe', 'absensi')
            ->count());
    }

    public function test_check_out_cannot_be_earlier_than_check_in(): void
    {
        $superAdmin = User::factory()->approved()->create(['role' => 'super_admin']);
        $attendance = $this->createAttendance();

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '09:00',
                'jam_keluar' => '08:59',
            ])
            ->assertSessionHasErrors('jam_keluar');

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'jam_masuk' => '08:50:00',
            'jam_keluar' => null,
        ]);
    }

    public function test_editing_only_check_out_preserves_check_in_seconds_for_late_calculation(): void
    {
        $this->setWorkSchedule();
        $superAdmin = User::factory()->approved()->create(['role' => 'super_admin']);
        $attendance = $this->createAttendance();
        $attendance->update([
            'jam_masuk' => '09:05:30',
            'status' => 'terlambat',
        ]);

        $this->actingAs($superAdmin)
            ->put(route('attendance.update', $attendance), [
                'jam_masuk' => '09:05',
                'jam_keluar' => '17:00',
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-06-22']));

        $this->assertDatabaseHas('tbl_absensi', [
            'id_absensi' => $attendance->id_absensi,
            'jam_masuk' => '09:05:30',
            'jam_keluar' => '17:00:00',
            'status' => 'terlambat',
        ]);
    }

    private function setWorkSchedule(): void
    {
        PengaturanAplikasi::setValue('work_schedule', [
            'work_start' => '09:00',
            'work_end' => '17:00',
            'work_days' => [1, 2, 3, 4, 5],
            'early_minutes' => 30,
            'late_tolerance_minutes' => 5,
        ]);
    }

    private function createAttendance(): Attendance
    {
        $employeeUser = User::factory()->approved()->create(['role' => 'karyawan']);
        $employee = Employee::create([
            'id_pengguna' => $employeeUser->id_pengguna,
            'nik' => 'EDIT-001',
            'nama_lengkap' => 'Karyawan Uji',
        ]);

        return Attendance::create([
            'id_karyawan' => $employee->id_karyawan,
            'tanggal' => '2026-06-22',
            'jam_masuk' => '08:50:00',
            'foto_masuk' => 'absensi/test/masuk.jpg',
            'lat_masuk' => -7.4243,
            'long_masuk' => 109.2302,
            'status' => 'hadir',
            'status_persetujuan' => 'approved',
        ]);
    }
}
