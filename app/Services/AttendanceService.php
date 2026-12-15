<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LocationAssignment;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * SDD "AttendanceService": check-in / check-out.
 *
 * Aturan yang dijaga di sini (bukan di controller):
 *  - waktu SELALU dari server, tidak pernah dari perangkat pengguna
 *  - akun & karyawan harus aktif dan sudah disetujui
 *  - satu baris per karyawan per hari (juga dijaga unique index di database)
 *  - foto + koordinat wajib untuk check-in maupun check-out (SRS FR-007, AC-005)
 *  - status "terlambat" bila check-in melewati jam masuk + toleransi WorkCalendar
 *  - check-in hanya pada hari kerja dan setelah batas waktu paling awal
 *  - atasan/HRD diberi notifikasi saat ada absensi baru yang menunggu persetujuan
 */
class AttendanceService
{
    public const DISK = 'local'; // privat: foto hanya bisa dibuka lewat route yang memeriksa hak akses

    public function __construct(private ApprovalService $approvals, private NotificationService $notifications) {}

    public function today(Employee $employee, ?CarbonImmutable $now = null): ?Attendance
    {
        $now ??= CarbonImmutable::now();

        return Attendance::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('tanggal', $now->toDateString())
            ->first();
    }

    public function todayRecords(Employee $employee, ?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();

        return Attendance::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('tanggal', $now->toDateString())
            ->orderBy('jam_masuk')
            ->orderBy('id_absensi')
            ->get();
    }

    /** 'hadir' bila check-in masih dalam toleransi, 'terlambat' bila melewati batasnya. */
    public function statusFor(CarbonImmutable $checkIn): string
    {
        return $checkIn->greaterThan(WorkCalendar::lateCutoff($checkIn)) ? 'terlambat' : 'hadir';
    }

    public function checkIn(Employee $employee, UploadedFile $photo, float $latitude, float $longitude): Attendance
    {
        $this->assertCanRecord($employee);

        $now = CarbonImmutable::now();

        if (! WorkCalendar::isPayableWorkingDay($now)) {
            throw new AttendanceException(
                'Hari ini bukan hari kerja. Anda tidak dapat melakukan check-in.'
            );
        }

        $earlyCutoff = WorkCalendar::earlyCutoff($now);

        if ($now->lessThan($earlyCutoff)) {
            throw new AttendanceException(
                'Check-in belum dibuka. Anda dapat mulai absen pukul '.$earlyCutoff->format('H:i').'.'
            );
        }

        if ($existing = $this->today($employee, $now)) {
            throw new AttendanceException(
                $existing->status_persetujuan === 'rejected'
                    ? 'Absensi hari ini sudah ditolak oleh atasan. Hubungi HRD untuk koreksi.'
                    : 'Anda sudah check-in hari ini pukul '.substr($existing->jam_masuk, 0, 5).'.'
            );
        }

        $path = $this->storePhoto($photo, $now);
        $status = $this->statusFor($now);
        $approvedOnTime = $status === 'hadir' && WorkCalendar::settings()['auto_approve_on_time'];

        try {
            $attendance = DB::transaction(fn () => Attendance::create([
                'id_karyawan' => $employee->id_karyawan,
                'tanggal' => $now->toDateString(),
                'jam_masuk' => $now->format('H:i:s'),
                'foto_masuk' => $path,
                'lat_masuk' => $latitude,
                'long_masuk' => $longitude,
                'status' => $status,
                'status_persetujuan' => $approvedOnTime ? 'approved' : 'pending',
                'approved_at' => $approvedOnTime ? $now : null,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan bersamaan (mis. tombol ditekan dua kali): yang kedua ditolak.
            Storage::disk(self::DISK)->delete($path);
            throw new AttendanceException('Absensi hari ini sudah tercatat.');
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        if (! $approvedOnTime) {
            $this->notifyApprovers($employee, $attendance);
        }

        return $attendance;
    }

    public function checkInSpecial(
        Employee $employee,
        UploadedFile $photo,
        float $latitude,
        float $longitude,
        int $assignmentId,
    ): Attendance {
        $this->assertCanRecord($employee);

        $assignment = LocationAssignment::query()
            ->whereKey($assignmentId)
            ->where('id_karyawan', $employee->id_karyawan)
            ->first();

        if (! $assignment) {
            throw new AttendanceException('Lokasi tujuan tidak valid atau bukan penugasan Anda.');
        }

        $now = CarbonImmutable::now();
        if (! WorkCalendar::isPayableWorkingDay($now)) {
            throw new AttendanceException('Hari ini bukan hari kerja. Anda tidak dapat melakukan absensi.');
        }

        $earlyCutoff = WorkCalendar::earlyCutoff($now);
        if ($now->lessThan($earlyCutoff)) {
            throw new AttendanceException(
                'Absensi belum dibuka. Anda dapat mulai absen pukul '.$earlyCutoff->format('H:i').'.'
            );
        }

        $existing = Attendance::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('tanggal', $now->toDateString())
            ->where('id_tujuan', $assignment->id_tujuan)
            ->first();

        if ($existing) {
            throw new AttendanceException(
                'Absensi di '.$assignment->nama_lokasi.' sudah tercatat hari ini pukul '.substr($existing->jam_masuk, 0, 5).'.'
            );
        }

        $path = $this->storePhoto($photo, $now);
        $status = $this->statusFor($now);
        $approvedOnTime = $status === 'hadir' && WorkCalendar::settings()['auto_approve_on_time'];

        try {
            $attendance = DB::transaction(fn () => Attendance::create([
                'id_karyawan' => $employee->id_karyawan,
                'id_tujuan' => $assignment->id_tujuan,
                'nama_lokasi' => $assignment->nama_lokasi,
                'tanggal' => $now->toDateString(),
                'jam_masuk' => $now->format('H:i:s'),
                'foto_masuk' => $path,
                'lat_masuk' => $latitude,
                'long_masuk' => $longitude,
                'status' => $status,
                'status_persetujuan' => $approvedOnTime ? 'approved' : 'pending',
                'approved_at' => $approvedOnTime ? $now : null,
            ]));
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        if (! $approvedOnTime) {
            $this->notifyApprovers($employee, $attendance);
        }

        return $attendance;
    }

    public function checkOut(Employee $employee, UploadedFile $photo, float $latitude, float $longitude): Attendance
    {
        $this->assertCanRecord($employee);

        $now = CarbonImmutable::now();
        $attendance = $this->today($employee, $now);

        if (! $attendance) {
            throw new AttendanceException('Anda belum check-in hari ini.');
        }
        if ($attendance->status_persetujuan === 'rejected') {
            throw new AttendanceException('Absensi hari ini sudah ditolak oleh atasan. Hubungi HRD untuk koreksi.');
        }
        if ($attendance->jam_keluar !== null) {
            throw new AttendanceException('Anda sudah check-out hari ini pukul '.substr($attendance->jam_keluar, 0, 5).'.');
        }

        $path = $this->storePhoto($photo, $now);

        // Update bersyarat: hanya jika jam_keluar masih kosong (aman dari penekanan ganda).
        $affected = Attendance::query()
            ->whereKey($attendance->getKey())
            ->whereNull('jam_keluar')
            ->update([
                'jam_keluar' => $now->format('H:i:s'),
                'foto_keluar' => $path,
                'lat_keluar' => $latitude,
                'long_keluar' => $longitude,
                'updated_at' => $now,
            ]);

        if ($affected === 0) {
            Storage::disk(self::DISK)->delete($path);
            throw new AttendanceException('Anda sudah check-out hari ini.');
        }

        return $attendance->refresh();
    }

    private function assertCanRecord(Employee $employee): void
    {
        $user = $employee->user;

        if ($employee->status !== 'aktif' || ! $user || ! $user->isActive() || ! $user->isApproved()) {
            throw new AttendanceException('Akun atau data karyawan Anda tidak aktif. Hubungi HRD.');
        }
    }

    private function storePhoto(UploadedFile $photo, CarbonImmutable $now): string
    {
        $path = $photo->store('absensi/'.$now->format('Y/m'), self::DISK);

        if (! $path) {
            throw new AttendanceException('Foto gagal disimpan. Silakan coba lagi.');
        }

        return $path;
    }

    private function notifyApprovers(Employee $employee, Attendance $attendance): void
    {
        $approvers = $this->approvals->approversFor($employee);
        if ($approvers->isEmpty()) {
            return;
        }

        $status = $attendance->status === 'terlambat' ? 'terlambat' : 'tepat waktu';

        $this->notifications->send(
            $approvers,
            'Absensi menunggu persetujuan',
            "{$employee->nama_lengkap} check-in pukul ".substr($attendance->jam_masuk, 0, 5)." ({$status}).",
            'absensi',
            route('attendance.index', [
                'date' => $attendance->tanggal,
                'q' => $employee->nik,
                'status' => 'pending',
            ], false),
        );
    }
}
