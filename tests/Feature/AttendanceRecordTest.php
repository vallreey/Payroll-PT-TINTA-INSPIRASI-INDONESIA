<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LocationAssignment;
use App\Models\Notifikasi;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AttendanceService;
use App\Support\WorkCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Pencatatan absensi dari ponsel: check-in / check-out (SRS use case 006, AC-005). */
class AttendanceRecordTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['attendance.work_start' => '09:00', 'attendance.work_end' => '16:00']);
        Carbon::setTestNow('2026-06-22 08:50:00'); // Senin
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function checkIn($user, array $data = [])
    {
        return $this->actingAs($user)->post(route('attendance.check-in'), $data + [
            'foto' => $this->photo(), 'latitude' => '-7.4243', 'longitude' => '109.2302',
        ]);
    }

    public function test_check_in_on_time_stores_time_photo_and_coordinates(): void
    {
        $employee = $this->makeEmployee();

        $this->checkIn($employee->user)->assertRedirect(route('attendance.record'));

        $row = Attendance::firstOrFail();
        $this->assertSame($employee->id_karyawan, $row->id_karyawan);
        $this->assertSame('2026-06-22', $row->tanggal);
        $this->assertSame('08:50:00', $row->jam_masuk);
        $this->assertSame('hadir', $row->status);
        $this->assertSame('approved', $row->status_persetujuan);
        $this->assertNotNull($row->approved_at);
        $this->assertNull($row->approved_by);
        $this->assertEquals(-7.4243, (float) $row->lat_masuk);
        $this->assertEquals(109.2302, (float) $row->long_masuk);
        Storage::disk('local')->assertExists($row->foto_masuk);
    }

    public function test_check_in_exactly_at_start_is_on_time_and_one_second_later_is_late(): void
    {
        Carbon::setTestNow('2026-06-22 09:00:00');
        $a = $this->makeEmployee();
        $this->checkIn($a->user);
        $this->assertSame('hadir', Attendance::where('id_karyawan', $a->id_karyawan)->value('status'));
        $this->assertSame('approved', Attendance::where('id_karyawan', $a->id_karyawan)->value('status_persetujuan'));

        Carbon::setTestNow('2026-06-22 09:00:01');
        $b = $this->makeEmployee();
        $this->checkIn($b->user);
        $this->assertSame('terlambat', Attendance::where('id_karyawan', $b->id_karyawan)->value('status'));
        $this->assertSame('pending', Attendance::where('id_karyawan', $b->id_karyawan)->value('status_persetujuan'));
    }

    public function test_late_tolerance_is_inclusive_and_on_time_attendance_is_auto_approved(): void
    {
        PengaturanAplikasi::setValue('work_schedule', [
            'work_start' => '09:00',
            'work_end' => '16:00',
            'work_days' => [1, 2, 3, 4, 5],
            'early_minutes' => 30,
            'late_tolerance_minutes' => 10,
        ]);
        $boss = $this->makeEmployee('supervisor');
        $onTime = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);

        Carbon::setTestNow('2026-06-22 09:10:00');
        $this->checkIn($onTime->user);
        $onTimeAttendance = Attendance::where('id_karyawan', $onTime->id_karyawan)->firstOrFail();
        $this->assertSame('hadir', $onTimeAttendance->status);
        $this->assertSame('approved', $onTimeAttendance->status_persetujuan);
        $this->assertNotNull($onTimeAttendance->approved_at);
        $this->assertSame(0, Notifikasi::where('id_pengguna', $boss->id_pengguna)->count());

        $late = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);
        Carbon::setTestNow('2026-06-22 09:10:01');
        $this->checkIn($late->user);
        $lateAttendance = Attendance::where('id_karyawan', $late->id_karyawan)->firstOrFail();
        $this->assertSame('terlambat', $lateAttendance->status);
        $this->assertSame('pending', $lateAttendance->status_persetujuan);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $boss->id_pengguna)->count());
    }

    public function test_admin_can_disable_auto_approval_for_on_time_attendance(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $boss = $this->makeEmployee('supervisor');

        $this->actingAs($admin->user)
            ->get(route('settings.work'))
            ->assertOk()
            ->assertSee('Setujui otomatis absensi tepat waktu');

        $this->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Setujui otomatis absensi tepat waktu');

        $this->actingAs($admin->user)
            ->put(route('settings.work.update'), [
                'work_start' => '09:00',
                'work_end' => '16:00',
                'work_days' => [1, 2, 3, 4, 5],
                'early_minutes' => 30,
                'late_tolerance_minutes' => 0,
                'auto_approve_on_time' => '0',
            ])
            ->assertSessionHas('success');

        $this->assertFalse(WorkCalendar::settings()['auto_approve_on_time']);

        $employee = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);
        Carbon::setTestNow('2026-06-22 09:00:00');
        $this->checkIn($employee->user)->assertRedirect(route('attendance.record'));

        $attendance = Attendance::where('id_karyawan', $employee->id_karyawan)->firstOrFail();
        $this->assertSame('hadir', $attendance->status);
        $this->assertSame('pending', $attendance->status_persetujuan);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $boss->id_pengguna)->count());
    }

    public function test_check_in_uses_the_schedule_for_its_weekday(): void
    {
        PengaturanAplikasi::setValue('work_schedule', [
            'work_start' => '09:00',
            'work_end' => '16:00',
            'daily_schedules' => [
                1 => ['work_start' => '08:00', 'work_end' => '15:00'],
                2 => ['work_start' => '09:00', 'work_end' => '16:00'],
            ],
            'work_days' => [1, 2, 3, 4, 5],
            'early_minutes' => 30,
            'late_tolerance_minutes' => 0,
        ]);

        $monday = $this->makeEmployee();
        Carbon::setTestNow('2026-06-22 08:00:00');
        $this->checkIn($monday->user);
        $this->assertSame('hadir', Attendance::where('id_karyawan', $monday->id_karyawan)->value('status'));

        $tuesday = $this->makeEmployee();
        Carbon::setTestNow('2026-06-23 09:01:00');
        $this->checkIn($tuesday->user);
        $this->assertSame('terlambat', Attendance::where('id_karyawan', $tuesday->id_karyawan)->value('status'));
    }

    public function test_time_comes_from_the_server_not_from_the_request(): void
    {
        $employee = $this->makeEmployee();

        $this->checkIn($employee->user, ['jam_masuk' => '06:00:00', 'status' => 'hadir', 'tanggal' => '2020-01-01', 'id_karyawan' => 999]);

        $row = Attendance::firstOrFail();
        $this->assertSame('08:50:00', $row->jam_masuk);
        $this->assertSame('2026-06-22', $row->tanggal);
        $this->assertSame($employee->id_karyawan, $row->id_karyawan);
    }

    public function test_cannot_check_in_twice_on_the_same_day(): void
    {
        $employee = $this->makeEmployee();

        $this->checkIn($employee->user)->assertSessionHasNoErrors();
        $this->checkIn($employee->user)->assertSessionHasErrors('absensi');

        $this->assertSame(1, Attendance::count());
        $this->assertCount(1, Storage::disk('local')->allFiles(), 'foto kedua tidak boleh tersimpan');
    }

    public function test_check_out_updates_the_same_row(): void
    {
        $employee = $this->makeEmployee();
        $this->checkIn($employee->user);

        Carbon::setTestNow('2026-06-22 16:10:00');
        $this->actingAs($employee->user)->post(route('attendance.check-out'), [
            'foto' => $this->photo('keluar.jpg'), 'latitude' => '-7.5', 'longitude' => '109.3',
        ])->assertRedirect(route('attendance.record'))->assertSessionHasNoErrors();

        $row = Attendance::firstOrFail();
        $this->assertSame(1, Attendance::count());
        $this->assertSame('08:50:00', $row->jam_masuk);
        $this->assertSame('16:10:00', $row->jam_keluar);
        $this->assertEquals(-7.5, (float) $row->lat_keluar);
        Storage::disk('local')->assertExists($row->foto_keluar);
        $this->assertNotSame($row->foto_masuk, $row->foto_keluar);
    }

    public function test_check_out_without_check_in_or_twice_is_rejected(): void
    {
        $employee = $this->makeEmployee();
        $payload = ['foto' => $this->photo(), 'latitude' => '-7.4', 'longitude' => '109.2'];

        $this->actingAs($employee->user)->post(route('attendance.check-out'), $payload)->assertSessionHasErrors('absensi');
        $this->assertSame(0, Attendance::count());

        $this->checkIn($employee->user);
        Carbon::setTestNow('2026-06-22 16:00:00');
        $this->actingAs($employee->user)->post(route('attendance.check-out'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($employee->user)->post(route('attendance.check-out'), ['foto' => $this->photo()] + $payload)->assertSessionHasErrors('absensi');
    }

    public function test_photo_and_gps_are_required_and_validated(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($employee->user)->post(route('attendance.check-in'), ['latitude' => '-7.4', 'longitude' => '109.2'])
            ->assertSessionHasErrors('foto');
        $this->actingAs($employee->user)->post(route('attendance.check-in'), ['foto' => $this->photo()])
            ->assertSessionHasErrors(['latitude', 'longitude']);
        $this->actingAs($employee->user)->post(route('attendance.check-in'), ['foto' => $this->photo(), 'latitude' => '0', 'longitude' => '0'])
            ->assertSessionHasErrors('latitude');
        $this->actingAs($employee->user)->post(route('attendance.check-in'), ['foto' => $this->photo(), 'latitude' => '123', 'longitude' => '109'])
            ->assertSessionHasErrors('latitude');
        $this->actingAs($employee->user)->post(route('attendance.check-in'), ['foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'latitude' => '-7.4', 'longitude' => '109.2'])
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, Attendance::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_approvers_are_notified_boss_first_then_hrd_then_super_admin(): void
    {
        Carbon::setTestNow('2026-06-22 09:00:01');

        // 1) punya atasan -> hanya atasan
        $boss = $this->makeEmployee('supervisor');
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan, 'nama_lengkap' => 'Budi Santoso']);
        $this->checkIn($staff->user);

        $this->assertSame(1, Notifikasi::where('id_pengguna', $boss->id_pengguna)->where('tipe', 'absensi')->count());
        $this->assertSame(0, Notifikasi::where('id_pengguna', $hrd->id_pengguna)->count());
        $this->assertStringContainsString('Budi Santoso', Notifikasi::where('id_pengguna', $boss->id_pengguna)->value('pesan'));
        $attendance = Attendance::where('id_karyawan', $staff->id_karyawan)->firstOrFail();
        $this->assertSame(
            route('attendance.index', ['date' => $attendance->tanggal, 'q' => $staff->nik, 'status' => 'pending'], false),
            Notifikasi::where('id_pengguna', $boss->id_pengguna)->value('url'),
        );

        // 2) tanpa atasan -> HRD
        $loner = $this->makeEmployee();
        $this->checkIn($loner->user);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $hrd->id_pengguna)->count());

        // 3) tanpa atasan dan tanpa HRD -> Super Admin
        $hrd->user->update(['status' => 'nonaktif']);
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $another = $this->makeEmployee();
        $this->checkIn($another->user);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $admin->id_pengguna)->count());
    }

    public function test_account_without_employee_record_cannot_record(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get(route('attendance.record'))->assertOk()->assertSee('belum terhubung dengan data karyawan');
        $this->checkIn($admin)->assertSessionHasErrors('absensi');
        $this->assertSame(0, Attendance::count());
    }

    public function test_inactive_employee_cannot_record(): void
    {
        $employee = $this->makeEmployee('karyawan', ['status' => 'nonaktif']);

        $this->checkIn($employee->user)->assertSessionHasErrors('absensi');
        $this->assertSame(0, Attendance::count());
    }

    public function test_rejected_attendance_blocks_recording_the_same_day(): void
    {
        $employee = $this->makeEmployee();
        $this->makeAttendance($employee, '2026-06-22', '08:40:00', ['status_persetujuan' => 'rejected']);

        $this->checkIn($employee->user)->assertSessionHasErrors('absensi');
        $this->assertSame(1, Attendance::count());
    }

    public function test_super_admin_can_configure_special_attendance_roles_in_settings(): void
    {
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);
        $supplierDepartment = Department::query()->create(['nama_departemen' => 'Supplier']);
        $supplierRole = UserRole::query()->create([
            'nama_role' => 'Supplier',
            'slug' => 'supplier',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ]);

        $this->actingAs($admin)
            ->get(route('settings.attendance-special'))
            ->assertOk()
            ->assertSee('Absensi Khusus')
            ->assertSee('Supplier');

        $this->actingAs($admin)
            ->put(route('settings.attendance-special.update'), [
                'role_ids' => [$supplierRole->id_role],
                'department_ids' => [$supplierDepartment->id_departemen],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue((bool) $supplierRole->fresh()->attendance_special);

        $employee = $this->makeEmployee('karyawan', [], ['id_role' => $supplierRole->id_role]);
        $this->assertTrue($employee->user->fresh()->hasSpecialAttendance());

        $departmentEmployee = $this->makeEmployee('karyawan', ['id_departemen' => $supplierDepartment->id_departemen]);
        $this->assertTrue($departmentEmployee->user->fresh()->hasSpecialAttendance());
    }

    public function test_configured_office_location_blocks_users_outside_radius(): void
    {
        $department = Department::query()->create(['nama_departemen' => 'Gudang']);
        $role = UserRole::query()->create([
            'nama_role' => 'Admin Gudang',
            'slug' => 'admin_gudang',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
        ]);
        $employee = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen, 'status' => 'aktif'], ['id_role' => $role->id_role]);

        PengaturanAplikasi::setValue('office_attendance_location', [
            'latitude' => -7.4243,
            'longitude' => 109.2302,
            'radius_meters' => 100,
            'role_ids' => [$role->id_role],
            'department_ids' => [$department->id_departemen],
        ]);

        $this->checkIn($employee->user, [
            'latitude' => '-7.4243',
            'longitude' => '109.2302',
        ])->assertSessionHasNoErrors();

        $employee2 = $this->makeEmployee('karyawan', ['id_departemen' => $department->id_departemen, 'status' => 'aktif'], ['id_role' => $role->id_role]);
        $this->checkIn($employee2->user, [
            'latitude' => '-7.5000',
            'longitude' => '109.3000',
        ])->assertSessionHasErrors('absensi');
    }

    public function test_special_attendance_role_can_record_multiple_locations_in_one_day(): void
    {
        $role = UserRole::query()->create([
            'nama_role' => 'Supplier',
            'slug' => 'supplier',
            'permissions' => ['attendance.view'],
            'data_scope' => 'own',
            'attendance_special' => true,
        ]);
        $employee = $this->makeEmployee('karyawan', ['status' => 'aktif'], ['id_role' => $role->id_role]);
        $this->assertTrue($employee->user->fresh()->hasSpecialAttendance());

        $pointA = LocationAssignment::create([
            'id_karyawan' => $employee->id_karyawan,
            'nama_lokasi' => 'Titik A',
            'latitude' => -7.4243,
            'longitude' => 109.2302,
            'id_pemberi_tugas' => $employee->user->id_pengguna,
        ]);
        $pointB = LocationAssignment::create([
            'id_karyawan' => $employee->id_karyawan,
            'nama_lokasi' => 'Titik B',
            'latitude' => -7.4250,
            'longitude' => 109.2310,
            'id_pemberi_tugas' => $employee->user->id_pengguna,
        ]);

        $this->actingAs($employee->user)->get(route('attendance.record'))
            ->assertOk()
            ->assertSee('Lokasi tujuan')
            ->assertSee('Titik A')
            ->assertSee('Titik B');

        app(AttendanceService::class)->checkInSpecial(
            $employee,
            $this->photo(),
            -7.4243,
            109.2302,
            $pointA->id_tujuan,
        );
        $this->assertSame(1, Attendance::where('id_karyawan', $employee->id_karyawan)->count());

        Carbon::setTestNow('2026-06-22 10:30:00');
        app(AttendanceService::class)->checkInSpecial(
            $employee,
            $this->photo('titik-b.jpg'),
            -7.4250,
            109.2310,
            $pointB->id_tujuan,
        );

        $this->assertSame(2, Attendance::where('id_karyawan', $employee->id_karyawan)->count());
        $this->assertDatabaseHas('tbl_absensi', [
            'id_karyawan' => $employee->id_karyawan,
            'id_tujuan' => $pointA->id_tujuan,
            'nama_lokasi' => 'Titik A',
        ]);
        $this->assertDatabaseHas('tbl_absensi', [
            'id_karyawan' => $employee->id_karyawan,
            'id_tujuan' => $pointB->id_tujuan,
            'nama_lokasi' => 'Titik B',
        ]);
    }

    public function test_record_page_shows_the_right_step_and_guests_are_redirected(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($employee->user)->get(route('attendance.record'))
            ->assertOk()
            ->assertSee('Check-in sekarang')
            ->assertSee('Buka kamera')
            ->assertSee('getUserMedia')
            ->assertSee('attendance-location-map')
            ->assertDontSee('capture="user"', false);

        $this->checkIn($employee->user);
        $this->actingAs($employee->user)->get(route('attendance.record'))->assertOk()->assertSee('Check-out sekarang');

        Carbon::setTestNow('2026-06-22 16:05:00');
        $this->actingAs($employee->user)->post(route('attendance.check-out'), ['foto' => $this->photo(), 'latitude' => '-7.4', 'longitude' => '109.2']);
        $this->actingAs($employee->user)->get(route('attendance.record'))->assertOk()->assertSee('sudah lengkap');

        auth()->logout();
        $this->get(route('attendance.record'))->assertRedirect(route('login'));
        $this->post(route('attendance.check-in'))->assertRedirect(route('login'));
    }
}
