<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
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
        $notification = Notifikasi::create([
            'id_pengguna' => $owner->id_pengguna,
            'judul' => 'Pengajuan izin diproses',
            'pesan' => 'Pengajuan Anda disetujui.',
            'tipe' => 'izin',
            'url' => route('leaves.index', [], false),
        ]);

        $this->actingAs($owner)
            ->get(route('notifications.open', $notification))
            ->assertRedirect(route('leaves.index'));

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
