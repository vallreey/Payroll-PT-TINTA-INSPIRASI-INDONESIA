<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_only_super_admin_can_manage_custom_roles(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $employee = $this->makeEmployee('hrd');

        $this->actingAs($admin)->get(route('users.roles.index'))->assertOk();
        $this->actingAs($employee->user)->get(route('users.roles.index'))->assertForbidden();
    }

    public function test_super_admin_can_create_role_with_permissions_and_scope(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get(route('users.roles.create'))->assertOk()->assertSee('Izin akses');

        $this->actingAs($admin)->post(route('users.roles.store'), [
            'nama_role' => 'Direktur Operasional',
            'permissions' => ['attendance.view', 'attendance.approve', 'payroll.view', 'payroll.approve'],
            'data_scope' => 'direct_reports',
        ])->assertRedirect(route('users.roles.index'))->assertSessionHas('status');

        $role = UserRole::query()->where('slug', 'direktur_operasional')->firstOrFail();
        $this->assertSame(['attendance.view', 'attendance.approve', 'payroll.view', 'payroll.approve'], $role->permissions);
        $this->assertSame('direct_reports', $role->data_scope);
        $this->actingAs($admin)->get(route('users.roles.edit', $role))->assertOk()->assertSee('Direktur Operasional');
        $this->actingAs($admin)->put(route('users.roles.update', $role), [
            'nama_role' => 'Direktur Operasional',
            'permissions' => ['attendance.view'],
            'data_scope' => 'department',
        ])->assertRedirect(route('users.roles.index'))->assertSessionHas('status');

        $this->assertSame(['attendance.view'], $role->fresh()->permissions);
        $this->assertSame('department', $role->fresh()->data_scope);
    }

    public function test_builtin_roles_are_listed_and_their_permissions_can_be_changed(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $hrd = $this->makeEmployee('hrd');
        $role = UserRole::query()->where('slug', 'hrd')->firstOrFail();
        UserRole::query()->create([
            'nama_role' => 'Audit Internal',
            'slug' => 'audit_internal',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ]);

        $this->actingAs($admin)->get(route('users.roles.index'))
            ->assertOk()
            ->assertSee('Role')
            ->assertDontSee('Role bawaan')
            ->assertDontSee('Role tambahan')
            ->assertSee('Super Admin')
            ->assertSee('HRD')
            ->assertSee('CEO/Direktur')
            ->assertSee('Karyawan')
            ->assertSee('Audit Internal');

        $this->actingAs($admin)->put(route('users.roles.update', $role), [
            'nama_role' => 'HRD',
            'permissions' => ['employees.view', 'attendance.view'],
            'data_scope' => 'department',
        ])->assertRedirect(route('users.roles.index'))->assertSessionHas('status');

        $hrdUser = $hrd->user->fresh();
        $this->assertTrue($hrdUser->hasPermission('employees.view'));
        $this->assertTrue($hrdUser->hasPermission('attendance.view'));
        $this->assertFalse($hrdUser->hasPermission('employees.update'));
        $this->assertSame('department', $hrdUser->dataScope());

        $this->actingAs($admin)->put(route('users.roles.update', $role), [
            'nama_role' => 'Pengelola HR',
            'permissions' => [],
            'data_scope' => 'all',
        ])->assertSessionHasErrors('nama_role');

        $this->actingAs($admin)->delete(route('users.roles.destroy', $role))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('user_roles', ['slug' => 'hrd', 'is_builtin' => true]);
    }

    public function test_super_admin_role_permissions_are_editable_without_losing_role_management_access(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $role = UserRole::query()->where('slug', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->put(route('users.roles.update', $role), [
            'nama_role' => 'Super Admin',
            'permissions' => ['attendance.view'],
            'data_scope' => 'all',
        ])->assertRedirect(route('users.roles.index'))->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->hasPermission('attendance.view'));
        $this->assertFalse($admin->hasPermission('tracking.manage'));
        $this->actingAs($admin)->get(route('users.roles.index'))->assertOk();
    }

    public function test_builtin_employee_manager_permissions_follow_the_role_configuration(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $manager = $this->makeEmployee('karyawan');
        $this->makeEmployee('karyawan', ['id_atasan' => $manager->id_karyawan]);
        $role = UserRole::query()->where('slug', 'karyawan')->firstOrFail();

        $this->assertTrue($manager->user->hasPermission('attendance.approve'));

        $this->actingAs($admin)->put(route('users.roles.update', $role), [
            'nama_role' => 'Karyawan',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($manager->user->fresh()->hasPermission('attendance.approve'));
        $this->assertFalse($this->makeEmployee('karyawan')->user->hasPermission('attendance.approve'));
    }

    public function test_custom_role_can_be_assigned_to_new_user_and_filters_correctly(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $role = UserRole::query()->create([
            'nama_role' => 'Auditor',
            'slug' => 'auditor',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ]);

        $this->actingAs($admin)->post(route('users.store'), [
            'role' => 'auditor',
            'email' => 'auditor@example.com',
            'password' => 'rahasia123',
            'nama_lengkap' => 'Ayu Auditor',
            'nik' => 'AUD-1',
        ])->assertRedirect(route('users.index'))->assertSessionHas('status');

        $user = User::query()->where('email', 'auditor@example.com')->firstOrFail();
        $this->assertSame($role->id_role, $user->id_role);
        $this->assertSame('auditor', $user->assignedRoleSlug());
        $this->assertSame('Auditor', $user->role_label);
        $this->assertFalse($user->hasPermission('employees.view'));

        $this->actingAs($admin)->get(route('users.index', ['role' => 'auditor']))
            ->assertOk()
            ->assertSee('Ayu Auditor')
            ->assertDontSee($admin->email);
    }

    public function test_custom_permissions_gate_routes_and_limit_visible_employee_records(): void
    {
        $role = UserRole::query()->create([
            'nama_role' => 'Koordinator',
            'slug' => 'koordinator',
            'permissions' => ['attendance.view', 'attendance.approve'],
            'data_scope' => 'direct_reports',
        ]);
        $manager = $this->makeEmployee('karyawan');
        $manager->user->update(['id_role' => $role->id_role]);
        $report = $this->makeEmployee('karyawan', ['id_atasan' => $manager->id_karyawan]);
        $other = $this->makeEmployee('karyawan');
        $today = now()->toDateString();
        $reportAttendance = $this->makeAttendance($report, $today, '08:40:00');
        $otherAttendance = $this->makeAttendance($other, $today, '08:41:00');

        $this->actingAs($manager->user)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee($report->nama_lengkap)
            ->assertDontSee($other->nama_lengkap);

        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $reportAttendance))
            ->assertSessionHas('status');
        $this->actingAs($manager->user)
            ->patch(route('attendance.approve', $otherAttendance))
            ->assertForbidden();
        $this->actingAs($manager->user)->get(route('employees.index'))->assertForbidden();

        $this->assertSame('approved', $reportAttendance->fresh()->status_persetujuan);
        $this->assertSame('pending', $otherAttendance->fresh()->status_persetujuan);
    }

    public function test_employee_edit_permission_does_not_expose_or_change_sensitive_fields(): void
    {
        $role = UserRole::query()->create([
            'nama_role' => 'Pengelola Data',
            'slug' => 'pengelola_data',
            'permissions' => ['employees.view', 'employees.update'],
            'data_scope' => 'all',
        ]);
        $actor = $this->makeEmployee('karyawan');
        $actor->user->update(['id_role' => $role->id_role]);
        $target = $this->makeEmployee('karyawan', ['gaji_pokok' => 5000000]);

        $this->actingAs($actor->user)->get(route('employees.edit', $target))
            ->assertOk()
            ->assertDontSee('name="gaji_pokok"')
            ->assertDontSee('name="dokumen_ktp"');

        $this->actingAs($actor->user)->put(route('employees.update', $target), [
            'nik' => $target->nik,
            'nama_lengkap' => $target->nama_lengkap,
            'status_kepegawaian' => 'tetap',
            'gaji_pokok' => 1,
        ])->assertSessionHasErrors('gaji_pokok');

        $this->assertSame(5000000, (int) $target->fresh()->gaji_pokok);
    }

    public function test_role_cannot_be_deleted_while_assigned_and_invalid_permissions_are_rejected(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $role = UserRole::query()->create([
            'nama_role' => 'Pengawas',
            'slug' => 'pengawas',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ]);
        User::factory()->approved()->create(['id_role' => $role->id_role]);

        $this->actingAs($admin)->delete(route('users.roles.destroy', $role))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->actingAs($admin)->post(route('users.roles.store'), [
            'nama_role' => 'Role Tidak Valid',
            'permissions' => ['users.manage'],
            'data_scope' => 'all',
        ])->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseHas('user_roles', ['id_role' => $role->id_role]);
    }
}
