<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Collection;

/** SDD "NotificationService": mengisi tbl_notifikasi. */
class NotificationService
{
    public const TYPES = ['izin', 'cuti', 'absensi', 'gaji', 'tracking', 'pengumuman'];

    /**
     * @param  User|iterable<User>  $recipients
     */
    public function send(User|iterable $recipients, string $judul, string $pesan, string $tipe, ?string $url = null): void
    {
        if (! in_array($tipe, self::TYPES, true)) {
            throw new \InvalidArgumentException("Tipe notifikasi tidak dikenal: {$tipe}");
        }
        if ($url !== null && (! str_starts_with($url, '/') || str_starts_with($url, '//'))) {
            throw new \InvalidArgumentException('URL notifikasi harus berupa path lokal aplikasi.');
        }

        $ids = Collection::wrap($recipients instanceof User ? [$recipients] : $recipients)
            ->map(fn (User $user) => $user->id_pengguna)
            ->unique()
            ->values();

        foreach ($ids as $id) {
            Notifikasi::create([
                'id_pengguna' => $id,
                'judul' => mb_substr($judul, 0, 200),
                'pesan' => $pesan,
                'tipe' => $tipe,
                'url' => $url,
            ]);
        }
    }
}
