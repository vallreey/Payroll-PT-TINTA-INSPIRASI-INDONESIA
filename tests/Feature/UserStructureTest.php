<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class UserStructureTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_only_super_admin_can_open_the_structure_page(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $hrd = $this->makeEmployee('hrd');

        $this->actingAs($admin->user)->get(route('users.structure.index'))->assertOk();
        $this->actingAs($hrd->user)->get(route('users.structure.index'))->assertForbidden();
    }

    public function test_admin_can_assign_any_active_employee_as_direct_supervisor(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $manager = $this->makeEmployee('karyawan', ['jabatan' => 'Koordinator Tim']);
        $staff = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Anggota Tim']);

        $this->actingAs($admin->user)
            ->patch(route('users.structure.update', $staff), ['id_atasan' => $manager->id_karyawan])
            ->assertRedirect(route('users.structure.index'))
            ->assertSessionHas('status');

        $staff->refresh();
        $this->assertSame($manager->id_karyawan, $staff->id_atasan);
        $this->assertTrue(app(ApprovalService::class)->canApproveFor($manager->user, $staff));
    }

    public function test_admin_can_search_employees_by_identity_or_current_supervisor_and_keep_search_after_update(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $manager = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Ayu Manager', 'nik' => 'MGR-SEARCH']);
        $staff = $this->makeEmployee('karyawan', [
            'nama_lengkap' => 'Budi Staff',
            'nik' => 'EMP-SEARCH',
            'id_atasan' => $manager->id_karyawan,
        ]);
        $this->makeEmployee('karyawan', ['nama_lengkap' => 'Citra Lain', 'nik' => 'EMP-OTHER']);

        $this->actingAs($admin->user)
            ->get(route('users.structure.index', ['q' => 'EMP-SEARCH']))
            ->assertOk()
            ->assertSee('Budi Staff')
            ->assertViewHas('employees', fn ($employees) => $employees->pluck('id_karyawan')->all() === [$staff->id_karyawan]);

        $this->actingAs($admin->user)
            ->get(route('users.structure.index', ['q' => 'Ayu Manager']))
            ->assertOk()
            ->assertViewHas('employees', fn ($employees) => $employees->pluck('id_karyawan')->sort()->values()->all()
                === collect([$manager->id_karyawan, $staff->id_karyawan])->sort()->values()->all());

        $this->actingAs($admin->user)
            ->patch(route('users.structure.update', $staff), [
                'id_atasan' => '',
                'q' => 'EMP-SEARCH',
            ])
            ->assertRedirect(route('users.structure.index', ['q' => 'EMP-SEARCH']));
    }

    public function test_live_search_returns_only_the_matching_employee_rows_as_json(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $staff = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Budi Staff', 'nik' => 'EMP-LIVE']);
        $this->makeEmployee('karyawan', ['nama_lengkap' => 'Citra Lain', 'nik' => 'EMP-OTHER']);

        $response = $this->actingAs($admin->user)
            ->get(route('users.structure.index', ['q' => 'EMP-LIVE']), [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->assertStringContainsString('structure-'.$staff->id_karyawan, $response->json('html'));
    }

    public function test_manager_can_approve_only_assigned_direct_reports(): void
    {
        $manager = $this->makeEmployee('karyawan');
        $report = $this->makeEmployee('karyawan', ['id_atasan' => $manager->id_karyawan]);
        $other = $this->makeEmployee('karyawan');
        $attendance = $this->makeAttendance($report, '2026-06-22', '08:40:00');
        $otherAttendance = $this->makeAttendance($other, '2026-06-22', '08:41:00');

        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $attendance))
            ->assertSessionHas('status');
        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $otherAttendance))
            ->assertForbidden();

        $this->assertSame('approved', $attendance->fresh()->status_persetujuan);
        $this->assertSame('pending', $otherAttendance->fresh()->status_persetujuan);
    }

    public function test_ceo_can_approve_assigned_hrd_but_cannot_access_unassigned_employees(): void
    {
        $ceo = $this->makeEmployee('direktur');
        $hrd = $this->makeEmployee('hrd', ['id_atasan' => $ceo->id_karyawan]);
        $staff = $this->makeEmployee('karyawan');
        $hrdAttendance = $this->makeAttendance($hrd, '2026-06-22', '08:40:00');
        $staffAttendance = $this->makeAttendance($staff, '2026-06-22', '08:41:00');
        $hrdLeave = LeaveRequest::create([
            'id_karyawan' => $hrd->id_karyawan,
            'jenis' => 'sakit',
            'sub_jenis' => 'Sakit',
            'tanggal_mulai' => '2026-06-22',
            'tanggal_selesai' => '2026-06-22',
            'total_hari' => 1,
            'alasan' => 'Demam',
            'status' => 'pending',
        ]);
        $hrdPayroll = Payroll::create([
            'id_karyawan' => $hrd->id_karyawan,
            'bulan' => 5,
            'tahun' => 2026,
            'gaji_pokok' => 5000000,
            'tunjangan' => 0,
            'potongan_absensi' => 0,
            'pph21' => 0,
            'bpjs_tk' => 0,
            'bpjs_kes' => 0,
            'gaji_bersih' => 5000000,
            'status' => 'pending_approval',
        ]);

        $this->actingAs($ceo->user)
            ->patch(route('attendance.approve', $hrdAttendance))
            ->assertSessionHas('status');
        $this->actingAs($ceo->user)
            ->patch(route('leaves.approve', $hrdLeave))
            ->assertSessionHas('status');
        $this->actingAs($ceo->user)
            ->patch(route('payroll.approve', $hrdPayroll))
            ->assertSessionHas('status');
        $this->actingAs($ceo->user)
            ->patch(route('attendance.approve', $staffAttendance))
            ->assertForbidden();
        $this->actingAs($ceo->user)
            ->get(route('employees.show', $staff))
            ->assertForbidden();
        $this->actingAs($ceo->user)
            ->get(route('employees.show', $hrd))
            ->assertOk();
        $this->assertSame('approved', $hrdPayroll->fresh()->status);
        $this->assertSame('approved', $hrdLeave->fresh()->status);
    }

    public function test_reporting_line_cannot_point_to_self_or_a_subordinate(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $manager = $this->makeEmployee('karyawan');
        $report = $this->makeEmployee('karyawan', ['id_atasan' => $manager->id_karyawan]);

        $this->actingAs($admin->user)
            ->patch(route('users.structure.update', $manager), ['id_atasan' => $manager->id_karyawan])
            ->assertSessionHasErrors('id_atasan');
        $this->actingAs($admin->user)
            ->patch(route('users.structure.update', $manager), ['id_atasan' => $report->id_karyawan])
            ->assertSessionHasErrors('id_atasan');

        $this->assertNull($manager->fresh()->id_atasan);
    }
}
