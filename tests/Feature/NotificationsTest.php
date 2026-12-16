<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_notification_dropdown_loads_only_the_users_notifications_in_pages(): void
    {
        $owner = $this->makeEmployee('karyawan')->user;
        $other = $this->makeEmployee('karyawan')->user;
        $notifications = collect();

        for ($index = 1; $index <= 7; $index++) {
            $notifications->push(Notifikasi::create([
                'id_pengguna' => $owner->id_pengguna,
                'judul' => "Notifikasi {$index}",
                'pesan' => "Detail {$index}",
                'tipe' => 'absensi',
            ]));
        }

        Notifikasi::create([
            'id_pengguna' => $other->id_pengguna,
            'judul' => 'Milik pengguna lain',
            'pesan' => 'Rahasia',
            'tipe' => 'absensi',
        ]);

        $firstPage = $this->actingAs($owner)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(5, 'items')
            ->assertJsonPath('hasMore', true)
            ->assertJsonPath('items.0.title', 'Notifikasi 7')
            ->assertJsonMissing(['title' => 'Milik pengguna lain']);

        $cursor = $firstPage->json('items.4.id');
        $this->getJson(route('notifications.index', ['before' => $cursor]))
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('hasMore', false)
            ->assertJsonPath('items.0.id', $notifications[1]->id_notifikasi)
            ->assertJsonPath('items.1.id', $notifications[0]->id_notifikasi);
    }

    public function test_opening_notification_marks_it_read_and_redirects_to_its_target(): void
    {
        $owner = $this->makeEmployee('karyawan')->user;
        $other = $this->makeEmployee('karyawan')->user;
        $targetUrl = route('leaves.index', [
            'tab' => 'terbaru',
            'date' => '2026-06-22',
            'q' => $owner->employee->nik,
        ], false);
        $notification = Notifikasi::create([
            'id_pengguna' => $owner->id_pengguna,
            'judul' => 'Pengajuan izin diproses',
            'pesan' => 'Pengajuan Anda disetujui.',
            'tipe' => 'izin',
            'url' => $targetUrl,
        ]);

        $this->actingAs($owner)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);

        $this->assertTrue($notification->fresh()->is_read);

        $this->actingAs($other)
            ->get(route('notifications.open', $notification))
            ->assertNotFound();
    }

    public function test_external_notification_url_uses_a_safe_type_fallback(): void
    {
        $owner = $this->makeEmployee('karyawan')->user;
        $notification = Notifikasi::create([
            'id_pengguna' => $owner->id_pengguna,
            'judul' => 'Notifikasi',
            'pesan' => 'Detail.',
            'tipe' => 'absensi',
            'url' => 'https://example.invalid/',
        ]);

        $this->actingAs($owner)
            ->get(route('notifications.open', $notification))
            ->assertRedirect(route('attendance.index'));
    }

    public function test_legacy_attendance_notification_opens_and_updates_the_matching_attendance(): void
    {
        $approver = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Budi Santoso']);
        $attendance = $this->makeAttendance($employee, '2026-11-29', '14:34:00');
        $notification = Notifikasi::create([
            'id_pengguna' => $approver->id_pengguna,
            'judul' => 'Absensi menunggu persetujuan',
            'pesan' => 'Budi Santoso check-in pukul 14:34 (terlambat).',
            'tipe' => 'absensi',
            'url' => route('attendance.index', ['status' => 'pending'], false),
        ]);
        $targetUrl = route('attendance.index', [
            'date' => $attendance->tanggal,
            'q' => $employee->nik,
            'status' => 'pending',
        ], false);

        $this->actingAs($approver->user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);

        $this->assertSame($targetUrl, $notification->fresh()->url);
    }

    public function test_legacy_attendance_result_notification_opens_the_matching_decision(): void
    {
        $approver = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');
        $attendance = $this->makeAttendance($employee, '2026-11-29', '14:34:00', [
            'status_persetujuan' => 'approved',
            'approved_by' => $approver->id_pengguna,
            'approved_at' => now(),
        ]);
        $date = CarbonImmutable::parse($attendance->tanggal)->locale('id')->translatedFormat('j F Y');
        $notification = Notifikasi::create([
            'id_pengguna' => $employee->id_pengguna,
            'judul' => 'Absensi disetujui',
            'pesan' => "Absensi Anda tanggal {$date} telah disetujui oleh {$approver->user->nama_tampil}.",
            'tipe' => 'absensi',
            'url' => route('attendance.index', [], false),
        ]);
        $targetUrl = route('attendance.index', [
            'date' => $attendance->tanggal,
            'q' => $employee->nik,
            'status' => 'approved',
        ], false);

        $this->actingAs($employee->user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);
    }

    public function test_unmatched_old_attendance_notification_falls_back_to_its_creation_date(): void
    {
        $owner = $this->makeEmployee('karyawan')->user;
        $notification = Notifikasi::create([
            'id_pengguna' => $owner->id_pengguna,
            'judul' => 'Info absensi lama',
            'pesan' => 'Riwayat absensi sebelumnya.',
            'tipe' => 'absensi',
            'url' => route('attendance.index', ['status' => 'pending'], false),
        ]);
        $notification->forceFill(['created_at' => '2026-06-21 08:00:00'])->save();
        $targetUrl = route('attendance.index', [
            'status' => 'pending',
            'date' => '2026-06-21',
        ], false);

        $this->actingAs($owner)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);

        $this->assertSame($targetUrl, $notification->fresh()->url);
    }

    public function test_legacy_leave_notification_opens_and_updates_the_matching_request(): void
    {
        $approver = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Adhi Firmansyah']);
        $leave = LeaveRequest::create([
            'id_karyawan' => $employee->id_karyawan,
            'jenis' => 'izin',
            'sub_jenis' => 'Izin Keperluan Pribadi',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'total_hari' => 1,
            'alasan' => 'Keperluan keluarga',
            'status' => 'pending',
        ]);
        $range = $leave->tanggal_mulai->locale('id')->translatedFormat('j M Y')
            .' - '.$leave->tanggal_selesai->locale('id')->translatedFormat('j M Y');
        $notification = Notifikasi::create([
            'id_pengguna' => $approver->id_pengguna,
            'judul' => 'Pengajuan izin keperluan pribadi baru',
            'pesan' => "Adhi Firmansyah mengajukan Izin Keperluan Pribadi ({$range}). Menunggu persetujuan Anda.",
            'tipe' => 'izin',
            'url' => route('leaves.index', [], false),
        ]);
        $targetUrl = route('leaves.index', [
            'tab' => 'terbaru',
            'date' => $leave->tanggal_mulai->toDateString(),
            'q' => $employee->nik,
        ], false);

        $this->actingAs($approver->user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);

        $this->assertSame($targetUrl, $notification->fresh()->url);
    }

    public function test_legacy_leave_result_notification_opens_the_matching_decision(): void
    {
        $approver = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');
        $leave = LeaveRequest::create([
            'id_karyawan' => $employee->id_karyawan,
            'jenis' => 'cuti',
            'sub_jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-11-29',
            'tanggal_selesai' => '2026-11-30',
            'total_hari' => 2,
            'alasan' => 'Keperluan keluarga',
            'status' => 'approved',
            'approved_by' => $approver->id_pengguna,
            'approved_at' => now(),
        ]);
        $range = $leave->tanggal_mulai->locale('id')->translatedFormat('j M Y')
            .' - '.$leave->tanggal_selesai->locale('id')->translatedFormat('j M Y');
        $notification = Notifikasi::create([
            'id_pengguna' => $employee->id_pengguna,
            'judul' => 'Cuti Tahunan disetujui',
            'pesan' => "Pengajuan Cuti Tahunan Anda ({$range}) telah disetujui oleh {$approver->user->nama_tampil}.",
            'tipe' => 'cuti',
            'url' => route('leaves.index', [], false),
        ]);
        $targetUrl = route('leaves.index', [
            'tab' => 'disetujui',
            'date' => $leave->tanggal_mulai->toDateString(),
            'q' => $employee->nik,
        ], false);

        $this->actingAs($employee->user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($targetUrl);
    }

    public function test_shared_header_shows_unread_notification_count(): void
    {
        $user = $this->makeEmployee('hrd')->user;

        foreach (['Notifikasi belum dibaca 1', 'Notifikasi belum dibaca 2'] as $title) {
            Notifikasi::create([
                'id_pengguna' => $user->id_pengguna,
                'judul' => $title,
                'pesan' => 'Detail.',
                'tipe' => 'tracking',
            ]);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('header-notifications-dropdown')
            ->assertSee('2 belum dibaca');
    }
}
