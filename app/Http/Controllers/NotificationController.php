<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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
            'pengumuman' => 'announcements.index',
            default => 'dashboard',
        }, [], false);
        $targetUrl = $this->isLocalPath($notification->url) ? $notification->url : $fallbackUrl;

        $attendanceNeedsDate = $notification->tipe === 'absensi'
            && $this->attendanceUrlNeedsDate($notification->url ?? '');
        if ($this->isLegacyUnfilteredTarget($notification) || $attendanceNeedsDate) {
            $resolvedUrl = $this->resolveLegacyTargetUrl($notification, $request->user());
            if ($resolvedUrl) {
                $notification->update(['url' => $resolvedUrl]);
                $targetUrl = $resolvedUrl;
            } elseif ($attendanceNeedsDate) {
                $targetUrl = $this->attendanceUrlForNotificationDate($targetUrl, $notification);
                $notification->update(['url' => $targetUrl]);
            }
        }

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
            'pengumuman' => 'Pengumuman',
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

    private function isLegacyUnfilteredTarget(Notifikasi $notification): bool
    {
        $path = parse_url($notification->url ?? '', PHP_URL_PATH);

        return $this->isLocalPath($notification->url)
            && parse_url($notification->url ?? '', PHP_URL_QUERY) === null
            && match ($notification->tipe) {
                'absensi' => $path === route('attendance.index', [], false),
                'izin', 'cuti' => $path === route('leaves.index', [], false),
                default => false,
            };
    }

    private function attendanceUrlNeedsDate(string $url): bool
    {
            if (! $this->isLocalPath($url) || parse_url($url, PHP_URL_PATH) !== route('attendance.index', [], false)) {
                return false;
            }

            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $date = $query['date'] ?? null;

            if (! is_string($date) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
                return true;
            }

            return ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    private function attendanceUrlForNotificationDate(string $url, Notifikasi $notification): string
    {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $query['date'] = $notification->created_at->toDateString();

            return route('attendance.index', $query, false);
    }

    private function resolveLegacyTargetUrl(Notifikasi $notification, User $user): ?string
    {
        return match ($notification->tipe) {
            'absensi' => $this->resolveLegacyAttendanceUrl($notification, $user),
            'izin', 'cuti' => $this->resolveLegacyLeaveUrl($notification, $user),
            default => null,
        };
    }

    private function resolveLegacyAttendanceUrl(Notifikasi $notification, User $user): ?string
    {
        $visibleEmployeeIds = Employee::query()->visibleTo($user)->select('tbl_karyawan.id_karyawan');

        if ($notification->judul === 'Absensi menunggu persetujuan') {
            $employeeName = strstr($notification->pesan, ' check-in pukul ', true);
            if ($employeeName === false || ! preg_match('/ check-in pukul (\d{2}:\d{2}) \(/', $notification->pesan, $timeMatch)) {
                return null;
            }

            $matches = Attendance::query()
                ->with('employee:id_karyawan,nik,nama_lengkap')
                ->whereIn('tbl_absensi.id_karyawan', $visibleEmployeeIds)
                ->where('jam_masuk', 'like', $timeMatch[1].'%')
                ->whereHas('employee', fn ($query) => $query->where('nama_lengkap', $employeeName))
                ->get()
                ->filter(function (Attendance $attendance) use ($notification): bool {
                    if (! $attendance->employee || ! $attendance->jam_masuk) {
                        return false;
                    }

                    $status = $attendance->status === 'terlambat' ? 'terlambat' : 'tepat waktu';
                    $message = "{$attendance->employee->nama_lengkap} check-in pukul ".substr($attendance->jam_masuk, 0, 5)." ({$status}).";

                    return $notification->pesan === $message;
                })
                ->values();

            $attendance = $this->closestAttendanceMatch($matches, $notification);

            return $attendance ? $this->attendanceTargetUrl($attendance) : null;
        }

        $decision = match ($notification->judul) {
            'Absensi disetujui' => 'approved',
            'Absensi ditolak' => 'rejected',
            default => null,
        };
        $employee = $user->employee;

        if ($decision === null || $employee === null) {
            return null;
        }

        $matches = Attendance::query()
            ->with(['employee:id_karyawan,nik,nama_lengkap', 'approver:id_pengguna,username,email', 'approver.employee:id_karyawan,id_pengguna,nama_lengkap'])
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('status_persetujuan', $decision)
            ->whereDate('approved_at', $notification->created_at->toDateString())
            ->get()
            ->filter(function (Attendance $attendance) use ($decision, $notification): bool {
                if (! $attendance->employee || ! $attendance->approver) {
                    return false;
                }

                $date = CarbonImmutable::parse($attendance->tanggal)->locale('id')->translatedFormat('j F Y');
                $word = $decision === 'approved' ? 'disetujui' : 'ditolak';
                $message = "Absensi Anda tanggal {$date} telah {$word} oleh {$attendance->approver->nama_tampil}.";

                return $notification->pesan === $message;
            })
            ->values();

        return $matches->count() === 1 ? $this->attendanceTargetUrl($matches->first()) : null;
    }

    private function attendanceTargetUrl(Attendance $attendance): ?string
    {
        if (! $attendance->employee || ! in_array($attendance->status_persetujuan, ['pending', 'approved', 'rejected'], true)) {
            return null;
        }

        return route('attendance.index', [
            'date' => $attendance->tanggal,
            'q' => $attendance->employee->nik,
            'status' => $attendance->status_persetujuan,
        ], false);
    }

    /**
     * @param  Collection<int, Attendance>  $matches
     */
    private function closestAttendanceMatch(Collection $matches, Notifikasi $notification): ?Attendance
    {
        $matches = $matches->sortBy(fn (Attendance $attendance) => abs(
            $attendance->created_at->getTimestamp() - $notification->created_at->getTimestamp(),
        ))->values();

        if ($matches->isEmpty()) {
            return null;
        }

        if ($matches->count() > 1) {
            $closest = abs($matches[0]->created_at->getTimestamp() - $notification->created_at->getTimestamp());
            $nextClosest = abs($matches[1]->created_at->getTimestamp() - $notification->created_at->getTimestamp());

            if ($closest === $nextClosest) {
                return null;
            }
        }

        return $matches->first();
    }

    private function resolveLegacyLeaveUrl(Notifikasi $notification, User $user): ?string
    {
        $types = $notification->tipe === 'cuti' ? ['cuti'] : ['izin', 'sakit'];
        $submissionNotification = str_ends_with($notification->judul, ' baru')
            && str_contains($notification->pesan, ' mengajukan ');

        if ($submissionNotification) {
            $employeeName = strstr($notification->pesan, ' mengajukan ', true);
            if ($employeeName === false) {
                return null;
            }

            $visibleEmployeeIds = Employee::query()->visibleTo($user)->select('tbl_karyawan.id_karyawan');
            $matches = LeaveRequest::query()
                ->with(['employee:id_karyawan,nik,nama_lengkap', 'type'])
                ->whereIn('tbl_izin_cuti.id_karyawan', $visibleEmployeeIds)
                ->whereIn('tbl_izin_cuti.jenis', $types)
                ->whereHas('employee', fn ($query) => $query->where('nama_lengkap', $employeeName))
                ->get()
                ->filter(function (LeaveRequest $leave) use ($notification): bool {
                    if (! $leave->employee) {
                        return false;
                    }

                    $range = $this->leaveRangeText($leave);
                    $label = LeaveService::jenisLabel($leave);
                    $message = "{$leave->employee->nama_lengkap} mengajukan {$label} ({$range}). Menunggu persetujuan Anda.";

                    return $notification->judul === 'Pengajuan '.strtolower($label).' baru'
                        && $notification->pesan === $message;
                })
                ->values();

            $leave = $matches->sortBy(fn (LeaveRequest $match) => abs(
                $match->created_at->getTimestamp() - $notification->created_at->getTimestamp(),
            ))->values()->first();

            return $leave ? $this->leaveTargetUrl($leave) : null;
        }

        $decision = str_ends_with($notification->judul, ' disetujui')
            ? 'approved'
            : (str_ends_with($notification->judul, ' ditolak') ? 'rejected' : null);
        $employee = $user->employee;

        if ($decision === null || $employee === null) {
            return null;
        }

        $word = $decision === 'approved' ? 'disetujui' : 'ditolak';
        $matches = LeaveRequest::query()
            ->with(['employee:id_karyawan,nik,nama_lengkap', 'type', 'approver:id_pengguna,username,email', 'approver.employee:id_karyawan,id_pengguna,nama_lengkap'])
            ->where('tbl_izin_cuti.id_karyawan', $employee->id_karyawan)
            ->where('tbl_izin_cuti.status', $decision)
            ->whereIn('tbl_izin_cuti.jenis', $types)
            ->whereDate('tbl_izin_cuti.approved_at', $notification->created_at->toDateString())
            ->get()
            ->filter(function (LeaveRequest $leave) use ($notification, $word): bool {
                if (! $leave->approver) {
                    return false;
                }

                $label = LeaveService::jenisLabel($leave);
                $message = "Pengajuan {$label} Anda (".$this->leaveRangeText($leave).") telah {$word} oleh {$leave->approver->nama_tampil}.";

                return str_starts_with($notification->pesan, $message);
            })
            ->values();

        return $matches->count() === 1 ? $this->leaveTargetUrl($matches->first()) : null;
    }

    private function leaveRangeText(LeaveRequest $leave): string
    {
        return $leave->tanggal_mulai->locale('id')->translatedFormat('j M Y')
            .' - '.$leave->tanggal_selesai->locale('id')->translatedFormat('j M Y');
    }

    private function leaveTargetUrl(LeaveRequest $leave): ?string
    {
        if (! $leave->employee) {
            return null;
        }

        $tab = match ($leave->status) {
            'approved' => 'disetujui',
            'rejected' => 'ditolak',
            default => $leave->status === 'pending' ? 'terbaru' : null,
        };

        if ($tab === null) {
            return null;
        }

        return route('leaves.index', [
            'tab' => $tab,
            'date' => $leave->tanggal_mulai->toDateString(),
            'q' => $leave->employee->nik,
        ], false);
    }
}
