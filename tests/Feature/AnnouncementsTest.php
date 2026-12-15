<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class AnnouncementsTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_hrd_can_publish_to_multiple_departments_and_only_those_departments_receive_it(): void
    {
        $department = $this->departmentNamed('Operasional');
        $secondDepartment = $this->departmentNamed('Driver');
        $otherDepartment = $this->departmentNamed('Keuangan');
        $recipient = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen]);
        $secondRecipient = $this->makeEmployee('karyawan', ['id_departemen' => $secondDepartment->id_departemen]);
        $otherEmployee = $this->makeEmployee('karyawan', ['id_departemen' => $otherDepartment->id_departemen]);
        $hrd = $this->makeEmployee('hrd')->user;

        $this->actingAs($hrd)
            ->post(route('announcements.store'), [
                'judul' => 'Jadwal libur',
                'isi' => 'Divisi operasional libur hari Jumat.',
                'target' => 'department',
                'department_ids' => [$department->id_departemen, $secondDepartment->id_departemen],
            ])
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHas('success');

        $announcement = Announcement::sole();
        $this->assertSame((int) $department->id_departemen, (int) $announcement->id_departemen);
        $this->assertEqualsCanonicalizing(
            [$department->id_departemen, $secondDepartment->id_departemen],
            $announcement->departments()->pluck('tbl_departemen.id_departemen')->all(),
        );
        $this->assertDatabaseHas('tbl_notifikasi', [
            'id_pengguna' => $recipient->id_pengguna,
            'tipe' => 'pengumuman',
            'url' => route('announcements.show', $announcement, false),
        ]);
        $this->assertDatabaseHas('tbl_notifikasi', [
            'id_pengguna' => $secondRecipient->id_pengguna,
            'tipe' => 'pengumuman',
            'url' => route('announcements.show', $announcement, false),
        ]);
        $this->assertDatabaseMissing('tbl_notifikasi', [
            'id_pengguna' => $otherEmployee->id_pengguna,
            'tipe' => 'pengumuman',
        ]);

        $this->actingAs($hrd)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Buat pengumuman')
            ->assertSee('Jadwal libur')
            ->assertSee('Operasional')
            ->assertSee('Driver');

        $ceo = $this->makeEmployee('direktur')->user;
        $this->actingAs($ceo)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Buat pengumuman');

        $superAdmin = $this->makeEmployee('super_admin')->user;
        $this->actingAs($superAdmin)
            ->get(route('users.roles.edit', UserRole::query()->where('slug', 'hrd')->firstOrFail()))
            ->assertOk()
            ->assertSee('Membuat pengumuman');

        $this->actingAs($recipient->user)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Jadwal libur');

        $this->actingAs($secondRecipient->user)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Jadwal libur');

        $this->actingAs($otherEmployee->user)
            ->get(route('announcements.show', $announcement))
            ->assertNotFound();
    }

    public function test_company_wide_announcement_is_visible_to_employees_on_the_dashboard(): void
    {
        $employee = $this->makeEmployee();
        $hrd = $this->makeEmployee('hrd')->user;

        $this->actingAs($hrd)
            ->post(route('announcements.store'), [
                'judul' => 'Informasi perusahaan',
                'isi' => 'Rapat dimulai pukul 09.00.',
                'target' => 'all',
            ])
            ->assertRedirect(route('announcements.index'));

        $this->actingAs($employee->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Informasi perusahaan')
            ->assertSee('Rapat dimulai pukul 09.00.');

        $this->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Informasi perusahaan');

        $this->assertDatabaseHas('tbl_notifikasi', [
            'id_pengguna' => $employee->id_pengguna,
            'tipe' => 'pengumuman',
        ]);
    }

    public function test_employee_cannot_publish_an_announcement(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($employee->user)
            ->post(route('announcements.store'), [
                'judul' => 'Tidak boleh',
                'isi' => 'Isi.',
                'target' => 'all',
            ])
            ->assertForbidden();
    }

    public function test_department_announcement_requires_at_least_one_selected_department(): void
    {
        $hrd = $this->makeEmployee('hrd')->user;

        $this->actingAs($hrd)
            ->from(route('announcements.index'))
            ->post(route('announcements.store'), [
                'judul' => 'Jadwal libur',
                'isi' => 'Informasi.',
                'target' => 'department',
            ])
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHasErrors('department_ids');

        $this->assertDatabaseCount('tbl_pengumuman', 0);
    }
}
