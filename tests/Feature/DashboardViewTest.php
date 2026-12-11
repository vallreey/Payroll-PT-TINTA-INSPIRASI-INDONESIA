<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_management_layout_for_authenticated_users(): void
    {
        $user = User::factory()->approved()->create(['role' => 'karyawan']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Attendance');
        $response->assertSee('Notification');
        $response->assertSee('Schedule');
        $response->assertSee(route('settings.index'));
        $response->assertSee('Pengaturan');
    }

    public function test_settings_page_shows_icons_for_every_setting_card(): void
    {
        $user = User::factory()->approved()->create(['role' => 'super_admin']);

        $response = $this->actingAs($user)->get(route('settings.index'));

        $response->assertOk();
        $this->assertSame(
            0,
            preg_match('/<svg\b[^>]*class="[^"]*\bsize-6\b[^"]*"[^>]*>\s*<\/svg>/', $response->getContent()),
        );
    }

    public function test_attendance_page_renders_real_attendance_data(): void
    {
        $hrd = User::factory()->approved()->create(['role' => 'hrd']);
        $employee = Employee::create([
            'id_pengguna' => User::factory()->approved()->create()->id_pengguna,
            'nik' => '3302000000000099',
            'nama_lengkap' => 'Ageng Saputro',
        ]);
        Attendance::create([
            'id_karyawan' => $employee->id_karyawan,
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '08:55:00',
            'foto_masuk' => 'absensi/test/masuk.jpg',
            'lat_masuk' => -7.4243,
            'long_masuk' => 109.2302,
        ]);

        $response = $this->actingAs($hrd)->get('/attendance');

        $response->assertOk();
        $response->assertSee('Absensi');
        $response->assertSee('Persetujuan Absensi');
        $response->assertSee('Ageng Saputro');
    }
}
