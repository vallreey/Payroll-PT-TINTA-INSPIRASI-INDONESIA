<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\PengaturanAplikasi;
use App\Support\DataMaintenanceSettings;
use App\Support\WorkCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Persetujuan absensi (SRS use case 015/028/041/054, AC-008). */
class AttendanceApprovalTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-22 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hrd_approves_and_employee_is_notified(): void
    {
        $hrd = $this->makeEmployee('hrd', ['nama_lengkap' => 'Hana HRD']);
        $staff = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($staff, '2026-06-22', '08:40:00');

        $this->actingAs($hrd->user)->patch(route('attendance.approve', $a))->assertSessionHas('status');

        $a->refresh();
        $this->assertSame('approved', $a->status_persetujuan);
        $this->assertSame($hrd->id_pengguna, $a->approved_by);
        $this->assertNotNull($a->approved_at);

        $n = Notifikasi::where('id_pengguna', $staff->id_pengguna)->firstOrFail();
        $this->assertSame('absensi', $n->tipe);
        $this->assertStringContainsString('disetujui', $n->pesan);
        $this->assertStringContainsString('Hana HRD', $n->pesan);
        $this->assertSame(
            route('attendance.index', ['date' => $a->tanggal, 'q' => $staff->nik, 'status' => 'approved'], false),
            $n->url,
        );
        $this->assertFalse($n->is_read);
    }

    public function test_super_admin_can_save_daily_work_hours_and_data_cleanup_retention(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $dailySchedules = [];
        foreach (range(1, 7) as $day) {
            $dailySchedules[$day] = [
                'work_start' => $day === 1 ? '08:00' : '09:00',
                'work_end' => $day === 1 ? '15:00' : '16:00',
            ];
        }

        $this->actingAs($admin->user)
            ->put(route('settings.work.update'), [
                'daily_schedules' => $dailySchedules,
                'work_days' => [1, 2, 3, 4, 5],
                'early_minutes' => 30,
                'late_tolerance_minutes' => 10,
            ])
            ->assertSessionHas('success');

        $settings = WorkCalendar::settings();
        $this->assertSame('08:00', $settings['daily_schedules'][1]['work_start']);
        $this->assertSame('09:00', $settings['daily_schedules'][2]['work_start']);
        $this->assertSame([1, 2, 3, 4, 5], $settings['work_days']);

        $this->put(route('settings.data-maintenance.update'), [
            'automatic_backup_enabled' => 1,
            'backup_interval_months' => 1,
            'backup_retention_months' => 12,
            'auto_cleanup_enabled' => 1,
            'attendance_retention_months' => 3,
        ])->assertSessionHas('success');

        $this->assertSame(3, DataMaintenanceSettings::settings()['attendance_retention_months']);
    }

    public function test_rejecting_notifies_the_employee(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($staff, '2026-06-22', '08:40:00');

        $this->actingAs($hrd->user)->patch(route('attendance.reject', $a))->assertSessionHas('status');

        $this->assertSame('rejected', $a->fresh()->status_persetujuan);
        $this->assertStringContainsString('ditolak', Notifikasi::where('id_pengguna', $staff->id_pengguna)->value('pesan'));
    }

    public function test_hrd_can_approve_all_pending_attendance_matching_the_filters(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $firstStaff = $this->makeEmployee('karyawan');
        $secondStaff = $this->makeEmployee('karyawan');
        $oldAttendance = $this->makeAttendance($secondStaff, '2026-06-21', '08:40:00');
        $first = $this->makeAttendance($firstStaff, '2026-06-22', '08:40:00');
        $second = $this->makeAttendance($secondStaff, '2026-06-22', '08:45:00');

        $this->actingAs($hrd->user)
            ->post(route('attendance.bulk-decision', ['date' => '2026-06-22']), ['decision' => 'approved'])
            ->assertSessionHas('status', '2 absensi berhasil disetujui.');

        $this->assertSame('approved', $first->fresh()->status_persetujuan);
        $this->assertSame('approved', $second->fresh()->status_persetujuan);
        $this->assertSame('pending', $oldAttendance->fresh()->status_persetujuan);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $firstStaff->id_pengguna)->count());
        $this->assertSame(1, Notifikasi::where('id_pengguna', $secondStaff->id_pengguna)->count());
    }

    public function test_hrd_can_reject_all_pending_attendance_matching_the_filters(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $firstStaff = $this->makeEmployee('karyawan');
        $secondStaff = $this->makeEmployee('karyawan');
        $first = $this->makeAttendance($firstStaff, '2026-06-22', '09:30:00');
        $second = $this->makeAttendance($secondStaff, '2026-06-22', '09:40:00');

        $this->actingAs($hrd->user)
            ->post(route('attendance.bulk-decision', ['date' => '2026-06-22']), ['decision' => 'rejected'])
            ->assertSessionHas('status', '2 absensi berhasil ditolak.');

        $this->assertSame('rejected', $first->fresh()->status_persetujuan);
        $this->assertSame('rejected', $second->fresh()->status_persetujuan);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $firstStaff->id_pengguna)->count());
        $this->assertSame(1, Notifikasi::where('id_pengguna', $secondStaff->id_pengguna)->count());
    }

    public function test_supervisor_can_decide_only_for_direct_reports(): void
    {
        $boss = $this->makeEmployee('supervisor');
        $mine = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);
        $notMine = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($mine, '2026-06-22', '08:40:00');
        $b = $this->makeAttendance($notMine, '2026-06-22', '08:41:00');

        $this->actingAs($boss->user)->patch(route('attendance.approve', $a))->assertSessionHas('status');
        $this->actingAs($boss->user)->patch(route('attendance.approve', $b))->assertForbidden();

        $this->assertSame('approved', $a->fresh()->status_persetujuan);
        $this->assertSame('pending', $b->fresh()->status_persetujuan);
    }

    public function test_division_supervisor_and_direct_manager_can_both_approve_attendance(): void
    {
        $department = $this->departmentNamed('Operasional');
        $boss = $this->makeEmployee('supervisor');
        $divisionSupervisor = $this->makeEmployee('supervisor');
        $staff = $this->makeEmployee('karyawan', [
            'id_departemen' => $department->id_departemen,
            'id_atasan' => $boss->id_karyawan,
        ]);
        $department->supervisors()->attach($divisionSupervisor->id_karyawan);

        $divisionApproved = $this->makeAttendance($staff, '2026-06-22', '09:30:00');
        $managerApproved = $this->makeAttendance($staff, '2026-06-23', '09:30:00');

        $this->actingAs($divisionSupervisor->user)
            ->patch(route('attendance.approve', $divisionApproved))
            ->assertSessionHas('status');
        $this->actingAs($boss->user)
            ->patch(route('attendance.approve', $managerApproved))
            ->assertSessionHas('status');

        $this->assertSame('Approved by Operasional', $divisionApproved->fresh()->keterangan);
        $this->assertNull($managerApproved->fresh()->keterangan);
        $this->assertSame('approved', $divisionApproved->fresh()->status_persetujuan);
        $this->assertSame('approved', $managerApproved->fresh()->status_persetujuan);
    }

    public function test_super_admin_can_update_attendance_settings_and_other_roles_cannot(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $hrd = $this->makeEmployee('hrd');
        PengaturanAplikasi::setValue('work_schedule', [
            'work_start' => '09:00',
            'work_end' => '16:00',
            'work_days' => [1, 2, 3, 4, 5],
            'early_minutes' => 30,
            'late_tolerance_minutes' => 5,
        ]);

        $this->actingAs($admin->user)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Atur Jam Kerja');
        $this->actingAs($admin->user)
            ->get(route('settings.work'))
            ->assertOk()
            ->assertSee('Toleransi Keterlambatan');

        $this->actingAs($hrd->user)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertDontSee('Atur Jam Kerja');

        $this->actingAs($admin->user)
            ->put(route('settings.attendance.update'), [
                'work_start' => '08:30',
                'late_tolerance_minutes' => '15',
            ])
            ->assertSessionHas('success');

        $settings = WorkCalendar::settings();
        $this->assertSame('08:30', $settings['work_start']);
        $this->assertSame(15, $settings['late_tolerance_minutes']);
        $this->assertSame('16:00', $settings['work_end']);

        $this->actingAs($hrd->user)
            ->put(route('settings.attendance.update'), [
                'work_start' => '08:00',
                'late_tolerance_minutes' => 0,
            ])
            ->assertForbidden();

        $this->actingAs($admin->user)
            ->put(route('settings.work.update'), [
                'work_start' => '08:30',
                'work_end' => '16:00',
                'work_days' => [1, 2, 3, 4, 5],
                'early_minutes' => 30,
            ])
            ->assertSessionHas('success');

        $this->assertSame(15, WorkCalendar::settings()['late_tolerance_minutes']);
    }

    public function test_nobody_can_decide_their_own_attendance(): void
    {
        foreach (['hrd', 'direktur', 'super_admin', 'supervisor'] as $role) {
            $me = $this->makeEmployee($role);
            $a = $this->makeAttendance($me, '2026-06-22', '08:40:00');

            $this->actingAs($me->user)->patch(route('attendance.approve', $a))->assertForbidden();
            $this->assertSame('pending', $a->fresh()->status_persetujuan, "role {$role}");
        }
    }

    public function test_regular_employee_cannot_approve_anything(): void
    {
        $colleague = $this->makeEmployee('karyawan');
        $other = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($other, '2026-06-22', '08:40:00');

        $this->actingAs($colleague->user)->patch(route('attendance.approve', $a))->assertForbidden();
        $this->actingAs($colleague->user)->patch(route('attendance.reject', $a))->assertForbidden();
        $this->assertSame('pending', $a->fresh()->status_persetujuan);
    }

    public function test_decision_cannot_be_made_twice(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $director = $this->makeEmployee('direktur');
        $staff = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($staff, '2026-06-22', '08:40:00');

        $this->actingAs($hrd->user)->patch(route('attendance.approve', $a))->assertSessionHas('status');
        $this->actingAs($director->user)->patch(route('attendance.reject', $a))->assertForbidden();

        $this->assertSame('approved', $a->fresh()->status_persetujuan);
        $this->assertSame($hrd->id_pengguna, $a->fresh()->approved_by);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $staff->id_pengguna)->count());
    }

    public function test_action_menu_is_shown_only_when_the_user_can_decide(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');
        $own = $this->makeAttendance($hrd, '2026-06-22', '08:30:00');
        $theirs = $this->makeAttendance($staff, '2026-06-22', '08:40:00');

        $html = $this->actingAs($hrd->user)->get(route('attendance.index'))->assertOk()->getContent();

        $this->assertStringContainsString(route('attendance.approve', $theirs), $html, 'HRD boleh menyetujui absensi karyawan');
        $this->assertStringNotContainsString(route('attendance.approve', $own), $html, 'tidak ada tombol untuk absensi sendiri');
        $this->assertStringContainsString('Setujui semua', $html);
        $this->assertStringContainsString('Tolak semua', $html);
    }

    public function test_guest_cannot_decide(): void
    {
        $staff = $this->makeEmployee('karyawan');
        $a = $this->makeAttendance($staff, '2026-06-22', '08:40:00');

        $this->patch(route('attendance.approve', $a))->assertRedirect(route('login'));
    }
}
