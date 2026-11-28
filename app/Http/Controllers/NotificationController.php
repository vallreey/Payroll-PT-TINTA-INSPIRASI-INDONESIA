<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const PAGE_SIZE = 5;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'before' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Notifikasi::query()->where('id_pengguna', $request->user()->id_pengguna);
        if (isset($validated['before'])) {
            $query->where('id_notifikasi', '<', $validated['before']);
        }

        $notifications = $query
            ->orderByDesc('id_notifikasi')
            ->limit(self::PAGE_SIZE + 1)
            ->get();

        return response()->json([
            'items' => $notifications->take(self::PAGE_SIZE)->map(
                fn (Notifikasi $notification): array => $this->payload($notification),
            )->values(),
            'hasMore' => $notifications->count() > self::PAGE_SIZE,
        ]);
    }

    public function open(Request $request, Notifikasi $notification): RedirectResponse
    {
        abort_unless((int) $notification->id_pengguna === (int) $request->user()->id_pengguna, 404);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $fallbackUrl = route(match ($notification->tipe) {
            'absensi' => 'attendance.index',
            'izin', 'cuti' => 'leaves.index',
            'gaji' => 'payroll.index',
            'tracking' => 'tracking.index',
            default => 'dashboard',
        }, [], false);
        $targetUrl = $this->isLocalPath($notification->url) ? $notification->url : $fallbackUrl;

        return redirect()->to($targetUrl);
    }

    /**
     * @return array{id: int, title: string, message: string, type: string, typeLabel: string, read: bool, createdAt: string, url: string}
     */
    private function payload(Notifikasi $notification): array
    {
        $typeLabels = [
            'absensi' => 'Absensi',
            'izin' => 'Izin',
            'cuti' => 'Cuti',
            'gaji' => 'Gaji',
            'tracking' => 'Lokasi',
        ];

        return [
            'id' => (int) $notification->id_notifikasi,
            'title' => $notification->judul,
            'message' => $notification->pesan,
            'type' => $notification->tipe,
            'typeLabel' => $typeLabels[$notification->tipe] ?? 'Notifikasi',
            'read' => $notification->is_read,
            'createdAt' => $notification->created_at->locale('id')->diffForHumans(),
            'url' => route('notifications.open', $notification, false),
        ];
    }

    private function isLocalPath(?string $url): bool
    {
        return $url !== null
            && str_starts_with($url, '/')
            && ! str_starts_with($url, '//')
            && ! str_contains($url, '\\')
            && parse_url($url, PHP_URL_HOST) === null;
    }
}
