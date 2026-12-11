<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

/** Persetujuan izin/cuti (SRS use case 016/029/042/055, AC-008) dan akses lampiran. */
class LeaveApprovalTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-22 10:00:00');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function leave(Employee $employee, array $extra = []): LeaveRequest
    {
        return LeaveRequest::create($extra + [
            'id_karyawan' => $employee->id_karyawan,
            'jenis' => 'cuti',
            'sub_jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-06-24',
            'tanggal_selesai' => '2026-06-26',
            'total_hari' => 3,
            'alasan' => 'Acara keluarga',
            'status' => 'pending',
        ]);
    }

    public function test_hrd_approves_deducts_quota_and_notifies_employee(): void
    {
        $hrd = $this->makeEmployee('hrd', ['nama_lengkap' => 'Hana HRD']);
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 10]);
        $leave = $this->leave($staff);

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $leave), ['catatan' => 'Selamat berlibur'])
            ->assertSessionHas('status');

        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertSame($hrd->id_pengguna, $leave->approved_by);
        $this->assertNotNull($leave->approved_at);
        $this->assertSame('Selamat berlibur', $leave->catatan_approval);
        $this->assertSame(7, $staff->fresh()->sisa_cuti);

        $n = Notifikasi::where('id_pengguna', $staff->id_pengguna)->firstOrFail();
        $this->assertSame('cuti', $n->tipe);
        $this->assertStringContainsString('disetujui', $n->pesan);
        $this->assertStringContainsString('Hana HRD', $n->pesan);
        $this->assertStringContainsString('Selamat berlibur', $n->pesan);
        $this->assertSame(
            route('leaves.index', ['tab' => 'disetujui', 'date' => $leave->tanggal_mulai->toDateString(), 'q' => $staff->nik], false),
            $n->url,
        );
    }

    public function test_approving_non_quota_leave_does_not_touch_quota(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 10]);
        $sick = $this->leave($staff, ['jenis' => 'sakit', 'sub_jenis' => 'Sakit']);
        $marriage = $this->leave($staff, ['sub_jenis' => 'Cuti Menikah', 'tanggal_mulai' => '2026-07-06', 'tanggal_selesai' => '2026-07-08']);

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $sick));
        $this->actingAs($hrd->user)->patch(route('leaves.approve', $marriage));

        $this->assertSame(10, $staff->fresh()->sisa_cuti);
        $this->assertSame('approved', $marriage->fresh()->status);
    }

    public function test_approval_fails_atomically_when_quota_no_longer_sufficient(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 2]);
        $leave = $this->leave($staff); // 3 hari, kuota habis dipakai pengajuan lain sejak diajukan

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $leave))->assertSessionHas('error');

        $this->assertSame('pending', $leave->fresh()->status);
        $this->assertSame(2, $staff->fresh()->sisa_cuti);
        $this->assertSame(0, Notifikasi::where('id_pengguna', $staff->id_pengguna)->count());
    }

    public function test_rejection_requires_a_reason_and_notifies_with_it(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 10]);
        $leave = $this->leave($staff);

        $this->actingAs($hrd->user)->patch(route('leaves.reject', $leave), ['catatan' => ''])->assertSessionHasErrors('catatan');
        $this->assertSame('pending', $leave->fresh()->status);

        $this->actingAs($hrd->user)->patch(route('leaves.reject', $leave), ['catatan' => 'Sedang masa audit'])->assertSessionHas('status');

        $leave->refresh();
        $this->assertSame('rejected', $leave->status);
        $this->assertSame('Sedang masa audit', $leave->catatan_approval);
        $this->assertSame(10, $staff->fresh()->sisa_cuti);
        $notification = Notifikasi::where('id_pengguna', $staff->id_pengguna)->firstOrFail();
        $this->assertStringContainsString('Sedang masa audit', $notification->pesan);
        $this->assertSame(
            route('leaves.index', ['tab' => 'ditolak', 'date' => $leave->tanggal_mulai->toDateString(), 'q' => $staff->nik], false),
            $notification->url,
        );
    }

    public function test_supervisor_decides_only_for_direct_reports(): void
    {
        $boss = $this->makeEmployee('supervisor');
        $mine = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);
        $notMine = $this->makeEmployee('karyawan');
        $a = $this->leave($mine);
        $b = $this->leave($notMine);

        $this->actingAs($boss->user)->patch(route('leaves.approve', $a))->assertSessionHas('status');
        $this->actingAs($boss->user)->patch(route('leaves.approve', $b))->assertForbidden();
        $this->actingAs($boss->user)->patch(route('leaves.reject', $b), ['catatan' => 'tidak'])->assertForbidden();

        $this->assertSame('pending', $b->fresh()->status);
    }

    public function test_approver_cannot_approve_own_request(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $own = $this->leave($hrd);

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $own))->assertForbidden();
        $this->assertSame('pending', $own->fresh()->status);
    }

    public function test_regular_employee_cannot_decide(): void
    {
        $staff = $this->makeEmployee('karyawan');
        $other = $this->makeEmployee('karyawan');
        $leave = $this->leave($other);

        $this->actingAs($staff->user)->patch(route('leaves.approve', $leave))->assertForbidden();
        $this->actingAs($staff->user)->patch(route('leaves.reject', $leave), ['catatan' => 'tidak boleh'])->assertForbidden();
        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_already_processed_request_cannot_be_decided_again(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 10]);
        $leave = $this->leave($staff);

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $leave));
        $this->actingAs($hrd->user)->patch(route('leaves.approve', $leave))->assertSessionHas('error');
        $this->actingAs($hrd->user)->patch(route('leaves.reject', $leave), ['catatan' => 'ubah pikiran'])->assertSessionHas('error');

        $this->assertSame('approved', $leave->fresh()->status);
        $this->assertSame(7, $staff->fresh()->sisa_cuti); // dipotong sekali saja
    }

    public function test_document_is_visible_only_to_those_who_may_see_the_employee(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $boss = $this->makeEmployee('supervisor');
        $staff = $this->makeEmployee('karyawan', ['id_atasan' => $boss->id_karyawan]);
        $stranger = $this->makeEmployee('karyawan');
        $otherBoss = $this->makeEmployee('supervisor');

        Storage::disk('local')->put('izin-cuti/2026/06/surat.pdf', '%PDF-1.4 test');
        $leave = $this->leave($staff, ['dokumen' => 'izin-cuti/2026/06/surat.pdf']);

        foreach ([$staff, $hrd, $boss] as $allowed) {
            $this->actingAs($allowed->user)->get(route('leaves.document', $leave))->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        foreach ([$stranger, $otherBoss] as $denied) {
            $this->actingAs($denied->user)->get(route('leaves.document', $leave))->assertForbidden();
        }

        $this->actingAs($hrd->user)->get(route('leaves.document', $this->leave($staff, ['tanggal_mulai' => '2026-08-03', 'tanggal_selesai' => '2026-08-03'])))->assertNotFound();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('leaves.index'))->assertRedirect(route('login'));
    }
}
