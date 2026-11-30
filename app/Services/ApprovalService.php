<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** SDD "ApprovalService": siapa yang menyetujui absensi, dan proses persetujuannya. */
class ApprovalService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Penerima notifikasi saat karyawan mengirim absensi: atasan langsung bila ada,
     * jika tidak ada maka seluruh HRD, jika HRD juga tidak ada maka Super Admin.
     *
     * @return Collection<int, User>
     */
    public function approversFor(Employee $employee): Collection
    {
        $active = fn ($query) => $query->where('status', 'aktif')->where('status_persetujuan', 'approved');

        $boss = $employee->supervisor?->user;
        if ($boss && $boss->isActive() && $boss->isApproved()) {
            return collect([$boss]);
        }

        foreach (['hrd', 'super_admin'] as $role) {
            $users = $active(User::query()->where('role', $role))->get();
            if ($users->isNotEmpty()) {
                return $users;
            }
        }

        return collect();
    }

    /**
     * Absensi hanya dapat diproses oleh penyetuju yang ditentukan untuk karyawan tersebut.
     */
    public function canApprove(User $approver, Attendance $attendance): bool
    {
        if ($attendance->status_persetujuan !== 'pending') {
            return false;
        }

        $attendance->loadMissing('employee');

        return $attendance->employee !== null
            && $this->canApproveFor($approver, $attendance->employee);
    }

    /**
     * Aturan persetujuan untuk absensi, izin/cuti, dan payroll mengikuti approver yang menerima pengajuan.
     */
    public function canApproveFor(User $approver, Employee $subject): bool
    {
        $ownId = $approver->employee?->id_karyawan;
        if ($ownId !== null && (int) $ownId === (int) $subject->id_karyawan) {
            return false;
        }

        if ($approver->isSuperAdmin()) {
            return true;
        }

        return $this->approversFor($subject)
            ->contains(fn (User $candidate) => (int) $candidate->id_pengguna === (int) $approver->id_pengguna);
    }

    public function approve(Attendance $attendance, User $approver): void
    {
        $this->decide($attendance, $approver, 'approved');
    }

    public function reject(Attendance $attendance, User $approver): void
    {
        $this->decide($attendance, $approver, 'rejected');
    }

    private function decide(Attendance $attendance, User $approver, string $decision): void
    {
        $attendance->loadMissing('employee.user');

        if (! $this->canApprove($approver, $attendance)) {
            throw new AttendanceException('Absensi ini tidak dapat Anda proses.');
        }

        // Update bersyarat: jika dua penyetuju menekan bersamaan, hanya satu yang berhasil.
        $affected = Attendance::query()
            ->whereKey($attendance->getKey())
            ->where('status_persetujuan', 'pending')
            ->update([
                'status_persetujuan' => $decision,
                'approved_by' => $approver->id_pengguna,
                'approved_at' => now(),
            ]);

        if ($affected === 0) {
            throw new AttendanceException('Absensi ini sudah diproses oleh penyetuju lain.');
        }

        $tanggal = CarbonImmutable::parse($attendance->tanggal)->locale('id')->translatedFormat('j F Y');
        $oleh = $approver->nama_tampil;
        $kata = $decision === 'approved' ? 'disetujui' : 'ditolak';

        if ($owner = $attendance->employee?->user) {
            $this->notifications->send(
                $owner,
                'Absensi '.$kata,
                "Absensi Anda tanggal {$tanggal} telah {$kata} oleh {$oleh}.",
                'absensi',
                route('attendance.index', [], false),
            );
        }
    }
}
