<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Halaman Izin & Cuti: tab, filter, hak lihat, dan ekspor. */
class LeaveIndexTest extends TestCase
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

    private function leave(Employee $employee, string $status = 'pending', array $extra = []): LeaveRequest
    {
        return LeaveRequest::create($extra + [
            'id_karyawan' => $employee->id_karyawan,
            'jenis' => 'sakit',
            'sub_jenis' => 'Sakit',
            'tanggal_mulai' => '2026-06-22',
            'tanggal_selesai' => '2026-06-23',
            'total_hari' => 2,
            'alasan' => 'Demam tinggi',
            'status' => $status,
        ]);
    }

    public function test_tabs_show_only_their_status(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $a = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Pending Orang']);
        $b = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Setuju Orang']);
        $c = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Tolak Orang']);
        $this->leave($a);
        $this->leave($b, 'approved');
        $this->leave($c, 'rejected');

        $this->actingAs($hrd->user)->get(route('leaves.index'))->assertOk()
            ->assertSee('Pending Orang')->assertDontSee('Setuju Orang')->assertDontSee('Tolak Orang');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['tab' => 'disetujui']))->assertSee('Setuju Orang')->assertDontSee('Pending Orang');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['tab' => 'ditolak']))->assertSee('Tolak Orang');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['tab' => '<script>']))->assertOk()->assertSee('Pending Orang');
    }

    public function test_employee_sees_only_own_requests(): void
    {
        $mine = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Saya Sendiri']);
        $other = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Orang Lain']);
        $this->leave($mine);
        $this->leave($other);

        $this->actingAs($mine->user)->get(route('leaves.index'))->assertOk()
            ->assertSee('Saya Sendiri')->assertDontSee('Orang Lain')->assertSee('Ajukan Izin');
    }

    public function test_supervisor_sees_direct_reports_only(): void
    {
        $boss = $this->makeEmployee('supervisor');
        $mine = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan, 'nama_lengkap' => 'Bawahan Saya']);
        $other = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Bukan Bawahan']);
        $this->leave($mine);
        $this->leave($other);

        $this->actingAs($boss->user)->get(route('leaves.index'))->assertSee('Bawahan Saya')->assertDontSee('Bukan Bawahan');
    }

    public function test_filters_by_search_jenis_and_date(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $ani = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Ani Sakit']);
        $budi = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Budi Cuti']);
        $this->leave($ani);
        $this->leave($budi, 'pending', ['jenis' => 'cuti', 'sub_jenis' => 'Cuti Tahunan', 'tanggal_mulai' => '2026-07-06', 'tanggal_selesai' => '2026-07-07']);

        $this->actingAs($hrd->user)->get(route('leaves.index', ['q' => 'Budi']))->assertSee('Budi Cuti')->assertDontSee('Ani Sakit');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['jenis' => 'sakit']))->assertSee('Ani Sakit')->assertDontSee('Budi Cuti');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['date' => '2026-07-06']))->assertSee('Budi Cuti')->assertDontSee('Ani Sakit');
        $this->actingAs($hrd->user)->get(route('leaves.index', ['date' => 'bukan-tanggal', 'jenis' => 'x']))->assertOk()->assertSee('Ani Sakit');
        // Wildcard LIKE dari input pengguna tidak boleh mencocokkan semua baris.
        $this->actingAs($hrd->user)->get(route('leaves.index', ['q' => '%']))->assertDontSee('Ani Sakit');
    }

    public function test_actions_are_offered_only_when_the_viewer_can_decide(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');
        $this->leave($staff);

        $this->actingAs($hrd->user)->get(route('leaves.index'))->assertSee(route('leaves.approve', LeaveRequest::first()), false);
        $this->actingAs($staff->user)->get(route('leaves.index'))->assertDontSee('/setujui', false);
    }

    public function test_excel_and_print_exports_respect_visibility(): void
    {
        $staff = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Saya Sendiri']);
        $other = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Orang Lain']);
        $this->leave($staff);
        $this->leave($other);

        $xlsx = $this->actingAs($staff->user)->get(route('leaves.export.xlsx'));
        $xlsx->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $xlsx->getContent());
        $this->assertStringContainsString('Sakit', $xlsx->getContent());
        $this->assertStringContainsString('Status: Menunggu', $xlsx->getContent());
        $this->assertStringContainsString('<autoFilter ref=', $xlsx->getContent());

        $this->actingAs($staff->user)->get(route('leaves.export.print'))->assertOk()
            ->assertSee('Saya Sendiri')->assertDontSee('Orang Lain')
            ->assertSee('PT. Tinta Inspirasi Indonesia')->assertSee('Status: Menunggu');
    }
}
