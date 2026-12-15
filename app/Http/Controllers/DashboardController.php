<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notifikasi;
use App\Models\Payroll;
use App\Models\User;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    private const STATUSES = ['on_time', 'late', 'absent', 'leave'];

    private const NOTIFICATION_TYPES = ['izin', 'cuti', 'absensi', 'gaji', 'tracking', 'pengumuman'];

    private const ROWS = 6;

    public function index(Request $request): View
    {
        $user = $request->user();

        // Tampilan utama dashboard mengikuti mockup manajemen (attendance, announcement,
        // schedule, dan ringkasan KPI). Dashboard karyawan tetap bisa dipindah ke route
        // terpisah bila nanti ingin dibuat versi khusus karyawan.
        return $this->managementDashboard($request, $user);
    }

    // =====================================================================
    // Dashboard Super Admin / HRD / Supervisor / Direktur
    // =====================================================================

    private function managementDashboard(Request $request, User $user): View
    {
        $announcements = Announcement::query()
            ->visibleTo($user)
            ->with(['department', 'departments', 'creator'])
            ->latest()
            ->limit(3)
            ->get();
        $now = CarbonImmutable::now();
        $dayStart = $now->startOfDay();
        $cutoff = WorkCalendar::workStart($now);

        $scopes = $this->statusScopes($dayStart, $cutoff);
        $scope = $this->scopedEmployees($user);
        $scopeIds = (clone $scope)->select('tbl_karyawan.id_karyawan');

        // ---- Ringkasan absensi hari ini ----
        $summary = [];
        foreach (self::STATUSES as $key) {
            $summary[$key] = $this->applyStatus(clone $scope, $key, $scopes)->count();
        }

        // Di luar hari kerja, termasuk hari libur, tidak dihitung "absent".
        $workingDay = WorkCalendar::isPayableWorkingDay($now);
        if (! $workingDay) {
            $summary['absent'] = 0;
        }

        // ---- Antrean persetujuan (data nyata dari SDD) ----
        $pendingLeave = LeaveRequest::query()->pending()->whereIn('id_karyawan', $scopeIds);
        $pendingLeaveTotal = (clone $pendingLeave)->count();
        $pendingAttendance = Attendance::query()->pending()->whereIn('id_karyawan', $scopeIds);
        $pendingAttendanceTotal = (clone $pendingAttendance)->count();
        $pendingPayroll = Payroll::query()->pendingApproval()->whereIn('id_karyawan', $scopeIds);
        $pendingPayrollTotal = (clone $pendingPayroll)->count();
        $pendingTotal = $pendingLeaveTotal + $pendingAttendanceTotal + $pendingPayrollTotal;

        // ---- Kartu statistik ----
        $quarterStart = $now->startOfQuarter();

        $totalEmployees = (clone $scope)->count();
        $newEmployees = (clone $scope)->where('tbl_karyawan.created_at', '>=', $quarterStart)->count();
        $totalDepartments = Department::query()->count();
        $newDepartments = Department::query()->where('created_at', '>=', $quarterStart)->count();
        $present = $summary['on_time'] + $summary['late'];

        $stats = [
            ['label' => 'Total karyawan', 'value' => $totalEmployees, 'icon' => 'employees', 'tone' => 'pink', 'route' => 'employees.index',
                'caption' => $newEmployees > 0 ? ['text' => "{$newEmployees} more than last quarter", 'trend' => true] : null],
            ['label' => 'Hadir hari ini', 'value' => $present, 'icon' => 'attendance', 'tone' => 'violet', 'route' => 'attendance.index',
                'caption' => ['text' => "{$summary['late']} terlambat, {$summary['absent']} absen", 'trend' => false]],
            ['label' => 'Pending approval', 'value' => $pendingTotal, 'icon' => 'documents', 'tone' => 'blue', 'route' => null,
                'caption' => $pendingTotal > 0
                    ? ['text' => "{$pendingLeaveTotal} izin, {$pendingAttendanceTotal} absen, {$pendingPayrollTotal} gaji", 'trend' => false]
                    : null],
            ['label' => 'Total divisi', 'value' => $totalDepartments, 'icon' => 'org', 'tone' => 'green', 'route' => null,
                'caption' => $newDepartments > 0 ? ['text' => "{$newDepartments} more than last quarter", 'trend' => true] : null],
        ];

        // ---- 6 aktivitas check-in terbaru hari ini (daftar lengkap ada di halaman Absensi) ----
        $firstCheckIn = Attendance::query()
            ->select('jam_masuk')
            ->whereColumn('tbl_absensi.id_karyawan', 'tbl_karyawan.id_karyawan');
        $scopes['present']($firstCheckIn);
        $firstCheckIn->orderBy('jam_masuk')->limit(1);

        $employees = (clone $scope)
            ->select('tbl_karyawan.*')
            ->addSelect(['first_check_in' => $firstCheckIn])
            ->with(['user:id_pengguna,username,foto_profil', 'department:id_departemen,nama_departemen'])
            ->orderByRaw('first_check_in IS NULL')
            ->orderByDesc('first_check_in')
            ->orderBy('tbl_karyawan.id_karyawan')
            ->limit(self::ROWS)
            ->get();

        $leaveIds = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('tanggal_mulai', '<=', $dayStart->toDateString())
            ->whereDate('tanggal_selesai', '>=', $dayStart->toDateString())
            ->whereIn('id_karyawan', $employees->pluck('id_karyawan')->all())
            ->pluck('id_karyawan')
            ->flip();

        $cutoffTime = $cutoff->format('H:i:s');

        $rows = $employees->map(function (Employee $employee) use ($cutoffTime, $leaveIds, $workingDay) {
            $firstIn = $employee->first_check_in; // TIME 'HH:MM:SS' atau null

            return [
                'name' => $employee->nama_lengkap,
                'photo' => $employee->photo_url,
                'status' => $firstIn
                    ? ($firstIn <= $cutoffTime ? 'on_time' : 'late')
                    : ($leaveIds->has($employee->id_karyawan) ? 'leave' : ($workingDay ? 'absent' : 'off')),
                'check_in' => $firstIn ? CarbonImmutable::parse($firstIn)->format('H.i') : null,
            ];
        });

        // ---- Notification: tbl_notifikasi milik user yang login (search + filter tipe) ----
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $tipe = $request->query('tipe');
        $tipe = in_array($tipe, self::NOTIFICATION_TYPES, true) ? $tipe : null;

        $notificationQuery = Notifikasi::query()->where('id_pengguna', $user->id_pengguna);
        $unreadTotal = (clone $notificationQuery)->belumDibaca()->count();

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $notificationQuery->where(fn (Builder $q) => $q->where('judul', 'like', $like)->orWhere('pesan', 'like', $like));
        }
        if ($tipe !== null) {
            $notificationQuery->where('tipe', $tipe);
        }

        $notifications = $notificationQuery->orderByDesc('created_at')->orderByDesc('id_notifikasi')->limit(10)->get();

        // ---- Submission: pengajuan izin/cuti yang menunggu persetujuan ----
        $submissions = (clone $pendingLeave)
            ->with('employee:id_karyawan,nama_lengkap')
            ->latest()
            ->limit(5)
            ->get();

        // ---- Approval: absensi dan penggajian yang menunggu persetujuan ----
        $approvals = collect()
            ->merge((clone $pendingAttendance)->with('employee:id_karyawan,nama_lengkap')->orderBy('tanggal', 'desc')->limit(5)->get()
                ->map(fn (Attendance $a) => [
                    'title' => 'Absensi '.($a->employee?->nama_lengkap ?? '-'),
                    'subtitle' => CarbonImmutable::parse($a->tanggal)->locale('id')->translatedFormat('j M Y').', '
                        .CarbonImmutable::parse($a->jam_masuk)->format('H.i'),
                ]))
            ->merge((clone $pendingPayroll)->with('employee:id_karyawan,nama_lengkap')->latest()->limit(5)->get()
                ->map(fn (Payroll $g) => [
                    'title' => 'Gaji '.($g->employee?->nama_lengkap ?? '-'),
                    'subtitle' => CarbonImmutable::create($g->tahun, $g->bulan, 1)->locale('id')->translatedFormat('F Y'),
                ]))
            ->take(5)
            ->values();

        // ---- Leave Schedule: izin/cuti/sakit yang disetujui dan belum berakhir ----
        $scheduleQuery = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('tanggal_selesai', '>=', $dayStart->toDateString())
            ->whereIn('id_karyawan', $scopeIds);
        $scheduleTotal = (clone $scheduleQuery)->count();
        $schedules = $scheduleQuery
            ->with('employee.user:id_pengguna,username,foto_profil')
            ->orderBy('tanggal_mulai')
            ->limit(3)
            ->get();

        return view('dashboard.index', [
            'user' => $user,
            'photo' => $user->employee?->photo_url,
            'greeting' => $this->greeting($now),
            'dateLabel' => $now->locale('id')->translatedFormat('l, j F Y'),
            'stats' => $stats,
            'summary' => $summary,
            'rows' => $rows,
            'search' => $search,
            'tipe' => $tipe,
            'notifications' => $notifications,
            'unreadTotal' => $unreadTotal,
            'pendingLeaveTotal' => $pendingLeaveTotal,
            'submissions' => $submissions,
            'approvals' => $approvals,
            'approvalTotal' => $pendingAttendanceTotal + $pendingPayrollTotal,
            'schedules' => $schedules,
            'scheduleTotal' => $scheduleTotal,
            'announcements' => $announcements,
            'canManageAnnouncements' => $user->hasPermission('announcements.manage'),
        ]);
    }

    // =====================================================================
    // Dashboard Karyawan
    // =====================================================================

    private function employeeDashboard(User $user): View
    {
        $now = CarbonImmutable::now();
        $employee = $user->employee;
        $cutoffTime = WorkCalendar::workStart($now)->format('H:i:s');

        $attendance = $employee?->attendances()
            ->where('tanggal', $now->toDateString())
            ->where('status_persetujuan', '!=', 'rejected')
            ->first();

        $jamMasuk = $attendance?->jam_masuk;

        return view('dashboard.employee', [
            'user' => $user,
            'photo' => $employee?->photo_url,
            'employee' => $employee,
            'greeting' => $this->greeting($now),
            'dateLabel' => $now->locale('id')->translatedFormat('l, j F Y'),
            'checkIn' => $jamMasuk ? CarbonImmutable::parse($jamMasuk)->format('H.i') : null,
            'isLate' => $jamMasuk ? $jamMasuk > $cutoffTime : false,
            'workStart' => substr($cutoffTime, 0, 5),
        ]);
    }

    // =====================================================================
    // Helper
    // =====================================================================

    /**
     * Dashboard uses the same visibility scope as other employee-facing features.
     */
    private function scopedEmployees(User $user): Builder
    {
        return Employee::query()
            ->visibleTo($user)
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn (Builder $q) => $q
                ->where('status_persetujuan', 'approved')
                ->where('status', 'aktif'));
    }

    /**
     * Kondisi reusable (dipakai whereHas / whereDoesntHave).
     * "present" = ada absensi hari ini yang bukan alpha dan belum ditolak atasan.
     *
     * @return array{present: Closure, onTime: Closure, onLeave: Closure}
     */
    private function statusScopes(CarbonImmutable $day, CarbonImmutable $cutoff): array
    {
        $date = $day->toDateString();
        $cutoffTime = $cutoff->format('H:i:s');

        $present = fn (Builder $q) => $q
            ->where('tanggal', $date)
            ->where('status', '!=', 'alpha')
            ->where('status_persetujuan', '!=', 'rejected');

        return [
            'present' => $present,
            'onTime' => fn (Builder $q) => $present($q)->where('jam_masuk', '<=', $cutoffTime),
            'onLeave' => fn (Builder $q) => $q
                ->where('status', 'approved')
                ->whereDate('tanggal_mulai', '<=', $date)
                ->whereDate('tanggal_selesai', '>=', $date),
        ];
    }

    /**
     * Prioritas status: ada absensi > sedang cuti/izin disetujui > absent.
     * "Late" = jam masuk hari itu melewati jam masuk kerja (config/attendance.php).
     */
    private function applyStatus(Builder $query, string $status, array $scopes): Builder
    {
        return match ($status) {
            'on_time' => $query->whereHas('attendances', $scopes['onTime']),
            'late' => $query->whereHas('attendances', $scopes['present'])
                ->whereDoesntHave('attendances', $scopes['onTime']),
            'leave' => $query->whereDoesntHave('attendances', $scopes['present'])
                ->whereHas('leaveRequests', $scopes['onLeave']),
            'absent' => $query->whereDoesntHave('attendances', $scopes['present'])
                ->whereDoesntHave('leaveRequests', $scopes['onLeave']),
        };
    }

    private function greeting(CarbonImmutable $now): string
    {
        return match (true) {
            $now->hour < 11 => 'Pagi',
            $now->hour < 15 => 'Siang',
            $now->hour < 18 => 'Sore',
            default => 'Malam',
        };
    }
}
