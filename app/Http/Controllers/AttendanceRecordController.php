<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceException;
use App\Http\Requests\AttendanceCaptureRequest;
use App\Models\LocationAssignment;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Services\AttendanceService;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman PENCATATAN absensi, dipakai dari ponsel: ambil lokasi GPS + foto, lalu kirim.
 * (Web desktop hanya untuk memantau: lihat AttendanceController.)
 */
class AttendanceRecordController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        $now = CarbonImmutable::now();
        $today = $employee ? $this->attendance->today($employee, $now) : null;
        $specialAttendance = $request->user()->hasSpecialAttendance();
        $todayRecords = $employee ? $this->attendance->todayRecords($employee, $now) : collect();
        $assignments = $specialAttendance && $employee
            ? LocationAssignment::query()->where('id_karyawan', $employee->id_karyawan)->orderBy('nama_lokasi')->get()
            : collect();

        return view('attendance.record', [
            'employee' => $employee,
            'today' => $today,
            'todayRecords' => $todayRecords,
            'specialAttendance' => $specialAttendance,
            'assignments' => $assignments,
            'now' => $now,
            'isWorkingDay' => WorkCalendar::isPayableWorkingDay($now),
            'workStart' => WorkCalendar::workStart($now)->format('H.i'),
            // check-in bila belum ada baris hari ini; check-out bila sudah check-in & belum check-out
            'mode' => $specialAttendance
                ? 'khusus'
                : (! $today ? 'masuk' : ($today->jam_keluar === null && $today->status_persetujuan !== 'rejected' ? 'keluar' : 'selesai')),
        ]);
    }

    public function checkIn(AttendanceCaptureRequest $request): RedirectResponse
    {
        if ($request->user()->hasSpecialAttendance()) {
            return $this->handleSpecial($request);
        }

        return $this->handle($request, 'checkIn', 'Check-in berhasil dicatat.');
    }

    private function handleSpecial(AttendanceCaptureRequest $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return back()->withErrors(['absensi' => 'Akun Anda belum terhubung dengan data karyawan. Hubungi HRD.']);
        }

        $officeError = $this->officeLocationError(
            $request->user(),
            (float) $request->input('latitude'),
            (float) $request->input('longitude'),
        );
        if ($officeError !== null) {
            return back()->withErrors(['absensi' => $officeError]);
        }

        $validated = $request->validate([
            'assignment_id' => ['required', 'integer'],
        ]);

        $officeError = $this->officeLocationError(
            $request->user(),
            (float) $request->input('latitude'),
            (float) $request->input('longitude'),
        );
        if ($officeError !== null) {
            return back()->withErrors(['absensi' => $officeError]);
        }

        try {
            $this->attendance->checkInSpecial(
                $employee,
                $request->file('foto'),
                (float) $request->input('latitude'),
                (float) $request->input('longitude'),
                (int) $validated['assignment_id'],
            );
        } catch (AttendanceException $e) {
            return back()->withErrors(['absensi' => $e->getMessage()]);
        }

        return redirect()->route('attendance.record')->with('status', 'Absensi lokasi tujuan berhasil dicatat.');
    }

    public function checkOut(AttendanceCaptureRequest $request): RedirectResponse
    {
        return $this->handle($request, 'checkOut', 'Check-out berhasil dicatat.');
    }

    private function handle(AttendanceCaptureRequest $request, string $method, string $success): RedirectResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return back()->withErrors(['absensi' => 'Akun Anda belum terhubung dengan data karyawan. Hubungi HRD.']);
        }

        $officeError = $this->officeLocationError(
            $request->user(),
            (float) $request->input('latitude'),
            (float) $request->input('longitude'),
        );
        if ($officeError !== null) {
            return back()->withErrors(['absensi' => $officeError]);
        }

        try {
            $this->attendance->{$method}(
                $employee,
                $request->file('foto'),
                (float) $request->input('latitude'),
                (float) $request->input('longitude'),
            );
        } catch (AttendanceException $e) {
            return back()->withErrors(['absensi' => $e->getMessage()]);
        }

        return redirect()->route('attendance.record')->with('status', $success);
    }

    private function officeLocationError(User $user, float $latitude, float $longitude): ?string
    {
        $office = PengaturanAplikasi::getValue('office_attendance_location', []);
        if (! is_array($office)
            || ! isset($office['latitude'], $office['longitude'])
            || $office['latitude'] === null
            || $office['longitude'] === null) {
            return null;
        }

        $roleIds = array_map('intval', (array) ($office['role_ids'] ?? []));
        $departmentIds = array_map('intval', (array) ($office['department_ids'] ?? []));
        $roleMatches = $user->id_role !== null
            ? in_array((int) $user->id_role, $roleIds, true)
            : false;
        $departmentMatches = $user->employee?->id_departemen !== null
            && in_array((int) $user->employee->id_departemen, $departmentIds, true);

        if (! $roleMatches && ! $departmentMatches) {
            return null;
        }

        $distance = $this->distanceMeters(
            (float) $office['latitude'],
            (float) $office['longitude'],
            $latitude,
            $longitude,
        );
        $radius = max(10, (int) ($office['radius_meters'] ?? 100));

        return $distance <= $radius
            ? null
            : 'Absensi hanya dapat dicatat dalam radius '.$radius.' meter dari lokasi kantor.';
    }

    private function distanceMeters(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $toRadians = static fn (float $degrees): float => $degrees * M_PI / 180;
        $latitudeDelta = $toRadians($latitudeB - $latitudeA);
        $longitudeDelta = $toRadians($longitudeB - $longitudeA);
        $a = sin($latitudeDelta / 2) ** 2
            + cos($toRadians($latitudeA)) * cos($toRadians($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return 6_371_000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
