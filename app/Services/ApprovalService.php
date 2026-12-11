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
     * Attendance approval can be handled by both direct managers and division supervisors.
     * Other workflows fall back through direct manager, division supervisors, HRD, then Super Admin.
     *
     * @return Collection<int, User>
     */
    public function approversFor(Employee $employee, string $permission = 'attendance.approve'): Collection
    {
        $active = fn ($query) => $query->where('status', 'aktif')->where('status_persetujuan', 'approved');

        $employee->loadMissing('department.supervisors.user.customRole');

        $boss = $employee->supervisor?->user;
        $bosses = $boss && $boss->isActive() && $boss->isApproved() && $boss->hasPermission($permission)
            ? collect([$boss])
            : collect();

        $divisionSupervisors = $employee->department?->supervisors
            ->map(fn (Employee $supervisor) => $supervisor->user)
            ->filter(fn (?User $user) => $user
                && (int) $user->id_pengguna !== (int) $employee->id_pengguna
                && $user->isActive()
                && $user->isApproved()
                && $user->hasPermission($permission))
            ->unique('id_pengguna')
            ->values() ?? collect();

        if ($permission === 'attendance.approve') {
            $approvers = $bosses->merge($divisionSupervisors)->unique('id_pengguna')->values();
            if ($approvers->isNotEmpty()) {
                return $approvers;
            }
        } else {
            if ($bosses->isNotEmpty()) {
                return $bosses;
            }

            if ($divisionSupervisors->isNotEmpty()) {
                return $divisionSupervisors;
            }
        }

        foreach (['hrd', 'super_admin'] as $role) {
            $users = $active(User::query()->where('role', $role)->whereNull('id_role'))
                ->with('customRole')
                ->get()
                ->filter(fn (User $user) => $user->hasPermission($permission))
                ->values();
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
    public function canApproveFor(User $approver, Employee $subject, string $permission = 'attendance.approve'): bool
    {
        $ownId = $approver->employee?->id_karyawan;
        if ($ownId !== null && (int) $ownId === (int) $subject->id_karyawan) {
            return false;
        }

        if ($approver->isSuperAdmin()) {
            return true;
        }

        return $approver->hasPermission($permission)
            && $this->approversFor($subject, $permission)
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

    public function overrideDecision(Attendance $attendance, User $approver, string $decision): void
    {
        if (! $approver->isSuperAdmin()) {
            throw new AttendanceException('Hanya Super Admin yang dapat mengubah status persetujuan.');
        }
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new AttendanceException('Status persetujuan tidak valid.');
        }

        $attendance->loadMissing('employee.user');
        if ($attendance->status_persetujuan === $decision) {
            return;
        }

        $attendance->forceFill([
            'status_persetujuan' => $decision,
            'approved_by' => $approver->id_pengguna,
            'approved_at' => now(),
        ])->save();

        $this->notifyEmployeeOfDecision($attendance, $approver, $decision);
    }

    private function decide(Attendance $attendance, User $approver, string $decision): void
    {
        $attendance->loadMissing(['employee.user', 'employee.department.supervisors']);

        if (! $this->canApprove($approver, $attendance)) {
            throw new AttendanceException('Absensi ini tidak dapat Anda proses.');
        }

        $department = $attendance->employee?->department;
        $approverEmployeeId = $approver->employee?->id_karyawan;
        $approvedByDivision = $decision === 'approved'
            && $department !== null
            && $approverEmployeeId !== null
            && $department->supervisors->contains(
                fn (Employee $supervisor) => (int) $supervisor->id_karyawan === (int) $approverEmployeeId,
            );

        $updates = [
            'status_persetujuan' => $decision,
            'approved_by' => $approver->id_pengguna,
            'approved_at' => now(),
        ];
        if ($approvedByDivision) {
            $updates['keterangan'] = 'Approved by '.$department->nama_departemen;
        }

        // Update bersyarat: jika dua penyetuju menekan bersamaan, hanya satu yang berhasil.
        $affected = Attendance::query()
            ->whereKey($attendance->getKey())
            ->where('status_persetujuan', 'pending')
            ->update($updates);

        if ($affected === 0) {
            throw new AttendanceException('Absensi ini sudah diproses oleh penyetuju lain.');
        }

        $this->notifyEmployeeOfDecision($attendance, $approver, $decision);
    }

    private function notifyEmployeeOfDecision(Attendance $attendance, User $approver, string $decision): void
    {
        $employee = $attendance->employee;
        $owner = $employee?->user;
        if (! $employee || ! $owner) {
            return;
        }

        $tanggal = CarbonImmutable::parse($attendance->tanggal)->locale('id')->translatedFormat('j F Y');
        $kata = $decision === 'approved' ? 'disetujui' : 'ditolak';

        $this->notifications->send(
            $owner,
            'Absensi '.$kata,
            "Absensi Anda tanggal {$tanggal} telah {$kata} oleh {$approver->nama_tampil}.",
            'absensi',
            route('attendance.index', [
                'date' => $attendance->tanggal,
                'q' => $employee->nik,
                'status' => $decision,
            ], false),
        );
    }
}
