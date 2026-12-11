<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Pengajuan izin/cuti/sakit oleh karyawan (SRS use case 007, AC-007). */
class LeaveSubmissionTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-22 10:00:00'); // Senin
        Storage::fake('local');
        config(['payroll.holidays' => []]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'jenis' => 'cuti',
            'sub_jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-06-24',
            'tanggal_selesai' => '2026-06-26',
            'alasan' => 'Acara keluarga di luar kota',
        ];
    }

    public function test_employee_submits_leave_and_direct_supervisor_is_notified(): void
    {
        $boss = $this->makeEmployee('supervisor');
        $staff = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload())
            ->assertRedirect(route('leaves.index'))->assertSessionHas('status');

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame('pending', $leave->status);
        $this->assertSame(3, $leave->total_hari);
        $this->assertSame($staff->id_karyawan, $leave->id_karyawan);

        $n = Notifikasi::where('id_pengguna', $boss->id_pengguna)->firstOrFail();
        $this->assertSame('cuti', $n->tipe);
        $this->assertStringContainsString($staff->nama_lengkap, $n->pesan);
        $this->assertSame(
            route('leaves.index', ['tab' => 'terbaru', 'date' => $leave->tanggal_mulai->toDateString(), 'q' => $staff->nik], false),
            $n->url,
        );
    }

    public function test_without_supervisor_all_hrd_are_notified_but_never_the_submitter(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['jenis' => 'izin', 'sub_jenis' => 'Izin Lainnya']));
        $this->assertSame('izin', Notifikasi::where('id_pengguna', $hrd->id_pengguna)->value('tipe'));

        // HRD mengajukan sendiri: tidak menerima notifikasi untuk pengajuannya sendiri.
        $before = Notifikasi::where('id_pengguna', $hrd->id_pengguna)->count();
        $this->actingAs($hrd->user)->post(route('leaves.store'), $this->payload(['tanggal_mulai' => '2026-07-06', 'tanggal_selesai' => '2026-07-06']));
        $this->assertSame($before, Notifikasi::where('id_pengguna', $hrd->id_pengguna)->count());
    }

    public function test_total_days_counts_working_days_only(): void
    {
        $staff = $this->makeEmployee('karyawan');
        config(['payroll.holidays' => ['2026-06-25']]);

        // Rabu-Senin: Rab, (Kam libur), Jum, Sab, Min, Sen = 3 hari kerja
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['tanggal_selesai' => '2026-06-29']));

        $this->assertSame(3, LeaveRequest::firstOrFail()->total_hari);
    }

    public function test_range_without_working_days_is_rejected(): void
    {
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['tanggal_mulai' => '2026-06-27', 'tanggal_selesai' => '2026-06-28']))
            ->assertSessionHas('error');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_leave_beyond_quota_is_rejected(): void
    {
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 2]);

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload())
            ->assertSessionHas('error');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_pending_leave_reserves_quota(): void
    {
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 4]);

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload()); // 3 hari, tersisa 1
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['tanggal_mulai' => '2026-07-06', 'tanggal_selesai' => '2026-07-07']))
            ->assertSessionHas('error');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_non_quota_leave_types_ignore_quota(): void
    {
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 0]);

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['sub_jenis' => 'Cuti Menikah']))
            ->assertSessionHas('status');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_overlapping_request_is_rejected_but_rejected_ones_do_not_block(): void
    {
        $staff = $this->makeEmployee('karyawan');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload());

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['tanggal_mulai' => '2026-06-26', 'tanggal_selesai' => '2026-06-30']))
            ->assertSessionHas('error');
        $this->assertSame(1, LeaveRequest::count());

        LeaveRequest::query()->update(['status' => 'rejected']);
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload())->assertSessionHas('status');
        $this->assertSame(2, LeaveRequest::count());
    }

    public function test_sick_leave_longer_than_a_day_requires_document(): void
    {
        $staff = $this->makeEmployee('karyawan');
        $sick = $this->payload(['jenis' => 'sakit', 'sub_jenis' => 'Sakit']);

        $this->actingAs($staff->user)->post(route('leaves.store'), $sick)->assertSessionHas('error');
        $this->assertSame(0, LeaveRequest::count());

        $file = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');
        $this->actingAs($staff->user)->post(route('leaves.store'), $sick + ['dokumen' => $file])->assertSessionHas('status');

        $leave = LeaveRequest::firstOrFail();
        Storage::disk('local')->assertExists($leave->dokumen);
    }

    public function test_one_day_sick_leave_needs_no_document(): void
    {
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload([
            'jenis' => 'sakit', 'sub_jenis' => 'Sakit', 'tanggal_mulai' => '2026-06-22', 'tanggal_selesai' => '2026-06-22',
        ]))->assertSessionHas('status');
    }

    public function test_failed_submission_does_not_leave_orphan_upload(): void
    {
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 0]);
        $file = UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload() + ['dokumen' => $file])
            ->assertSessionHas('error');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_validation_rejects_bad_input(): void
    {
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['sub_jenis' => 'Cuti Palsu']))->assertSessionHasErrors('sub_jenis');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['sub_jenis' => null]))->assertSessionHasErrors('sub_jenis');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['jenis' => 'lain']))->assertSessionHasErrors('jenis');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['tanggal_selesai' => '2026-06-23']))->assertSessionHasErrors('tanggal_selesai');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['alasan' => 'ab']))->assertSessionHasErrors('alasan');
        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['dokumen' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')]))->assertSessionHasErrors('dokumen');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_start_date_too_far_in_the_past_is_rejected(): void
    {
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($staff->user)->post(route('leaves.store'), $this->payload(['jenis' => 'izin', 'sub_jenis' => 'Izin Lainnya', 'tanggal_mulai' => '2026-06-01', 'tanggal_selesai' => '2026-06-02']))
            ->assertSessionHas('error');
    }

    public function test_account_without_employee_record_cannot_submit(): void
    {
        $account = User::factory()->approved()->create(['role' => 'super_admin']);

        $this->actingAs($account)->post(route('leaves.store'), $this->payload())->assertForbidden();
        $this->actingAs($account)->get(route('leaves.create'))->assertForbidden();
    }

    public function test_create_form_renders_with_remaining_quota(): void
    {
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 9]);

        $this->actingAs($staff->user)->get(route('leaves.create'))->assertOk()->assertSee('9 hari');
    }
}
