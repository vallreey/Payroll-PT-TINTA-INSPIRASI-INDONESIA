<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use App\Models\UserRole;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_only_super_admin_can_manage_departments(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $hrd = $this->makeEmployee('hrd');

        $this->actingAs($admin)->get(route('users.departments.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.departments.create'))->assertOk();
        $this->actingAs($hrd->user)->get(route('users.departments.index'))->assertForbidden();
    }

    public function test_super_admin_can_create_department_with_multiple_optional_supervisors(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $firstSupervisor = $this->makeEmployee('supervisor');
        $secondSupervisor = $this->makeEmployee('direktur');

        $this->actingAs($admin)->post(route('users.departments.store'), [
            'nama_departemen' => 'Operasional',
            'deskripsi' => 'Operasional perusahaan',
            'supervisors' => [$firstSupervisor->id_karyawan, $secondSupervisor->id_karyawan],
        ])->assertRedirect(route('users.departments.index'))->assertSessionHas('status');

        $department = Department::query()->where('nama_departemen', 'Operasional')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$firstSupervisor->id_karyawan, $secondSupervisor->id_karyawan],
            $department->supervisors()->pluck('tbl_karyawan.id_karyawan')->all(),
        );
        $this->actingAs($admin)->get(route('users.departments.edit', $department))
            ->assertOk()
            ->assertSee('Supervisor divisi');
        $this->actingAs($admin)->get(route('users.departments.index'))
            ->assertOk()
            ->assertSee('Operasional')
            ->assertSee('Tambah divisi');

        $this->actingAs($admin)->post(route('users.departments.store'), [
            'nama_departemen' => 'Administrasi',
            'supervisors' => [],
        ])->assertRedirect(route('users.departments.index'));

        $this->assertDatabaseHas('tbl_departemen', ['nama_departemen' => 'Administrasi']);
    }

    public function test_department_supervisors_must_have_an_approval_permission(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $employee = $this->makeEmployee('karyawan');
        $approvalOnlyRole = UserRole::query()->create([
            'nama_role' => 'Persetujuan Saja',
            'slug' => 'persetujuan_saja',
            'permissions' => ['attendance.approve'],
            'data_scope' => 'department',
        ]);
        $approvalOnlyEmployee = $this->makeEmployee('karyawan');
        $approvalOnlyEmployee->user->update(['id_role' => $approvalOnlyRole->id_role]);

        $this->actingAs($admin)->post(route('users.departments.store'), [
            'nama_departemen' => 'Administrasi',
            'supervisors' => [$employee->id_karyawan],
        ])->assertSessionHasErrors('supervisors.0');

        $this->actingAs($admin)->post(route('users.departments.store'), [
            'nama_departemen' => 'Dukungan',
            'supervisors' => [$approvalOnlyEmployee->id_karyawan],
        ])->assertSessionHasErrors('supervisors.0');

        $this->assertDatabaseMissing('tbl_departemen', ['nama_departemen' => 'Administrasi']);
        $this->assertDatabaseMissing('tbl_departemen', ['nama_departemen' => 'Dukungan']);
    }

    public function test_deleting_populated_department_requires_a_different_destination_and_moves_employees(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $source = $this->departmentNamed('Sumber');
        $destination = $this->departmentNamed('Tujuan');
        $supervisor = $this->makeEmployee('supervisor', ['id_departemen' => $source->id_departemen]);
        $employee = $this->makeEmployee('karyawan', ['id_departemen' => $source->id_departemen]);
        $source->supervisors()->attach($supervisor->id_karyawan);

        $this->actingAs($admin)->delete(route('users.departments.destroy', $source))
            ->assertSessionHasErrors('target_department_id');
        $this->actingAs($admin)->delete(route('users.departments.destroy', $source), [
            'target_department_id' => $source->id_departemen,
        ])->assertSessionHasErrors('target_department_id');
        $this->assertDatabaseHas('tbl_departemen', ['id_departemen' => $source->id_departemen]);

        $this->actingAs($admin)->delete(route('users.departments.destroy', $source), [
            'target_department_id' => $destination->id_departemen,
        ])->assertRedirect(route('users.departments.index'))->assertSessionHas('status');

        $this->assertDatabaseMissing('tbl_departemen', ['id_departemen' => $source->id_departemen]);
        $this->assertSame($destination->id_departemen, $employee->fresh()->id_departemen);
        $this->assertFalse($destination->supervisors()->whereKey($supervisor->id_karyawan)->exists());
    }

    public function test_assigned_supervisor_sees_only_supervised_department_employees(): void
    {
        $role = UserRole::query()->create([
            'nama_role' => 'Supervisor Divisi',
            'slug' => 'supervisor_divisi',
            'permissions' => ['employees.view', 'attendance.view', 'attendance.approve'],
            'data_scope' => 'own',
        ]);
        $department = $this->departmentNamed('Operasional');
        $otherDepartment = $this->departmentNamed('Keuangan');
        $supervisor = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $supervisor->user->update(['id_role' => $role->id_role]);
        $departmentEmployee = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $otherEmployee = $this->makeEmployee('karyawan', ['id_departemen' => $otherDepartment->id_departemen]);
        $department->supervisors()->attach($supervisor->id_karyawan);

        $this->actingAs($supervisor->user)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee($departmentEmployee->nama_lengkap)
            ->assertDontSee($otherEmployee->nama_lengkap);

        $this->assertSame('department', $supervisor->user->fresh()->dataScope());
    }

    public function test_department_supervisors_are_used_after_direct_manager_and_before_hrd(): void
    {
        $department = $this->departmentNamed('Operasional');
        $supervisor = $this->makeEmployee('supervisor', ['id_departemen' => $department->id_departemen]);
        $subject = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $attendance = $this->makeAttendance($subject, now()->toDateString(), '08:40:00');
        $department->supervisors()->attach($supervisor->id_karyawan);

        $this->actingAs($supervisor->user)
            ->patch(route('attendance.approve', $attendance))
            ->assertSessionHas('status');

        $this->assertSame('approved', $attendance->fresh()->status_persetujuan);
        $this->assertSame($supervisor->id_pengguna, $attendance->fresh()->approved_by);
    }

    public function test_direct_manager_and_department_supervisor_can_both_approve_attendance(): void
    {
        $department = $this->departmentNamed('Operasional');
        $manager = $this->makeEmployee('supervisor', ['id_departemen' => $department->id_departemen]);
        $divisionSupervisor = $this->makeEmployee('direktur', ['id_departemen' => $department->id_departemen]);
        $subject = $this->makeEmployee('karyawan', [
            'id_departemen' => $department->id_departemen,
            'id_atasan' => $manager->id_karyawan,
        ]);
        $divisionAttendance = $this->makeAttendance($subject, now()->toDateString(), '08:40:00');
        $managerAttendance = $this->makeAttendance($subject, now()->addDay()->toDateString(), '08:40:00');
        $department->supervisors()->attach($divisionSupervisor->id_karyawan);

        $this->actingAs($divisionSupervisor->user)
            ->patch(route('attendance.approve', $divisionAttendance))
            ->assertSessionHas('status');
        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $managerAttendance))
            ->assertSessionHas('status');

        $this->assertSame($divisionSupervisor->id_pengguna, $divisionAttendance->fresh()->approved_by);
        $this->assertSame($manager->id_pengguna, $managerAttendance->fresh()->approved_by);
    }

    public function test_department_supervisor_can_fallback_when_direct_manager_lacks_approval_permission(): void
    {
        $department = $this->departmentNamed('Operasional');
        $role = UserRole::query()->create([
            'nama_role' => 'Pengelola Data',
            'slug' => 'pengelola_data',
            'permissions' => ['employees.view'],
            'data_scope' => 'own',
        ]);
        $manager = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $manager->user->update(['id_role' => $role->id_role]);
        $divisionSupervisor = $this->makeEmployee('supervisor', ['id_departemen' => $department->id_departemen]);
        $subject = $this->makeEmployee('karyawan', [
            'id_departemen' => $department->id_departemen,
            'id_atasan' => $manager->id_karyawan,
        ]);
        $attendance = $this->makeAttendance($subject, now()->toDateString(), '08:40:00');
        $department->supervisors()->attach($divisionSupervisor->id_karyawan);

        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $attendance))
            ->assertForbidden();
        $this->actingAs($divisionSupervisor->user)
            ->patch(route('attendance.approve', $attendance))
            ->assertSessionHas('status');

        $this->assertSame($divisionSupervisor->id_pengguna, $attendance->fresh()->approved_by);
    }

    public function test_approval_permission_is_checked_per_workflow_before_falling_back_to_hrd(): void
    {
        $department = $this->departmentNamed('Operasional');
        $role = UserRole::query()->create([
            'nama_role' => 'Supervisor Absensi',
            'slug' => 'supervisor_absensi',
            'permissions' => ['attendance.approve'],
            'data_scope' => 'department',
        ]);
        $supervisor = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $supervisor->user->update(['id_role' => $role->id_role]);
        $subject = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $hrd = $this->makeEmployee('hrd');
        $department->supervisors()->attach($supervisor->id_karyawan);

        $service = app(ApprovalService::class);
        $attendanceApprovers = $service->approversFor($subject, 'attendance.approve');
        $leaveApprovers = $service->approversFor($subject, 'leaves.approve');

        $this->assertTrue($attendanceApprovers->contains('id_pengguna', $supervisor->id_pengguna));
        $this->assertFalse($attendanceApprovers->contains('id_pengguna', $hrd->id_pengguna));
        $this->assertTrue($leaveApprovers->contains('id_pengguna', $hrd->id_pengguna));
        $this->assertFalse($leaveApprovers->contains('id_pengguna', $supervisor->id_pengguna));
    }
}
